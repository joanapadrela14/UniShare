<?php
session_start();

// Se já estiver logado, redirecionar
if (isset($_SESSION['user_id'])) {
    header("Location: /unishare/index.php");
    exit();
}

// Simulação de login (para testes)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    
    // Login de teste
    if ($email === 'admin@unishare.pt' && $password === 'admin123') {
        $_SESSION['user_id'] = 1;
        $_SESSION['user_tipo'] = 'administrador';
        $_SESSION['user_nome'] = 'Administrador';
        $_SESSION['user_email'] = 'admin@unishare.pt';
        
        $redirect = $_SESSION['redirect_url'] ?? '/unishare/index.php';
        unset($_SESSION['redirect_url']);
        header("Location: $redirect");
        exit();
    }
    
    // Outros logins de teste
    if ($email === 'professor@unishare.pt' && $password === 'prof123') {
        $_SESSION['user_id'] = 2;
        $_SESSION['user_tipo'] = 'professor';
        $_SESSION['user_nome'] = 'Professor Teste';
        $_SESSION['user_email'] = 'professor@unishare.pt';
        
        $redirect = $_SESSION['redirect_url'] ?? '/unishare/index.php';
        unset($_SESSION['redirect_url']);
        header("Location: $redirect");
        exit();
    }
    
    if ($email === 'aluno@unishare.pt' && $password === 'aluno123') {
        $_SESSION['user_id'] = 3;
        $_SESSION['user_tipo'] = 'aluno';
        $_SESSION['user_nome'] = 'Aluno Teste';
        $_SESSION['user_email'] = 'aluno@unishare.pt';
        
        $redirect = $_SESSION['redirect_url'] ?? '/unishare/index.php';
        unset($_SESSION['redirect_url']);
        header("Location: $redirect");
        exit();
    }
    
    $error = "Credenciais inválidas";
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - UniShare</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50 min-h-screen flex items-center justify-center">
    <div class="max-w-md w-full bg-white rounded-xl shadow-lg p-8">
        <div class="text-center mb-8">
            <div class="w-16 h-16 bg-gradient-to-r from-purple-600 to-purple-800 rounded-lg flex items-center justify-center mx-auto mb-4">
                <i class="fas fa-share-alt text-white text-2xl"></i>
            </div>
            <h1 class="text-2xl font-bold text-gray-900">Entrar no UniShare</h1>
            <p class="text-gray-600 mt-2">Aceda à sua conta para continuar</p>
        </div>
        
        <?php if (isset($error)): ?>
            <div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-6">
                <p class="text-red-700"><?= htmlspecialchars($error) ?></p>
            </div>
        <?php endif; ?>
        
        <form method="post" action="" class="space-y-6">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Email</label>
                <input type="email" 
                       name="email" 
                       required
                       placeholder="seu@email.com"
                       class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:ring-2 focus:ring-purple-500 focus:border-transparent">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Password</label>
                <input type="password" 
                       name="password" 
                       required
                       placeholder="••••••••"
                       class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:ring-2 focus:ring-purple-500 focus:border-transparent">
            </div>
            
            <div class="flex items-center justify-between">
                <label class="flex items-center">
                    <input type="checkbox" name="remember" class="h-4 w-4 text-purple-600 rounded">
                    <span class="ml-2 text-sm text-gray-700">Lembrar-me</span>
                </label>
                <a href="#" class="text-sm text-purple-600 hover:text-purple-800">Esqueceu a password?</a>
            </div>
            
            <button type="submit" 
                    class="w-full py-3 bg-gradient-to-r from-purple-600 to-purple-800 text-white rounded-lg hover:from-purple-700 hover:to-purple-900 font-medium transition">
                <i class="fas fa-sign-in-alt mr-2"></i> Entrar
            </button>
        </form>
        
        <div class="mt-8 pt-6 border-t text-center">
            <p class="text-gray-600">Ainda não tem conta?</p>
            <a href="/unishare/registar.php" 
               class="inline-block mt-2 px-6 py-2 border-2 border-purple-600 text-purple-600 rounded-lg hover:bg-purple-50 font-medium transition">
                Criar Conta
            </a>
        </div>
        
        <!-- Credenciais de teste -->
        <div class="mt-8 p-4 bg-gray-50 rounded-lg">
            <h3 class="font-medium text-gray-700 mb-2">Credenciais para Teste:</h3>
            <div class="space-y-1 text-sm text-gray-600">
                <p><strong>Admin:</strong> admin@unishare.pt / admin123</p>
                <p><strong>Professor:</strong> professor@unishare.pt / prof123</p>
                <p><strong>Aluno:</strong> aluno@unishare.pt / aluno123</p>
            </div>
        </div>
    </div>
</body>
</html>