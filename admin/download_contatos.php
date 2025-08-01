<?php
// admin/download_contatos.php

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
header('Content-Disposition: attachment; filename=contatos_cartao_digital_' . date('Y-m-d') . '.csv');

// Abrir o output como um "arquivo"
$output = fopen('php://output', 'w');

// Cabeçalhos CSV
fputcsv($output, ['ID', 'Nome', 'CPF', 'Telefone', 'Mensagem', 'Data Envio']);

// Buscar contatos do banco de dados
$stmt = $conn->prepare("SELECT id, nome, cpf, telefone, mensagem, data_envio FROM contatos WHERE profissional_id = ? ORDER BY data_envio DESC");
if ($stmt) {
    $stmt->bind_param("i", $profissional_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        // Formatar data e hora para o CSV
        $row['data_envio'] = date('d/m/Y H:i:s', strtotime($row['data_envio']));
        fputcsv($output, $row);
    }
    $stmt->close();
}

fclose($output);
$conn->close();
exit();
?>