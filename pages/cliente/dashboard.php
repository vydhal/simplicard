<?php
// pages/cliente/dashboard.php - Dashboard do cliente

// Verifica se está logado
if (!isset($_SESSION['cliente_logged_in']) || $_SESSION['cliente_logged_in'] !== true) {
    header('Location: /login');
    exit();
}

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

$cliente_id = $_SESSION['cliente_id'];

// Busca informações do cliente
$stmt = $conn->prepare("
    SELECT c.*, p.nome as plano_nome, p.preco_mensal, p.preco_anual 
    FROM clientes c 
    LEFT JOIN planos p ON c.plano_id = p.id 
    WHERE c.id = ?
");
$stmt->bind_param("i", $cliente_id);
$stmt->execute();
$cliente = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Busca estatísticas
$stats = [];

// Total de serviços
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM servicos WHERE cliente_id = ?");
$stmt->bind_param("i", $cliente_id);
$stmt->execute();
$stats['total_servicos'] = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

// Total de agendamentos
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM agendamentos WHERE cliente_id = ?");
$stmt->bind_param("i", $cliente_id);
$stmt->execute();
$stats['total_agendamentos'] = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

// Agendamentos pendentes
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM agendamentos WHERE cliente_id = ? AND status = 'pendente'");
$stmt->bind_param("i", $cliente_id);
$stmt->execute();
$stats['agendamentos_pendentes'] = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

// Total de contatos
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM contatos WHERE cliente_id = ?");
$stmt->bind_param("i", $cliente_id);
$stmt->execute();
$stats['total_contatos'] = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

// Últimos agendamentos
$stmt = $conn->prepare("
    SELECT a.*, s.nome as servico_nome 
    FROM agendamentos a 
    LEFT JOIN servicos s ON a.servico_id = s.id 
    WHERE a.cliente_id = ? 
    ORDER BY a.data_registro DESC 
    LIMIT 5
");
$stmt->bind_param("i", $cliente_id);
$stmt->execute();
$ultimos_agendamentos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Últimos contatos
$stmt = $conn->prepare("
    SELECT * FROM contatos 
    WHERE cliente_id = ? 
    ORDER BY data_envio DESC 
    LIMIT 5
");
$stmt->bind_param("i", $cliente_id);
$stmt->execute();
$ultimos_contatos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Verifica se está no período de trial
$dias_trial_restantes = 0;
if ($cliente['status'] === 'trial' && $cliente['data_trial']) {
    $dias_trial_restantes = daysBetween(date('Y-m-d'), $cliente['data_trial']);
    if ($dias_trial_restantes < 0) {
        $dias_trial_restantes = 0;
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - CardPro</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        body {
            font-family: 'Poppins', sans-serif;
        }
        .sidebar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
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
                    <i class="fas fa-id-card text-white"></i>
                </div>
                <div>
                    <h1 class="text-xl font-bold">CardPro</h1>
                    <p class="text-blue-200 text-sm"><?= htmlspecialchars($cliente['nome']); ?></p>
                </div>
            </div>
            
            <nav class="space-y-2">
                <a href="/dashboard" class="flex items-center p-3 rounded-lg bg-white bg-opacity-20">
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
                        <h2 class="text-2xl font-bold text-gray-800">Dashboard</h2>
                        <p class="text-gray-600">Bem-vindo de volta, <?= htmlspecialchars($cliente['nome']); ?>!</p>
                    </div>
                    <div class="flex items-center space-x-4">
                        <a href="/<?= htmlspecialchars($cliente['slug']); ?>" target="_blank" 
                           class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors">
                            <i class="fas fa-external-link-alt mr-2"></i>
                            Ver Meu Cartão
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Alerta de Trial -->
            <?php if ($cliente['status'] === 'trial'): ?>
                <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4 m-6">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <i class="fas fa-exclamation-triangle text-yellow-400"></i>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm text-yellow-700">
                                <strong>Período de trial:</strong> 
                                <?php if ($dias_trial_restantes > 0): ?>
                                    Restam <?= $dias_trial_restantes; ?> dias do seu trial gratuito.
                                    <a href="/planos" class="underline font-medium">Escolha um plano</a> para continuar usando.
                                <?php else: ?>
                                    Seu trial expirou. <a href="/planos" class="underline font-medium">Escolha um plano</a> para continuar.
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Estatísticas -->
            <div class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                    <div class="stat-card bg-white p-6 rounded-lg shadow-sm">
                        <div class="flex items-center">
                            <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center">
                                <i class="fas fa-briefcase text-blue-600 text-xl"></i>
                            </div>
                            <div class="ml-4">
                                <p class="text-gray-600 text-sm">Serviços</p>
                                <p class="text-2xl font-bold text-gray-800"><?= $stats['total_servicos']; ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="stat-card bg-white p-6 rounded-lg shadow-sm">
                        <div class="flex items-center">
                            <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center">
                                <i class="fas fa-calendar text-green-600 text-xl"></i>
                            </div>
                            <div class="ml-4">
                                <p class="text-gray-600 text-sm">Agendamentos</p>
                                <p class="text-2xl font-bold text-gray-800"><?= $stats['total_agendamentos']; ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="stat-card bg-white p-6 rounded-lg shadow-sm">
                        <div class="flex items-center">
                            <div class="w-12 h-12 bg-yellow-100 rounded-lg flex items-center justify-center">
                                <i class="fas fa-clock text-yellow-600 text-xl"></i>
                            </div>
                            <div class="ml-4">
                                <p class="text-gray-600 text-sm">Pendentes</p>
                                <p class="text-2xl font-bold text-gray-800"><?= $stats['agendamentos_pendentes']; ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="stat-card bg-white p-6 rounded-lg shadow-sm">
                        <div class="flex items-center">
                            <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center">
                                <i class="fas fa-envelope text-purple-600 text-xl"></i>
                            </div>
                            <div class="ml-4">
                                <p class="text-gray-600 text-sm">Contatos</p>
                                <p class="text-2xl font-bold text-gray-800"><?= $stats['total_contatos']; ?></p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <!-- Últimos agendamentos -->
                    <div class="bg-white p-6 rounded-lg shadow-sm">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">Últimos Agendamentos</h3>
                        <?php if (!empty($ultimos_agendamentos)): ?>
                            <div class="space-y-3">
                                <?php foreach ($ultimos_agendamentos as $agendamento): ?>
                                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                                        <div>
                                            <p class="font-medium text-gray-800"><?= htmlspecialchars($agendamento['nome_cliente']); ?></p>
                                            <p class="text-sm text-gray-600"><?= htmlspecialchars($agendamento['servico_nome'] ?: 'Serviço não especificado'); ?></p>
                                            <p class="text-xs text-gray-500">
                                                <?= formatDate($agendamento['data_agendamento']); ?> às <?= substr($agendamento['hora_agendamento'], 0, 5); ?>
                                            </p>
                                        </div>
                                        <div class="text-right">
                                            <span class="inline-block px-2 py-1 text-xs rounded-full 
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
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p class="text-gray-500 text-center py-8">Nenhum agendamento ainda.</p>
                        <?php endif; ?>
                        <div class="mt-4">
                            <a href="/agendamentos" class="text-blue-600 hover:text-blue-800 text-sm font-medium">
                                Ver todos os agendamentos →
                            </a>
                        </div>
                    </div>
                    
                    <!-- Últimos contatos -->
                    <div class="bg-white p-6 rounded-lg shadow-sm">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">Últimos Contatos</h3>
                        <?php if (!empty($ultimos_contatos)): ?>
                            <div class="space-y-3">
                                <?php foreach ($ultimos_contatos as $contato): ?>
                                    <div class="p-3 bg-gray-50 rounded-lg">
                                        <div class="flex justify-between items-start mb-2">
                                            <p class="font-medium text-gray-800"><?= htmlspecialchars($contato['nome']); ?></p>
                                            <p class="text-xs text-gray-500"><?= formatDateTime($contato['data_envio']); ?></p>
                                        </div>
                                        <p class="text-sm text-gray-600"><?= htmlspecialchars($contato['telefone']); ?></p>
                                        <p class="text-sm text-gray-700 mt-1">
                                            <?= htmlspecialchars(substr($contato['mensagem'], 0, 100)); ?>
                                            <?= strlen($contato['mensagem']) > 100 ? '...' : ''; ?>
                                        </p>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p class="text-gray-500 text-center py-8">Nenhum contato ainda.</p>
                        <?php endif; ?>
                        <div class="mt-4">
                            <a href="/contatos" class="text-blue-600 hover:text-blue-800 text-sm font-medium">
                                Ver todos os contatos →
                            </a>
                        </div>
                    </div>
                </div>
                
                <!-- Informações do plano -->
                <div class="mt-6 bg-white p-6 rounded-lg shadow-sm">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Meu Plano</h3>
                    <div class="flex justify-between items-center">
                        <div>
                            <p class="text-xl font-bold text-gray-800"><?= htmlspecialchars($cliente['plano_nome']); ?></p>
                            <p class="text-gray-600">
                                <?php if ($cliente['preco_mensal'] > 0): ?>
                                    <?= formatCurrency($cliente['preco_mensal']); ?>/mês
                                <?php else: ?>
                                    Gratuito
                                <?php endif; ?>
                            </p>
                            <?php if ($cliente['data_vencimento']): ?>
                                <p class="text-sm text-gray-500">
                                    Vence em: <?= formatDate($cliente['data_vencimento']); ?>
                                </p>
                            <?php endif; ?>
                        </div>
                        <div>
                            <a href="/planos" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors">
                                Alterar Plano
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>

