<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

session_start();

// Verificar se está autenticado
if (!isset($_SESSION['user_id'])) {
    header("Location: /unishare/auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Buscar dados do utilizador
try {
    $sql = "SELECT * FROM utilizadores WHERE id_utilizador = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    if (!$user) {
        session_destroy();
        header("Location: /unishare/auth/login.php");
        exit();
    }
} catch (PDOException $e) {
    error_log("Erro ao buscar utilizador: " . $e->getMessage());
    header("Location: index.php?error=Erro ao carregar perfil");
    exit();
}

$mensagem = '';
$mensagem_tipo = 'error';
$upload_dir = __DIR__ . '/../assets/images/profiles/';

// Criar diretório de uploads se não existir
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nome = trim($_POST["nome"] ?? '');
    $email = trim($_POST["email"] ?? '');
    $senha_atual = trim($_POST["senha_atual"] ?? '');
    $nova_senha = trim($_POST["nova_senha"] ?? '');
    $confirmar_senha = trim($_POST["confirmar_senha"] ?? '');
    $bio = trim($_POST["bio"] ?? '');
    $telefone = trim($_POST["telefone"] ?? '');
    $universidade = trim($_POST["universidade"] ?? '');
    $curso_universitario = trim($_POST["curso_universitario"] ?? '');
    $ano_curso = trim($_POST["ano_curso"] ?? '');
    
    // Validações básicas
    if (empty($nome)) {
        $mensagem = "O nome é obrigatório.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $mensagem = "Por favor insira um email válido.";
    } else {
        try {
            // Verificar se o email já existe (exceto para o próprio utilizador)
            $sql_check = "SELECT id_utilizador FROM utilizadores WHERE email = ? AND id_utilizador != ?";
            $stmt_check = $pdo->prepare($sql_check);
            $stmt_check->execute([$email, $user_id]);
            
            if ($stmt_check->rowCount() > 0) {
                $mensagem = "Este email já está em uso por outro utilizador.";
            } else {
                $update_data = [];
                $params = [];
                
                // Adicionar campos básicos
                $update_data['nome'] = $nome;
                $update_data['email'] = $email;
                
                if (!empty($bio)) $update_data['bio'] = $bio;
                if (!empty($telefone)) $update_data['telefone'] = $telefone;
                if (!empty($universidade)) $update_data['universidade'] = $universidade;
                if (!empty($curso_universitario)) $update_data['curso_universitario'] = $curso_universitario;
                if (!empty($ano_curso)) $update_data['ano_curso'] = $ano_curso;
                
                // Verificar alteração de senha
                if (!empty($senha_atual)) {
                    if (!password_verify($senha_atual, $user['password_hash'])) {
                        $mensagem = "A senha atual está incorreta.";
                    } elseif (empty($nova_senha)) {
                        $mensagem = "A nova senha é obrigatória.";
                    } elseif (strlen($nova_senha) < 6) {
                        $mensagem = "A nova senha deve ter pelo menos 6 caracteres.";
                    } elseif ($nova_senha !== $confirmar_senha) {
                        $mensagem = "As senhas não coincidem.";
                    } else {
                        $update_data['password_hash'] = password_hash($nova_senha, PASSWORD_DEFAULT);
                    }
                }
                
                // Processar upload de foto
                if (isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
                    $foto = $_FILES['foto'];
                    
                    // Validar foto
                    $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                    $max_size = 2 * 1024 * 1024; // 2MB
                    
                    if (!in_array($foto['type'], $allowed_types)) {
                        $mensagem = "Tipo de imagem não suportado. Use JPG, PNG, GIF ou WebP.";
                    } elseif ($foto['size'] > $max_size) {
                        $mensagem = "A imagem é muito grande. Tamanho máximo: 2MB";
                    } else {
                        // Gerar nome único para a imagem
                        $ext = pathinfo($foto['name'], PATHINFO_EXTENSION);
                        $foto_name = 'profile_' . $user_id . '_' . time() . '.' . $ext;
                        $foto_path = $upload_dir . $foto_name;
                        
                        // Mover imagem
                        if (move_uploaded_file($foto['tmp_name'], $foto_path)) {
                            // Apagar foto antiga se existir e não for a padrão
                            if (!empty($user['foto']) && $user['foto'] != 'default.png') {
                                $old_foto = $upload_dir . basename($user['foto']);
                                if (file_exists($old_foto) && is_file($old_foto)) {
                                    unlink($old_foto);
                                }
                            }
                            
                            $update_data['foto'] = '/unishare/assets/images/profiles/' . $foto_name;
                        }
                    }
                }
                
                // Se não houve erro, atualizar o utilizador
                if (empty($mensagem)) {
                    // Construir query de atualização
                    $set_clause = [];
                    $update_params = [];
                    
                    foreach ($update_data as $key => $value) {
                        $set_clause[] = "$key = ?";
                        $update_params[] = $value;
                    }
                    $update_params[] = $user_id; // Para o WHERE
                    
                    $sql = "UPDATE utilizadores SET " . implode(', ', $set_clause) . " WHERE id_utilizador = ?";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($update_params);
                    
                    // Atualizar dados na sessão
                    $_SESSION['user_nome'] = $nome;
                    
                    // Registrar log
                    if (isset($_SESSION['user_id'])) {
                        $sql_log = "INSERT INTO logs_admin (id_admin, acao, data_acao) VALUES (?, ?, NOW())";
                        $stmt_log = $pdo->prepare($sql_log);
                        $stmt_log->execute([$user_id, "Atualizou o seu perfil"]);
                    }
                    
                    // Redirecionar com sucesso
                    header("Location: index.php?success=Perfil atualizado com sucesso!");
                    exit();
                }
            }
        } catch (PDOException $e) {
            error_log("Erro ao atualizar perfil: " . $e->getMessage());
            $mensagem = "Ocorreu um erro ao atualizar o perfil. Tente novamente.";
        }
    }
}

$title = "Editar Perfil - UniShare";
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .form-card {
            background: white;
            border-radius: 1rem;
            box-shadow: 0 20px 40px rgba(5, 150, 105, 0.1);
            max-width: 800px;
            margin: 2rem auto;
        }
        
        .profile-picture {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid white;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }
        
        .profile-picture-container {
            position: relative;
            display: inline-block;
        }
        
        .profile-picture-edit {
            position: absolute;
            bottom: 10px;
            right: 10px;
            width: 40px;
            height: 40px;
            background: #059669;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
            transition: all 0.3s;
        }
        
        .profile-picture-edit:hover {
            background: #047857;
            transform: scale(1.1);
        }
        
        .section-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: #374151;
            margin-bottom: 1.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #059669;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: #374151;
        }
        
        .form-control {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 2px solid #e5e7eb;
            border-radius: 0.5rem;
            transition: all 0.3s;
        }
        
        .form-control:focus {
            border-color: #059669;
            box-shadow: 0 0 0 3px rgba(5, 150, 105, 0.1);
            outline: none;
        }
        
        .form-hint {
            font-size: 0.875rem;
            color: #6b7280;
            margin-top: 0.25rem;
        }
        
        .tab-button {
            padding: 0.75rem 1.5rem;
            border: none;
            background: none;
            font-weight: 500;
            color: #6b7280;
            cursor: pointer;
            border-bottom: 3px solid transparent;
            transition: all 0.3s;
        }
        
        .tab-button.active {
            color: #059669;
            border-bottom-color: #059669;
        }
        
        .tab {
            display: none;
        }
        
        .tab.active {
            display: block;
        }
    </style>
</head>
<body class="bg-gray-50 min-h-screen">
    <?php include(__DIR__ . '/../header.php'); ?>
    
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Breadcrumb -->
        <nav class="mb-6">
            <ol class="flex items-center space-x-2 text-sm text-gray-600">
                <li>
                    <a href="/unishare/index.php" class="hover:text-green-600">Início</a>
                </li>
                <li><i class="fas fa-chevron-right text-gray-400"></i></li>
                <li>
                    <a href="index.php" class="hover:text-green-600">Meu Perfil</a>
                </li>
                <li><i class="fas fa-chevron-right text-gray-400"></i></li>
                <li class="font-medium text-green-600">Editar Perfil</li>
            </ol>
        </nav>
        
        <div class="form-card p-8">
            <div class="text-center mb-8">
                <!-- Foto de perfil -->
                <div class="profile-picture-container mb-4">
                    <?php 
                    $profile_pic = !empty($user['foto']) ? $user['foto'] : '/unishare/assets/images/default-profile.png';
                    ?>
                    <img src="<?= htmlspecialchars($profile_pic) ?>" 
                         alt="Foto de perfil" 
                         class="profile-picture"
                         id="profilePicture">
                    <div class="profile-picture-edit" onclick="document.getElementById('fotoInput').click()">
                        <i class="fas fa-camera"></i>
                    </div>
                </div>
                
                <h1 class="text-2xl font-bold text-gray-900">Editar Perfil</h1>
                <p class="text-gray-600 mt-2">Atualize as suas informações pessoais</p>
            </div>
            
            <?php if ($mensagem): ?>
                <div class="mb-6 p-4 bg-red-50 border border-red-200 text-red-600 rounded-lg">
                    <div class="flex items-center">
                        <i class="fas fa-exclamation-circle mr-3"></i>
                        <span><?= htmlspecialchars($mensagem) ?></span>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Tabs -->
            <div class="flex border-b border-gray-200 mb-6">
                <button class="tab-button active" data-tab="info">
                    <i class="fas fa-user mr-2"></i> Informações Pessoais
                </button>
                <button class="tab-button" data-tab="academico">
                    <i class="fas fa-graduation-cap mr-2"></i> Informações Académicas
                </button>
                <button class="tab-button" data-tab="seguranca">
                    <i class="fas fa-lock mr-2"></i> Segurança
                </button>
            </div>
            
            <form method="post" action="" enctype="multipart/form-data" id="editProfileForm">
                <input type="file" name="foto" id="fotoInput" class="hidden" accept="image/*">
                
                <!-- Tab: Informações Pessoais -->
                <div id="tab-info" class="tab active">
                    <h3 class="section-title">Informações Pessoais</h3>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="form-group">
                            <label for="nome">Nome Completo *</label>
                            <input type="text" 
                                   id="nome" 
                                   name="nome" 
                                   value="<?= htmlspecialchars($user['nome']) ?>"
                                   required
                                   class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Email *</label>
                            <input type="email" 
                                   id="email" 
                                   name="email" 
                                   value="<?= htmlspecialchars($user['email']) ?>"
                                   required
                                   class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="telefone">Telefone</label>
                            <input type="tel" 
                                   id="telefone" 
                                   name="telefone" 
                                   value="<?= htmlspecialchars($user['telefone'] ?? '') ?>"
                                   class="form-control"
                                   placeholder="+351 912 345 678">
                        </div>
                        
                        <div class="form-group md:col-span-2">
                            <label for="bio">Biografia</label>
                            <textarea id="bio" 
                                      name="bio" 
                                      rows="3"
                                      class="form-control"
                                      placeholder="Fale um pouco sobre si..."><?= htmlspecialchars($user['bio'] ?? '') ?></textarea>
                            <div class="form-hint">Esta informação será visível no seu perfil público.</div>
                        </div>
                    </div>
                </div>
                
                <!-- Tab: Informações Académicas -->
                <div id="tab-academico" class="tab">
                    <h3 class="section-title">Informações Académicas</h3>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="form-group">
                            <label for="universidade">Universidade</label>
                            <input type="text" 
                                   id="universidade" 
                                   name="universidade" 
                                   value="<?= htmlspecialchars($user['universidade'] ?? '') ?>"
                                   class="form-control"
                                   placeholder="Ex: Universidade do Minho">
                        </div>
                        
                        <div class="form-group">
                            <label for="curso_universitario">Curso Universitário</label>
                            <input type="text" 
                                   id="curso_universitario" 
                                   name="curso_universitario" 
                                   value="<?= htmlspecialchars($user['curso_universitario'] ?? '') ?>"
                                   class="form-control"
                                   placeholder="Ex: Engenharia Informática">
                        </div>
                        
                        <div class="form-group">
                            <label for="ano_curso">Ano do Curso</label>
                            <select id="ano_curso" 
                                    name="ano_curso" 
                                    class="form-control">
                                <option value="">Selecione o ano</option>
                                <option value="1" <?= ($user['ano_curso'] ?? '') == '1' ? 'selected' : '' ?>>1º Ano</option>
                                <option value="2" <?= ($user['ano_curso'] ?? '') == '2' ? 'selected' : '' ?>>2º Ano</option>
                                <option value="3" <?= ($user['ano_curso'] ?? '') == '3' ? 'selected' : '' ?>>3º Ano</option>
                                <option value="4" <?= ($user['ano_curso'] ?? '') == '4' ? 'selected' : '' ?>>4º Ano</option>
                                <option value="5" <?= ($user['ano_curso'] ?? '') == '5' ? 'selected' : '' ?>>5º Ano</option>
                                <option value="mestrado" <?= ($user['ano_curso'] ?? '') == 'mestrado' ? 'selected' : '' ?>>Mestrado</option>
                                <option value="doutoramento" <?= ($user['ano_curso'] ?? '') == 'doutoramento' ? 'selected' : '' ?>>Doutoramento</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Tipo de Utilizador</label>
                            <div class="mt-2 p-3 bg-gray-50 rounded-lg">
                                <div class="flex items-center">
                                    <i class="fas fa-user-tag text-green-600 mr-2"></i>
                                    <span class="font-medium"><?= get_user_type_display($user['tipo']) ?></span>
                                </div>
                                <p class="text-sm text-gray-500 mt-1">
                                    O tipo de utilizador só pode ser alterado por um administrador.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Tab: Segurança -->
                <div id="tab-seguranca" class="tab">
                    <h3 class="section-title">Alterar Senha</h3>
                    <p class="text-gray-600 mb-6">
                        Preencha apenas se deseja alterar a sua senha atual.
                    </p>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="form-group">
                            <label for="senha_atual">Senha Atual</label>
                            <div class="relative">
                                <input type="password" 
                                       id="senha_atual" 
                                       name="senha_atual" 
                                       class="form-control pr-10"
                                       placeholder="Digite a sua senha atual">
                                <button type="button" 
                                        onclick="togglePassword('senha_atual')"
                                        class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400 hover:text-gray-600">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="nova_senha">Nova Senha</label>
                            <div class="relative">
                                <input type="password" 
                                       id="nova_senha" 
                                       name="nova_senha" 
                                       class="form-control pr-10"
                                       placeholder="Mínimo 6 caracteres">
                                <button type="button" 
                                        onclick="togglePassword('nova_senha')"
                                        class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400 hover:text-gray-600">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="confirmar_senha">Confirmar Nova Senha</label>
                            <div class="relative">
                                <input type="password" 
                                       id="confirmar_senha" 
                                       name="confirmar_senha" 
                                       class="form-control pr-10"
                                       placeholder="Confirme a nova senha">
                                <button type="button" 
                                        onclick="togglePassword('confirmar_senha')"
                                        class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400 hover:text-gray-600">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <div class="mt-6 p-4 bg-blue-50 border border-blue-200 rounded-lg">
                                <h4 class="font-medium text-blue-800 mb-2">
                                    <i class="fas fa-lightbulb mr-2"></i>Dicas para uma senha segura:
                                </h4>
                                <ul class="text-sm text-blue-700 space-y-1">
                                    <li>• Use pelo menos 8 caracteres</li>
                                    <li>• Combine letras maiúsculas e minúsculas</li>
                                    <li>• Inclua números e símbolos</li>
                                    <li>• Não use informações pessoais</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="flex justify-end space-x-4 pt-6 border-t border-gray-200">
                    <a href="index.php" 
                       class="px-6 py-3 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition font-medium">
                        <i class="fas fa-times mr-2"></i> Cancelar
                    </a>
                    <button type="submit" 
                            class="px-6 py-3 bg-gradient-to-r from-green-600 to-green-800 text-white rounded-lg hover:from-green-700 hover:to-green-900 font-medium transition shadow-sm">
                        <i class="fas fa-save mr-2"></i> Guardar Alterações
                    </button>
                </div>
            </form>
        </div>
    </main>
    
    <?php include(__DIR__ . '/../footer.php'); ?>
    
    <script>
        // Sistema de tabs
        document.addEventListener('DOMContentLoaded', function() {
            const tabButtons = document.querySelectorAll('.tab-button');
            const tabs = document.querySelectorAll('.tab');
            
            tabButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const tabId = this.getAttribute('data-tab');
                    
                    // Atualizar botões
                    tabButtons.forEach(btn => btn.classList.remove('active'));
                    this.classList.add('active');
                    
                    // Atualizar tabs
                    tabs.forEach(tab => tab.classList.remove('active'));
                    document.getElementById('tab-' + tabId).classList.add('active');
                });
            });
            
            // Preview da foto de perfil
            const fotoInput = document.getElementById('fotoInput');
            const profilePicture = document.getElementById('profilePicture');
            
            fotoInput.addEventListener('change', function() {
                if (this.files && this.files[0]) {
                    const reader = new FileReader();
                    
                    reader.onload = function(e) {
                        profilePicture.src = e.target.result;
                    }
                    
                    reader.readAsDataURL(this.files[0]);
                }
            });
        });
        
        // Alternar visibilidade da senha
        function togglePassword(inputId) {
            const input = document.getElementById(inputId);
            const icon = input.parentNode.querySelector('i');
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
        
        // Validação do formulário
        document.getElementById('editProfileForm').addEventListener('submit', function(e) {
            const senhaAtual = document.getElementById('senha_atual').value;
            const novaSenha = document.getElementById('nova_senha').value;
            const confirmarSenha = document.getElementById('confirmar_senha').value;
            
            // Verificar se as senhas foram preenchidas
            if (senhaAtual || novaSenha || confirmarSenha) {
                if (!senhaAtual) {
                    e.preventDefault();
                    alert('Para alterar a senha, deve preencher a senha atual.');
                    return false;
                }
                
                if (!novaSenha) {
                    e.preventDefault();
                    alert('Para alterar a senha, deve preencher a nova senha.');
                    return false;
                }
                
                if (novaSenha.length < 6) {
                    e.preventDefault();
                    alert('A nova senha deve ter pelo menos 6 caracteres.');
                    return false;
                }
                
                if (novaSenha !== confirmarSenha) {
                    e.preventDefault();
                    alert('As novas senhas não coincidem.');
                    return false;
                }
            }
            
            return true;
        });
    </script>
</body>
</html>