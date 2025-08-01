<?php
// pages/cliente/agendamentos.php - Página para gerenciar agendamentos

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

// Processamento de ações (atualizar status, excluir)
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
        case 'update_status':
            $agendamento_id = isset($data['agendamento_id']) ? (int)$data['agendamento_id'] : 0;
            $status = isset($data['status']) ? $data['status'] : '';
            
            $status_validos = ['pendente', 'confirmado', 'cancelado', 'concluido'];
            
            if ($agendamento_id > 0 && in_array($status, $status_validos)) {
                $stmt = $conn->prepare("
                    UPDATE agendamentos SET status = ?, data_atualizacao = NOW() 
                    WHERE id = ? AND cliente_id = ?
                ");
                $stmt->bind_param("sii", $status, $agendamento_id, $cliente_id);
                
                if ($stmt->execute() && $stmt->affected_rows > 0) {
                    $response['success'] = true;
                    $response['message'] = 'Status atualizado com sucesso!';
                    logActivity($conn, 'cliente', $cliente_id, 'atualizar_agendamento', "Status do agendamento ID $agendamento_id alterado para $status");
                } else {
                    $response['message'] = 'Erro ao atualizar status.';
                }
                $stmt->close();
            } else {
                $response['message'] = 'Dados inválidos.';
            }
            break;
            
        case 'delete':
            $agendamento_id = isset($data['agendamento_id']) ? (int)$data['agendamento_id'] : 0;
            
            if ($agendamento_id > 0) {
                $stmt = $conn->prepare("DELETE FROM agendamentos WHERE id = ? AND cliente_id = ?");
                $stmt->bind_param("ii", $agendamento_id, $cliente_id);
                
                if ($stmt->execute() && $stmt->affected_rows > 0) {
                    $response['success'] = true;
                    $response['message'] = 'Agendamento excluído com sucesso!';
                    logActivity($conn, 'cliente', $cliente_id, 'excluir_agendamento', "Agendamento ID $agendamento_id excluído");
                } else {
                    $response['message'] = 'Erro ao excluir agendamento.';
                }
                $stmt->close();
            } else {
                $response['message'] = 'ID do agendamento inválido.';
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
$where_conditions = ["a.cliente_id = ?"];
$params = [$cliente_id];
$param_types = "i";

if (!empty($status_filter)) {
    $where_conditions[] = "a.status = ?";
    $params[] = $status_filter;
    $param_types .= "s";
}

if (!empty($data_filter)) {
    $where_conditions[] = "DATE(a.data_agendamento) = ?";
    $params[] = $data_filter;
    $param_types .= "s";
}

$where_clause = implode(" AND ", $where_conditions);

// Busca agendamentos com paginação
$stmt = $conn->prepare("
    SELECT a.*, s.nome as servico_nome, s.preco as servico_preco, s.duracao as servico_duracao
    FROM agendamentos a 
    LEFT JOIN servicos s ON a.servico_id = s.id 
    WHERE $where_clause
    ORDER BY a.data_agendamento DESC, a.hora_agendamento DESC
    LIMIT ? OFFSET ?
");

$params[] = $per_page;
$params[] = $offset;
$param_types .= "ii";

$stmt->bind_param($param_types, ...$params);
$stmt->execute();
$agendamentos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Conta total para paginação
$count_stmt = $conn->prepare("
    SELECT COUNT(*) as total 
    FROM agendamentos a 
    WHERE " . implode(" AND ", array_slice($where_conditions, 0, -2))
);
if (count($params) > 3) {
    $count_params = array_slice($params, 0, -2);
    $count_types = substr($param_types, 0, -2);
    $count_stmt->bind_param($count_types, ...$count_params);
}
$count_stmt->execute();
$total_agendamentos = $count_stmt->get_result()->fetch_assoc()['total'];
$count_stmt->close();

$total_pages = ceil($total_agendamentos / $per_page);

// Estatísticas rápidas
$stats = [];
$status_list = ['pendente', 'confirmado', 'cancelado', 'concluido'];
foreach ($status_list as $status) {
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM agendamentos WHERE cliente_id = ? AND status = ?");
    $stmt->bind_param("is", $cliente_id, $status);
    $stmt->execute();
    $stats[$status] = $stmt->get_result()->fetch_assoc()['total'];
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agendamentos - CardPro</title>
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
        .agendamento-card {
            transition: all 0.3s ease;
        }
        .agendamento-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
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
                <a href="/agendamentos" class="flex items-center p-3 rounded-lg bg-white bg-opacity-20">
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
                        <h2 class="text-2xl font-bold text-gray-800">Agendamentos</h2>
                        <p class="text-gray-600">Gerencie os agendamentos recebidos</p>
                    </div>
                </div>
            </div>
            
            <!-- Estatísticas -->
            <div class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                    <div class="bg-white p-4 rounded-lg shadow-sm">
                        <div class="flex items-center">
                            <div class="w-10 h-10 bg-yellow-100 rounded-lg flex items-center justify-center mr-3">
                                <i class="fas fa-clock text-yellow-600"></i>
                            </div>
                            <div>
                                <p class="text-gray-600 text-sm">Pendentes</p>
                                <p class="text-xl font-bold text-gray-800"><?= $stats['pendente']; ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bg-white p-4 rounded-lg shadow-sm">
                        <div class="flex items-center">
                            <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center mr-3">
                                <i class="fas fa-check text-green-600"></i>
                            </div>
                            <div>
                                <p class="text-gray-600 text-sm">Confirmados</p>
                                <p class="text-xl font-bold text-gray-800"><?= $stats['confirmado']; ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bg-white p-4 rounded-lg shadow-sm">
                        <div class="flex items-center">
                            <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center mr-3">
                                <i class="fas fa-check-double text-blue-600"></i>
                            </div>
                            <div>
                                <p class="text-gray-600 text-sm">Concluídos</p>
                                <p class="text-xl font-bold text-gray-800"><?= $stats['concluido']; ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bg-white p-4 rounded-lg shadow-sm">
                        <div class="flex items-center">
                            <div class="w-10 h-10 bg-red-100 rounded-lg flex items-center justify-center mr-3">
                                <i class="fas fa-times text-red-600"></i>
                            </div>
                            <div>
                                <p class="text-gray-600 text-sm">Cancelados</p>
                                <p class="text-xl font-bold text-gray-800"><?= $stats['cancelado']; ?></p>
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
                                <option value="">Todos os status</option>
                                <option value="pendente" <?= $status_filter === 'pendente' ? 'selected' : ''; ?>>Pendente</option>
                                <option value="confirmado" <?= $status_filter === 'confirmado' ? 'selected' : ''; ?>>Confirmado</option>
                                <option value="concluido" <?= $status_filter === 'concluido' ? 'selected' : ''; ?>>Concluído</option>
                                <option value="cancelado" <?= $status_filter === 'cancelado' ? 'selected' : ''; ?>>Cancelado</option>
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
                                href="/agendamentos"
                                class="bg-gray-300 text-gray-700 px-6 py-3 rounded-lg hover:bg-gray-400 transition-colors"
                            >
                                Limpar
                            </a>
                        </div>
                    </form>
                </div>
                
                <!-- Lista de agendamentos -->
                <?php if (empty($agendamentos)): ?>
                    <div class="bg-white rounded-lg shadow-sm p-12 text-center">
                        <div class="w-24 h-24 bg-gray-200 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i class="fas fa-calendar text-gray-400 text-3xl"></i>
                        </div>
                        <h3 class="text-xl font-semibold text-gray-800 mb-2">Nenhum agendamento encontrado</h3>
                        <p class="text-gray-600">
                            <?php if (!empty($status_filter) || !empty($data_filter)): ?>
                                Tente ajustar os filtros para ver mais resultados.
                            <?php else: ?>
                                Os agendamentos feitos através do seu cartão digital aparecerão aqui.
                            <?php endif; ?>
                        </p>
                    </div>
                <?php else: ?>
                    <div class="bg-white rounded-lg shadow-sm">
                        <div class="p-6 border-b">
                            <h3 class="text-lg font-semibold text-gray-800">
                                Agendamentos (<?= $total_agendamentos; ?>)
                            </h3>
                        </div>
                        
                        <div class="divide-y divide-gray-200">
                            <?php foreach ($agendamentos as $agendamento): ?>
                                <div class="agendamento-card p-6">
                                    <div class="flex items-start justify-between">
                                        <div class="flex-1">
                                            <div class="flex items-center mb-2">
                                                <h4 class="text-lg font-semibold text-gray-800 mr-3">
                                                    <?= htmlspecialchars($agendamento['nome_cliente']); ?>
                                                </h4>
                                                <span class="px-3 py-1 text-xs rounded-full 
                                                    <?php
                                                    switch($agendamento['status']) {
                                                        case 'confirmado': echo 'bg-green-100 text-green-800'; break;
                                                        case 'pendente': echo 'bg-yellow-100 text-yellow-800'; break;
                                                        case 'cancelado': echo 'bg-red-100 text-red-800'; break;
                                                        case 'concluido': echo 'bg-blue-100 text-blue-800'; break;
                                                        default: echo 'bg-gray-100 text-gray-800';
                                                    }
                                                    ?>">
                                                    <?= ucfirst($agendamento['status']); ?>
                                                </span>
                                            </div>
                                            
                                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 text-sm text-gray-600 mb-3">
                                                <div class="flex items-center">
                                                    <i class="fas fa-calendar mr-2"></i>
                                                    <?= formatDate($agendamento['data_agendamento']); ?>
                                                </div>
                                                <div class="flex items-center">
                                                    <i class="fas fa-clock mr-2"></i>
                                                    <?= substr($agendamento['hora_agendamento'], 0, 5); ?>
                                                </div>
                                                <div class="flex items-center">
                                                    <i class="fas fa-phone mr-2"></i>
                                                    <?= htmlspecialchars($agendamento['telefone_cliente']); ?>
                                                </div>
                                                <?php if ($agendamento['servico_nome']): ?>
                                                <div class="flex items-center">
                                                    <i class="fas fa-briefcase mr-2"></i>
                                                    <?= htmlspecialchars($agendamento['servico_nome']); ?>
                                                    <?php if ($agendamento['servico_preco'] > 0): ?>
                                                        - R$ <?= number_format($agendamento['servico_preco'], 2, ',', '.'); ?>
                                                    <?php endif; ?>
                                                </div>
                                                <?php endif; ?>
                                            </div>
                                            
                                            <?php if ($agendamento['observacoes']): ?>
                                                <div class="bg-gray-50 p-3 rounded-lg mb-3">
                                                    <p class="text-sm text-gray-700">
                                                        <strong>Observações:</strong> <?= htmlspecialchars($agendamento['observacoes']); ?>
                                                    </p>
                                                </div>
                                            <?php endif; ?>
                                            
                                            <p class="text-xs text-gray-500">
                                                Agendado em <?= formatDateTime($agendamento['data_registro']); ?>
                                            </p>
                                        </div>
                                        
                                        <div class="flex items-center space-x-2 ml-4">
                                            <!-- Dropdown de status -->
                                            <select 
                                                onchange="updateStatus(<?= $agendamento['id']; ?>, this.value)"
                                                class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-blue-500"
                                            >
                                                <option value="pendente" <?= $agendamento['status'] === 'pendente' ? 'selected' : ''; ?>>Pendente</option>
                                                <option value="confirmado" <?= $agendamento['status'] === 'confirmado' ? 'selected' : ''; ?>>Confirmado</option>
                                                <option value="concluido" <?= $agendamento['status'] === 'concluido' ? 'selected' : ''; ?>>Concluído</option>
                                                <option value="cancelado" <?= $agendamento['status'] === 'cancelado' ? 'selected' : ''; ?>>Cancelado</option>
                                            </select>
                                            
                                            <button 
                                                onclick="deleteAgendamento(<?= $agendamento['id']; ?>, '<?= htmlspecialchars($agendamento['nome_cliente']); ?>')"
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
        function updateStatus(agendamentoId, status) {
            fetch(window.location.href, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    action: 'update_status',
                    agendamento_id: agendamentoId,
                    status: status
                })
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    location.reload();
                } else {
                    alert('Erro: ' + result.message);
                    location.reload();
                }
            })
            .catch(error => {
                console.error('Erro:', error);
                alert('Erro ao atualizar status.');
                location.reload();
            });
        }
        
        function deleteAgendamento(id, nome) {
            if (confirm(`Tem certeza que deseja excluir o agendamento de "${nome}"?`)) {
                fetch(window.location.href, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        action: 'delete',
                        agendamento_id: id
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
                    alert('Erro ao excluir agendamento.');
                });
            }
        }
    </script>
</body>
</html>

