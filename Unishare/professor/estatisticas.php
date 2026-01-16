<?php
// professor/estatisticas.php
require_once __DIR__ . '/../includes/auth_professor.php';

$title = "Estatísticas - UniShare";

// Período padrão: últimos 30 dias
$start_date = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
$end_date = $_GET['end_date'] ?? date('Y-m-d');
$id_curso = $_GET['curso'] ?? '';

try {
    // Obter cursos do professor
    $stmt_cursos = $pdo->prepare("
        SELECT c.id_curso, c.nome 
        FROM cursos c
        LEFT JOIN curso_professores cp ON c.id_curso = cp.id_curso
        WHERE cp.id_professor = ? OR c.criado_por = ?
        ORDER BY c.nome ASC
    ");
    $stmt_cursos->execute([$_SESSION['user_id'], $_SESSION['user_id']]);
    $cursos = $stmt_cursos->fetchAll(PDO::FETCH_ASSOC);
    
    // Estatísticas gerais
    $query_stats = "
        SELECT 
            COUNT(DISTINCT m.id_material) as total_materiais,
            COUNT(DISTINCT d.id_download) as total_downloads,
            COUNT(DISTINCT c.id_curso) as cursos_ativos,
            AVG(m.pontos_recompensa) as media_pontos
        FROM materiais m
        LEFT JOIN downloads d ON m.id_material = d.id_material
        LEFT JOIN cursos c ON m.id_curso = c.id_curso
        LEFT JOIN curso_professores cp ON c.id_curso = cp.id_curso
        WHERE (cp.id_professor = ? OR c.criado_por = ?)
        AND m.data_upload BETWEEN ? AND ?
    ";
    
    $params_stats = [$_SESSION['user_id'], $_SESSION['user_id'], $start_date, $end_date];
    
    if ($id_curso) {
        $query_stats .= " AND m.id_curso = ?";
        $params_stats[] = $id_curso;
    }
    
    $stmt_stats = $pdo->prepare($query_stats);
    $stmt_stats->execute($params_stats);
    $stats = $stmt_stats->fetch(PDO::FETCH_ASSOC);
    
    // Materiais mais populares
    $query_popular = "
        SELECT m.*, c.nome as curso_nome, COUNT(d.id_download) as total_downloads
        FROM materiais m
        JOIN cursos c ON m.id_curso = c.id_curso
        LEFT JOIN downloads d ON m.id_material = d.id_material
        LEFT JOIN curso_professores cp ON c.id_curso = cp.id_curso
        WHERE (cp.id_professor = ? OR c.criado_por = ?)
        AND m.data_upload BETWEEN ? AND ?
    ";
    
    if ($id_curso) {
        $query_popular .= " AND m.id_curso = ?";
    }
    
    $query_popular .= " GROUP BY m.id_material ORDER BY total_downloads DESC LIMIT 10";
    
    $stmt_popular = $pdo->prepare($query_popular);
    $params_popular = [$_SESSION['user_id'], $_SESSION['user_id'], $start_date, $end_date];
    if ($id_curso) {
        $params_popular[] = $id_curso;
    }
    $stmt_popular->execute($params_popular);
    $materiais_populares = $stmt_popular->fetchAll(PDO::FETCH_ASSOC);
    
    // Downloads por dia
    $query_daily = "
        SELECT DATE(d.data_download) as data, COUNT(*) as total
        FROM downloads d
        JOIN materiais m ON d.id_material = m.id_material
        JOIN cursos c ON m.id_curso = c.id_curso
        LEFT JOIN curso_professores cp ON c.id_curso = cp.id_curso
        WHERE (cp.id_professor = ? OR c.criado_por = ?)
        AND d.data_download BETWEEN ? AND ?
    ";
    
    if ($id_curso) {
        $query_daily .= " AND m.id_curso = ?";
    }
    
    $query_daily .= " GROUP BY DATE(d.data_download) ORDER BY data";
    
    $stmt_daily = $pdo->prepare($query_daily);
    $params_daily = [$_SESSION['user_id'], $_SESSION['user_id'], $start_date, $end_date];
    if ($id_curso) {
        $params_daily[] = $id_curso;
    }
    $stmt_daily->execute($params_daily);
    $downloads_diarios = $stmt_daily->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $error = "Erro ao carregar estatísticas: " . $e->getMessage();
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
        <h1 class="text-3xl font-bold text-gray-800 mb-2">Estatísticas</h1>
        <p class="text-gray-600 mb-8">Analise o desempenho dos seus materiais</p>
        
        <!-- Filtros -->
        <div class="bg-white rounded-lg shadow p-6 mb-8">
            <form method="GET" action="" class="grid grid-cols-1 md:grid-cols-4 gap-4">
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
                            <option value="<?= $curso['id_curso'] ?>" <?= $id_curso == $curso['id_curso'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($curso['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="flex items-end">
                    <button type="submit" 
                            class="w-full bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition font-medium">
                        <i class="fas fa-filter mr-2"></i> Aplicar Filtros
                    </button>
                </div>
            </form>
        </div>
        
        <!-- Cards de Estatísticas -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="p-3 rounded-full bg-blue-100 text-blue-600 mr-4">
                        <i class="fas fa-file-alt text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">Materiais Partilhados</p>
                        <p class="text-2xl font-bold"><?= $stats['total_materiais'] ?? 0 ?></p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="p-3 rounded-full bg-green-100 text-green-600 mr-4">
                        <i class="fas fa-download text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">Total de Downloads</p>
                        <p class="text-2xl font-bold"><?= $stats['total_downloads'] ?? 0 ?></p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="p-3 rounded-full bg-purple-100 text-purple-600 mr-4">
                        <i class="fas fa-book text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">Cursos Ativos</p>
                        <p class="text-2xl font-bold"><?= $stats['cursos_ativos'] ?? 0 ?></p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="p-3 rounded-full bg-yellow-100 text-yellow-600 mr-4">
                        <i class="fas fa-coins text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">Média de Pontos</p>
                        <p class="text-2xl font-bold"><?= round($stats['media_pontos'] ?? 0, 1) ?></p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Gráficos -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
            <!-- Gráfico de Downloads por Dia -->
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-bold text-gray-800 mb-4">Downloads por Dia</h3>
                <div class="h-64">
                    <canvas id="downloadsChart"></canvas>
                </div>
            </div>
            
            <!-- Materiais Mais Populares -->
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-bold text-gray-800 mb-4">Materiais Mais Populares</h3>
                <div class="space-y-4">
                    <?php foreach ($materiais_populares as $index => $material): ?>
                    <div class="flex items-center justify-between p-3 hover:bg-gray-50 rounded-lg">
                        <div class="flex items-center">
                            <span class="text-gray-400 mr-3">#<?= $index + 1 ?></span>
                            <div>
                                <p class="font-medium"><?= htmlspecialchars($material['titulo']) ?></p>
                                <p class="text-sm text-gray-500"><?= htmlspecialchars($material['curso_nome']) ?></p>
                            </div>
                        </div>
                        <div class="text-right">
                            <p class="font-bold text-green-600"><?= $material['total_downloads'] ?></p>
                            <p class="text-xs text-gray-500">downloads</p>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        
        <!-- Detalhes por Curso -->
        <div class="bg-white rounded-lg shadow">
            <div class="p-6 border-b">
                <h2 class="text-xl font-bold text-gray-800">Estatísticas por Curso</h2>
            </div>
            <div class="p-6">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Curso</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Materiais</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Downloads</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Média Downloads</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Alunos</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php
                            try {
                                $query_course_stats = "
                                    SELECT c.id_curso, c.nome,
                                           COUNT(DISTINCT m.id_material) as total_materiais,
                                           COUNT(DISTINCT d.id_download) as total_downloads,
                                           COUNT(DISTINCT ci.id_utilizador) as total_alunos
                                    FROM cursos c
                                    LEFT JOIN materiais m ON c.id_curso = m.id_curso
                                    LEFT JOIN downloads d ON m.id_material = d.id_material
                                    LEFT JOIN curso_inscricoes ci ON c.id_curso = ci.id_curso
                                    LEFT JOIN curso_professores cp ON c.id_curso = cp.id_curso
                                    WHERE (cp.id_professor = ? OR c.criado_por = ?)
                                    AND (m.data_upload BETWEEN ? AND ? OR m.data_upload IS NULL)
                                    GROUP BY c.id_curso
                                    ORDER BY total_downloads DESC
                                ";
                                
                                $stmt_course_stats = $pdo->prepare($query_course_stats);
                                $stmt_course_stats->execute([$_SESSION['user_id'], $_SESSION['user_id'], $start_date, $end_date]);
                                $course_stats = $stmt_course_stats->fetchAll(PDO::FETCH_ASSOC);
                                
                                foreach ($course_stats as $course):
                                    $avg_downloads = $course['total_materiais'] > 0 ? 
                                        round($course['total_downloads'] / $course['total_materiais'], 1) : 0;
                            ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="font-medium text-gray-900"><?= htmlspecialchars($course['nome']) ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?= $course['total_materiais'] ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?= $course['total_downloads'] ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?= $avg_downloads ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?= $course['total_alunos'] ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php } catch (PDOException $e) { ?>
                                <tr>
                                    <td colspan="5" class="px-6 py-4 text-center text-red-600">
                                        Erro ao carregar estatísticas dos cursos
                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <?php include(__DIR__ . '/../includes/footer.php'); ?>
    
    <script>
    // Gráfico de Downloads
    const downloadsCtx = document.getElementById('downloadsChart').getContext('2d');
    const downloadsData = {
        labels: [<?= implode(',', array_map(function($item) {
            return "'" . date('d/m', strtotime($item['data'])) . "'";
        }, $downloads_diarios)) ?>],
        datasets: [{
            label: 'Downloads',
            data: [<?= implode(',', array_column($downloads_diarios, 'total')) ?>],
            borderColor: '#10b981',
            backgroundColor: 'rgba(16, 185, 129, 0.1)',
            fill: true,
            tension: 0.4
        }]
    };
    
    new Chart(downloadsCtx, {
        type: 'line',
        data: downloadsData,
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1
                    }
                }
            }
        }
    });
    </script>
</body>
</html>