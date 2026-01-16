<?php
// admin/gerir_utilizadores.php
require_once __DIR__ . '/../includes/auth_admin.php';

$title = "Gerir Utilizadores - UniShare";

// Variáveis de filtro e paginação
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;
$search = $_GET['search'] ?? '';
$tipo_filter = $_GET['tipo'] ?? '';

// Construir query
$query = "SELECT * FROM utilizadores WHERE 1=1";
$params = [];
$types = [];

if ($search) {
    $query .= " AND (nome LIKE ? OR email LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $types[] = 's';
    $types[] = 's';
}

if ($tipo_filter) {
    $query .= " AND tipo = ?";
    $params[] = $tipo_filter;
    $types[] = 's';
}

$query .= " ORDER BY data_registo DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types[] = 'i';
$types[] = 'i';

try {
    // Contar total de utilizadores
    $count_query = "SELECT COUNT(*) FROM utilizadores WHERE 1=1";
    $count_params = [];
    
    if ($search) {
        $count_query .= " AND (nome LIKE ? OR email LIKE ?)";
        $count_params[] = "%$search%";
        $count_params[] = "%$search%";
    }
    
    if ($tipo_filter) {
        $count_query .= " AND tipo = ?";
        $count_params[] = $tipo_filter;
    }
    
    $stmt_count = $pdo->prepare($count_query);
    if ($count_params) {
        $stmt_count->execute($count_params);
    } else {
        $stmt_count->execute();
    }
    $total_users = $stmt_count->fetchColumn();
    $total_pages = ceil($total_users / $limit);
    
    // Obter utilizadores
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $utilizadores = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $error = "Erro ao carregar utilizadores: " . $e->getMessage();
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
    <?php include(__DIR__ . '/../includes/header.php'); ?>
    
    <div class="container mx-auto px-4 py-8">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-3xl font-bold text-gray-800">Gerir Utilizadores</h1>
            <a href="?action=add" 
               class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition font-medium">
                <i class="fas fa-user-plus mr-2"></i> Adicionar Utilizador
            </a>
        </div>
        
        <!-- Filtros -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <form method="GET" action="" class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Pesquisar</label>
                    <input type="text" 
                           name="search" 
                           value="<?= htmlspecialchars($search) ?>" 
                           placeholder="Nome ou email..."
                           class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Tipo</label>
                    <select name="tipo" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500">
                        <option value="">Todos os tipos</option>
                        <option value="administrador" <?= $tipo_filter == 'administrador' ? 'selected' : '' ?>>Administrador</option>
                        <option value="professor" <?= $tipo_filter == 'professor' ? 'selected' : '' ?>>Professor</option>
                        <option value="aluno" <?= $tipo_filter == 'aluno' ? 'selected' : '' ?>>Aluno</option>
                    </select>
                </div>
                
                <div class="flex items-end">
                    <button type="submit" 
                            class="w-full bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition font-medium">
                        <i class="fas fa-search mr-2"></i> Filtrar
                    </button>
                </div>
            </form>
        </div>
        
        <!-- Tabela de Utilizadores -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Utilizador</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tipo</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Pontos</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Data Registo</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($utilizadores as $user): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <div class="w-10 h-10 bg-green-600 text-white rounded-full flex items-center justify-center mr-3">
                                        <?= strtoupper(substr($user['nome'], 0, 1)) ?>
                                    </div>
                                    <div>
                                        <div class="font-medium text-gray-900"><?= htmlspecialchars($user['nome']) ?></div>
                                        <div class="text-sm text-gray-500">ID: <?= $user['id_utilizador'] ?></div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900"><?= htmlspecialchars($user['email']) ?></div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2 py-1 text-xs rounded-full 
                                    <?= $user['tipo'] == 'administrador' ? 'bg-red-100 text-red-800' : 
                                       ($user['tipo'] == 'professor' ? 'bg-blue-100 text-blue-800' : 'bg-green-100 text-green-800') ?>">
                                    <?= ucfirst($user['tipo']) ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?= $user['pontos'] ?? 0 ?> pontos
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?= date('d/m/Y', strtotime($user['data_registo'])) ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <div class="flex space-x-2">
                                    <a href="editar_utilizador.php?id=<?= $user['id_utilizador'] ?>" 
                                       class="text-blue-600 hover:text-blue-900">
                                        <i class="fas fa-edit"></i> Editar
                                    </a>
                                    <?php if ($user['id_utilizador'] != $_SESSION['user_id']): ?>
                                    <a href="#" 
                                       onclick="confirmDelete(<?= $user['id_utilizador'] ?>, '<?= htmlspecialchars($user['nome']) ?>')" 
                                       class="text-red-600 hover:text-red-900">
                                        <i class="fas fa-trash"></i> Eliminar
                                    </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Paginação -->
            <?php if ($total_pages > 1): ?>
            <div class="px-6 py-4 border-t border-gray-200">
                <div class="flex items-center justify-between">
                    <div class="text-sm text-gray-500">
                        Mostrando <span class="font-medium"><?= min($offset + 1, $total_users) ?></span> a 
                        <span class="font-medium"><?= min($offset + $limit, $total_users) ?></span> de 
                        <span class="font-medium"><?= $total_users ?></span> utilizadores
                    </div>
                    <div class="flex space-x-2">
                        <?php if ($page > 1): ?>
                        <a href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>&tipo=<?= urlencode($tipo_filter) ?>" 
                           class="px-3 py-1 border rounded-lg text-gray-700 hover:bg-gray-50">
                            <i class="fas fa-chevron-left mr-1"></i> Anterior
                        </a>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <?php if ($i == 1 || $i == $total_pages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                                <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&tipo=<?= urlencode($tipo_filter) ?>" 
                                   class="px-3 py-1 border rounded-lg <?= $i == $page ? 'bg-green-600 text-white border-green-600' : 'text-gray-700 hover:bg-gray-50' ?>">
                                    <?= $i ?>
                                </a>
                            <?php elseif ($i == $page - 3 || $i == $page + 3): ?>
                                <span class="px-3 py-1 text-gray-500">...</span>
                            <?php endif; ?>
                        <?php endfor; ?>
                        
                        <?php if ($page < $total_pages): ?>
                        <a href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>&tipo=<?= urlencode($tipo_filter) ?>" 
                           class="px-3 py-1 border rounded-lg text-gray-700 hover:bg-gray-50">
                            Seguinte <i class="fas fa-chevron-right ml-1"></i>
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Estatísticas -->
        <div class="mt-8 grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-bold text-gray-800 mb-4">Distribuição por Tipo</h3>
                <?php
                try {
                    $stmt_stats = $pdo->query("
                        SELECT tipo, COUNT(*) as count 
                        FROM utilizadores 
                        GROUP BY tipo
                    ");
                    $stats = $stmt_stats->fetchAll(PDO::FETCH_ASSOC);
                    
                    foreach ($stats as $stat):
                        $percentage = ($stat['count'] / $total_users) * 100;
                ?>
                <div class="mb-3">
                    <div class="flex justify-between mb-1">
                        <span class="text-sm font-medium text-gray-700"><?= ucfirst($stat['tipo']) ?>s</span>
                        <span class="text-sm text-gray-500"><?= $stat['count'] ?> (<?= round($percentage, 1) ?>%)</span>
                    </div>
                    <div class="w-full bg-gray-200 rounded-full h-2">
                        <div class="h-2 rounded-full 
                            <?= $stat['tipo'] == 'administrador' ? 'bg-red-500' : 
                               ($stat['tipo'] == 'professor' ? 'bg-blue-500' : 'bg-green-500') ?>" 
                            style="width: <?= $percentage ?>%">
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php } catch (PDOException $e) { ?>
                    <p class="text-red-600">Erro ao carregar estatísticas</p>
                <?php } ?>
            </div>
            
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-bold text-gray-800 mb-4">Registos por Mês</h3>
                <?php
                try {
                    $stmt_monthly = $pdo->query("
                        SELECT DATE_FORMAT(data_registo, '%Y-%m') as month, 
                               COUNT(*) as count 
                        FROM utilizadores 
                        WHERE data_registo >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
                        GROUP BY DATE_FORMAT(data_registo, '%Y-%m')
                        ORDER BY month
                    ");
                    $monthly_stats = $stmt_monthly->fetchAll(PDO::FETCH_ASSOC);
                    
                    if (empty($monthly_stats)) {
                        echo '<p class="text-gray-500 text-center py-4">Sem dados disponíveis</p>';
                    } else {
                        foreach ($monthly_stats as $stat):
                            $month = date('M/Y', strtotime($stat['month'] . '-01'));
                ?>
                <div class="flex items-center justify-between mb-3">
                    <span class="text-sm text-gray-600"><?= $month ?></span>
                    <div class="flex items-center">
                        <span class="text-sm font-medium text-gray-800 mr-2"><?= $stat['count'] ?></span>
                        <div class="w-24 bg-gray-200 rounded-full h-2">
                            <div class="h-2 rounded-full bg-green-500" 
                                 style="width: <?= min($stat['count'] * 20, 100) ?>%">
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; } ?>
                <?php } catch (PDOException $e) { ?>
                    <p class="text-red-600">Erro ao carregar estatísticas</p>
                <?php } ?>
            </div>
            
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-bold text-gray-800 mb-4">Ações Rápidas</h3>
                <div class="space-y-3">
                    <a href="?action=add" 
                       class="flex items-center p-3 bg-blue-50 hover:bg-blue-100 rounded-lg transition">
                        <i class="fas fa-user-plus text-blue-600 mr-3"></i>
                        <span class="font-medium text-blue-800">Adicionar Novo Utilizador</span>
                    </a>
                    
                    <a href="exportar_utilizadores.php" 
                       class="flex items-center p-3 bg-green-50 hover:bg-green-100 rounded-lg transition">
                        <i class="fas fa-file-export text-green-600 mr-3"></i>
                        <span class="font-medium text-green-800">Exportar para Excel</span>
                    </a>
                    
                    <a href="importar_utilizadores.php" 
                       class="flex items-center p-3 bg-purple-50 hover:bg-purple-100 rounded-lg transition">
                        <i class="fas fa-file-import text-purple-600 mr-3"></i>
                        <span class="font-medium text-purple-800">Importar de CSV</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <?php include(__DIR__ . '/../includes/footer.php'); ?>
    
    <script>
    function confirmDelete(userId, userName) {
        if (confirm('Tem certeza que deseja eliminar o utilizador "' + userName + '"? Esta ação não pode ser desfeita.')) {
            window.location.href = 'eliminar_utilizador.php?id=' + userId;
        }
    }
    </script>
</body>
</html>