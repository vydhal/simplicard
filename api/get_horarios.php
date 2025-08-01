<?php
// api/get_horarios.php

$profissionalId = isset($data['profissional_id']) ? (int)$data['profissional_id'] : (isset($_SESSION['admin_id']) ? (int)$_SESSION['admin_id'] : 1);




header('Content-Type: application/json');

require_once __DIR__ . '/../config/database.php';

$response = ['success' => false, 'message' => '', 'horarios' => []];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);

    $selectedDate = isset($data['date']) ? $data['date'] : '';
    $profissionalId = isset($data['profissional_id']) ? (int)$data['profissional_id'] : 1; // Assumindo ID 1 como padrão

    if (empty($selectedDate)) {
        $response['message'] = 'Data não fornecida.';
        echo json_encode($response);
        exit();
    }

    // Obter o dia da semana da data selecionada para consultar os horários de atendimento
    $timestamp = strtotime($selectedDate);
    if ($timestamp === false) {
        $response['message'] = 'Formato de data inválido.';
        echo json_encode($response);
        exit();
    }
    
    $dia_semana_num = date('N', $timestamp); // 1 (para Segunda) até 7 (para Domingo)
    $dia_semana_texto = '';

    switch ($dia_semana_num) {
        case 1: $dia_semana_texto = 'Segunda'; break;
        case 2: $dia_semana_texto = 'Terça'; break;
        case 3: $dia_semana_texto = 'Quarta'; break;
        case 4: $dia_semana_texto = 'Quinta'; break;
        case 5: $dia_semana_texto = 'Sexta'; break;
        case 6: $dia_semana_texto = 'Sábado'; break;
        case 7: $dia_semana_texto = 'Domingo'; break;
    }

    // 1. Consultar horários gerais de atendimento para o dia da semana e profissional
    $horarios_gerais = [];
    $stmt_horarios_gerais = $conn->prepare("SELECT horario_inicio, horario_fim, status FROM horarios_atendimento WHERE profissional_id = ? AND dia_semana = ?");
    if ($stmt_horarios_gerais) {
        $stmt_horarios_gerais->bind_param("is", $profissionalId, $dia_semana_texto);
        $stmt_horarios_gerais->execute();
        $result_horarios_gerais = $stmt_horarios_gerais->get_result();
        $horarios_gerais = $result_horarios_gerais->fetch_assoc();
        $stmt_horarios_gerais->close();
    }

    if (!$horarios_gerais || $horarios_gerais['status'] === 'fechado') {
        $response['message'] = 'Este profissional está fechado neste dia.';
        echo json_encode($response);
        exit();
    }

    $inicio_expediente = strtotime($horarios_gerais['horario_inicio']);
    $fim_expediente = strtotime($horarios_gerais['horario_fim']);
    
    if (!$inicio_expediente || !$fim_expediente) {
        $response['message'] = 'Horário de atendimento não configurado corretamente para este dia.';
        echo json_encode($response);
        exit();
    }

    // 2. Consultar agendamentos existentes para a data e profissional
    $agendamentos_existentes = [];
    $stmt_agendamentos = $conn->prepare("SELECT hora_agendamento FROM agendamentos WHERE profissional_id = ? AND data_agendamento = ? AND status IN ('pendente', 'confirmado')");
    if ($stmt_agendamentos) {
        $stmt_agendamentos->bind_param("is", $profissionalId, $selectedDate);
        $stmt_agendamentos->execute();
        $result_agendamentos = $stmt_agendamentos->get_result();
        while ($row = $result_agendamentos->fetch_assoc()) {
            $agendamentos_existentes[] = date('H:i', strtotime($row['hora_agendamento']));
        }
        $stmt_agendamentos->close();
    }

    // 3. Gerar lista de horários disponíveis a cada hora (ou ajuste a granularidade)
    $intervalo_minutos = 60; // Intervalo de 60 minutos (1 hora). Você pode mudar para 30, por exemplo.
    $horarios_disponiveis = [];

    // Ajustar para o horário atual se a data for hoje
    $hora_atual = date('H:i');
    $data_hoje = date('Y-m-d');
    $hoje = ($selectedDate === $data_hoje);

    for ($time = $inicio_expediente; $time < $fim_expediente; $time += ($intervalo_minutos * 60)) {
        $slot_hora = date('H:i', $time);
        
        // Se for hoje, só mostra horários que ainda não passaram
        if ($hoje && $slot_hora <= $hora_atual) {
            continue;
        }

        if (!in_array($slot_hora, $agendamentos_existentes)) {
            $horarios_disponiveis[] = $slot_hora;
        }
    }
    
    if (!empty($horarios_disponiveis)) {
        $response['success'] = true;
        $response['horarios'] = $horarios_disponiveis;
    } else {
        $response['message'] = 'Nenhum horário disponível para esta data.';
    }

} else {
    $response['message'] = 'Método de requisição inválido.';
}

$conn->close();
echo json_encode($response);
?>