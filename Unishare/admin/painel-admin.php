<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

session_start();

// Verificar se é administrador
if (!isset($_SESSION['user_tipo']) || $_SESSION['user_tipo'] !== 'administrador') {
    header("Location: /unishare/index.php?error=Acesso não autorizado");
    exit();
}

// Buscar estatísticas gerais
try {
    // Total de utilizadores
    $sql_utilizadores = "SELECT COUNT(*) as total, 
                                SUM(tipo = 'aluno') as alunos,
                                SUM(tipo = 'professor') as professores,
                                SUM(tipo = 'administrador') as administradores
                         FROM utilizadores";
    $stmt_utilizadores = $pdo->query($sql_utilizadores);
    $estatisticas_utilizadores = $stmt_utilizadores->fetch();
    
    // Total de cursos
    $sql_cursos = "SELECT COUNT(*) as total FROM cursos";
    $stmt_cursos = $pdo->query($sql_cursos);
    $total_cursos = $stmt_cursos->fetch()['total'];
    
    // Total de materiais
    $sql_materiais = "SELECT COUNT(*) as total, 
                             SUM(tipo = 'documento') as documentos,
                             SUM(tipo = 'video') as videos,
                             SUM(tipo = 'link') as links,
                             SUM(tipo = 'outro') as outros
                      FROM materiais";
    $stmt_materiais = $pdo->query($sql_materiais);
    $estatisticas_materiais = $stmt_materiais->fetch();
    
    // Utilizadores recentes
    $sql_utilizadores_recentes = "SELECT * FROM utilizadores 
                                 ORDER BY data_registo DESC 
                                 LIMIT 5";
    $stmt_utilizadores_recentes = $pdo->query($sql_utilizadores_recentes);
    $utilizadores_recentes = $stmt_utilizadores_recentes->fetchAll();
    
    // Materiais recentes
    $sql_materiais_recentes = "SELECT m.*, u.nome as autor 
                               FROM materiais m
                               LEFT JOIN utilizadores u ON m.id_utilizador = u.id_utilizador
                               ORDER BY m.data_upload DESC 
                               LIMIT 5";
    $stmt_materiais_recentes = $pdo->query($sql_materiais_recentes);
    $materiais_recentes = $stmt_materiais_recentes->fetchAll();
    
    // Logs recentes
    $sql_logs = "SELECT l.*, u.nome as admin_nome 
                 FROM logs_admin l
                 LEFT JOIN utilizadores u ON l.id_admin = u.id_utilizador
                 ORDER BY l.data_acao DESC 
                 LIMIT 10";
    $stmt_logs = $pdo->query($sql_logs);
    $logs_recentes = $stmt_logs->fetchAll();
    
    // Estatísticas por dia (últimos 7 dias)
    $sql_atividade = "SELECT DATE(data_registo) as data, 
                             COUNT(*) as registos
                      FROM utilizadores 
                      WHERE data_registo >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                      GROUP BY DATE(data_registo)
                      ORDER BY data DESC";
    $stmt_atividade = $pdo->query($sql_atividade);
    $atividade_diaria = $stmt_atividade->fetchAll();
    
} catch (PDOException $e) {
    error_log("Erro ao carregar estatísticas: " . $e->getMessage());
    $estatisticas_utilizadores = ['total' => 0, 'alunos' => 0, 'professores' => 0, 'administradores' => 0];
    $total_cursos = 0;
    $estatisticas_materiais = ['total' => 0, 'documentos' => 0, 'videos' => 0, 'links' => 0, 'outros' => 0];
    $utilizadores_recentes = [];
    $materiais_recentes = [];
    $logs_recentes = [];
    $atividade_diaria = [];
}

$title = "Painel de Administração - UniShare";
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
    <style>
        .admin-header {
            background: linear-gradient(135deg, #7c3aed 0%, #5b21b6 100%);
            border-radius: 1rem;
            position: relative;
            overflow: hidden;
        }
        
        .admin-header::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            bottom: 0;
            left: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="%238b5cf6" fill-opacity="0.1" d="M0,96L48,112C96,128,192,160,288,160C384,160,480,128,576,112C672,96,768,96,864,112C960,128,1056,160,1152,160C1248,160,1344,128,1392,112L1440,96L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path></svg>');
            background-size: cover;
            background-position: center;
        }
        
        .stat-card-admin {
            background: white;
            border-radius: 0.75rem;
            padding: 1.5rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            border: 1px solid #e5e7eb;
            transition: transform 0.3s ease;
        }
        
        .stat-card-admin:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(124, 58, 237, 0.1);
        }
        
        .admin-nav {
            background: white;
            border-radius: 0.75rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            padding: 1rem;
        }
        
        .admin-nav-item {
            display: flex;
            align-items: center;
            padding: 0.75rem 1rem;
            color: #4b5563;
            text-decoration: none;
            border-radius: 0.5rem;
            transition: all 0.2s;
            margin-bottom: 0.25rem;
        }
        
        .admin-nav-item:hover {
            background-color: #f3f4f6;
            color: #7c3aed;
        }
        
        .admin-nav-item.active {
            background-color: #7c3aed;
            color: white;
        }
        
        .log-item {
            padding: 0.75rem;
            border-left: 3px solid #7c3aed;
            background: #f9fafb;
            border-radius: 0.5rem;
            margin-bottom: 0.5rem;
            transition: all 0.3s ease;
        }
        
        .log-item:hover {
            background: #f3f4f6;
            border-left-color: #5b21b6;
        }
        
        .badge-admin {
            background-color: #7c3aed;
            color: white;
        }
        
        .badge-professor {
            background-color: #059669;
            color: white;
        }
        
        .badge-aluno {
            background-color: #3b82f6;
            color: white;
        }
    </style>
</head>
<body class="bg-gray-50 min-h-screen">
    <?php 
    // Incluir header
    $header_path = __DIR__ . '/../header.php';
    if (file_exists($header_path)) {
        include($header_path);
    }
    ?>
    
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Cabeçalho do painel -->
        <div class="admin-header text-white p-8 mb-8">
            <div class="relative z-10">
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-4">
                    <div>
                        <h1 class="text-3xl font-bold mb-2">Painel de Administração</h1>
                        <p class="text-purple-100">
                            <i class="fas fa-user-shield mr-2"></i>
                            Bem-vindo, <?= htmlspecialchars($_SESSION['user_nome'] ?? 'Administrador') ?>
                        </p>
                    </div>
                    
                    <div class="mt-4 md:mt-0 flex items-center space-x-4">
                        <div class="text-right">
                            <div class="text-sm text-purple-200">Última atividade</div>
                            <div class="font-semibold">
                                <?php 
                                if (!empty($logs_recentes)) {
                                    echo date('d/m/Y H:i', strtotime($logs_recentes[0]['data_acao']));
                                } else {
                                    echo 'Nenhuma atividade';
                                }
                                ?>
                            </div>
                        </div>
                        <div class="w-12 h-12 bg-white rounded-full flex items-center justify-center shadow-lg">
                            <i class="fas fa-cogs text-purple-600 text-xl"></i>
                        </div>
                    </div>
                </div>
                
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mt-6">
                    <div class="text-center">
                        <div class="text-2xl font-bold"><?= $estatisticas_utilizadores['total'] ?? 0 ?></div>
                        <div class="text-sm text-purple-200">Utilizadores</div>
                    </div>
                    <div class="text-center">
                        <div class="text-2xl font-bold"><?= $total_cursos ?></div>
                        <div class="text-sm text-purple-200">Cursos</div>
                    </div>
                    <div class="text-center">
                        <div class="text-2xl font-bold"><?= $estatisticas_materiais['total'] ?? 0 ?></div>
                        <div class="text-sm text-purple-200">Materiais</div>
                    </div>
                    <div class="text-center">
                        <div class="text-2xl font-bold">
                            <?php 
                            $hoje = date('Y-m-d');
                            $hoje_count = 0;
                            foreach ($atividade_diaria as $atividade) {
                                if ($atividade['data'] == $hoje) {
                                    $hoje_count = $atividade['registos'];
                                    break;
                                }
                            }
                            echo $hoje_count;
                            ?>
                        </div>
                        <div class="text-sm text-purple-200">Novos hoje</div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="grid grid-cols-1 lg:grid-cols-4 gap-8">
            <!-- Navegação lateral -->
            <div class="lg:col-span-1">
                <div class="admin-nav sticky top-24">
                    <h3 class="font-semibold text-gray-800 mb-4">Administração</h3>
                    <nav>
                        <a href="painel-admin.php" class="admin-nav-item active">
                            <i class="fas fa-tachometer-alt mr-3"></i>
                            Dashboard
                        </a>
                        <a href="usuarios.php" class="admin-nav-item">
                            <i class="fas fa-users mr-3"></i>
                            Utilizadores
                        </a>
                        <a href="cursos-admin.php" class="admin-nav-item">
                            <i class="fas fa-book mr-3"></i>
                            Cursos
                        </a>
                        <a href="materiais-admin.php" class="admin-nav-item">
                            <i class="fas fa-file-alt mr-3"></i>
                            Materiais
                        </a>
                        <a href="logs.php" class="admin-nav-item">
                            <i class="fas fa-history mr-3"></i>
                            Logs
                        </a>
                        <a href="configuracoes.php" class="admin-nav-item">
                            <i class="fas fa-cog mr-3"></i>
                            Configurações
                        </a>
                    </nav>
                    
                    <div class="mt-8 pt-6 border-t border-gray-200">
                        <h3 class="font-semibold text-gray-800 mb-4">Ações Rápidas</h3>
                        <div class="space-y-2">
                            <a href="usuarios.php?action=create" 
                               class="block text-center px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition text-sm">
                                <i class="fas fa-user-plus mr-2"></i> Novo Utilizador
                            </a>
                            <a href="cursos-admin.php?action=create" 
                               class="block text-center px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-sm">
                                <i class="fas fa-plus-circle mr-2"></i> Novo Curso
                            </a>
                            <a href="materiais-admin.php?action=review" 
                               class="block text-center px-4 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700 transition text-sm">
                                <i class="fas fa-check-double mr-2"></i> Revisar Materiais
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Conteúdo principal -->
            <div class="lg:col-span-3">
                <!-- Estatísticas em cards -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
                    <div class="stat-card-admin">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="font-semibold text-gray-800">Utilizadores</h3>
                            <i class="fas fa-users text-purple-600 text-xl"></i>
                        </div>
                        <div class="text-3xl font-bold text-gray-900 mb-2">
                            <?= $estatisticas_utilizadores['total'] ?? 0 ?>
                        </div>
                        <div class="text-sm text-gray-600">
                            <div class="flex justify-between">
                                <span>Alunos: <?= $estatisticas_utilizadores['alunos'] ?? 0 ?></span>
                                <span>Professores: <?= $estatisticas_utilizadores['professores'] ?? 0 ?></span>
                            </div>
                            <div class="mt-1">
                                <span>Administradores: <?= $estatisticas_utilizadores['administradores'] ?? 0 ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="stat-card-admin">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="font-semibold text-gray-800">Cursos</h3>
                            <i class="fas fa-book text-blue-600 text-xl"></i>
                        </div>
                        <div class="text-3xl font-bold text-gray-900 mb-2">
                            <?= $total_cursos ?>
                        </div>
                        <div class="text-sm text-gray-600">
                            <div class="flex items-center">
                                <i class="fas fa-chart-line mr-2"></i>
                                <span>Ativos: <?= $total_cursos ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="stat-card-admin">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="font-semibold text-gray-800">Materiais</h3>
                            <i class="fas fa-file-alt text-green-600 text-xl"></i>
                        </div>
                        <div class="text-3xl font-bold text-gray-900 mb-2">
                            <?= $estatisticas_materiais['total'] ?? 0 ?>
                        </div>
                        <div class="text-sm text-gray-600">
                            <div class="grid grid-cols-2 gap-1">
                                <span>Documentos: <?= $estatisticas_materiais['documentos'] ?? 0 ?></span>
                                <span>Vídeos: <?= $estatisticas_materiais['videos'] ?? 0 ?></span>
                                <span>Links: <?= $estatisticas_materiais['links'] ?? 0 ?></span>
                                <span>Outros: <?= $estatisticas_materiais['outros'] ?? 0 ?></span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Gráfico de atividade -->
                <div class="bg-white rounded-xl shadow p-6 mb-8">
                    <h2 class="text-xl font-bold text-gray-900 mb-6">
                        <i class="fas fa-chart-bar text-purple-600 mr-2"></i>
                        Atividade Recente (Últimos 7 dias)
                    </h2>
                    <div class="h-64">
                        <canvas id="activityChart"></canvas>
                    </div>
                </div>
                
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                    <!-- Utilizadores Recentes -->
                    <div class="bg-white rounded-xl shadow p-6">
                        <div class="flex justify-between items-center mb-6">
                            <h2 class="text-xl font-bold text-gray-900">
                                <i class="fas fa-user-clock text-blue-600 mr-2"></i>
                                Utilizadores Recentes
                            </h2>
                            <a href="usuarios.php" class="text-purple-600 hover:text-purple-800 font-medium text-sm">
                                Ver todos <i class="fas fa-arrow-right ml-1"></i>
                            </a>
                        </div>
                        
                        <?php if (empty($utilizadores_recentes)): ?>
                            <div class="text-center py-8">
                                <i class="fas fa-users text-gray-300 text-4xl mb-4"></i>
                                <p class="text-gray-500">Nenhum utilizador recente</p>
                            </div>
                        <?php else: ?>
                            <div class="space-y-4">
                                <?php foreach ($utilizadores_recentes as $utilizador): ?>
                                <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                                    <div class="flex items-center">
                                        <div class="w-10 h-10 bg-gradient-to-r from-green-500 to-green-700 rounded-full flex items-center justify-center text-white font-semibold mr-3">
                                            <?= strtoupper(substr($utilizador['nome'], 0, 1)) ?>
                                        </div>
                                        <div>
                                            <div class="font-medium text-gray-900">
                                                <?= htmlspecialchars($utilizador['nome']) ?>
                                            </div>
                                            <div class="text-xs text-gray-500">
                                                <?= date('d/m/Y', strtotime($utilizador['data_registo'])) ?>
                                            </div>
                                        </div>
                                    </div>
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full 
                                        <?= $utilizador['tipo'] === 'administrador' ? 'badge-admin' : 
                                           ($utilizador['tipo'] === 'professor' ? 'badge-professor' : 'badge-aluno') ?>">
                                        <?= strtoupper(substr($utilizador['tipo'], 0, 1)) ?>
                                    </span>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Logs de Atividade -->
                    <div class="bg-white rounded-xl shadow p-6">
                        <div class="flex justify-between items-center mb-6">
                            <h2 class="text-xl font-bold text-gray-900">
                                <i class="fas fa-history text-purple-600 mr-2"></i>
                                Logs de Atividade
                            </h2>
                            <a href="logs.php" class="text-purple-600 hover:text-purple-800 font-medium text-sm">
                                Ver todos <i class="fas fa-arrow-right ml-1"></i>
                            </a>
                        </div>
                        
                        <?php if (empty($logs_recentes)): ?>
                            <div class="text-center py-8">
                                <i class="fas fa-clipboard-list text-gray-300 text-4xl mb-4"></i>
                                <p class="text-gray-500">Nenhum log de atividade</p>
                            </div>
                        <?php else: ?>
                            <div class="space-y-3 max-h-96 overflow-y-auto pr-2">
                                <?php foreach ($logs_recentes as $log): ?>
                                <div class="log-item">
                                    <div class="flex justify-between items-start">
                                        <div>
                                            <p class="text-sm text-gray-700"><?= htmlspecialchars($log['acao']) ?></p>
                                            <p class="text-xs text-gray-500 mt-1">
                                                Por: <?= htmlspecialchars($log['admin_nome'] ?? 'Sistema') ?>
                                            </p>
                                        </div>
                                        <span class="text-xs text-gray-500 whitespace-nowrap">
                                            <?= date('H:i', strtotime($log['data_acao'])) ?>
                                        </span>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>
    
    <?php 
    // Incluir footer
    $footer_path = __DIR__ . '/../footer.php';
    if (file_exists($footer_path)) {
        include($footer_path);
    }
    ?>
    
    <script>
        // Gráfico de atividade
        document.addEventListener('DOMContentLoaded', function() {
            const ctx = document.getElementById('activityChart').getContext('2d');
            
            // Preparar dados para o gráfico
            const labels = [];
            const data = [];
            
            // Criar array dos últimos 7 dias
            for (let i = 6; i >= 0; i--) {
                const date = new Date();
                date.setDate(date.getDate() - i);
                const dateStr = date.toISOString().split('T')[0];
                const dateDisplay = date.toLocaleDateString('pt-PT', { day: '2-digit', month: 'short' });
                
                labels.push(dateDisplay);
                
                // Encontrar registos para esta data
                let registos = 0;
                <?php foreach ($atividade_diaria as $atividade): ?>
                    if ('<?= $atividade['data'] ?>' === dateStr) {
                        registos = <?= $atividade['registos'] ?>;
                    }
                <?php endforeach; ?>
                
                data.push(registos);
            }
            
            const activityChart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Novos Utilizadores',
                        data: data,
                        backgroundColor: 'rgba(124, 58, 237, 0.5)',
                        borderColor: 'rgb(124, 58, 237)',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                stepSize: 1
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            display: false
                        }
                    }
                }
            });
            
            // Animar cards
            const statCards = document.querySelectorAll('.stat-card-admin');
            statCards.forEach((card, index) => {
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