<?php
// admin/index.php
// NENHUMA LINHA VAZIA OU ESPAÇO ACIMA DESTA LINHA
ini_set("display_errors", 1);         // Ativa a exibição de erros
ini_set("display_startup_errors", 1); // Ativa a exibição de erros de inicialização
error_reporting(E_ALL);               // Reporta todos os tipos de erros

// Lógica de processamento do POST de login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Definir o cabeçalho para resposta JSON. ESTA DEVE SER A PRIMEIRA SAÍDA.
    header('Content-Type: application/json'); 

    // O restante da lógica de processamento e logs
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);

    if (empty($data)) {
        $data = $_POST;
    }

    error_log("----------- Tentativa de Login ------------");
    error_log("Horário: " . date("Y-m-d H:i:s"));
    error_log("Dados recebidos (JSON/POST): " . print_r($data, true));

    $username = isset($data['username']) ? htmlspecialchars(trim($data['username'])) : '';
    $password = isset($data['password']) ? htmlspecialchars(trim($data['password'])) : '';

    error_log("Username extraído: " . $username);
    error_log("Password extraído (NÃO DEIXAR ISSO EM PRODUÇÃO!): " . $password);

    require_once __DIR__ . '/../config/database.php'; // Inclui a conexão com o banco de dados

    $response = ['success' => false, 'message' => ''];

    if (empty($username) || empty($password)) {
        $response['message'] = 'Por favor, preencha usuário e senha.';
        error_log("Erro: Usuário ou senha vazios.");
    } else {
        $stmt = $conn->prepare("SELECT id, username, password FROM usuarios_admin WHERE username = ?");
        if (!$stmt) {
            $response['message'] = 'Erro de preparação da query: ' . $conn->error;
            error_log("Erro de preparação da query: " . $conn->error);
        } else {
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows === 1) {
                $user = $result->fetch_assoc();
                error_log("Usuário encontrado no BD: " . $user['username']);
                error_log("Hash do BD para comparação: " . $user['password']);

                if (password_verify($password, $user['password'])) {
                    $_SESSION['admin_logged_in'] = true;
                    $_SESSION['admin_id'] = $user['id'];
                    $_SESSION['admin_username'] = $user['username'];
                    $response['success'] = true;
                    $response['message'] = 'Login bem-sucedido!';
                    error_log("Login BEM SUCEDIDO para: " . $username);
                } else {
                    $response['message'] = 'Usuário ou senha incorretos.';
                    error_log("Login FALHOU: password_verify retornou false para: " . $username);
                }
            } else {
                $response['message'] = 'Usuário ou senha incorretos.';
                error_log("Login FALHOU: Usuário '" . $username . "' não encontrado ou múltiplos registros.");
            }
            $stmt->close();
        }
    }
    $conn->close();
    echo json_encode($response);
    exit(); // Sai do script após a resposta JSON
}

// Se o usuário já estiver logado, redireciona para o dashboard
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header('Location: dashboard.php');
    exit();
}

// Se não for uma requisição POST para login e não estiver logado, exibe a página de login HTML
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Área Administrativa - Login</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .login-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            max-width: 400px;
            width: 100%;
            padding: 2rem;
        }
        .login-error-message {
            color: red;
            margin-top: 1rem;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="login-card">
        <h3 class="text-2xl font-bold text-gray-800 text-center mb-6">Área Administrativa</h3>
        <form id="loginFormActual" action="index.php" method="POST">
            <div class="mb-4">
                <label class="block text-gray-700 mb-2" for="admin_username">Usuário:</label>
                <input type="text" id="admin_username" name="username" class="w-full border border-gray-300 rounded-lg p-2" placeholder="Digite seu usuário" required>
            </div>
            <div class="mb-4">
                <label class="block text-gray-700 mb-2" for="admin_password">Senha:</label>
                <input type="password" id="admin_password" name="password" class="w-full border border-gray-300 rounded-lg p-2" placeholder="Digite sua senha" required>
            </div>
            <button type="submit" class="w-full bg-indigo-600 text-white py-2 px-4 rounded-lg font-medium">
                Entrar
            </button>
            <p id="loginErrorMessage" class="login-error-message hidden"></p>
        </form>
    </div>

    <script>
        document.getElementById('loginFormActual').addEventListener('submit', function(e) {
            e.preventDefault();
            const username = document.getElementById('admin_username').value;
            const password = document.getElementById('admin_password').value;
            const errorMessageElement = document.getElementById('loginErrorMessage');
            errorMessageElement.classList.add('hidden');

            fetch(this.action, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ username: username, password: password })
            })
            .then(response => {
                const contentType = response.headers.get("content-type");
                if (contentType && contentType.indexOf("application/json") !== -1) {
                    return response.json();
                } else {
                    return response.text().then(text => {
                        console.error("Resposta do servidor NÃO é JSON. Conteúdo:", text);
                        throw new Error("Resposta inesperada do servidor. Verifique o console para mais detalhes.");
                    });
                }
            })
            .then(result => {
                if (result.success) {
                    window.location.href = 'dashboard.php';
                } else {
                    errorMessageElement.textContent = result.message;
                    errorMessageElement.classList.remove('hidden');
                }
            })
            .catch(error => {
                console.error('Erro de login (catch):', error);
                errorMessageElement.textContent = 'Ocorreu um erro ao tentar fazer login. Detalhes no console.';
                errorMessageElement.classList.remove('hidden');
            });
        });
    </script>
</body>
</html>