<?php
// pages/cliente/meu-cartao.php - Página para editar o cartão digital

// Verifica se está logado
if (!isset($_SESSION['cliente_logged_in']) || $_SESSION['cliente_logged_in'] !== true) {
    header('Location: /login');
    exit();
}

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

$cliente_id = $_SESSION['cliente_id'];

// Busca informações do cliente e profissional
$stmt = $conn->prepare("
    SELECT c.*, p.id as profissional_id, p.nome as profissional_nome, p.profissao, 
           p.foto_perfil, p.telefone_contato, p.email_contato, p.descricao, 
           p.endereco, p.site, p.instagram, p.facebook, p.linkedin, p.whatsapp
    FROM clientes c 
    LEFT JOIN profissionais p ON c.id = p.cliente_id 
    WHERE c.id = ?
");
$stmt->bind_param("i", $cliente_id);
$stmt->execute();
$dados = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Processamento do formulário
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    
    if (empty($data)) {
        $data = $_POST;
    }
    
    $response = ['success' => false, 'message' => ''];
    
    // Dados do profissional
    $nome = isset($data['nome']) ? sanitizeString($data['nome']) : '';
    $profissao = isset($data['profissao']) ? sanitizeString($data['profissao']) : '';
    $descricao = isset($data['descricao']) ? sanitizeString($data['descricao']) : '';
    $telefone_contato = isset($data['telefone_contato']) ? sanitizeString($data['telefone_contato']) : '';
    $email_contato = isset($data['email_contato']) ? sanitizeString($data['email_contato']) : '';
    $endereco = isset($data['endereco']) ? sanitizeString($data['endereco']) : '';
    $site = isset($data['site']) ? sanitizeString($data['site']) : '';
    $instagram = isset($data['instagram']) ? sanitizeString($data['instagram']) : '';
    $facebook = isset($data['facebook']) ? sanitizeString($data['facebook']) : '';
    $linkedin = isset($data['linkedin']) ? sanitizeString($data['linkedin']) : '';
    $whatsapp = isset($data['whatsapp']) ? sanitizeString($data['whatsapp']) : '';
    
    // Validações básicas
    if (empty($nome) || empty($profissao)) {
        $response['message'] = 'Nome e profissão são obrigatórios.';
    } else {
        // Atualiza os dados do profissional
        if ($dados['profissional_id']) {
            // Atualiza profissional existente
            $stmt = $conn->prepare("
                UPDATE profissionais SET 
                nome = ?, profissao = ?, descricao = ?, telefone_contato = ?, 
                email_contato = ?, endereco = ?, site = ?, instagram = ?, 
                facebook = ?, linkedin = ?, whatsapp = ?
                WHERE id = ? AND cliente_id = ?
            ");
            $stmt->bind_param("sssssssssssii", $nome, $profissao, $descricao, $telefone_contato, 
                            $email_contato, $endereco, $site, $instagram, $facebook, 
                            $linkedin, $whatsapp, $dados['profissional_id'], $cliente_id);
        } else {
            // Cria novo profissional
            $stmt = $conn->prepare("
                INSERT INTO profissionais (cliente_id, nome, profissao, descricao, telefone_contato, 
                                         email_contato, endereco, site, instagram, facebook, linkedin, whatsapp)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->bind_param("isssssssssss", $cliente_id, $nome, $profissao, $descricao, $telefone_contato, 
                            $email_contato, $endereco, $site, $instagram, $facebook, $linkedin, $whatsapp);
        }
        
        if ($stmt->execute()) {
            $response['success'] = true;
            $response['message'] = 'Cartão atualizado com sucesso!';
            
            // Log da atividade
            logActivity($conn, 'cliente', $cliente_id, 'atualizar_cartao', 'Cartão digital atualizado');
        } else {
            $response['message'] = 'Erro ao atualizar cartão. Tente novamente.';
        }
        $stmt->close();
    }
    
    echo json_encode($response);
    exit();
}

// Busca serviços do cliente
$stmt = $conn->prepare("SELECT * FROM servicos WHERE cliente_id = ? ORDER BY ordem ASC");
$stmt->bind_param("i", $cliente_id);
$stmt->execute();
$servicos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meu Cartão - CardPro</title>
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
        .form-input {
            transition: all 0.3s ease;
        }
        .form-input:focus {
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
                    <p class="text-blue-200 text-sm"><?= htmlspecialchars($dados['nome']); ?></p>
                </div>
            </div>
            
            <nav class="space-y-2">
                <a href="/dashboard" class="flex items-center p-3 rounded-lg hover:bg-white hover:bg-opacity-10 transition-colors">
                    <i class="fas fa-chart-bar mr-3"></i>
                    Dashboard
                </a>
                <a href="/meu-cartao" class="flex items-center p-3 rounded-lg bg-white bg-opacity-20">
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
                <a href="/configuracoes" class="flex items-center p-3 rounded-lg hover:bg-white hover:bg-opacity-10 transition-colors">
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
                        <h2 class="text-2xl font-bold text-gray-800">Meu Cartão</h2>
                        <p class="text-gray-600">Personalize seu cartão de visita digital</p>
                    </div>
                    <div class="flex items-center space-x-4">
                        <a href="/<?= htmlspecialchars($dados['slug']); ?>" target="_blank" 
                           class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors">
                            <i class="fas fa-external-link-alt mr-2"></i>
                            Visualizar Cartão
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Conteúdo -->
            <div class="p-6">
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                    <!-- Formulário de edição -->
                    <div class="bg-white p-6 rounded-lg shadow-sm">
                        <h3 class="text-lg font-semibold text-gray-800 mb-6">Informações Pessoais</h3>
                        
                        <form id="cartaoForm" method="POST">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                                <div>
                                    <label class="block text-gray-700 font-medium mb-2" for="nome">
                                        Nome Completo *
                                    </label>
                                    <input 
                                        type="text" 
                                        id="nome" 
                                        name="nome" 
                                        value="<?= htmlspecialchars($dados['profissional_nome'] ?: $dados['nome']); ?>"
                                        class="form-input w-full border border-gray-300 rounded-lg p-3 focus:outline-none focus:border-blue-500" 
                                        required
                                    >
                                </div>
                                
                                <div>
                                    <label class="block text-gray-700 font-medium mb-2" for="profissao">
                                        Profissão *
                                    </label>
                                    <input 
                                        type="text" 
                                        id="profissao" 
                                        name="profissao" 
                                        value="<?= htmlspecialchars($dados['profissao'] ?: ''); ?>"
                                        class="form-input w-full border border-gray-300 rounded-lg p-3 focus:outline-none focus:border-blue-500" 
                                        placeholder="Ex: Designer Gráfico"
                                        required
                                    >
                                </div>
                            </div>
                            
                            <div class="mb-6">
                                <label class="block text-gray-700 font-medium mb-2" for="descricao">
                                    Descrição
                                </label>
                                <textarea 
                                    id="descricao" 
                                    name="descricao" 
                                    rows="3"
                                    class="form-input w-full border border-gray-300 rounded-lg p-3 focus:outline-none focus:border-blue-500" 
                                    placeholder="Conte um pouco sobre você e seu trabalho..."
                                ><?= htmlspecialchars($dados['descricao'] ?: ''); ?></textarea>
                            </div>
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                                <div>
                                    <label class="block text-gray-700 font-medium mb-2" for="telefone_contato">
                                        Telefone
                                    </label>
                                    <input 
                                        type="tel" 
                                        id="telefone_contato" 
                                        name="telefone_contato" 
                                        value="<?= htmlspecialchars($dados['telefone_contato'] ?: $dados['telefone']); ?>"
                                        class="form-input w-full border border-gray-300 rounded-lg p-3 focus:outline-none focus:border-blue-500" 
                                        placeholder="(11) 99999-9999"
                                    >
                                </div>
                                
                                <div>
                                    <label class="block text-gray-700 font-medium mb-2" for="email_contato">
                                        Email
                                    </label>
                                    <input 
                                        type="email" 
                                        id="email_contato" 
                                        name="email_contato" 
                                        value="<?= htmlspecialchars($dados['email_contato'] ?: $dados['email']); ?>"
                                        class="form-input w-full border border-gray-300 rounded-lg p-3 focus:outline-none focus:border-blue-500" 
                                        placeholder="seu@email.com"
                                    >
                                </div>
                            </div>
                            
                            <div class="mb-6">
                                <label class="block text-gray-700 font-medium mb-2" for="endereco">
                                    Endereço
                                </label>
                                <input 
                                    type="text" 
                                    id="endereco" 
                                    name="endereco" 
                                    value="<?= htmlspecialchars($dados['endereco'] ?: ''); ?>"
                                    class="form-input w-full border border-gray-300 rounded-lg p-3 focus:outline-none focus:border-blue-500" 
                                    placeholder="Rua, número, bairro, cidade"
                                >
                            </div>
                            
                            <h4 class="text-md font-semibold text-gray-800 mb-4">Redes Sociais e Contatos</h4>
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                                <div>
                                    <label class="block text-gray-700 font-medium mb-2" for="site">
                                        <i class="fas fa-globe mr-2"></i>Site
                                    </label>
                                    <input 
                                        type="url" 
                                        id="site" 
                                        name="site" 
                                        value="<?= htmlspecialchars($dados['site'] ?: ''); ?>"
                                        class="form-input w-full border border-gray-300 rounded-lg p-3 focus:outline-none focus:border-blue-500" 
                                        placeholder="https://seusite.com"
                                    >
                                </div>
                                
                                <div>
                                    <label class="block text-gray-700 font-medium mb-2" for="whatsapp">
                                        <i class="fab fa-whatsapp mr-2"></i>WhatsApp
                                    </label>
                                    <input 
                                        type="tel" 
                                        id="whatsapp" 
                                        name="whatsapp" 
                                        value="<?= htmlspecialchars($dados['whatsapp'] ?: ''); ?>"
                                        class="form-input w-full border border-gray-300 rounded-lg p-3 focus:outline-none focus:border-blue-500" 
                                        placeholder="(11) 99999-9999"
                                    >
                                </div>
                            </div>
                            
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                                <div>
                                    <label class="block text-gray-700 font-medium mb-2" for="instagram">
                                        <i class="fab fa-instagram mr-2"></i>Instagram
                                    </label>
                                    <input 
                                        type="text" 
                                        id="instagram" 
                                        name="instagram" 
                                        value="<?= htmlspecialchars($dados['instagram'] ?: ''); ?>"
                                        class="form-input w-full border border-gray-300 rounded-lg p-3 focus:outline-none focus:border-blue-500" 
                                        placeholder="@seuusuario"
                                    >
                                </div>
                                
                                <div>
                                    <label class="block text-gray-700 font-medium mb-2" for="facebook">
                                        <i class="fab fa-facebook mr-2"></i>Facebook
                                    </label>
                                    <input 
                                        type="text" 
                                        id="facebook" 
                                        name="facebook" 
                                        value="<?= htmlspecialchars($dados['facebook'] ?: ''); ?>"
                                        class="form-input w-full border border-gray-300 rounded-lg p-3 focus:outline-none focus:border-blue-500" 
                                        placeholder="facebook.com/seuusuario"
                                    >
                                </div>
                                
                                <div>
                                    <label class="block text-gray-700 font-medium mb-2" for="linkedin">
                                        <i class="fab fa-linkedin mr-2"></i>LinkedIn
                                    </label>
                                    <input 
                                        type="text" 
                                        id="linkedin" 
                                        name="linkedin" 
                                        value="<?= htmlspecialchars($dados['linkedin'] ?: ''); ?>"
                                        class="form-input w-full border border-gray-300 rounded-lg p-3 focus:outline-none focus:border-blue-500" 
                                        placeholder="linkedin.com/in/seuusuario"
                                    >
                                </div>
                            </div>
                            
                            <button 
                                type="submit" 
                                class="btn-primary w-full text-white py-3 px-4 rounded-lg font-medium flex items-center justify-center"
                            >
                                <i class="fas fa-save mr-2"></i>
                                Salvar Alterações
                            </button>
                            
                            <div id="errorMessage" class="hidden mt-4 p-3 bg-red-100 border border-red-400 text-red-700 rounded-lg text-sm"></div>
                            <div id="successMessage" class="hidden mt-4 p-3 bg-green-100 border border-green-400 text-green-700 rounded-lg text-sm"></div>
                        </form>
                    </div>
                    
                    <!-- Preview do cartão -->
                    <div class="bg-white p-6 rounded-lg shadow-sm">
                        <h3 class="text-lg font-semibold text-gray-800 mb-6">Preview do Cartão</h3>
                        
                        <div class="bg-gradient-to-br from-blue-600 to-purple-600 rounded-lg p-6 text-white">
                            <div class="flex items-center mb-4">
                                <div class="w-16 h-16 bg-white bg-opacity-20 rounded-full flex items-center justify-center mr-4">
                                    <i class="fas fa-user text-2xl"></i>
                                </div>
                                <div>
                                    <h4 class="text-xl font-bold" id="preview-nome">
                                        <?= htmlspecialchars($dados['profissional_nome'] ?: $dados['nome']); ?>
                                    </h4>
                                    <p class="text-blue-100" id="preview-profissao">
                                        <?= htmlspecialchars($dados['profissao'] ?: 'Sua profissão'); ?>
                                    </p>
                                </div>
                            </div>
                            
                            <p class="text-blue-100 mb-4" id="preview-descricao">
                                <?= htmlspecialchars($dados['descricao'] ?: 'Sua descrição aparecerá aqui...'); ?>
                            </p>
                            
                            <div class="space-y-2">
                                <?php if ($dados['telefone_contato'] || $dados['telefone']): ?>
                                <div class="flex items-center">
                                    <i class="fas fa-phone mr-2"></i>
                                    <span id="preview-telefone"><?= htmlspecialchars($dados['telefone_contato'] ?: $dados['telefone']); ?></span>
                                </div>
                                <?php endif; ?>
                                
                                <?php if ($dados['email_contato'] || $dados['email']): ?>
                                <div class="flex items-center">
                                    <i class="fas fa-envelope mr-2"></i>
                                    <span id="preview-email"><?= htmlspecialchars($dados['email_contato'] ?: $dados['email']); ?></span>
                                </div>
                                <?php endif; ?>
                                
                                <?php if ($dados['endereco']): ?>
                                <div class="flex items-center">
                                    <i class="fas fa-map-marker-alt mr-2"></i>
                                    <span id="preview-endereco"><?= htmlspecialchars($dados['endereco']); ?></span>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="mt-6">
                            <h5 class="font-semibold text-gray-800 mb-3">Serviços</h5>
                            <?php if (!empty($servicos)): ?>
                                <div class="space-y-2">
                                    <?php foreach ($servicos as $servico): ?>
                                        <div class="flex justify-between items-center p-3 bg-gray-50 rounded-lg">
                                            <span><?= htmlspecialchars($servico['nome']); ?></span>
                                            <span class="text-blue-600 font-medium">
                                                R$ <?= number_format($servico['preco'], 2, ',', '.'); ?>
                                            </span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <p class="text-gray-500 text-sm">Nenhum serviço cadastrado ainda.</p>
                                <a href="/servicos" class="text-blue-600 hover:text-blue-800 text-sm">
                                    Cadastrar serviços →
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Atualização em tempo real do preview
        function updatePreview() {
            document.getElementById('preview-nome').textContent = 
                document.getElementById('nome').value || 'Seu nome';
            document.getElementById('preview-profissao').textContent = 
                document.getElementById('profissao').value || 'Sua profissão';
            document.getElementById('preview-descricao').textContent = 
                document.getElementById('descricao').value || 'Sua descrição aparecerá aqui...';
            document.getElementById('preview-telefone').textContent = 
                document.getElementById('telefone_contato').value;
            document.getElementById('preview-email').textContent = 
                document.getElementById('email_contato').value;
            document.getElementById('preview-endereco').textContent = 
                document.getElementById('endereco').value;
        }
        
        // Adiciona listeners para atualização em tempo real
        ['nome', 'profissao', 'descricao', 'telefone_contato', 'email_contato', 'endereco'].forEach(field => {
            document.getElementById(field).addEventListener('input', updatePreview);
        });
        
        // Submissão do formulário
        document.getElementById('cartaoForm').addEventListener('submit', function(e) {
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
        
        // Máscara para telefone
        ['telefone_contato', 'whatsapp'].forEach(fieldId => {
            document.getElementById(fieldId).addEventListener('input', function(e) {
                let value = e.target.value.replace(/\D/g, '');
                if (value.length <= 11) {
                    value = value.replace(/(\d{2})(\d{5})(\d{4})/, '($1) $2-$3');
                    if (value.length < 14) {
                        value = value.replace(/(\d{2})(\d{4})(\d{4})/, '($1) $2-$3');
                    }
                    e.target.value = value;
                }
            });
        });
    </script>
</body>
</html>

