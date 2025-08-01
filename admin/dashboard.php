<?php
// admin/dashboard.php


$profissional_id = $_SESSION['admin_id']; // Isso garantirá que seja o ID do usuário logado

session_start();

// Redireciona para a página de login se o usuário não estiver logado
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: index.php');
    exit();
}

require_once __DIR__ . '/../config/database.php';

// Obter o ID do profissional para filtrar os dados (assumindo ID 1 por enquanto)
$profissional_id = $_SESSION['admin_id'];

// Busca as informações do profissional para preencher o formulário de edição
$profissional = null;
$stmt_profissional = $conn->prepare("SELECT id, nome, profissao, foto_perfil, instagram, facebook, whatsapp, link_avaliacoes, link_localizacao, telefone_contato, email_contato, endereco FROM profissionais WHERE id = ?");
if ($stmt_profissional) {
    $stmt_profissional->bind_param("i", $profissional_id);
    $stmt_profissional->execute();
    $result_profissional = $stmt_profissional->get_result();
    if ($result_profissional->num_rows > 0) {
        $profissional = $result_profissional->fetch_assoc();
    }
    $stmt_profissional->close();
}

// Se não encontrar o profissional (deve sempre existir um com ID 1 após a instalação),
// defina valores padrão para evitar erros
if (!$profissional) {
    $profissional = [
        'id' => 1,
        'nome' => '', 'profissao' => '', 'foto_perfil' => '',
        'instagram' => '', 'facebook' => '', 'whatsapp' => '',
        'link_avaliacoes' => '', 'link_localizacao' => '',
        'telefone_contato' => '', 'email_contato' => '', 'endereco' => ''
    ];
}

// Fetch contacts
$contatos = [];
$stmt_contatos = $conn->prepare("SELECT id, nome, cpf, telefone, mensagem, data_envio FROM contatos WHERE profissional_id = ? ORDER BY data_envio DESC");
if ($stmt_contatos) {
    $stmt_contatos->bind_param("i", $profissional_id);
    $stmt_contatos->execute();
    $result_contatos = $stmt_contatos->get_result();
    while ($row = $result_contatos->fetch_assoc()) {
        $contatos[] = $row;
    }
    $stmt_contatos->close();
}

// Fetch appointments
$agendamentos = [];
$stmt_agendamentos = $conn->prepare("SELECT ag.id, ag.data_agendamento, ag.hora_agendamento, s.nome as servico_nome, ag.nome_cliente, ag.telefone_cliente, ag.status, ag.data_registro
                                    FROM agendamentos ag
                                    JOIN servicos s ON ag.servico_id = s.id
                                    WHERE ag.profissional_id = ?
                                    ORDER BY ag.data_agendamento DESC, ag.hora_agendamento DESC");
if ($stmt_agendamentos) {
    $stmt_agendamentos->bind_param("i", $profissional_id);
    $stmt_agendamentos->execute();
    $result_agendamentos = $stmt_agendamentos->get_result();
    while ($row = $result_agendamentos->fetch_assoc()) {
        $agendamentos[] = $row;
    }
    $stmt_agendamentos->close();
}

// Lógica de logout
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: index.php');
    exit();
}

// JSON codificado dos dados do profissional para uso no JavaScript (para loadServices e Horarios)
$profissional_data_json = json_encode($profissional);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel Administrativo - Cartão Digital</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
        }
        .container-admin {
            max-width: 1200px;
            margin: 2rem auto;
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            padding: 2rem;
        }
        .tab-button.active {
            background-color: #667eea;
            color: white;
        }
        /* Estilos para modais ocultos */
        .modal {
            transition: opacity 0.3s ease;
        }
    </style>
</head>
<body class="p-4">
    <div class="container-admin">
        <div class="flex justify-between items-center mb-6 border-b pb-4">
            <h1 class="text-3xl font-bold text-gray-800">Painel Administrativo</h1>
            <a href="?logout" class="bg-red-500 hover:bg-red-600 text-white py-2 px-4 rounded-lg font-medium transition duration-300">
                <i class="fas fa-sign-out-alt mr-2"></i> Sair
            </a>
        </div>

        <div class="mb-6">
            <div class="flex border-b border-gray-200">
                <button class="tab-button py-3 px-6 text-lg font-medium text-gray-700 hover:text-indigo-600 focus:outline-none transition duration-300 active" onclick="openTab(event, 'informacoes')">Informações</button>
                <button class="tab-button py-3 px-6 text-lg font-medium text-gray-700 hover:text-indigo-600 focus:outline-none transition duration-300" onclick="openTab(event, 'contatos')">Contatos</button>
                <button class="tab-button py-3 px-6 text-lg font-medium text-gray-700 hover:text-indigo-600 focus:outline-none transition duration-300" onclick="openTab(event, 'agendamentos')">Agendamentos</button>
            </div>

            <div id="informacoes" class="tab-content py-6">
                <h2 class="text-2xl font-bold text-gray-800 mb-4">Informações do Cartão</h2>

                <form id="profissionalForm" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="update_profissional">
                    <input type="hidden" name="profissional_id" value="<?= htmlspecialchars($profissional['id']); ?>">

                    <div class="mb-6 p-4 bg-gray-50 rounded-lg border border-gray-200">
                        <h4 class="text-lg font-semibold text-gray-800 mb-2">Dados Pessoais</h4>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-gray-700 mb-1">Nome:</label>
                                <input type="text" name="nome" value="<?= htmlspecialchars($profissional['nome']); ?>" class="w-full border border-gray-300 rounded-lg p-2">
                            </div>
                            <div>
                                <label class="block text-gray-700 mb-1">Profissão:</label>
                                <input type="text" name="profissao" value="<?= htmlspecialchars($profissional['profissao']); ?>" class="w-full border border-gray-300 rounded-lg p-2">
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-gray-700 mb-1">Endereço:</label>
                                <input type="text" name="endereco" value="<?= htmlspecialchars($profissional['endereco']); ?>" class="w-full border border-gray-300 rounded-lg p-2">
                            </div>
                            <div>
                                <label class="block text-gray-700 mb-1">Telefone de Contato:</label>
                                <input type="tel" name="telefone_contato" value="<?= htmlspecialchars($profissional['telefone_contato']); ?>" class="w-full border border-gray-300 rounded-lg p-2">
                            </div>
                            <div>
                                <label class="block text-gray-700 mb-1">E-mail de Contato:</label>
                                <input type="email" name="email_contato" value="<?= htmlspecialchars($profissional['email_contato']); ?>" class="w-full border border-gray-300 rounded-lg p-2">
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-gray-700 mb-1">Foto de Perfil Atual:</label>
                                <?php if (!empty($profissional['foto_perfil']) && strpos($profissional['foto_perfil'], 'data:image') === false): ?>
                                    <img src="../<?= htmlspecialchars($profissional['foto_perfil']); ?>" alt="Foto Atual" class="w-24 h-24 object-cover rounded-full mb-2">
                                <?php else: ?>
                                    <p class="text-sm text-gray-500 mb-2">Nenhuma foto de perfil definida ou padrão SVG.</p>
                                <?php endif; ?>
                                <input type="file" name="foto_perfil" class="w-full border border-gray-300 rounded-lg p-2">
                                <small class="text-gray-500">Envie uma nova imagem para substituir a atual. (Arquivos .jpg, .png, .svg)</small>
                            </div>
                        </div>
                    </div>

                    <div class="mb-6 p-4 bg-gray-50 rounded-lg border border-gray-200">
                        <h4 class="text-lg font-semibold text-gray-800 mb-2">Redes Sociais e Links</h4>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-gray-700 mb-1">Instagram (URL):</label>
                                <input type="url" name="instagram" value="<?= htmlspecialchars($profissional['instagram']); ?>" placeholder="https://instagram.com/seu_perfil" class="w-full border border-gray-300 rounded-lg p-2">
                            </div>
                            <div>
                                <label class="block text-gray-700 mb-1">Facebook (URL):</label>
                                <input type="url" name="facebook" value="<?= htmlspecialchars($profissional['facebook']); ?>" placeholder="https://facebook.com/seu_perfil" class="w-full border border-gray-300 rounded-lg p-2">
                            </div>
                            <div>
                                <label class="block text-gray-700 mb-1">WhatsApp (apenas números, ex: 5511999998888):</label>
                                <input type="tel" name="whatsapp" value="<?= htmlspecialchars($profissional['whatsapp']); ?>" placeholder="5511999998888" class="w-full border border-gray-300 rounded-lg p-2">
                            </div>
                            <div>
                                <label class="block text-gray-700 mb-1">Link de Avaliações (URL):</label>
                                <input type="url" name="link_avaliacoes" value="<?= htmlspecialchars($profissional['link_avaliacoes']); ?>" placeholder="https://g.page/review" class="w-full border border-gray-300 rounded-lg p-2">
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-gray-700 mb-1">Link de Localização (URL Google Maps):</label>
                                <input type="url" name="link_localizacao" value="<?= htmlspecialchars($profissional['link_localizacao']); ?>" placeholder="https://goo.gl/maps/seulink" class="w-full border border-gray-300 rounded-lg p-2">
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white py-3 px-4 rounded-lg font-medium transition duration-300">
                        Salvar Informações
                    </button>
                    <div id="profissionalMessage" class="mt-4 text-center"></div>
                </form>

                <div class="mt-8">
                    <h4 class="text-lg font-semibold text-gray-800 mb-2">Gerenciar Serviços</h4>
                    <p class="text-gray-600">Esta seção permitirá adicionar, editar e remover seus serviços.</p>
                    <button id="btnGerenciarServicos" class="mt-3 bg-blue-500 hover:bg-blue-600 text-white py-2 px-4 rounded-lg font-medium">
                        <i class="fas fa-plus mr-2"></i> Adicionar/Editar Serviços
                    </button>
                </div>

                <div class="mt-8">
                    <h4 class="text-lg font-semibold text-gray-800 mb-2">Gerenciar Horários de Atendimento</h4>
                    <p class="text-gray-600">Esta seção permitirá configurar os horários de trabalho.</p>
                    <button id="btnGerenciarHorarios" class="mt-3 bg-teal-500 hover:bg-teal-600 text-white py-2 px-4 rounded-lg font-medium">
                        <i class="fas fa-clock mr-2"></i> Editar Horários
                    </button>
                </div>

            </div>

            <div id="contatos" class="tab-content py-6 hidden">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-2xl font-bold text-gray-800">Contatos Recebidos</h2>
                    <a href="download_contatos.php?profissional_id=<?= $profissional_id; ?>" class="bg-green-500 hover:bg-green-600 text-white py-2 px-4 rounded-lg font-medium transition duration-300">
                        <i class="fas fa-download mr-2"></i> Baixar CSV
                    </a>
                </div>

                <?php if (!empty($contatos)): ?>
                    <div class="overflow-x-auto bg-white rounded-lg shadow">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nome</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">CPF</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Telefone</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Mensagem</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Data Envio</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php foreach ($contatos as $contato): ?>
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?= htmlspecialchars($contato['id']); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?= htmlspecialchars($contato['nome']); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?= htmlspecialchars($contato['cpf']); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?= htmlspecialchars($contato['telefone']); ?></td>
                                        <td class="px-6 py-4 text-sm text-gray-900 max-w-xs truncate" title="<?= htmlspecialchars($contato['mensagem']); ?>"><?= htmlspecialchars($contato['mensagem']); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= date('d/m/Y H:i', strtotime($contato['data_envio'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-gray-600">Nenhum contato recebido ainda.</p>
                <?php endif; ?>
            </div>

            <div id="agendamentos" class="tab-content py-6 hidden">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-2xl font-bold text-gray-800">Agendamentos</h2>
                    <a href="download_agendamentos.php?profissional_id=<?= $profissional_id; ?>" class="bg-blue-500 hover:bg-blue-600 text-white py-2 px-4 rounded-lg font-medium transition duration-300">
                        <i class="fas fa-download mr-2"></i> Baixar CSV
                    </a>
                </div>

                <?php if (!empty($agendamentos)): ?>
                    <div class="overflow-x-auto bg-white rounded-lg shadow">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Data</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Hora</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Serviço</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Cliente</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Telefone</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Registro</th>
                                    </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php foreach ($agendamentos as $agendamento): ?>
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?= htmlspecialchars($agendamento['id']); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?= date('d/m/Y', strtotime($agendamento['data_agendamento'])); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?= substr($agendamento['hora_agendamento'], 0, 5); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?= htmlspecialchars($agendamento['servico_nome']); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?= htmlspecialchars($agendamento['nome_cliente']); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?= htmlspecialchars($agendamento['telefone_cliente']); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm">
                                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full
                                                <?php
                                                    if ($agendamento['status'] == 'confirmado') echo 'bg-green-100 text-green-800';
                                                    else if ($agendamento['status'] == 'pendente') echo 'bg-yellow-100 text-yellow-800';
                                                    else if ($agendamento['status'] == 'cancelado') echo 'bg-red-100 text-red-800';
                                                    else if ($agendamento['status'] == 'concluido') echo 'bg-blue-100 text-blue-800';
                                                ?>">
                                                <?= htmlspecialchars(ucfirst($agendamento['status'])); ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= date('d/m/Y H:i', strtotime($agendamento['data_registro'])); ?></td>
                                        </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-gray-600">Nenhum agendamento encontrado ainda.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div id="serviceManagementModal" class="modal fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center hidden">
        <div class="bg-white rounded-lg max-w-4xl w-full p-6 max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-bold text-gray-800">Gerenciar Serviços</h3>
                <button onclick="closeModal('serviceManagementModal')" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <div class="mb-4">
                <button id="addServiceBtn" class="bg-blue-600 hover:bg-blue-700 text-white py-2 px-4 rounded-lg font-medium">
                    <i class="fas fa-plus mr-2"></i> Adicionar Novo Serviço
                </button>
            </div>

            <div id="serviceListContainer" class="space-y-4">
                <p class="text-gray-600 text-center">Carregando serviços...</p>
            </div>

            <div id="serviceFormContainer" class="hidden mt-6 p-4 border border-gray-200 rounded-lg bg-gray-50">
                <h4 id="serviceFormTitle" class="text-lg font-semibold text-gray-800 mb-4">Adicionar Serviço</h4>
                <form id="serviceForm" enctype="multipart/form-data">
                    <input type="hidden" name="action" id="serviceFormAction" value="add_service">
                    <input type="hidden" name="service_id" id="serviceId">
                    <input type="hidden" name="profissional_id" value="<?= htmlspecialchars($profissional['id']); ?>">

                    <div class="mb-4">
                        <label class="block text-gray-700 mb-1">Nome do Serviço:</label>
                        <input type="text" name="nome" id="serviceNome" class="w-full border border-gray-300 rounded-lg p-2" required>
                    </div>
                    <div class="grid grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="block text-gray-700 mb-1">Preço (R$):</label>
                            <input type="number" step="0.01" name="preco" id="servicePreco" class="w-full border border-gray-300 rounded-lg p-2" required>
                        </div>
                        <div>
                            <label class="block text-gray-700 mb-1">Duração (Ex: "1 hora", "30 min"):</label>
                            <input type="text" name="duracao" id="serviceDuracao" class="w-full border border-gray-300 rounded-lg p-2" required>
                        </div>
                    </div>
                    <div class="mb-4">
                        <label class="block text-gray-700 mb-1">Descrição:</label>
                        <textarea name="descricao" id="serviceDescricao" class="w-full border border-gray-300 rounded-lg p-2 h-24" required></textarea>
                    </div>
                    <div class="mb-4">
                        <label class="block text-gray-700 mb-1">Imagem do Serviço:</label>
                        <input type="file" name="imagem" id="serviceImagem" class="w-full border border-gray-300 rounded-lg p-2">
                        <small class="text-gray-500" id="currentServiceImageText"></small>
                        <input type="hidden" name="current_image_path" id="currentServiceImagePath">
                    </div>

                    <div class="flex justify-end space-x-3">
                        <button type="button" id="cancelServiceForm" class="bg-gray-300 text-gray-800 py-2 px-4 rounded-lg font-medium">Cancelar</button>
                        <button type="submit" class="bg-green-600 hover:bg-green-700 text-white py-2 px-4 rounded-lg font-medium">Salvar Serviço</button>
                    </div>
                    <div id="serviceFormMessage" class="mt-4 text-center"></div>
                </form>
            </div>
        </div>
    </div>

    <div id="scheduleManagementModal" class="modal fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center hidden">
        <div class="bg-white rounded-lg max-w-2xl w-full p-6 max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-bold text-gray-800">Gerenciar Horários de Atendimento</h3>
                <button onclick="closeModal('scheduleManagementModal')" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <p class="text-gray-600 mb-4">Defina os horários de início e fim para cada dia da semana. Deixe os campos vazios ou selecione "Fechado" para dias sem atendimento.</p>

            <form id="scheduleForm">
                <input type="hidden" name="action" value="update_horarios">
                <input type="hidden" name="profissional_id" value="<?= htmlspecialchars($profissional['id']); ?>">

                <div id="horariosListContainer" class="space-y-4">
                    <p class="text-gray-600 text-center">Carregando horários...</p>
                </div>

                <div class="flex justify-end mt-6">
                    <button type="submit" class="bg-teal-600 hover:bg-teal-700 text-white py-2 px-4 rounded-lg font-medium">
                        Salvar Horários
                    </button>
                </div>
                <div id="scheduleFormMessage" class="mt-4 text-center"></div>
            </form>
        </div>
    </div>

    <div id="confirmDeleteModal" class="modal fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center hidden">
        <div class="bg-white rounded-lg max-w-sm w-full p-6 text-center">
            <h3 class="text-xl font-bold text-gray-800 mb-4">Confirmar Exclusão</h3>
            <p class="text-gray-700 mb-6">Tem certeza que deseja excluir este item? Esta ação não pode ser desfeita.</p>
            <div class="flex justify-center space-x-4">
                <button id="cancelDeleteBtn" class="bg-gray-300 text-gray-800 py-2 px-4 rounded-lg font-medium">Cancelar</button>
                <button id="confirmDeleteBtn" class="bg-red-600 hover:bg-red-700 text-white py-2 px-4 rounded-lg font-medium">Excluir</button>
            </div>
        </div>
    </div>

    <script>
        // Função utilitária para abrir/fechar modais
        function openModal(modalId) {
            document.getElementById(modalId).classList.remove('hidden');
        }
        function closeModal(modalId) {
            document.getElementById(modalId).classList.add('hidden');
        }

        // Dados do profissional (para uso em AJAX requests)
        const profesionalData = <?= $profissional_data_json; ?>; // Variável PHP convertida para JS

        function openTab(evt, tabName) {
            var i, tabcontent, tablinks;
            tabcontent = document.getElementsByClassName("tab-content");
            for (i = 0; i < tabcontent.length; i++) {
                tabcontent[i].style.display = "none";
            }
            tablinks = document.getElementsByClassName("tab-button");
            for (i = 0; i < tablinks.length; i++) {
                tablinks[i].className = tablinks[i].className.replace(" active", "");
            }
            document.getElementById(tabName).style.display = "block";
            evt.currentTarget.className += " active";
        }

        // Abrir a primeira aba por padrão ao carregar
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelector('.tab-button').click();

            // --- Script para o formulário de atualização do profissional ---
            const profissionalForm = document.getElementById('profissionalForm');
            const profissionalMessageDiv = document.getElementById('profissionalMessage');

            if (profissionalForm) { // Verifica se o formulário existe
                profissionalForm.addEventListener('submit', async function(e) {
                    e.preventDefault();
                    profissionalMessageDiv.innerHTML = '<p class="text-blue-500">Salvando informações...</p>';

                    const formData = new FormData(this); // FormData para lidar com upload de arquivos

                    try {
                        const response = await fetch('processa_admin.php', {
                            method: 'POST',
                            body: formData
                        });

                        const result = await response.json();

                        if (result.success) {
                            profissionalMessageDiv.innerHTML = '<p class="text-green-600">' + result.message + '</p>';
                            // Opcional: Recarregar a imagem do perfil se houver upload
                            if (result.foto_perfil_url) {
                                const profileImgPreview = profissionalForm.querySelector('img[alt="Foto Atual"]');
                                if (profileImgPreview) {
                                    profileImgPreview.src = '../' + result.foto_perfil_url + '?' + new Date().getTime(); // Adiciona timestamp para forçar cache-busting
                                }
                            }
                            // Recarrega a página após um pequeno delay para ver todas as mudanças refletidas
                            setTimeout(() => { location.reload(); }, 1500);

                        } else {
                            profissionalMessageDiv.innerHTML = '<p class="text-red-600">' + result.message + '</p>';
                        }
                    } catch (error) {
                        console.error('Erro ao salvar informações do profissional:', error);
                        profissionalMessageDiv.innerHTML = '<p class="text-red-600">Ocorreu um erro ao salvar as informações.</p>';
                    }
                });
            }

            // --- Gerenciamento de Serviços ---
            const serviceManagementModal = document.getElementById('serviceManagementModal');
            const addServiceBtn = document.getElementById('addServiceBtn');
            const serviceListContainer = document.getElementById('serviceListContainer');
            const serviceFormContainer = document.getElementById('serviceFormContainer');
            const serviceForm = document.getElementById('serviceForm');
            const serviceFormTitle = document.getElementById('serviceFormTitle');
            const serviceFormAction = document.getElementById('serviceFormAction');
            const serviceId = document.getElementById('serviceId');
            const serviceNome = document.getElementById('serviceNome');
            const servicePreco = document.getElementById('servicePreco');
            const serviceDuracao = document.getElementById('serviceDuracao');
            const serviceDescricao = document.getElementById('serviceDescricao');
            const serviceImagem = document.getElementById('serviceImagem');
            const currentServiceImageText = document.getElementById('currentServiceImageText');
            const currentServiceImagePath = document.getElementById('currentServiceImagePath');
            const cancelServiceForm = document.getElementById('cancelServiceForm');
            const serviceFormMessage = document.getElementById('serviceFormMessage');

            const confirmDeleteModal = document.getElementById('confirmDeleteModal');
            const cancelDeleteBtn = document.getElementById('cancelDeleteBtn');
            const confirmDeleteBtn = document.getElementById('confirmDeleteBtn');
            let serviceToDeleteId = null; // Variável para armazenar o ID do serviço a ser excluído

            // Botão para abrir o modal de gerenciamento de serviços
            document.getElementById('btnGerenciarServicos').addEventListener('click', function() {
                openModal('serviceManagementModal');
                loadServices(); // Carregar a lista de serviços ao abrir o modal
            });

            // Botão "Adicionar Novo Serviço"
            addServiceBtn.addEventListener('click', function() {
                serviceFormContainer.classList.remove('hidden');
                serviceFormTitle.textContent = 'Adicionar Serviço';
                serviceFormAction.value = 'add_service';
                serviceId.value = '';
                serviceForm.reset();
                currentServiceImageText.textContent = '';
                currentServiceImagePath.value = '';
                serviceFormMessage.innerHTML = '';
            });

            // Botão "Cancelar" no formulário de serviço
            cancelServiceForm.addEventListener('click', function() {
                serviceFormContainer.classList.add('hidden');
                serviceForm.reset();
                serviceFormMessage.innerHTML = '';
            });

            // Função para carregar serviços
            async function loadServices() {
                serviceListContainer.innerHTML = '<p class="text-gray-600 text-center">Carregando serviços...</p>';
                try {
                    const response = await fetch('processa_admin.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ action: 'get_services', profissional_id: profesionalData.id })
                    });
                    const result = await response.json();

                    if (result.success) {
                        serviceListContainer.innerHTML = '';
                        if (result.services.length > 0) {
                            result.services.forEach(service => {
                                const serviceCard = `
                                    <div class="flex items-center justify-between p-4 bg-white border border-gray-200 rounded-lg shadow-sm">
                                        <div class="flex items-center">
                                            <img src="/${service.imagem}" alt="${service.nome}" class="w-16 h-16 object-cover rounded-md mr-4">
                                            <div>
                                                <h4 class="font-semibold text-gray-800">${service.nome}</h4>
                                                <p class="text-gray-600 text-sm">R$ ${parseFloat(service.preco).toFixed(2).replace('.', ',')} - ${service.duracao}</p>
                                                <p class="text-gray-500 text-xs mt-1 truncate max-w-md">${service.descricao}</p>
                                            </div>
                                        </div>
                                        <div class="flex space-x-2">
                                            <button data-id="${service.id}" class="edit-service-btn bg-yellow-500 hover:bg-yellow-600 text-white p-2 rounded-full text-sm">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button data-id="${service.id}" class="delete-service-btn bg-red-500 hover:bg-red-600 text-white p-2 rounded-full text-sm">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </div>
                                `;
                                serviceListContainer.insertAdjacentHTML('beforeend', serviceCard);
                            });

                            // Adicionar eventos aos botões de editar e excluir após a renderização
                            document.querySelectorAll('.edit-service-btn').forEach(button => {
                                button.addEventListener('click', editService);
                            });
                            document.querySelectorAll('.delete-service-btn').forEach(button => {
                                button.addEventListener('click', confirmDeleteService);
                            });

                        } else {
                            serviceListContainer.innerHTML = '<p class="text-gray-600 text-center">Nenhum serviço cadastrado ainda.</p>';
                        }
                    } else {
                        serviceListContainer.innerHTML = '<p class="text-red-600 text-center">Erro ao carregar serviços: ' + result.message + '</p>';
                    }
                } catch (error) {
                    console.error('Erro ao carregar serviços:', error);
                    serviceListContainer.innerHTML = '<p class="text-red-600 text-center">Ocorreu um erro ao carregar os serviços.</p>';
                }
            }

            // Função para editar serviço
            async function editService(event) {
                const id = event.currentTarget.dataset.id;
                try {
                    const response = await fetch('processa_admin.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ action: 'get_service_details', service_id: id, profissional_id: profesionalData.id })
                    });
                    const result = await response.json();

                    if (result.success && result.service) {
                        const serviceToEdit = result.service;
                        serviceFormContainer.classList.remove('hidden');
                        serviceFormTitle.textContent = 'Editar Serviço';
                        serviceFormAction.value = 'update_service';
                        serviceId.value = serviceToEdit.id;
                        serviceNome.value = serviceToEdit.nome;
                        servicePreco.value = serviceToEdit.preco;
                        serviceDuracao.value = serviceToEdit.duracao;
                        serviceDescricao.value = serviceToEdit.descricao;
                        currentServiceImagePath.value = serviceToEdit.imagem; // Salva o caminho da imagem atual
                        currentServiceImageText.textContent = `Imagem atual: ${serviceToEdit.imagem.split('/').pop()}`;
                        serviceImagem.value = ''; // Limpa o input de arquivo (para nova seleção)
                        serviceFormMessage.innerHTML = '';
                    } else {
                        alert('Erro ao carregar detalhes do serviço: ' + (result.message || 'Serviço não encontrado.'));
                    }
                } catch (error) {
                    console.error('Erro ao buscar detalhes do serviço:', error);
                    alert('Ocorreu um erro ao buscar detalhes do serviço.');
                }
            }

            // Função para confirmar exclusão
            function confirmDeleteService(event) {
                serviceToDeleteId = event.currentTarget.dataset.id;
                openModal('confirmDeleteModal');
            }

            // Event listener para o botão de cancelar exclusão
            cancelDeleteBtn.addEventListener('click', function() {
                closeModal('confirmDeleteModal');
                serviceToDeleteId = null;
            });

            // Event listener para o botão de confirmar exclusão
            confirmDeleteBtn.addEventListener('click', async function() {
                if (serviceToDeleteId) {
                    try {
                        const response = await fetch('processa_admin.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ action: 'delete_service', service_id: serviceToDeleteId, profissional_id: profesionalData.id })
                        });
                        const result = await response.json();

                        if (result.success) {
                            alert('Serviço excluído com sucesso!');
                            loadServices(); // Recarrega a lista
                            closeModal('confirmDeleteModal');
                        } else {
                            alert('Erro ao excluir serviço: ' + result.message);
                        }
                    } catch (error) {
                        console.error('Erro ao excluir serviço:', error);
                        alert('Ocorreu um erro ao excluir o serviço.');
                    } finally {
                        serviceToDeleteId = null;
                    }
                }
            });

            // Submissão do formulário de adicionar/editar serviço
            serviceForm.addEventListener('submit', async function(e) {
                e.preventDefault();
                serviceFormMessage.innerHTML = '<p class="text-blue-500">Salvando serviço...</p>';

                const formData = new FormData(this); // FormData para lidar com upload de arquivos

                try {
                    const response = await fetch('processa_admin.php', {
                        method: 'POST',
                        body: formData
                    });
                    const result = await response.json();

                    if (result.success) {
                        serviceFormMessage.innerHTML = '<p class="text-green-600">' + result.message + '</p>';
                        serviceForm.reset();
                        serviceFormContainer.classList.add('hidden');
                        loadServices(); // Recarrega a lista de serviços
                    } else {
                        serviceFormMessage.innerHTML = '<p class="text-red-600">' + result.message + '</p>';
                    }
                } catch (error) {
                    console.error('Erro ao salvar serviço:', error);
                    serviceFormMessage.innerHTML = '<p class="text-red-600">Ocorreu um erro ao salvar o serviço.</p>';
                }
            });

            // --- Gerenciamento de Horários ---
            const scheduleManagementModal = document.getElementById('scheduleManagementModal');
            const horariosListContainer = document.getElementById('horariosListContainer');
            const scheduleForm = document.getElementById('scheduleForm');
            const scheduleFormMessage = document.getElementById('scheduleFormMessage');

            // Botão para abrir o modal de gerenciamento de horários
            document.getElementById('btnGerenciarHorarios').addEventListener('click', function() {
                openModal('scheduleManagementModal');
                loadHorariosAtendimento(); // Carregar a lista de horários
            });

            // Função para carregar horários de atendimento
            async function loadHorariosAtendimento() {
                horariosListContainer.innerHTML = '<p class="text-gray-600 text-center">Carregando horários...</p>';
                try {
                    const response = await fetch('processa_admin.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ action: 'get_horarios_atendimento', profissional_id: profesionalData.id })
                    });
                    const result = await response.json();

                    if (result.success) {
                        horariosListContainer.innerHTML = '';
                        const diasSemana = ['Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado', 'Domingo'];

                        diasSemana.forEach(dia => {
                            const horario = result.horarios.find(h => h.dia_semana === dia) || {
                                dia_semana: dia, horario_inicio: '', horario_fim: '', status: 'aberto'
                            };
                            const isFechado = (horario.status === 'fechado');

                            const horarioCard = `
                                <div class="flex flex-col md:flex-row items-center p-4 bg-white border border-gray-200 rounded-lg shadow-sm">
                                    <div class="md:w-1/4 w-full mb-2 md:mb-0 text-gray-700 font-medium">${dia}:</div>
                                    <div class="flex items-center space-x-2 md:w-3/4 w-full">
                                        <input type="time" name="horarios[${dia}][inicio]" value="${isFechado ? '' : (horario.horario_inicio ? horario.horario_inicio.substring(0,5) : '')}"
                                               class="w-full md:w-1/3 border border-gray-300 rounded-lg p-2" ${isFechado ? 'disabled' : ''}>
                                        <span class="text-gray-600">-</span>
                                        <input type="time" name="horarios[${dia}][fim]" value="${isFechado ? '' : (horario.horario_fim ? horario.horario_fim.substring(0,5) : '')}"
                                               class="w-full md:w-1/3 border border-gray-300 rounded-lg p-2" ${isFechado ? 'disabled' : ''}>
                                        <select name="horarios[${dia}][status]" class="w-full md:w-1/3 border border-gray-300 rounded-lg p-2">
                                            <option value="aberto" ${isFechado ? '' : 'selected'}>Aberto</option>
                                            <option value="fechado" ${isFechado ? 'selected' : ''}>Fechado</option>
                                        </select>
                                    </div>
                                </div>
                            `;
                            horariosListContainer.insertAdjacentHTML('beforeend', horarioCard);
                        });

                        // Adicionar evento para desabilitar/habilitar inputs de tempo com base no status
                        horariosListContainer.querySelectorAll('select[name$="[status]"]').forEach(select => {
                            select.addEventListener('change', function() {
                                const parent = this.closest('.flex');
                                const inicioInput = parent.querySelector('input[name$="[inicio]"]');
                                const fimInput = parent.querySelector('input[name$="[fim]"]');
                                if (this.value === 'fechado') {
                                    inicioInput.disabled = true;
                                    fimInput.disabled = true;
                                    inicioInput.value = '';
                                    fimInput.value = '';
                                } else {
                                    inicioInput.disabled = false;
                                    fimInput.disabled = false;
                                }
                            });
                        });

                    } else {
                        horariosListContainer.innerHTML = '<p class="text-red-600 text-center">Erro ao carregar horários: ' + result.message + '</p>';
                    }
                } catch (error) {
                    console.error('Erro ao carregar horários:', error);
                    horariosListContainer.innerHTML = '<p class="text-red-600 text-center">Ocorreu um erro ao carregar os horários.</p>';
                }
            }

            // Submissão do formulário de horários de atendimento
            scheduleForm.addEventListener('submit', async function(e) {
                e.preventDefault();
                scheduleFormMessage.innerHTML = '<p class="text-blue-500">Salvando horários...</p>';

                const formData = new FormData(this);
                const data = {};
                for (let [key, value] of formData.entries()) {
                    if (key.startsWith('horarios[')) {
                        const parts = key.match(/horarios\[(.*?)\]\[(.*?)\]/);
                        const day = parts[1];
                        const field = parts[2];
                        if (!data.horarios) data.horarios = {};
                        if (!data.horarios[day]) data.horarios[day] = {};
                        data.horarios[day][field] = value;
                    } else {
                        data[key] = value;
                    }
                }
                data.action = 'update_horarios_atendimento'; // Ação correta

                try {
                    const response = await fetch('processa_admin.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify(data)
                    });
                    const result = await response.json();

                    if (result.success) {
                        scheduleFormMessage.innerHTML = '<p class="text-green-600">' + result.message + '</p>';
                        setTimeout(() => { scheduleFormMessage.innerHTML = ''; closeModal('scheduleManagementModal'); location.reload(); }, 1500);
                    } else {
                        scheduleFormMessage.innerHTML = '<p class="text-red-600">' + result.message + '</p>';
                    }
                } catch (error) {
                    console.error('Erro ao salvar horários:', error);
                    scheduleFormMessage.innerHTML = '<p class="text-red-600">Ocorreu um erro ao salvar os horários.</p>';
                }
            });
        });
    </script>
</body>
</html>