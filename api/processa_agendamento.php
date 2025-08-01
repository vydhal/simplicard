<?php
// api/processa_agendamento.php

// ...
$profissional_id_do_agendamento = isset($data['profissional_id']) ? (int)$data['profissional_id'] : 1; // Vem do front
// Para garantir que agendamentos sempre vão para o profissional certo.
// Se o sistema for de um único profissional, mantemos 1.
$profissional_id = 1; // Ou $_SESSION['admin_id'] se for um por admin
// ...

// No lugar da linha `$profissional_id = 1;` antes do stmt->prepare
$profissional_id = $profissional_id_do_agendamento; // Ou o ID do profissional principal, se for fixo



header('Content-Type: application/json');

require_once __DIR__ . '/../config/database.php';

$response = ['success' => false, 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);

    $data_agendamento = isset($data['date']) ? $data['date'] : '';
    $hora_agendamento = isset($data['time']) ? $data['time'] : '';
    $servico_id = isset($data['service_id']) ? (int)$data['service_id'] : 0; // Pega o ID do serviço
    $nome_cliente = isset($data['name']) ? htmlspecialchars(trim($data['name'])) : '';
    $telefone_cliente = isset($data['phone']) ? htmlspecialchars(trim($data['phone'])) : '';

    if (empty($data_agendamento) || empty($hora_agendamento) || $servico_id <= 0 || empty($nome_cliente) || empty($telefone_cliente)) {
        $response['message'] = 'Por favor, preencha todos os campos do agendamento.';
    } else {
        // Busca o ID do profissional (assumindo ID 1 por enquanto)
        $profissional_id = 1;

        $stmt = $conn->prepare("INSERT INTO agendamentos (data_agendamento, hora_agendamento, servico_id, nome_cliente, telefone_cliente, status, profissional_id) VALUES (?, ?, ?, ?, ?, 'pendente', ?)");
        $stmt->bind_param("ssissi", $data_agendamento, $hora_agendamento, $servico_id, $nome_cliente, $telefone_cliente, $profissional_id); // Adicionado profissional_id

        if ($stmt->execute()) {
            $response['success'] = true;
            $response['message'] = 'Agendamento realizado com sucesso!';
        } else {
            $response['message'] = 'Erro ao agendar: ' . $stmt->error;
        }

        $stmt->close();
    }
} else {
    $response['message'] = 'Método de requisição inválido.';
}

$conn->close();
echo json_encode($response);
?>