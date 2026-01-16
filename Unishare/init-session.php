<?php
// init-session.php
session_start();

// Para testes, defina todos os dados de sessão necessários
$_SESSION['user_id'] = 1;
$_SESSION['user_tipo'] = 'aluno';  // Pode mudar para 'professor' ou 'administrador'
$_SESSION['user_nome'] = 'João Silva';
$_SESSION['user_email'] = 'joao@email.com';

echo "<h1>Sessão inicializada com sucesso! ✅</h1>";
echo "<p><strong>ID:</strong> {$_SESSION['user_id']}</p>";
echo "<p><strong>Tipo:</strong> {$_SESSION['user_tipo']}</p>";
echo "<p><strong>Nome:</strong> {$_SESSION['user_nome']}</p>";
echo "<p><strong>Email:</strong> {$_SESSION['user_email']}</p>";
echo "<hr>";
echo "<h3>Links para testar:</h3>";
echo "<ul>";
echo "<li><a href='/unishare/materiais/'>Lista de Materiais</a></li>";
echo "<li><a href='/unishare/materiais/upload.php'>Fazer Upload</a></li>";
echo "<li><a href='/unishare/admin/painel-admin.php'>Painel Admin</a> (se for admin)</li>";
echo "</ul>";

// Para verificar toda a sessão
echo "<hr><h3>Dados completos da Sessão:</h3>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";
?>