<?php
// aluno/dashboard.php - Dashboard do Aluno
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/db.php';

// Verificar se é aluno (ou superior)
$session->requireAuth();
$user_id = $session->getUserInfo()['id'];

// Buscar estatísticas do aluno
try {
    // Cursos disponíveis (todos)
    $stmt_cursos = $pdo->query("SELECT COUNT(*) as total FROM cursos");
    $total_cursos = $stmt_cursos->fetch()['total'];
    
    // Materiais descarregados pelo aluno (precisa da tabela downloads)
    // Por enquanto, vamos contar materiais visualizados
    $stmt_materiais = $pdo->prepare("
        SELECT COUNT(DISTINCT m.id_material) as total 
        FROM comentarios c
        JOIN materiais m ON c.id_material = m.id_material
        WHERE c.id_utilizador = ?
    ");
    $stmt_materiais->execute([$user_id]);
    $total_interagidos = $stmt_materiais->fetch()['total'];
    
    // Últimos materiais visualizados
    $stmt_recent = $pdo->prepare("
        SELECT DISTINCT m.*, c.nome as curso_nome
        FROM comentarios cm
        JOIN materiais m ON cm.id_material = m.id_material
        JOIN cursos c ON m.id_curso = c.id_curso
        WHERE cm.id_utilizador = ?
        ORDER BY cm.data_comentario DESC 
        LIMIT 5
    ");
    $stmt_recent->execute([$user_id]);
    $recent_materiais = $stmt_recent->fetchAll();
    
    // Cursos recomendados (baseados em materiais visualizados)
    $stmt_recommended = $pdo->prepare("
        SELECT DISTINCT c.* 
        FROM cursos c
        JOIN materiais m ON c.id_curso = m.id_curso
        JOIN comentarios cm ON m.id_material = cm.id_material
        WHERE cm.id_utilizador = ?
        ORDER BY c.criado_em DESC
        LIMIT 3
    ");
    $stmt_recommended->execute([$user_id]);
    $recommended_cursos = $stmt_recommended->fetchAll();
    
} catch (PDOException $e) {
    error_log("Erro ao buscar estatísticas do aluno: " . $e->getMessage());
    $total_cursos = $total_interagidos = 0;
    $recent_materiais = $recommended_cursos = [];
}

$title = "Dashboard do Aluno - UniShare";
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
            <h1 class="text-3xl font-bold text-gray-900">Bem-vindo, <?= htmlspecialchars($session->getUserInfo()['nome']) ?>!</h1>
            <p class="text-gray-600">Explore materiais e cursos académicos</p>
        </div>
        
        <!-- Estatísticas -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
            <!-- Cursos Disponíveis -->
            <div class="bg-white rounded-xl shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-500">Cursos Disponíveis</p>
                        <p class="text-3xl font-bold text-blue-600"><?= $total_cursos ?></p>
                    </div>
                    <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-book text-blue-600 text-xl"></i>
                    </div>
                </div>
                <div class="mt-4 pt-4 border-t border-gray-100">
                    <a href="/unishare/cursos/" class="text-sm text-blue-600 hover:text-blue-800 font-medium">
                        Explorar cursos <i class="fas fa-arrow-right ml-1"></i>
                    </a>
                </div>
            </div>
            
            <!-- Materiais Interagidos -->
            <div class="bg-white rounded-xl shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-500">Materiais Interagidos</p>
                        <p class="text-3xl font-bold text-green-600"><?= $total_interagidos ?></p>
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
        </div>
        
        <!-- Conteúdo em duas colunas -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <!-- Materiais Recentes -->
            <div class="bg-white rounded-xl shadow p-6">
                <div class="flex justify-between items-center mb-6">
                    <h3 class="text-lg font-semibold text-gray-900">Materiais Recentes</h3>
                    <a href="/unishare/materiais/" 
                       class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition text-sm font-medium">
                        Ver todos
                    </a>
                </div>
                
                <?php if (empty($recent_materiais)): ?>
                    <div class="text-center py-8">
                        <i class="fas fa-book-open text-gray-300 text-4xl mb-4"></i>
                        <p class="text-gray-500">Ainda não interagiu com materiais.</p>
                        <a href="/unishare/materiais/" 
                           class="inline-block mt-4 px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition">
                            <i class="fas fa-search mr-1"></i> Explorar materiais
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
                                    <i class="fas fa-user mr-1"></i>
                                    <span>Professor</span>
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
            
            <!-- Cursos Recomendados -->
            <div class="bg-white rounded-xl shadow p-6">
                <div class="flex justify-between items-center mb-6">
                    <h3 class="text-lg font-semibold text-gray-900">Cursos Recomendados</h3>
                    <a href="/unishare/cursos/" 
                       class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-sm font-medium">
                        Explorar
                    </a>
                </div>
                
                <?php if (empty($recommended_cursos)): ?>
                    <div class="text-center py-8">
                        <i class="fas fa-book text-gray-300 text-4xl mb-4"></i>
                        <p class="text-gray-500">Explore cursos para receber recomendações.</p>
                        <a href="/unishare/cursos/" 
                           class="inline-block mt-4 px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                            <i class="fas fa-book-open mr-1"></i> Ver cursos
                        </a>
                    </div>
                <?php else: ?>
                    <div class="space-y-4">
                        <?php foreach ($recommended_cursos as $curso): ?>
                        <div class="p-4 border border-gray-200 rounded-lg hover:border-blue-300 transition">
                            <h4 class="font-medium text-gray-900 mb-2">
                                <?= htmlspecialchars($curso['nome']) ?>
                            </h4>
                            <?php if (!empty($curso['descricao'])): ?>
                            <p class="text-sm text-gray-500 mb-3 line-clamp-2">
                                <?= htmlspecialchars($curso['descricao']) ?>
                            </p>
                            <?php endif; ?>
                            <div class="flex justify-between items-center">
                                <span class="text-xs text-gray-500">
                                    <i class="fas fa-calendar mr-1"></i>
                                    <?= date('d/m/Y', strtotime($curso['criado_em'])) ?>
                                </span>
                                <a href="/unishare/cursos/detalhe.php?id=<?= $curso['id_curso'] ?>" 
                                   class="text-sm text-blue-600 hover:text-blue-800 font-medium">
                                    Ver curso <i class="fas fa-arrow-right ml-1"></i>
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
            <a href="/unishare/cursos/" 
               class="bg-white rounded-xl shadow p-6 hover:shadow-lg transition flex flex-col items-center text-center">
                <div class="w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center mb-4">
                    <i class="fas fa-book text-blue-600 text-2xl"></i>
                </div>
                <h3 class="text-lg font-semibold text-gray-900 mb-2">Explorar Cursos</h3>
                <p class="text-sm text-gray-600">Descubra novos cursos académicos</p>
            </a>
            
            <a href="/unishare/materiais/" 
               class="bg-white rounded-xl shadow p-6 hover:shadow-lg transition flex flex-col items-center text-center">
                <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mb-4">
                    <i class="fas fa-file-alt text-green-600 text-2xl"></i>
                </div>
                <h3 class="text-lg font-semibold text-gray-900 mb-2">Buscar Materiais</h3>
                <p class="text-sm text-gray-600">Encontre materiais de estudo</p>
            </a>
            
            <a href="favoritos.php" 
               class="bg-white rounded-xl shadow p-6 hover:shadow-lg transition flex flex-col items-center text-center">
                <div class="w-16 h-16 bg-yellow-100 rounded-full flex items-center justify-center mb-4">
                    <i class="fas fa-star text-yellow-600 text-2xl"></i>
                </div>
                <h3 class="text-lg font-semibold text-gray-900 mb-2">Meus Favoritos</h3>
                <p class="text-sm text-gray-600">Aceda aos seus materiais guardados</p>
            </a>
        </div>
    </main>
    
    <?php include(__DIR__ . '/../footer.php'); ?>
</body>
</html>