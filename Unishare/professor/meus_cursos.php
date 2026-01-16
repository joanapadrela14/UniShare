<?php
// professor/meus_cursos.php
require_once __DIR__ . '/../includes/auth_professor.php';

$title = "Meus Cursos - UniShare";

try {
    // Obter cursos onde o professor é responsável
    $stmt = $pdo->prepare("
        SELECT c.*, 
               (SELECT COUNT(*) FROM curso_inscricoes ci WHERE ci.id_curso = c.id_curso) as total_alunos,
               (SELECT COUNT(*) FROM materiais m WHERE m.id_curso = c.id_curso) as total_materiais
        FROM cursos c
        LEFT JOIN curso_professores cp ON c.id_curso = cp.id_curso
        WHERE cp.id_professor = ? OR c.criado_por = ?
        ORDER BY c.nome ASC
    ");
    $stmt->execute([$_SESSION['user_id'], $_SESSION['user_id']]);
    $cursos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Obter estatísticas gerais
    $stmt_stats = $pdo->prepare("
        SELECT 
            COUNT(DISTINCT c.id_curso) as total_cursos,
            SUM((SELECT COUNT(*) FROM curso_inscricoes ci WHERE ci.id_curso = c.id_curso)) as total_alunos_todos,
            SUM((SELECT COUNT(*) FROM materiais m WHERE m.id_curso = c.id_curso)) as total_materiais_todos
        FROM cursos c
        LEFT JOIN curso_professores cp ON c.id_curso = cp.id_curso
        WHERE cp.id_professor = ? OR c.criado_por = ?
    ");
    $stmt_stats->execute([$_SESSION['user_id'], $_SESSION['user_id']]);
    $stats = $stmt_stats->fetch(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $error = "Erro ao carregar cursos: " . $e->getMessage();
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
        <h1 class="text-3xl font-bold text-gray-800 mb-2">Meus Cursos</h1>
        <p class="text-gray-600 mb-8">Gerencie os cursos onde é professor responsável</p>
        
        <!-- Estatísticas -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="p-3 rounded-full bg-blue-100 text-blue-600 mr-4">
                        <i class="fas fa-book text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">Total de Cursos</p>
                        <p class="text-2xl font-bold"><?= $stats['total_cursos'] ?? 0 ?></p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="p-3 rounded-full bg-green-100 text-green-600 mr-4">
                        <i class="fas fa-users text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">Total de Alunos</p>
                        <p class="text-2xl font-bold"><?= $stats['total_alunos_todos'] ?? 0 ?></p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="p-3 rounded-full bg-purple-100 text-purple-600 mr-4">
                        <i class="fas fa-file-alt text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">Materiais Partilhados</p>
                        <p class="text-2xl font-bold"><?= $stats['total_materiais_todos'] ?? 0 ?></p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Lista de Cursos -->
        <div class="bg-white rounded-lg shadow">
            <div class="p-6 border-b flex justify-between items-center">
                <h2 class="text-xl font-bold text-gray-800">Cursos</h2>
                <a href="/unishare/cursos/criar.php" 
                   class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition font-medium">
                    <i class="fas fa-plus mr-2"></i> Criar Novo Curso
                </a>
            </div>
            
            <div class="p-6">
                <?php if (empty($cursos)): ?>
                    <div class="text-center py-12">
                        <i class="fas fa-book-open text-5xl text-gray-300 mb-4"></i>
                        <p class="text-gray-500 text-lg mb-2">Não tem cursos atribuídos</p>
                        <p class="text-gray-400">Crie um novo curso ou peça a um administrador para o associar a um curso existente.</p>
                    </div>
                <?php else: ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        <?php foreach ($cursos as $curso): ?>
                        <div class="border rounded-lg p-6 hover:shadow-lg transition">
                            <div class="flex justify-between items-start mb-4">
                                <h3 class="font-bold text-lg text-gray-800"><?= htmlspecialchars($curso['nome']) ?></h3>
                                <span class="px-2 py-1 text-xs bg-green-100 text-green-800 rounded-full">
                                    <?= htmlspecialchars($curso['departamento']) ?>
                                </span>
                            </div>
                            
                            <p class="text-gray-600 text-sm mb-4"><?= htmlspecialchars($curso['descricao']) ?></p>
                            
                            <div class="flex justify-between text-sm text-gray-500 mb-6">
                                <div class="flex items-center">
                                    <i class="fas fa-users mr-1"></i>
                                    <span><?= $curso['total_alunos'] ?> alunos</span>
                                </div>
                                <div class="flex items-center">
                                    <i class="fas fa-file-alt mr-1"></i>
                                    <span><?= $curso['total_materiais'] ?> materiais</span>
                                </div>
                            </div>
                            
                            <div class="flex space-x-2">
                                <a href="/unishare/cursos/visualizar.php?id=<?= $curso['id_curso'] ?>" 
                                   class="flex-1 text-center bg-green-600 text-white py-2 rounded-lg hover:bg-green-700 transition">
                                    <i class="fas fa-eye mr-1"></i> Ver Curso
                                </a>
                                <a href="/unishare/materiais/?curso=<?= $curso['id_curso'] ?>" 
                                   class="flex-1 text-center bg-blue-600 text-white py-2 rounded-lg hover:bg-blue-700 transition">
                                    <i class="fas fa-file-alt mr-1"></i> Materiais
                                </a>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <?php include(__DIR__ . '/../includes/footer.php'); ?>
</body>
</html>