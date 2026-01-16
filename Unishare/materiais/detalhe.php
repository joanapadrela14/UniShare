<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

session_start();

// Verificar se foi fornecido um ID de material
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$material_id = (int)$_GET['id'];

// Buscar informações do material
try {
    $sql = "SELECT m.*, 
                   u.nome as autor_nome, 
                   u.tipo as autor_tipo,
                   u.id_utilizador as autor_id,
                   c.nome as curso_nome,
                   c.id_curso as curso_id,
                   COUNT(DISTINCT d.id_download) as total_downloads,
                   COUNT(DISTINCT co.id_comentario) as total_comentarios,
                   AVG(a.classificacao) as media_avaliacoes,
                   COUNT(DISTINCT a.id_avaliacao) as total_avaliacoes
            FROM materiais m
            LEFT JOIN utilizadores u ON m.id_utilizador = u.id_utilizador
            LEFT JOIN cursos c ON m.id_curso = c.id_curso
            LEFT JOIN downloads d ON m.id_material = d.id_material
            LEFT JOIN comentarios co ON m.id_material = co.id_material
            LEFT JOIN avaliacoes a ON m.id_material = a.id_material
            WHERE m.id_material = ?
            GROUP BY m.id_material";
    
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

// Buscar comentários
try {
    $sql_comentarios = "SELECT c.*, u.nome as autor_nome, u.tipo as autor_tipo
                       FROM comentarios c
                       LEFT JOIN utilizadores u ON c.id_utilizador = u.id_utilizador
                       WHERE c.id_material = ?
                       ORDER BY c.data_comentario DESC";
    
    $stmt = $pdo->prepare($sql_comentarios);
    $stmt->execute([$material_id]);
    $comentarios = $stmt->fetchAll();
} catch (PDOException $e) {
    $comentarios = [];
    error_log("Erro ao buscar comentários: " . $e->getMessage());
}

// Buscar avaliação do utilizador atual (se estiver logado)
$minha_avaliacao = null;
if (isset($_SESSION['user_id'])) {
    try {
        $sql_avaliacao = "SELECT * FROM avaliacoes 
                         WHERE id_material = ? AND id_utilizador = ?";
        $stmt = $pdo->prepare($sql_avaliacao);
        $stmt->execute([$material_id, $_SESSION['user_id']]);
        $minha_avaliacao = $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Erro ao buscar avaliação: " . $e->getMessage());
    }
}

// Registrar visualização (opcional)
if (isset($_SESSION['user_id'])) {
    try {
        // Pode adicionar uma tabela de visualizações se necessário
    } catch (PDOException $e) {
        // Ignora erro
    }
}

// Processar novo comentário
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['acao'])) {
    if (!isset($_SESSION['user_id'])) {
        header("Location: /unishare/auth/login.php?redirect=" . urlencode($_SERVER['REQUEST_URI']));
        exit();
    }
    
    if ($_POST['acao'] === 'comentar') {
        $texto = trim($_POST['texto'] ?? '');
        
        if (!empty($texto)) {
            try {
                $sql = "INSERT INTO comentarios (id_material, id_utilizador, texto, data_comentario) 
                        VALUES (?, ?, ?, NOW())";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$material_id, $_SESSION['user_id'], $texto]);
                
                // Redirecionar para atualizar a página
                header("Location: detalhe.php?id=" . $material_id . "&success=Comentário adicionado");
                exit();
            } catch (PDOException $e) {
                error_log("Erro ao adicionar comentário: " . $e->getMessage());
                $mensagem_erro = "Erro ao adicionar comentário";
            }
        }
    } elseif ($_POST['acao'] === 'avaliar' && isset($_POST['classificacao'])) {
        $classificacao = (int)$_POST['classificacao'];
        
        if ($classificacao >= 1 && $classificacao <= 5) {
            try {
                // Verificar se já existe uma avaliação
                if ($minha_avaliacao) {
                    $sql = "UPDATE avaliacoes SET classificacao = ?, data_avaliacao = NOW() 
                            WHERE id_material = ? AND id_utilizador = ?";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([$classificacao, $material_id, $_SESSION['user_id']]);
                } else {
                    $sql = "INSERT INTO avaliacoes (id_material, id_utilizador, classificacao, data_avaliacao) 
                            VALUES (?, ?, ?, NOW())";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([$material_id, $_SESSION['user_id'], $classificacao]);
                }
                
                // Redirecionar para atualizar a página
                header("Location: detalhe.php?id=" . $material_id . "&success=Avaliação registada");
                exit();
            } catch (PDOException $e) {
                error_log("Erro ao registrar avaliação: " . $e->getMessage());
                $mensagem_erro = "Erro ao registrar avaliação";
            }
        }
    }
}

$title = htmlspecialchars($material['titulo']) . " - UniShare";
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
        .file-icon-large {
            width: 80px;
            height: 80px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 1rem;
            font-size: 2.5rem;
            margin: 0 auto;
        }
        
        .document { background-color: #dbeafe; color: #1e40af; }
        .video { background-color: #fee2e2; color: #991b1b; }
        .link { background-color: #d1fae5; color: #065f46; }
        .outro { background-color: #ede9fe; color: #5b21b6; }
        
        .rating-stars {
            color: #fbbf24;
            font-size: 1.5rem;
        }
        
        .star-rating-input .star {
            cursor: pointer;
            font-size: 2rem;
            color: #d1d5db;
            transition: color 0.2s;
        }
        
        .star-rating-input .star:hover,
        .star-rating-input .star.active {
            color: #fbbf24;
        }
        
        .comment-item {
            border-left: 3px solid #059669;
            padding-left: 1rem;
            margin-bottom: 1.5rem;
        }
        
        .comment-author {
            font-weight: 600;
            color: #059669;
        }
        
        .file-info-box {
            background: #f9fafb;
            border-radius: 0.75rem;
            padding: 1.5rem;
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
                    <a href="../cursos/index.php" class="hover:text-green-600">Cursos</a>
                </li>
                <li><i class="fas fa-chevron-right text-gray-400"></i></li>
                <li>
                    <a href="../cursos/detalhe.php?id=<?= $material['curso_id'] ?>" class="hover:text-green-600">
                        <?= htmlspecialchars(mb_strimwidth($material['curso_nome'], 0, 30, '...')) ?>
                    </a>
                </li>
                <li><i class="fas fa-chevron-right text-gray-400"></i></li>
                <li class="font-medium text-gray-900 truncate max-w-xs" title="<?= htmlspecialchars($material['titulo']) ?>">
                    <?= htmlspecialchars(mb_strimwidth($material['titulo'], 0, 40, '...')) ?>
                </li>
            </ol>
        </nav>
        
        <!-- Cabeçalho do material -->
        <div class="bg-white rounded-xl shadow p-6 mb-8">
            <div class="flex flex-col lg:flex-row gap-6">
                <!-- Ícone e informações principais -->
                <div class="lg:w-1/4 text-center lg:text-left">
                    <div class="file-icon-large <?= $material['tipo'] ?> mb-4">
                        <i class="fas fa-<?= get_file_icon($material['ficheiro_url']) ?>"></i>
                    </div>
                    
                    <div class="file-info-box">
                        <h3 class="font-semibold text-gray-800 mb-3">Informações</h3>
                        <div class="space-y-2 text-sm">
                            <div class="flex justify-between">
                                <span class="text-gray-600">Tipo:</span>
                                <span class="font-medium">
                                    <?= ucfirst($material['tipo']) ?>
                                </span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600">Downloads:</span>
                                <span class="font-medium"><?= $material['total_downloads'] ?? 0 ?></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600">Comentários:</span>
                                <span class="font-medium"><?= $material['total_comentarios'] ?? 0 ?></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600">Avaliações:</span>
                                <span class="font-medium"><?= $material['total_avaliacoes'] ?? 0 ?></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600">Adicionado em:</span>
                                <span class="font-medium"><?= date('d/m/Y', strtotime($material['data_upload'])) ?></span>
                            </div>
                        </div>
                        
                        <?php if ($material['tipo'] === 'link'): ?>
                        <a href="<?= htmlspecialchars($material['ficheiro_url']) ?>" 
                           target="_blank"
                           class="mt-4 w-full inline-flex justify-center items-center px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition">
                            <i class="fas fa-external-link-alt mr-2"></i> Aceder ao Link
                        </a>
                        <?php else: ?>
                        <a href="download.php?id=<?= $material_id ?>" 
                           class="mt-4 w-full inline-flex justify-center items-center px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition">
                            <i class="fas fa-download mr-2"></i> Download
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Conteúdo principal -->
                <div class="lg:w-3/4">
                    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-4">
                        <div>
                            <h1 class="text-2xl font-bold text-gray-900 mb-2"><?= htmlspecialchars($material['titulo']) ?></h1>
                            <div class="flex items-center text-gray-500 text-sm">
                                <i class="fas fa-user mr-2"></i>
                                <a href="#" class="hover:text-green-600">
                                    <?= htmlspecialchars($material['autor_nome']) ?>
                                </a>
                                <span class="mx-2">•</span>
                                <i class="fas fa-book mr-1"></i>
                                <a href="../cursos/detalhe.php?id=<?= $material['curso_id'] ?>" class="hover:text-green-600">
                                    <?= htmlspecialchars($material['curso_nome']) ?>
                                </a>
                            </div>
                        </div>
                        
                        <?php 
                        // Verificar se o utilizador pode editar
                        $can_edit = false;
                        if (isset($_SESSION['user_id'])) {
                            if ($_SESSION['user_id'] == $material['autor_id'] || 
                                (isset($_SESSION['user_tipo']) && $_SESSION['user_tipo'] === 'administrador')) {
                                $can_edit = true;
                            }
                        }
                        
                        if ($can_edit): ?>
                        <div class="mt-4 sm:mt-0">
                            <a href="editar.php?id=<?= $material_id ?>" 
                               class="inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition mr-2">
                                <i class="fas fa-edit mr-2"></i> Editar
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Avaliação -->
                    <div class="mb-6 p-4 bg-gray-50 rounded-lg">
                        <div class="flex items-center justify-between mb-3">
                            <h3 class="font-semibold text-gray-800">Avaliação</h3>
                            <?php if ($material['media_avaliacoes']): ?>
                                <div class="text-lg font-bold text-gray-900">
                                    <?= number_format($material['media_avaliacoes'], 1) ?>/5
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="flex items-center space-x-4">
                            <div class="rating-stars">
                                <?php
                                $rating = $material['media_avaliacoes'] ?? 0;
                                for ($i = 1; $i <= 5; $i++):
                                    $full = $rating >= $i;
                                    $half = $rating >= ($i - 0.5) && $rating < $i;
                                ?>
                                <i class="fas fa-star<?= $half ? '-half-alt' : ($full ? '' : '-o') ?>"></i>
                                <?php endfor; ?>
                            </div>
                            
                            <span class="text-sm text-gray-500">
                                (<?= $material['total_avaliacoes'] ?? 0 ?> avaliações)
                            </span>
                        </div>
                        
                        <?php if (isset($_SESSION['user_id']) && $_SESSION['user_id'] != $material['autor_id']): ?>
                        <form method="post" action="" class="mt-4">
                            <input type="hidden" name="acao" value="avaliar">
                            <h4 class="text-sm font-medium text-gray-700 mb-2">Avalie este material:</h4>
                            <div class="star-rating-input flex space-x-1">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                <button type="submit" name="classificacao" value="<?= $i ?>"
                                        class="star <?= $minha_avaliacao && $minha_avaliacao['classificacao'] >= $i ? 'active' : '' ?>">
                                    <i class="fas fa-star"></i>
                                </button>
                                <?php endfor; ?>
                            </div>
                        </form>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Descrição -->
                    <div class="prose max-w-none mb-6">
                        <h3 class="text-lg font-semibold text-gray-800 mb-3">Descrição</h3>
                        <div class="text-gray-700 whitespace-pre-line">
                            <?= nl2br(htmlspecialchars($material['descricao'])) ?>
                        </div>
                    </div>
                    
                    <!-- Informações técnicas -->
                    <?php if ($material['tipo'] !== 'link'): ?>
                    <div class="mb-6">
                        <h3 class="text-lg font-semibold text-gray-800 mb-3">Informações Técnicas</h3>
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                            <div class="bg-gray-50 p-3 rounded-lg">
                                <div class="text-sm text-gray-500">Tamanho</div>
                                <div class="font-medium">
                                    <?php
                                    if (file_exists(__DIR__ . '/../uploads/' . basename($material['ficheiro_url']))) {
                                        $size = filesize(__DIR__ . '/../uploads/' . basename($material['ficheiro_url']));
                                        echo format_file_size($size);
                                    } else {
                                        echo 'N/A';
                                    }
                                    ?>
                                </div>
                            </div>
                            <div class="bg-gray-50 p-3 rounded-lg">
                                <div class="text-sm text-gray-500">Formato</div>
                                <div class="font-medium">
                                    <?= strtoupper(pathinfo($material['ficheiro_url'], PATHINFO_EXTENSION) ?: 'N/A') ?>
                                </div>
                            </div>
                            <div class="bg-gray-50 p-3 rounded-lg">
                                <div class="text-sm text-gray-500">Tipo MIME</div>
                                <div class="font-medium">
                                    <?php
                                    $ext = strtolower(pathinfo($material['ficheiro_url'], PATHINFO_EXTENSION));
                                    $mime_types = [
                                        'pdf' => 'PDF',
                                        'doc' => 'Word',
                                        'docx' => 'Word',
                                        'xls' => 'Excel',
                                        'xlsx' => 'Excel',
                                        'ppt' => 'PowerPoint',
                                        'pptx' => 'PowerPoint',
                                        'jpg' => 'JPEG',
                                        'jpeg' => 'JPEG',
                                        'png' => 'PNG',
                                        'gif' => 'GIF',
                                        'mp4' => 'MP4',
                                        'zip' => 'ZIP',
                                        'rar' => 'RAR'
                                    ];
                                    echo $mime_types[$ext] ?? strtoupper($ext);
                                    ?>
                                </div>
                            </div>
                            <div class="bg-gray-50 p-3 rounded-lg">
                                <div class="text-sm text-gray-500">Última versão</div>
                                <div class="font-medium"><?= date('d/m/Y', strtotime($material['data_upload'])) ?></div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Comentários -->
        <div class="bg-white rounded-xl shadow p-6">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-xl font-bold text-gray-900">
                    <i class="fas fa-comments text-green-600 mr-2"></i>
                    Comentários (<?= $material['total_comentarios'] ?? 0 ?>)
                </h2>
            </div>
            
            <!-- Formulário de comentário (se estiver logado) -->
            <?php if (isset($_SESSION['user_id'])): ?>
            <form method="post" action="" class="mb-8">
                <input type="hidden" name="acao" value="comentar">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Adicionar comentário
                    </label>
                    <textarea name="texto" 
                              rows="3" 
                              placeholder="Partilhe a sua opinião sobre este material..."
                              class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:ring-2 focus:ring-green-500 focus:border-transparent"
                              required></textarea>
                </div>
                <div class="flex justify-end">
                    <button type="submit" 
                            class="px-6 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 font-medium transition">
                        <i class="fas fa-paper-plane mr-2"></i> Publicar Comentário
                    </button>
                </div>
            </form>
            <?php else: ?>
            <div class="mb-8 p-4 bg-blue-50 border border-blue-200 rounded-lg text-blue-700">
                <div class="flex items-center">
                    <i class="fas fa-info-circle mr-3"></i>
                    <div>
                        <a href="/unishare/auth/login.php?redirect=<?= urlencode($_SERVER['REQUEST_URI']) ?>" 
                           class="font-medium hover:underline">Inicie sessão</a> 
                        para adicionar um comentário.
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Lista de comentários -->
            <?php if (empty($comentarios)): ?>
                <div class="text-center py-8">
                    <i class="fas fa-comment-slash text-gray-300 text-4xl mb-4"></i>
                    <p class="text-gray-500">Ainda não há comentários.</p>
                    <p class="text-gray-400 text-sm mt-2">Seja o primeiro a comentar!</p>
                </div>
            <?php else: ?>
                <div class="space-y-6">
                    <?php foreach ($comentarios as $comentario): ?>
                    <div class="comment-item">
                        <div class="flex justify-between items-start mb-2">
                            <div class="flex items-center">
                                <div class="w-8 h-8 bg-gradient-to-r from-green-500 to-green-700 rounded-full flex items-center justify-center text-white font-semibold mr-3">
                                    <?= strtoupper(substr($comentario['autor_nome'], 0, 1)) ?>
                                </div>
                                <div>
                                    <span class="comment-author"><?= htmlspecialchars($comentario['autor_nome']) ?></span>
                                    <?php if ($comentario['autor_id'] == $material['autor_id']): ?>
                                    <span class="ml-2 px-2 py-1 bg-green-100 text-green-800 text-xs font-semibold rounded-full">
                                        Autor
                                    </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <span class="text-sm text-gray-500">
                                <?= date('d/m/Y H:i', strtotime($comentario['data_comentario'])) ?>
                            </span>
                        </div>
                        <p class="text-gray-700"><?= nl2br(htmlspecialchars($comentario['texto'])) ?></p>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>
    
    <?php include(__DIR__ . '/../footer.php'); ?>
    
    <script>
        // Sistema de avaliação por estrelas
        document.addEventListener('DOMContentLoaded', function() {
            const stars = document.querySelectorAll('.star-rating-input .star');
            stars.forEach(star => {
                star.addEventListener('mouseover', function() {
                    const rating = this.value;
                    highlightStars(rating);
                });
                
                star.addEventListener('mouseout', function() {
                    const currentRating = <?= $minha_avaliacao['classificacao'] ?? 0 ?>;
                    highlightStars(currentRating);
                });
                
                star.addEventListener('click', function(e) {
                    e.preventDefault();
                    const rating = this.value;
                    
                    // Submeter o formulário
                    const form = this.closest('form');
                    if (form) {
                        const input = form.querySelector('input[name="classificacao"][value="' + rating + '"]');
                        if (input) {
                            form.submit();
                        }
                    }
                });
            });
            
            function highlightStars(rating) {
                stars.forEach(star => {
                    if (star.value <= rating) {
                        star.classList.add('active');
                    } else {
                        star.classList.remove('active');
                    }
                });
            }
            
            // Inicializar com a avaliação atual
            const currentRating = <?= $minha_avaliacao['classificacao'] ?? 0 ?>;
            highlightStars(currentRating);
        });
    </script>
</body>
</html>
