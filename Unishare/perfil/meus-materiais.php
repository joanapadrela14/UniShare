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

// Parâmetros de pesquisa e filtro
$search = $_GET['search'] ?? '';
$tipo = $_GET['tipo'] ?? '';
$curso_id = isset($_GET['curso']) && is_numeric($_GET['curso']) ? (int)$_GET['curso'] : 0;
$ordenar = $_GET['ordenar'] ?? 'recentes';
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 12;
$offset = ($page - 1) * $limit;

// Construir query
$where = ["m.id_utilizador = ?"];
$params = [$user_id];

// Filtro por tipo
if (!empty($tipo) && in_array($tipo, ['documento', 'video', 'link', 'outro'])) {
    $where[] = "m.tipo = ?";
    $params[] = $tipo;
}

// Filtro por curso
if ($curso_id > 0) {
    $where[] = "m.id_curso = ?";
    $params[] = $curso_id;
}

// Filtro por pesquisa
if (!empty($search)) {
    $where[] = "(m.titulo LIKE ? OR m.descricao LIKE ? OR c.nome LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

// Ordenação
$order_by = '';
switch ($ordenar) {
    case 'antigos':
        $order_by = 'm.data_upload ASC';
        break;
    case 'titulo':
        $order_by = 'm.titulo ASC';
        break;
    case 'downloads':
        $order_by = 'total_downloads DESC';
        break;
    case 'avaliacoes':
        $order_by = 'media_avaliacoes DESC';
        break;
    default: // recentes
        $order_by = 'm.data_upload DESC';
        break;
}

$where_sql = implode(' AND ', $where);

// Contar total de materiais do utilizador
try {
    $count_sql = "SELECT COUNT(*) as total 
                  FROM materiais m
                  LEFT JOIN cursos c ON m.id_curso = c.id_curso
                  WHERE $where_sql";
    $stmt = $pdo->prepare($count_sql);
    $stmt->execute($params);
    $total_materiais = $stmt->fetch()['total'];
    $total_pages = ceil($total_materiais / $limit);
} catch (PDOException $e) {
    $total_materiais = 0;
    $total_pages = 1;
    error_log("Erro ao contar materiais: " . $e->getMessage());
}

// Buscar materiais do utilizador
try {
    $sql = "SELECT m.*, 
                   c.nome as curso_nome,
                   COUNT(DISTINCT d.id_download) as total_downloads,
                   COUNT(DISTINCT co.id_comentario) as total_comentarios,
                   AVG(a.classificacao) as media_avaliacoes,
                   COUNT(DISTINCT a.id_avaliacao) as total_avaliacoes
            FROM materiais m
            LEFT JOIN cursos c ON m.id_curso = c.id_curso
            LEFT JOIN downloads d ON m.id_material = d.id_material
            LEFT JOIN comentarios co ON m.id_material = co.id_material
            LEFT JOIN avaliacoes a ON m.id_material = a.id_material
            WHERE $where_sql
            GROUP BY m.id_material
            ORDER BY $order_by
            LIMIT ? OFFSET ?";

    $params_limit = $params;
    $params_limit[] = $limit;
    $params_limit[] = $offset;
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params_limit);
    $materiais = $stmt->fetchAll();
} catch (PDOException $e) {
    $materiais = [];
    error_log("Erro ao buscar materiais: " . $e->getMessage());
}

// Buscar cursos do utilizador para filtro
$cursos = [];
try {
    $sql_cursos = "SELECT DISTINCT c.id_curso, c.nome 
                   FROM cursos c
                   INNER JOIN materiais m ON c.id_curso = m.id_curso
                   WHERE m.id_utilizador = ?
                   ORDER BY c.nome";
    $stmt = $pdo->prepare($sql_cursos);
    $stmt->execute([$user_id]);
    $cursos = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Erro ao buscar cursos: " . $e->getMessage());
}

// Buscar estatísticas de tipos do utilizador
$estatisticas_tipos = [];
try {
    $sql_stats = "SELECT tipo, COUNT(*) as total 
                  FROM materiais 
                  WHERE id_utilizador = ? 
                  GROUP BY tipo";
    $stmt = $pdo->prepare($sql_stats);
    $stmt->execute([$user_id]);
    $estatisticas_tipos = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Erro ao buscar estatísticas: " . $e->getMessage());
}

// Buscar estatísticas gerais
$total_downloads = 0;
$total_comentarios = 0;
try {
    $sql_geral = "SELECT 
                   SUM(downloads.total_downloads) as total_downloads,
                   SUM(downloads.total_comentarios) as total_comentarios
                   FROM (
                       SELECT 
                           COUNT(DISTINCT d.id_download) as total_downloads,
                           COUNT(DISTINCT co.id_comentario) as total_comentarios
                       FROM materiais m
                       LEFT JOIN downloads d ON m.id_material = d.id_material
                       LEFT JOIN comentarios co ON m.id_material = co.id_material
                       WHERE m.id_utilizador = ?
                   ) as downloads";
    $stmt = $pdo->prepare($sql_geral);
    $stmt->execute([$user_id]);
    $result = $stmt->fetch();
    $total_downloads = $result['total_downloads'] ?? 0;
    $total_comentarios = $result['total_comentarios'] ?? 0;
} catch (PDOException $e) {
    error_log("Erro ao buscar estatísticas gerais: " . $e->getMessage());
}

$title = "Meus Materiais - UniShare";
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
            border: 1px solid #e5e7eb;
        }
        
        .material-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(5, 150, 105, 0.1);
            border-color: #059669;
        }
        
        .badge-tipo {
            display: inline-block;
            padding: 0.25rem 0.5rem;
            font-size: 0.75rem;
            font-weight: 600;
            border-radius: 9999px;
            text-transform: uppercase;
        }
        
        .badge-documento { background-color: #dbeafe; color: #1e40af; }
        .badge-video { background-color: #fee2e2; color: #991b1b; }
        .badge-link { background-color: #d1fae5; color: #065f46; }
        .badge-outro { background-color: #ede9fe; color: #5b21b6; }
        
        .filter-card {
            background: white;
            border-radius: 1rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            border: 1px solid #e5e7eb;
        }
        
        .stat-card {
            background: white;
            border-radius: 0.75rem;
            padding: 1.5rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            border: 1px solid #e5e7eb;
            transition: transform 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(5, 150, 105, 0.1);
        }
        
        .rating-stars-small {
            color: #fbbf24;
            font-size: 0.875rem;
        }
        
        .dropdown-action {
            position: absolute;
            right: 1rem;
            top: 1rem;
        }
        
        .dropdown-menu {
            display: none;
            position: absolute;
            background: white;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            border-radius: 0.5rem;
            min-width: 150px;
            z-index: 1000;
            right: 0;
        }
        
        .dropdown:hover .dropdown-menu {
            display: block;
        }
        
        .dropdown-item {
            display: block;
            padding: 0.75rem 1rem;
            color: #4b5563;
            text-decoration: none;
            transition: all 0.2s;
        }
        
        .dropdown-item:hover {
            background-color: #f0fdf4;
            color: #059669;
        }
        
        .dropdown-item.delete {
            color: #ef4444;
        }
        
        .dropdown-item.delete:hover {
            background-color: #fee2e2;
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
                <li class="font-medium text-green-600">Meus Materiais</li>
            </ol>
        </nav>
        
        <!-- Cabeçalho -->
        <div class="mb-8">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900">Meus Materiais</h1>
                    <p class="text-gray-600 mt-2">Gerencie os materiais que partilhou</p>
                </div>
                
                <a href="../materiais/upload.php" 
                   class="mt-4 md:mt-0 px-6 py-3 bg-gradient-to-r from-green-600 to-green-800 text-white rounded-lg hover:from-green-700 hover:to-green-900 font-medium transition shadow-sm inline-flex items-center">
                    <i class="fas fa-plus mr-2"></i> Adicionar Material
                </a>
            </div>
        </div>
        
        <!-- Estatísticas -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div class="stat-card">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center mr-4">
                        <i class="fas fa-file-alt text-green-600 text-xl"></i>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-gray-800">Total de Materiais</h3>
                        <p class="text-2xl font-bold text-gray-900"><?= $total_materiais ?></p>
                    </div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center mr-4">
                        <i class="fas fa-download text-blue-600 text-xl"></i>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-gray-800">Total de Downloads</h3>
                        <p class="text-2xl font-bold text-gray-900"><?= $total_downloads ?></p>
                    </div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center mr-4">
                        <i class="fas fa-comment text-purple-600 text-xl"></i>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-gray-800">Total de Comentários</h3>
                        <p class="text-2xl font-bold text-gray-900"><?= $total_comentarios ?></p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Filtros e Lista -->
        <div class="grid grid-cols-1 lg:grid-cols-4 gap-8">
            <!-- Filtros -->
            <div class="lg:col-span-1">
                <div class="filter-card p-6 sticky top-24">
                    <!-- Barra de pesquisa -->
                    <div class="mb-6">
                        <form method="GET" action="">
                            <div class="relative">
                                <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                                <input type="text" 
                                       name="search" 
                                       value="<?= htmlspecialchars($search) ?>"
                                       placeholder="Pesquisar..."
                                       class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent">
                            </div>
                            <input type="hidden" name="tipo" value="<?= $tipo ?>">
                            <input type="hidden" name="curso" value="<?= $curso_id ?>">
                            <input type="hidden" name="ordenar" value="<?= $ordenar ?>">
                        </form>
                    </div>
                    
                    <!-- Tipos -->
                    <div class="mb-6">
                        <h4 class="text-sm font-medium text-gray-700 mb-3">Tipo</h4>
                        <div class="space-y-2">
                            <a href="?tipo=<?= $tipo === 'documento' ? '' : 'documento' ?>&search=<?= urlencode($search) ?>&curso=<?= $curso_id ?>&ordenar=<?= $ordenar ?>"
                               class="flex items-center justify-between p-2 rounded-lg hover:bg-gray-50 <?= $tipo === 'documento' ? 'bg-green-50 text-green-700' : 'text-gray-600' ?>">
                                <div class="flex items-center">
                                    <i class="fas fa-file-pdf mr-2"></i>
                                    <span>Documentos</span>
                                </div>
                                <span class="text-xs bg-gray-200 rounded-full px-2 py-1">
                                    <?= array_reduce($estatisticas_tipos, function($carry, $item) {
                                        return $carry + ($item['tipo'] === 'documento' ? $item['total'] : 0);
                                    }, 0) ?>
                                </span>
                            </a>
                            
                            <a href="?tipo=<?= $tipo === 'video' ? '' : 'video' ?>&search=<?= urlencode($search) ?>&curso=<?= $curso_id ?>&ordenar=<?= $ordenar ?>"
                               class="flex items-center justify-between p-2 rounded-lg hover:bg-gray-50 <?= $tipo === 'video' ? 'bg-green-50 text-green-700' : 'text-gray-600' ?>">
                                <div class="flex items-center">
                                    <i class="fas fa-video mr-2"></i>
                                    <span>Vídeos</span>
                                </div>
                                <span class="text-xs bg-gray-200 rounded-full px-2 py-1">
                                    <?= array_reduce($estatisticas_tipos, function($carry, $item) {
                                        return $carry + ($item['tipo'] === 'video' ? $item['total'] : 0);
                                    }, 0) ?>
                                </span>
                            </a>
                            
                            <a href="?tipo=<?= $tipo === 'link' ? '' : 'link' ?>&search=<?= urlencode($search) ?>&curso=<?= $curso_id ?>&ordenar=<?= $ordenar ?>"
                               class="flex items-center justify-between p-2 rounded-lg hover:bg-gray-50 <?= $tipo === 'link' ? 'bg-green-50 text-green-700' : 'text-gray-600' ?>">
                                <div class="flex items-center">
                                    <i class="fas fa-link mr-2"></i>
                                    <span>Links</span>
                                </div>
                                <span class="text-xs bg-gray-200 rounded-full px-2 py-1">
                                    <?= array_reduce($estatisticas_tipos, function($carry, $item) {
                                        return $carry + ($item['tipo'] === 'link' ? $item['total'] : 0);
                                    }, 0) ?>
                                </span>
                            </a>
                            
                            <a href="?tipo=<?= $tipo === 'outro' ? '' : 'outro' ?>&search=<?= urlencode($search) ?>&curso=<?= $curso_id ?>&ordenar=<?= $ordenar ?>"
                               class="flex items-center justify-between p-2 rounded-lg hover:bg-gray-50 <?= $tipo === 'outro' ? 'bg-green-50 text-green-700' : 'text-gray-600' ?>">
                                <div class="flex items-center">
                                    <i class="fas fa-file-alt mr-2"></i>
                                    <span>Outros</span>
                                </div>
                                <span class="text-xs bg-gray-200 rounded-full px-2 py-1">
                                    <?= array_reduce($estatisticas_tipos, function($carry, $item) {
                                        return $carry + ($item['tipo'] === 'outro' ? $item['total'] : 0);
                                    }, 0) ?>
                                </span>
                            </a>
                        </div>
                    </div>
                    
                    <!-- Cursos -->
                    <div class="mb-6">
                        <h4 class="text-sm font-medium text-gray-700 mb-3">Cursos</h4>
                        <div class="space-y-2 max-h-48 overflow-y-auto pr-2">
                            <a href="?curso=&search=<?= urlencode($search) ?>&tipo=<?= $tipo ?>&ordenar=<?= $ordenar ?>"
                               class="block p-2 rounded-lg hover:bg-gray-50 <?= !$curso_id ? 'bg-green-50 text-green-700' : 'text-gray-600' ?>">
                                Todos os cursos
                            </a>
                            <?php foreach ($cursos as $curso): ?>
                            <a href="?curso=<?= $curso['id_curso'] ?>&search=<?= urlencode($search) ?>&tipo=<?= $tipo ?>&ordenar=<?= $ordenar ?>"
                               class="block p-2 rounded-lg hover:bg-gray-50 <?= $curso_id == $curso['id_curso'] ? 'bg-green-50 text-green-700' : 'text-gray-600' ?>">
                                <?= htmlspecialchars($curso['nome']) ?>
                            </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <!-- Ordenação -->
                    <div class="mb-6">
                        <h4 class="text-sm font-medium text-gray-700 mb-3">Ordenar por</h4>
                        <div class="space-y-2">
                            <a href="?ordenar=recentes&search=<?= urlencode($search) ?>&tipo=<?= $tipo ?>&curso=<?= $curso_id ?>"
                               class="block p-2 rounded-lg hover:bg-gray-50 <?= $ordenar === 'recentes' ? 'bg-green-50 text-green-700' : 'text-gray-600' ?>">
                                Mais recentes
                            </a>
                            <a href="?ordenar=antigos&search=<?= urlencode($search) ?>&tipo=<?= $tipo ?>&curso=<?= $curso_id ?>"
                               class="block p-2 rounded-lg hover:bg-gray-50 <?= $ordenar === 'antigos' ? 'bg-green-50 text-green-700' : 'text-gray-600' ?>">
                                Mais antigos
                            </a>
                            <a href="?ordenar=titulo&search=<?= urlencode($search) ?>&tipo=<?= $tipo ?>&curso=<?= $curso_id ?>"
                               class="block p-2 rounded-lg hover:bg-gray-50 <?= $ordenar === 'titulo' ? 'bg-green-50 text-green-700' : 'text-gray-600' ?>">
                                Título (A-Z)
                            </a>
                            <a href="?ordenar=downloads&search=<?= urlencode($search) ?>&tipo=<?= $tipo ?>&curso=<?= $curso_id ?>"
                               class="block p-2 rounded-lg hover:bg-gray-50 <?= $ordenar === 'downloads' ? 'bg-green-50 text-green-700' : 'text-gray-600' ?>">
                                Mais downloads
                            </a>
                            <a href="?ordenar=avaliacoes&search=<?= urlencode($search) ?>&tipo=<?= $tipo ?>&curso=<?= $curso_id ?>"
                               class="block p-2 rounded-lg hover:bg-gray-50 <?= $ordenar === 'avaliacoes' ? 'bg-green-50 text-green-700' : 'text-gray-600' ?>">
                                Melhor avaliados
                            </a>
                        </div>
                    </div>
                    
                    <!-- Limpar filtros -->
                    <?php if (!empty($search) || !empty($tipo) || $curso_id > 0): ?>
                    <div class="mt-6 pt-6 border-t border-gray-200">
                        <a href="meus-materiais.php" 
                           class="w-full text-center px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition font-medium">
                            <i class="fas fa-times mr-2"></i> Limpar Filtros
                        </a>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Lista de materiais -->
            <div class="lg:col-span-3">
                <div class="flex items-center justify-between mb-6">
                    <div>
                        <h2 class="text-xl font-semibold text-gray-800">
                            <?php if (!empty($search)): ?>
                                Resultados para "<?= htmlspecialchars($search) ?>"
                            <?php else: ?>
                                Meus Materiais
                            <?php endif; ?>
                        </h2>
                        <p class="text-sm text-gray-500">
                            <?= $total_materiais ?> material(ais) encontrado(s)
                        </p>
                    </div>
                </div>
                
                <?php if (empty($materiais)): ?>
                    <div class="bg-white rounded-xl shadow p-8 text-center">
                        <?php if (!empty($search) || !empty($tipo) || $curso_id > 0): ?>
                            <i class="fas fa-search text-gray-300 text-5xl mb-4"></i>
                            <h3 class="text-lg font-semibold text-gray-700 mb-2">Nenhum material encontrado</h3>
                            <p class="text-gray-500 mb-4">
                                Não foram encontrados materiais com os filtros atuais.
                            </p>
                            <a href="meus-materiais.php" 
                               class="inline-flex items-center text-green-600 hover:text-green-800">
                                <i class="fas fa-times mr-2"></i> Limpar filtros
                            </a>
                        <?php else: ?>
                            <i class="fas fa-file-upload text-gray-300 text-5xl mb-4"></i>
                            <h3 class="text-lg font-semibold text-gray-700 mb-2">Ainda não tem materiais</h3>
                            <p class="text-gray-500 mb-4">
                                Comece por partilhar o seu primeiro material com a comunidade!
                            </p>
                            <a href="../materiais/upload.php" 
                               class="inline-flex items-center px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition">
                                <i class="fas fa-plus mr-2"></i> Adicionar Primeiro Material
                            </a>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <?php foreach ($materiais as $material): 
                            $badge_class = 'badge-' . $material['tipo'];
                            $descricao_curta = mb_strimwidth($material['descricao'], 0, 100, '...');
                        ?>
                        <div class="material-card bg-white rounded-xl p-6 relative">
                            <!-- Dropdown de ações -->
                            <div class="dropdown-action dropdown">
                                <button class="text-gray-400 hover:text-gray-600">
                                    <i class="fas fa-ellipsis-v"></i>
                                </button>
                                <div class="dropdown-menu">
                                    <a href="../materiais/detalhe.php?id=<?= $material['id_material'] ?>" 
                                       class="dropdown-item">
                                        <i class="fas fa-eye mr-2"></i> Visualizar
                                    </a>
                                    <a href="../materiais/editar.php?id=<?= $material['id_material'] ?>" 
                                       class="dropdown-item">
                                        <i class="fas fa-edit mr-2"></i> Editar
                                    </a>
                                    <a href="#" 
                                       onclick="confirmDelete(<?= $material['id_material'] ?>, '<?= htmlspecialchars(addslashes($material['titulo'])) ?>')"
                                       class="dropdown-item delete">
                                        <i class="fas fa-trash mr-2"></i> Eliminar
                                    </a>
                                </div>
                            </div>
                            
                            <div class="mb-4">
                                <span class="<?= $badge_class ?> badge-tipo mb-2">
                                    <?= ucfirst($material['tipo']) ?>
                                </span>
                                <h3 class="font-bold text-lg text-gray-900 mb-2">
                                    <a href="../materiais/detalhe.php?id=<?= $material['id_material'] ?>" 
                                       class="hover:text-green-600 transition">
                                        <?= htmlspecialchars($material['titulo']) ?>
                                    </a>
                                </h3>
                                <div class="flex items-center text-sm text-gray-500 mb-2">
                                    <i class="fas fa-book mr-1"></i>
                                    <a href="../cursos/detalhe.php?id=<?= $material['id_curso'] ?>" 
                                       class="hover:text-green-600">
                                        <?= htmlspecialchars($material['curso_nome']) ?>
                                    </a>
                                </div>
                            </div>
                            
                            <p class="text-gray-600 mb-4 text-sm"><?= htmlspecialchars($descricao_curta) ?></p>
                            
                            <div class="flex justify-between items-center pt-4 border-t border-gray-100">
                                <div class="flex items-center space-x-4 text-sm text-gray-500">
                                    <span class="flex items-center">
                                        <i class="fas fa-download mr-1"></i>
                                        <?= $material['total_downloads'] ?? 0 ?>
                                    </span>
                                    <span class="flex items-center">
                                        <i class="fas fa-comment mr-1"></i>
                                        <?= $material['total_comentarios'] ?? 0 ?>
                                    </span>
                                    <?php if ($material['media_avaliacoes']): ?>
                                    <span class="flex items-center">
                                        <div class="rating-stars-small mr-1">
                                            <i class="fas fa-star"></i>
                                        </div>
                                        <?= number_format($material['media_avaliacoes'], 1) ?>
                                    </span>
                                    <?php endif; ?>
                                </div>
                                <span class="text-sm text-gray-500">
                                    <?= date('d/m/Y', strtotime($material['data_upload'])) ?>
                                </span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <!-- Paginação -->
                    <?php if ($total_pages > 1): ?>
                    <div class="mt-8 flex justify-center">
                        <nav class="flex items-center space-x-2">
                            <?php if ($page > 1): ?>
                            <a href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>&tipo=<?= $tipo ?>&curso=<?= $curso_id ?>&ordenar=<?= $ordenar ?>" 
                               class="pagination-link">
                                <i class="fas fa-chevron-left mr-1"></i> Anterior
                            </a>
                            <?php endif; ?>
                            
                            <?php 
                            $start_page = max(1, $page - 2);
                            $end_page = min($total_pages, $page + 2);
                            
                            if ($start_page > 1): ?>
                            <a href="?page=1&search=<?= urlencode($search) ?>&tipo=<?= $tipo ?>&curso=<?= $curso_id ?>&ordenar=<?= $ordenar ?>" 
                               class="pagination-link">
                                1
                            </a>
                            <?php if ($start_page > 2): ?>
                            <span class="pagination-link">...</span>
                            <?php endif; ?>
                            <?php endif; ?>
                            
                            <?php for ($i = $start_page; $i <= $end_page; $i++): ?>
                            <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&tipo=<?= $tipo ?>&curso=<?= $curso_id ?>&ordenar=<?= $ordenar ?>" 
                               class="pagination-link <?= $i == $page ? 'active' : '' ?>">
                                <?= $i ?>
                            </a>
                            <?php endfor; ?>
                            
                            <?php if ($end_page < $total_pages): ?>
                            <?php if ($end_page < $total_pages - 1): ?>
                            <span class="pagination-link">...</span>
                            <?php endif; ?>
                            <a href="?page=<?= $total_pages ?>&search=<?= urlencode($search) ?>&tipo=<?= $tipo ?>&curso=<?= $curso_id ?>&ordenar=<?= $ordenar ?>" 
                               class="pagination-link">
                                <?= $total_pages ?>
                            </a>
                            <?php endif; ?>
                            
                            <?php if ($page < $total_pages): ?>
                            <a href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>&tipo=<?= $tipo ?>&curso=<?= $curso_id ?>&ordenar=<?= $ordenar ?>" 
                               class="pagination-link">
                                Próximo <i class="fas fa-chevron-right ml-1"></i>
                            </a>
                            <?php endif; ?>
                        </nav>
                    </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </main>
    
    <?php include(__DIR__ . '/../footer.php'); ?>
    
    <script>
        // Confirmar eliminação de material
        function confirmDelete(materialId, materialTitle) {
            if (confirm(`Tem a certeza que deseja eliminar o material "${materialTitle}"?\n\nEsta ação não pode ser desfeita.`)) {
                // Aqui faria uma requisição AJAX para eliminar o material
                fetch('../materiais/delete.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        id: materialId
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Material eliminado com sucesso!');
                        location.reload();
                    } else {
                        alert('Erro: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Erro ao eliminar material.');
                });
            }
        }
        
        // Pesquisa em tempo real com debounce
        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.querySelector('input[name="search"]');
            let searchTimeout;
            
            searchInput.addEventListener('input', function() {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(function() {
                    if (searchInput.value.length >= 3 || searchInput.value.length === 0) {
                        searchInput.closest('form').submit();
                    }
                }, 500);
            });
            
            // Animar cards ao carregar
            const cards = document.querySelectorAll('.material-card');
            cards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                
                setTimeout(() => {
                    card.style.transition = 'opacity 0.5s, transform 0.5s';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 100);
            });
        });
    </script>
</body>
</html>