<?php
// includes/db.php - Adicionar debugging
try {
    $host = 'localhost';
    $dbname = 'unishare';
    $username = 'root';
    $password = '';
    
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    
    // DEBUG: Verificar conexão
    error_log("Conexão BD estabelecida para $dbname");
    
} catch (PDOException $e) {
    error_log("ERRO CRÍTICO BD: " . $e->getMessage());
    die("Erro de conexão com a base de dados. Por favor, tente novamente mais tarde.");
}
?>