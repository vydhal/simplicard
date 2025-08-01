<?php
// pages/cliente/login.php - Login do cliente

// Se já estiver logado, redireciona para o dashboard
if (isset($_SESSION['cliente_logged_in']) && $_SESSION['cliente_logged_in'] === true) {
    header('Location: /dashboard');
    exit();
}

// Processamento do login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    
    if (empty($data)) {
        $data = $_POST;
    }
    
    $email = isset($data['email']) ? trim($data['email']) : '';
    $senha = isset($data['senha']) ? trim($data['senha']) : '';
    
    require_once __DIR__ . '/../../config/database.php';
    require_once __DIR__ . '/../../includes/functions.php';
    
    $response = ['success' => false, 'message' => ''];
    
    if (empty($email) || empty($senha)) {
        $response['message'] = 'Por favor, preencha email e senha.';
    } else {
        $stmt = $conn->prepare("SELECT id, nome, email, senha, status FROM clientes WHERE email = ?");
        if ($stmt) {
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows === 1) {
                $cliente = $result->fetch_assoc();
                
                if ($cliente['status'] !== 'ativo') {
                    $response['message'] = 'Sua conta está ' . $cliente['status'] . '. Entre em contato com o suporte.';
                } elseif (verifyPassword($senha, $cliente['senha'])) {
                    $_SESSION['cliente_logged_in'] = true;
                    $_SESSION['cliente_id'] = $cliente['id'];
                    $_SESSION['cliente_nome'] = $cliente['nome'];
                    $_SESSION['cliente_email'] = $cliente['email'];
                    
                    // Log da atividade
                    logActivity($conn, 'cliente', $cliente['id'], 'login', 'Login realizado com sucesso');
                    
                    $response['success'] = true;
                    $response['message'] = 'Login realizado com sucesso!';
                } else {
                    $response['message'] = 'Email ou senha incorretos.';
                }
            } else {
                $response['message'] = 'Email ou senha incorretos.';
            }
            $stmt->close();
        } else {
            $response['message'] = 'Erro interno do servidor.';
        }
    }
    
    $conn->close();
    echo json_encode($response);
    exit();
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - CardPro</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .login-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            max-width: 400px;
            width: 100%;
            padding: 2.5rem;
            position: relative;
            overflow: hidden;
        }
        .login-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
        }
        .form-input {
            transition: all 0.3s ease;
        }
        .form-input:focus {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }
        .btn-login {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            transition: all 0.3s ease;
        }
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.4);
        }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="text-center mb-8">
            <div class="w-16 h-16 bg-gradient-to-r from-blue-600 to-purple-600 rounded-full flex items-center justify-center mx-auto mb-4">
                <i class="fas fa-id-card text-white text-2xl"></i>
            </div>
            <h1 class="text-2xl font-bold text-gray-800">Bem-vindo de volta!</h1>
            <p class="text-gray-600 mt-2">Acesse sua conta CardPro</p>
        </div>
        
        <form id="loginForm" method="POST">
            <div class="mb-6">
                <label class="block text-gray-700 font-medium mb-2" for="email">
                    <i class="fas fa-envelope mr-2"></i>Email
                </label>
                <input 
                    type="email" 
                    id="email" 
                    name="email" 
                    class="form-input w-full border border-gray-300 rounded-lg p-3 focus:outline-none focus:border-blue-500" 
                    placeholder="Digite seu email"
                    required
                >
            </div>
            
            <div class="mb-6">
                <label class="block text-gray-700 font-medium mb-2" for="senha">
                    <i class="fas fa-lock mr-2"></i>Senha
                </label>
                <input 
                    type="password" 
                    id="senha" 
                    name="senha" 
                    class="form-input w-full border border-gray-300 rounded-lg p-3 focus:outline-none focus:border-blue-500" 
                    placeholder="Digite sua senha"
                    required
                >
            </div>
            
            <div class="flex items-center justify-between mb-6">
                <label class="flex items-center">
                    <input type="checkbox" class="mr-2">
                    <span class="text-sm text-gray-600">Lembrar de mim</span>
                </label>
                <a href="#" class="text-sm text-blue-600 hover:text-blue-800">Esqueci minha senha</a>
            </div>
            
            <button 
                type="submit" 
                class="btn-login w-full text-white py-3 px-4 rounded-lg font-medium flex items-center justify-center"
            >
                <i class="fas fa-sign-in-alt mr-2"></i>
                Entrar
            </button>
            
            <div id="errorMessage" class="hidden mt-4 p-3 bg-red-100 border border-red-400 text-red-700 rounded-lg text-sm"></div>
        </form>
        
        <div class="mt-8 text-center">
            <p class="text-gray-600 mb-4">Ainda não tem uma conta?</p>
            <a href="/registro" class="text-blue-600 hover:text-blue-800 font-medium">
                Criar conta grátis
            </a>
        </div>
        
        <div class="mt-6 text-center">
            <a href="/" class="text-gray-500 hover:text-gray-700 text-sm">
                <i class="fas fa-arrow-left mr-1"></i>
                Voltar ao site
            </a>
        </div>
    </div>

    <script>
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const email = document.getElementById('email').value;
            const senha = document.getElementById('senha').value;
            const errorDiv = document.getElementById('errorMessage');
            
            errorDiv.classList.add('hidden');
            
            fetch(window.location.href, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ email: email, senha: senha })
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    window.location.href = '/dashboard';
                } else {
                    errorDiv.textContent = result.message;
                    errorDiv.classList.remove('hidden');
                }
            })
            .catch(error => {
                console.error('Erro:', error);
                errorDiv.textContent = 'Erro ao tentar fazer login. Tente novamente.';
                errorDiv.classList.remove('hidden');
            });
        });
    </script>
</body>
</html>

