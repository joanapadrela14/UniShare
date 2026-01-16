<?php
// materiais/index.php
session_start();
require_once __DIR__ . '/../includes/db.php';

$title = "Materiais - UniShare";

// Parâmetros de pesquisa e filtro
$search = $_GET['search'] ?? '';
$curso_id = $_GET['curso'] ?? '';
$tipo = $_GET['tipo'] ?? '';

// Obter cursos para filtro
try {
    $stmt_cursos = $pdo->prepare("SELECT id_curso, nome FROM cursos ORDER BY nome ASC");
    $stmt_cursos->execute();
    $cursos = $stmt_cursos->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $cursos = [];
}

// Construir query
$where = "1=1";
$params = [];

if (!empty($search)) {
    $where .= " AND (m.titulo LIKE ? OR m.descricao LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
}

if (!empty($curso_id)) {
    $where .= " AND m.id_curso = ?";
    $params[] = $curso_id;
}

if (!empty($tipo)) {
    $where .= " AND m.tipo = ?";
    $params[] = $tipo;
}

try {
    $sql = "
        SELECT m.*, 
               c.nome as curso_nome,
               u.nome as autor_nome,
               DATE_FORMAT(m.data_upload, '%d/%m/%Y %H:%i') as data_formatada
        FROM materiais m
        JOIN cursos c ON m.id_curso = c.id_curso
        JOIN utilizadores u ON m.id_utilizador = u.id_utilizador
        WHERE $where
        ORDER BY m.data_upload DESC
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $materiais = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    error_log("Erro ao buscar materiais: " . $e->getMessage());
    $materiais = [];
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
    <style>
        .material-card {
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }
        
        .material-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            border-color: #10b981;
        }
        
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
    </style>
</head>
<body class="bg-gray-50 min-h-screen">
    <?php include(__DIR__ . '/../header.php'); ?>
    
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Cabeçalho -->
        <div class="mb-8">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900 mb-2">Materiais Académicos</h1>
                    <p class="text-gray-600">Explore materiais de estudo partilhados pela comunidade</p>
                </div>
                
                <?php if (isset($_SESSION['user_id'])): ?>
                <a href="upload.php" 
                   class="mt-4 md:mt-0 px-6 py-3 bg-gradient-to-r from-green-600 to-green-800 text-white rounded-lg hover:from-green-700 hover:to-green-900 font-medium transition shadow-sm inline-flex items-center">
                    <i class="fas fa-plus-circle mr-2"></i> Partilhar Material
                </a>
                <?php endif; ?>
            </div>
            
            <!-- Filtros e pesquisa -->
            <div class="bg-white rounded-xl shadow p-6 mb-6">
                <form method="GET" action="" class="space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <!-- Pesquisa -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-search mr-2 text-gray-400"></i>
                                Pesquisar
                            </label>
                            <input type="text" 
                                   name="search" 
                                   value="<?= htmlspecialchars($search) ?>"
                                   placeholder="Pesquisar materiais..."
                                   class="w-full px-4 py-2 border-2 border-gray-200 rounded-lg focus:border-green-500 focus:ring-2 focus:ring-green-200 transition">
                        </div>
                        
                        <!-- Filtro por curso -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-book mr-2 text-gray-400"></i>
                                Curso
                            </label>
                            <select name="curso" 
                                    class="w-full px-4 py-2 border-2 border-gray-200 rounded-lg focus:border-green-500 focus:ring-2 focus:ring-green-200 transition">
                                <option value="">Todos os cursos</option>
                                <?php foreach ($cursos as $curso): ?>
                                    <option value="<?= $curso['id_curso'] ?>" 
                                        <?= $curso_id == $curso['id_curso'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($curso['nome']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <!-- Filtro por tipo -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-filter mr-2 text-gray-400"></i>
                                Tipo
                            </label>
                            <select name="tipo" 
                                    class="w-full px-4 py-2 border-2 border-gray-200 rounded-lg focus:border-green-500 focus:ring-2 focus:ring-green-200 transition">
                                <option value="">Todos os tipos</option>
                                <option value="documento" <?= $tipo == 'documento' ? 'selected' : '' ?>>Documento</option>
                                <option value="video" <?= $tipo == 'video' ? 'selected' : '' ?>>Vídeo</option>
                                <option value="link" <?= $tipo == 'link' ? 'selected' : '' ?>>Link</option>
                                <option value="outro" <?= $tipo == 'outro' ? 'selected' : '' ?>>Outro</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="flex justify-between items-center pt-4 border-t border-gray-200">
                        <button type="submit" 
                                class="px-6 py-2 bg-gradient-to-r from-green-600 to-green-800 text-white rounded-lg hover:from-green-700 hover:to-green-900 font-medium transition shadow-md inline-flex items-center">
                            <i class="fas fa-filter mr-2"></i> Aplicar Filtros
                        </button>
                        
                        <?php if (!empty($search) || !empty($curso_id) || !empty($tipo)): ?>
                        <a href="index.php" 
                           class="px-6 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition font-medium inline-flex items-center">
                            <i class="fas fa-times mr-2"></i> Limpar Filtros
                        </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Lista de materiais -->
        <?php if (empty($materiais)): ?>
            <div class="text-center py-16 bg-white rounded-xl shadow">
                <i class="fas fa-file-alt text-gray-300 text-6xl mb-6"></i>
                <h2 class="text-2xl font-semibold text-gray-700 mb-4">
                    <?php if (!empty($search) || !empty($curso_id) || !empty($tipo)): ?>
                        Nenhum material encontrado
                    <?php else: ?>
                        Nenhum material disponível
                    <?php endif; ?>
                </h2>
                <p class="text-gray-500 max-w-md mx-auto mb-8">
                    <?php if (!empty($search) || !empty($curso_id) || !empty($tipo)): ?>
                        Não encontramos materiais correspondentes aos seus filtros. Tente alterar os critérios.
                    <?php else: ?>
                        Ainda não há materiais partilhados na plataforma. Seja o primeiro a partilhar!
                    <?php endif; ?>
                </p>
                <div class="space-y-4">
                    <?php if (!empty($search) || !empty($curso_id) || !empty($tipo)): ?>
                    <a href="index.php" 
                       class="inline-flex items-center px-6 py-3 bg-green-600 text-white rounded-lg hover:bg-green-700 transition font-medium">
                        <i class="fas fa-arrow-left mr-2"></i> Ver todos os materiais
                    </a>
                    <?php endif; ?>
                    
                    <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="upload.php" 
                       class="inline-flex items-center px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition font-medium ml-4">
                        <i class="fas fa-plus-circle mr-2"></i> Partilhar primeiro material
                    </a>
                    <?php else: ?>
                    <a href="/unishare/auth/login.php" 
                       class="inline-flex items-center px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition font-medium">
                        <i class="fas fa-sign-in-alt mr-2"></i> Entre para partilhar
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="mb-6 flex justify-between items-center">
                <h2 class="text-xl font-semibold text-gray-800">
                    <?= count($materiais) ?> material(is) encontrado(s)
                </h2>
                <div class="text-sm text-gray-500">
                    Ordenados por: <span class="font-medium">Mais recentes</span>
                </div>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($materiais as $material): ?>
                <div class="material-card bg-white rounded-xl shadow-lg overflow-hidden">
                    <div class="p-6">
                        <!-- Cabeçalho -->
                        <div class="flex justify-between items-start mb-4">
                            <div class="flex-1">
                                <span class="badge-tipo badge-<?= $material['tipo'] ?> mb-2">
                                    <i class="fas fa-<?= getIconByType($material['tipo']) ?> mr-1"></i>
                                    <?= ucfirst($material['tipo']) ?>
                                </span>
                                <h3 class="text-lg font-bold text-gray-900 mb-1 leading-tight">
                                    <?= htmlspecialchars($material['titulo']) ?>
                                </h3>
                                <div class="text-xs text-gray-500">
                                    <i class="fas fa-book mr-1"></i>
                                    <?= htmlspecialchars($material['curso_nome']) ?>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Descrição -->
                        <?php if (!empty($material['descricao'])): ?>
                        <p class="text-gray-600 mb-4 line-clamp-2 text-sm leading-relaxed">
                            <?= htmlspecialchars($material['descricao']) ?>
                        </p>
                        <?php endif; ?>
                        
                        <!-- Metadados -->
                        <div class="space-y-2 text-sm text-gray-500">
                            <div class="flex items-center">
                                <i class="fas fa-user mr-2"></i>
                                <span><?= htmlspecialchars($material['autor_nome']) ?></span>
                            </div>
                            <div class="flex items-center">
                                <i class="fas fa-calendar mr-2"></i>
                                <span><?= $material['data_formatada'] ?></span>
                            </div>
                        </div>
                        
                        <!-- Ações -->
                        <div class="flex justify-between items-center pt-4 mt-4 border-t border-gray-100">
                            <a href="visualizar.php?id=<?= $material['id_material'] ?>" 
                               class="inline-flex items-center text-green-600 hover:text-green-800 font-medium group">
                                Ver material
                                <i class="fas fa-arrow-right ml-2 group-hover:translate-x-1 transition-transform"></i>
                            </a>
                            
                            <?php if ($material['ficheiro_url']): ?>
                            <a href="<?= $material['ficheiro_url'] ?>" 
                               target="_blank"
                               class="text-blue-600 hover:text-blue-800 text-sm">
                                <i class="fas fa-download mr-1"></i>
                                Download
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>
    
    <?php include(__DIR__ . '/../footer.php'); ?>
    
    <script>
        // Animar entrada dos cards
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.material-card');
            cards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                
                setTimeout(() => {
                    card.style.transition = 'opacity 0.5s, transform 0.5s, border-color 0.3s';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 100);
            });
        });
    </script>
</body>
</html>

<?php
// Função auxiliar para obter ícone baseado no tipo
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