<?php
// debug_auth.php - Script para diagnosticar problemas de autenticação
session_start();
require_once __DIR__ . '/includes/db.php';

echo "<h1>Diagnóstico de Autenticação</h1>";
echo "<pre>";

// 1. Verificar sessão
echo "=== 1. INFORMAÇÃO DA SESSÃO ===\n";
echo "Session ID: " . session_id() . "\n";
echo "Session Status: " . session_status() . "\n";
echo "Session Cookie Params:\n";
print_r(session_get_cookie_params());
echo "\nConteúdo da Sessão:\n";
print_r($_SESSION);

// 2. Verificar utilizadores na BD
echo "\n\n=== 2. UTILIZADORES NA BASE DE DADOS ===\n";
try {
    $stmt = $pdo->query("SELECT id_utilizador, nome, email, tipo FROM utilizadores");
    $users = $stmt->fetchAll();
    
    foreach ($users as $user) {
        echo "ID: " . $user['id_utilizador'] . 
             " | Nome: " . $user['nome'] . 
             " | Email: " . $user['email'] . 
             " | Tipo: " . $user['tipo'] . "\n";
    }
} catch (PDOException $e) {
    echo "Erro: " . $e->getMessage() . "\n";
}

// 3. Testar login manual
echo "\n\n=== 3. TESTE DE LOGIN MANUAL ===\n";
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    echo "User ID na sessão: $user_id\n";
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM utilizadores WHERE id_utilizador = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
        
        if ($user) {
            echo "✓ Utilizador encontrado na BD:\n";
            echo "  Nome: " . $user['nome'] . "\n";
            echo "  Email: " . $user['email'] . "\n";
            echo "  Tipo: " . $user['tipo'] . "\n";
        } else {
            echo "✗ ERRO: User ID $user_id não existe na BD!\n";
        }
    } catch (PDOException $e) {
        echo "Erro: " . $e->getMessage() . "\n";
    }
} else {
    echo "Não autenticado.\n";
}

// 4. Verificar problemas comuns
echo "\n\n=== 4. VERIFICAÇÕES COMUNS ===\n";
echo "Tempo atual: " . date('Y-m-d H:i:s') . "\n";

if (ini_get('session.gc_maxlifetime')) {
    echo "session.gc_maxlifetime: " . ini_get('session.gc_maxlifetime') . " segundos\n";
}

if (isset($_SESSION['user_id'])) {
    echo "\nPara testar upload, use:\n";
    echo "User ID: " . $_SESSION['user_id'] . "\n";
    echo "URL: http://" . $_SERVER['HTTP_HOST'] . "/unishare/materiais/upload.php\n";
}

echo "</pre>";

// 5. Links úteis
echo "<h2>Links Úteis:</h2>";
echo "<ul>";
echo "<li><a href='/unishare/auth/login.php'>Login</a></li>";
echo "<li><a href='/unishare/auth/register.php'>Registar</a></li>";
echo "<li><a href='/unishare/materiais/upload.php'>Upload de Material</a></li>";
echo "<li><a href='/unishare/auth/logout.php'>Logout</a></li>";
echo "</ul>";

// 6. Botão para corrigir admin
if (isset($_GET['fixadmin'])) {
    try {
        $stmt = $pdo->prepare("UPDATE utilizadores SET tipo = 'administrador' WHERE email = 'admin@admin.com'");
        $stmt->execute();
        echo "<p style='color: green;'>✓ Tipo do admin corrigido para 'administrador'</p>";
    } catch (Exception $e) {
        echo "<p style='color: red;'>✗ Erro: " . $e->getMessage() . "</p>";
    }
}

echo "<p><a href='?fixadmin=1'>Corrigir tipo do admin (admin@admin.com → administrador)</a></p>";
?>