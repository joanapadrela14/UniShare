<?php
// auth/register.php
session_start();
require_once __DIR__ . '/../includes/db.php';

// Se já está logado, redireciona para index
if (isset($_SESSION['user_id'])) {
    header("Location: /unishare/index.php");
    exit();
}

$mensagem = '';
$nome = '';
$email = '';
$tipo = 'aluno'; // Valor padrão

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nome = trim($_POST["nome"] ?? '');
    $email = trim($_POST["email"] ?? '');
    $senha = trim($_POST["senha"] ?? '');
    $confirmar_senha = trim($_POST["confirmar_senha"] ?? '');
    $tipo = $_POST["tipo"] ?? 'aluno';
    
    // Validações
    $erros = [];
    
    if (empty($nome)) {
        $erros[] = "O nome é obrigatório.";
    }
    
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erros[] = "Email inválido.";
    }
    
    if (strlen($senha) < 6) {
        $erros[] = "A senha deve ter pelo menos 6 caracteres.";
    }
    
    if ($senha !== $confirmar_senha) {
        $erros[] = "As senhas não coincidem.";
    }
    
    // Verificar se o email já existe
    if (empty($erros)) {
        try {
            $stmt = $pdo->prepare("SELECT id_utilizador FROM utilizadores WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $erros[] = "Este email já está registado.";
            }
        } catch (PDOException $e) {
            $erros[] = "Erro ao verificar email. Tente novamente.";
        }
    }
    
    // Se não há erros, criar conta
    if (empty($erros)) {
        try {
            $password_hash = password_hash($senha, PASSWORD_DEFAULT);
            
            // Por segurança, novos registos são sempre alunos
            // Administradores devem ser criados manualmente
            $tipo_final = 'aluno'; // Forçar a aluno para novos registos
            
            $stmt = $pdo->prepare("
                INSERT INTO utilizadores (nome, email, password_hash, tipo, data_registo) 
                VALUES (?, ?, ?, ?, NOW())
            ");
            
            $stmt->execute([$nome, $email, $password_hash, $tipo_final]);
            
            $_SESSION['success_message'] = "Conta criada com sucesso! Faça login para continuar.";
            header("Location: login.php?success=1");
            exit();
            
        } catch (PDOException $e) {
            $mensagem = "Erro ao criar conta: " . $e->getMessage();
        }
    } else {
        $mensagem = implode("<br>", $erros);
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Criar Conta - UniShare</title>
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
        
        .register-card {
            background: white;
            border-radius: 1rem;
            box-shadow: 0 20px 40px rgba(5, 150, 105, 0.1);
            overflow: hidden;
            width: 100%;
            max-width: 500px;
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
        
        .input-group input, .input-group select {
            padding-left: 3rem;
            width: 100%;
            padding: 0.75rem 1rem 0.75rem 3rem;
            border: 2px solid #e5e7eb;
            border-radius: 0.5rem;
            transition: all 0.3s;
        }
        
        .input-group input:focus, .input-group select:focus {
            border-color: #059669;
            box-shadow: 0 0 0 3px rgba(5, 150, 105, 0.1);
            outline: none;
        }
        
        .password-strength {
            height: 4px;
            margin-top: 0.5rem;
            border-radius: 2px;
            transition: all 0.3s;
        }
        
        .strength-weak { background-color: #ef4444; width: 25%; }
        .strength-fair { background-color: #f59e0b; width: 50%; }
        .strength-good { background-color: #10b981; width: 75%; }
        .strength-strong { background-color: #059669; width: 100%; }
    </style>
</head>
<body>
    <div class="register-card mx-4">
        <div class="logo">
            <div class="w-16 h-16 bg-white rounded-full flex items-center justify-center mx-auto mb-4">
                <span class="text-2xl font-bold text-green-600">U</span>
            </div>
            <h1 class="text-2xl font-bold text-white">Criar Nova Conta</h1>
            <p class="text-green-100 mt-2">Junte-se à comunidade UniShare</p>
        </div>
        
        <div class="p-8">
            <?php if (!empty($mensagem)): ?>
                <div class="mb-6 p-4 bg-red-50 border border-red-200 text-red-600 rounded-lg">
                    <div class="flex items-center">
                        <i class="fas fa-exclamation-circle mr-3"></i>
                        <span><?= $mensagem ?></span>
                    </div>
                </div>
            <?php endif; ?>
            
            <form method="post" action="" id="registerForm">
                <div class="input-group">
                    <i class="fas fa-user"></i>
                    <input type="text" name="nome" placeholder="Nome completo" required
                           value="<?= htmlspecialchars($nome) ?>">
                </div>
                
                <div class="input-group">
                    <i class="fas fa-envelope"></i>
                    <input type="email" name="email" placeholder="Email" required
                           value="<?= htmlspecialchars($email) ?>">
                </div>
                
                <!-- Tipo de conta (oculto para novos registos, sempre aluno) -->
                <input type="hidden" name="tipo" value="aluno">
                
                <div class="input-group">
                    <i class="fas fa-lock"></i>
                    <input type="password" name="senha" id="senha" placeholder="Senha (mínimo 6 caracteres)" 
                           required minlength="6">
                </div>
                
                <div class="password-strength" id="passwordStrength"></div>
                <p class="text-xs text-gray-500 mt-1" id="passwordStrengthText">Força da senha</p>
                
                <div class="input-group">
                    <i class="fas fa-lock"></i>
                    <input type="password" name="confirmar_senha" placeholder="Confirmar senha" required>
                </div>
                
                <!-- Informação sobre tipos de conta -->
                <div class="mb-6 p-4 bg-blue-50 rounded-lg">
                    <p class="text-sm text-blue-700">
                        <i class="fas fa-info-circle mr-2"></i>
                        <strong>Nota:</strong> Todos os novos registos são criados como <strong>Alunos</strong>.<br>
                        Para ter uma conta de <strong>Professor</strong> ou <strong>Administrador</strong>, 
                        contacte a administração da plataforma.
                    </p>
                </div>
                
                <!-- Termos e condições -->
                <div class="mb-6">
                    <label class="flex items-start">
                        <input type="checkbox" name="terms" required class="mt-1 mr-2 h-4 w-4 text-green-600 rounded">
                        <span class="text-sm text-gray-600">
                            Concordo com os 
                            <a href="/unishare/termos.php" class="text-green-600 hover:underline">Termos de Serviço</a> 
                            e 
                            <a href="/unishare/privacidade.php" class="text-green-600 hover:underline">Política de Privacidade</a>
                        </span>
                    </label>
                </div>
                
                <button type="submit" 
                        class="w-full bg-gradient-to-r from-green-600 to-green-800 text-white py-3 rounded-lg font-semibold hover:from-green-700 hover:to-green-900 transition shadow-md">
                    <i class="fas fa-user-plus mr-2"></i>Criar Conta
                </button>
            </form>
            
            <div class="mt-8 text-center">
                <p class="text-gray-600">
                    Já tem uma conta? 
                    <a href="login.php" class="text-green-600 font-semibold hover:underline">
                        <i class="fas fa-sign-in-alt mr-1"></i>Entrar
                    </a>
                </p>
            </div>
            
            <div class="mt-8 pt-6 border-t border-gray-200">
                <p class="text-sm text-gray-500 text-center">
                    <i class="fas fa-shield-alt mr-1"></i>
                    Os seus dados estão seguros e nunca serão partilhados.
                </p>
            </div>
        </div>
    </div>
    
    <script>
        // Verificador de força da senha
        document.getElementById('senha').addEventListener('input', function() {
            const password = this.value;
            const strengthBar = document.getElementById('passwordStrength');
            const strengthText = document.getElementById('passwordStrengthText');
            
            let strength = 0;
            let text = 'Força da senha';
            
            if (password.length >= 6) strength++;
            if (password.length >= 8) strength++;
            if (/[A-Z]/.test(password)) strength++;
            if (/[0-9]/.test(password)) strength++;
            if (/[^A-Za-z0-9]/.test(password)) strength++;
            
            // Atualizar barra
            strengthBar.className = 'password-strength';
            if (password.length === 0) {
                strengthBar.classList.add('strength-weak');
                strengthBar.style.width = '0%';
            } else if (strength <= 1) {
                strengthBar.classList.add('strength-weak');
                text = 'Fraca';
            } else if (strength <= 2) {
                strengthBar.classList.add('strength-fair');
                text = 'Média';
            } else if (strength <= 3) {
                strengthBar.classList.add('strength-good');
                text = 'Boa';
            } else {
                strengthBar.classList.add('strength-strong');
                text = 'Forte';
            }
            
            strengthText.textContent = text;
        });
        
        // Validar confirmação de senha
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const senha = document.querySelector('input[name="senha"]').value;
            const confirmar = document.querySelector('input[name="confirmar_senha"]').value;
            const termos = document.querySelector('input[name="terms"]').checked;
            
            if (senha !== confirmar) {
                e.preventDefault();
                alert('As senhas não coincidem!');
                return;
            }
            
            if (!termos) {
                e.preventDefault();
                alert('Deve aceitar os termos e condições!');
                return;
            }
        });
        
        // Mostrar/ocultar senha
        document.addEventListener('DOMContentLoaded', function() {
            const passwordInputs = document.querySelectorAll('input[type="password"]');
            
            passwordInputs.forEach(input => {
                const inputGroup = input.parentElement;
                const eyeIcon = document.createElement('i');
                eyeIcon.className = 'fas fa-eye absolute right-3 top-1/2 transform -translate-y-1/2 cursor-pointer text-gray-400';
                eyeIcon.style.right = '1rem';
                
                eyeIcon.addEventListener('click', function() {
                    if (input.type === 'password') {
                        input.type = 'text';
                        eyeIcon.className = 'fas fa-eye-slash absolute right-3 top-1/2 transform -translate-y-1/2 cursor-pointer text-gray-600';
                    } else {
                        input.type = 'password';
                        eyeIcon.className = 'fas fa-eye absolute right-3 top-1/2 transform -translate-y-1/2 cursor-pointer text-gray-400';
                    }
                });
                
                inputGroup.appendChild(eyeIcon);
            });
        });
    </script>
</body>
</html>