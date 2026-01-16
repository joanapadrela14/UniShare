<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

session_start();

// Verificar se está autenticado
if (!isset($_SESSION['user_id'])) {
    header("Location: /unishare/auth/login.php?redirect=" . urlencode($_SERVER['REQUEST_URI']));
    exit();
}

$user_id = $_SESSION['user_id'];

// Buscar dados do utilizador
try {
    $sql = "SELECT * FROM utilizadores WHERE id_utilizador = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    if (!$user) {
        session_destroy();
        header("Location: /unishare/auth/login.php");
        exit();
    }
    
    // Buscar estatísticas do utilizador
    // Cursos onde é professor
    $sql_cursos_prof = "SELECT COUNT(DISTINCT id_curso) as count FROM professores_cursos WHERE id_professor = ?";
    $stmt_cursos_prof = $pdo->prepare($sql_cursos_prof);
    $stmt_cursos_prof->execute([$user_id]);
    $cursos_prof = $stmt_cursos_prof->fetch()['count'];
    
    // Total de materiais
    $sql_materiais = "SELECT COUNT(*) as count FROM materiais WHERE id_utilizador = ?";
    $stmt_materiais = $pdo->prepare($sql_materiais);
    $stmt_materiais->execute([$user_id]);
    $total_materiais = $stmt_materiais->fetch()['count'];
    
    // Downloads dos materiais
    $sql_downloads = "SELECT COUNT(*) as count FROM downloads WHERE id_material IN (SELECT id_material FROM materiais WHERE id_utilizador = ?)";
    $stmt_downloads = $pdo->prepare($sql_downloads);
    $stmt_downloads->execute([$user_id]);
    $total_downloads = $stmt_downloads->fetch()['count'] ?? 0;
    
    // Cursos recentes (onde tem materiais ou é professor)
    $sql_cursos_recentes = "SELECT DISTINCT c.id_curso, c.nome, c.descricao, MAX(m.data_upload) as ultimo_material
                           FROM cursos c
                           LEFT JOIN materiais m ON c.id_curso = m.id_curso AND m.id_utilizador = ?
                           LEFT JOIN professores_cursos pc ON c.id_curso = pc.id_curso AND pc.id_professor = ?
                           WHERE m.id_utilizador = ? OR pc.id_professor = ?
                           GROUP BY c.id_curso
                           ORDER BY ultimo_material DESC
                           LIMIT 3";
    $stmt_cursos_recentes = $pdo->prepare($sql_cursos_recentes);
    $stmt_cursos_recentes->execute([$user_id, $user_id, $user_id, $user_id]);
    $cursos_recentes = $stmt_cursos_recentes->fetchAll();
    
    // Materiais recentes
    $sql_materiais_recentes = "SELECT m.*, c.nome as curso_nome 
                               FROM materiais m
                               LEFT JOIN cursos c ON m.id_curso = c.id_curso
                               WHERE m.id_utilizador = ?
                               ORDER BY m.data_upload DESC
                               LIMIT 5";
    $stmt_materiais_recentes = $pdo->prepare($sql_materiais_recentes);
    $stmt_materiais_recentes->execute([$user_id]);
    $materiais_recentes = $stmt_materiais_recentes->fetchAll();
    
} catch (PDOException $e) {
    error_log("Erro ao carregar perfil: " . $e->getMessage());
    $user = [];
    $cursos_prof = 0;
    $total_materiais = 0;
    $total_downloads = 0;
    $cursos_recentes = [];
    $materiais_recentes = [];
}

$title = "Meu Perfil - UniShare";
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
        .profile-header {
            background: linear-gradient(135deg, #059669 0%, #065f46 100%);
            border-radius: 1rem;
            position: relative;
            overflow: hidden;
        }
        
        .profile-header::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            bottom: 0;
            left: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="%2300a76f" fill-opacity="0.1" d="M0,96L48,112C96,128,192,160,288,160C384,160,480,128,576,112C672,96,768,96,864,112C960,128,1056,160,1152,160C1248,160,1344,128,1392,112L1440,96L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path></svg>');
            background-size: cover;
            background-position: center;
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
        
        .activity-item {
            padding: 1rem;
            border-left: 3px solid #059669;
            background: #f9fafb;
            border-radius: 0.5rem;
            margin-bottom: 0.75rem;
            transition: all 0.3s ease;
        }
        
        .activity-item:hover {
            background: #f0fdf4;
            border-left-color: #065f46;
        }
        
        .badge-role {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            font-size: 0.75rem;
            font-weight: 600;
            border-radius: 9999px;
            text-transform: uppercase;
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
        <!-- Cabeçalho do perfil -->
        <div class="profile-header text-white p-8 mb-8">
            <div class="relative z-10 flex flex-col md:flex-row items-center md:items-start gap-6">
                <!-- Avatar -->
                <div class="flex-shrink-0">
                    <div class="w-32 h-32 bg-white rounded-full flex items-center justify-center shadow-lg">
                        <span class="text-4xl font-bold text-green-600">
                            <?= strtoupper(substr($user['nome'], 0, 1)) ?>
                        </span>
                    </div>
                </div>
                
                <!-- Informações do utilizador -->
                <div class="flex-grow text-center md:text-left">
                    <div class="flex flex-col md:flex-row md:items-center justify-between mb-4">
                        <div>
                            <h1 class="text-3xl font-bold mb-2"><?= htmlspecialchars($user['nome']) ?></h1>
                            <div class="flex items-center justify-center md:justify-start space-x-4">
                                <span class="badge-role badge-<?= $user['tipo'] ?>">
                                    <?= get_user_type_display($user['tipo']) ?>
                                </span>
                                <span class="text-green-100">
                                    <i class="fas fa-calendar-alt mr-1"></i>
                                    Membro desde <?= date('d/m/Y', strtotime($user['data_registo'])) ?>
                                </span>
                            </div>
                        </div>
                        
                        <div class="mt-4 md:mt-0">
                            <a href="editar.php" 
                               class="inline-flex items-center px-4 py-2 bg-white text-green-700 rounded-lg hover:bg-gray-100 font-medium transition shadow-sm">
                                <i class="fas fa-edit mr-2"></i> Editar Perfil
                            </a>
                        </div>
                    </div>
                    
                    <p class="text-green-100 max-w-2xl">
                        <i class="fas fa-envelope mr-2"></i>
                        <?= htmlspecialchars($user['email']) ?>
                    </p>
                </div>
            </div>
        </div>
        
        <!-- Estatísticas -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <div class="stat-card">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center mr-4">
                        <i class="fas fa-graduation-cap text-green-600 text-xl"></i>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-gray-800">Cursos</h3>
                        <p class="text-2xl font-bold text-gray-900">
                            <?= $cursos_prof + count($cursos_recentes) ?>
                        </p>
                    </div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center mr-4">
                        <i class="fas fa-file-alt text-blue-600 text-xl"></i>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-gray-800">Materiais</h3>
                        <p class="text-2xl font-bold text-gray-900"><?= $total_materiais ?></p>
                    </div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center mr-4">
                        <i class="fas fa-download text-purple-600 text-xl"></i>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-gray-800">Downloads</h3>
                        <p class="text-2xl font-bold text-gray-900"><?= $total_downloads ?></p>
                    </div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-orange-100 rounded-lg flex items-center justify-center mr-4">
                        <i class="fas fa-calendar-check text-orange-600 text-xl"></i>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-gray-800">Atividade</h3>
                        <p class="text-2xl font-bold text-gray-900">30 dias</p>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Cursos Recentes -->
            <div class="lg:col-span-2">
                <div class="bg-white rounded-xl shadow p-6">
                    <div class="flex justify-between items-center mb-6">
                        <h2 class="text-xl font-bold text-gray-900">
                            <i class="fas fa-book-open text-green-600 mr-2"></i>
                            Meus Cursos
                        </h2>
                        <a href="../cursos/index.php" class="text-green-600 hover:text-green-800 font-medium text-sm">
                            Ver todos <i class="fas fa-arrow-right ml-1"></i>
                        </a>
                    </div>
                    
                    <?php if (empty($cursos_recentes)): ?>
                        <div class="text-center py-8">
                            <i class="fas fa-book text-gray-300 text-4xl mb-4"></i>
                            <p class="text-gray-500">Nenhum curso encontrado</p>
                            <a href="../cursos/index.php" 
                               class="inline-flex items-center mt-4 text-green-600 hover:text-green-800">
                                <i class="fas fa-search mr-2"></i> Explorar Cursos
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="space-y-4">
                            <?php foreach ($cursos_recentes as $curso): ?>
                            <a href="../cursos/detalhe.php?id=<?= $curso['id_curso'] ?>" 
                               class="block p-4 border border-gray-200 rounded-lg hover:border-green-500 hover:bg-green-50 transition group">
                                <div class="flex justify-between items-start">
                                    <div>
                                        <h3 class="font-semibold text-gray-900 group-hover:text-green-700">
                                            <?= htmlspecialchars($curso['nome']) ?>
                                        </h3>
                                        <p class="text-sm text-gray-500 mt-1">
                                            <?= htmlspecialchars(mb_strimwidth($curso['descricao'] ?? '', 0, 100, '...')) ?>
                                        </p>
                                    </div>
                                    <i class="fas fa-arrow-right text-gray-400 group-hover:text-green-600 mt-1"></i>
                                </div>
                            </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Materiais Recentes -->
                <div class="bg-white rounded-xl shadow p-6 mt-6">
                    <div class="flex justify-between items-center mb-6">
                        <h2 class="text-xl font-bold text-gray-900">
                            <i class="fas fa-file-alt text-green-600 mr-2"></i>
                            Meus Materiais Recentes
                        </h2>
                        <a href="meus-materiais.php" class="text-green-600 hover:text-green-800 font-medium text-sm">
                            Ver todos <i class="fas fa-arrow-right ml-1"></i>
                        </a>
                    </div>
                    
                    <?php if (empty($materiais_recentes)): ?>
                        <div class="text-center py-8">
                            <i class="fas fa-file text-gray-300 text-4xl mb-4"></i>
                            <p class="text-gray-500">Nenhum material encontrado</p>
                            <a href="../materiais/upload.php" 
                               class="inline-flex items-center mt-4 px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition">
                                <i class="fas fa-plus mr-2"></i> Adicionar Primeiro Material
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="overflow-x-auto">
                            <table class="w-full">
                                <thead>
                                    <tr class="border-b border-gray-200">
                                        <th class="pb-3 text-left text-sm font-semibold text-gray-900">Título</th>
                                        <th class="pb-3 text-left text-sm font-semibold text-gray-900">Curso</th>
                                        <th class="pb-3 text-left text-sm font-semibold text-gray-900">Data</th>
                                        <th class="pb-3 text-left text-sm font-semibold text-gray-900">Tipo</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($materiais_recentes as $material): ?>
                                    <tr class="border-b border-gray-100 hover:bg-gray-50">
                                        <td class="py-3">
                                            <a href="../materiais/detalhe.php?id=<?= $material['id_material'] ?>" 
                                               class="text-green-600 hover:text-green-800 font-medium">
                                                <?= htmlspecialchars(mb_strimwidth($material['titulo'], 0, 40, '...')) ?>
                                            </a>
                                        </td>
                                        <td class="py-3 text-sm text-gray-600">
                                            <?= htmlspecialchars(mb_strimwidth($material['curso_nome'] ?? 'N/A', 0, 30, '...')) ?>
                                        </td>
                                        <td class="py-3 text-sm text-gray-600">
                                            <?= date('d/m/Y', strtotime($material['data_upload'])) ?>
                                        </td>
                                        <td class="py-3">
                                            <span class="px-2 py-1 text-xs font-semibold rounded-full 
                                                <?= $material['tipo'] === 'documento' ? 'bg-blue-100 text-blue-800' : 
                                                   ($material['tipo'] === 'video' ? 'bg-red-100 text-red-800' : 
                                                   ($material['tipo'] === 'link' ? 'bg-green-100 text-green-800' : 
                                                   'bg-purple-100 text-purple-800')) ?>">
                                                <?= ucfirst($material['tipo']) ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Atividade Recente -->
            <div>
                <div class="bg-white rounded-xl shadow p-6">
                    <h2 class="text-xl font-bold text-gray-900 mb-6">
                        <i class="fas fa-history text-green-600 mr-2"></i>
                        Atividade Recente
                    </h2>
                    
                    <div class="space-y-4">
                        <!-- Exemplo de atividades -->
                        <div class="activity-item">
                            <div class="flex items-start">
                                <div class="w-8 h-8 bg-green-100 rounded-full flex items-center justify-center mr-3 flex-shrink-0">
                                    <i class="fas fa-upload text-green-600 text-sm"></i>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-700">
                                        Adicionou um novo material
                                    </p>
                                    <p class="text-xs text-gray-500 mt-1">
                                        <?php 
                                        if (!empty($materiais_recentes)) {
                                            echo 'Hoje às ' . date('H:i', strtotime($materiais_recentes[0]['data_upload']));
                                        } else {
                                            echo 'Nenhuma atividade recente';
                                        }
                                        ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="activity-item">
                            <div class="flex items-start">
                                <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center mr-3 flex-shrink-0">
                                    <i class="fas fa-download text-blue-600 text-sm"></i>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-700">
                                        Download de material
                                    </p>
                                    <p class="text-xs text-gray-500 mt-1">
                                        Ontem às 14:30
                                    </p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="activity-item">
                            <div class="flex items-start">
                                <div class="w-8 h-8 bg-purple-100 rounded-full flex items-center justify-center mr-3 flex-shrink-0">
                                    <i class="fas fa-comment text-purple-600 text-sm"></i>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-700">
                                        Comentou um material
                                    </p>
                                    <p class="text-xs text-gray-500 mt-1">
                                        2 dias atrás
                                    </p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="activity-item">
                            <div class="flex items-start">
                                <div class="w-8 h-8 bg-orange-100 rounded-full flex items-center justify-center mr-3 flex-shrink-0">
                                    <i class="fas fa-user-plus text-orange-600 text-sm"></i>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-700">
                                        Inscreveu-se num curso
                                    </p>
                                    <p class="text-xs text-gray-500 mt-1">
                                        3 dias atrás
                                    </p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="activity-item">
                            <div class="flex items-start">
                                <div class="w-8 h-8 bg-red-100 rounded-full flex items-center justify-center mr-3 flex-shrink-0">
                                    <i class="fas fa-thumbs-up text-red-600 text-sm"></i>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-700">
                                        Avaliou um material
                                    </p>
                                    <p class="text-xs text-gray-500 mt-1">
                                        1 semana atrás
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mt-6 pt-6 border-t border-gray-200">
                        <h3 class="font-semibold text-gray-800 mb-3">Dicas para Partilha</h3>
                        <ul class="space-y-2 text-sm text-gray-600">
                            <li class="flex items-start">
                                <i class="fas fa-check-circle text-green-500 mr-2 mt-0.5"></i>
                                <span>Use títulos descritivos</span>
                            </li>
                            <li class="flex items-start">
                                <i class="fas fa-check-circle text-green-500 mr-2 mt-0.5"></i>
                                <span>Adicione tags relevantes</span>
                            </li>
                            <li class="flex items-start">
                                <i class="fas fa-check-circle text-green-500 mr-2 mt-0.5"></i>
                                <span>Compartilhe materiais de qualidade</span>
                            </li>
                            <li class="flex items-start">
                                <i class="fas fa-check-circle text-green-500 mr-2 mt-0.5"></i>
                                <span>Interaja com outros materiais</span>
                            </li>
                        </ul>
                    </div>
                </div>
                
                <!-- Ações Rápidas -->
                <div class="bg-white rounded-xl shadow p-6 mt-6">
                    <h3 class="font-semibold text-gray-800 mb-4">Ações Rápidas</h3>
                    <div class="space-y-3">
                        <a href="../materiais/upload.php" 
                           class="flex items-center p-3 bg-green-50 text-green-700 rounded-lg hover:bg-green-100 transition">
                            <i class="fas fa-upload mr-3"></i>
                            <span>Adicionar Novo Material</span>
                        </a>
                        
                        <?php if ($user['tipo'] === 'professor' || $user['tipo'] === 'administrador'): ?>
                        <a href="../cursos/criar.php" 
                           class="flex items-center p-3 bg-blue-50 text-blue-700 rounded-lg hover:bg-blue-100 transition">
                            <i class="fas fa-plus-circle mr-3"></i>
                            <span>Criar Novo Curso</span>
                        </a>
                        <?php endif; ?>
                        
                        <a href="editar.php" 
                           class="flex items-center p-3 bg-purple-50 text-purple-700 rounded-lg hover:bg-purple-100 transition">
                            <i class="fas fa-user-edit mr-3"></i>
                            <span>Editar Perfil</span>
                        </a>
                        
                        <a href="../auth/logout.php" 
                           class="flex items-center p-3 bg-red-50 text-red-700 rounded-lg hover:bg-red-100 transition">
                            <i class="fas fa-sign-out-alt mr-3"></i>
                            <span>Sair da Conta</span>
                        </a>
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
        // Animar cards ao carregar
        document.addEventListener('DOMContentLoaded', function() {
            const statCards = document.querySelectorAll('.stat-card');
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