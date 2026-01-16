<?php
// configuracoes.php
session_start();
require_once __DIR__ . '/includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: /unishare/auth/login.php");
    exit();
}

$title = "Configurações - UniShare";

$message = '';
$error = '';

// Obter informações do utilizador
try {
    $stmt = $pdo->prepare("SELECT * FROM utilizadores WHERE id_utilizador = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Erro ao carregar informações: " . $e->getMessage();
}

// Processar atualização de perfil
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_profile') {
        $nome = trim($_POST['nome'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $biografia = trim($_POST['biografia'] ?? '');
        
        if (empty($nome)) {
            $error = 'O nome é obrigatório!';
        } elseif (empty($email)) {
            $error = 'O email é obrigatório!';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Email inválido!';
        } else {
            try {
                // Verificar se o email já existe (exceto para o próprio utilizador)
                $stmt_check = $pdo->prepare("SELECT id_utilizador FROM utilizadores WHERE email = ? AND id_utilizador != ?");
                $stmt_check->execute([$email, $_SESSION['user_id']]);
                
                if ($stmt_check->fetch()) {
                    $error = 'Este email já está em uso por outro utilizador!';
                } else {
                    $stmt_update = $pdo->prepare("
                        UPDATE utilizadores 
                        SET nome = ?, email = ?, biografia = ? 
                        WHERE id_utilizador = ?
                    ");
                    $stmt_update->execute([$nome, $email, $biografia, $_SESSION['user_id']]);
                    
                    // Atualizar sessão
                    $_SESSION['user_nome'] = $nome;
                    
                    $message = 'Perfil atualizado com sucesso!';
                    
                    // Recarregar dados do utilizador
                    $stmt = $pdo->prepare("SELECT * FROM utilizadores WHERE id_utilizador = ?");
                    $stmt->execute([$_SESSION['user_id']]);
                    $user = $stmt->fetch(PDO::FETCH_ASSOC);
                }
            } catch (PDOException $e) {
                $error = 'Erro ao atualizar perfil: ' . $e->getMessage();
            }
        }
    }
    
    elseif ($action === 'change_password') {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        if (empty($current_password)) {
            $error = 'A palavra-passe atual é obrigatória!';
        } elseif (empty($new_password)) {
            $error = 'A nova palavra-passe é obrigatória!';
        } elseif (strlen($new_password) < 6) {
            $error = 'A nova palavra-passe deve ter pelo menos 6 caracteres!';
        } elseif ($new_password !== $confirm_password) {
            $error = 'As palavras-passe não coincidem!';
        } else {
            try {
                // Verificar palavra-passe atual
                $stmt_check = $pdo->prepare("SELECT palavra_passe FROM utilizadores WHERE id_utilizador = ?");
                $stmt_check->execute([$_SESSION['user_id']]);
                $db_password = $stmt_check->fetchColumn();
                
                if (!password_verify($current_password, $db_password)) {
                    $error = 'Palavra-passe atual incorreta!';
                } else {
                    $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
                    
                    $stmt_update = $pdo->prepare("UPDATE utilizadores SET palavra_passe = ? WHERE id_utilizador = ?");
                    $stmt_update->execute([$new_password_hash, $_SESSION['user_id']]);
                    
                    $message = 'Palavra-passe alterada com sucesso!';
                }
            } catch (PDOException $e) {
                $error = 'Erro ao alterar palavra-passe: ' . $e->getMessage();
            }
        }
    }
    
    elseif ($action === 'update_notifications') {
        $notificacoes_email = isset($_POST['notificacoes_email']) ? 1 : 0;
        $notificacoes_novos_materiais = isset($_POST['notificacoes_novos_materiais']) ? 1 : 0;
        $notificacoes_comentarios = isset($_POST['notificacoes_comentarios']) ? 1 : 0;
        $notificacoes_atualizacoes = isset($_POST['notificacoes_atualizacoes']) ? 1 : 0;
        
        try {
            $stmt_update = $pdo->prepare("
                UPDATE utilizadores 
                SET notificacoes_email = ?, 
                    notificacoes_novos_materiais = ?, 
                    notificacoes_comentarios = ?, 
                    notificacoes_atualizacoes = ? 
                WHERE id_utilizador = ?
            ");
            $stmt_update->execute([
                $notificacoes_email,
                $notificacoes_novos_materiais,
                $notificacoes_comentarios,
                $notificacoes_atualizacoes,
                $_SESSION['user_id']
            ]);
            
            $message = 'Configurações de notificações atualizadas com sucesso!';
            
            // Recarregar dados do utilizador
            $stmt = $pdo->prepare("SELECT * FROM utilizadores WHERE id_utilizador = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            $error = 'Erro ao atualizar notificações: ' . $e->getMessage();
        }
    }
    
    elseif ($action === 'delete_account') {
        $confirm_text = $_POST['confirm_text'] ?? '';
        
        if ($confirm_text !== 'ELIMINAR CONTA') {
            $error = 'Por favor, escreva "ELIMINAR CONTA" para confirmar.';
        } else {
            try {
                // Iniciar transação
                $pdo->beginTransaction();
                
                // Registrar ação de eliminação
                $stmt_log = $pdo->prepare("
                    INSERT INTO atividades (id_utilizador, tipo, descricao, data) 
                    VALUES (?, 'system', 'Conta eliminada pelo utilizador', NOW())
                ");
                $stmt_log->execute([$_SESSION['user_id']]);
                
                // Desativar conta (em vez de eliminar)
                $stmt_update = $pdo->prepare("
                    UPDATE utilizadores 
                    SET estado = 'inativo', email = CONCAT(email, '_deleted_', UNIX_TIMESTAMP())
                    WHERE id_utilizador = ?
                ");
                $stmt_update->execute([$_SESSION['user_id']]);
                
                $pdo->commit();
                
                // Terminar sessão
                session_destroy();
                
                // Redirecionar para página inicial
                header("Location: /unishare/index.php?message=Conta eliminada com sucesso");
                exit();
                
            } catch (PDOException $e) {
                $pdo->rollBack();
                $error = 'Erro ao eliminar conta: ' . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-100">
    <?php include(__DIR__ . '/includes/header.php'); ?>
    
    <div class="container mx-auto px-4 py-8">
        <h1 class="text-3xl font-bold text-gray-800 mb-8">Configurações</h1>
        
        <!-- Mensagens -->
        <?php if ($message): ?>
            <div class="mb-6 p-4 bg-green-50 border-l-4 border-green-500 rounded-r-lg">
                <div class="flex items-center">
                    <i class="fas fa-check-circle text-green-500 mr-3"></i>
                    <p class="text-green-700"><?= htmlspecialchars($message) ?></p>
                </div>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="mb-6 p-4 bg-red-50 border-l-4 border-red-500 rounded-r-lg">
                <div class="flex items-center">
                    <i class="fas fa-exclamation-circle text-red-500 mr-3"></i>
                    <p class="text-red-700"><?= htmlspecialchars($error) ?></p>
                </div>
            </div>
        <?php endif; ?>
        
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Menu Lateral -->
            <div class="lg:col-span-1">
                <div class="bg-white rounded-lg shadow">
                    <nav class="p-4">
                        <ul class="space-y-2">
                            <li>
                                <a href="#perfil" 
                                   class="flex items-center p-3 text-gray-700 hover:bg-gray-100 rounded-lg transition">
                                    <i class="fas fa-user mr-3"></i>
                                    <span>Perfil</span>
                                </a>
                            </li>
                            <li>
                                <a href="#seguranca" 
                                   class="flex items-center p-3 text-gray-700 hover:bg-gray-100 rounded-lg transition">
                                    <i class="fas fa-lock mr-3"></i>
                                    <span>Segurança</span>
                                </a>
                            </li>
                            <li>
                                <a href="#notificacoes" 
                                   class="flex items-center p-3 text-gray-700 hover:bg-gray-100 rounded-lg transition">
                                    <i class="fas fa-bell mr-3"></i>
                                    <span>Notificações</span>
                                </a>
                            </li>
                            <li>
                                <a href="#privacidade" 
                                   class="flex items-center p-3 text-gray-700 hover:bg-gray-100 rounded-lg transition">
                                    <i class="fas fa-shield-alt mr-3"></i>
                                    <span>Privacidade</span>
                                </a>
                            </li>
                            <li>
                                <a href="#eliminar" 
                                   class="flex items-center p-3 text-red-600 hover:bg-red-50 rounded-lg transition">
                                    <i class="fas fa-trash-alt mr-3"></i>
                                    <span>Eliminar Conta</span>
                                </a>
                            </li>
                        </ul>
                    </nav>
                </div>
            </div>
            
            <!-- Conteúdo -->
            <div class="lg:col-span-2">
                <!-- Perfil -->
                <div id="perfil" class="bg-white rounded-lg shadow mb-8">
                    <div class="p-6 border-b">
                        <h2 class="text-xl font-bold text-gray-800">Informações do Perfil</h2>
                    </div>
                    <div class="p-6">
                        <form method="POST" action="">
                            <input type="hidden" name="action" value="update_profile">
                            
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Nome Completo *</label>
                                    <input type="text" 
                                           name="nome" 
                                           value="<?= htmlspecialchars($user['nome'] ?? '') ?>" 
                                           required
                                           class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500">
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Email *</label>
                                    <input type="email" 
                                           name="email" 
                                           value="<?= htmlspecialchars($user['email'] ?? '') ?>" 
                                           required
                                           class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500">
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Biografia</label>
                                    <textarea name="biografia" 
                                              rows="4"
                                              class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500"><?= htmlspecialchars($user['biografia'] ?? '') ?></textarea>
                                    <p class="text-sm text-gray-500 mt-1">Conte-nos um pouco sobre si.</p>
                                </div>
                                
                                <div>
                                    <button type="submit" 
                                            class="bg-green-600 text-white px-6 py-2 rounded-lg hover:bg-green-700 transition font-medium">
                                        <i class="fas fa-save mr-2"></i> Guardar Alterações
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Segurança -->
                <div id="seguranca" class="bg-white rounded-lg shadow mb-8">
                    <div class="p-6 border-b">
                        <h2 class="text-xl font-bold text-gray-800">Segurança</h2>
                    </div>
                    <div class="p-6">
                        <form method="POST" action="">
                            <input type="hidden" name="action" value="change_password">
                            
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Palavra-passe Atual *</label>
                                    <input type="password" 
                                           name="current_password" 
                                           required
                                           class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500">
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Nova Palavra-passe *</label>
                                    <input type="password" 
                                           name="new_password" 
                                           required
                                           minlength="6"
                                           class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500">
                                    <p class="text-sm text-gray-500 mt-1">Mínimo de 6 caracteres.</p>
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Confirmar Nova Palavra-passe *</label>
                                    <input type="password" 
                                           name="confirm_password" 
                                           required
                                           class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500">
                                </div>
                                
                                <div>
                                    <button type="submit" 
                                            class="bg-green-600 text-white px-6 py-2 rounded-lg hover:bg-green-700 transition font-medium">
                                        <i class="fas fa-key mr-2"></i> Alterar Palavra-passe
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Notificações -->
                <div id="notificacoes" class="bg-white rounded-lg shadow mb-8">
                    <div class="p-6 border-b">
                        <h2 class="text-xl font-bold text-gray-800">Notificações</h2>
                    </div>
                    <div class="p-6">
                        <form method="POST" action="">
                            <input type="hidden" name="action" value="update_notifications">
                            
                            <div class="space-y-4">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <p class="font-medium text-gray-800">Notificações por Email</p>
                                        <p class="text-sm text-gray-500">Receba notificações importantes por email</p>
                                    </div>
                                    <div class="relative inline-block w-12 mr-2 align-middle select-none">
                                        <input type="checkbox" 
                                               name="notificacoes_email" 
                                               id="notificacoes_email" 
                                               value="1"
                                               <?= ($user['notificacoes_email'] ?? 1) ? 'checked' : '' ?>
                                               class="toggle-checkbox absolute block w-6 h-6 rounded-full bg-white border-4 appearance-none cursor-pointer">
                                        <label for="notificacoes_email" 
                                               class="toggle-label block overflow-hidden h-6 rounded-full bg-gray-300 cursor-pointer"></label>
                                    </div>
                                </div>
                                
                                <div class="flex items-center justify-between">
                                    <div>
                                        <p class="font-medium text-gray-800">Novos Materiais</p>
                                        <p class="text-sm text-gray-500">Notificar quando houver novos materiais nos seus cursos</p>
                                    </div>
                                    <div class="relative inline-block w-12 mr-2 align-middle select-none">
                                        <input type="checkbox" 
                                               name="notificacoes_novos_materiais" 
                                               id="notificacoes_novos_materiais" 
                                               value="1"
                                               <?= ($user['notificacoes_novos_materiais'] ?? 1) ? 'checked' : '' ?>
                                               class="toggle-checkbox absolute block w-6 h-6 rounded-full bg-white border-4 appearance-none cursor-pointer">
                                        <label for="notificacoes_novos_materiais" 
                                               class="toggle-label block overflow-hidden h-6 rounded-full bg-gray-300 cursor-pointer"></label>
                                    </div>
                                </div>
                                
                                <div class="flex items-center justify-between">
                                    <div>
                                        <p class="font-medium text-gray-800">Comentários</p>
                                        <p class="text-sm text-gray-500">Notificar quando alguém comentar nos seus materiais</p>
                                    </div>
                                    <div class="relative inline-block w-12 mr-2 align-middle select-none">
                                        <input type="checkbox" 
                                               name="notificacoes_comentarios" 
                                               id="notificacoes_comentarios" 
                                               value="1"
                                               <?= ($user['notificacoes_comentarios'] ?? 1) ? 'checked' : '' ?>
                                               class="toggle-checkbox absolute block w-6 h-6 rounded-full bg-white border-4 appearance-none cursor-pointer">
                                        <label for="notificacoes_comentarios" 
                                               class="toggle-label block overflow-hidden h-6 rounded-full bg-gray-300 cursor-pointer"></label>
                                    </div>
                                </div>
                                
                                <div class="flex items-center justify-between">
                                    <div>
                                        <p class="font-medium text-gray-800">Atualizações do Sistema</p>
                                        <p class="text-sm text-gray-500">Notificar sobre atualizações e novidades da plataforma</p>
                                    </div>
                                    <div class="relative inline-block w-12 mr-2 align-middle select-none">
                                        <input type="checkbox" 
                                               name="notificacoes_atualizacoes" 
                                               id="notificacoes_atualizacoes" 
                                               value="1"
                                               <?= ($user['notificacoes_atualizacoes'] ?? 1) ? 'checked' : '' ?>
                                               class="toggle-checkbox absolute block w-6 h-6 rounded-full bg-white border-4 appearance-none cursor-pointer">
                                        <label for="notificacoes_atualizacoes" 
                                               class="toggle-label block overflow-hidden h-6 rounded-full bg-gray-300 cursor-pointer"></label>
                                    </div>
                                </div>
                                
                                <div class="pt-4">
                                    <button type="submit" 
                                            class="bg-green-600 text-white px-6 py-2 rounded-lg hover:bg-green-700 transition font-medium">
                                        <i class="fas fa-save mr-2"></i> Guardar Configurações
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Eliminar Conta -->
                <div id="eliminar" class="bg-white rounded-lg shadow">
                    <div class="p-6 border-b">
                        <h2 class="text-xl font-bold text-gray-800">Eliminar Conta</h2>
                    </div>
                    <div class="p-6">
                        <div class="bg-red-50 border-l-4 border-red-500 p-4 mb-6">
                            <div class="flex">
                                <div class="flex-shrink-0">
                                    <i class="fas fa-exclamation-triangle text-red-500"></i>
                                </div>
                                <div class="ml-3">
                                    <p class="text-sm text-red-700">
                                        <strong>Atenção:</strong> Esta ação é irreversível. Ao eliminar a sua conta:
                                    </p>
                                    <ul class="mt-2 text-sm text-red-700 list-disc list-inside">
                                        <li>Todos os seus dados pessoais serão removidos</li>
                                        <li>Os materiais que partilhou permanecerão na plataforma</li>
                                        <li>Perderá acesso a todos os seus cursos e materiais</li>
                                        <li>Os seus pontos e recompensas serão perdidos</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        
                        <form method="POST" action="" onsubmit="return confirmDelete()">
                            <input type="hidden" name="action" value="delete_account">
                            
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        Para confirmar, escreva "ELIMINAR CONTA"
                                    </label>
                                    <input type="text" 
                                           name="confirm_text" 
                                           required
                                           class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500">
                                </div>
                                
                                <div>
                                    <button type="submit" 
                                            class="bg-red-600 text-white px-6 py-2 rounded-lg hover:bg-red-700 transition font-medium">
                                        <i class="fas fa-trash-alt mr-2"></i> Eliminar Conta Permanentemente
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <?php include(__DIR__ . '/includes/footer.php'); ?>
    
    <script>
    // Toggle switch styling
    document.querySelectorAll('.toggle-checkbox').forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            const label = this.nextElementSibling;
            if (this.checked) {
                label.classList.remove('bg-gray-300');
                label.classList.add('bg-green-500');
            } else {
                label.classList.remove('bg-green-500');
                label.classList.add('bg-gray-300');
            }
        });
        
        // Initialize toggle state
        const label = checkbox.nextElementSibling;
        if (checkbox.checked) {
            label.classList.add('bg-green-500');
        } else {
            label.classList.add('bg-gray-300');
        }
    });
    
    // Smooth scroll for anchor links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });
    
    // Highlight active section based on scroll
    window.addEventListener('scroll', function() {
        const sections = document.querySelectorAll('div[id]');
        const navLinks = document.querySelectorAll('nav a[href^="#"]');
        
        let current = '';
        sections.forEach(section => {
            const sectionTop = section.offsetTop - 100;
            if (scrollY >= sectionTop) {
                current = section.getAttribute('id');
            }
        });
        
        navLinks.forEach(link => {
            link.classList.remove('bg-green-100', 'text-green-800');
            if (link.getAttribute('href') === `#${current}`) {
                link.classList.add('bg-green-100', 'text-green-800');
            }
        });
    });
    
    function confirmDelete() {
        return confirm('Tem certeza que deseja eliminar a sua conta? Esta ação é irreversível!');
    }
    </script>
    
    <style>
    /* Toggle switch styles */
    .toggle-checkbox:checked {
        right: 0;
        border-color: #10b981;
    }
    
    .toggle-checkbox:checked + .toggle-label {
        background-color: #10b981;
    }
    
    .toggle-checkbox {
        transition: all 0.3s;
    }
    
    .toggle-label {
        transition: background-color 0.3s;
    }
    </style>
</body>
</html>