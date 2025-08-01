<?php
// superadmin/clientes.php - Gerenciamento de clientes
session_start();

// Verifica se está logado
if (!isset($_SESSION['superadmin_logged_in']) || $_SESSION['superadmin_logged_in'] !== true) {
    header('Location: index.php');
    exit();
}

require_once __DIR__ . '/../config/database.php';

// Processamento de ações
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_status') {
        $cliente_id = (int)$_POST['cliente_id'];
        $status = $_POST['status'];
        
        $stmt = $conn->prepare("UPDATE clientes SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $status, $cliente_id);
        $stmt->execute();
        $stmt->close();
        
        header('Location: clientes.php?msg=status_updated');
        exit();
    }
    
    if ($action === 'update_plano') {
        $cliente_id = (int)$_POST['cliente_id'];
        $plano_id = (int)$_POST['plano_id'];
        
        $stmt = $conn->prepare("UPDATE clientes SET plano_id = ? WHERE id = ?");
        $stmt->bind_param("ii", $plano_id, $cliente_id);
        $stmt->execute();
        $stmt->close();
        
        header('Location: clientes.php?msg=plano_updated');
        exit();
    }
}

// Filtros
$filtro_status = $_GET['status'] ?? '';
$filtro_plano = $_GET['plano'] ?? '';
$busca = $_GET['busca'] ?? '';

// Construção da query
$where_conditions = [];
$params = [];
$types = '';

if ($filtro_status) {
    $where_conditions[] = "c.status = ?";
    $params[] = $filtro_status;
    $types .= 's';
}

if ($filtro_plano) {
    $where_conditions[] = "c.plano_id = ?";
    $params[] = $filtro_plano;
    $types .= 'i';
}

if ($busca) {
    $where_conditions[] = "(c.nome LIKE ? OR c.email LIKE ? OR c.slug LIKE ?)";
    $busca_param = "%$busca%";
    $params[] = $busca_param;
    $params[] = $busca_param;
    $params[] = $busca_param;
    $types .= 'sss';
}

$where_clause = '';
if (!empty($where_conditions)) {
    $where_clause = 'WHERE ' . implode(' AND ', $where_conditions);
}

// Busca clientes
$query = "
    SELECT c.*, p.nome as plano_nome, p.preco_mensal, p.preco_anual
    FROM clientes c 
    LEFT JOIN planos p ON c.plano_id = p.id 
    $where_clause
    ORDER BY c.created_at DESC
";

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$clientes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Busca planos para filtros e seleção
$planos = $conn->query("SELECT * FROM planos ORDER BY ordem ASC")->fetch_all(MYSQLI_ASSOC);

$conn->close();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SuperAdmin - Clientes</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        body {
            font-family: 'Poppins', sans-serif;
        }
        .sidebar {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
        }
    </style>
</head>
<body class="bg-gray-100">
    <div class="flex h-screen">
        <!-- Sidebar -->
        <div class="sidebar w-64 text-white p-6">
            <div class="flex items-center mb-8">
                <div class="w-10 h-10 bg-white bg-opacity-20 rounded-lg flex items-center justify-center mr-3">
                    <i class="fas fa-crown text-white"></i>
                </div>
                <div>
                    <h1 class="text-xl font-bold">SuperAdmin</h1>
                    <p class="text-blue-200 text-sm"><?= htmlspecialchars($_SESSION['superadmin_nome']); ?></p>
                </div>
            </div>
            
            <nav class="space-y-2">
                <a href="dashboard.php" class="flex items-center p-3 rounded-lg hover:bg-white hover:bg-opacity-10 transition-colors">
                    <i class="fas fa-chart-bar mr-3"></i>
                    Dashboard
                </a>
                <a href="clientes.php" class="flex items-center p-3 rounded-lg bg-white bg-opacity-20">
                    <i class="fas fa-users mr-3"></i>
                    Clientes
                </a>
                <a href="planos.php" class="flex items-center p-3 rounded-lg hover:bg-white hover:bg-opacity-10 transition-colors">
                    <i class="fas fa-tags mr-3"></i>
                    Planos
                </a>
                <a href="assinaturas.php" class="flex items-center p-3 rounded-lg hover:bg-white hover:bg-opacity-10 transition-colors">
                    <i class="fas fa-credit-card mr-3"></i>
                    Assinaturas
                </a>
                <a href="configuracoes.php" class="flex items-center p-3 rounded-lg hover:bg-white hover:bg-opacity-10 transition-colors">
                    <i class="fas fa-cog mr-3"></i>
                    Configurações
                </a>
                <a href="logout.php" class="flex items-center p-3 rounded-lg hover:bg-red-500 hover:bg-opacity-20 transition-colors">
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
                    <h2 class="text-2xl font-bold text-gray-800">Gerenciar Clientes</h2>
                    <div class="text-sm text-gray-600">
                        Total: <?= count($clientes); ?> cliente(s)
                    </div>
                </div>
            </div>
            
            <!-- Filtros -->
            <div class="bg-white border-b p-6">
                <form method="GET" class="flex flex-wrap gap-4 items-end">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Buscar</label>
                        <input 
                            type="text" 
                            name="busca" 
                            value="<?= htmlspecialchars($busca); ?>"
                            placeholder="Nome, email ou slug..."
                            class="border border-gray-300 rounded-lg px-3 py-2 w-64"
                        >
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                        <select name="status" class="border border-gray-300 rounded-lg px-3 py-2">
                            <option value="">Todos</option>
                            <option value="ativo" <?= $filtro_status === 'ativo' ? 'selected' : ''; ?>>Ativo</option>
                            <option value="suspenso" <?= $filtro_status === 'suspenso' ? 'selected' : ''; ?>>Suspenso</option>
                            <option value="cancelado" <?= $filtro_status === 'cancelado' ? 'selected' : ''; ?>>Cancelado</option>
                            <option value="trial" <?= $filtro_status === 'trial' ? 'selected' : ''; ?>>Trial</option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Plano</label>
                        <select name="plano" class="border border-gray-300 rounded-lg px-3 py-2">
                            <option value="">Todos</option>
                            <?php foreach ($planos as $plano): ?>
                                <option value="<?= $plano['id']; ?>" <?= $filtro_plano == $plano['id'] ? 'selected' : ''; ?>>
                                    <?= htmlspecialchars($plano['nome']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
                        <i class="fas fa-search mr-2"></i>Filtrar
                    </button>
                    
                    <a href="clientes.php" class="bg-gray-500 text-white px-4 py-2 rounded-lg hover:bg-gray-600">
                        <i class="fas fa-times mr-2"></i>Limpar
                    </a>
                </form>
            </div>
            
            <!-- Lista de clientes -->
            <div class="p-6">
                <?php if (isset($_GET['msg'])): ?>
                    <div class="mb-4 p-4 bg-green-100 border border-green-400 text-green-700 rounded-lg">
                        <?php if ($_GET['msg'] === 'status_updated'): ?>
                            Status do cliente atualizado com sucesso!
                        <?php elseif ($_GET['msg'] === 'plano_updated'): ?>
                            Plano do cliente atualizado com sucesso!
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                
                <div class="bg-white rounded-lg shadow-sm overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Cliente</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Slug</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Plano</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Cadastro</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Ações</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php foreach ($clientes as $cliente): ?>
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div>
                                                <div class="text-sm font-medium text-gray-900"><?= htmlspecialchars($cliente['nome']); ?></div>
                                                <div class="text-sm text-gray-500"><?= htmlspecialchars($cliente['email']); ?></div>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <a href="/<?= htmlspecialchars($cliente['slug']); ?>" target="_blank" class="text-blue-600 hover:text-blue-800">
                                                <?= htmlspecialchars($cliente['slug']); ?>
                                                <i class="fas fa-external-link-alt ml-1 text-xs"></i>
                                            </a>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="text-sm text-gray-900"><?= htmlspecialchars($cliente['plano_nome'] ?: 'N/A'); ?></div>
                                            <?php if ($cliente['preco_mensal'] > 0): ?>
                                                <div class="text-xs text-gray-500">R$ <?= number_format($cliente['preco_mensal'], 2, ',', '.'); ?>/mês</div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full 
                                                <?php
                                                switch($cliente['status']) {
                                                    case 'ativo': echo 'bg-green-100 text-green-800'; break;
                                                    case 'suspenso': echo 'bg-yellow-100 text-yellow-800'; break;
                                                    case 'cancelado': echo 'bg-red-100 text-red-800'; break;
                                                    case 'trial': echo 'bg-blue-100 text-blue-800'; break;
                                                    default: echo 'bg-gray-100 text-gray-800';
                                                }
                                                ?>">
                                                <?= ucfirst($cliente['status']); ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            <?= date('d/m/Y', strtotime($cliente['created_at'])); ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                            <div class="flex space-x-2">
                                                <!-- Alterar Status -->
                                                <form method="POST" class="inline">
                                                    <input type="hidden" name="action" value="update_status">
                                                    <input type="hidden" name="cliente_id" value="<?= $cliente['id']; ?>">
                                                    <select name="status" onchange="this.form.submit()" class="text-xs border border-gray-300 rounded px-2 py-1">
                                                        <option value="ativo" <?= $cliente['status'] === 'ativo' ? 'selected' : ''; ?>>Ativo</option>
                                                        <option value="suspenso" <?= $cliente['status'] === 'suspenso' ? 'selected' : ''; ?>>Suspenso</option>
                                                        <option value="cancelado" <?= $cliente['status'] === 'cancelado' ? 'selected' : ''; ?>>Cancelado</option>
                                                        <option value="trial" <?= $cliente['status'] === 'trial' ? 'selected' : ''; ?>>Trial</option>
                                                    </select>
                                                </form>
                                                
                                                <!-- Alterar Plano -->
                                                <form method="POST" class="inline">
                                                    <input type="hidden" name="action" value="update_plano">
                                                    <input type="hidden" name="cliente_id" value="<?= $cliente['id']; ?>">
                                                    <select name="plano_id" onchange="this.form.submit()" class="text-xs border border-gray-300 rounded px-2 py-1">
                                                        <?php foreach ($planos as $plano): ?>
                                                            <option value="<?= $plano['id']; ?>" <?= $cliente['plano_id'] == $plano['id'] ? 'selected' : ''; ?>>
                                                                <?= htmlspecialchars($plano['nome']); ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <?php if (empty($clientes)): ?>
                        <div class="text-center py-12">
                            <i class="fas fa-users text-4xl text-gray-400 mb-4"></i>
                            <p class="text-gray-500">Nenhum cliente encontrado com os filtros aplicados.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>

