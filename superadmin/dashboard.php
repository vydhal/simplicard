<?php
// superadmin/dashboard.php - Dashboard do superadmin
session_start();

// Verifica se está logado
if (!isset($_SESSION['superadmin_logged_in']) || $_SESSION['superadmin_logged_in'] !== true) {
    header('Location: index.php');
    exit();
}

require_once __DIR__ . '/../config/database.php';

// Busca estatísticas gerais
$stats = [];

// Total de clientes
$result = $conn->query("SELECT COUNT(*) as total FROM clientes");
$stats['total_clientes'] = $result->fetch_assoc()['total'];

// Clientes ativos
$result = $conn->query("SELECT COUNT(*) as total FROM clientes WHERE status = 'ativo'");
$stats['clientes_ativos'] = $result->fetch_assoc()['total'];

// Total de assinaturas ativas
$result = $conn->query("SELECT COUNT(*) as total FROM assinaturas WHERE status = 'ativa'");
$stats['assinaturas_ativas'] = $result->fetch_assoc()['total'];

// Receita mensal (estimativa)
$result = $conn->query("
    SELECT SUM(p.preco_mensal) as receita 
    FROM assinaturas a 
    INNER JOIN planos p ON a.plano_id = p.id 
    WHERE a.status = 'ativa' AND a.tipo = 'mensal'
");
$receita_mensal = $result->fetch_assoc()['receita'] ?: 0;

$result = $conn->query("
    SELECT SUM(p.preco_anual/12) as receita 
    FROM assinaturas a 
    INNER JOIN planos p ON a.plano_id = p.id 
    WHERE a.status = 'ativa' AND a.tipo = 'anual'
");
$receita_anual_mensal = $result->fetch_assoc()['receita'] ?: 0;

$stats['receita_mensal'] = $receita_mensal + $receita_anual_mensal;

// Últimos clientes cadastrados
$stmt = $conn->prepare("
    SELECT c.*, p.nome as plano_nome 
    FROM clientes c 
    LEFT JOIN planos p ON c.plano_id = p.id 
    ORDER BY c.created_at DESC 
    LIMIT 10
");
$stmt->execute();
$ultimos_clientes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Distribuição por planos
$stmt = $conn->prepare("
    SELECT p.nome, COUNT(c.id) as total 
    FROM planos p 
    LEFT JOIN clientes c ON p.id = c.plano_id 
    GROUP BY p.id, p.nome 
    ORDER BY total DESC
");
$stmt->execute();
$distribuicao_planos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$conn->close();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SuperAdmin - Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        body {
            font-family: 'Poppins', sans-serif;
        }
        .sidebar {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
        }
        .stat-card {
            transition: all 0.3s ease;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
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
                <a href="dashboard.php" class="flex items-center p-3 rounded-lg bg-white bg-opacity-20">
                    <i class="fas fa-chart-bar mr-3"></i>
                    Dashboard
                </a>
                <a href="clientes.php" class="flex items-center p-3 rounded-lg hover:bg-white hover:bg-opacity-10 transition-colors">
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
                    <h2 class="text-2xl font-bold text-gray-800">Dashboard</h2>
                    <div class="flex items-center space-x-4">
                        <span class="text-gray-600">Último acesso: <?= date('d/m/Y H:i'); ?></span>
                    </div>
                </div>
            </div>
            
            <!-- Estatísticas -->
            <div class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                    <div class="stat-card bg-white p-6 rounded-lg shadow-sm">
                        <div class="flex items-center">
                            <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center">
                                <i class="fas fa-users text-blue-600 text-xl"></i>
                            </div>
                            <div class="ml-4">
                                <p class="text-gray-600 text-sm">Total de Clientes</p>
                                <p class="text-2xl font-bold text-gray-800"><?= number_format($stats['total_clientes']); ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="stat-card bg-white p-6 rounded-lg shadow-sm">
                        <div class="flex items-center">
                            <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center">
                                <i class="fas fa-user-check text-green-600 text-xl"></i>
                            </div>
                            <div class="ml-4">
                                <p class="text-gray-600 text-sm">Clientes Ativos</p>
                                <p class="text-2xl font-bold text-gray-800"><?= number_format($stats['clientes_ativos']); ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="stat-card bg-white p-6 rounded-lg shadow-sm">
                        <div class="flex items-center">
                            <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center">
                                <i class="fas fa-credit-card text-purple-600 text-xl"></i>
                            </div>
                            <div class="ml-4">
                                <p class="text-gray-600 text-sm">Assinaturas Ativas</p>
                                <p class="text-2xl font-bold text-gray-800"><?= number_format($stats['assinaturas_ativas']); ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="stat-card bg-white p-6 rounded-lg shadow-sm">
                        <div class="flex items-center">
                            <div class="w-12 h-12 bg-yellow-100 rounded-lg flex items-center justify-center">
                                <i class="fas fa-dollar-sign text-yellow-600 text-xl"></i>
                            </div>
                            <div class="ml-4">
                                <p class="text-gray-600 text-sm">Receita Mensal</p>
                                <p class="text-2xl font-bold text-gray-800">R$ <?= number_format($stats['receita_mensal'], 2, ',', '.'); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <!-- Últimos clientes -->
                    <div class="bg-white p-6 rounded-lg shadow-sm">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">Últimos Clientes</h3>
                        <div class="space-y-3">
                            <?php foreach ($ultimos_clientes as $cliente): ?>
                                <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                                    <div>
                                        <p class="font-medium text-gray-800"><?= htmlspecialchars($cliente['nome']); ?></p>
                                        <p class="text-sm text-gray-600"><?= htmlspecialchars($cliente['email']); ?></p>
                                        <p class="text-xs text-gray-500">Plano: <?= htmlspecialchars($cliente['plano_nome'] ?: 'N/A'); ?></p>
                                    </div>
                                    <div class="text-right">
                                        <span class="inline-block px-2 py-1 text-xs rounded-full <?= $cliente['status'] === 'ativo' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'; ?>">
                                            <?= ucfirst($cliente['status']); ?>
                                        </span>
                                        <p class="text-xs text-gray-500 mt-1"><?= date('d/m/Y', strtotime($cliente['created_at'])); ?></p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="mt-4">
                            <a href="clientes.php" class="text-blue-600 hover:text-blue-800 text-sm font-medium">
                                Ver todos os clientes →
                            </a>
                        </div>
                    </div>
                    
                    <!-- Distribuição por planos -->
                    <div class="bg-white p-6 rounded-lg shadow-sm">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">Distribuição por Planos</h3>
                        <canvas id="planosChart" width="400" height="200"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Gráfico de distribuição por planos
        const ctx = document.getElementById('planosChart').getContext('2d');
        const planosData = <?= json_encode($distribuicao_planos); ?>;
        
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: planosData.map(item => item.nome),
                datasets: [{
                    data: planosData.map(item => item.total),
                    backgroundColor: [
                        '#3B82F6',
                        '#10B981',
                        '#F59E0B',
                        '#EF4444',
                        '#8B5CF6'
                    ],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
    </script>
</body>
</html>

