<?php
// admin/download_agendamentos.php

// Use o ID da sessão para garantir que o admin baixe seus próprios dados
$profissional_id = $_SESSION['admin_id'];


session_start();

// Redireciona para a página de login se o usuário não estiver logado
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: index.php');
    exit();
}

require_once __DIR__ . '/../config/database.php';

$profissional_id = isset($_GET['profissional_id']) ? (int)$_GET['profissional_id'] : 1; // ID do profissional

// Definir cabeçalhos para download de CSV
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=agendamentos_cartao_digital_' . date('Y-m-d') . '.csv');

// Abrir o output como um "arquivo"
$output = fopen('php://output', 'w');

// Cabeçalhos CSV
fputcsv($output, ['ID', 'Data', 'Hora', 'Servico', 'Cliente', 'Telefone', 'Status', 'Data Registro']);

// Buscar agendamentos do banco de dados
$stmt = $conn->prepare("SELECT ag.id, ag.data_agendamento, ag.hora_agendamento, s.nome as servico_nome, ag.nome_cliente, ag.telefone_cliente, ag.status, ag.data_registro 
                                    FROM agendamentos ag
                                    JOIN servicos s ON ag.servico_id = s.id
                                    WHERE ag.profissional_id = ? 
                                    ORDER BY ag.data_agendamento DESC, ag.hora_agendamento DESC");
if ($stmt) {
    $stmt->bind_param("i", $profissional_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        // Formatar data e hora para o CSV
        $row['data_agendamento'] = date('d/m/Y', strtotime($row['data_agendamento']));
        $row['hora_agendamento'] = substr($row['hora_agendamento'], 0, 5); // Apenas HH:MM
        $row['data_registro'] = date('d/m/Y H:i:s', strtotime($row['data_registro']));
        fputcsv($output, $row);
    }
    $stmt->close();
}

fclose($output);
$conn->close();
exit();
?>