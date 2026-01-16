<?php
// professor/dashboard.php - Dashboard do Professor
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/db.php';

// Verificar se é professor ou administrador
$session->requirePermission('professor');

$user_id = $session->getUserInfo()['id'];

// Buscar estatísticas do professor
try {
    // Cursos do professor
    $stmt_cursos = $pdo->prepare("
        SELECT COUNT(*) as total 
        FROM professores_cursos 
        WHERE id_professor = ?
    ");
    $stmt_cursos->execute([$user_id]);
    $total_cursos = $stmt_cursos->fetch()['total'];
    
    // Materiais do professor
    $stmt_materiais = $pdo->prepare("
        SELECT COUNT(*) as total 
        FROM materiais 
        WHERE id_utilizador = ?
    ");
    $stmt_materiais->execute([$user_id]);
    $total_materiais = $stmt_materiais->fetch()['total'];
    
    // Total de downloads dos materiais do professor
    $stmt_downloads = $pdo->prepare("
        SELECT COUNT(*) as total 
        FROM materiais m
        WHERE m.id_utilizador = ?
    ");
    $stmt_downloads->execute([$user_id]);
    $total_downloads = $stmt_downloads->fetch()['total'];
    
    // Últimos materiais partilhados
    $stmt_recent = $pdo->prepare("
        SELECT m.*, c.nome as curso_nome
        FROM materiais m
        JOIN cursos c ON m.id_curso = c.id_curso
        WHERE m.id_utilizador = ?
        ORDER BY m.data_upload DESC 
        LIMIT 5
    ");
    $stmt_recent->execute([$user_id]);
    $recent_materiais = $stmt_recent->fetchAll();
    
    // Cursos do professor
    $stmt_my_cursos = $pdo->prepare("
        SELECT c.* 
        FROM cursos c
        JOIN professores_cursos pc ON c.id_curso = pc.id_curso
        WHERE pc.id_professor = ?
        ORDER BY c.criado_em DESC
        LIMIT 5
    ");
    $stmt_my_cursos->execute([$user_id]);
    $my_cursos = $stmt_my_cursos->fetchAll();
    
} catch (PDOException $e) {
    error_log("Erro ao buscar estatísticas do professor: " . $e->getMessage());
    $total_cursos = $total_materiais = $total_downloads = 0;
    $recent_materiais = $my_cursos = [];
}

$title = "Dashboard do Professor - UniShare";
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
<body class="bg-gray-50 min-h-screen">
    <?php include(__DIR__ . '/../header.php'); ?>
    
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Cabeçalho -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">Dashboard do Professor</h1>
            <p class="text-gray-600">Gerencie os seus cursos e materiais</p>
        </div>
        
        <!-- Estatísticas -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <!-- Meus Cursos -->
            <div class="bg-white rounded-xl shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-500">Meus Cursos</p>
                        <p class="text-3xl font-bold text-blue-600"><?= $total_cursos ?></p>
                    </div>
                    <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-book text-blue-600 text-xl"></i>
                    </div>
                </div>
                <div class="mt-4 pt-4 border-t border-gray-100">
                    <a href="meus-cursos.php" class="text-sm text-blue-600 hover:text-blue-800 font-medium">
                        Ver meus cursos <i class="fas fa-arrow-right ml-1"></i>
                    </a>
                </div>
            </div>
            
            <!-- Materiais Partilhados -->
            <div class="bg-white rounded-xl shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-500">Materiais Partilhados</p>
                        <p class="text-3xl font-bold text-green-600"><?= $total_materiais ?></p>
                    </div>
                    <div class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-file-alt text-green-600 text-xl"></i>
                    </div>
                </div>
                <div class="mt-4 pt-4 border-t border-gray-100">
                    <a href="meus-materiais.php" class="text-sm text-green-600 hover:text-green-800 font-medium">
                        Ver meus materiais <i class="fas fa-arrow-right ml-1"></i>
                    </a>
                </div>
            </div>
            
            <!-- Total de Downloads -->
            <div class="bg-white rounded-xl shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-500">Total de Downloads</p>
                        <p class="text-3xl font-bold text-purple-600"><?= $total_downloads ?></p>
                    </div>
                    <div class="w-12 h-12 bg-purple-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-download text-purple-600 text-xl"></i>
                    </div>
                </div>
                <div class="mt-4 pt-4 border-t border-gray-100">
                    <a href="estatisticas.php" class="text-sm text-purple-600 hover:text-purple-800 font-medium">
                        Ver estatísticas <i class="fas fa-arrow-right ml-1"></i>
                    </a>
                </div>
            </div>
        </div>
        
        <!-- Conteúdo em duas colunas -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <!-- Últimos Materiais -->
            <div class="bg-white rounded-xl shadow p-6">
                <div class="flex justify-between items-center mb-6">
                    <h3 class="text-lg font-semibold text-gray-900">Últimos Materiais Partilhados</h3>
                    <a href="/unishare/materiais/upload.php" 
                       class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition text-sm font-medium">
                        <i class="fas fa-plus mr-1"></i> Novo
                    </a>
                </div>
                
                <?php if (empty($recent_materiais)): ?>
                    <div class="text-center py-8">
                        <i class="fas fa-file-alt text-gray-300 text-4xl mb-4"></i>
                        <p class="text-gray-500">Ainda não partilhou materiais.</p>
                        <a href="/unishare/materiais/upload.php" 
                           class="inline-block mt-4 px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition">
                            <i class="fas fa-upload mr-1"></i> Partilhar primeiro material
                        </a>
                    </div>
                <?php else: ?>
                    <div class="space-y-4">
                        <?php foreach ($recent_materiais as $material): ?>
                        <div class="flex items-center justify-between p-4 border border-gray-200 rounded-lg hover:border-green-300 transition">
                            <div class="flex-1">
                                <h4 class="font-medium text-gray-900 mb-1">
                                    <?= htmlspecialchars($material['titulo']) ?>
                                </h4>
                                <div class="flex items-center text-sm text-gray-500">
                                    <i class="fas fa-book mr-1"></i>
                                    <span><?= htmlspecialchars($material['curso_nome']) ?></span>
                                    <span class="mx-2">•</span>
                                    <i class="fas fa-calendar mr-1"></i>
                                    <span><?= date('d/m/Y', strtotime($material['data_upload'])) ?></span>
                                </div>
                            </div>
                            <div class="ml-4">
                                <a href="/unishare/materiais/visualizar.php?id=<?= $material['id_material'] ?>" 
                                   class="text-blue-600 hover:text-blue-800">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Meus Cursos -->
            <div class="bg-white rounded-xl shadow p-6">
                <div class="flex justify-between items-center mb-6">
                    <h3 class="text-lg font-semibold text-gray-900">Meus Cursos</h3>
                    <a href="/unishare/cursos/criar.php" 
                       class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-sm font-medium">
                        <i class="fas fa-plus mr-1"></i> Novo
                    </a>
                </div>
                
                <?php if (empty($my_cursos)): ?>
                    <div class="text-center py-8">
                        <i class="fas fa-book text-gray-300 text-4xl mb-4"></i>
                        <p class="text-gray-500">Ainda não tem cursos associados.</p>
                        <a href="/unishare/cursos/criar.php" 
                           class="inline-block mt-4 px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                            <i class="fas fa-plus-circle mr-1"></i> Criar primeiro curso
                        </a>
                    </div>
                <?php else: ?>
                    <div class="space-y-4">
                        <?php foreach ($my_cursos as $curso): ?>
                        <div class="flex items-center justify-between p-4 border border-gray-200 rounded-lg hover:border-blue-300 transition">
                            <div class="flex-1">
                                <h4 class="font-medium text-gray-900 mb-1">
                                    <?= htmlspecialchars($curso['nome']) ?>
                                </h4>
                                <?php if (!empty($curso['descricao'])): ?>
                                <p class="text-sm text-gray-500 line-clamp-2">
                                    <?= htmlspecialchars($curso['descricao']) ?>
                                </p>
                                <?php endif; ?>
                            </div>
                            <div class="ml-4 flex space-x-2">
                                <a href="/unishare/cursos/detalhe.php?id=<?= $curso['id_curso'] ?>" 
                                   class="text-blue-600 hover:text-blue-800">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="/unishare/cursos/editar.php?id=<?= $curso['id_curso'] ?>" 
                                   class="text-green-600 hover:text-green-800">
                                    <i class="fas fa-edit"></i>
                                </a>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Ações Rápidas -->
        <div class="mt-8 grid grid-cols-1 md:grid-cols-3 gap-6">
            <a href="/unishare/materiais/upload.php" 
               class="bg-white rounded-xl shadow p-6 hover:shadow-lg transition flex flex-col items-center text-center">
                <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mb-4">
                    <i class="fas fa-upload text-green-600 text-2xl"></i>
                </div>
                <h3 class="text-lg font-semibold text-gray-900 mb-2">Partilhar Material</h3>
                <p class="text-sm text-gray-600">Partilhe novos materiais com os alunos</p>
            </a>
            
            <a href="/unishare/cursos/criar.php" 
               class="bg-white rounded-xl shadow p-6 hover:shadow-lg transition flex flex-col items-center text-center">
                <div class="w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center mb-4">
                    <i class="fas fa-chalkboard-teacher text-blue-600 text-2xl"></i>
                </div>
                <h3 class="text-lg font-semibold text-gray-900 mb-2">Criar Curso</h3>
                <p class="text-sm text-gray-600">Crie um novo curso académico</p>
            </a>
            
            <a href="estatisticas.php" 
               class="bg-white rounded-xl shadow p-6 hover:shadow-lg transition flex flex-col items-center text-center">
                <div class="w-16 h-16 bg-purple-100 rounded-full flex items-center justify-center mb-4">
                    <i class="fas fa-chart-line text-purple-600 text-2xl"></i>
                </div>
                <h3 class="text-lg font-semibold text-gray-900 mb-2">Estatísticas</h3>
                <p class="text-sm text-gray-600">Veja o desempenho dos seus materiais</p>
            </a>
        </div>
    </main>
    
    <?php include(__DIR__ . '/../footer.php'); ?>
</body>
</html>