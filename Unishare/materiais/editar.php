<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

session_start();

// Verificar se está autenticado
if (!isset($_SESSION['user_id'])) {
    header("Location: /unishare/auth/login.php");
    exit();
}

// Verificar se foi fornecido um ID de material
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$material_id = (int)$_GET['id'];

// Buscar informações do material
try {
    $sql = "SELECT m.*, c.nome as curso_nome, u.id_utilizador as autor_id
            FROM materiais m
            LEFT JOIN cursos c ON m.id_curso = c.id_curso
            LEFT JOIN utilizadores u ON m.id_utilizador = u.id_utilizador
            WHERE m.id_material = ?";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$material_id]);
    $material = $stmt->fetch();
    
    if (!$material) {
        header("Location: index.php?error=Material não encontrado");
        exit();
    }
} catch (PDOException $e) {
    error_log("Erro ao buscar material: " . $e->getMessage());
    header("Location: index.php?error=Erro ao carregar material");
    exit();
}

// Verificar permissões (apenas autor ou administrador)
$is_author = $_SESSION['user_id'] == $material['autor_id'];
$is_admin = isset($_SESSION['user_tipo']) && $_SESSION['user_tipo'] === 'administrador';

if (!$is_author && !$is_admin) {
    header("Location: detalhe.php?id=" . $material_id . "&error=Sem permissão para editar");
    exit();
}

// Buscar cursos disponíveis
$cursos_disponiveis = [];
try {
    if ($is_admin) {
        // Administradores podem editar para qualquer curso
        $sql = "SELECT id_curso, nome FROM cursos ORDER BY nome";
        $stmt = $pdo->query($sql);
    } else {
        // Autores só podem editar para cursos que lecionam ou onde tenham materiais
        $sql = "SELECT DISTINCT c.id_curso, c.nome 
                FROM cursos c
                LEFT JOIN professores_cursos pc ON c.id_curso = pc.id_curso AND pc.id_professor = ?
                LEFT JOIN materiais m ON c.id_curso = m.id_curso AND m.id_utilizador = ?
                WHERE pc.id_professor = ? OR m.id_utilizador = ?
                ORDER BY c.nome";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$_SESSION['user_id'], $_SESSION['user_id'], $_SESSION['user_id'], $_SESSION['user_id']]);
    }
    $cursos_disponiveis = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Erro ao buscar cursos: " . $e->getMessage());
}

$mensagem = '';
$mensagem_tipo = 'error';

// Processar atualização do material
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $titulo = trim($_POST["titulo"] ?? '');
    $descricao = trim($_POST["descricao"] ?? '');
    $tipo = $_POST["tipo"] ?? $material['tipo'];
    $curso_id = (int)($_POST["curso_id"] ?? $material['id_curso']);
    $link = trim($_POST["link"] ?? '');
    
    // Validar dados
    if (empty($titulo)) {
        $mensagem = "O título é obrigatório.";
    } elseif (strlen($titulo) < 3) {
        $mensagem = "O título deve ter pelo menos 3 caracteres.";
    } elseif (empty($descricao)) {
        $mensagem = "A descrição é obrigatória.";
    } elseif (strlen($descricao) < 10) {
        $mensagem = "A descrição deve ter pelo menos 10 caracteres.";
    } elseif ($tipo === 'link' && empty($link)) {
        $mensagem = "O link é obrigatório para materiais do tipo Link.";
    } else {
        try {
            $pdo->beginTransaction();
            
            // Verificar se o curso é válido para o utilizador
            $curso_valido = false;
            foreach ($cursos_disponiveis as $curso) {
                if ($curso['id_curso'] == $curso_id) {
                    $curso_valido = true;
                    break;
                }
            }
            
            if (!$curso_valido) {
                throw new Exception("Curso selecionado não disponível.");
            }
            
            // Preparar dados para atualização
            $update_data = [
                'titulo' => $titulo,
                'descricao' => $descricao,
                'tipo' => $tipo,
                'id_curso' => $curso_id,
                'id_material' => $material_id
            ];
            
            // Se for link, atualizar o URL
            if ($tipo === 'link') {
                if (!filter_var($link, FILTER_VALIDATE_URL)) {
                    throw new Exception("URL inválida.");
                }
                $update_data['ficheiro_url'] = $link;
            }
            
            // Se foi enviado um novo ficheiro
            if ($tipo !== 'link' && isset($_FILES['novo_ficheiro']) && $_FILES['novo_ficheiro']['error'] == 0) {
                $file = $_FILES['novo_ficheiro'];
                
                // Configurações de upload
                $max_file_size = 50 * 1024 * 1024; // 50MB
                $allowed_types = [
                    'application/pdf',
                    'application/msword',
                    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                    'application/vnd.ms-excel',
                    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    'application/vnd.ms-powerpoint',
                    'application/vnd.openxmlformats-officedocument.presentationml.presentation',
                    'text/plain',
                    'image/jpeg',
                    'image/png',
                    'image/gif',
                    'video/mp4',
                    'video/mpeg',
                    'application/zip',
                    'application/x-rar-compressed'
                ];
                
                // Validar ficheiro
                if ($file['error'] !== UPLOAD_ERR_OK) {
                    throw new Exception("Erro no upload do ficheiro.");
                }
                
                if ($file['size'] > $max_file_size) {
                    throw new Exception("Ficheiro muito grande. Tamanho máximo: 50MB");
                }
                
                $file_type = mime_content_type($file['tmp_name']);
                if (!in_array($file_type, $allowed_types)) {
                    throw new Exception("Tipo de ficheiro não permitido.");
                }
                
                // Gerar novo nome para o ficheiro
                $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                $file_name = uniqid() . '_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $titulo) . '.' . $file_extension;
                $file_path = __DIR__ . '/../uploads/' . $file_name;
                
                // Mover ficheiro
                if (!move_uploaded_file($file['tmp_name'], $file_path)) {
                    throw new Exception("Falha ao mover o ficheiro.");
                }
                
                // Apagar ficheiro antigo (se existir e se não for o mesmo)
                $old_file = __DIR__ . '/../uploads/' . basename($material['ficheiro_url']);
                if ($old_file != $file_path && file_exists($old_file) && !is_dir($old_file)) {
                    unlink($old_file);
                }
                
                $update_data['ficheiro_url'] = '/unishare/uploads/' . $file_name;
            }
            
            // Construir query de atualização
            $set_clause = [];
            $params = [];
            foreach ($update_data as $key => $value) {
                if ($key !== 'id_material') {
                    $set_clause[] = "$key = ?";
                    $params[] = $value;
                }
            }
            $params[] = $material_id; // Para o WHERE
            
            $sql = "UPDATE materiais SET " . implode(', ', $set_clause) . ", data_upload = NOW() WHERE id_material = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            
            // Registrar log
            if (isset($_SESSION['user_id'])) {
                $sql_log = "INSERT INTO logs_admin (id_admin, acao, data_acao) VALUES (?, ?, NOW())";
                $stmt_log = $pdo->prepare($sql_log);
                $stmt_log->execute([$_SESSION['user_id'], "Editou o material: " . $titulo]);
            }
            
            $pdo->commit();
            
            // Redirecionar para a página do material
            header("Location: detalhe.php?id=" . $material_id . "&success=Material atualizado com sucesso!");
            exit();
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $mensagem = $e->getMessage();
        }
    }
} else {
    // Preencher dados do formulário com os dados atuais
    $titulo = $material['titulo'];
    $descricao = $material['descricao'];
    $tipo = $material['tipo'];
    $curso_id = $material['id_curso'];
    $link = $material['tipo'] === 'link' ? $material['ficheiro_url'] : '';
}

$title = "Editar Material - UniShare";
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
        
        .file-info {
            background: #f9fafb;
            border-radius: 0.75rem;
            padding: 1rem;
            margin-bottom: 1.5rem;
        }
        
        .current-file {
            display: flex;
            align-items: center;
            padding: 1rem;
            background: #f0fdf4;
            border: 1px solid #d1fae5;
            border-radius: 0.5rem;
            margin-bottom: 1rem;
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
                    <a href="../cursos/detalhe.php?id=<?= $material['id_curso'] ?>" class="hover:text-green-600">
                        <?= htmlspecialchars(mb_strimwidth($material['curso_nome'], 0, 30, '...')) ?>
                    </a>
                </li>
                <li><i class="fas fa-chevron-right text-gray-400"></i></li>
                <li>
                    <a href="detalhe.php?id=<?= $material_id ?>" class="hover:text-green-600">
                        <?= htmlspecialchars(mb_strimwidth($material['titulo'], 0, 30, '...')) ?>
                    </a>
                </li>
                <li><i class="fas fa-chevron-right text-gray-400"></i></li>
                <li class="font-medium text-green-600">Editar</li>
            </ol>
        </nav>
        
        <div class="form-card p-8">
            <div class="text-center mb-8">
                <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-edit text-green-600 text-2xl"></i>
                </div>
                <h1 class="text-2xl font-bold text-gray-900">Editar Material</h1>
                <p class="text-gray-600 mt-2">Atualize as informações do material</p>
            </div>
            
            <?php if ($mensagem): ?>
                <div class="mb-6 p-4 bg-red-50 border border-red-200 text-red-600 rounded-lg">
                    <div class="flex items-center">
                        <i class="fas fa-exclamation-circle mr-3"></i>
                        <span><?= htmlspecialchars($mensagem) ?></span>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Informações atuais do ficheiro -->
            <?php if ($material['tipo'] !== 'link'): ?>
            <div class="current-file">
                <div class="flex items-center mr-4">
                    <i class="fas fa-file text-green-600 text-2xl mr-3"></i>
                    <div>
                        <div class="font-medium text-gray-900">Ficheiro atual:</div>
                        <div class="text-sm text-gray-500">
                            <?= basename($material['ficheiro_url']) ?>
                            <?php 
                            $file_path = __DIR__ . '/../uploads/' . basename($material['ficheiro_url']);
                            if (file_exists($file_path)) {
                                echo ' (' . format_file_size(filesize($file_path)) . ')';
                            }
                            ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <form method="post" action="" enctype="multipart/form-data" id="editForm">
                <!-- Seletor de curso -->
                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-book mr-2 text-green-600"></i>
                        Curso *
                    </label>
                    <select name="curso_id" required 
                            class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:ring-2 focus:ring-green-500 focus:border-transparent">
                        <?php foreach ($cursos_disponiveis as $curso): ?>
                            <option value="<?= $curso['id_curso'] ?>" 
                                    <?= $curso['id_curso'] == $curso_id ? 'selected' : '' ?>>
                                <?= htmlspecialchars($curso['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <!-- Tipo de material -->
                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-tag mr-2 text-green-600"></i>
                        Tipo de Material *
                    </label>
                    <div class="flex space-x-4">
                        <label class="flex items-center">
                            <input type="radio" name="tipo" value="documento" 
                                   <?= $tipo === 'documento' ? 'checked' : '' ?>
                                   class="mr-2 h-4 w-4 text-green-600">
                            <span>Documento</span>
                        </label>
                        <label class="flex items-center">
                            <input type="radio" name="tipo" value="video" 
                                   <?= $tipo === 'video' ? 'checked' : '' ?>
                                   class="mr-2 h-4 w-4 text-green-600">
                            <span>Vídeo</span>
                        </label>
                        <label class="flex items-center">
                            <input type="radio" name="tipo" value="link" 
                                   <?= $tipo === 'link' ? 'checked' : '' ?>
                                   class="mr-2 h-4 w-4 text-green-600">
                            <span>Link</span>
                        </label>
                        <label class="flex items-center">
                            <input type="radio" name="tipo" value="outro" 
                                   <?= $tipo === 'outro' ? 'checked' : '' ?>
                                   class="mr-2 h-4 w-4 text-green-600">
                            <span>Outro</span>
                        </label>
                    </div>
                </div>
                
                <!-- Campos comuns -->
                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-heading mr-2 text-green-600"></i>
                        Título *
                    </label>
                    <input type="text" 
                           name="titulo" 
                           value="<?= htmlspecialchars($titulo) ?>"
                           required
                           class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:ring-2 focus:ring-green-500 focus:border-transparent">
                </div>
                
                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-align-left mr-2 text-green-600"></i>
                        Descrição *
                    </label>
                    <textarea name="descricao" 
                              rows="4"
                              required
                              class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:ring-2 focus:ring-green-500 focus:border-transparent"><?= htmlspecialchars($descricao) ?></textarea>
                </div>
                
                <!-- Conteúdo (ficheiro ou link) -->
                <div id="content-section">
                    <?php if ($tipo === 'link'): ?>
                        <div class="mb-6">
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-link mr-2 text-green-600"></i>
                                URL *
                            </label>
                            <input type="url" 
                                   name="link" 
                                   value="<?= htmlspecialchars($link) ?>"
                                   placeholder="https://exemplo.com/material.pdf"
                                   class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:ring-2 focus:ring-green-500 focus:border-transparent">
                        </div>
                    <?php else: ?>
                        <div class="mb-6">
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-file-upload mr-2 text-green-600"></i>
                                Novo Ficheiro (opcional)
                            </label>
                            <div class="border-2 border-dashed border-gray-300 rounded-lg p-6 text-center">
                                <input type="file" 
                                       name="novo_ficheiro"
                                       id="novoFicheiro"
                                       class="hidden"
                                       accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.jpg,.jpeg,.png,.gif,.mp4,.zip,.rar">
                                <div class="mb-4">
                                    <i class="fas fa-cloud-upload-alt text-4xl text-gray-400"></i>
                                </div>
                                <p class="text-gray-600 mb-4">
                                    Arraste e solte um novo ficheiro ou clique para selecionar
                                </p>
                                <button type="button" 
                                        onclick="document.getElementById('novoFicheiro').click()"
                                        class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition">
                                    <i class="fas fa-folder-open mr-2"></i> Selecionar Ficheiro
                                </button>
                                <p class="text-sm text-gray-400 mt-4">
                                    Tamanho máximo: 50MB • Deixe em branco para manter o ficheiro atual
                                </p>
                            </div>
                            <div id="filePreview" class="mt-3 hidden">
                                <div class="flex items-center justify-between p-3 bg-green-50 rounded-lg">
                                    <div class="flex items-center">
                                        <i class="fas fa-file text-green-600 mr-3"></i>
                                        <div>
                                            <div id="fileName" class="font-medium text-gray-900"></div>
                                            <div id="fileSize" class="text-sm text-gray-500"></div>
                                        </div>
                                    </div>
                                    <button type="button" onclick="clearFile()" class="text-red-600 hover:text-red-800">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="flex justify-end space-x-4 pt-6 border-t border-gray-200">
                    <a href="detalhe.php?id=<?= $material_id ?>" 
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
        document.addEventListener('DOMContentLoaded', function() {
            // Atualizar seção de conteúdo baseado no tipo
            const tipoRadios = document.querySelectorAll('input[name="tipo"]');
            const contentSection = document.getElementById('content-section');
            
            function updateContentSection() {
                const selectedTipo = document.querySelector('input[name="tipo"]:checked').value;
                
                if (selectedTipo === 'link') {
                    contentSection.innerHTML = `
                        <div class="mb-6">
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-link mr-2 text-green-600"></i>
                                URL *
                            </label>
                            <input type="url" 
                                   name="link" 
                                   value="<?= htmlspecialchars($link) ?>"
                                   placeholder="https://exemplo.com/material.pdf"
                                   class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:ring-2 focus:ring-green-500 focus:border-transparent">
                        </div>
                    `;
                } else {
                    contentSection.innerHTML = `
                        <div class="mb-6">
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-file-upload mr-2 text-green-600"></i>
                                Novo Ficheiro (opcional)
                            </label>
                            <div class="border-2 border-dashed border-gray-300 rounded-lg p-6 text-center">
                                <input type="file" 
                                       name="novo_ficheiro"
                                       id="novoFicheiro"
                                       class="hidden"
                                       accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.jpg,.jpeg,.png,.gif,.mp4,.zip,.rar">
                                <div class="mb-4">
                                    <i class="fas fa-cloud-upload-alt text-4xl text-gray-400"></i>
                                </div>
                                <p class="text-gray-600 mb-4">
                                    Arraste e solte um novo ficheiro ou clique para selecionar
                                </p>
                                <button type="button" 
                                        onclick="document.getElementById('novoFicheiro').click()"
                                        class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition">
                                    <i class="fas fa-folder-open mr-2"></i> Selecionar Ficheiro
                                </button>
                                <p class="text-sm text-gray-400 mt-4">
                                    Tamanho máximo: 50MB • Deixe em branco para manter o ficheiro atual
                                </p>
                            </div>
                            <div id="filePreview" class="mt-3 hidden">
                                <div class="flex items-center justify-between p-3 bg-green-50 rounded-lg">
                                    <div class="flex items-center">
                                        <i class="fas fa-file text-green-600 mr-3"></i>
                                        <div>
                                            <div id="fileName" class="font-medium text-gray-900"></div>
                                            <div id="fileSize" class="text-sm text-gray-500"></div>
                                        </div>
                                    </div>
                                    <button type="button" onclick="clearFile()" class="text-red-600 hover:text-red-800">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    `;
                    
                    // Reconfigurar eventos do ficheiro
                    setTimeout(() => {
                        setupFileUpload();
                    }, 100);
                }
            }
            
            tipoRadios.forEach(radio => {
                radio.addEventListener('change', updateContentSection);
            });
            
            // Configurar upload de ficheiro
            function setupFileUpload() {
                const fileInput = document.getElementById('novoFicheiro');
                const filePreview = document.getElementById('filePreview');
                const fileName = document.getElementById('fileName');
                const fileSize = document.getElementById('fileSize');
                
                if (fileInput) {
                    fileInput.addEventListener('change', function() {
                        if (this.files.length > 0) {
                            const file = this.files[0];
                            
                            // Validar tamanho (50MB)
                            if (file.size > 50 * 1024 * 1024) {
                                alert('Ficheiro muito grande. Tamanho máximo: 50MB');
                                this.value = '';
                                return;
                            }
                            
                            // Mostrar preview
                            fileName.textContent = file.name;
                            fileSize.textContent = formatFileSize(file.size);
                            filePreview.classList.remove('hidden');
                        }
                    });
                }
            }
            
            function clearFile() {
                const fileInput = document.getElementById('novoFicheiro');
                const filePreview = document.getElementById('filePreview');
                
                if (fileInput) {
                    fileInput.value = '';
                    filePreview.classList.add('hidden');
                }
            }
            
            function formatFileSize(bytes) {
                if (bytes >= 1073741824) {
                    return (bytes / 1073741824).toFixed(2) + ' GB';
                } else if (bytes >= 1048576) {
                    return (bytes / 1048576).toFixed(2) + ' MB';
                } else if (bytes >= 1024) {
                    return (bytes / 1024).toFixed(2) + ' KB';
                } else {
                    return bytes + ' bytes';
                }
            }
            
            // Inicializar
            setupFileUpload();
            
            // Validação do formulário
            document.getElementById('editForm').addEventListener('submit', function(e) {
                const titulo = this.querySelector('[name="titulo"]').value.trim();
                const descricao = this.querySelector('[name="descricao"]').value.trim();
                const tipo = document.querySelector('input[name="tipo"]:checked').value;
                
                if (titulo.length < 3) {
                    e.preventDefault();
                    alert('O título deve ter pelo menos 3 caracteres.');
                    return false;
                }
                
                if (descricao.length < 10) {
                    e.preventDefault();
                    alert('A descrição deve ter pelo menos 10 caracteres.');
                    return false;
                }
                
                if (tipo === 'link') {
                    const link = document.querySelector('[name="link"]');
                    if (link && !link.value.trim()) {
                        e.preventDefault();
                        alert('O link é obrigatório para materiais do tipo Link.');
                        return false;
                    }
                }
                
                return true;
            });
        });
    </script>
</body>
</html>