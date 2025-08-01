<?php
// pages/cliente/servicos.php - Página para gerenciar serviços

// Verifica se está logado
if (!isset($_SESSION['cliente_logged_in']) || $_SESSION['cliente_logged_in'] !== true) {
    header('Location: /login');
    exit();
}

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

$cliente_id = $_SESSION['cliente_id'];

// Busca informações do cliente
$stmt = $conn->prepare("SELECT nome FROM clientes WHERE id = ?");
$stmt->bind_param("i", $cliente_id);
$stmt->execute();
$cliente = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Processamento de ações (criar, editar, excluir)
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
        case 'create':
        case 'update':
            $nome = isset($data['nome']) ? sanitizeString($data['nome']) : '';
            $descricao = isset($data['descricao']) ? sanitizeString($data['descricao']) : '';
            $preco = isset($data['preco']) ? (float)$data['preco'] : 0;
            $duracao = isset($data['duracao']) ? (int)$data['duracao'] : 60;
            $ativo = isset($data['ativo']) ? (int)$data['ativo'] : 1;
            $servico_id = isset($data['servico_id']) ? (int)$data['servico_id'] : 0;
            
            if (empty($nome)) {
                $response['message'] = 'Nome do serviço é obrigatório.';
            } elseif ($preco < 0) {
                $response['message'] = 'Preço deve ser maior ou igual a zero.';
            } else {
                if ($action === 'create') {
                    // Busca a próxima ordem
                    $stmt = $conn->prepare("SELECT COALESCE(MAX(ordem), 0) + 1 as proxima_ordem FROM servicos WHERE cliente_id = ?");
                    $stmt->bind_param("i", $cliente_id);
                    $stmt->execute();
                    $ordem = $stmt->get_result()->fetch_assoc()['proxima_ordem'];
                    $stmt->close();
                    
                    // Insere novo serviço
                    $stmt = $conn->prepare("
                        INSERT INTO servicos (cliente_id, nome, descricao, preco, duracao, ordem, ativo) 
                        VALUES (?, ?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->bind_param("issdiis", $cliente_id, $nome, $descricao, $preco, $duracao, $ordem, $ativo);
                    
                    if ($stmt->execute()) {
                        $response['success'] = true;
                        $response['message'] = 'Serviço criado com sucesso!';
                        logActivity($conn, 'cliente', $cliente_id, 'criar_servico', "Serviço '$nome' criado");
                    } else {
                        $response['message'] = 'Erro ao criar serviço.';
                    }
                    $stmt->close();
                } else {
                    // Atualiza serviço existente
                    $stmt = $conn->prepare("
                        UPDATE servicos SET nome = ?, descricao = ?, preco = ?, duracao = ?, ativo = ? 
                        WHERE id = ? AND cliente_id = ?
                    ");
                    $stmt->bind_param("ssdisii", $nome, $descricao, $preco, $duracao, $ativo, $servico_id, $cliente_id);
                    
                    if ($stmt->execute() && $stmt->affected_rows > 0) {
                        $response['success'] = true;
                        $response['message'] = 'Serviço atualizado com sucesso!';
                        logActivity($conn, 'cliente', $cliente_id, 'atualizar_servico', "Serviço '$nome' atualizado");
                    } else {
                        $response['message'] = 'Erro ao atualizar serviço ou nenhuma alteração feita.';
                    }
                    $stmt->close();
                }
            }
            break;
            
        case 'delete':
            $servico_id = isset($data['servico_id']) ? (int)$data['servico_id'] : 0;
            
            if ($servico_id > 0) {
                $stmt = $conn->prepare("DELETE FROM servicos WHERE id = ? AND cliente_id = ?");
                $stmt->bind_param("ii", $servico_id, $cliente_id);
                
                if ($stmt->execute() && $stmt->affected_rows > 0) {
                    $response['success'] = true;
                    $response['message'] = 'Serviço excluído com sucesso!';
                    logActivity($conn, 'cliente', $cliente_id, 'excluir_servico', "Serviço ID $servico_id excluído");
                } else {
                    $response['message'] = 'Erro ao excluir serviço.';
                }
                $stmt->close();
            } else {
                $response['message'] = 'ID do serviço inválido.';
            }
            break;
            
        case 'reorder':
            $servicos_ordem = isset($data['servicos']) ? $data['servicos'] : [];
            
            if (!empty($servicos_ordem)) {
                $conn->begin_transaction();
                try {
                    foreach ($servicos_ordem as $index => $servico_id) {
                        $ordem = $index + 1;
                        $stmt = $conn->prepare("UPDATE servicos SET ordem = ? WHERE id = ? AND cliente_id = ?");
                        $stmt->bind_param("iii", $ordem, $servico_id, $cliente_id);
                        $stmt->execute();
                        $stmt->close();
                    }
                    $conn->commit();
                    $response['success'] = true;
                    $response['message'] = 'Ordem dos serviços atualizada!';
                } catch (Exception $e) {
                    $conn->rollback();
                    $response['message'] = 'Erro ao reordenar serviços.';
                }
            }
            break;
            
        default:
            $response['message'] = 'Ação inválida.';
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
    <title>Serviços - CardPro</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        body {
            font-family: 'Poppins', sans-serif;
        }
        .sidebar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .service-card {
            transition: all 0.3s ease;
        }
        .service-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }
        .sortable-ghost {
            opacity: 0.4;
        }
        .modal {
            display: none;
        }
        .modal.active {
            display: flex;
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
                <a href="/servicos" class="flex items-center p-3 rounded-lg bg-white bg-opacity-20">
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
                        <h2 class="text-2xl font-bold text-gray-800">Serviços</h2>
                        <p class="text-gray-600">Gerencie os serviços que você oferece</p>
                    </div>
                    <button 
                        onclick="openModal()"
                        class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors"
                    >
                        <i class="fas fa-plus mr-2"></i>
                        Novo Serviço
                    </button>
                </div>
            </div>
            
            <!-- Conteúdo -->
            <div class="p-6">
                <?php if (empty($servicos)): ?>
                    <!-- Estado vazio -->
                    <div class="text-center py-12">
                        <div class="w-24 h-24 bg-gray-200 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i class="fas fa-briefcase text-gray-400 text-3xl"></i>
                        </div>
                        <h3 class="text-xl font-semibold text-gray-800 mb-2">Nenhum serviço cadastrado</h3>
                        <p class="text-gray-600 mb-6">Comece criando seu primeiro serviço para exibir no seu cartão digital.</p>
                        <button 
                            onclick="openModal()"
                            class="bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition-colors"
                        >
                            <i class="fas fa-plus mr-2"></i>
                            Criar Primeiro Serviço
                        </button>
                    </div>
                <?php else: ?>
                    <!-- Lista de serviços -->
                    <div class="bg-white rounded-lg shadow-sm">
                        <div class="p-6 border-b">
                            <div class="flex justify-between items-center">
                                <h3 class="text-lg font-semibold text-gray-800">Seus Serviços</h3>
                                <p class="text-sm text-gray-600">
                                    <i class="fas fa-info-circle mr-1"></i>
                                    Arraste para reordenar
                                </p>
                            </div>
                        </div>
                        
                        <div id="servicosList" class="divide-y divide-gray-200">
                            <?php foreach ($servicos as $servico): ?>
                                <div class="service-card p-6 cursor-move" data-id="<?= $servico['id']; ?>">
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center flex-1">
                                            <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center mr-4">
                                                <i class="fas fa-briefcase text-blue-600"></i>
                                            </div>
                                            <div class="flex-1">
                                                <div class="flex items-center mb-1">
                                                    <h4 class="text-lg font-semibold text-gray-800 mr-2">
                                                        <?= htmlspecialchars($servico['nome']); ?>
                                                    </h4>
                                                    <?php if (!$servico['ativo']): ?>
                                                        <span class="px-2 py-1 text-xs bg-gray-100 text-gray-600 rounded-full">
                                                            Inativo
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                                <?php if ($servico['descricao']): ?>
                                                    <p class="text-gray-600 text-sm mb-2">
                                                        <?= htmlspecialchars($servico['descricao']); ?>
                                                    </p>
                                                <?php endif; ?>
                                                <div class="flex items-center text-sm text-gray-500">
                                                    <span class="mr-4">
                                                        <i class="fas fa-clock mr-1"></i>
                                                        <?= $servico['duracao']; ?> min
                                                    </span>
                                                    <span class="text-blue-600 font-semibold">
                                                        R$ <?= number_format($servico['preco'], 2, ',', '.'); ?>
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="flex items-center space-x-2 ml-4">
                                            <button 
                                                onclick="editServico(<?= htmlspecialchars(json_encode($servico)); ?>)"
                                                class="p-2 text-gray-600 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition-colors"
                                                title="Editar"
                                            >
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button 
                                                onclick="deleteServico(<?= $servico['id']; ?>, '<?= htmlspecialchars($servico['nome']); ?>')"
                                                class="p-2 text-gray-600 hover:text-red-600 hover:bg-red-50 rounded-lg transition-colors"
                                                title="Excluir"
                                            >
                                                <i class="fas fa-trash"></i>
                                            </button>
                                            <div class="p-2 text-gray-400 cursor-move" title="Arrastar para reordenar">
                                                <i class="fas fa-grip-vertical"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Modal de Serviço -->
    <div id="servicoModal" class="modal fixed inset-0 bg-black bg-opacity-50 items-center justify-center z-50">
        <div class="bg-white rounded-lg p-6 w-full max-w-md mx-4">
            <div class="flex justify-between items-center mb-6">
                <h3 id="modalTitle" class="text-lg font-semibold text-gray-800">Novo Serviço</h3>
                <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form id="servicoForm">
                <input type="hidden" id="servicoId" name="servico_id">
                <input type="hidden" id="action" name="action" value="create">
                
                <div class="mb-4">
                    <label class="block text-gray-700 font-medium mb-2" for="nome">
                        Nome do Serviço *
                    </label>
                    <input 
                        type="text" 
                        id="nome" 
                        name="nome" 
                        class="w-full border border-gray-300 rounded-lg p-3 focus:outline-none focus:border-blue-500" 
                        placeholder="Ex: Corte de Cabelo"
                        required
                    >
                </div>
                
                <div class="mb-4">
                    <label class="block text-gray-700 font-medium mb-2" for="descricao">
                        Descrição
                    </label>
                    <textarea 
                        id="descricao" 
                        name="descricao" 
                        rows="3"
                        class="w-full border border-gray-300 rounded-lg p-3 focus:outline-none focus:border-blue-500" 
                        placeholder="Descreva o serviço..."
                    ></textarea>
                </div>
                
                <div class="grid grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="block text-gray-700 font-medium mb-2" for="preco">
                            Preço (R$) *
                        </label>
                        <input 
                            type="number" 
                            id="preco" 
                            name="preco" 
                            step="0.01"
                            min="0"
                            class="w-full border border-gray-300 rounded-lg p-3 focus:outline-none focus:border-blue-500" 
                            placeholder="0,00"
                            required
                        >
                    </div>
                    
                    <div>
                        <label class="block text-gray-700 font-medium mb-2" for="duracao">
                            Duração (min)
                        </label>
                        <input 
                            type="number" 
                            id="duracao" 
                            name="duracao" 
                            min="1"
                            value="60"
                            class="w-full border border-gray-300 rounded-lg p-3 focus:outline-none focus:border-blue-500" 
                        >
                    </div>
                </div>
                
                <div class="mb-6">
                    <label class="flex items-center">
                        <input type="checkbox" id="ativo" name="ativo" value="1" checked class="mr-2">
                        <span class="text-gray-700">Serviço ativo</span>
                    </label>
                </div>
                
                <div class="flex space-x-3">
                    <button 
                        type="button" 
                        onclick="closeModal()"
                        class="flex-1 bg-gray-300 text-gray-700 py-3 px-4 rounded-lg hover:bg-gray-400 transition-colors"
                    >
                        Cancelar
                    </button>
                    <button 
                        type="submit" 
                        class="flex-1 bg-blue-600 text-white py-3 px-4 rounded-lg hover:bg-blue-700 transition-colors"
                    >
                        <span id="submitText">Criar Serviço</span>
                    </button>
                </div>
            </form>
            
            <div id="modalError" class="hidden mt-4 p-3 bg-red-100 border border-red-400 text-red-700 rounded-lg text-sm"></div>
        </div>
    </div>

    <script>
        // Inicializa o Sortable para reordenação
        const servicosList = document.getElementById('servicosList');
        if (servicosList) {
            Sortable.create(servicosList, {
                animation: 150,
                ghostClass: 'sortable-ghost',
                onEnd: function(evt) {
                    const servicos = Array.from(servicosList.children).map(item => 
                        parseInt(item.dataset.id)
                    );
                    
                    fetch(window.location.href, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({
                            action: 'reorder',
                            servicos: servicos
                        })
                    })
                    .then(response => response.json())
                    .then(result => {
                        if (!result.success) {
                            console.error('Erro ao reordenar:', result.message);
                            location.reload(); // Recarrega em caso de erro
                        }
                    })
                    .catch(error => {
                        console.error('Erro:', error);
                        location.reload();
                    });
                }
            });
        }
        
        // Funções do modal
        function openModal() {
            document.getElementById('servicoModal').classList.add('active');
            document.getElementById('modalTitle').textContent = 'Novo Serviço';
            document.getElementById('submitText').textContent = 'Criar Serviço';
            document.getElementById('action').value = 'create';
            document.getElementById('servicoForm').reset();
            document.getElementById('ativo').checked = true;
            document.getElementById('modalError').classList.add('hidden');
        }
        
        function closeModal() {
            document.getElementById('servicoModal').classList.remove('active');
        }
        
        function editServico(servico) {
            document.getElementById('servicoModal').classList.add('active');
            document.getElementById('modalTitle').textContent = 'Editar Serviço';
            document.getElementById('submitText').textContent = 'Salvar Alterações';
            document.getElementById('action').value = 'update';
            
            document.getElementById('servicoId').value = servico.id;
            document.getElementById('nome').value = servico.nome;
            document.getElementById('descricao').value = servico.descricao || '';
            document.getElementById('preco').value = servico.preco;
            document.getElementById('duracao').value = servico.duracao;
            document.getElementById('ativo').checked = servico.ativo == 1;
            
            document.getElementById('modalError').classList.add('hidden');
        }
        
        function deleteServico(id, nome) {
            if (confirm(`Tem certeza que deseja excluir o serviço "${nome}"?`)) {
                fetch(window.location.href, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        action: 'delete',
                        servico_id: id
                    })
                })
                .then(response => response.json())
                .then(result => {
                    if (result.success) {
                        location.reload();
                    } else {
                        alert('Erro: ' + result.message);
                    }
                })
                .catch(error => {
                    console.error('Erro:', error);
                    alert('Erro ao excluir serviço.');
                });
            }
        }
        
        // Submissão do formulário
        document.getElementById('servicoForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const data = Object.fromEntries(formData);
            
            // Converte checkbox para valor numérico
            data.ativo = document.getElementById('ativo').checked ? 1 : 0;
            
            const errorDiv = document.getElementById('modalError');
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
                    location.reload();
                } else {
                    errorDiv.textContent = result.message;
                    errorDiv.classList.remove('hidden');
                }
            })
            .catch(error => {
                console.error('Erro:', error);
                errorDiv.textContent = 'Erro ao salvar serviço. Tente novamente.';
                errorDiv.classList.remove('hidden');
            });
        });
        
        // Fecha modal ao clicar fora
        document.getElementById('servicoModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });
    </script>
</body>
</html>

