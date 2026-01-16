<?php
// debug_session.php
session_start();

echo "<h2>Informação da Sessão</h2>";
echo "<pre>";
echo "Session ID: " . session_id() . "\n";
echo "Session Status: " . session_status() . "\n\n";

echo "Conteúdo da Sessão:\n";
print_r($_SESSION);

echo "\n\nCookies:\n";
print_r($_COOKIE);

// Verificar utilizadores na base de dados
echo "\n\nUtilizadores na base de dados:\n";
try {
    $host = 'localhost';
    $dbname = 'unishare';
    $username = 'root';
    $password = '';
    
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $stmt = $pdo->query("SELECT id_utilizador, nome, email FROM utilizadores");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($users as $user) {
        echo "ID: {$user['id_utilizador']} - Nome: {$user['nome']} - Email: {$user['email']}\n";
    }
} catch (PDOException $e) {
    echo "Erro BD: " . $e->getMessage();
}
echo "</pre>";
?>