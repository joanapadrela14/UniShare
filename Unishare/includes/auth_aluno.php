<?php
// includes/auth_aluno.php
session_start();
require_once __DIR__ . '/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: /unishare/auth/login.php");
    exit();
}

if (!isset($_SESSION['user_tipo']) || $_SESSION['user_tipo'] != 'aluno') {
    header("Location: /unishare/index.php?error=Acesso não autorizado");
    exit();
}
?>