<?php
// includes/session.php - Sistema centralizado de sessão

class SessionManager {
    private static $instance = null;
    
    private function __construct() {
        // Iniciar sessão se não estiver iniciada
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new SessionManager();
        }
        return self::$instance;
    }
    
    // Iniciar sessão após login bem-sucedido
    public function login($user_id, $user_data) {
        $_SESSION['user_id'] = $user_id;
        $_SESSION['user_tipo'] = $user_data['tipo'];
        $_SESSION['user_nome'] = $user_data['nome'];
        $_SESSION['user_email'] = $user_data['email'];
        $_SESSION['login_time'] = time();
        $_SESSION['last_activity'] = time();
        
        // Definir tempo de expiração da sessão (8 horas)
        $_SESSION['session_expire'] = time() + (8 * 60 * 60);
        
        // Registo de login
        error_log("LOGIN: User ID $user_id (" . $user_data['nome'] . ") autenticado como " . $user_data['tipo']);
    }
    
    // Verificar se o utilizador está autenticado
    public function isAuthenticated() {
        return isset($_SESSION['user_id']) && isset($_SESSION['session_expire']);
    }
    
    // Verificar tempo de sessão
    public function checkSessionTimeout() {
        if (!$this->isAuthenticated()) {
            return false;
        }
        
        // Verificar expiração da sessão
        if (time() > $_SESSION['session_expire']) {
            $this->logout();
            return false;
        }
        
        // Atualizar última atividade (renovar sessão se atividade recente)
        if (time() - $_SESSION['last_activity'] > 30 * 60) { // 30 minutos de inatividade
            $_SESSION['last_activity'] = time();
            $_SESSION['session_expire'] = time() + (8 * 60 * 60);
        }
        
        return true;
    }
    
    // Verificar permissões
    public function hasPermission($required_type) {
        if (!$this->isAuthenticated()) {
            return false;
        }
        
        $user_type = $_SESSION['user_tipo'];
        
        // Hierarquia de permissões: administrador > professor > aluno
        $permission_hierarchy = [
            'administrador' => ['administrador', 'professor', 'aluno'],
            'professor' => ['professor', 'aluno'],
            'aluno' => ['aluno']
        ];
        
        return in_array($required_type, $permission_hierarchy[$user_type] ?? []);
    }
    
    // Verificar se é administrador
    public function isAdmin() {
        return $this->hasPermission('administrador');
    }
    
    // Verificar se é professor
    public function isProfessor() {
        return $this->hasPermission('professor');
    }
    
    // Verificar se é aluno
    public function isStudent() {
        return $this->hasPermission('aluno');
    }
    
    // Obter informações do utilizador
    public function getUserInfo() {
        if (!$this->isAuthenticated()) {
            return null;
        }
        
        return [
            'id' => $_SESSION['user_id'],
            'tipo' => $_SESSION['user_tipo'],
            'nome' => $_SESSION['user_nome'],
            'email' => $_SESSION['user_email']
        ];
    }
    
    // Terminar sessão
    public function logout() {
        $user_id = $_SESSION['user_id'] ?? 'Desconhecido';
        error_log("LOGOUT: User ID $user_id terminou sessão");
        
        session_unset();
        session_destroy();
        session_start(); // Iniciar nova sessão vazia
    }
    
    // Redirecionar se não autenticado
    public function requireAuth($redirect_url = '/unishare/auth/login.php') {
        if (!$this->checkSessionTimeout()) {
            $current_url = urlencode($_SERVER['REQUEST_URI']);
            header("Location: $redirect_url?redirect=$current_url");
            exit();
        }
    }
    
    // Redirecionar se não tem permissão
    public function requirePermission($required_type, $redirect_url = '/unishare/index.php') {
        $this->requireAuth();
        
        if (!$this->hasPermission($required_type)) {
            $_SESSION['error_message'] = "Não tem permissão para aceder a esta página.";
            header("Location: $redirect_url");
            exit();
        }
    }
}

// Criar instância global
$session = SessionManager::getInstance();
?>