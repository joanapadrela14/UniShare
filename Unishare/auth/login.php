<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/session.php';

$mensagem = '';

// Se já está logado, redireciona para index
if ($session->isAuthenticated()) {
    header("Location: /unishare/index.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"] ?? '');
    $senha = trim($_POST["senha"] ?? '');
    
    if (empty($email) || empty($senha)) {
        $mensagem = "Por favor preencha todos os campos.";
    } else {
        try {
            // Busca o utilizador
            $sql = "SELECT * FROM utilizadores WHERE email = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($senha, $user['password_hash'])) {
                // Login bem-sucedido usando SessionManager
                $session->login($user['id_utilizador'], [
                    'tipo' => $user['tipo'],
                    'nome' => $user['nome'],
                    'email' => $user['email']
                ]);
                
                // Registar log de login
                try {
                    $sql_log = "INSERT INTO logs_admin (id_admin, acao, data_acao) VALUES (?, ?, NOW())";
                    $stmt_log = $pdo->prepare($sql_log);
                    $stmt_log->execute([$user['id_utilizador'], "Login no sistema"]);
                } catch (Exception $e) {
                    // Ignora erro se a tabela não existir
                    error_log("Nota: Tabela logs_admin não encontrada ou erro: " . $e->getMessage());
                }
                
                // Redireciona para a página anterior ou index
                $redirect = $_GET['redirect'] ?? '/unishare/index.php';
                header("Location: $redirect");
                exit();
            } else {
                $mensagem = "Email ou senha incorretos.";
                error_log("TENTATIVA DE LOGIN FALHADA - Email: " . $email);
            }
        } catch (PDOException $e) {
            error_log("Erro no login: " . $e->getMessage());
            $mensagem = "Ocorreu um erro no sistema. Por favor, tente novamente.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Entrar - UniShare</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .login-card {
            background: white;
            border-radius: 1rem;
            box-shadow: 0 20px 40px rgba(5, 150, 105, 0.1);
            overflow: hidden;
            width: 100%;
            max-width: 420px;
        }
        
        .logo {
            background: linear-gradient(135deg, #059669 0%, #065f46 100%);
            padding: 2rem;
            text-align: center;
        }
        
        .input-group {
            position: relative;
            margin-bottom: 1.5rem;
        }
        
        .input-group i {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: #059669;
        }
        
        .input-group input {
            padding-left: 3rem;
            width: 100%;
            padding: 0.75rem 1rem 0.75rem 3rem;
            border: 2px solid #e5e7eb;
            border-radius: 0.5rem;
            transition: all 0.3s;
        }
        
        .input-group input:focus {
            border-color: #059669;
            box-shadow: 0 0 0 3px rgba(5, 150, 105, 0.1);
            outline: none;
        }
        
        .remember-forgot {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }
    </style>
</head>
<body>
    <div class="login-card mx-4">
        <div class="logo">
            <div class="w-16 h-16 bg-white rounded-full flex items-center justify-center mx-auto mb-4">
                <span class="text-2xl font-bold text-green-600">U</span>
            </div>
            <h1 class="text-2xl font-bold text-white">Bem-vindo de volta</h1>
            <p class="text-green-100 mt-2">Entre na sua conta UniShare</p>
        </div>
        
        <div class="p-8">
            <?php if (isset($_GET['success'])): ?>
                <div class="mb-6 p-4 bg-green-50 border border-green-200 text-green-600 rounded-lg">
                    <div class="flex items-center">
                        <i class="fas fa-check-circle mr-3"></i>
                        <span>Conta criada com sucesso! Faça login para continuar.</span>
                    </div>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($mensagem)): ?>
                <div class="mb-6 p-4 bg-red-50 border border-red-200 text-red-600 rounded-lg">
                    <div class="flex items-center">
                        <i class="fas fa-exclamation-circle mr-3"></i>
                        <span><?= htmlspecialchars($mensagem) ?></span>
                    </div>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error_message'])): ?>
                <div class="mb-6 p-4 bg-yellow-50 border border-yellow-200 text-yellow-600 rounded-lg">
                    <div class="flex items-center">
                        <i class="fas fa-exclamation-triangle mr-3"></i>
                        <span><?= htmlspecialchars($_SESSION['error_message']) ?></span>
                    </div>
                </div>
                <?php unset($_SESSION['error_message']); ?>
            <?php endif; ?>
            
            <form method="post" action="">
                <div class="input-group">
                    <i class="fas fa-envelope"></i>
                    <input type="email" name="email" placeholder="Email" required
                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                </div>
                
                <div class="input-group">
                    <i class="fas fa-lock"></i>
                    <input type="password" name="senha" placeholder="Senha" required>
                </div>
                
                <div class="remember-forgot">
                    <label class="flex items-center">
                        <input type="checkbox" name="remember" class="mr-2 h-4 w-4 text-green-600 rounded">
                        <span class="text-sm text-gray-600">Lembrar-me</span>
                    </label>
                    <a href="#" class="text-sm text-green-600 hover:underline">
                        Esqueceu a senha?
                    </a>
                </div>
                
                <button type="submit" 
                        class="w-full bg-gradient-to-r from-green-600 to-green-800 text-white py-3 rounded-lg font-semibold hover:from-green-700 hover:to-green-900 transition shadow-md">
                    <i class="fas fa-sign-in-alt mr-2"></i>Entrar
                </button>
            </form>
            
            <div class="mt-8 text-center">
                <p class="text-gray-600">
                    Ainda não tem uma conta? 
                    <a href="register.php" class="text-green-600 font-semibold hover:underline">
                        <i class="fas fa-user-plus mr-1"></i>Criar conta
                    </a>
                </p>
            </div>
            
            <div class="mt-8 pt-6 border-t border-gray-200">
                <p class="text-sm text-gray-500 text-center">
                    <i class="fas fa-info-circle mr-1"></i>
                    Use o seu email universitário para ter acesso a todos os recursos.
                </p>
            </div>
        </div>
    </div>
    
    <script>
        // Adicionar funcionalidade de mostrar/ocultar senha
        document.addEventListener('DOMContentLoaded', function() {
            const passwordInput = document.querySelector('input[name="senha"]');
            const inputGroup = passwordInput.parentElement;
            
            // Adicionar ícone de olho
            const eyeIcon = document.createElement('i');
            eyeIcon.className = 'fas fa-eye absolute right-3 top-1/2 transform -translate-y-1/2 cursor-pointer text-gray-400';
            eyeIcon.style.right = '1rem';
            
            eyeIcon.addEventListener('click', function() {
                if (passwordInput.type === 'password') {
                    passwordInput.type = 'text';
                    eyeIcon.className = 'fas fa-eye-slash absolute right-3 top-1/2 transform -translate-y-1/2 cursor-pointer text-gray-600';
                } else {
                    passwordInput.type = 'password';
                    eyeIcon.className = 'fas fa-eye absolute right-3 top-1/2 transform -translate-y-1/2 cursor-pointer text-gray-400';
                }
            });
            
            inputGroup.appendChild(eyeIcon);
        });
    </script>
</body>
</html>