<?php
// pages/cliente/configuracoes.php - Página de configurações da conta

// Verifica se está logado
if (!isset($_SESSION['cliente_logged_in']) || $_SESSION['cliente_logged_in'] !== true) {
    header('Location: /login');
    exit();
}

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

$cliente_id = $_SESSION['cliente_id'];

// Busca informações do cliente e plano
$stmt = $conn->prepare("
    SELECT c.*, p.nome as plano_nome, p.preco_mensal, p.preco_anual, p.recursos
    FROM clientes c 
    LEFT JOIN planos p ON c.plano_id = p.id 
    WHERE c.id = ?
");
$stmt->bind_param("i", $cliente_id);
$stmt->execute();
$cliente = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Busca todos os planos disponíveis
$stmt = $conn->prepare("SELECT * FROM planos WHERE ativo = 1 ORDER BY ordem ASC");
$stmt->execute();
$planos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Processamento de ações
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    
    if (empty($data)) {
        $data = $_POST;
    }
    
    $response = ['success' => false, 'message' => ''];
    $action = isset($data['action']) ? $data['action'] : '';
    
    switch ($action) {
        case 'update_profile':
            $nome = isset($data['nome']) ? sanitizeString($data['nome']) : '';
            $email = isset($data['email']) ? sanitizeString($data['email']) : '';
            $telefone = isset($data['telefone']) ? sanitizeString($data['telefone']) : '';
            
            if (empty($nome) || empty($email)) {
                $response['message'] = 'Nome e email são obrigatórios.';
            } elseif (!isValidEmail($email)) {
                $response['message'] = 'Email inválido.';
            } else {
                // Verifica se o email já existe (exceto o próprio cliente)
                $stmt = $conn->prepare("SELECT id FROM clientes WHERE email = ? AND id != ?");
                $stmt->bind_param("si", $email, $cliente_id);
                $stmt->execute();
                $result = $stmt->get_result();
                
                if ($result->num_rows > 0) {
                    $response['message'] = 'Este email já está sendo usado por outro cliente.';
                    $stmt->close();
                } else {
                    $stmt->close();
                    
                    // Atualiza os dados
                    $stmt = $conn->prepare("
                        UPDATE clientes SET nome = ?, email = ?, telefone = ? 
                        WHERE id = ?
                    ");
                    $stmt->bind_param("sssi", $nome, $email, $telefone, $cliente_id);
                    
                    if ($stmt->execute()) {
                        // Atualiza a sessão
                        $_SESSION['cliente_nome'] = $nome;
                        $_SESSION['cliente_email'] = $email;
                        
                        $response['success'] = true;
                        $response['message'] = 'Perfil atualizado com sucesso!';
                        logActivity($conn, 'cliente', $cliente_id, 'atualizar_perfil', 'Perfil atualizado');
                    } else {
                        $response['message'] = 'Erro ao atualizar perfil.';
                    }
                    $stmt->close();
                }
            }
            break;
            
        case 'change_password':
            $senha_atual = isset($data['senha_atual']) ? $data['senha_atual'] : '';
            $nova_senha = isset($data['nova_senha']) ? $data['nova_senha'] : '';
            $confirmar_senha = isset($data['confirmar_senha']) ? $data['confirmar_senha'] : '';
            
            if (empty($senha_atual) || empty($nova_senha) || empty($confirmar_senha)) {
                $response['message'] = 'Todos os campos são obrigatórios.';
            } elseif (strlen($nova_senha) < 6) {
                $response['message'] = 'A nova senha deve ter pelo menos 6 caracteres.';
            } elseif ($nova_senha !== $confirmar_senha) {
                $response['message'] = 'As senhas não coincidem.';
            } else {
                // Verifica a senha atual
                $stmt = $conn->prepare("SELECT senha FROM clientes WHERE id = ?");
                $stmt->bind_param("i", $cliente_id);
                $stmt->execute();
                $senha_hash = $stmt->get_result()->fetch_assoc()['senha'];
                $stmt->close();
                
                if (!password_verify($senha_atual, $senha_hash)) {
                    $response['message'] = 'Senha atual incorreta.';
                } else {
                    // Atualiza a senha
                    $nova_senha_hash = hashPassword($nova_senha);
                    $stmt = $conn->prepare("UPDATE clientes SET senha = ? WHERE id = ?");
                    $stmt->bind_param("si", $nova_senha_hash, $cliente_id);
                    
                    if ($stmt->execute()) {
                        $response['success'] = true;
                        $response['message'] = 'Senha alterada com sucesso!';
                        logActivity($conn, 'cliente', $cliente_id, 'alterar_senha', 'Senha alterada');
                    } else {
                        $response['message'] = 'Erro ao alterar senha.';
                    }
                    $stmt->close();
                }
            }
            break;
            
        case 'change_plan':
            $novo_plano_id = isset($data['plano_id']) ? (int)$data['plano_id'] : 0;
            
            if ($novo_plano_id > 0) {
                // Verifica se o plano existe
                $stmt = $conn->prepare("SELECT * FROM planos WHERE id = ? AND ativo = 1");
                $stmt->bind_param("i", $novo_plano_id);
                $stmt->execute();
                $novo_plano = $stmt->get_result()->fetch_assoc();
                $stmt->close();
                
                if ($novo_plano) {
                    // Atualiza o plano
                    $stmt = $conn->prepare("UPDATE clientes SET plano_id = ? WHERE id = ?");
                    $stmt->bind_param("ii", $novo_plano_id, $cliente_id);
                    
                    if ($stmt->execute()) {
                        $response['success'] = true;
                        $response['message'] = 'Plano alterado com sucesso!';
                        logActivity($conn, 'cliente', $cliente_id, 'alterar_plano', "Plano alterado para: {$novo_plano['nome']}");
                    } else {
                        $response['message'] = 'Erro ao alterar plano.';
                    }
                    $stmt->close();
                } else {
                    $response['message'] = 'Plano inválido.';
                }
            } else {
                $response['message'] = 'ID do plano inválido.';
            }
            break;
            
        case 'delete_account':
            $confirmar_exclusao = isset($data['confirmar_exclusao']) ? $data['confirmar_exclusao'] : '';
            
            if ($confirmar_exclusao !== 'EXCLUIR') {
                $response['message'] = 'Digite "EXCLUIR" para confirmar a exclusão da conta.';
            } else {
                // Inicia transação para excluir todos os dados relacionados
                $conn->begin_transaction();
                try {
                    // Exclui dados relacionados
                    $tables = [
                        'horarios_atendimento' => 'cliente_id',
                        'agendamentos' => 'cliente_id',
                        'contatos' => 'cliente_id',
                        'servicos' => 'cliente_id',
                        'profissionais' => 'cliente_id',
                        'atividades' => 'cliente_id',
                        'notificacoes' => 'cliente_id'
                    ];
                    
                    foreach ($tables as $table => $column) {
                        $stmt = $conn->prepare("DELETE FROM $table WHERE $column = ?");
                        $stmt->bind_param("i", $cliente_id);
                        $stmt->execute();
                        $stmt->close();
                    }
                    
                    // Exclui o cliente
                    $stmt = $conn->prepare("DELETE FROM clientes WHERE id = ?");
                    $stmt->bind_param("i", $cliente_id);
                    $stmt->execute();
                    $stmt->close();
                    
                    $conn->commit();
                    
                    // Destrói a sessão
                    session_destroy();
                    
                    $response['success'] = true;
                    $response['message'] = 'Conta excluída com sucesso!';
                    $response['redirect'] = '/';
                } catch (Exception $e) {
                    $conn->rollback();
                    $response['message'] = 'Erro ao excluir conta. Tente novamente.';
                }
            }
            break;
            
        default:
            $response['message'] = 'Ação inválida.';
    }
    
    echo json_encode($response);
    exit();
}

// Verifica se está no período de trial
$dias_trial_restantes = 0;
if ($cliente['status'] === 'trial' && $cliente['data_trial']) {
    $dias_trial_restantes = daysBetween(date('Y-m-d'), $cliente['data_trial']);
    if ($dias_trial_restantes < 0) {
        $dias_trial_restantes = 0;
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configurações - CardPro</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        body {
            font-family: 'Poppins', sans-serif;
        }
        .sidebar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .config-section {
            transition: all 0.3s ease;
        }
        .config-section:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            transition: all 0.3s ease;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.4);
        }
        .btn-danger {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            transition: all 0.3s ease;
        }
        .btn-danger:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(239, 68, 68, 0.4);
        }
    </style>
</head>
<body class="bg-gray-100">
    <div class="flex h-screen">
        <!-- Sidebar -->
        <div class="sidebar w-64 text-white p-6">
            <div class="flex items-center mb-8">
                <div class="w-10 h-10 bg-white bg-opacity-20 rounded-lg flex items-center justify-center mr-3">
                    <i class="fas fa-id-card text-white"></i>
                </div>
                <div>
                    <h1 class="text-xl font-bold">CardPro</h1>
                    <p class="text-blue-200 text-sm"><?= htmlspecialchars($cliente['nome']); ?></p>
                </div>
            </div>
            
            <nav class="space-y-2">
                <a href="/dashboard" class="flex items-center p-3 rounded-lg hover:bg-white hover:bg-opacity-10 transition-colors">
                    <i class="fas fa-chart-bar mr-3"></i>
                    Dashboard
                </a>
                <a href="/meu-cartao" class="flex items-center p-3 rounded-lg hover:bg-white hover:bg-opacity-10 transition-colors">
                    <i class="fas fa-id-card mr-3"></i>
                    Meu Cartão
                </a>
                <a href="/servicos" class="flex items-center p-3 rounded-lg hover:bg-white hover:bg-opacity-10 transition-colors">
                    <i class="fas fa-briefcase mr-3"></i>
                    Serviços
                </a>
                <a href="/agendamentos" class="flex items-center p-3 rounded-lg hover:bg-white hover:bg-opacity-10 transition-colors">
                    <i class="fas fa-calendar mr-3"></i>
                    Agendamentos
                </a>
                <a href="/contatos" class="flex items-center p-3 rounded-lg hover:bg-white hover:bg-opacity-10 transition-colors">
                    <i class="fas fa-envelope mr-3"></i>
                    Contatos
                </a>
                <a href="/configuracoes" class="flex items-center p-3 rounded-lg bg-white bg-opacity-20">
                    <i class="fas fa-cog mr-3"></i>
                    Configurações
                </a>
                <a href="/logout" class="flex items-center p-3 rounded-lg hover:bg-red-500 hover:bg-opacity-20 transition-colors">
                    <i class="fas fa-sign-out-alt mr-3"></i>
                    Sair
                </a>
            </nav>
        </div>
        
        <!-- Conteúdo principal -->
        <div class="flex-1 overflow-auto">
            <!-- Header -->
            <div class="bg-white shadow-sm border-b p-6">
                <div class="flex justify-between items-center">
                    <div>
                        <h2 class="text-2xl font-bold text-gray-800">Configurações</h2>
                        <p class="text-gray-600">Gerencie sua conta e preferências</p>
                    </div>
                </div>
            </div>
            
            <!-- Conteúdo -->
            <div class="p-6 space-y-6">
                <!-- Informações da Conta -->
                <div class="config-section bg-white p-6 rounded-lg shadow-sm">
                    <h3 class="text-lg font-semibold text-gray-800 mb-6">Informações da Conta</h3>
                    
                    <form id="profileForm">
                        <input type="hidden" name="action" value="update_profile">
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                            <div>
                                <label class="block text-gray-700 font-medium mb-2" for="nome">
                                    Nome Completo *
                                </label>
                                <input 
                                    type="text" 
                                    id="nome" 
                                    name="nome" 
                                    value="<?= htmlspecialchars($cliente['nome']); ?>"
                                    class="w-full border border-gray-300 rounded-lg p-3 focus:outline-none focus:border-blue-500" 
                                    required
                                >
                            </div>
                            
                            <div>
                                <label class="block text-gray-700 font-medium mb-2" for="email">
                                    Email *
                                </label>
                                <input 
                                    type="email" 
                                    id="email" 
                                    name="email" 
                                    value="<?= htmlspecialchars($cliente['email']); ?>"
                                    class="w-full border border-gray-300 rounded-lg p-3 focus:outline-none focus:border-blue-500" 
                                    required
                                >
                            </div>
                        </div>
                        
                        <div class="mb-6">
                            <label class="block text-gray-700 font-medium mb-2" for="telefone">
                                Telefone
                            </label>
                            <input 
                                type="tel" 
                                id="telefone" 
                                name="telefone" 
                                value="<?= htmlspecialchars($cliente['telefone']); ?>"
                                class="w-full border border-gray-300 rounded-lg p-3 focus:outline-none focus:border-blue-500" 
                                placeholder="(11) 99999-9999"
                            >
                        </div>
                        
                        <div class="mb-6">
                            <label class="block text-gray-700 font-medium mb-2">
                                URL do Cartão
                            </label>
                            <div class="flex">
                                <span class="bg-gray-100 border border-r-0 border-gray-300 rounded-l-lg px-3 py-3 text-gray-600">
                                    <?= $_SERVER['HTTP_HOST']; ?>/
                                </span>
                                <input 
                                    type="text" 
                                    value="<?= htmlspecialchars($cliente['slug']); ?>"
                                    class="flex-1 border border-gray-300 rounded-r-lg p-3 bg-gray-50" 
                                    readonly
                                >
                            </div>
                            <p class="text-sm text-gray-500 mt-1">
                                Esta é a URL do seu cartão digital. Para alterá-la, entre em contato com o suporte.
                            </p>
                        </div>
                        
                        <button 
                            type="submit" 
                            class="btn-primary text-white px-6 py-3 rounded-lg font-medium"
                        >
                            <i class="fas fa-save mr-2"></i>
                            Salvar Alterações
                        </button>
                        
                        <div id="profileError" class="hidden mt-4 p-3 bg-red-100 border border-red-400 text-red-700 rounded-lg text-sm"></div>
                        <div id="profileSuccess" class="hidden mt-4 p-3 bg-green-100 border border-green-400 text-green-700 rounded-lg text-sm"></div>
                    </form>
                </div>
                
                <!-- Alterar Senha -->
                <div class="config-section bg-white p-6 rounded-lg shadow-sm">
                    <h3 class="text-lg font-semibold text-gray-800 mb-6">Alterar Senha</h3>
                    
                    <form id="passwordForm">
                        <input type="hidden" name="action" value="change_password">
                        
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                            <div>
                                <label class="block text-gray-700 font-medium mb-2" for="senha_atual">
                                    Senha Atual *
                                </label>
                                <input 
                                    type="password" 
                                    id="senha_atual" 
                                    name="senha_atual" 
                                    class="w-full border border-gray-300 rounded-lg p-3 focus:outline-none focus:border-blue-500" 
                                    required
                                >
                            </div>
                            
                            <div>
                                <label class="block text-gray-700 font-medium mb-2" for="nova_senha">
                                    Nova Senha *
                                </label>
                                <input 
                                    type="password" 
                                    id="nova_senha" 
                                    name="nova_senha" 
                                    class="w-full border border-gray-300 rounded-lg p-3 focus:outline-none focus:border-blue-500" 
                                    required
                                >
                            </div>
                            
                            <div>
                                <label class="block text-gray-700 font-medium mb-2" for="confirmar_senha">
                                    Confirmar Nova Senha *
                                </label>
                                <input 
                                    type="password" 
                                    id="confirmar_senha" 
                                    name="confirmar_senha" 
                                    class="w-full border border-gray-300 rounded-lg p-3 focus:outline-none focus:border-blue-500" 
                                    required
                                >
                            </div>
                        </div>
                        
                        <button 
                            type="submit" 
                            class="btn-primary text-white px-6 py-3 rounded-lg font-medium"
                        >
                            <i class="fas fa-key mr-2"></i>
                            Alterar Senha
                        </button>
                        
                        <div id="passwordError" class="hidden mt-4 p-3 bg-red-100 border border-red-400 text-red-700 rounded-lg text-sm"></div>
                        <div id="passwordSuccess" class="hidden mt-4 p-3 bg-green-100 border border-green-400 text-green-700 rounded-lg text-sm"></div>
                    </form>
                </div>
                
                <!-- Plano Atual -->
                <div class="config-section bg-white p-6 rounded-lg shadow-sm">
                    <h3 class="text-lg font-semibold text-gray-800 mb-6">Plano Atual</h3>
                    
                    <div class="bg-gradient-to-r from-blue-50 to-purple-50 p-6 rounded-lg mb-6">
                        <div class="flex justify-between items-start">
                            <div>
                                <h4 class="text-xl font-bold text-gray-800"><?= htmlspecialchars($cliente['plano_nome']); ?></h4>
                                <p class="text-gray-600 mb-2">
                                    R$ <?= number_format($cliente['preco_mensal'], 2, ',', '.'); ?>/mês
                                </p>
                                
                                <?php if ($cliente['status'] === 'trial'): ?>
                                    <div class="flex items-center text-yellow-600">
                                        <i class="fas fa-clock mr-2"></i>
                                        <span class="font-medium">
                                            <?php if ($dias_trial_restantes > 0): ?>
                                                Trial - <?= $dias_trial_restantes; ?> dias restantes
                                            <?php else: ?>
                                                Trial expirado
                                            <?php endif; ?>
                                        </span>
                                    </div>
                                <?php else: ?>
                                    <div class="flex items-center text-green-600">
                                        <i class="fas fa-check-circle mr-2"></i>
                                        <span class="font-medium">Plano Ativo</span>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <a href="/planos" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors">
                                Alterar Plano
                            </a>
                        </div>
                    </div>
                    
                    <!-- Lista de outros planos -->
                    <h5 class="font-semibold text-gray-800 mb-4">Outros Planos Disponíveis</h5>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <?php foreach ($planos as $plano): ?>
                            <?php if ($plano['id'] != $cliente['plano_id']): ?>
                                <div class="border border-gray-200 rounded-lg p-4">
                                    <h6 class="font-semibold text-gray-800"><?= htmlspecialchars($plano['nome']); ?></h6>
                                    <p class="text-gray-600 text-sm mb-2"><?= htmlspecialchars($plano['descricao']); ?></p>
                                    <p class="text-lg font-bold text-blue-600 mb-3">
                                        R$ <?= number_format($plano['preco_mensal'], 2, ',', '.'); ?>/mês
                                    </p>
                                    <button 
                                        onclick="changePlan(<?= $plano['id']; ?>, '<?= htmlspecialchars($plano['nome']); ?>')"
                                        class="w-full bg-gray-200 text-gray-700 py-2 px-4 rounded-lg hover:bg-gray-300 transition-colors text-sm"
                                    >
                                        Alterar para este plano
                                    </button>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <!-- Zona de Perigo -->
                <div class="config-section bg-white p-6 rounded-lg shadow-sm border-l-4 border-red-500">
                    <h3 class="text-lg font-semibold text-red-800 mb-6">Zona de Perigo</h3>
                    
                    <div class="bg-red-50 p-4 rounded-lg mb-6">
                        <h4 class="font-semibold text-red-800 mb-2">Excluir Conta</h4>
                        <p class="text-red-700 text-sm mb-4">
                            Esta ação é irreversível. Todos os seus dados, incluindo cartão digital, serviços, 
                            agendamentos e contatos serão permanentemente excluídos.
                        </p>
                        
                        <form id="deleteForm">
                            <input type="hidden" name="action" value="delete_account">
                            
                            <div class="mb-4">
                                <label class="block text-red-700 font-medium mb-2">
                                    Digite "EXCLUIR" para confirmar:
                                </label>
                                <input 
                                    type="text" 
                                    name="confirmar_exclusao" 
                                    class="w-full border border-red-300 rounded-lg p-3 focus:outline-none focus:border-red-500" 
                                    placeholder="EXCLUIR"
                                    required
                                >
                            </div>
                            
                            <button 
                                type="submit" 
                                class="btn-danger text-white px-6 py-3 rounded-lg font-medium"
                            >
                                <i class="fas fa-trash mr-2"></i>
                                Excluir Conta Permanentemente
                            </button>
                        </form>
                        
                        <div id="deleteError" class="hidden mt-4 p-3 bg-red-100 border border-red-400 text-red-700 rounded-lg text-sm"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Formulário de perfil
        document.getElementById('profileForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const data = Object.fromEntries(formData);
            
            const errorDiv = document.getElementById('profileError');
            const successDiv = document.getElementById('profileSuccess');
            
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
                } else {
                    errorDiv.textContent = result.message;
                    errorDiv.classList.remove('hidden');
                }
            })
            .catch(error => {
                console.error('Erro:', error);
                errorDiv.textContent = 'Erro ao salvar alterações. Tente novamente.';
                errorDiv.classList.remove('hidden');
            });
        });
        
        // Formulário de senha
        document.getElementById('passwordForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const data = Object.fromEntries(formData);
            
            const errorDiv = document.getElementById('passwordError');
            const successDiv = document.getElementById('passwordSuccess');
            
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
                    this.reset();
                } else {
                    errorDiv.textContent = result.message;
                    errorDiv.classList.remove('hidden');
                }
            })
            .catch(error => {
                console.error('Erro:', error);
                errorDiv.textContent = 'Erro ao alterar senha. Tente novamente.';
                errorDiv.classList.remove('hidden');
            });
        });
        
        // Formulário de exclusão
        document.getElementById('deleteForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            if (!confirm('ATENÇÃO: Esta ação é irreversível! Tem certeza que deseja excluir sua conta permanentemente?')) {
                return;
            }
            
            const formData = new FormData(this);
            const data = Object.fromEntries(formData);
            
            const errorDiv = document.getElementById('deleteError');
            errorDiv.classList.add('hidden');
            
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
                    alert(result.message);
                    if (result.redirect) {
                        window.location.href = result.redirect;
                    }
                } else {
                    errorDiv.textContent = result.message;
                    errorDiv.classList.remove('hidden');
                }
            })
            .catch(error => {
                console.error('Erro:', error);
                errorDiv.textContent = 'Erro ao excluir conta. Tente novamente.';
                errorDiv.classList.remove('hidden');
            });
        });
        
        // Função para alterar plano
        function changePlan(planoId, planoNome) {
            if (confirm(`Tem certeza que deseja alterar para o plano "${planoNome}"?`)) {
                fetch(window.location.href, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        action: 'change_plan',
                        plano_id: planoId
                    })
                })
                .then(response => response.json())
                .then(result => {
                    if (result.success) {
                        alert(result.message);
                        location.reload();
                    } else {
                        alert('Erro: ' + result.message);
                    }
                })
                .catch(error => {
                    console.error('Erro:', error);
                    alert('Erro ao alterar plano.');
                });
            }
        }
        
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

