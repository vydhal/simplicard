<?php
// api/processa_contato.php
header('Content-Type: application/json');

require_once __DIR__ . '/../config/database.php';

$response = ['success' => false, 'message' => ''];

error_log("----------- processa_contato.php Request ------------");
error_log("Horário: " . date("Y-m-d H:i:s"));
error_log("Método: " . $_SERVER['REQUEST_METHOD']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Obter e decodificar os dados JSON
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);

    error_log("Dados JSON recebidos: " . print_r($data, true));

    // Validar e sanitizar os dados
    $nome = isset($data['nome']) ? htmlspecialchars(trim($data['nome'])) : '';
    $cpf = isset($data['cpf']) ? htmlspecialchars(trim($data['cpf'])) : '';
    $telefone = isset($data['telefone']) ? htmlspecialchars(trim($data['telefone'])) : '';
    $mensagem = isset($data['mensagem']) ? htmlspecialchars(trim($data['mensagem'])) : '';
    $profissional_id = isset($data['profissional_id']) ? (int)$data['profissional_id'] : 1; // Padrão para ID 1 se não for fornecido

    error_log("Nome: " . $nome . ", CPF: " . $cpf . ", Telefone: " . $telefone . ", Profissional ID: " . $profissional_id);

    if (empty($nome) || empty($cpf) || empty($telefone) || empty($mensagem)) {
        $response['message'] = 'Por favor, preencha todos os campos.';
        error_log("Erro: Campos de contato vazios.");
    } else {
        // Usar Prepared Statements para segurança
        $stmt = $conn->prepare("INSERT INTO contatos (nome, cpf, telefone, mensagem, data_envio, profissional_id) VALUES (?, ?, ?, ?, NOW(), ?)");
        if (!$stmt) {
            $response['message'] = 'Erro de preparação da query de contato: ' . $conn->error;
            error_log("Erro de preparação da query de contato: " . $conn->error);
        } else {
            // O 's' indica que os parâmetros são strings, 'i' para int
            $stmt->bind_param("ssssi", $nome, $cpf, $telefone, $mensagem, $profissional_id);

            if ($stmt->execute()) {
                $response['success'] = true;
                $response['message'] = 'Mensagem enviada com sucesso!';
                error_log("Contato salvo com sucesso para profissional ID: " . $profissional_id);
            } else {
                $response['message'] = 'Erro ao salvar mensagem: ' . $stmt->error;
                error_log("Erro ao salvar mensagem de contato: " . $stmt->error);
            }
            $stmt->close();
        }
    }
} else {
    $response['message'] = 'Método de requisição inválido.';
    error_log("Método de requisição inválido para processa_contato.php.");
}

$conn->close();
echo json_encode($response);
?>