<?php
// admin/processa_admin.php
session_start(); // Garante que a sessão é iniciada

// Define o cabeçalho para resposta JSON
header('Content-Type: application/json');

// Redireciona ou retorna erro se o usuário não estiver logado
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    echo json_encode(['success' => false, 'message' => 'Não autorizado. Por favor, faça login novamente.']);
    exit();
}

require_once __DIR__ . '/../config/database.php';

$response = ['success' => false, 'message' => ''];

// O profissional_id será SEMPRE o ID do admin logado para operações do painel.
// Isso garante que cada admin só gerencie o seu próprio perfil.
$profissional_id = (isset($_SESSION['admin_id']) ? (int)$_SESSION['admin_id'] : 1);

// Adiciona logs de depuração no início para todas as requisições
error_log("----------- processa_admin.php Request ------------");
error_log("Horário: " . date("Y-m-d H:i:s"));
error_log("Método: " . $_SERVER['REQUEST_METHOD']);
error_log("GET Data: " . print_r($_GET, true));
error_log("POST Data (form-data): " . print_r($_POST, true)); // Dados de formulários com enctype="multipart/form-data"

$input = file_get_contents('php://input');
$data = json_decode($input, true); // Dados de JSON (para fetch sem FormData)
error_log("JSON Data: " . print_r($data, true));


// Determina a ação: prioriza POST (FormData) depois JSON
$action = $_POST['action'] ?? ($data['action'] ?? null);

error_log("Ação identificada: " . $action);
error_log("ID do Profissional (usado para query): " . $profissional_id);


if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if ($action === 'update_profissional') {
        $nome = htmlspecialchars(trim($_POST['nome'] ?? ''));
        $profissao = htmlspecialchars(trim($_POST['profissao'] ?? ''));
        $endereco = htmlspecialchars(trim($_POST['endereco'] ?? ''));
        $telefone_contato = htmlspecialchars(trim($_POST['telefone_contato'] ?? ''));
        $email_contato = htmlspecialchars(trim($_POST['email_contato'] ?? ''));
        $instagram = htmlspecialchars(trim($_POST['instagram'] ?? ''));
        $facebook = htmlspecialchars(trim($_POST['facebook'] ?? ''));
        $whatsapp = htmlspecialchars(trim($_POST['whatsapp'] ?? ''));
        $link_avaliacoes = htmlspecialchars(trim($_POST['link_avaliacoes'] ?? ''));
        $link_localizacao = htmlspecialchars(trim($_POST['link_localizacao'] ?? ''));

        $foto_perfil_path = null;
        if (isset($_FILES['foto_perfil']) && $_FILES['foto_perfil']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = __DIR__ . '/../public/uploads/'; // Caminho absoluto para salvar a imagem
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true); // Cria o diretório se não existir
            }

            $file_tmp_name = $_FILES['foto_perfil']['tmp_name'];
            $file_extension = pathinfo($_FILES['foto_perfil']['name'], PATHINFO_EXTENSION);
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'svg'];
            
            if (!in_array(strtolower($file_extension), $allowed_extensions)) {
                $response['message'] = 'Formato de imagem não permitido. Apenas JPG, PNG, GIF, SVG.';
                echo json_encode($response);
                exit();
            }

            $file_name = uniqid('profile_') . '.' . $file_extension;
            $destination = $upload_dir . $file_name;

            if (move_uploaded_file($file_tmp_name, $destination)) {
                $foto_perfil_path = 'public/uploads/' . $file_name; // Caminho relativo para ser salvo no BD
                // Remover a foto antiga se houver uma e não for a padrão SVG embutida ou o default.svg
                $stmt_old_photo = $conn->prepare("SELECT foto_perfil FROM profissionais WHERE id = ?");
                $stmt_old_photo->bind_param("i", $profissional_id);
                $stmt_old_photo->execute();
                $result_old_photo = $stmt_old_photo->get_result();
                $old_photo_row = $result_old_photo->fetch_assoc();
                
                if ($old_photo_row && !empty($old_photo_row['foto_perfil'])) {
                    $old_file_on_disk = __DIR__ . '/../' . $old_photo_row['foto_perfil'];
                    // Evita deletar SVGs padrão ou paths data:image.
                    // Adicionei verificação para o nome do arquivo, caso 'profile_default.svg' seja o nome completo.
                    if (file_exists($old_file_on_disk) && strpos($old_photo_row['foto_perfil'], 'data:image') === false && basename($old_photo_row['foto_perfil']) !== 'profile_default.svg') {
                        unlink($old_file_on_disk);
                    }
                }
                $stmt_old_photo->close();
            } else {
                $response['message'] = 'Erro ao fazer upload da foto de perfil.';
                echo json_encode($response);
                exit();
            }
        }

        $sql = "UPDATE profissionais SET nome = ?, profissao = ?, endereco = ?, telefone_contato = ?, email_contato = ?, instagram = ?, facebook = ?, whatsapp = ?, link_avaliacoes = ?, link_localizacao = ?";
        $params = [$nome, $profissao, $endereco, $telefone_contato, $email_contato, $instagram, $facebook, $whatsapp, $link_avaliacoes, $link_localizacao];
        $types = "ssssssssss"; 

        if ($foto_perfil_path) {
            $sql .= ", foto_perfil = ?";
            $params[] = $foto_perfil_path;
            $types .= "s";
        }
        $sql .= " WHERE id = ?";
        $params[] = $profissional_id;
        $types .= "i";

        $stmt = $conn->prepare($sql);

        if ($stmt) {
            $stmt->bind_param($types, ...$params);

            if ($stmt->execute()) {
                $response['success'] = true;
                $response['message'] = 'Informações do profissional salvas com sucesso!';
                if ($foto_perfil_path) {
                    $response['foto_perfil_url'] = $foto_perfil_path;
                }
                error_log("Informações do profissional salvas com sucesso para ID: " . $profissional_id);
            } else {
                $response['message'] = 'Erro ao salvar informações: ' . $stmt->error;
                error_log("Erro ao salvar informações do profissional: " . $stmt->error);
            }
            $stmt->close();
        } else {
            $response['message'] = 'Erro ao preparar a query de atualização do profissional: ' . $conn->error;
            error_log("Erro ao preparar query update_profissional: " . $conn->error);
        }

    } elseif ($action === 'get_services') {
        $servicos = [];
        $stmt = $conn->prepare("SELECT id, nome, preco, duracao, imagem, descricao FROM servicos WHERE profissional_id = ? ORDER BY id ASC");
        if ($stmt) {
            $stmt->bind_param("i", $profissional_id);
            if ($stmt->execute()) {
                $result = $stmt->get_result();
                while ($row = $result->fetch_assoc()) {
                    $servicos[] = $row;
                }
                $stmt->close();
                $response['success'] = true;
                $response['services'] = $servicos;
                error_log("Serviços carregados com sucesso para ID: " . $profissional_id . " - " . count($servicos) . " serviços.");
            } else {
                $response['message'] = 'Erro ao executar a query get_services: ' . $stmt->error;
                error_log("Erro ao executar a query get_services: " . $stmt->error);
            }
        } else {
            $response['message'] = 'Erro ao preparar a query get_services: ' . $conn->error;
            error_log("Erro ao preparar a query get_services: " . $conn->error);
        }

    } elseif ($action === 'get_service_details') {
        $service_id = isset($data['service_id']) ? (int)$data['service_id'] : 0;
        $service = null;
        $stmt = $conn->prepare("SELECT id, nome, preco, duracao, imagem, descricao FROM servicos WHERE id = ? AND profissional_id = ?");
        if ($stmt) {
            $stmt->bind_param("ii", $service_id, $profissional_id);
            if ($stmt->execute()) {
                $result = $stmt->get_result();
                if ($result->num_rows > 0) {
                    $service = $result->fetch_assoc();
                    $response['success'] = true;
                    $response['service'] = $service;
                    error_log("Detalhes do serviço ID: " . $service_id . " carregados para profissional ID: " . $profissional_id);
                } else {
                    $response['message'] = 'Serviço não encontrado para ID: ' . $service_id;
                    error_log("Serviço ID: " . $service_id . " não encontrado para profissional ID: " . $profissional_id);
                }
                $stmt->close();
            } else {
                $response['message'] = 'Erro ao executar query get_service_details: ' . $stmt->error;
                error_log("Erro ao executar query get_service_details: " . $stmt->error);
            }
        } else {
            $response['message'] = 'Erro ao preparar query get_service_details: ' . $conn->error;
            error_log("Erro ao preparar query get_service_details: " . $conn->error);
        }

    } elseif ($action === 'add_service' || $action === 'update_service') {
        $service_id_to_update = isset($_POST['service_id']) ? (int)$_POST['service_id'] : 0;
        $nome = htmlspecialchars(trim($_POST['nome'] ?? ''));
        $preco = filter_var($_POST['preco'] ?? 0, FILTER_VALIDATE_FLOAT); 
        $duracao = htmlspecialchars(trim($_POST['duracao'] ?? ''));
        $descricao = htmlspecialchars(trim($_POST['descricao'] ?? ''));
        $current_image_path = htmlspecialchars(trim($_POST['current_image_path'] ?? '')); 

        $imagem_path = $current_image_path; 

        if (isset($_FILES['imagem']) && $_FILES['imagem']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = __DIR__ . '/../public/uploads/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            $file_tmp_name = $_FILES['imagem']['tmp_name'];
            $file_extension = pathinfo($_FILES['imagem']['name'], PATHINFO_EXTENSION);
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'svg'];
            
            if (!in_array(strtolower($file_extension), $allowed_extensions)) {
                $response['message'] = 'Formato de imagem não permitido para serviços. Apenas JPG, PNG, GIF, SVG.';
                echo json_encode($response);
                exit();
            }

            $file_name = uniqid('service_') . '.' . $file_extension;
            $destination = $upload_dir . $file_name;

            if (move_uploaded_file($file_tmp_name, $destination)) {
                $imagem_path = 'public/uploads/' . $file_name;
                // Se for uma atualização e havia uma imagem antiga (não default), remove-a
                if ($action === 'update_service' && !empty($current_image_path) && strpos($current_image_path, 'service_default') === false && file_exists(__DIR__ . '/../' . $current_image_path)) {
                    unlink(__DIR__ . '/../' . $current_image_path);
                    error_log("Imagem antiga de serviço removida: " . $current_image_path);
                }
            } else {
                $response['message'] = 'Erro ao fazer upload da imagem do serviço.';
                error_log("Erro ao fazer upload da imagem do serviço: " . $_FILES['imagem']['error']);
                echo json_encode($response);
                exit();
            }
        }

        if (empty($nome) || $preco === false || empty($duracao) || empty($descricao)) {
            $response['message'] = 'Por favor, preencha todos os campos obrigatórios do serviço.';
            error_log("Campos de serviço vazios ou preço inválido. Nome: " . $nome . ", Preco: " . $preco . ", Duracao: " . $duracao . ", Descricao: " . $descricao);
        } else {
            if ($action === 'add_service') {
                $stmt = $conn->prepare("INSERT INTO servicos (nome, preco, duracao, imagem, descricao, profissional_id) VALUES (?, ?, ?, ?, ?, ?)");
                if ($stmt) {
                    $stmt->bind_param("sdsssi", $nome, $preco, $duracao, $imagem_path, $descricao, $profissional_id);
                    if ($stmt->execute()) {
                        $response['success'] = true;
                        $response['message'] = 'Serviço adicionado com sucesso!';
                        error_log("Serviço adicionado: " . $nome);
                    } else {
                        $response['message'] = 'Erro ao adicionar serviço: ' . $stmt->error;
                        error_log("Erro ao adicionar serviço: " . $stmt->error);
                    }
                    $stmt->close();
                } else {
                    $response['message'] = 'Erro ao preparar a query de adição de serviço: ' . $conn->error;
                    error_log("Erro ao preparar query add_service: " . $conn->error);
                }
            } elseif ($action === 'update_service') {
                $sql = "UPDATE servicos SET nome = ?, preco = ?, duracao = ?, descricao = ?";
                // Types e params serão construídos dinamicamente para bind_param
                $types_array = ["s", "d", "s", "s"];
                $params_array = [$nome, $preco, $duracao, $descricao];

                if (!empty($imagem_path)) {
                    $sql .= ", imagem = ?";
                    $types_array[] = "s";
                    $params_array[] = $imagem_path;
                }
                
                $sql .= " WHERE id = ? AND profissional_id = ?";
                $types_array[] = "i";
                $types_array[] = "i";
                $params_array[] = $service_id_to_update;
                $params_array[] = $profissional_id;
                
                $stmt = $conn->prepare($sql);
                
                if ($stmt) {
                    // Usando o operador spread para bind_param
                    // A string de tipos e o array de parâmetros precisam estar na ordem correta
                    if (!empty($imagem_path)) { // Com imagem
                        $stmt->bind_param("sdssisi", $nome, $preco, $duracao, $descricao, $imagem_path, $service_id_to_update, $profissional_id);
                    } else { // Sem imagem
                        $stmt->bind_param("sdsii", $nome, $preco, $duracao, $descricao, $service_id_to_update, $profissional_id); 
                    }

                    if ($stmt->execute()) {
                        $response['success'] = true;
                        $response['message'] = 'Serviço atualizado com sucesso!';
                        error_log("Serviço ID: " . $service_id_to_update . " atualizado.");
                    } else {
                        $response['message'] = 'Erro ao atualizar serviço: ' . $stmt->error;
                        error_log("Erro ao atualizar serviço ID: " . $service_id_to_update . " - " . $stmt->error);
                    }
                    $stmt->close();
                } else {
                    $response['message'] = 'Erro ao preparar a query de atualização de serviço: ' . $conn->error;
                    error_log("Erro ao preparar query update_service: " . $conn->error);
                }
            }
        }
    } elseif ($action === 'delete_service') {
        $service_id = isset($data['service_id']) ? (int)$data['service_id'] : 0;
        
        if ($service_id > 0) {
            // Primeiro, obtenha o caminho da imagem para excluí-la do servidor
            $stmt_get_image = $conn->prepare("SELECT imagem FROM servicos WHERE id = ? AND profissional_id = ?");
            if ($stmt_get_image) {
                $stmt_get_image->bind_param("ii", $service_id, $profissional_id);
                $stmt_get_image->execute();
                $result_get_image = $stmt_get_image->get_result();
                $service_image_row = $result_get_image->fetch_assoc();
                $stmt_get_image->close();

                if ($service_image_row && !empty($service_image_row['imagem'])) {
                    $file_to_delete = __DIR__ . '/../' . $service_image_row['imagem'];
                    // Evita deletar SVGs padrão
                    if (file_exists($file_to_delete) && strpos($service_image_row['imagem'], 'service_default') === false) {
                        unlink($file_to_delete);
                        error_log("Imagem de serviço deletada: " . $file_to_delete);
                    } else {
                        error_log("Não foi possível deletar a imagem (não encontrada ou é padrão): " . $file_to_delete);
                    }
                }
            }

            $stmt = $conn->prepare("DELETE FROM servicos WHERE id = ? AND profissional_id = ?");
            if ($stmt) {
                $stmt->bind_param("ii", $service_id, $profissional_id);
                if ($stmt->execute()) {
                    $response['success'] = true;
                    $response['message'] = 'Serviço excluído com sucesso!';
                    error_log("Serviço ID: " . $service_id . " excluído.");
                } else {
                    $response['message'] = 'Erro ao excluir serviço: ' . $stmt->error;
                    error_log("Erro ao excluir serviço ID: " . $service_id . " - " . $stmt->error);
                }
                $stmt->close();
            } else {
                $response['message'] = 'Erro ao preparar a query de exclusão de serviço: ' . $conn->error;
                error_log("Erro ao preparar query delete_service: " . $conn->error);
            }
        } else {
            $response['message'] = 'ID do serviço inválido para exclusão.';
            error_log("Tentativa de excluir serviço com ID inválido: " . $service_id);
        }

    } elseif ($action === 'get_horarios_atendimento') {
        error_log("Tentativa de carregar horários para profissional_id: " . $profissional_id);
        $horarios = [];
        // A ordem dos dias da semana é importante para exibição
        $dias_semana_order = "FIELD(dia_semana, 'Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado', 'Domingo')";
        
        $stmt = $conn->prepare("SELECT id, dia_semana, horario_inicio, horario_fim, status FROM horarios_atendimento WHERE profissional_id = ? ORDER BY " . $dias_semana_order);
        if ($stmt) {
            $stmt->bind_param("i", $profissional_id);
            if ($stmt->execute()) {
                $result = $stmt->get_result();
                while ($row = $result->fetch_assoc()) {
                    $horarios[] = $row;
                }
                $stmt->close();
                $response['success'] = true;
                $response['horarios'] = $horarios;
                error_log("Horários carregados com sucesso para ID: " . $profissional_id . " - " . count($horarios) . " horários.");
            } else {
                $response['message'] = 'Erro ao executar a query de horários: ' . $stmt->error;
                error_log("Erro ao executar a query get_horarios_atendimento: " . $stmt->error);
            }
        } else {
            $response['message'] = 'Erro ao preparar a query de horários: ' . $conn->error;
            error_log("Erro ao preparar a query get_horarios_atendimento: " . $conn->error);
        }

    } elseif ($action === 'update_horarios_atendimento') {
        error_log("Tentativa de atualizar horários para profissional_id: " . $profissional_id);
        $horarios_data = $data['horarios'] ?? []; // Dados vêm do JSON do frontend

        if (empty($horarios_data)) {
            $response['message'] = 'Dados de horários não fornecidos.';
            error_log("Dados de horários não fornecidos para update_horarios_atendimento.");
            echo json_encode($response);
            exit();
        }

        $conn->begin_transaction(); // Inicia uma transação para garantir atomicidade

        try {
            foreach ($horarios_data as $dia_semana => $horario_info) {
                $dia = htmlspecialchars(trim($dia_semana));
                // Define NULL se os campos de hora estiverem vazios
                $inicio = empty($horario_info['inicio']) ? NULL : $horario_info['inicio'];
                $fim = empty($horario_info['fim']) ? NULL : $horario_info['fim'];
                $status = htmlspecialchars(trim($horario_info['status']));

                // Atualiza ou insere o horário para o dia específico e profissional
                $stmt = $conn->prepare("
                    INSERT INTO horarios_atendimento (dia_semana, horario_inicio, horario_fim, status, profissional_id)
                    VALUES (?, ?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE 
                        horario_inicio = VALUES(horario_inicio), 
                        horario_fim = VALUES(horario_fim), 
                        status = VALUES(status)
                ");
                
                if ($stmt) {
                    $stmt->bind_param("ssssi", $dia, $inicio, $fim, $status, $profissional_id);
                    if (!$stmt->execute()) {
                        throw new Exception("Erro ao salvar horário para {$dia}: " . $stmt->error);
                    }
                    $stmt->close();
                } else {
                    throw new Exception("Erro ao preparar query para {$dia}: " . $conn->error);
                }
            }
            $conn->commit(); // Confirma a transação
            $response['success'] = true;
            $response['message'] = 'Horários de atendimento salvos com sucesso!';
            error_log("Horários de atendimento salvos com sucesso para profissional_id: " . $profissional_id);

        } catch (Exception $e) {
            $conn->rollback(); // Reverte a transação em caso de erro
            $response['message'] = 'Erro ao salvar horários: ' . $e->getMessage();
            error_log("Erro ao salvar horários (Transaction Rollback): " . $e->getMessage());
        }

    } elseif ($action === 'get_contacts') { // Ação para carregar contatos com filtro
        error_log("Tentativa de carregar contatos para profissional_id: " . $profissional_id);
        $filter_name = $data['filter_name'] ?? null;

        $contatos = [];
        $sql = "SELECT id, nome, cpf, telefone, mensagem, data_envio FROM contatos WHERE profissional_id = ?";
        $params = [$profissional_id];
        $types = "i";

        if ($filter_name) {
            $sql .= " AND nome LIKE ?";
            $params[] = '%' . $filter_name . '%'; // Adiciona curingas para LIKE
            $types .= "s";
        }
        $sql .= " ORDER BY data_envio DESC";
        
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param($types, ...$params);
            if ($stmt->execute()) {
                $result = $stmt->get_result();
                while ($row = $result->fetch_assoc()) {
                    $contatos[] = $row;
                }
                $stmt->close();
                $response['success'] = true;
                $response['contacts'] = $contatos;
                error_log("Contatos carregados com sucesso para ID: " . $profissional_id . " - " . count($contatos) . " contatos.");
            } else {
                $response['message'] = 'Erro ao executar a query get_contacts: ' . $stmt->error;
                error_log("Erro ao executar a query get_contacts: " . $stmt->error);
            }
        } else {
            $response['message'] = 'Erro ao preparar a query get_contacts: ' . $conn->error;
            error_log("Erro ao preparar a query get_contacts: " . $conn->error);
        }

    } elseif ($action === 'get_appointments') { // Ação para carregar agendamentos com filtro
        error_log("Tentativa de carregar agendamentos para profissional_id: " . $profissional_id);
        $filter_date = $data['filter_date'] ?? null;
        $filter_status = $data['filter_status'] ?? null;

        $agendamentos = [];
        $sql = "SELECT ag.id, ag.data_agendamento, ag.hora_agendamento, s.nome as servico_nome, ag.nome_cliente, ag.telefone_cliente, ag.status, ag.data_registro 
                FROM agendamentos ag
                JOIN servicos s ON ag.servico_id = s.id
                WHERE ag.profissional_id = ?";
        $params = [$profissional_id];
        $types = "i";

        if ($filter_date) {
            $sql .= " AND ag.data_agendamento = ?";
            $params[] = $filter_date;
            $types .= "s";
        }
        if ($filter_status) {
            $sql .= " AND ag.status = ?";
            $params[] = $filter_status;
            $types .= "s";
        }
        $sql .= " ORDER BY ag.data_agendamento DESC, ag.hora_agendamento DESC";
        
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param($types, ...$params);
            if ($stmt->execute()) {
                $result = $stmt->get_result();
                while ($row = $result->fetch_assoc()) {
                    $agendamentos[] = $row;
                }
                $stmt->close();
                $response['success'] = true;
                $response['appointments'] = $agendamentos;
                error_log("Agendamentos carregados com sucesso para ID: " . $profissional_id . " - " . count($agendamentos) . " agendamentos.");
            } else {
                $response['message'] = 'Erro ao executar a query get_appointments: ' . $stmt->error;
                error_log("Erro ao executar a query get_appointments: " . $stmt->error);
            }
        } else {
            $response['message'] = 'Erro ao preparar a query get_appointments: ' . $conn->error;
            error_log("Erro ao preparar a query get_appointments: " . $conn->error);
        }

    } elseif ($action === 'update_appointment_status') { // Ação para atualizar status do agendamento
        error_log("Tentativa de atualizar status do agendamento.");
        $appointment_id = isset($data['appointment_id']) ? (int)$data['appointment_id'] : 0;
        $new_status = isset($data['new_status']) ? htmlspecialchars(trim($data['new_status'])) : '';

        if ($appointment_id <= 0 || empty($new_status)) {
            $response['message'] = 'Dados de agendamento inválidos.';
            error_log("Dados de agendamento inválidos para update_appointment_status. ID: " . $appointment_id . ", Status: " . $new_status);
        } else {
            // Garante que o status é um dos valores permitidos para evitar injeção SQL
            $allowed_statuses = ['pendente', 'confirmado', 'cancelado', 'concluido'];
            if (!in_array($new_status, $allowed_statuses)) {
                $response['message'] = 'Status inválido fornecido.';
                error_log("Status inválido fornecido: " . $new_status);
                echo json_encode($response);
                exit();
            }

            $stmt = $conn->prepare("UPDATE agendamentos SET status = ? WHERE id = ? AND profissional_id = ?");
            if ($stmt) {
                $stmt->bind_param("sii", $new_status, $appointment_id, $profissional_id);
                if ($stmt->execute()) {
                    $response['success'] = true;
                    $response['message'] = 'Status do agendamento atualizado com sucesso!';
                    error_log("Status do agendamento ID: " . $appointment_id . " atualizado para: " . $new_status);
                } else {
                    $response['message'] = 'Erro ao atualizar status do agendamento: ' . $stmt->error;
                    error_log("Erro ao atualizar status do agendamento ID: " . $appointment_id . " - " . $stmt->error);
                }
                $stmt->close();
            } else {
                $response['message'] = 'Erro ao preparar a query de atualização de status do agendamento: ' . $conn->error;
                error_log("Erro ao preparar query update_appointment_status: " . $conn->error);
            }
        }
    }
} else {
    $response['message'] = 'Requisição inválida ou ação não especificada.';
    error_log("Requisição inválida ou ação não especificada: " . $_SERVER['REQUEST_METHOD'] . " - Action: " . ($action ?? 'N/A'));
}

$conn->close();
echo json_encode($response);
?>