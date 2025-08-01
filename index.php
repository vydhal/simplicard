<?php
// index.php - Arquivo principal de roteamento
// Este arquivo fica na raiz do domínio e gerencia todas as rotas

// Configurações de erro para desenvolvimento
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Inicia a sessão
session_start();

// Inclui as configurações do banco de dados
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

// Obtém a URL requisitada
$request_uri = $_SERVER['REQUEST_URI'];
$path = parse_url($request_uri, PHP_URL_PATH);

// Remove barras extras
$path = trim($path, '/');

// Define as rotas do sistema
$routes = [
    '' => 'landing',                    // Página inicial (landing page)
    'admin' => 'admin_login',           // Área administrativa
    'admin/dashboard' => 'admin_dashboard',
    'admin/clientes' => 'admin_clientes',
    'admin/planos' => 'admin_planos',
    'admin/configuracoes' => 'admin_config',
    'admin/logout' => 'admin_logout',
    'superadmin' => 'superadmin_login', // Área do superadmin
    'superadmin/dashboard' => 'superadmin_dashboard',
    'superadmin/clientes' => 'superadmin_clientes',
    'superadmin/planos' => 'superadmin_planos',
    'superadmin/configuracoes' => 'superadmin_config',
    'superadmin/logout' => 'superadmin_logout',
    'login' => 'cliente_login',         // Login do cliente
    'registro' => 'cliente_registro',   // Registro de novo cliente
    'dashboard' => 'cliente_dashboard', // Dashboard do cliente
    'meu-cartao' => 'cliente_cartao',   // Edição do cartão do cliente
    'servicos' => 'cliente_servicos',   // Gerenciamento de serviços
    'agendamentos' => 'cliente_agendamentos', // Gerenciamento de agendamentos
    'contatos' => 'cliente_contatos',   // Gerenciamento de contatos
    'configuracoes' => 'cliente_configuracoes', // Configurações da conta
    'planos' => 'planos_publicos',      // Página de planos
    'contato' => 'contato_publico',     // Página de contato
    'sobre' => 'sobre_publico',         // Página sobre
];

// Verifica se é uma rota específica
if (array_key_exists($path, $routes)) {
    $action = $routes[$path];
    
    switch ($action) {
        case 'landing':
            include __DIR__ . '/pages/landing.php';
            break;
            
        case 'admin_login':
            include __DIR__ . '/admin/index.php';
            break;
            
        case 'admin_dashboard':
            include __DIR__ . '/admin/dashboard.php';
            break;
            
        case 'superadmin_login':
            include __DIR__ . '/superadmin/index.php';
            break;
            
        case 'superadmin_dashboard':
            include __DIR__ . '/superadmin/dashboard.php';
            break;
            
        case 'cliente_login':
            include __DIR__ . '/pages/cliente/login.php';
            break;
            
        case 'cliente_registro':
            include __DIR__ . '/pages/cliente/registro.php';
            break;
            
        case 'cliente_dashboard':
            include __DIR__ . '/pages/cliente/dashboard.php';
            break;
            
        case 'cliente_cartao':
            include __DIR__ . '/pages/cliente/meu-cartao.php';
            break;
            
        case 'cliente_servicos':
            include __DIR__ . '/pages/cliente/servicos.php';
            break;
            
        case 'cliente_agendamentos':
            include __DIR__ . '/pages/cliente/agendamentos.php';
            break;
            
        case 'cliente_contatos':
            include __DIR__ . '/pages/cliente/contatos.php';
            break;
            
        case 'cliente_configuracoes':
            include __DIR__ . '/pages/cliente/configuracoes.php';
            break;
            
        case 'planos_publicos':
            include __DIR__ . '/pages/planos.php';
            break;
            
        default:
            // Rota não implementada ainda
            http_response_code(404);
            include __DIR__ . '/pages/404.php';
            break;
    }
} else {
    // Verifica se é um cartão de cliente (slug)
    $slug = $path;
    
    // Busca o cliente pelo slug
    $stmt = $conn->prepare("SELECT id, nome, status FROM clientes WHERE slug = ? AND status = 'ativo'");
    if ($stmt) {
        $stmt->bind_param("s", $slug);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $cliente = $result->fetch_assoc();
            
            // Define o cliente atual para uso na página do cartão
            $_SESSION['current_cliente_id'] = $cliente['id'];
            
            // Inclui a página do cartão
            include __DIR__ . '/pages/cartao.php';
        } else {
            // Slug não encontrado
            http_response_code(404);
            include __DIR__ . '/pages/404.php';
        }
        $stmt->close();
    } else {
        // Erro no banco de dados
        http_response_code(500);
        include __DIR__ . '/pages/500.php';
    }
}

// Fecha a conexão com o banco - REMOVIDO PARA EVITAR ERROS DE 'OBJECT ALREADY CLOSED'
// if (isset($conn)) {
//     $conn->close();
// }
?>

