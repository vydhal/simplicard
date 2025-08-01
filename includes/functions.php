<?php
// includes/functions.php - Funções auxiliares do sistema

/**
 * Verifica se o cliente está logado
 */
function isClienteLoggedIn() {
    return isset($_SESSION['cliente_logged_in']) && $_SESSION['cliente_logged_in'] === true;
}

/**
 * Verifica se o admin está logado
 */
function isAdminLoggedIn() {
    return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
}

/**
 * Verifica se o superadmin está logado
 */
function isSuperAdminLoggedIn() {
    return isset($_SESSION['superadmin_logged_in']) && $_SESSION['superadmin_logged_in'] === true;
}

/**
 * Obtém o ID do cliente logado
 */
function getClienteId() {
    return $_SESSION['cliente_id'] ?? null;
}

/**
 * Obtém o ID do admin logado
 */
function getAdminId() {
    return $_SESSION['admin_id'] ?? null;
}

/**
 * Obtém o ID do superadmin logado
 */
function getSuperAdminId() {
    return $_SESSION['superadmin_id'] ?? null;
}

/**
 * Redireciona para uma URL
 */
function redirect($url) {
    header("Location: $url");
    exit();
}

/**
 * Gera um slug único para o cliente
 */
function generateUniqueSlug($nome, $conn) {
    $slug = strtolower(trim($nome));
    $slug = preg_replace('/[^a-z0-9-]/', '', str_replace(' ', '-', $slug));
    $slug = preg_replace('/-+/', '-', $slug);
    $slug = trim($slug, '-');
    
    // Verifica se o slug já existe
    $original_slug = $slug;
    $counter = 1;
    
    while (true) {
        $stmt = $conn->prepare("SELECT id FROM clientes WHERE slug = ?");
        $stmt->bind_param("s", $slug);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            $stmt->close();
            break;
        }
        
        $stmt->close();
        $slug = $original_slug . '-' . $counter;
        $counter++;
    }
    
    return $slug;
}

/**
 * Valida email
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Valida CPF
 */
function isValidCPF($cpf) {
    $cpf = preg_replace('/[^0-9]/', '', $cpf);
    
    if (strlen($cpf) != 11) {
        return false;
    }
    
    // Verifica se todos os dígitos são iguais
    if (preg_match('/(\d)\1{10}/', $cpf)) {
        return false;
    }
    
    // Calcula os dígitos verificadores
    for ($t = 9; $t < 11; $t++) {
        for ($d = 0, $c = 0; $c < $t; $c++) {
            $d += $cpf[$c] * (($t + 1) - $c);
        }
        $d = ((10 * $d) % 11) % 10;
        if ($cpf[$c] != $d) {
            return false;
        }
    }
    
    return true;
}

/**
 * Formata CPF
 */
function formatCPF($cpf) {
    $cpf = preg_replace('/[^0-9]/', '', $cpf);
    return preg_replace('/(\d{3})(\d{3})(\d{3})(\d{2})/', '$1.$2.$3-$4', $cpf);
}

/**
 * Formata telefone
 */
function formatPhone($phone) {
    $phone = preg_replace('/[^0-9]/', '', $phone);
    
    if (strlen($phone) == 11) {
        return preg_replace('/(\d{2})(\d{5})(\d{4})/', '($1) $2-$3', $phone);
    } elseif (strlen($phone) == 10) {
        return preg_replace('/(\d{2})(\d{4})(\d{4})/', '($1) $2-$3', $phone);
    }
    
    return $phone;
}

/**
 * Gera hash de senha
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

/**
 * Verifica senha
 */
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * Gera token aleatório
 */
function generateToken($length = 32) {
    return bin2hex(random_bytes($length / 2));
}

/**
 * Sanitiza string
 */
function sanitizeString($string) {
    return htmlspecialchars(trim($string), ENT_QUOTES, 'UTF-8');
}

/**
 * Formata moeda brasileira
 */
function formatCurrency($value) {
    return 'R$ ' . number_format($value, 2, ',', '.');
}

/**
 * Formata data brasileira
 */
function formatDate($date) {
    return date('d/m/Y', strtotime($date));
}

/**
 * Formata data e hora brasileira
 */
function formatDateTime($datetime) {
    return date('d/m/Y H:i', strtotime($datetime));
}

/**
 * Calcula dias entre datas
 */
function daysBetween($date1, $date2) {
    $datetime1 = new DateTime($date1);
    $datetime2 = new DateTime($date2);
    $interval = $datetime1->diff($datetime2);
    return $interval->days;
}

/**
 * Verifica se o cliente tem permissão para acessar um recurso
 */
function hasPermission($cliente_id, $resource_cliente_id) {
    return $cliente_id == $resource_cliente_id;
}

/**
 * Log de atividade do sistema
 */
function logActivity($conn, $usuario_tipo, $usuario_id, $acao, $descricao = null) {
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? null;
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? null;
    
    $stmt = $conn->prepare("INSERT INTO logs_sistema (usuario_tipo, usuario_id, acao, descricao, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sissss", $usuario_tipo, $usuario_id, $acao, $descricao, $ip_address, $user_agent);
    $stmt->execute();
    $stmt->close();
}

/**
 * Envia notificação para o cliente
 */
function sendNotification($conn, $cliente_id, $titulo, $mensagem, $tipo = 'info') {
    $stmt = $conn->prepare("INSERT INTO notificacoes (cliente_id, titulo, mensagem, tipo) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("isss", $cliente_id, $titulo, $mensagem, $tipo);
    $stmt->execute();
    $stmt->close();
}

/**
 * Verifica se o plano do cliente permite determinada funcionalidade
 */
function checkPlanLimit($conn, $cliente_id, $feature) {
    $stmt = $conn->prepare("
        SELECT p.* 
        FROM clientes c 
        INNER JOIN planos p ON c.plano_id = p.id 
        WHERE c.id = ?
    ");
    $stmt->bind_param("i", $cliente_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $plano = $result->fetch_assoc();
    $stmt->close();
    
    if (!$plano) {
        return false;
    }
    
    switch ($feature) {
        case 'max_servicos':
            if ($plano['max_servicos'] === null) {
                return true; // Ilimitado
            }
            
            $stmt = $conn->prepare("SELECT COUNT(*) as total FROM servicos WHERE cliente_id = ?");
            $stmt->bind_param("i", $cliente_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $count = $result->fetch_assoc()['total'];
            $stmt->close();
            
            return $count < $plano['max_servicos'];
            
        case 'max_agendamentos_mes':
            if ($plano['max_agendamentos_mes'] === null) {
                return true; // Ilimitado
            }
            
            $stmt = $conn->prepare("
                SELECT COUNT(*) as total 
                FROM agendamentos 
                WHERE cliente_id = ? 
                AND MONTH(data_agendamento) = MONTH(CURRENT_DATE()) 
                AND YEAR(data_agendamento) = YEAR(CURRENT_DATE())
            ");
            $stmt->bind_param("i", $cliente_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $count = $result->fetch_assoc()['total'];
            $stmt->close();
            
            return $count < $plano['max_agendamentos_mes'];
            
        case 'analytics_avancado':
            return $plano['analytics_avancado'] == 1;
            
        case 'dominio_personalizado':
            return $plano['dominio_personalizado'] == 1;
            
        case 'suporte_personalizado':
            return $plano['suporte_personalizado'] == 1;
            
        default:
            return false;
    }
}

/**
 * Upload de arquivo
 */
function uploadFile($file, $destination_dir, $allowed_types = ['jpg', 'jpeg', 'png', 'gif']) {
    if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        return ['success' => false, 'message' => 'Nenhum arquivo foi enviado.'];
    }
    
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    if (!in_array($file_extension, $allowed_types)) {
        return ['success' => false, 'message' => 'Tipo de arquivo não permitido.'];
    }
    
    if ($file['size'] > 5 * 1024 * 1024) { // 5MB
        return ['success' => false, 'message' => 'Arquivo muito grande. Máximo 5MB.'];
    }
    
    if (!is_dir($destination_dir)) {
        mkdir($destination_dir, 0755, true);
    }
    
    $filename = uniqid() . '.' . $file_extension;
    $destination = $destination_dir . '/' . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $destination)) {
        return ['success' => true, 'filename' => $filename, 'path' => $destination];
    } else {
        return ['success' => false, 'message' => 'Erro ao fazer upload do arquivo.'];
    }
}

/**
 * Obtém configuração do sistema
 */
function getSystemConfig($conn, $key, $default = null) {
    $stmt = $conn->prepare("SELECT valor FROM configuracoes_sistema WHERE chave = ?");
    $stmt->bind_param("s", $key);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $config = $result->fetch_assoc();
        $stmt->close();
        return $config['valor'];
    }
    
    $stmt->close();
    return $default;
}

/**
 * Define configuração do sistema
 */
function setSystemConfig($conn, $key, $value, $description = null) {
    $stmt = $conn->prepare("
        INSERT INTO configuracoes_sistema (chave, valor, descricao) 
        VALUES (?, ?, ?) 
        ON DUPLICATE KEY UPDATE valor = VALUES(valor), descricao = VALUES(descricao)
    ");
    $stmt->bind_param("sss", $key, $value, $description);
    $stmt->execute();
    $stmt->close();
}
?>

