<?php
// test_session.php
session_start();

echo "<h1>Teste de Sessão e Base de Dados</h1>";

echo "<h2>1. Informação da Sessão:</h2>";
echo "<pre>";
echo "Session ID: " . session_id() . "\n";
echo "Session Status: " . session_status() . " (2 = ativa)\n\n";
echo "Conteúdo da Sessão:\n";
print_r($_SESSION);
echo "</pre>";

echo "<h2>2. Teste de Conexão à Base de Dados:</h2>";
try {
    require_once 'includes/db.php';
    echo "✓ Conexão à BD bem-sucedida<br>";
    
    // Testar consulta à tabela utilizadores
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM utilizadores");
    $result = $stmt->fetch();
    echo "✓ Total de utilizadores na BD: " . $result['total'] . "<br>";
    
    // Listar utilizadores
    $stmt = $pdo->query("SELECT id_utilizador, nome, email, tipo FROM utilizadores");
    $users = $stmt->fetchAll();
    
    echo "<h3>Utilizadores na base de dados:</h3>";
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>ID</th><th>Nome</th><th>Email</th><th>Tipo</th></tr>";
    foreach ($users as $user) {
        echo "<tr>";
        echo "<td>" . $user['id_utilizador'] . "</td>";
        echo "<td>" . $user['nome'] . "</td>";
        echo "<td>" . $user['email'] . "</td>";
        echo "<td>" . $user['tipo'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
} catch (Exception $e) {
    echo "✗ Erro na conexão: " . $e->getMessage();
}

echo "<h2>3. Teste de Upload (simulação):</h2>";
if (isset($_SESSION['user_id'])) {
    echo "<p>User ID na sessão: " . $_SESSION['user_id'] . "</p>";
    echo "<p>Testando inserção na tabela materiais...</p>";
    
    // Testar insert simulado
    try {
        $test_data = [
            'id_utilizador' => $_SESSION['user_id'],
            'id_curso' => 1,
            'titulo' => 'TESTE',
            'descricao' => 'Teste de inserção',
            'tipo' => 'documento',
            'ficheiro_url' => '/teste.pdf'
        ];
        
        echo "<p>✓ Dados de teste preparados</p>";
        echo "<pre>" . print_r($test_data, true) . "</pre>";
        
    } catch (Exception $e) {
        echo "<p>✗ Erro: " . $e->getMessage() . "</p>";
    }
} else {
    echo "<p>⚠️ Não autenticado. <a href='/unishare/auth/login.php'>Faça login primeiro</a></p>";
}

echo "<h2>4. Links de teste:</h2>";
echo "<ul>";
echo "<li><a href='/unishare/auth/login.php'>Página de Login</a></li>";
echo "<li><a href='/unishare/materiais/upload.php'>Upload de Material</a></li>";
echo "<li><a href='/unishare/index.php'>Página Inicial</a></li>";
echo "</ul>";

// Dica de login
echo "<h2>5. Dica para teste:</h2>";
echo "<p>Use estas credenciais de teste (do seu dump SQL):</p>";
echo "<ul>";
echo "<li><strong>Email:</strong> admin@admin.com</li>";
echo "<li><strong>Password:</strong> admin123 (teste no código)</li>";
echo "<li><strong>Email:</strong> joana.padrela@ua.pt</li>";
echo "<li><strong>Password:</strong> (verifique no código)</li>";
echo "</ul>";
?>