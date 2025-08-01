<?php
// pages/cartao.php - Página do cartão digital do cliente
// Esta página é acessada via {dominio}/nomedocliente

// Verifica se o cliente foi definido
if (!isset($_SESSION['current_cliente_id'])) {
    http_response_code(404);
    include __DIR__ . '/404.php';
    exit;
}

$cliente_id = $_SESSION['current_cliente_id'];

// Busca as informações do profissional/cliente
$profissional = null;
$stmt_profissional = $conn->prepare("
    SELECT p.*, c.nome as cliente_nome, c.slug 
    FROM profissionais p 
    INNER JOIN clientes c ON p.cliente_id = c.id 
    WHERE c.id = ? AND c.status = 'ativo'
");

if ($stmt_profissional) {
    $stmt_profissional->bind_param("i", $cliente_id);
    $stmt_profissional->execute();
    $result_profissional = $stmt_profissional->get_result();
    if ($result_profissional->num_rows > 0) {
        $profissional = $result_profissional->fetch_assoc();
    }
    $stmt_profissional->close();
}

// Se não encontrar o profissional, mostra erro 404
if (!$profissional) {
    http_response_code(404);
    include __DIR__ . '/404.php';
    exit;
}

// Busca os serviços
$servicos = [];
$stmt_servicos = $conn->prepare("SELECT id, nome, preco, duracao, imagem, descricao FROM servicos WHERE cliente_id = ? ORDER BY id ASC");
if ($stmt_servicos) {
    $stmt_servicos->bind_param("i", $cliente_id);
    $stmt_servicos->execute();
    $result_servicos = $stmt_servicos->get_result();
    while ($row = $result_servicos->fetch_assoc()) {
        $servicos[] = $row;
    }
    $stmt_servicos->close();
}

// Busca os horários de atendimento
$horarios_atendimento = [];
$stmt_horarios = $conn->prepare("SELECT dia_semana, horario_inicio, horario_fim, status FROM horarios_atendimento WHERE cliente_id = ? ORDER BY FIELD(dia_semana, 'Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado', 'Domingo')");
if ($stmt_horarios) {
    $stmt_horarios->bind_param("i", $cliente_id);
    $stmt_horarios->execute();
    $result_horarios = $stmt_horarios->get_result();
    while ($row = $result_horarios->fetch_assoc()) {
        $horarios_atendimento[] = $row;
    }
    $stmt_horarios->close();
}

// JSON codificado dos serviços para uso no JavaScript
$servicos_json = json_encode($servicos);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($profissional['nome']); ?> - Cartão Digital</title>
    <meta name="description" content="Cartão digital de <?= htmlspecialchars($profissional['nome']); ?> - <?= htmlspecialchars($profissional['profissao']); ?>">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
        }
        
        .card {
            max-width: 500px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }
        
        .profile-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            height: 120px;
            position: relative;
        }
        
        .profile-img {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            border: 4px solid white;
            position: absolute;
            bottom: -60px;
            left: 50%;
            transform: translateX(-50%);
            object-fit: cover;
            background-color: white;
        }
        
        .social-icons a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            color: white;
            font-size: 18px;
            transition: all 0.3s;
            margin: 0 5px;
        }
        
        .social-icons a:hover {
            transform: translateY(-3px);
        }
        
        .instagram {
            background: linear-gradient(45deg, #f09433 0%, #e6683c 25%, #dc2743 50%, #cc2366 75%, #bc1888 100%);
        }
        
        .facebook {
            background: #3b5998;
        }
        
        .whatsapp {
            background: #25d366;
        }
        
        .action-btn {
            transition: all 0.3s;
        }
        
        .action-btn:hover {
            transform: translateY(-2px);
        }
        
        .service-card {
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            min-width: 250px;
            margin-right: 15px;
            flex-shrink: 0;
        }
        
        .service-img {
            height: 150px;
            object-fit: cover;
        }
        
        .carousel {
            display: flex;
            overflow-x: auto;
            scroll-snap-type: x mandatory;
            scroll-behavior: smooth;
            -webkit-overflow-scrolling: touch;
            padding: 15px 0;
        }
        
        .carousel::-webkit-scrollbar {
            height: 6px;
        }
        
        .carousel::-webkit-scrollbar-thumb {
            background-color: #764ba2;
            border-radius: 10px;
        }
        
        .carousel::-webkit-scrollbar-track {
            background-color: #f1f1f1;
            border-radius: 10px;
        }
        
        .modal {
            transition: opacity 0.3s ease;
        }
        
        .time-slot {
            transition: all 0.2s;
        }
        
        .time-slot:hover {
            background-color: #764ba2;
            color: white;
        }
        
        .time-slot.selected {
            background-color: #764ba2;
            color: white;
        }
    </style>
</head>
<body class="py-8 px-4">
    <div class="card">
        <div class="profile-header">
            <img src="/<?= htmlspecialchars($profissional['foto_perfil'] ?: 'public/uploads/profile_default.svg'); ?>" alt="Foto de Perfil" class="profile-img">
        </div>
        
        <div class="pt-16 pb-6 px-6 text-center">
            <h1 class="text-2xl font-bold text-gray-800"><?= htmlspecialchars($profissional['nome']); ?></h1>
            <p class="text-gray-600"><?= htmlspecialchars($profissional['profissao']); ?></p>
            
            <div class="social-icons mt-4">
                <?php if (!empty($profissional['instagram']) && $profissional['instagram'] !== '#'): ?>
                    <a href="<?= htmlspecialchars($profissional['instagram']); ?>" class="instagram" target="_blank"><i class="fab fa-instagram"></i></a>
                <?php endif; ?>
                <?php if (!empty($profissional['facebook']) && $profissional['facebook'] !== '#'): ?>
                    <a href="<?= htmlspecialchars($profissional['facebook']); ?>" class="facebook" target="_blank"><i class="fab fa-facebook-f"></i></a>
                <?php endif; ?>
                <?php if (!empty($profissional['whatsapp']) && $profissional['whatsapp'] !== '#'): ?>
                    <a href="https://wa.me/<?= htmlspecialchars(preg_replace('/[^0-9]/', '', $profissional['whatsapp'])); ?>" class="whatsapp" target="_blank"><i class="fab fa-whatsapp"></i></a>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="px-6 pb-6 grid grid-cols-2 gap-3">
            <button onclick="openModal('locationModal')" class="action-btn bg-gradient-to-r from-purple-600 to-indigo-600 text-white py-3 px-4 rounded-lg font-medium flex items-center justify-center">
                <i class="fas fa-map-marker-alt mr-2"></i> Localização
            </button>
            <button onclick="openModal('reviewModal')" class="action-btn bg-gradient-to-r from-yellow-400 to-orange-500 text-white py-3 px-4 rounded-lg font-medium flex items-center justify-center">
                <i class="fas fa-star mr-2"></i> Avaliações
            </button>
        </div>
        
        <div class="px-6 pb-6">
            <h2 class="text-xl font-bold text-gray-800 mb-4">Nossos Serviços</h2>
            <div class="carousel">
                <?php if (!empty($servicos)): ?>
                    <?php foreach ($servicos as $servico): ?>
                        <div class="service-card bg-white">
                            <img src="/<?= htmlspecialchars($servico['imagem'] ?: 'public/uploads/service_default1.svg'); ?>" alt="<?= htmlspecialchars($servico['nome']); ?>" class="service-img w-full">
                            <div class="p-4">
                                <h3 class="font-bold text-gray-800"><?= htmlspecialchars($servico['nome']); ?></h3>
                                <p class="text-gray-600 text-sm mt-1"><?= htmlspecialchars($servico['descricao']); ?></p>
                                <div class="mt-2">
                                    <span class="text-green-600 font-bold">R$ <?= number_format($servico['preco'], 2, ',', '.'); ?></span>
                                    <?php if ($servico['duracao']): ?>
                                        <span class="text-gray-500 text-sm ml-2"><?= htmlspecialchars($servico['duracao']); ?>h</span>
                                    <?php endif; ?>
                                </div>
                                <button onclick="showServiceDetails(<?= $servico['id']; ?>)" class="mt-3 text-sm text-indigo-600 font-medium">Saiba mais</button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-gray-600">Nenhum serviço cadastrado ainda.</p>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="px-6 pb-6">
            <div class="bg-gray-50 p-4 rounded-lg">
                <h2 class="text-xl font-bold text-gray-800 mb-2">Horários de Atendimento</h2>
                <div class="text-gray-600 text-sm">
                    <?php if (!empty($horarios_atendimento)): ?>
                        <?php foreach ($horarios_atendimento as $horario): ?>
                            <p>
                                <?= htmlspecialchars($horario['dia_semana']); ?>: 
                                <?php if ($horario['status'] == 'aberto' && $horario['horario_inicio'] && $horario['horario_fim']): ?>
                                    <?= substr($horario['horario_inicio'], 0, 5); ?> às <?= substr($horario['horario_fim'], 0, 5); ?>
                                <?php else: ?>
                                    <?= htmlspecialchars($horario['status'] == 'fechado' ? 'Fechado' : 'Horário não definido'); ?>
                                <?php endif; ?>
                            </p>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p>Horários de atendimento não configurados.</p>
                    <?php endif; ?>
                </div>
                <button onclick="openModal('scheduleModal')" class="mt-4 w-full bg-gradient-to-r from-green-500 to-teal-500 text-white py-2 px-4 rounded-lg font-medium">
                    Agendar Horário
                </button>
            </div>
        </div>
        
        <div class="px-6 pb-6 grid grid-cols-2 gap-3">
            <button onclick="saveContact()" class="action-btn bg-gradient-to-r from-blue-500 to-cyan-500 text-white py-3 px-4 rounded-lg font-medium flex items-center justify-center">
                <i class="fas fa-address-card mr-2"></i> Salvar Contato
            </button>
            <button onclick="openModal('contactModal')" class="action-btn bg-gradient-to-r from-pink-500 to-rose-500 text-white py-3 px-4 rounded-lg font-medium flex items-center justify-center">
                <i class="fas fa-envelope mr-2"></i> Contato
            </button>
        </div>
    </div>
    
    <!-- Modais e JavaScript incluídos aqui -->
    <script>
        const servicos = <?= $servicos_json; ?>;
        const clienteId = <?= $cliente_id; ?>;
        
        // Funções JavaScript para modais e interações
        function openModal(modalId) {
            document.getElementById(modalId).classList.remove('hidden');
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).classList.add('hidden');
        }
        
        function saveContact() {
            // Gera vCard
            const vcard = `BEGIN:VCARD
VERSION:3.0
FN:<?= htmlspecialchars($profissional['nome']); ?>
ORG:<?= htmlspecialchars($profissional['profissao']); ?>
TEL:<?= htmlspecialchars($profissional['telefone_contato']); ?>
EMAIL:<?= htmlspecialchars($profissional['email_contato']); ?>
URL:<?= htmlspecialchars($profissional['instagram']); ?>
ADR:;;<?= htmlspecialchars($profissional['endereco']); ?>;;;;
END:VCARD`;
            
            const blob = new Blob([vcard], { type: 'text/vcard' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = '<?= htmlspecialchars($profissional['nome']); ?>.vcf';
            a.click();
            window.URL.revokeObjectURL(url);
        }
    </script>
</body>
</html>

