<?php
// includes/auth_admin.php
session_start();

// Verificar se o utilizador está logado
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

// Verificar se é administrador
if ($_SESSION['tipo'] !== 'administrador') {
    header('Location: ../index.php');
    exit();
}
?>