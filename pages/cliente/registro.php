<?php
// pages/cliente/registro.php - Registro de novo cliente

// Se já estiver logado, redireciona para o dashboard
if (isset($_SESSION['cliente_logged_in']) && $_SESSION['cliente_logged_in'] === true) {
    header('Location: /dashboard');
    exit();
}

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

// Busca planos para seleção
$stmt = $conn->prepare("SELECT * FROM planos WHERE ativo = 1 ORDER BY ordem ASC");
$stmt->execute();
$planos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Plano selecionado via URL
$plano_selecionado = isset($_GET['plano']) ? (int)$_GET['plano'] : 1;

// Processamento do registro
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    
    if (empty($data)) {
        $data = $_POST;
    }
    
    $nome = isset($data['nome']) ? sanitizeString($data['nome']) : '';
    $email = isset($data['email']) ? sanitizeString($data['email']) : '';
    $senha = isset($data['senha']) ? $data['senha'] : '';
    $confirmar_senha = isset($data['confirmar_senha']) ? $data['confirmar_senha'] : '';
    $telefone = isset($data['telefone']) ? sanitizeString($data['telefone']) : '';
    $plano_id = isset($data['plano_id']) ? (int)$data['plano_id'] : 1;
    
    $response = ['success' => false, 'message' => ''];
    
    // Validações
    if (empty($nome) || empty($email) || empty($senha)) {
        $response['message'] = 'Por favor, preencha todos os campos obrigatórios.';
    } elseif (!isValidEmail($email)) {
        $response['message'] = 'Email inválido.';
    } elseif (strlen($senha) < 6) {
        $response['message'] = 'A senha deve ter pelo menos 6 caracteres.';
    } elseif ($senha !== $confirmar_senha) {
        $response['message'] = 'As senhas não coincidem.';
    } else {
        // Verifica se o email já existe
        $stmt = $conn->prepare("SELECT id FROM clientes WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $response['message'] = 'Este email já está cadastrado.';
            $stmt->close();
        } else {
            $stmt->close();
            
            // Gera slug único
            $slug = generateUniqueSlug($nome, $conn);
            
            // Hash da senha
            $senha_hash = hashPassword($senha);
            
            // Token de verificação
            $token_verificacao = generateToken();
            
            // Data de trial (7 dias)
            $data_trial = date('Y-m-d', strtotime('+7 days'));
            
            // Insere o cliente
            $stmt = $conn->prepare("
                INSERT INTO clientes (nome, email, senha, telefone, slug, plano_id, data_trial, status, token_verificacao) 
                VALUES (?, ?, ?, ?, ?, ?, ?, 'trial', ?)
            ");
            $stmt->bind_param("sssssiss", $nome, $email, $senha_hash, $telefone, $slug, $plano_id, $data_trial, $token_verificacao);
            
            if ($stmt->execute()) {
                $cliente_id = $conn->insert_id;
                $stmt->close();
                
                // Cria um profissional padrão para o cliente
                $stmt = $conn->prepare("
                    INSERT INTO profissionais (cliente_id, nome, profissao, foto_perfil, telefone_contato, email_contato) 
                    VALUES (?, ?, 'Profissional', 'public/uploads/profile_default.svg', ?, ?)
                ");
                $stmt->bind_param("isss", $cliente_id, $nome, $telefone, $email);
                $stmt->execute();
                $profissional_id = $conn->insert_id;
                $stmt->close();
                
                // Cria horários de atendimento padrão
                $dias_semana = ['Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado', 'Domingo'];
                foreach ($dias_semana as $dia) {
                    $status = in_array($dia, ['Sábado', 'Domingo']) ? 'fechado' : 'aberto';
                    $inicio = $status === 'aberto' ? '09:00:00' : null;
                    $fim = $status === 'aberto' ? '18:00:00' : null;
                    
                    $stmt = $conn->prepare("
                        INSERT INTO horarios_atendimento (cliente_id, profissional_id, dia_semana, horario_inicio, horario_fim, status) 
                        VALUES (?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->bind_param("iissss", $cliente_id, $profissional_id, $dia, $inicio, $fim, $status);
                    $stmt->execute();
                    $stmt->close();
                }
                
                // Log da atividade
                logActivity($conn, 'cliente', $cliente_id, 'registro', 'Cliente registrado com sucesso');
                
                // Envia notificação de boas-vindas
                sendNotification($conn, $cliente_id, 'Bem-vindo ao CardPro!', 'Sua conta foi criada com sucesso. Você tem 7 dias de trial gratuito.', 'sucesso');
                
                // Faz login automático
                $_SESSION['cliente_logged_in'] = true;
                $_SESSION['cliente_id'] = $cliente_id;
                $_SESSION['cliente_nome'] = $nome;
                $_SESSION['cliente_email'] = $email;
                
                $response['success'] = true;
                $response['message'] = 'Conta criada com sucesso!';
                $response['redirect'] = '/dashboard';
            } else {
                $response['message'] = 'Erro ao criar conta. Tente novamente.';
                $stmt->close();
            }
        }
    }
    
    $conn->close();
    echo json_encode($response);
    exit();
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Criar Conta - CardPro</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 0;
        }
        .register-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            max-width: 500px;
            width: 100%;
            padding: 2.5rem;
            position: relative;
            overflow: hidden;
        }
        .register-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
        }
        .form-input {
            transition: all 0.3s ease;
        }
        .form-input:focus {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }
        .btn-register {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            transition: all 0.3s ease;
        }
        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.4);
        }
        .plan-option {
            transition: all 0.3s ease;
            cursor: pointer;
        }
        .plan-option:hover {
            transform: translateY(-2px);
        }
        .plan-option.selected {
            border-color: #667eea;
            background-color: #f0f4ff;
        }
    </style>
</head>
<body>
    <div class="register-card">
        <div class="text-center mb-8">
            <div class="w-16 h-16 bg-gradient-to-r from-blue-600 to-purple-600 rounded-full flex items-center justify-center mx-auto mb-4">
                <i class="fas fa-id-card text-white text-2xl"></i>
            </div>
            <h1 class="text-2xl font-bold text-gray-800">Crie sua conta</h1>
            <p class="text-gray-600 mt-2">Comece seu trial gratuito de 7 dias</p>
        </div>
        
        <form id="registerForm" method="POST">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                <div>
                    <label class="block text-gray-700 font-medium mb-2" for="nome">
                        <i class="fas fa-user mr-2"></i>Nome Completo *
                    </label>
                    <input 
                        type="text" 
                        id="nome" 
                        name="nome" 
                        class="form-input w-full border border-gray-300 rounded-lg p-3 focus:outline-none focus:border-blue-500" 
                        placeholder="Seu nome completo"
                        required
                    >
                </div>
                
                <div>
                    <label class="block text-gray-700 font-medium mb-2" for="telefone">
                        <i class="fas fa-phone mr-2"></i>Telefone
                    </label>
                    <input 
                        type="tel" 
                        id="telefone" 
                        name="telefone" 
                        class="form-input w-full border border-gray-300 rounded-lg p-3 focus:outline-none focus:border-blue-500" 
                        placeholder="(11) 99999-9999"
                    >
                </div>
            </div>
            
            <div class="mb-6">
                <label class="block text-gray-700 font-medium mb-2" for="email">
                    <i class="fas fa-envelope mr-2"></i>Email *
                </label>
                <input 
                    type="email" 
                    id="email" 
                    name="email" 
                    class="form-input w-full border border-gray-300 rounded-lg p-3 focus:outline-none focus:border-blue-500" 
                    placeholder="seu@email.com"
                    required
                >
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                <div>
                    <label class="block text-gray-700 font-medium mb-2" for="senha">
                        <i class="fas fa-lock mr-2"></i>Senha *
                    </label>
                    <input 
                        type="password" 
                        id="senha" 
                        name="senha" 
                        class="form-input w-full border border-gray-300 rounded-lg p-3 focus:outline-none focus:border-blue-500" 
                        placeholder="Mínimo 6 caracteres"
                        required
                    >
                </div>
                
                <div>
                    <label class="block text-gray-700 font-medium mb-2" for="confirmar_senha">
                        <i class="fas fa-lock mr-2"></i>Confirmar Senha *
                    </label>
                    <input 
                        type="password" 
                        id="confirmar_senha" 
                        name="confirmar_senha" 
                        class="form-input w-full border border-gray-300 rounded-lg p-3 focus:outline-none focus:border-blue-500" 
                        placeholder="Confirme sua senha"
                        required
                    >
                </div>
            </div>
            
            <div class="mb-6">
                <label class="block text-gray-700 font-medium mb-4">
                    <i class="fas fa-tags mr-2"></i>Escolha seu plano
                </label>
                <div class="space-y-3">
                    <?php foreach ($planos as $plano): ?>
                        <div class="plan-option border-2 border-gray-200 rounded-lg p-4 <?= $plano['id'] == $plano_selecionado ? 'selected' : ''; ?>" 
                             onclick="selectPlan(<?= $plano['id']; ?>)">
                            <div class="flex justify-between items-center">
                                <div>
                                    <h4 class="font-semibold text-gray-800"><?= htmlspecialchars($plano['nome']); ?></h4>
                                    <p class="text-sm text-gray-600"><?= htmlspecialchars($plano['descricao']); ?></p>
                                </div>
                                <div class="text-right">
                                    <div class="text-lg font-bold text-gray-800">
                                        R$ <?= number_format($plano['preco_mensal'], 2, ',', '.'); ?>
                                    </div>
                                    <div class="text-sm text-gray-600">
                                        <?= $plano['preco_mensal'] > 0 ? '/mês' : 'grátis'; ?>
                                    </div>
                                </div>
                            </div>
                            <input type="radio" name="plano_id" value="<?= $plano['id']; ?>" 
                                   <?= $plano['id'] == $plano_selecionado ? 'checked' : ''; ?> class="hidden">
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <div class="mb-6">
                <label class="flex items-center">
                    <input type="checkbox" class="mr-2" required>
                    <span class="text-sm text-gray-600">
                        Eu concordo com os 
                        <a href="#" class="text-blue-600 hover:text-blue-800">Termos de Uso</a> 
                        e 
                        <a href="#" class="text-blue-600 hover:text-blue-800">Política de Privacidade</a>
                    </span>
                </label>
            </div>
            
            <button 
                type="submit" 
                class="btn-register w-full text-white py-3 px-4 rounded-lg font-medium flex items-center justify-center"
            >
                <i class="fas fa-rocket mr-2"></i>
                Criar Conta Grátis
            </button>
            
            <div id="errorMessage" class="hidden mt-4 p-3 bg-red-100 border border-red-400 text-red-700 rounded-lg text-sm"></div>
            <div id="successMessage" class="hidden mt-4 p-3 bg-green-100 border border-green-400 text-green-700 rounded-lg text-sm"></div>
        </form>
        
        <div class="mt-8 text-center">
            <p class="text-gray-600 mb-4">Já tem uma conta?</p>
            <a href="/login" class="text-blue-600 hover:text-blue-800 font-medium">
                Fazer login
            </a>
        </div>
        
        <div class="mt-6 text-center">
            <a href="/" class="text-gray-500 hover:text-gray-700 text-sm">
                <i class="fas fa-arrow-left mr-1"></i>
                Voltar ao site
            </a>
        </div>
    </div>

    <script>
        function selectPlan(planId) {
            // Remove seleção anterior
            document.querySelectorAll('.plan-option').forEach(option => {
                option.classList.remove('selected');
            });
            
            // Adiciona seleção atual
            event.currentTarget.classList.add('selected');
            
            // Marca o radio button
            document.querySelector(`input[name="plano_id"][value="${planId}"]`).checked = true;
        }
        
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const data = Object.fromEntries(formData);
            
            const errorDiv = document.getElementById('errorMessage');
            const successDiv = document.getElementById('successMessage');
            
            errorDiv.classList.add('hidden');
            successDiv.classList.add('hidden');
            
            fetch(window.location.href, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(data)
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    successDiv.textContent = result.message;
                    successDiv.classList.remove('hidden');
                    
                    if (result.redirect) {
                        setTimeout(() => {
                            window.location.href = result.redirect;
                        }, 1500);
                    }
                } else {
                    errorDiv.textContent = result.message;
                    errorDiv.classList.remove('hidden');
                }
            })
            .catch(error => {
                console.error('Erro:', error);
                errorDiv.textContent = 'Erro ao criar conta. Tente novamente.';
                errorDiv.classList.remove('hidden');
            });
        });
        
        // Máscara para telefone
        document.getElementById('telefone').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length <= 11) {
                value = value.replace(/(\d{2})(\d{5})(\d{4})/, '($1) $2-$3');
                if (value.length < 14) {
                    value = value.replace(/(\d{2})(\d{4})(\d{4})/, '($1) $2-$3');
                }
                e.target.value = value;
            }
        });
    </script>
</body>
</html>

