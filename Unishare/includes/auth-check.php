<?php
/**
 * Verificação de autenticação e permissões
 */

// Iniciar sessão se ainda não estiver iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// VERIFICAÇÃO SE ESTÁ AUTENTICADO (função que estava faltando)
function is_logged_in() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// Verificar se está autenticado (para páginas que requerem login)
function require_auth() {
    if (!is_logged_in()) {
        // Guardar a URL atual para redirecionar após login
        $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
        header("Location: /unishare/auth/login.php");
        exit();
    }
}

// Verificar permissões específicas
function require_permission($required_type) {
    require_auth(); // Primeiro verifica se está autenticado
    
    $user_tipo = $_SESSION['user_tipo'] ?? '';
    $permissions = [
        'aluno' => ['aluno', 'professor', 'administrador'],
        'professor' => ['professor', 'administrador'],
        'administrador' => ['administrador']
    ];
    
    if (!isset($permissions[$required_type]) || !in_array($user_tipo, $permissions[$required_type])) {
        header("Location: /unishare/error.php?code=403");
        exit();
    }
}

// Verificar se é administrador
function is_admin() {
    return isset($_SESSION['user_tipo']) && $_SESSION['user_tipo'] === 'administrador';
}

// Verificar se é professor
function is_professor() {
    return isset($_SESSION['user_tipo']) && ($_SESSION['user_tipo'] === 'professor' || $_SESSION['user_tipo'] === 'administrador');
}

// Verificar se é aluno
function is_student() {
    return isset($_SESSION['user_tipo']) && $_SESSION['user_tipo'] === 'aluno';
}

// Obter ID do utilizador atual
function get_current_user_id() {
    return $_SESSION['user_id'] ?? null;
}

// Obter nome do utilizador atual
function get_current_user_name() {
    return $_SESSION['user_nome'] ?? 'Utilizador';
}

// Obter tipo do utilizador atual
function get_current_user_type() {
    return $_SESSION['user_tipo'] ?? null;
}

// Verificar se o utilizador pode editar/eliminar um recurso
function can_edit_resource($resource_owner_id, $resource_type = null) {
    if (!is_logged_in()) return false;
    
    // Administradores podem editar tudo
    if (is_admin()) return true;
    
    // Professores podem editar seus próprios recursos
    if (is_professor() && $_SESSION['user_id'] == $resource_owner_id) {
        return true;
    }
    
    // Verificações específicas por tipo de recurso
    if ($resource_type === 'curso') {
        // Professores associados ao curso também podem editá-lo
        global $pdo;
        if (isset($pdo) && isset($resource_owner_id)) {
            try {
                $stmt = $pdo->prepare("SELECT * FROM professores_cursos WHERE id_professor = ? AND id_curso = ?");
                $stmt->execute([$_SESSION['user_id'], $resource_owner_id]);
                return $stmt->rowCount() > 0;
            } catch (PDOException $e) {
                error_log("Erro ao verificar permissões: " . $e->getMessage());
                return false;
            }
        }
    }
    
    return false;
}

// Verificar CSRF token
function verify_csrf_token() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) {
            die('Token CSRF inválido. Por favor, recarregue a página e tente novamente.');
        }
    }
}

// Gerar CSRF token
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Limpar tokens antigos
function cleanup_old_tokens() {
    if (isset($_SESSION['token_generated'])) {
        $token_age = time() - $_SESSION['token_generated'];
        if ($token_age > 3600) { // 1 hora
            unset($_SESSION['csrf_token'], $_SESSION['token_generated']);
        }
    }
}
?>