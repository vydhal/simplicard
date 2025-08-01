<?php
// pages/cliente/contatos.php - Página para gerenciar contatos recebidos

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

// Processamento de ações (marcar como lido, excluir, responder)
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
        case 'mark_read':
            $contato_id = isset($data['contato_id']) ? (int)$data['contato_id'] : 0;
            
            if ($contato_id > 0) {
                $stmt = $conn->prepare("
                    UPDATE contatos SET lido = 1, data_leitura = NOW() 
                    WHERE id = ? AND cliente_id = ?
                ");
                $stmt->bind_param("ii", $contato_id, $cliente_id);
                
                if ($stmt->execute()) {
                    $response['success'] = true;
                    $response['message'] = 'Marcado como lido!';
                } else {
                    $response['message'] = 'Erro ao marcar como lido.';
                }
                $stmt->close();
            } else {
                $response['message'] = 'ID do contato inválido.';
            }
            break;
            
        case 'mark_unread':
            $contato_id = isset($data['contato_id']) ? (int)$data['contato_id'] : 0;
            
            if ($contato_id > 0) {
                $stmt = $conn->prepare("
                    UPDATE contatos SET lido = 0, data_leitura = NULL 
                    WHERE id = ? AND cliente_id = ?
                ");
                $stmt->bind_param("ii", $contato_id, $cliente_id);
                
                if ($stmt->execute()) {
                    $response['success'] = true;
                    $response['message'] = 'Marcado como não lido!';
                } else {
                    $response['message'] = 'Erro ao marcar como não lido.';
                }
                $stmt->close();
            } else {
                $response['message'] = 'ID do contato inválido.';
            }
            break;
            
        case 'delete':
            $contato_id = isset($data['contato_id']) ? (int)$data['contato_id'] : 0;
            
            if ($contato_id > 0) {
                $stmt = $conn->prepare("DELETE FROM contatos WHERE id = ? AND cliente_id = ?");
                $stmt->bind_param("ii", $contato_id, $cliente_id);
                
                if ($stmt->execute() && $stmt->affected_rows > 0) {
                    $response['success'] = true;
                    $response['message'] = 'Contato excluído com sucesso!';
                    logActivity($conn, 'cliente', $cliente_id, 'excluir_contato', "Contato ID $contato_id excluído");
                } else {
                    $response['message'] = 'Erro ao excluir contato.';
                }
                $stmt->close();
            } else {
                $response['message'] = 'ID do contato inválido.';
            }
            break;
            
        default:
            $response['message'] = 'Ação inválida.';
    }
    
    echo json_encode($response);
    exit();
}

// Filtros
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$data_filter = isset($_GET['data']) ? $_GET['data'] : '';
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$per_page = 20;
$offset = ($page - 1) * $per_page;

// Constrói a query com filtros
$where_conditions = ["cliente_id = ?"];
$params = [$cliente_id];
$param_types = "i";

if ($status_filter === 'lido') {
    $where_conditions[] = "lido = 1";
} elseif ($status_filter === 'nao_lido') {
    $where_conditions[] = "lido = 0";
}

if (!empty($data_filter)) {
    $where_conditions[] = "DATE(data_envio) = ?";
    $params[] = $data_filter;
    $param_types .= "s";
}

$where_clause = implode(" AND ", $where_conditions);

// Busca contatos com paginação
$stmt = $conn->prepare("
    SELECT * FROM contatos 
    WHERE $where_clause
    ORDER BY data_envio DESC
    LIMIT ? OFFSET ?
");

$params[] = $per_page;
$params[] = $offset;
$param_types .= "ii";

$stmt->bind_param($param_types, ...$params);
$stmt->execute();
$contatos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Conta total para paginação
$count_params = array_slice($params, 0, -2);
$count_types = substr($param_types, 0, -2);
$count_stmt = $conn->prepare("SELECT COUNT(*) as total FROM contatos WHERE $where_clause");
if (!empty($count_params)) {
    $count_stmt->bind_param($count_types, ...$count_params);
}
$count_stmt->execute();
$total_contatos = $count_stmt->get_result()->fetch_assoc()['total'];
$count_stmt->close();

$total_pages = ceil($total_contatos / $per_page);

// Estatísticas
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM contatos WHERE cliente_id = ?");
$stmt->bind_param("i", $cliente_id);
$stmt->execute();
$total_todos = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM contatos WHERE cliente_id = ? AND lido = 0");
$stmt->bind_param("i", $cliente_id);
$stmt->execute();
$total_nao_lidos = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

$total_lidos = $total_todos - $total_nao_lidos;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contatos - CardPro</title>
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
        .contato-card {
            transition: all 0.3s ease;
        }
        .contato-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }
        .contato-nao-lido {
            border-left: 4px solid #3b82f6;
            background-color: #f8fafc;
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
                <a href="/servicos" class="flex items-center p-3 rounded-lg hover:bg-white hover:bg-opacity-10 transition-colors">
                    <i class="fas fa-briefcase mr-3"></i>
                    Serviços
                </a>
                <a href="/agendamentos" class="flex items-center p-3 rounded-lg hover:bg-white hover:bg-opacity-10 transition-colors">
                    <i class="fas fa-calendar mr-3"></i>
                    Agendamentos
                </a>
                <a href="/contatos" class="flex items-center p-3 rounded-lg bg-white bg-opacity-20">
                    <i class="fas fa-envelope mr-3"></i>
                    Contatos
                    <?php if ($total_nao_lidos > 0): ?>
                        <span class="ml-2 bg-red-500 text-white text-xs px-2 py-1 rounded-full">
                            <?= $total_nao_lidos; ?>
                        </span>
                    <?php endif; ?>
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
                        <h2 class="text-2xl font-bold text-gray-800">Contatos</h2>
                        <p class="text-gray-600">Mensagens recebidas através do seu cartão digital</p>
                    </div>
                </div>
            </div>
            
            <!-- Estatísticas -->
            <div class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                    <div class="bg-white p-4 rounded-lg shadow-sm">
                        <div class="flex items-center">
                            <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center mr-3">
                                <i class="fas fa-envelope text-blue-600"></i>
                            </div>
                            <div>
                                <p class="text-gray-600 text-sm">Total</p>
                                <p class="text-xl font-bold text-gray-800"><?= $total_todos; ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bg-white p-4 rounded-lg shadow-sm">
                        <div class="flex items-center">
                            <div class="w-10 h-10 bg-red-100 rounded-lg flex items-center justify-center mr-3">
                                <i class="fas fa-envelope text-red-600"></i>
                            </div>
                            <div>
                                <p class="text-gray-600 text-sm">Não Lidos</p>
                                <p class="text-xl font-bold text-gray-800"><?= $total_nao_lidos; ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bg-white p-4 rounded-lg shadow-sm">
                        <div class="flex items-center">
                            <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center mr-3">
                                <i class="fas fa-envelope-open text-green-600"></i>
                            </div>
                            <div>
                                <p class="text-gray-600 text-sm">Lidos</p>
                                <p class="text-xl font-bold text-gray-800"><?= $total_lidos; ?></p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Filtros -->
                <div class="bg-white p-6 rounded-lg shadow-sm mb-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Filtros</h3>
                    <form method="GET" class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-gray-700 font-medium mb-2">Status</label>
                            <select name="status" class="w-full border border-gray-300 rounded-lg p-3 focus:outline-none focus:border-blue-500">
                                <option value="">Todos</option>
                                <option value="nao_lido" <?= $status_filter === 'nao_lido' ? 'selected' : ''; ?>>Não lidos</option>
                                <option value="lido" <?= $status_filter === 'lido' ? 'selected' : ''; ?>>Lidos</option>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-gray-700 font-medium mb-2">Data</label>
                            <input 
                                type="date" 
                                name="data" 
                                value="<?= htmlspecialchars($data_filter); ?>"
                                class="w-full border border-gray-300 rounded-lg p-3 focus:outline-none focus:border-blue-500"
                            >
                        </div>
                        
                        <div class="flex items-end space-x-2">
                            <button 
                                type="submit"
                                class="bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition-colors"
                            >
                                <i class="fas fa-search mr-2"></i>
                                Filtrar
                            </button>
                            <a 
                                href="/contatos"
                                class="bg-gray-300 text-gray-700 px-6 py-3 rounded-lg hover:bg-gray-400 transition-colors"
                            >
                                Limpar
                            </a>
                        </div>
                    </form>
                </div>
                
                <!-- Lista de contatos -->
                <?php if (empty($contatos)): ?>
                    <div class="bg-white rounded-lg shadow-sm p-12 text-center">
                        <div class="w-24 h-24 bg-gray-200 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i class="fas fa-envelope text-gray-400 text-3xl"></i>
                        </div>
                        <h3 class="text-xl font-semibold text-gray-800 mb-2">Nenhum contato encontrado</h3>
                        <p class="text-gray-600">
                            <?php if (!empty($status_filter) || !empty($data_filter)): ?>
                                Tente ajustar os filtros para ver mais resultados.
                            <?php else: ?>
                                As mensagens enviadas através do seu cartão digital aparecerão aqui.
                            <?php endif; ?>
                        </p>
                    </div>
                <?php else: ?>
                    <div class="bg-white rounded-lg shadow-sm">
                        <div class="p-6 border-b">
                            <h3 class="text-lg font-semibold text-gray-800">
                                Mensagens (<?= $total_contatos; ?>)
                            </h3>
                        </div>
                        
                        <div class="divide-y divide-gray-200">
                            <?php foreach ($contatos as $contato): ?>
                                <div class="contato-card p-6 <?= !$contato['lido'] ? 'contato-nao-lido' : ''; ?>">
                                    <div class="flex items-start justify-between">
                                        <div class="flex-1">
                                            <div class="flex items-center mb-2">
                                                <h4 class="text-lg font-semibold text-gray-800 mr-3">
                                                    <?= htmlspecialchars($contato['nome']); ?>
                                                </h4>
                                                <?php if (!$contato['lido']): ?>
                                                    <span class="px-2 py-1 text-xs bg-blue-100 text-blue-800 rounded-full">
                                                        Novo
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                            
                                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm text-gray-600 mb-3">
                                                <div class="flex items-center">
                                                    <i class="fas fa-phone mr-2"></i>
                                                    <a href="tel:<?= htmlspecialchars($contato['telefone']); ?>" 
                                                       class="hover:text-blue-600">
                                                        <?= htmlspecialchars($contato['telefone']); ?>
                                                    </a>
                                                </div>
                                                <div class="flex items-center">
                                                    <i class="fas fa-envelope mr-2"></i>
                                                    <a href="mailto:<?= htmlspecialchars($contato['email']); ?>" 
                                                       class="hover:text-blue-600">
                                                        <?= htmlspecialchars($contato['email']); ?>
                                                    </a>
                                                </div>
                                            </div>
                                            
                                            <div class="bg-gray-50 p-4 rounded-lg mb-3">
                                                <p class="text-gray-700">
                                                    <?= nl2br(htmlspecialchars($contato['mensagem'])); ?>
                                                </p>
                                            </div>
                                            
                                            <div class="flex items-center justify-between text-xs text-gray-500">
                                                <span>
                                                    Enviado em <?= formatDateTime($contato['data_envio']); ?>
                                                </span>
                                                <?php if ($contato['lido'] && $contato['data_leitura']): ?>
                                                    <span>
                                                        Lido em <?= formatDateTime($contato['data_leitura']); ?>
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        
                                        <div class="flex items-center space-x-2 ml-4">
                                            <?php if (!$contato['lido']): ?>
                                                <button 
                                                    onclick="markAsRead(<?= $contato['id']; ?>)"
                                                    class="p-2 text-gray-600 hover:text-green-600 hover:bg-green-50 rounded-lg transition-colors"
                                                    title="Marcar como lido"
                                                >
                                                    <i class="fas fa-check"></i>
                                                </button>
                                            <?php else: ?>
                                                <button 
                                                    onclick="markAsUnread(<?= $contato['id']; ?>)"
                                                    class="p-2 text-gray-600 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition-colors"
                                                    title="Marcar como não lido"
                                                >
                                                    <i class="fas fa-envelope"></i>
                                                </button>
                                            <?php endif; ?>
                                            
                                            <a 
                                                href="https://wa.me/<?= preg_replace('/\D/', '', $contato['telefone']); ?>?text=Olá <?= urlencode($contato['nome']); ?>! Recebi sua mensagem através do meu cartão digital."
                                                target="_blank"
                                                class="p-2 text-gray-600 hover:text-green-600 hover:bg-green-50 rounded-lg transition-colors"
                                                title="Responder via WhatsApp"
                                            >
                                                <i class="fab fa-whatsapp"></i>
                                            </a>
                                            
                                            <button 
                                                onclick="deleteContato(<?= $contato['id']; ?>, '<?= htmlspecialchars($contato['nome']); ?>')"
                                                class="p-2 text-gray-600 hover:text-red-600 hover:bg-red-50 rounded-lg transition-colors"
                                                title="Excluir"
                                            >
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <!-- Paginação -->
                        <?php if ($total_pages > 1): ?>
                            <div class="p-6 border-t">
                                <div class="flex justify-center">
                                    <nav class="flex space-x-2">
                                        <?php if ($page > 1): ?>
                                            <a href="?page=<?= $page - 1; ?>&status=<?= urlencode($status_filter); ?>&data=<?= urlencode($data_filter); ?>" 
                                               class="px-3 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300">
                                                Anterior
                                            </a>
                                        <?php endif; ?>
                                        
                                        <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                                            <a href="?page=<?= $i; ?>&status=<?= urlencode($status_filter); ?>&data=<?= urlencode($data_filter); ?>" 
                                               class="px-3 py-2 <?= $i === $page ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?> rounded-lg">
                                                <?= $i; ?>
                                            </a>
                                        <?php endfor; ?>
                                        
                                        <?php if ($page < $total_pages): ?>
                                            <a href="?page=<?= $page + 1; ?>&status=<?= urlencode($status_filter); ?>&data=<?= urlencode($data_filter); ?>" 
                                               class="px-3 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300">
                                                Próxima
                                            </a>
                                        <?php endif; ?>
                                    </nav>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        function markAsRead(contatoId) {
            fetch(window.location.href, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    action: 'mark_read',
                    contato_id: contatoId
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
                alert('Erro ao marcar como lido.');
            });
        }
        
        function markAsUnread(contatoId) {
            fetch(window.location.href, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    action: 'mark_unread',
                    contato_id: contatoId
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
                alert('Erro ao marcar como não lido.');
            });
        }
        
        function deleteContato(id, nome) {
            if (confirm(`Tem certeza que deseja excluir a mensagem de "${nome}"?`)) {
                fetch(window.location.href, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        action: 'delete',
                        contato_id: id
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
                    alert('Erro ao excluir contato.');
                });
            }
        }
    </script>
</body>
</html>

