<?php
// aluno/descarregamentos.php
require_once __DIR__ . '/../includes/auth_aluno.php';

$title = "Meus Descarregamentos - UniShare";

// Variáveis de filtro
$start_date = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
$end_date = $_GET['end_date'] ?? date('Y-m-d');
$curso_filter = $_GET['curso'] ?? '';

try {
    // Obter cursos onde o aluno está inscrito
    $stmt_cursos = $pdo->prepare("
        SELECT DISTINCT c.id_curso, c.nome 
        FROM cursos c
        INNER JOIN curso_inscricoes ci ON c.id_curso = ci.id_curso
        WHERE ci.id_utilizador = ?
        ORDER BY c.nome ASC
    ");
    $stmt_cursos->execute([$_SESSION['user_id']]);
    $cursos = $stmt_cursos->fetchAll(PDO::FETCH_ASSOC);
    
    // Construir query para downloads
    $query = "
        SELECT d.*, m.titulo, m.tipo, c.nome as curso_nome, u.nome as autor_nome
        FROM downloads d
        JOIN materiais m ON d.id_material = m.id_material
        JOIN cursos c ON m.id_curso = c.id_curso
        JOIN utilizadores u ON m.id_utilizador = u.id_utilizador
        WHERE d.id_utilizador = ?
        AND d.data_download BETWEEN ? AND ?
    ";
    
    $params = [$_SESSION['user_id'], $start_date, $end_date];
    
    if ($curso_filter) {
        $query .= " AND m.id_curso = ?";
        $params[] = $curso_filter;
    }
    
    $query .= " ORDER BY d.data_download DESC";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $downloads = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Estatísticas
    $total_downloads = count($downloads);
    $downloads_by_type = [];
    $downloads_by_course = [];
    
    foreach ($downloads as $download) {
        // Por tipo
        $type = $download['tipo'];
        if (!isset($downloads_by_type[$type])) {
            $downloads_by_type[$type] = 0;
        }
        $downloads_by_type[$type]++;
        
        // Por curso
        $course = $download['curso_nome'];
        if (!isset($downloads_by_course[$course])) {
            $downloads_by_course[$course] = 0;
        }
        $downloads_by_course[$course]++;
    }
    
    // Materiais mais descarregados
    $query_popular = "
        SELECT m.titulo, COUNT(*) as count
        FROM downloads d
        JOIN materiais m ON d.id_material = m.id_material
        WHERE d.id_utilizador = ?
        AND d.data_download BETWEEN ? AND ?
    ";
    
    if ($curso_filter) {
        $query_popular .= " AND m.id_curso = ?";
    }
    
    $query_popular .= " GROUP BY d.id_material ORDER BY count DESC LIMIT 5";
    
    $stmt_popular = $pdo->prepare($query_popular);
    $params_popular = [$_SESSION['user_id'], $start_date, $end_date];
    if ($curso_filter) {
        $params_popular[] = $curso_filter;
    }
    $stmt_popular->execute($params_popular);
    $materiais_populares = $stmt_popular->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $error = "Erro ao carregar descarregamentos: " . $e->getMessage();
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
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-gray-100">
    <?php include(__DIR__ . '/../includes/header.php'); ?>
    
    <div class="container mx-auto px-4 py-8">
        <h1 class="text-3xl font-bold text-gray-800 mb-2">Meus Descarregamentos</h1>
        <p class="text-gray-600 mb-8">Histórico dos materiais que descarregou</p>
        
        <!-- Filtros -->
        <div class="bg-white rounded-lg shadow p-6 mb-8">
            <form method="GET" action="" class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Data Início</label>
                    <input type="date" 
                           name="start_date" 
                           value="<?= $start_date ?>" 
                           class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Data Fim</label>
                    <input type="date" 
                           name="end_date" 
                           value="<?= $end_date ?>" 
                           class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Curso</label>
                    <select name="curso" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500">
                        <option value="">Todos os cursos</option>
                        <?php foreach ($cursos as $curso): ?>
                            <option value="<?= $curso['id_curso'] ?>" <?= $curso_filter == $curso['id_curso'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($curso['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="md:col-span-3 flex justify-end">
                    <button type="submit" 
                            class="bg-green-600 text-white px-6 py-2 rounded-lg hover:bg-green-700 transition font-medium">
                        <i class="fas fa-filter mr-2"></i> Aplicar Filtros
                    </button>
                </div>
            </form>
        </div>
        
        <!-- Estatísticas -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="p-3 rounded-full bg-blue-100 text-blue-600 mr-4">
                        <i class="fas fa-download text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">Total Descarregamentos</p>
                        <p class="text-2xl font-bold"><?= $total_downloads ?></p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-bold text-gray-800 mb-4">Por Tipo</h3>
                <div class="space-y-2">
                    <?php foreach ($downloads_by_type as $type => $count): ?>
                    <div class="flex justify-between items-center">
                        <span class="text-sm text-gray-600"><?= ucfirst($type) ?></span>
                        <span class="font-medium"><?= $count ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-bold text-gray-800 mb-4">Materiais Mais Populares</h3>
                <div class="space-y-3">
                    <?php foreach ($materiais_populares as $index => $material): ?>
                    <div class="flex items-center">
                        <span class="text-gray-400 mr-3">#<?= $index + 1 ?></span>
                        <div class="flex-1">
                            <p class="text-sm font-medium text-gray-800 truncate"><?= htmlspecialchars($material['titulo']) ?></p>
                        </div>
                        <span class="text-sm font-bold text-green-600"><?= $material['count'] ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        
        <!-- Lista de Descarregamentos -->
        <div class="bg-white rounded-lg shadow">
            <div class="p-6 border-b">
                <div class="flex justify-between items-center">
                    <h2 class="text-xl font-bold text-gray-800">Histórico de Descarregamentos</h2>
                    <span class="text-sm text-gray-500"><?= $total_downloads ?> registos</span>
                </div>
            </div>
            
            <div class="p-6">
                <?php if (empty($downloads)): ?>
                    <div class="text-center py-12">
                        <i class="fas fa-download text-5xl text-gray-300 mb-4"></i>
                        <p class="text-gray-500 text-lg mb-2">Nenhum descarregamento encontrado</p>
                        <p class="text-gray-400">Os materiais que descarregar aparecerão aqui.</p>
                    </div>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Material</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Curso</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tipo</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Autor</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Data</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Ações</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php foreach ($downloads as $download): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="font-medium text-gray-900"><?= htmlspecialchars($download['titulo']) ?></div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <?= htmlspecialchars($download['curso_nome']) ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="px-2 py-1 text-xs rounded-full 
                                            <?= $download['tipo'] == 'documento' ? 'bg-blue-100 text-blue-800' :
                                               ($download['tipo'] == 'video' ? 'bg-red-100 text-red-800' :
                                               ($download['tipo'] == 'apresentacao' ? 'bg-purple-100 text-purple-800' : 'bg-gray-100 text-gray-800')) ?>">
                                            <?= ucfirst($download['tipo']) ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <?= htmlspecialchars($download['autor_nome']) ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <?= date('d/m/Y H:i', strtotime($download['data_download'])) ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        <div class="flex space-x-2">
                                            <a href="/unishare/materiais/visualizar.php?id=<?= $download['id_material'] ?>" 
                                               class="text-green-600 hover:text-green-800">
                                                <i class="fas fa-eye"></i> Ver
                                            </a>
                                            <a href="/unishare/materiais/download.php?id=<?= $download['id_material'] ?>" 
                                               class="text-blue-600 hover:text-blue-800">
                                                <i class="fas fa-download"></i> Download
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Exportar Dados -->
                    <div class="mt-6 flex justify-end">
                        <a href="exportar_descarregamentos.php?<?= http_build_query($_GET) ?>" 
                           class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition font-medium">
                            <i class="fas fa-file-export mr-2"></i> Exportar para Excel
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Gráfico de Descarregamentos por Curso -->
        <?php if (!empty($downloads_by_course)): ?>
        <div class="mt-8 bg-white rounded-lg shadow p-6">
            <h3 class="text-lg font-bold text-gray-800 mb-4">Descarregamentos por Curso</h3>
            <div class="h-64">
                <canvas id="courseChart"></canvas>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <?php include(__DIR__ . '/../includes/footer.php'); ?>
    
    <script>
    <?php if (!empty($downloads_by_course)): ?>
    // Gráfico de Descarregamentos por Curso
    const courseCtx = document.getElementById('courseChart').getContext('2d');
    const courseData = {
        labels: [<?= implode(',', array_map(function($course) {
            return "'" . htmlspecialchars($course) . "'";
        }, array_keys($downloads_by_course))) ?>],
        datasets: [{
            label: 'Descarregamentos',
            data: [<?= implode(',', array_values($downloads_by_course)) ?>],
            backgroundColor: [
                '#10b981', '#3b82f6', '#8b5cf6', '#f59e0b', '#ef4444',
                '#06b6d4', '#84cc16', '#f97316', '#ec4899', '#6366f1'
            ],
            borderWidth: 1
        }]
    };
    
    new Chart(courseCtx, {
        type: 'doughnut',
        data: courseData,
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'right',
                }
            }
        }
    });
    <?php endif; ?>
    </script>
</body>
</html>