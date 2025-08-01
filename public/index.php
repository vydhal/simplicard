<?php
// public/index.php
require_once __DIR__ . '/../config/database.php';

// Busca as informações do profissional (assumimos que há apenas 1 profissional por enquanto, com ID 1)
$profissional = null;
$stmt_profissional = $conn->prepare("SELECT id, nome, profissao, foto_perfil, instagram, facebook, whatsapp, link_avaliacoes, link_localizacao, telefone_contato, email_contato, endereco FROM profissionais WHERE id = 1");
if ($stmt_profissional) {
    $stmt_profissional->execute();
    $result_profissional = $stmt_profissional->get_result();
    if ($result_profissional->num_rows > 0) {
        $profissional = $result_profissional->fetch_assoc();
    }
    $stmt_profissional->close();
}

// Se não encontrar o profissional, defina valores padrão para evitar erros
if (!$profissional) {
    $profissional = [
        'id' => 1,
        'nome' => 'Nome Profissional',
        'profissao' => 'Especialista em Serviços',
        'foto_perfil' => 'data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'120\' height=\'120\' viewBox=\'0 0 120 120\'%3E%3Ccircle cx=\'60\' cy=\'60\' r=\'50\' fill=\'%23e2e8f0\'/%3E%3Cpath d=\'M60 70c12.15 0 22-9.85 22-22s-9.85-22-22-22-22 9.85-22 22 9.85 22 22 22zm0 11c-14.67 0-44 7.33-44 22v7h88v-7c0-14.67-29.33-22-44-22z\' fill=\'%23a0aec0\'/%3E%3C/svg%3E',
        'instagram' => '#',
        'facebook' => '#',
        'whatsapp' => '#',
        'link_avaliacoes' => '#',
        'link_localizacao' => '#',
        'telefone_contato' => '(00) 00000-0000',
        'email_contato' => 'contato@exemplo.com',
        'endereco' => 'Rua Exemplo, 123 - Bairro, Cidade - UF'
    ];
}

// Busca os serviços
$servicos = [];
$stmt_servicos = $conn->prepare("SELECT id, nome, preco, duracao, imagem, descricao FROM servicos WHERE profissional_id = ? ORDER BY id ASC");
if ($stmt_servicos) {
    $stmt_servicos->bind_param("i", $profissional['id']);
    $stmt_servicos->execute();
    $result_servicos = $stmt_servicos->get_result();
    while ($row = $result_servicos->fetch_assoc()) {
        $servicos[] = $row;
    }
    $stmt_servicos->close();
}

// Busca os horários de atendimento
$horarios_atendimento = [];
$stmt_horarios = $conn->prepare("SELECT dia_semana, horario_inicio, horario_fim, status FROM horarios_atendimento WHERE profissional_id = ? ORDER BY FIELD(dia_semana, 'Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado', 'Domingo')");
if ($stmt_horarios) {
    $stmt_horarios->bind_param("i", $profissional['id']);
    $stmt_horarios->execute();
    $result_horarios = $stmt_horarios->get_result();
    while ($row = $result_horarios->fetch_assoc()) {
        $horarios_atendimento[] = $row;
    }
    $stmt_horarios->close();
}

// Fecha a conexão com o banco de dados
$conn->close();

// JSON codificado dos serviços para uso no JavaScript
$servicos_json = json_encode($servicos);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cartão de Visita Digital</title>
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
            <img src="/<?= htmlspecialchars($profissional['foto_perfil']); ?>" alt="Foto de Perfil" class="profile-img">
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
                            <img src="/<?= htmlspecialchars($servico['imagem']); ?>" alt="<?= htmlspecialchars($servico['nome']); ?>" class="service-img w-full">
                            <div class="p-4">
                                <h3 class="font-bold text-gray-800"><?= htmlspecialchars($servico['nome']); ?></h3>
                                <p class="text-gray-600 text-sm mt-1"><?= htmlspecialchars($servico['descricao']); ?></p>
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
    
    <div id="locationModal" class="modal fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center hidden">
        <div class="bg-white rounded-lg max-w-md w-full p-6 max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-bold text-gray-800">Nossa Localização</h3>
                <button onclick="closeModal('locationModal')" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="bg-gray-200 h-64 rounded-lg flex items-center justify-center">
                <div class="text-center">
                    <i class="fas fa-map-marker-alt text-4xl text-gray-500 mb-2"></i>
                    <p class="text-gray-600">Mapa seria exibido aqui</p>
                </div>
            </div>
            <div class="mt-4">
                <p class="text-gray-700"><strong>Endereço:</strong> <?= htmlspecialchars($profissional['endereco']); ?></p>
                <?php if (!empty($profissional['link_localizacao']) && $profissional['link_localizacao'] !== '#'): ?>
                    <a href="<?= htmlspecialchars($profissional['link_localizacao']); ?>" target="_blank" class="mt-4 block w-full bg-blue-600 text-white py-2 px-4 rounded-lg font-medium text-center">
                        Abrir no Google Maps
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div id="reviewModal" class="modal fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center hidden">
        <div class="bg-white rounded-lg max-w-md w-full p-6 max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-bold text-gray-800">Avaliações</h3>
                <button onclick="closeModal('reviewModal')" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="mb-4">
                <div class="flex items-center mb-2">
                    <div class="text-yellow-400 text-xl mr-2">
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star-half-alt"></i>
                    </div>
                    <span class="text-gray-700 font-bold">4.5/5</span>
                </div>
                <p class="text-gray-600">Baseado em 48 avaliações</p>
            </div>
            <div class="space-y-4">
                <div class="border-b pb-4">
                    <div class="flex items-center mb-1">
                        <span class="font-medium text-gray-800">Maria S.</span>
                        <div class="text-yellow-400 text-sm ml-2">
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                        </div>
                    </div>
                    <p class="text-gray-600 text-sm">Excelente atendimento! Profissional muito competente e atencioso. Recomendo a todos.</p>
                </div>
                <div class="border-b pb-4">
                    <div class="flex items-center mb-1">
                        <span class="font-medium text-gray-800">João P.</span>
                        <div class="text-yellow-400 text-sm ml-2">
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="far fa-star"></i>
                        </div>
                    </div>
                    <p class="text-gray-600 text-sm">Muito bom! Serviço de qualidade e preço justo.</p>
                </div>
                <div>
                    <div class="flex items-center mb-1">
                        <span class="font-medium text-gray-800">Ana C.</span>
                        <div class="text-yellow-400 text-sm ml-2">
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star-half-alt"></i>
                        </div>
                    </div>
                    <p class="text-gray-600 text-sm">Adorei o resultado! Profissional muito dedicado e ambiente agradável.</p>
                </div>
            </div>
            <?php if (!empty($profissional['link_avaliacoes']) && $profissional['link_avaliacoes'] !== '#'): ?>
                <a href="<?= htmlspecialchars($profissional['link_avaliacoes']); ?>" target="_blank" class="mt-6 block w-full bg-yellow-500 text-white py-2 px-4 rounded-lg font-medium text-center">
                    Deixar uma avaliação no Google
                </a>
            <?php endif; ?>
        </div>
    </div>
    
    <div id="scheduleModal" class="modal fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center hidden">
        <div class="bg-white rounded-lg max-w-md w-full p-6 max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-bold text-gray-800">Agendar Horário</h3>
                <button onclick="closeModal('scheduleModal')" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="mb-4">
                <label class="block text-gray-700 mb-2">Selecione uma data:</label>
                <input type="date" id="appointmentDate" class="w-full border border-gray-300 rounded-lg p-2" min="">
            </div>
            <div class="mb-4">
                <label class="block text-gray-700 mb-2">Horários disponíveis:</label>
                <div class="grid grid-cols-3 gap-2" id="timeSlots">
                    <p class="col-span-3 text-center text-gray-500">Selecione uma data para ver os horários.</p>
                </div>
            </div>
            <div class="mb-4">
                <label class="block text-gray-700 mb-2">Serviço:</label>
                <select id="scheduleServiceSelect" class="w-full border border-gray-300 rounded-lg p-2">
                    <option value="">Selecione um serviço</option>
                    <?php foreach ($servicos as $servico): ?>
                        <option value="<?= htmlspecialchars($servico['id']); ?>"><?= htmlspecialchars($servico['nome']); ?> (<?= htmlspecialchars($servico['duracao']); ?> - R$<?= number_format($servico['preco'], 2, ',', '.'); ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-4">
                <label class="block text-gray-700 mb-2">Seu nome:</label>
                <input type="text" id="clientName" class="w-full border border-gray-300 rounded-lg p-2" placeholder="Digite seu nome" required>
            </div>
            <div class="mb-4">
                <label class="block text-gray-700 mb-2">Seu telefone:</label>
                <input type="tel" id="clientPhone" class="w-full border border-gray-300 rounded-lg p-2" placeholder="(00) 00000-0000" required>
            </div>
            <button id="confirmSchedule" class="w-full bg-green-600 text-white py-2 px-4 rounded-lg font-medium">
                Confirmar Agendamento
            </button>
        </div>
    </div>
    
    <div id="contactModal" class="modal fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center hidden">
        <div class="bg-white rounded-lg max-w-md w-full p-6 max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-bold text-gray-800">Entre em Contato</h3>
                <button onclick="closeModal('contactModal')" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form id="contactForm">
                <div class="mb-4">
                    <label class="block text-gray-700 mb-2">Nome:</label>
                    <input type="text" name="nome" class="w-full border border-gray-300 rounded-lg p-2" placeholder="Digite seu nome" required>
                </div>
                <div class="mb-4">
                    <label class="block text-gray-700 mb-2">CPF:</label>
                    <input type="text" name="cpf" class="w-full border border-gray-300 rounded-lg p-2" placeholder="000.000.000-00" required>
                </div>
                <div class="mb-4">
                    <label class="block text-gray-700 mb-2">Telefone:</label>
                    <input type="tel" name="telefone" class="w-full border border-gray-300 rounded-lg p-2" placeholder="(00) 00000-0000" required>
                </div>
                <div class="mb-4">
                    <label class="block text-gray-700 mb-2">Mensagem:</label>
                    <textarea name="mensagem" class="w-full border border-gray-300 rounded-lg p-2 h-32" placeholder="Digite sua mensagem" required></textarea>
                </div>
                <button type="submit" class="w-full bg-pink-600 text-white py-2 px-4 rounded-lg font-medium">
                    Enviar Mensagem
                </button>
            </form>
        </div>
    </div>
    
    <div id="serviceDetailsModal" class="modal fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center hidden">
        <div class="bg-white rounded-lg max-w-md w-full p-6 max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-bold text-gray-800" id="serviceTitle">Detalhes do Serviço</h3>
                <button onclick="closeModal('serviceDetailsModal')" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <img id="serviceImage" src="" alt="Imagem do Serviço" class="w-full h-48 object-cover rounded-lg mb-4">
            <p id="serviceDescription" class="text-gray-700 mb-4"></p>
            <div class="mb-4">
                <p class="text-gray-800"><strong>Duração:</strong> <span id="serviceDuration"></span></p>
                <p class="text-gray-800"><strong>Preço:</strong> <span id="servicePrice"></span></p>
            </div>
            <button onclick="openModal('scheduleModal'); closeModal('serviceDetailsModal')" class="w-full bg-green-600 text-white py-2 px-4 rounded-lg font-medium">
                Agendar este Serviço
            </button>
        </div>
    </div>
    
    <div id="loginModal" class="modal fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center hidden">
        <div class="bg-white rounded-lg max-w-md w-full p-6">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-bold text-gray-800">Área Administrativa</h3>
                <button onclick="closeModal('loginModal')" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form id="loginForm">
                <div class="mb-4">
                    <label class="block text-gray-700 mb-2">Usuário:</label>
                    <input type="text" id="username" class="w-full border border-gray-300 rounded-lg p-2" placeholder="Digite seu usuário" required>
                </div>
                <div class="mb-4">
                    <label class="block text-gray-700 mb-2">Senha:</label>
                    <input type="password" id="password" class="w-full border border-gray-300 rounded-lg p-2" placeholder="Digite sua senha" required>
                </div>
                <button type="submit" class="w-full bg-indigo-600 text-white py-2 px-4 rounded-lg font-medium">
                    Entrar
                </button>
            </form>
        </div>
    </div>
    
    <div id="successModal" class="modal fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center hidden">
        <div class="bg-white rounded-lg max-w-md w-full p-6 text-center">
            <div class="text-green-500 text-5xl mb-4">
                <i class="fas fa-check-circle"></i>
            </div>
            <h3 class="text-xl font-bold text-gray-800 mb-2" id="successTitle">Sucesso!</h3>
            <p class="text-gray-700 mb-4" id="successMessage">Operação realizada com sucesso.</p>
            <button onclick="closeModal('successModal')" class="bg-green-600 text-white py-2 px-4 rounded-lg font-medium">
                OK
            </button>
        </div>
    </div>
    
    <script>
        // Dados do profissional e serviços passados do PHP para o JavaScript
        const profissionalData = <?= json_encode($profissional); ?>;
        const serviceDetails = <?= $servicos_json; ?>;

        // Set minimum date for appointment to today
        document.addEventListener('DOMContentLoaded', function() {
            const today = new Date().toISOString().split('T')[0];
            document.getElementById('appointmentDate').min = today;
            document.getElementById('appointmentDate').value = today;
            
            // Adicionar evento para carregar horários quando a data for alterada
            document.getElementById('appointmentDate').addEventListener('change', fetchAvailableTimeSlots);
        });
        
        // Modal functions
        function openModal(modalId) {
            document.getElementById(modalId).classList.remove('hidden');
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).classList.add('hidden');
        }
        
        // Função para carregar horários disponíveis via AJAX
        async function fetchAvailableTimeSlots() {
            const selectedDate = document.getElementById('appointmentDate').value;
            const timeSlotsContainer = document.getElementById('timeSlots');
            timeSlotsContainer.innerHTML = '<p class="col-span-3 text-center text-gray-500">Carregando horários...</p>'; // Mensagem de carregamento

            if (!selectedDate) {
                timeSlotsContainer.innerHTML = '<p class="col-span-3 text-center text-gray-500">Selecione uma data para ver os horários.</p>';
                return;
            }

            try {
                const response = await fetch('../api/get_horarios.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ date: selectedDate, profissional_id: profissionalData.id })
                });
                const result = await response.json();

                if (result.success && result.horarios.length > 0) {
                    timeSlotsContainer.innerHTML = ''; // Limpa a mensagem de carregamento
                    result.horarios.forEach(slot => {
                        const button = document.createElement('button');
                        button.classList.add('time-slot', 'p-2', 'border', 'border-gray-300', 'rounded-lg', 'text-center');
                        button.textContent = slot;
                        button.addEventListener('click', function() {
                            // Remover seleção de outros slots
                            document.querySelectorAll('.time-slot').forEach(s => s.classList.remove('selected'));
                            this.classList.add('selected');
                        });
                        timeSlotsContainer.appendChild(button);
                    });
                } else {
                    timeSlotsContainer.innerHTML = '<p class="col-span-3 text-center text-gray-500">' + (result.message || 'Nenhum horário disponível para esta data.') + '</p>';
                }
            } catch (error) {
                console.error('Erro ao buscar horários:', error);
                timeSlotsContainer.innerHTML = '<p class="col-span-3 text-center text-red-500">Erro ao carregar horários.</p>';
            }
        }
        
        // Função para exibir detalhes do serviço
        function showServiceDetails(serviceId) {
            const service = serviceDetails.find(s => s.id === serviceId);
            if (service) {
                document.getElementById('serviceTitle').textContent = service.nome;
                document.getElementById('serviceDescription').textContent = service.descricao;
                document.getElementById('serviceDuration').textContent = service.duracao;
                document.getElementById('servicePrice').textContent = service.preco.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
                document.getElementById('serviceImage').src = '/' + service.imagem;
                openModal('serviceDetailsModal');
            }
        }
        
        // Save contact as VCF
        function saveContact() {
            const profissionalNome = profissionalData.nome;
            const profissionalProfissao = profissionalData.profissao;
            const profissionalTelefone = profissionalData.telefone_contato;
            const profissionalEmail = profissionalData.email_contato;
            const profissionalEndereco = profissionalData.endereco; // Endereço completo

            const vcfContent = 
                'BEGIN:VCARD\n' +
                'VERSION:3.0\n' +
                'FN:' + profissionalNome + '\n' +
                'TITLE:' + profissionalProfissao + '\n' +
                'TEL;TYPE=CELL:' + profissionalTelefone + '\n' +
                'EMAIL:' + profissionalEmail + '\n' +
                'ADR:;;' + profissionalEndereco + ';;;Brasil\n' + 
                'END:VCARD';
            
            const blob = new Blob([vcfContent], { type: 'text/vcard' });
            const url = URL.createObjectURL(blob);
            
            const link = document.createElement('a');
            link.href = url;
            link.download = 'contato.vcf';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            
            document.getElementById('successTitle').textContent = 'Contato Salvo!';
            document.getElementById('successMessage').textContent = 'O contato foi salvo em seu dispositivo.';
            openModal('successModal');
        }
        
        // Form submissions
        document.getElementById('contactForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const data = {};
            for (let [key, value] of formData.entries()) {
                data[key] = value;
            }
            // Adiciona o profissional_id
            data['profissional_id'] = profissionalData.id;

            fetch('../api/processa_contato.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(data)
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    document.getElementById('successTitle').textContent = 'Mensagem Enviada!';
                    document.getElementById('successMessage').textContent = 'Sua mensagem foi enviada com sucesso. Entraremos em contato em breve.';
                    closeModal('contactModal');
                    openModal('successModal');
                    this.reset();
                } else {
                    alert('Erro ao enviar mensagem: ' + result.message);
                }
            })
            .catch(error => {
                console.error('Erro na requisição:', error);
                alert('Ocorreu um erro ao tentar enviar a mensagem. Por favor, tente novamente.');
            });
        });
        
        document.getElementById('confirmSchedule').addEventListener('click', function() {
            const selectedSlot = document.querySelector('.time-slot.selected');
            if (!selectedSlot) {
                alert('Por favor, selecione um horário.');
                return;
            }
            
            const appointmentDate = document.getElementById('appointmentDate').value;
            const appointmentTime = selectedSlot.textContent;
            const serviceIdSelected = document.getElementById('scheduleServiceSelect').value;
            const clientName = document.getElementById('clientName').value;
            const clientPhone = document.getElementById('clientPhone').value;

            if (!appointmentDate || !appointmentTime || serviceIdSelected === '' || !clientName || !clientPhone) {
                alert('Por favor, preencha todos os campos do agendamento.');
                return;
            }

            const appointmentData = {
                date: appointmentDate,
                time: appointmentTime,
                service_id: serviceIdSelected,
                name: clientName,
                phone: clientPhone,
                profissional_id: profissionalData.id // Adiciona o profissional_id
            };

            fetch('../api/processa_agendamento.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(appointmentData)
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    document.getElementById('successTitle').textContent = 'Agendamento Confirmado!';
                    document.getElementById('successMessage').textContent = 'Seu agendamento foi confirmado com sucesso. Aguardamos você!';
                    closeModal('scheduleModal');
                    openModal('successModal');
                    document.getElementById('clientName').value = '';
                    document.getElementById('clientPhone').value = '';
                    document.getElementById('scheduleServiceSelect').value = '';
                    document.querySelectorAll('.time-slot').forEach(s => s.classList.remove('selected'));
                    fetchAvailableTimeSlots(); // Recarrega horários para atualizar disponibilidade
                } else {
                    alert('Erro ao agendar horário: ' + result.message);
                }
            })
            .catch(error => {
                console.error('Erro na requisição:', error);
                alert('Ocorreu um erro ao tentar agendar. Por favor, tente novamente.');
            });
        });
        
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const username = document.getElementById('username').value;
            const password = document.getElementById('password').value;
            
            fetch('../admin/index.php', { // Caminho correto para o script de login
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ username: username, password: password })
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    // Redireciona para a área administrativa real
                    window.location.href = '../admin/dashboard.php'; 
                } else {
                    alert('Usuário ou senha incorretos.');
                }
            })
            .catch(error => {
                console.error('Erro de login:', error);
                alert('Ocorreu um erro ao tentar fazer login.');
            });
        });
        
        // O botão de salvar alterações do adminPanelModal foi removido do HTML principal
        // pois a lógica de atualização será no admin/dashboard.php
        // A função saveAdminChanges e o modal de adminPanelModal foram removidos do index.php
    </script>
</body>
</html>