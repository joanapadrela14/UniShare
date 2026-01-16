<?php
// auth/logout.php
require_once __DIR__ . '/../includes/session.php';

$session->logout();

// Redirecionar para login com mensagem
header("Location: login.php?logout=1");
exit();
?>