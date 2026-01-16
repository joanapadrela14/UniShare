<?php
// materiais/upload.php
session_start();
require_once __DIR__ . '/../includes/db.php';

// Configuração de erro
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/php_errors.log');
date_default_timezone_set('Europe/Lisbon');

// DEBUG: Verificar sessão detalhadamente
error_log("=== DEBUG SESSÃO UPLOAD.PHP ===");
error_log("Session ID: " . session_id());
error_log("User ID na sessão: " . ($_SESSION['user_id'] ?? 'Não definido'));

// Verificar se o utilizador está autenticado
if (!isset($_SESSION['user_id'])) {
    error_log("ERRO CRÍTICO: user_id não está definido na sessão!");
    error_log("Redirecionando para login...");
    
    // Guardar a URL atual para redirecionamento após login
    $redirect_url = urlencode($_SERVER['REQUEST_URI']);
    $base_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://" . $_SERVER['HTTP_HOST'];
    header("Location: " . $base_url . "/unishare/auth/login.php?redirect=" . $redirect_url);
    exit();
}

// Verificar se o user_id existe na base de dados
try {
    $stmt = $pdo->prepare("SELECT id_utilizador, nome, tipo FROM utilizadores WHERE id_utilizador = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user_exists = $stmt->fetch();
    
    if (!$user_exists) {
        error_log("ERRO CRÍTICO: User ID " . $_SESSION['user_id'] . " não existe na base de dados!");
        error_log("Destruindo sessão e redirecionando para login...");
        
        // Destruir sessão inválida
        session_destroy();
        
        header("Location: /unishare/auth/login.php?error=Conta não encontrada. Faça login novamente.");
        exit();
    } else {
        error_log("User verificado: ID=" . $user_exists['id_utilizador'] . 
                 ", Nome=" . $user_exists['nome'] . 
                 ", Tipo=" . $user_exists['tipo']);
        
        // Atualizar sessão com informações atualizadas
        $_SESSION['user_tipo'] = $user_exists['tipo'];
        $_SESSION['user_nome'] = $user_exists['nome'];
    }
} catch (PDOException $e) {
    error_log("Erro ao verificar utilizador: " . $e->getMessage());
}

// Verificar se o utilizador tem permissão (aluno, professor ou administrador)
if (!isset($_SESSION['user_tipo']) || !in_array($_SESSION['user_tipo'], ['aluno', 'professor', 'administrador'])) {
    error_log("ERRO: Tipo de utilizador inválido: " . ($_SESSION['user_tipo'] ?? 'Não definido'));
    header("Location: /unishare/index.php?error=Acesso não autorizado");
    exit();
}

// Processar formulário quando for enviado
$erro = '';
$sucesso = '';
$titulo = '';
$descricao = '';
$id_curso = $_GET['curso'] ?? '';
$tipo = 'documento';
$visibilidade = 'publico'; // Valores: publico, turma, privado
$pontos_recompensa = 0;

// Obter cursos para o dropdown (diferente por tipo de utilizador)
try {
    if ($_SESSION['user_tipo'] == 'administrador') {
        // Administrador vê todos os cursos
        $stmt_cursos = $pdo->prepare("SELECT id_curso, nome FROM cursos ORDER BY nome ASC");
        $stmt_cursos->execute();
    } elseif ($_SESSION['user_tipo'] == 'professor') {
        // Professor vê cursos onde é responsável
        $stmt_cursos = $pdo->prepare("
            SELECT c.id_curso, c.nome 
            FROM cursos c
            INNER JOIN curso_professores cp ON c.id_curso = cp.id_curso
            WHERE cp.id_professor = ?
            UNION
            SELECT id_curso, nome FROM cursos WHERE criado_por = ?
            ORDER BY nome ASC
        ");
        $stmt_cursos->execute([$_SESSION['user_id'], $_SESSION['user_id']]);
    } else {
        // Aluno vê cursos onde está inscrito
        $stmt_cursos = $pdo->prepare("
            SELECT c.id_curso, c.nome 
            FROM cursos c
            INNER JOIN curso_inscricoes ci ON c.id_curso = ci.id_curso
            WHERE ci.id_utilizador = ?
            ORDER BY nome ASC
        ");
        $stmt_cursos->execute([$_SESSION['user_id']]);
    }
    
    $cursos = $stmt_cursos->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $erro = 'Erro ao carregar cursos: ' . $e->getMessage();
    $cursos = [];
}

// Verificar se o utilizador está inscrito no curso selecionado (para alunos)
if ($_SESSION['user_tipo'] == 'aluno' && $id_curso) {
    try {
        $stmt_inscricao = $pdo->prepare("
            SELECT 1 FROM curso_inscricoes 
            WHERE id_curso = ? AND id_utilizador = ?
        ");
        $stmt_inscricao->execute([$id_curso, $_SESSION['user_id']]);
        $inscrito = $stmt_inscricao->fetch();
        
        if (!$inscrito) {
            $erro = 'Não está inscrito neste curso!';
            $id_curso = ''; // Limpar curso selecionado
        }
    } catch (PDOException $e) {
        $erro = 'Erro ao verificar inscrição: ' . $e->getMessage();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titulo = htmlspecialchars(trim($_POST['titulo'] ?? ''), ENT_QUOTES, 'UTF-8');
    $descricao = htmlspecialchars(trim($_POST['descricao'] ?? ''), ENT_QUOTES, 'UTF-8');
    $id_curso = $_POST['curso'] ?? '';
    $tipo = $_POST['tipo'] ?? 'documento';
    $visibilidade = $_POST['visibilidade'] ?? 'publico';
    
    // Validação
    if (empty($titulo)) {
        $erro = 'O título é obrigatório!';
    } elseif (strlen($titulo) > 150) {
        $erro = 'O título não pode exceder 150 caracteres!';
    } elseif (empty($id_curso)) {
        $erro = 'Selecione um curso!';
    } else {
        // Verificar permissões para o curso selecionado
        $tem_permissao = false;
        try {
            if ($_SESSION['user_tipo'] == 'administrador') {
                // Administrador tem acesso a todos os cursos
                $stmt_permissao = $pdo->prepare("SELECT 1 FROM cursos WHERE id_curso = ?");
                $stmt_permissao->execute([$id_curso]);
                $tem_permissao = (bool)$stmt_permissao->fetch();
            } elseif ($_SESSION['user_tipo'] == 'professor') {
                // Professor só tem acesso aos seus cursos
                $stmt_permissao = $pdo->prepare("
                    SELECT 1 FROM cursos c
                    LEFT JOIN curso_professores cp ON c.id_curso = cp.id_curso
                    WHERE c.id_curso = ? AND (c.criado_por = ? OR cp.id_professor = ?)
                ");
                $stmt_permissao->execute([$id_curso, $_SESSION['user_id'], $_SESSION['user_id']]);
                $tem_permissao = (bool)$stmt_permissao->fetch();
            } else {
                // Aluno só tem acesso aos cursos onde está inscrito
                $stmt_permissao = $pdo->prepare("
                    SELECT 1 FROM curso_inscricoes 
                    WHERE id_curso = ? AND id_utilizador = ?
                ");
                $stmt_permissao->execute([$id_curso, $_SESSION['user_id']]);
                $tem_permissao = (bool)$stmt_permissao->fetch();
            }
            
            if (!$tem_permissao) {
                $erro = 'Não tem permissão para partilhar materiais neste curso!';
            }
        } catch (PDOException $e) {
            $erro = 'Erro ao verificar permissões: ' . $e->getMessage();
        }
        
        // Se a validação das permissões passou, processar upload
        if (empty($erro)) {
            // Processar upload do ficheiro
            $ficheiro_url = null;
            
            if (isset($_FILES['ficheiro']) && $_FILES['ficheiro']['error'] == UPLOAD_ERR_OK) {
                $ficheiro = $_FILES['ficheiro'];
                
                // Validar tipo de ficheiro
                $tipos_permitidos = [
                    'application/pdf' => 'pdf',
                    'application/msword' => 'doc',
                    'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
                    'application/vnd.ms-powerpoint' => 'ppt',
                    'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'pptx',
                    'application/vnd.ms-excel' => 'xls',
                    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
                    'text/plain' => 'txt',
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/gif' => 'gif',
                    'video/mp4' => 'mp4',
                    'video/mpeg' => 'mpeg',
                    'video/quicktime' => 'mov',
                    'video/x-msvideo' => 'avi'
                ];
                
                // Função para obter MIME type
                function getMimeType($file) {
                    if (function_exists('mime_content_type')) {
                        return mime_content_type($file);
                    }
                    
                    $finfo = finfo_open(FILEINFO_MIME_TYPE);
                    if ($finfo) {
                        $mime = finfo_file($finfo, $file);
                        finfo_close($finfo);
                        return $mime;
                    }
                    
                    // Último fallback baseado em extensão
                    $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
                    $mime_types = [
                        'pdf' => 'application/pdf',
                        'doc' => 'application/msword',
                        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                        'ppt' => 'application/vnd.ms-powerpoint',
                        'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
                        'xls' => 'application/vnd.ms-excel',
                        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        'txt' => 'text/plain',
                        'jpg' => 'image/jpeg',
                        'jpeg' => 'image/jpeg',
                        'png' => 'image/png',
                        'gif' => 'image/gif',
                        'mp4' => 'video/mp4',
                        'mpeg' => 'video/mpeg',
                        'mov' => 'video/quicktime',
                        'avi' => 'video/x-msvideo'
                    ];
                    
                    return $mime_types[$extension] ?? 'application/octet-stream';
                }
                
                $tipo_ficheiro = getMimeType($ficheiro['tmp_name']);
                
                if (!array_key_exists($tipo_ficheiro, $tipos_permitidos)) {
                    $erro = 'Tipo de ficheiro não permitido. Formatos permitidos: PDF, Word, Excel, PowerPoint, Texto, Imagens (JPG, PNG, GIF), Vídeos (MP4, MPEG, MOV, AVI).';
                } elseif ($ficheiro['size'] > 50 * 1024 * 1024) { // 50MB
                    $erro = 'O ficheiro é muito grande. O tamanho máximo é 50MB.';
                } else {
                    // Criar diretório de uploads se não existir
                    $upload_dir = __DIR__ . '/uploads/';
                    if (!file_exists($upload_dir)) {
                        mkdir($upload_dir, 0755, true);
                        // Criar arquivo .htaccess para segurança
                        file_put_contents($upload_dir . '.htaccess', "Deny from all\nOptions -Indexes");
                    }
                    
                    // Gerar nome único para o ficheiro
                    $extensao = $tipos_permitidos[$tipo_ficheiro];
                    $nome_ficheiro = uniqid() . '_' . preg_replace('/[^a-zA-Z0-9]/', '_', $titulo) . '.' . $extensao;
                    $nome_ficheiro = substr($nome_ficheiro, 0, 200); // Limitar tamanho do nome
                    $caminho_ficheiro = $upload_dir . $nome_ficheiro;
                    
                    // Mover ficheiro
                    if (is_uploaded_file($ficheiro['tmp_name'])) {
                        if (move_uploaded_file($ficheiro['tmp_name'], $caminho_ficheiro)) {
                            // Verificar tipo MIME real após upload
                            $mime_real = getMimeType($caminho_ficheiro);
                            
                            if (!array_key_exists($mime_real, $tipos_permitidos)) {
                                // Tipo MIME diferente do esperado - possivelmente ficheiro malicioso
                                unlink($caminho_ficheiro);
                                $erro = 'Tipo de ficheiro não permitido após verificação.';
                            } else {
                                $ficheiro_url = '/unishare/materiais/uploads/' . $nome_ficheiro;
                            }
                        } else {
                            $erro = 'Erro ao mover o ficheiro para o servidor.';
                        }
                    } else {
                        $erro = 'Possível ataque de upload de ficheiro.';
                    }
                }
            } elseif (isset($_FILES['ficheiro']) && $_FILES['ficheiro']['error'] != UPLOAD_ERR_NO_FILE) {
                // Mapear códigos de erro
                $upload_errors = [
                    UPLOAD_ERR_INI_SIZE => 'O ficheiro excede o tamanho máximo permitido pelo servidor.',
                    UPLOAD_ERR_FORM_SIZE => 'O ficheiro excede o tamanho máximo permitido pelo formulário.',
                    UPLOAD_ERR_PARTIAL => 'O upload do ficheiro foi feito apenas parcialmente.',
                    UPLOAD_ERR_NO_FILE => 'Nenhum ficheiro foi enviado.',
                    UPLOAD_ERR_NO_TMP_DIR => 'Diretório temporário não encontrado.',
                    UPLOAD_ERR_CANT_WRITE => 'Falha ao escrever o ficheiro no disco.',
                    UPLOAD_ERR_EXTENSION => 'Uma extensão do PHP interrompeu o upload do ficheiro.'
                ];
                
                $error_code = $_FILES['ficheiro']['error'];
                $erro = 'Erro no upload: ' . ($upload_errors[$error_code] ?? 'Erro desconhecido (' . $error_code . ')');
            } else {
                $erro = 'Por favor, selecione um ficheiro para fazer upload.';
            }
            
            // Se não houve erro, inserir na base de dados
            if (empty($erro) && $ficheiro_url) {
                try {
                    // Iniciar transação
                    $pdo->beginTransaction();
                    
                    // Calcular pontos de recompensa baseados no tipo de utilizador e tipo de material
                    $pontos_recompensa = 0;
                    if ($_SESSION['user_tipo'] == 'aluno') {
                        $pontos_recompensa = 10; // Alunos ganham 10 pontos por upload
                    } elseif ($_SESSION['user_tipo'] == 'professor') {
                        $pontos_recompensa = 5; // Professores ganham 5 pontos
                    }
                    // Administradores não ganham pontos
                    
                    // Inserir material
                    $stmt = $pdo->prepare("
                        INSERT INTO materiais 
                        (id_utilizador, id_curso, titulo, descricao, tipo, ficheiro_url, visibilidade, data_upload, pontos_recompensa) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    
                    $stmt->execute([
                        $_SESSION['user_id'],
                        $id_curso,
                        $titulo,
                        $descricao,
                        $tipo,
                        $ficheiro_url,
                        $visibilidade,
                        date('Y-m-d H:i:s'),
                        $pontos_recompensa
                    ]);
                    
                    $material_id = $pdo->lastInsertId();
                    
                    // Atualizar pontos do utilizador se for aluno ou professor
                    if ($pontos_recompensa > 0) {
                        $stmt_pontos = $pdo->prepare("
                            UPDATE utilizadores 
                            SET pontos = pontos + ? 
                            WHERE id_utilizador = ?
                        ");
                        $stmt_pontos->execute([$pontos_recompensa, $_SESSION['user_id']]);
                        
                        // Registrar na tabela de recompensas
                        $stmt_registro = $pdo->prepare("
                            INSERT INTO recompensas 
                            (id_utilizador, tipo_acao, pontos, descricao, data) 
                            VALUES (?, 'upload_material', ?, ?, ?)
                        ");
                        $stmt_registro->execute([
                            $_SESSION['user_id'],
                            $pontos_recompensa,
                            'Upload de material: ' . $titulo,
                            date('Y-m-d H:i:s')
                        ]);
                    }
                    
                    // Adicionar à atividade recente
                    $stmt_atividade = $pdo->prepare("
                        INSERT INTO atividades 
                        (id_utilizador, tipo, descricao, referencia_id, data) 
                        VALUES (?, 'upload', ?, ?, ?)
                    ");
                    $stmt_atividade->execute([
                        $_SESSION['user_id'],
                        'Partilhou um novo material: ' . $titulo,
                        $material_id,
                        date('Y-m-d H:i:s')
                    ]);
                    
                    // Commit da transação
                    $pdo->commit();
                    
                    $sucesso = 'Material partilhado com sucesso!';
                    if ($pontos_recompensa > 0) {
                        $sucesso .= ' Ganhou ' . $pontos_recompensa . ' pontos!';
                    }
                    
                    // Limpar campos após sucesso
                    $titulo = '';
                    $descricao = '';
                    $id_curso = '';
                    $tipo = 'documento';
                    $visibilidade = 'publico';
                    
                    // Redirecionar para a página do material após 2 segundos
                    echo '<script>
                        setTimeout(function() {
                            window.location.href = "visualizar.php?id=' . $material_id . '";
                        }, 2000);
                    </script>';
                    
                } catch (PDOException $e) {
                    // Rollback em caso de erro
                    $pdo->rollBack();
                    $erro = 'Erro ao guardar material: ' . $e->getMessage();
                    // Tentar remover o ficheiro se falhou a inserção
                    if (isset($caminho_ficheiro) && file_exists($caminho_ficheiro)) {
                        unlink($caminho_ficheiro);
                    }
                }
            }
        }
    }
}

$title = "Partilhar Material - UniShare";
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
        .file-input {
            border: 2px dashed #d1d5db;
            transition: all 0.3s ease;
        }
        
        .file-input:hover {
            border-color: #10b981;
            background-color: #f0fdf4;
        }
        
        .file-input.dragover {
            border-color: #10b981;
            background-color: #d1fae5;
        }
        
        .char-count.warning {
            color: #f59e0b;
        }
        
        .char-count.danger {
            color: #dc2626;
        }
        
        .loading {
            display: none;
            width: 20px;
            height: 20px;
            border: 3px solid #f3f3f3;
            border-top: 3px solid #10b981;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin-right: 10px;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        .btn-submit:disabled {
            opacity: 0.7;
            cursor: not-allowed;
        }
        
        .badge {
            display: inline-flex;
            align-items: center;
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.875rem;
            font-weight: 600;
        }
        
        .badge-admin {
            background-color: #dc2626;
            color: white;
        }
        
        .badge-professor {
            background-color: #2563eb;
            color: white;
        }
        
        .badge-aluno {
            background-color: #10b981;
            color: white;
        }
        
        .info-box {
            background-color: #f0f9ff;
            border-left: 4px solid #0ea5e9;
            padding: 1rem;
            border-radius: 0.375rem;
            margin-bottom: 1rem;
        }
        
        .warning-box {
            background-color: #fef3c7;
            border-left: 4px solid #f59e0b;
            padding: 1rem;
            border-radius: 0.375rem;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body class="bg-gray-50 min-h-screen">
    <?php include(__DIR__ . '/../header.php'); ?>
    
    <main class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Breadcrumb -->
        <nav class="mb-6">
            <ol class="flex items-center space-x-2 text-sm text-gray-600">
                <li><a href="/unishare/index.php" class="hover:text-green-600">Início</a></li>
                <li><i class="fas fa-chevron-right text-gray-400"></i></li>
                <li><a href="/unishare/materiais/" class="hover:text-green-600">Materiais</a></li>
                <li><i class="fas fa-chevron-right text-gray-400"></i></li>
                <li class="font-medium text-gray-900">Partilhar Material</li>
            </ol>
        </nav>
        
        <!-- Cabeçalho com informações do utilizador -->
        <div class="mb-8">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between mb-4">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900 mb-2">Partilhar Material Académico</h1>
                    <p class="text-gray-600">Ajude a comunidade universitária partilhando materiais de estudo.</p>
                </div>
                <div class="mt-4 sm:mt-0">
                    <div class="flex items-center space-x-2">
                        <span class="text-sm text-gray-600">A partilhar como:</span>
                        <span class="badge badge-<?= $_SESSION['user_tipo'] ?>">
                            <i class="fas fa-user mr-1"></i>
                            <?= ucfirst($_SESSION['user_tipo']) ?>
                        </span>
                        <?php if ($_SESSION['user_tipo'] == 'aluno' || $_SESSION['user_tipo'] == 'professor'): ?>
                            <span class="text-sm text-gray-600">
                                <i class="fas fa-coins text-yellow-500 mr-1"></i>
                                <?php 
                                    try {
                                        $stmt_pontos = $pdo->prepare("SELECT pontos FROM utilizadores WHERE id_utilizador = ?");
                                        $stmt_pontos->execute([$_SESSION['user_id']]);
                                        $pontos = $stmt_pontos->fetchColumn();
                                        echo $pontos . ' pontos';
                                    } catch (PDOException $e) {
                                        echo '0 pontos';
                                    }
                                ?>
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Informações específicas por tipo de utilizador -->
            <?php if ($_SESSION['user_tipo'] == 'aluno'): ?>
                <div class="info-box">
                    <div class="flex items-start">
                        <i class="fas fa-graduation-cap text-blue-500 mt-1 mr-3"></i>
                        <div>
                            <p class="font-medium text-blue-900">Como aluno:</p>
                            <p class="text-sm text-blue-700">• Ganha 10 pontos por cada material partilhado</p>
                            <p class="text-sm text-blue-700">• Só pode partilhar nos cursos onde está inscrito</p>
                            <p class="text-sm text-blue-700">• Materiais são verificados por professores</p>
                        </div>
                    </div>
                </div>
            <?php elseif ($_SESSION['user_tipo'] == 'professor'): ?>
                <div class="info-box">
                    <div class="flex items-start">
                        <i class="fas fa-chalkboard-teacher text-indigo-500 mt-1 mr-3"></i>
                        <div>
                            <p class="font-medium text-indigo-900">Como professor:</p>
                            <p class="text-sm text-indigo-700">• Ganha 5 pontos por cada material partilhado</p>
                            <p class="text-sm text-indigo-700">• Pode partilhar nos cursos onde é responsável</p>
                            <p class="text-sm text-indigo-700">• Pode definir visibilidade dos materiais</p>
                            <p class="text-sm text-indigo-700">• Pode ver estatísticas dos materiais</p>
                        </div>
                    </div>
                </div>
            <?php elseif ($_SESSION['user_tipo'] == 'administrador'): ?>
                <div class="info-box">
                    <div class="flex items-start">
                        <i class="fas fa-crown text-red-500 mt-1 mr-3"></i>
                        <div>
                            <p class="font-medium text-red-900">Como administrador:</p>
                            <p class="text-sm text-red-700">• Pode partilhar em qualquer curso</p>
                            <p class="text-sm text-red-700">• Pode moderar todos os materiais</p>
                            <p class="text-sm text-red-700">• Pode alterar configurações do sistema</p>
                            <p class="text-sm text-red-700">• Tem acesso a todas as estatísticas</p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Mensagens de erro/sucesso -->
        <?php if ($erro): ?>
            <div class="mb-6 p-4 bg-red-50 border-l-4 border-red-500 rounded-r-lg">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <i class="fas fa-exclamation-circle text-red-400"></i>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm text-red-700"><?= htmlspecialchars($erro) ?></p>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        
        <?php if ($sucesso): ?>
            <div class="mb-6 p-4 bg-green-50 border-l-4 border-green-500 rounded-r-lg">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <i class="fas fa-check-circle text-green-400"></i>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm text-green-700"><?= htmlspecialchars($sucesso) ?></p>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Aviso se não há cursos disponíveis -->
        <?php if (empty($cursos)): ?>
            <div class="warning-box">
                <div class="flex items-start">
                    <i class="fas fa-exclamation-triangle text-yellow-500 mt-1 mr-3"></i>
                    <div>
                        <p class="font-medium text-yellow-900">Nenhum curso disponível!</p>
                        <p class="text-sm text-yellow-700">
                            <?php if ($_SESSION['user_tipo'] == 'aluno'): ?>
                                Não está inscrito em nenhum curso. Contacte um professor ou administrador.
                            <?php elseif ($_SESSION['user_tipo'] == 'professor'): ?>
                                Não está associado a nenhum curso. 
                                <a href="/unishare/cursos/criar.php" class="font-medium text-yellow-800 hover:text-yellow-900">
                                    Crie um curso
                                </a> ou peça a um administrador para o associar a um curso existente.
                            <?php else: ?>
                                Não existem cursos criados. 
                                <a href="/unishare/cursos/criar.php" class="font-medium text-yellow-800 hover:text-yellow-900">
                                    Crie um curso primeiro
                                </a>.
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Formulário -->
        <div class="bg-white rounded-xl shadow-lg overflow-hidden">
            <div class="p-8">
                <form method="POST" action="" enctype="multipart/form-data" id="materialForm">
                    <div class="space-y-6">
                        <!-- Curso -->
                        <div>
                            <label for="curso" class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-book text-green-600 mr-2"></i>
                                Curso *
                            </label>
                            <select id="curso" name="curso" 
                                    class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:border-green-500 focus:ring-2 focus:ring-green-200 transition"
                                    required
                                    <?= empty($cursos) ? 'disabled' : '' ?>>
                                <option value="">Selecione um curso...</option>
                                <?php foreach ($cursos as $curso): ?>
                                    <option value="<?= $curso['id_curso'] ?>" 
                                        <?= $id_curso == $curso['id_curso'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($curso['nome']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (!empty($cursos)): ?>
                                <p class="mt-2 text-sm text-gray-500">
                                    <i class="fas fa-info-circle mr-1"></i>
                                    <?php 
                                        if ($_SESSION['user_tipo'] == 'aluno') {
                                            echo 'Só pode partilhar nos cursos onde está inscrito.';
                                        } elseif ($_SESSION['user_tipo'] == 'professor') {
                                            echo 'Só pode partilhar nos cursos onde é responsável.';
                                        } else {
                                            echo 'Pode partilhar em qualquer curso.';
                                        }
                                    ?>
                                </p>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Título -->
                        <div>
                            <label for="titulo" class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-heading text-blue-600 mr-2"></i>
                                Título do Material *
                            </label>
                            <input type="text" 
                                   id="titulo" 
                                   name="titulo" 
                                   value="<?= $titulo ?>" 
                                   maxlength="150" 
                                   class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:border-green-500 focus:ring-2 focus:ring-green-200 transition"
                                   placeholder="Ex: Resumos de Marketing, Slides de Programação"
                                   required />
                            <div class="char-count mt-2 text-sm text-gray-500" id="tituloCount">
                                <span id="tituloChars"><?= strlen($titulo) ?></span>/150 caracteres
                            </div>
                        </div>
                        
                        <!-- Descrição -->
                        <div>
                            <label for="descricao" class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-align-left text-purple-600 mr-2"></i>
                                Descrição (Opcional)
                            </label>
                            <textarea id="descricao" 
                                      name="descricao" 
                                      maxlength="1000" 
                                      class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:border-green-500 focus:ring-2 focus:ring-green-200 transition"
                                      rows="5"
                                      placeholder="Descreva o conteúdo do material, tópicos abordados, etc..."><?= $descricao ?></textarea>
                            <div class="char-count mt-2 text-sm text-gray-500" id="descCount">
                                <span id="descChars"><?= strlen($descricao) ?></span>/1000 caracteres
                            </div>
                        </div>
                        
                        <!-- Tipo de Material -->
                        <div>
                            <label for="tipo" class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-file-alt text-yellow-600 mr-2"></i>
                                Tipo de Material *
                            </label>
                            <select id="tipo" name="tipo" 
                                    class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:border-green-500 focus:ring-2 focus:ring-green-200 transition"
                                    required>
                                <option value="documento" <?= $tipo == 'documento' ? 'selected' : '' ?>>Documento (PDF, Word, etc.)</option>
                                <option value="video" <?= $tipo == 'video' ? 'selected' : '' ?>>Vídeo</option>
                                <option value="apresentacao" <?= $tipo == 'apresentacao' ? 'selected' : '' ?>>Apresentação</option>
                                <option value="exercicio" <?= $tipo == 'exercicio' ? 'selected' : '' ?>>Exercício</option>
                                <option value="exame" <?= $tipo == 'exame' ? 'selected' : '' ?>>Exame</option>
                                <option value="outro" <?= $tipo == 'outro' ? 'selected' : '' ?>>Outro</option>
                            </select>
                        </div>
                        
                        <!-- Visibilidade (apenas para professores e administradores) -->
                        <?php if ($_SESSION['user_tipo'] == 'professor' || $_SESSION['user_tipo'] == 'administrador'): ?>
                        <div>
                            <label for="visibilidade" class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-eye text-indigo-600 mr-2"></i>
                                Visibilidade *
                            </label>
                            <select id="visibilidade" name="visibilidade" 
                                    class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:border-green-500 focus:ring-2 focus:ring-green-200 transition"
                                    required>
                                <option value="publico" <?= $visibilidade == 'publico' ? 'selected' : '' ?>>Público (todos os alunos do curso)</option>
                                <option value="turma" <?= $visibilidade == 'turma' ? 'selected' : '' ?>>Turma específica (apenas sua turma)</option>
                                <option value="privado" <?= $visibilidade == 'privado' ? 'selected' : '' ?>>Privado (apenas você)</option>
                            </select>
                            <p class="mt-2 text-sm text-gray-500">
                                <i class="fas fa-info-circle mr-1"></i>
                                Controle quem pode ver este material.
                            </p>
                        </div>
                        <?php else: ?>
                            <input type="hidden" name="visibilidade" value="publico">
                        <?php endif; ?>
                        
                        <!-- Upload de Ficheiro -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-upload text-red-600 mr-2"></i>
                                Ficheiro *
                            </label>
                            <div class="file-input relative border-2 border-dashed border-gray-300 rounded-lg p-8 text-center cursor-pointer hover:border-green-400 hover:bg-green-50 transition"
                                 id="fileDropArea">
                                <input type="file" 
                                       id="ficheiro" 
                                       name="ficheiro" 
                                       class="absolute inset-0 w-full h-full opacity-0 cursor-pointer"
                                       accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.txt,.jpg,.jpeg,.png,.gif,.mp4,.mpeg,.mov,.avi"
                                       required />
                                
                                <div class="pointer-events-none">
                                    <i class="fas fa-cloud-upload-alt text-4xl text-gray-400 mb-4"></i>
                                    <p class="text-lg font-medium text-gray-700 mb-2">
                                        Clique para selecionar ou arraste o ficheiro
                                    </p>
                                    <p class="text-sm text-gray-500 mb-4">
                                        Formatos suportados: PDF, Word, Excel, PowerPoint, TXT, JPG, PNG, GIF, MP4, MPEG, MOV, AVI
                                    </p>
                                    <p class="text-xs text-gray-400">
                                        Tamanho máximo: 50MB
                                    </p>
                                </div>
                            </div>
                            <div class="mt-3 text-sm text-gray-500" id="fileInfo">
                                Nenhum ficheiro selecionado
                            </div>
                        </div>
                        
                        <!-- Informação de pontos (apenas para alunos e professores) -->
                        <?php if ($_SESSION['user_tipo'] == 'aluno' || $_SESSION['user_tipo'] == 'professor'): ?>
                        <div class="bg-gradient-to-r from-yellow-50 to-yellow-100 border-l-4 border-yellow-400 p-4 rounded-r-lg">
                            <div class="flex items-center">
                                <i class="fas fa-coins text-yellow-500 text-xl mr-3"></i>
                                <div>
                                    <p class="font-medium text-yellow-800">
                                        <?php if ($_SESSION['user_tipo'] == 'aluno'): ?>
                                            Ganhe 10 pontos por partilhar este material!
                                        <?php else: ?>
                                            Ganhe 5 pontos por partilhar este material!
                                        <?php endif; ?>
                                    </p>
                                    <p class="text-sm text-yellow-700 mt-1">
                                        Os pontos podem ser trocados por benefícios na plataforma.
                                    </p>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <!-- Botões -->
                        <div class="pt-6 border-t border-gray-200">
                            <div class="flex flex-col sm:flex-row gap-4">
                                <button type="submit" 
                                        class="flex-1 inline-flex justify-center items-center px-6 py-3 bg-gradient-to-r from-green-600 to-green-800 text-white font-medium rounded-lg hover:from-green-700 hover:to-green-900 transition shadow-md btn-submit"
                                        id="submitBtn"
                                        <?= empty($cursos) ? 'disabled' : '' ?>>
                                    <span class="loading" id="loadingSpinner"></span>
                                    <span id="btnText">
                                        <i class="fas fa-share-alt mr-2"></i>
                                        <?php if (empty($cursos)): ?>
                                            Sem cursos disponíveis
                                        <?php else: ?>
                                            Partilhar Material
                                        <?php endif; ?>
                                    </span>
                                </button>
                                
                                <a href="/unishare/materiais/" 
                                   class="flex-1 inline-flex justify-center items-center px-6 py-3 bg-gray-200 text-gray-700 font-medium rounded-lg hover:bg-gray-300 transition">
                                    <i class="fas fa-times mr-2"></i>
                                    Cancelar
                                </a>
                            </div>
                            
                            <div class="mt-4 text-sm text-gray-500 text-center">
                                <i class="fas fa-info-circle mr-1"></i>
                                Ao partilhar, concorda com os 
                                <a href="/unishare/termos.php" class="text-green-600 hover:text-green-800 font-medium">
                                    Termos de Utilização
                                </a>.
                                <?php if ($_SESSION['user_tipo'] == 'aluno'): ?>
                                    Os materiais serão sujeitos a verificação.
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </main>
    
    <?php include(__DIR__ . '/../footer.php'); ?>
    
    <script>
        // Elementos do DOM
        const tituloInput = document.getElementById('titulo');
        const descInput = document.getElementById('descricao');
        const tituloChars = document.getElementById('tituloChars');
        const descChars = document.getElementById('descChars');
        const tituloCount = document.getElementById('tituloCount');
        const descCount = document.getElementById('descCount');
        const fileInput = document.getElementById('ficheiro');
        const fileDropArea = document.getElementById('fileDropArea');
        const fileInfo = document.getElementById('fileInfo');
        const materialForm = document.getElementById('materialForm');
        const submitBtn = document.getElementById('submitBtn');
        const btnText = document.getElementById('btnText');
        const loadingSpinner = document.getElementById('loadingSpinner');
        
        // Flag para evitar duplo envio
        let isSubmitting = false;
        
        // Atualizar contadores em tempo real
        tituloInput.addEventListener('input', function() {
            const count = this.value.length;
            tituloChars.textContent = count;
            updateCharCountStyle(tituloCount, count, 150);
        });
        
        descInput.addEventListener('input', function() {
            const count = this.value.length;
            descChars.textContent = count;
            updateCharCountStyle(descCount, count, 1000);
        });
        
        // Estilizar contador baseado no uso
        function updateCharCountStyle(element, count, max) {
            element.classList.remove('warning', 'danger');
            
            const percentage = (count / max) * 100;
            if (percentage >= 90) {
                element.classList.add('danger');
            } else if (percentage >= 75) {
                element.classList.add('warning');
            }
        }
        
        // Drag and drop para ficheiro
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            fileDropArea.addEventListener(eventName, preventDefaults, false);
        });
        
        function preventDefaults(e) {
            e.preventDefault();
            e.stopPropagation();
        }
        
        ['dragenter', 'dragover'].forEach(eventName => {
            fileDropArea.addEventListener(eventName, highlight, false);
        });
        
        ['dragleave', 'drop'].forEach(eventName => {
            fileDropArea.addEventListener(eventName, unhighlight, false);
        });
        
        function highlight() {
            fileDropArea.classList.add('dragover');
        }
        
        function unhighlight() {
            fileDropArea.classList.remove('dragover');
        }
        
        fileDropArea.addEventListener('drop', handleDrop, false);
        
        function handleDrop(e) {
            const dt = e.dataTransfer;
            const files = dt.files;
            fileInput.files = files;
            updateFileInfo(files[0]);
        }
        
        // Atualizar informação do ficheiro
        fileInput.addEventListener('change', function() {
            if (this.files.length > 0) {
                updateFileInfo(this.files[0]);
            } else {
                fileInfo.textContent = 'Nenhum ficheiro selecionado';
                fileInfo.className = 'mt-3 text-sm text-gray-500';
            }
        });
        
        function updateFileInfo(file) {
            const fileSize = (file.size / (1024 * 1024)).toFixed(2); // MB
            const fileType = file.type || 'Tipo desconhecido';
            const fileName = file.name.length > 50 ? file.name.substring(0, 47) + '...' : file.name;
            
            fileInfo.innerHTML = `
                <div class="flex items-center bg-green-50 p-3 rounded-lg">
                    <i class="fas fa-file text-green-600 mr-3 text-lg"></i>
                    <div class="flex-1">
                        <div class="font-medium text-green-800">${fileName}</div>
                        <div class="text-sm text-green-600">${fileSize} MB • ${fileType}</div>
                    </div>
                    <i class="fas fa-check-circle text-green-500 text-xl"></i>
                </div>
            `;
        }
        
        // Validação do formulário
        materialForm.addEventListener('submit', function(e) {
            if (isSubmitting) {
                e.preventDefault();
                return;
            }
            
            const titulo = tituloInput.value.trim();
            const curso = document.getElementById('curso');
            const ficheiro = fileInput.files[0];
            
            if (!titulo) {
                e.preventDefault();
                alert('O título é obrigatório!');
                tituloInput.focus();
                return;
            }
            
            if (titulo.length > 150) {
                e.preventDefault();
                alert('O título não pode exceder 150 caracteres!');
                tituloInput.focus();
                return;
            }
            
            if (!curso || !curso.value) {
                e.preventDefault();
                alert('Selecione um curso!');
                curso.focus();
                return;
            }
            
            if (!ficheiro) {
                e.preventDefault();
                alert('Selecione um ficheiro!');
                fileInput.click();
                return;
            }
            
            // Validar tamanho do ficheiro (50MB)
            if (ficheiro.size > 50 * 1024 * 1024) {
                e.preventDefault();
                alert('O ficheiro é muito grande. O tamanho máximo é 50MB.');
                fileInput.value = '';
                fileInfo.textContent = 'Nenhum ficheiro selecionado';
                fileInfo.className = 'mt-3 text-sm text-gray-500';
                return;
            }
            
            // Validar tipo de ficheiro (simples validação no cliente)
            const allowedExtensions = [
                '.pdf', '.doc', '.docx', '.ppt', '.pptx', '.xls', '.xlsx', 
                '.txt', '.jpg', '.jpeg', '.png', '.gif', 
                '.mp4', '.mpeg', '.mov', '.avi'
            ];
            const fileName = ficheiro.name.toLowerCase();
            const isValidExtension = allowedExtensions.some(ext => fileName.endsWith(ext));
            
            if (!isValidExtension) {
                e.preventDefault();
                alert('Tipo de ficheiro não permitido. Por favor, selecione um dos formatos suportados.');
                fileInput.value = '';
                fileInfo.textContent = 'Nenhum ficheiro selecionado';
                fileInfo.className = 'mt-3 text-sm text-gray-500';
                return;
            }
            
            // Mostrar loading
            isSubmitting = true;
            loadingSpinner.style.display = 'inline-block';
            btnText.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>A processar...';
            submitBtn.disabled = true;
            submitBtn.classList.add('opacity-70', 'cursor-not-allowed');
            
            // O formulário será submetido normalmente
        });
        
        // Atualizar estilos iniciais
        updateCharCountStyle(tituloCount, tituloInput.value.length, 150);
        updateCharCountStyle(descCount, descInput.value.length, 1000);
        
        // Focar no primeiro campo
        document.addEventListener('DOMContentLoaded', function() {
            if (tituloInput && !tituloInput.value) {
                tituloInput.focus();
            }
            
            // Se veio de um curso específico, selecioná-lo
            const urlParams = new URLSearchParams(window.location.search);
            const cursoId = urlParams.get('curso');
            if (cursoId) {
                const cursoSelect = document.getElementById('curso');
                if (cursoSelect) {
                    cursoSelect.value = cursoId;
                }
            }
        });
    </script>
</body>
</html>