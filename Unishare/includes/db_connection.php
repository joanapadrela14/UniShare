<?php
// includes/db_connection.php

$host = 'localhost';
$dbname = 'unishare'; // Altere para o nome do seu banco de dados
$username = 'root'; // Usuário do MySQL (padrão XAMPP)
$password = ''; // Senha do MySQL (padrão XAMPP é vazia)

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    
    // Configurar PDO para lançar exceções em caso de erro
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    
    // Opcional: Configurar timezone
    $pdo->exec("SET time_zone = '+00:00'");
    
} catch (PDOException $e) {
    die("Erro na conexão com a base de dados: " . $e->getMessage());
}
?>