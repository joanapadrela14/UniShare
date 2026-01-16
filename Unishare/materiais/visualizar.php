<?php
// materiais/visualizar.php
session_start();
require_once __DIR__ . '/../includes/db.php';

if (!isset($_GET['id'])) {
    header("Location: /unishare/materiais/");
    exit();
}

$material_id = intval($_GET['id']);

try {
    // Buscar material
    $sql = "
        SELECT m.*, 
               c.nome as curso_nome,
               c.id_curso,
               u.nome as autor_nome,
               u.id_utilizador as autor_id,
               DATE_FORMAT(m.data_upload, '%d/%m/%Y às %H:%i') as data_formatada
        FROM materiais m
        JOIN cursos c ON m.id_curso = c.id_curso
        JOIN utilizadores u ON m.id_utilizador = u.id_utilizador
        WHERE m.id_material = ?
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$material_id]);
    $material = $stmt->fetch();
    
    if (!$material) {
        header("Location: /unishare/materiais/?error=Material não encontrado");
        exit();
    }
    
    // Buscar comentários
    $stmt_comentarios = $pdo->prepare("
        SELECT c.*, 
               u.nome as autor_nome,
               DATE_FORMAT(c.data_comentario, '%d/%m/%Y %H:%i') as data_formatada
        FROM comentarios c
        JOIN utilizadores u ON c.id_utilizador = u.id_utilizador
        WHERE c.id_material = ?
        ORDER BY c.data_comentario ASC
    ");
    $stmt_comentarios->execute([$material_id]);
    $comentarios = $stmt_comentarios->fetchAll();
    
} catch (PDOException $e) {
    error_log("Erro ao buscar material: " . $e->getMessage());
    header("Location: /unishare/materiais/?error=Erro ao carregar material");
    exit();
}

// Processar novo comentário
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['comentario'])) {
    if (!isset($_SESSION['user_id'])) {
        header("Location: /unishare/auth/login.php?redirect=" . urlencode($_SERVER['REQUEST_URI']));
        exit();
    }
    
    $texto = trim($_POST['comentario']);
    
    if (!empty($texto)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO comentarios 
                (id_material, id_utilizador, texto, data_comentario) 
                VALUES (?, ?, ?, NOW())
            ");
            
            $stmt->execute([
                $material_id,
                $_SESSION['user_id'],
                $texto
            ]);
            
            header("Location: visualizar.php?id=" . $material_id);
            exit();
            
        } catch (PDOException $e) {
            $erro_comentario = 'Erro ao adicionar comentário: ' . $e->getMessage();
        }
    }
}

$title = $material['titulo'] . " - UniShare";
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
        .badge-tipo {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            font-size: 0.75rem;
            font-weight: 600;
            border-radius: 9999px;
        }
        
        .badge-documento {
            background-color: #dbeafe;
            color: #1e40af;
        }
        
        .badge-video {
            background-color: #fce7f3;
            color: #be185d;
        }
        
        .badge-link {
            background-color: #fef3c7;
            color: #92400e;
        }
        
        .badge-outro {
            background-color: #e0e7ff;
            color: #3730a3;
        }
        
        .comment-animation {
            animation: slideIn 0.3s ease;
        }
        
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>
<body class="bg-gray-50 min-h-screen">
    <?php include(__DIR__ . '/../header.php'); ?>
    
    <main class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Breadcrumb -->
        <nav class="mb-6">
            <ol class="flex items-center space-x-2 text-sm text-gray-600">
                <li><a href="/unishare/index.php" class="hover:text-green-600">Início</a></li>
                <li><i class="fas fa-chevron-right text-gray-400"></i></li>
                <li><a href="/unishare/materiais/" class="hover:text-green-600">Materiais</a></li>
                <li><i class="fas fa-chevron-right text-gray-400"></i></li>
                <li class="font-medium text-gray-900"><?= htmlspecialchars($material['titulo']) ?></li>
            </ol>
        </nav>
        
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Conteúdo principal -->
            <div class="lg:col-span-2">
                <!-- Cabeçalho do material -->
                <div class="bg-white rounded-xl shadow-lg p-8 mb-8">
                    <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6">
                        <div class="flex-1">
                            <div class="flex items-center mb-4">
                                <span class="badge-tipo badge-<?= $material['tipo'] ?> mr-3">
                                    <i class="fas fa-<?= getIconByType($material['tipo']) ?> mr-1"></i>
                                    <?= ucfirst($material['tipo']) ?>
                                </span>
                                <a href="/unishare/cursos/detalhe.php?id=<?= $material['id_curso'] ?>" 
                                   class="text-sm text-green-600 hover:text-green-800 font-medium">
                                    <i class="fas fa-book mr-1"></i>
                                    <?= htmlspecialchars($material['curso_nome']) ?>
                                </a>
                            </div>
                            
                            <h1 class="text-3xl font-bold text-gray-900 mb-3">
                                <?= htmlspecialchars($material['titulo']) ?>
                            </h1>
                            
                            <div class="flex items-center text-gray-600 text-sm">
                                <i class="fas fa-user mr-2"></i>
                                <span class="mr-4"><?= htmlspecialchars($material['autor_nome']) ?></span>
                                <i class="fas fa-calendar-alt mr-2"></i>
                                <span>Partilhado em: <?= $material['data_formatada'] ?></span>
                            </div>
                        </div>
                        
                        <?php if ($material['ficheiro_url']): ?>
                        <div class="mt-4 md:mt-0">
                            <a href="<?= $material['ficheiro_url'] ?>" 
                               target="_blank"
                               class="px-6 py-3 bg-gradient-to-r from-green-600 to-green-800 text-white rounded-lg hover:from-green-700 hover:to-green-900 font-medium transition shadow-sm inline-flex items-center">
                                <i class="fas fa-download mr-2"></i> Download
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <?php if (!empty($material['descricao'])): ?>
                    <div class="mt-6 p-6 bg-gray-50 rounded-lg">
                        <h2 class="text-xl font-semibold text-gray-800 mb-4">
                            <i class="fas fa-info-circle text-blue-600 mr-2"></i>
                            Descrição
                        </h2>
                        <div class="prose max-w-none">
                            <p class="text-gray-700 leading-relaxed"><?= nl2br(htmlspecialchars($material['descricao'])) ?></p>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Pré-visualização do ficheiro -->
                    <?php if ($material['ficheiro_url'] && $material['tipo'] == 'documento'): ?>
                    <div class="mt-6">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">
                            <i class="fas fa-eye text-purple-600 mr-2"></i>
                            Pré-visualização
                        </h3>
                        <div class="border-2 border-gray-200 rounded-lg p-4">
                            <iframe src="<?= $material['ficheiro_url'] ?>" 
                                    class="w-full h-96 rounded"
                                    frameborder="0">
                            </iframe>
                            <p class="mt-2 text-sm text-gray-500 text-center">
                                Se não conseguir ver a pré-visualização, faça download do ficheiro.
                            </p>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- Comentários -->
                <div class="bg-white rounded-xl shadow-lg p-8">
                    <h2 class="text-2xl font-bold text-gray-900 mb-6">
                        <i class="fas fa-comments text-green-600 mr-2"></i>
                        Comentários
                        <span class="text-lg font-normal text-gray-600">(<?= count($comentarios) ?>)</span>
                    </h2>
                    
                    <!-- Formulário de comentário -->
                    <?php if (isset($_SESSION['user_id'])): ?>
                    <div class="mb-8 p-6 bg-green-50 rounded-lg border border-green-100">
                        <form method="POST" action="">
                            <label for="comentario" class="block text-sm font-medium text-gray-700 mb-3">
                                Adicionar comentário
                            </label>
                            <textarea id="comentario" 
                                      name="comentario" 
                                      rows="3"
                                      class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:border-green-500 focus:ring-2 focus:ring-green-200 transition"
                                      placeholder="Partilhe a sua opinião sobre este material..."
                                      required></textarea>
                            <?php if (isset($erro_comentario)): ?>
                                <p class="mt-2 text-sm text-red-600"><?= htmlspecialchars($erro_comentario) ?></p>
                            <?php endif; ?>
                            <div class="mt-4 flex justify-end">
                                <button type="submit" 
                                        class="px-6 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition font-medium">
                                    <i class="fas fa-paper-plane mr-2"></i> Publicar comentário
                                </button>
                            </div>
                        </form>
                    </div>
                    <?php else: ?>
                    <div class="mb-8 p-6 bg-blue-50 rounded-lg border border-blue-100">
                        <p class="text-blue-700 text-center">
                            <i class="fas fa-info-circle mr-2"></i>
                            <a href="/unishare/auth/login.php" class="font-medium hover:text-blue-900">
                                Entre na sua conta
                            </a> para adicionar comentários.
                        </p>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Lista de comentários -->
                    <div class="space-y-6">
                        <?php if (empty($comentarios)): ?>
                            <div class="text-center py-8">
                                <i class="fas fa-comment-slash text-gray-300 text-4xl mb-4"></i>
                                <p class="text-gray-500">Ainda não há comentários. Seja o primeiro a comentar!</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($comentarios as $comentario): ?>
                            <div class="comment-animation p-6 border border-gray-200 rounded-lg hover:border-green-200 transition">
                                <div class="flex items-start mb-4">
                                    <div class="flex-shrink-0">
                                        <div class="w-10 h-10 bg-green-100 rounded-full flex items-center justify-center">
                                            <i class="fas fa-user text-green-600"></i>
                                        </div>
                                    </div>
                                    <div class="ml-4 flex-1">
                                        <div class="flex justify-between items-center mb-2">
                                            <h4 class="font-medium text-gray-900"><?= htmlspecialchars($comentario['autor_nome']) ?></h4>
                                            <span class="text-xs text-gray-500"><?= $comentario['data_formatada'] ?></span>
                                        </div>
                                        <p class="text-gray-700 leading-relaxed"><?= nl2br(htmlspecialchars($comentario['texto'])) ?></p>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Sidebar -->
            <div class="space-y-6">
                <!-- Informações do material -->
                <div class="bg-white rounded-xl shadow-lg p-6">
                    <h3 class="font-semibold text-gray-800 mb-4 text-lg">
                        <i class="fas fa-info-circle text-purple-600 mr-2"></i>
                        Informações
                    </h3>
                    <div class="space-y-4">
                        <div>
                            <h4 class="font-medium text-gray-700 mb-1">ID do Material</h4>
                            <p class="text-sm text-gray-600">#<?= $material['id_material'] ?></p>
                        </div>
                        <div>
                            <h4 class="font-medium text-gray-700 mb-1">Curso</h4>
                            <a href="/unishare/cursos/detalhe.php?id=<?= $material['id_curso'] ?>" 
                               class="text-sm text-green-600 hover:text-green-800 font-medium inline-flex items-center">
                                <?= htmlspecialchars($material['curso_nome']) ?>
                                <i class="fas fa-external-link-alt ml-1 text-xs"></i>
                            </a>
                        </div>
                        <div>
                            <h4 class="font-medium text-gray-700 mb-1">Autor</h4>
                            <p class="text-sm text-gray-600"><?= htmlspecialchars($material['autor_nome']) ?></p>
                        </div>
                        <div>
                            <h4 class="font-medium text-gray-700 mb-1">Partilhar</h4>
                            <div class="flex space-x-2">
                                <button onclick="shareMaterial()" 
                                        class="flex-1 text-center px-3 py-2 bg-blue-50 text-blue-600 rounded hover:bg-blue-100 transition text-sm">
                                    <i class="fab fa-facebook mr-1"></i>
                                </button>
                                <button onclick="shareMaterial()" 
                                        class="flex-1 text-center px-3 py-2 bg-blue-400 text-white rounded hover:bg-blue-500 transition text-sm">
                                    <i class="fab fa-twitter mr-1"></i>
                                </button>
                                <button onclick="shareMaterial()" 
                                        class="flex-1 text-center px-3 py-2 bg-green-500 text-white rounded hover:bg-green-600 transition text-sm">
                                    <i class="fab fa-whatsapp mr-1"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Ações rápidas -->
                <div class="bg-white rounded-xl shadow-lg p-6">
                    <h3 class="font-semibold text-gray-800 mb-4 text-lg">
                        <i class="fas fa-bolt text-yellow-600 mr-2"></i>
                        Ações Rápidas
                    </h3>
                    <div class="space-y-3">
                        <a href="/unishare/materiais/?curso=<?= $material['id_curso'] ?>" 
                           class="block w-full text-center px-4 py-3 bg-blue-100 text-blue-700 rounded-lg hover:bg-blue-200 transition font-medium">
                            <i class="fas fa-book mr-2"></i> Ver mais deste curso
                        </a>
                        
                        <?php if (isset($_SESSION['user_id']) && ($_SESSION['user_id'] == $material['autor_id'] || $_SESSION['user_tipo'] == 'administrador')): ?>
                        <a href="/unishare/materiais/editar.php?id=<?= $material['id_material'] ?>" 
                           class="block w-full text-center px-4 py-3 bg-yellow-100 text-yellow-700 rounded-lg hover:bg-yellow-200 transition font-medium">
                            <i class="fas fa-edit mr-2"></i> Editar material
                        </a>
                        <?php endif; ?>
                        
                        <a href="/unishare/materiais/" 
                           class="block w-full text-center px-4 py-3 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition font-medium">
                            <i class="fas fa-arrow-left mr-2"></i> Voltar aos materiais
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </main>
    
    <?php include(__DIR__ . '/../footer.php'); ?>
    
    <script>
        function shareMaterial() {
            const materialTitle = "<?= addslashes($material['titulo']) ?>";
            const materialUrl = window.location.href;
            
            if (navigator.share) {
                navigator.share({
                    title: materialTitle,
                    text: 'Confira este material na UniShare: ' + materialTitle,
                    url: materialUrl
                });
            } else {
                // Fallback para copiar URL
                navigator.clipboard.writeText(materialUrl).then(() => {
                    alert('Link do material copiado para a área de transferência!');
                });
            }
        }
    </script>
</body>
</html>

<?php
function getIconByType($tipo) {
    switch ($tipo) {
        case 'documento': return 'file-pdf';
        case 'video': return 'video';
        case 'link': return 'link';
        case 'outro': return 'file-alt';
        default: return 'file';
    }
}
?>