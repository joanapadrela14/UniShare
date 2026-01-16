<?php
// cursos-admin.php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth-check.php';

// Verificar se é administrador
if (!is_admin()) {
    header("Location: /unishare/index.php?error=Acesso não autorizado");
    exit();
}

$user_id = $_SESSION['user_id'];
$title = "Gerir Cursos - UniShare";

// Parâmetros de pesquisa e filtro
$search = $_GET['search'] ?? '';
$faculdade = $_GET['faculdade'] ?? '';
$ordenar = $_GET['ordenar'] ?? 'recentes';
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 15;
$offset = ($page - 1) * $limit;

// Construir query
$where = ['1 = 1'];
$params = [];

// Filtro por faculdade
if (!empty($faculdade)) {
    $where[] = "c.faculdade = ?";
    $params[] = $faculdade;
}

// Filtro por pesquisa
if (!empty($search)) {
    $where[] = "(c.nome LIKE ? OR c.descricao LIKE ? OR c.faculdade LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

// Ordenação
$order_by = '';
switch ($ordenar) {
    case 'antigos':
        $order_by = 'c.data_criacao ASC';
        break;
    case 'nome':
        $order_by = 'c.nome ASC';
        break;
    case 'materiais':
        $order_by = 'total_materiais DESC';
        break;
    default: // recentes
        $order_by = 'c.data_criacao DESC';
        break;
}

$where_sql = implode(' AND ', $where);

// Contar total de cursos
try {
    $count_sql = "SELECT COUNT(*) as total 
                  FROM cursos c
                  WHERE $where_sql";
    $stmt = $pdo->prepare($count_sql);
    $stmt->execute($params);
    $total_cursos = $stmt->fetch()['total'];
    $total_pages = ceil($total_cursos / $limit);
} catch (PDOException $e) {
    $total_cursos = 0;
    $total_pages = 1;
    error_log("Erro ao contar cursos: " . $e->getMessage());
}

// Buscar cursos
try {
    $sql = "SELECT c.*,
                   COUNT(DISTINCT m.id_material) as total_materiais,
                   COUNT(DISTINCT pc.id_professor) as total_professores,
                   COUNT(DISTINCT uc.id_utilizador) as total_estudantes,
                   u.nome as criador_nome
            FROM cursos c
            LEFT JOIN materiais m ON c.id_curso = m.id_curso
            LEFT JOIN professores_cursos pc ON c.id_curso = pc.id_curso
            LEFT JOIN utilizadores_cursos uc ON c.id_curso = uc.id_curso
            LEFT JOIN utilizadores u ON c.criado_por = u.id_utilizador
            WHERE $where_sql
            GROUP BY c.id_curso
            ORDER BY $order_by
            LIMIT ? OFFSET ?";

    $params_limit = $params;
    $params_limit[] = $limit;
    $params_limit[] = $offset;
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params_limit);
    $cursos = $stmt->fetchAll();
} catch (PDOException $e) {
    $cursos = [];
    error_log("Erro ao buscar cursos: " . $e->getMessage());
}

// Buscar estatísticas de faculdades
$faculdades = [];
try {
    $sql_faculdades = "SELECT DISTINCT faculdade FROM cursos WHERE faculdade IS NOT NULL ORDER BY faculdade";
    $stmt = $pdo->query($sql_faculdades);
    $faculdades = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    error_log("Erro ao buscar faculdades: " . $e->getMessage());
}

// Processar ações
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['acao'])) {
    $acao = $_POST['acao'];
    $curso_id = (int)($_POST['id'] ?? 0);
    
    if ($curso_id > 0) {
        try {
            if ($acao === 'eliminar') {
                // Primeiro verificar se existem materiais dependentes
                $sql_check = "SELECT COUNT(*) as count FROM materiais WHERE id_curso = ?";
                $stmt_check = $pdo->prepare($sql_check);
                $stmt_check->execute([$curso_id]);
                $count = $stmt_check->fetch()['count'];
                
                if ($count > 0) {
                    $_SESSION['error'] = "Não é possível eliminar o curso porque existem materiais associados. Elimine os materiais primeiro.";
                    header("Location: cursos-admin.php");
                    exit();
                }
                
                // Eliminar associações primeiro
                $sql_delete_assoc1 = "DELETE FROM professores_cursos WHERE id_curso = ?";
                $stmt_assoc1 = $pdo->prepare($sql_delete_assoc1);
                $stmt_assoc1->execute([$curso_id]);
                
                $sql_delete_assoc2 = "DELETE FROM utilizadores_cursos WHERE id_curso = ?";
                $stmt_assoc2 = $pdo->prepare($sql_delete_assoc2);
                $stmt_assoc2->execute([$curso_id]);
                
                // Eliminar curso
                $sql_delete = "DELETE FROM cursos WHERE id_curso = ?";
                $stmt_delete = $pdo->prepare($sql_delete);
                $stmt_delete->execute([$curso_id]);
                
                // Registrar log
                $sql_log = "INSERT INTO logs_admin (id_admin, acao, data_acao) VALUES (?, ?, NOW())";
                $stmt_log = $pdo->prepare($sql_log);
                $stmt_log->execute([$user_id, "Eliminou curso ID: $curso_id"]);
                
                $_SESSION['success'] = "Curso eliminado com sucesso";
                header("Location: cursos-admin.php");
                exit();
                
            } elseif ($acao === 'criar' || $acao === 'editar') {
                $nome = trim($_POST['nome'] ?? '');
                $descricao = trim($_POST['descricao'] ?? '');
                $faculdade = trim($_POST['faculdade'] ?? '');
                $semestres = (int)($_POST['semestres'] ?? 1);
                $ativo = isset($_POST['ativo']) ? 1 : 0;
                
                // Validações
                if (empty($nome)) {
                    $_SESSION['error'] = "O nome do curso é obrigatório";
                    header("Location: cursos-admin.php?action=" . ($acao === 'criar' ? 'create' : 'edit&id=' . $curso_id));
                    exit();
                }
                
                if ($acao === 'criar') {
                    $sql = "INSERT INTO cursos (nome, descricao, faculdade, semestres, ativo, criado_por, data_criacao) 
                            VALUES (?, ?, ?, ?, ?, ?, NOW())";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([$nome, $descricao, $faculdade, $semestres, $ativo, $user_id]);
                    
                    $curso_id = $pdo->lastInsertId();
                    $log_acao = "Criou curso ID: $curso_id";
                    
                } else {
                    $sql = "UPDATE cursos SET nome = ?, descricao = ?, faculdade = ?, semestres = ?, ativo = ? 
                            WHERE id_curso = ?";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([$nome, $descricao, $faculdade, $semestres, $ativo, $curso_id]);
                    
                    $log_acao = "Editou curso ID: $curso_id";
                }
                
                // Registrar log
                $sql_log = "INSERT INTO logs_admin (id_admin, acao, data_acao) VALUES (?, ?, NOW())";
                $stmt_log = $pdo->prepare($sql_log);
                $stmt_log->execute([$user_id, $log_acao]);
                
                $_SESSION['success'] = "Curso " . ($acao === 'criar' ? 'criado' : 'atualizado') . " com sucesso";
                header("Location: cursos-admin.php");
                exit();
            }
        } catch (PDOException $e) {
            error_log("Erro ao processar ação: " . $e->getMessage());
            $_SESSION['error'] = "Erro ao processar ação: " . $e->getMessage();
            header("Location: cursos-admin.php");
            exit();
        }
    }
}

// Buscar curso específico para edição
$curso_editar = null;
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $curso_id = (int)$_GET['id'];
    try {
        $sql = "SELECT * FROM cursos WHERE id_curso = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$curso_id]);
        $curso_editar = $stmt->fetch();
        
        if (!$curso_editar) {
            $_SESSION['error'] = "Curso não encontrado";
            header("Location: cursos-admin.php");
            exit();
        }
    } catch (PDOException $e) {
        error_log("Erro ao buscar curso: " . $e->getMessage());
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
    <style>
        .admin-card {
            background: white;
            border-radius: 1rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            border: 1px solid #e5e7eb;
        }
        
        .curso-card {
            transition: all 0.3s ease;
            border: 1px solid #e5e7eb;
        }
        
        .curso-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(124, 58, 237, 0.1);
        }
        
        .badge-status {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            font-size: 0.75rem;
            font-weight: 600;
            border-radius: 9999px;
            text-transform: uppercase;
        }
        
        .badge-ativo { background-color: #d1fae5; color: #065f46; }
        .badge-inativo { background-color: #fee2e2; color: #991b1b; }
        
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
            min-width: 200px;
            z-index: 1000;
            right: 0;
        }
        
        .dropdown:hover .dropdown-menu {
            display: block;
        }
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 9999;
            align-items: center;
            justify-content: center;
        }
        
        .modal.active {
            display: flex;
        }
    </style>
</head>
<body class="bg-gray-50 min-h-screen">
    <?php include(__DIR__ . '/../header.php'); ?>
    
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Breadcrumb -->
        <nav class="mb-6">
            <ol class="flex items-center space-x-2 text-sm text-gray-600">
                <li><a href="/unishare/index.php" class="hover:text-green-600">Início</a></li>
                <li><i class="fas fa-chevron-right text-gray-400"></i></li>
                <li><a href="painel-admin.php" class="hover:text-purple-600">Administração</a></li>
                <li><i class="fas fa-chevron-right text-gray-400"></i></li>
                <li class="font-medium text-purple-600">Gerir Cursos</li>
            </ol>
        </nav>
        
        <!-- Cabeçalho -->
        <div class="mb-8">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900">Gerir Cursos</h1>
                    <p class="text-gray-600 mt-2">Gerencie todos os cursos da plataforma</p>
                </div>
                
                <button onclick="openCreateModal()" 
                        class="mt-4 md:mt-0 px-6 py-3 bg-gradient-to-r from-green-600 to-green-800 text-white rounded-lg hover:from-green-700 hover:to-green-900 font-medium transition shadow-sm inline-flex items-center">
                    <i class="fas fa-plus-circle mr-2"></i> Novo Curso
                </button>
            </div>
            
            <!-- Barra de pesquisa -->
            <div class="admin-card p-6 mb-6">
                <form method="GET" action="" class="flex flex-col lg:flex-row gap-4">
                    <div class="flex-grow">
                        <div class="relative">
                            <i class="fas fa-search absolute left-4 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                            <input type="text" 
                                   name="search" 
                                   value="<?= htmlspecialchars($search) ?>"
                                   placeholder="Pesquisar por nome, descrição, faculdade..."
                                   class="w-full pl-12 pr-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent">
                        </div>
                    </div>
                    
                    <div class="flex flex-col sm:flex-row gap-4">
                        <select name="faculdade" class="border border-gray-300 rounded-lg px-4 py-3 focus:ring-2 focus:ring-purple-500 focus:border-transparent">
                            <option value="">Todas as faculdades</option>
                            <?php foreach ($faculdades as $fac): ?>
                                <option value="<?= htmlspecialchars($fac) ?>" <?= $faculdade === $fac ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($fac) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        
                        <select name="ordenar" class="border border-gray-300 rounded-lg px-4 py-3 focus:ring-2 focus:ring-purple-500 focus:border-transparent">
                            <option value="recentes" <?= $ordenar === 'recentes' ? 'selected' : '' ?>>Mais recentes</option>
                            <option value="antigos" <?= $ordenar === 'antigos' ? 'selected' : '' ?>>Mais antigos</option>
                            <option value="nome" <?= $ordenar === 'nome' ? 'selected' : '' ?>>Nome (A-Z)</option>
                            <option value="materiais" <?= $ordenar === 'materiais' ? 'selected' : '' ?>>Mais materiais</option>
                        </select>
                        
                        <button type="submit" 
                                class="px-6 py-3 bg-gradient-to-r from-purple-600 to-purple-800 text-white rounded-lg hover:from-purple-700 hover:to-purple-900 font-medium transition">
                            <i class="fas fa-filter mr-2"></i> Filtrar
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Estatísticas -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <div class="admin-card p-6">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center mr-4">
                        <i class="fas fa-book text-purple-600 text-xl"></i>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-gray-800">Total de Cursos</h3>
                        <p class="text-2xl font-bold text-gray-900"><?= $total_cursos ?></p>
                    </div>
                </div>
            </div>
            
            <div class="admin-card p-6">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center mr-4">
                        <i class="fas fa-file-alt text-blue-600 text-xl"></i>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-gray-800">Materiais Totais</h3>
                        <p class="text-2xl font-bold text-gray-900">
                            <?php 
                            $total_materiais = 0;
                            foreach ($cursos as $curso) {
                                $total_materiais += $curso['total_materiais'];
                            }
                            echo $total_materiais;
                            ?>
                        </p>
                    </div>
                </div>
            </div>
            
            <div class="admin-card p-6">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center mr-4">
                        <i class="fas fa-chalkboard-teacher text-green-600 text-xl"></i>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-gray-800">Professores</h3>
                        <p class="text-2xl font-bold text-gray-900">
                            <?php 
                            $total_professores = 0;
                            foreach ($cursos as $curso) {
                                $total_professores += $curso['total_professores'];
                            }
                            echo $total_professores;
                            ?>
                        </p>
                    </div>
                </div>
            </div>
            
            <div class="admin-card p-6">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-yellow-100 rounded-lg flex items-center justify-center mr-4">
                        <i class="fas fa-user-graduate text-yellow-600 text-xl"></i>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-gray-800">Estudantes</h3>
                        <p class="text-2xl font-bold text-gray-900">
                            <?php 
                            $total_estudantes = 0;
                            foreach ($cursos as $curso) {
                                $total_estudantes += $curso['total_estudantes'];
                            }
                            echo $total_estudantes;
                            ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Lista de cursos -->
        <div class="admin-card p-6">
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h2 class="text-xl font-semibold text-gray-800">
                        <?php if (!empty($search)): ?>
                            Resultados para "<?= htmlspecialchars($search) ?>"
                        <?php else: ?>
                            Todos os Cursos
                        <?php endif; ?>
                    </h2>
                    <p class="text-sm text-gray-500">
                        <?= $total_cursos ?> curso(s) encontrado(s)
                    </p>
                </div>
                
                <?php if (!empty($search) || !empty($faculdade)): ?>
                <a href="cursos-admin.php" 
                   class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition text-sm">
                    <i class="fas fa-times mr-2"></i> Limpar Filtros
                </a>
                <?php endif; ?>
            </div>
            
            <?php if (empty($cursos)): ?>
                <div class="text-center py-12">
                    <i class="fas fa-book text-gray-300 text-5xl mb-4"></i>
                    <h3 class="text-lg font-semibold text-gray-700 mb-2">Nenhum curso encontrado</h3>
                    <p class="text-gray-500">
                        <?php if (!empty($search)): ?>
                            Não foram encontrados cursos para "<?= htmlspecialchars($search) ?>".
                        <?php else: ?>
                            Ainda não existem cursos registados.
                        <?php endif; ?>
                    </p>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <?php foreach ($cursos as $curso): ?>
                    <div class="curso-card bg-white rounded-xl shadow-sm p-6">
                        <div class="flex justify-between items-start mb-4">
                            <div>
                                <h3 class="text-lg font-semibold text-gray-900 mb-1"><?= htmlspecialchars($curso['nome']) ?></h3>
                                <?php if ($curso['faculdade']): ?>
                                <p class="text-sm text-gray-600"><?= htmlspecialchars($curso['faculdade']) ?></p>
                                <?php endif; ?>
                            </div>
                            <span class="badge-status <?= $curso['ativo'] ? 'badge-ativo' : 'badge-inativo' ?>">
                                <?= $curso['ativo'] ? 'Ativo' : 'Inativo' ?>
                            </span>
                        </div>
                        
                        <?php if ($curso['descricao']): ?>
                        <p class="text-gray-600 text-sm mb-4 line-clamp-2"><?= htmlspecialchars($curso['descricao']) ?></p>
                        <?php endif; ?>
                        
                        <div class="flex justify-between items-center text-sm text-gray-500 mb-4">
                            <div class="flex space-x-4">
                                <div class="text-center">
                                    <div class="font-semibold text-gray-900"><?= $curso['total_materiais'] ?></div>
                                    <div class="text-xs">Materiais</div>
                                </div>
                                <div class="text-center">
                                    <div class="font-semibold text-gray-900"><?= $curso['total_professores'] ?></div>
                                    <div class="text-xs">Professores</div>
                                </div>
                                <div class="text-center">
                                    <div class="font-semibold text-gray-900"><?= $curso['total_estudantes'] ?></div>
                                    <div class="text-xs">Estudantes</div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="text-xs text-gray-400 mb-4">
                            Criado por: <?= htmlspecialchars($curso['criador_nome']) ?><br>
                            <?= date('d/m/Y', strtotime($curso['data_criacao'])) ?>
                        </div>
                        
                        <div class="flex space-x-2">
                            <a href="/unishare/cursos/detalhes.php?id=<?= $curso['id_curso'] ?>" 
                               target="_blank"
                               class="flex-1 text-center px-3 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition text-sm">
                                <i class="fas fa-eye mr-1"></i> Ver
                            </a>
                            <button onclick="openEditModal(<?= $curso['id_curso'] ?>, '<?= htmlspecialchars(addslashes($curso['nome'])) ?>', '<?= htmlspecialchars(addslashes($curso['descricao'])) ?>', '<?= htmlspecialchars(addslashes($curso['faculdade'])) ?>', <?= $curso['semestres'] ?>, <?= $curso['ativo'] ?>)" 
                                    class="flex-1 text-center px-3 py-2 bg-blue-100 text-blue-700 rounded-lg hover:bg-blue-200 transition text-sm">
                                <i class="fas fa-edit mr-1"></i> Editar
                            </button>
                            <button onclick="confirmDelete(<?= $curso['id_curso'] ?>, '<?= htmlspecialchars(addslashes($curso['nome'])) ?>')" 
                                    class="flex-1 text-center px-3 py-2 bg-red-100 text-red-700 rounded-lg hover:bg-red-200 transition text-sm">
                                <i class="fas fa-trash mr-1"></i> Eliminar
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Paginação -->
                <?php if ($total_pages > 1): ?>
                <div class="mt-8 flex justify-center">
                    <nav class="flex items-center space-x-2">
                        <?php if ($page > 1): ?>
                        <a href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>&faculdade=<?= urlencode($faculdade) ?>&ordenar=<?= $ordenar ?>" 
                           class="px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50 transition">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <?php if ($i == 1 || $i == $total_pages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                            <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&faculdade=<?= urlencode($faculdade) ?>&ordenar=<?= $ordenar ?>" 
                               class="px-4 py-2 border <?= $i == $page ? 'bg-purple-600 text-white border-purple-600' : 'border-gray-300 hover:bg-gray-50' ?> rounded-lg transition">
                                <?= $i ?>
                            </a>
                            <?php elseif ($i == $page - 3 || $i == $page + 3): ?>
                            <span class="px-4 py-2">...</span>
                            <?php endif; ?>
                        <?php endfor; ?>
                        
                        <?php if ($page < $total_pages): ?>
                        <a href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>&faculdade=<?= urlencode($faculdade) ?>&ordenar=<?= $ordenar ?>" 
                           class="px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50 transition">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                        <?php endif; ?>
                    </nav>
                </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </main>
    
    <?php include(__DIR__ . '/../footer.php'); ?>
    
    <!-- Modal de Criar/Editar Curso -->
    <div id="cursoModal" class="modal">
        <div class="modal-content">
            <div class="p-6">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-semibold text-gray-900" id="modalTitle">Novo Curso</h3>
                    <button onclick="closeModal('cursoModal')" class="text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                
                <form method="post" action="" id="cursoForm">
                    <input type="hidden" name="acao" id="formAction" value="criar">
                    <input type="hidden" name="id" id="cursoId" value="">
                    
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Nome do Curso *</label>
                            <input type="text" 
                                   name="nome" 
                                   id="cursoNome"
                                   required
                                   class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:ring-2 focus:ring-purple-500 focus:border-transparent">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Descrição</label>
                            <textarea name="descricao" 
                                      id="cursoDescricao"
                                      rows="3"
                                      class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:ring-2 focus:ring-purple-500 focus:border-transparent"></textarea>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Faculdade</label>
                                <input type="text" 
                                       name="faculdade" 
                                       id="cursoFaculdade"
                                       list="faculdadesList"
                                       class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:ring-2 focus:ring-purple-500 focus:border-transparent">
                                <datalist id="faculdadesList">
                                    <?php foreach ($faculdades as $fac): ?>
                                        <option value="<?= htmlspecialchars($fac) ?>">
                                    <?php endforeach; ?>
                                </datalist>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Nº de Semestres</label>
                                <input type="number" 
                                       name="semestres" 
                                       id="cursoSemestres"
                                       min="1" 
                                       max="12"
                                       value="1"
                                       class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:ring-2 focus:ring-purple-500 focus:border-transparent">
                            </div>
                        </div>
                        
                        <div class="flex items-center">
                            <input type="checkbox" 
                                   name="ativo" 
                                   id="cursoAtivo"
                                   value="1"
                                   class="h-4 w-4 text-purple-600 rounded focus:ring-purple-500">
                            <label class="ml-2 text-sm text-gray-700">Curso ativo</label>
                        </div>
                    </div>
                    
                    <div class="flex justify-end space-x-3 mt-6">
                        <button type="button" onclick="closeModal('cursoModal')" 
                                class="px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition">
                            Cancelar
                        </button>
                        <button type="submit" 
                                class="px-4 py-2 bg-gradient-to-r from-purple-600 to-purple-800 text-white rounded-lg hover:from-purple-700 hover:to-purple-900 transition">
                            Guardar Curso
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script>
        // Funções para modais
        function openModal(modalId) {
            document.getElementById(modalId).classList.add('active');
            document.body.style.overflow = 'hidden';
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('active');
            document.body.style.overflow = 'auto';
        }
        
        function openCreateModal() {
            document.getElementById('modalTitle').textContent = 'Novo Curso';
            document.getElementById('formAction').value = 'criar';
            document.getElementById('cursoId').value = '';
            document.getElementById('cursoNome').value = '';
            document.getElementById('cursoDescricao').value = '';
            document.getElementById('cursoFaculdade').value = '';
            document.getElementById('cursoSemestres').value = '1';
            document.getElementById('cursoAtivo').checked = true;
            openModal('cursoModal');
        }
        
        function openEditModal(id, nome, descricao, faculdade, semestres, ativo) {
            document.getElementById('modalTitle').textContent = 'Editar Curso';
            document.getElementById('formAction').value = 'editar';
            document.getElementById('cursoId').value = id;
            document.getElementById('cursoNome').value = nome;
            document.getElementById('cursoDescricao').value = descricao;
            document.getElementById('cursoFaculdade').value = faculdade;
            document.getElementById('cursoSemestres').value = semestres;
            document.getElementById('cursoAtivo').checked = ativo == 1;
            openModal('cursoModal');
        }
        
        function confirmDelete(id, nome) {
            if (confirm(`Tem a certeza que deseja eliminar o curso "${nome}"?\n\nEsta ação não pode ser desfeita.`)) {
                const form = document.createElement('form');
                form.method = 'post';
                form.action = '';
                
                const inputAction = document.createElement('input');
                inputAction.type = 'hidden';
                inputAction.name = 'acao';
                inputAction.value = 'eliminar';
                
                const inputId = document.createElement('input');
                inputId.type = 'hidden';
                inputId.name = 'id';
                inputId.value = id;
                
                form.appendChild(inputAction);
                form.appendChild(inputId);
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        // Fechar modal ao clicar fora
        document.querySelectorAll('.modal').forEach(modal => {
            modal.addEventListener('click', function(e) {
                if (e.target === this) {
                    closeModal(this.id);
                }
            });
        });
        
        // Notificações
        document.addEventListener('DOMContentLoaded', function() {
            <?php if (isset($_SESSION['success'])): ?>
                showNotification('success', '<?= $_SESSION['success'] ?>');
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error'])): ?>
                showNotification('error', '<?= $_SESSION['error'] ?>');
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>
        });
        
        function showNotification(type, message) {
            const notification = document.createElement('div');
            notification.className = `fixed top-4 right-4 z-50 px-6 py-4 rounded-lg shadow-lg text-white ${
                type === 'success' ? 'bg-green-600' : 'bg-red-600'
            }`;
            notification.innerHTML = `
                <div class="flex items-center">
                    <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'} mr-3"></i>
                    <span>${message}</span>
                </div>
            `;
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.remove();
            }, 5000);
        }
    </script>
</body>
</html>