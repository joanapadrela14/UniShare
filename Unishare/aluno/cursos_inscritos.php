<?php
// aluno/cursos_inscritos.php
require_once __DIR__ . '/../includes/auth_aluno.php';

$title = "Cursos Inscritos - UniShare";

try {
    // Obter cursos onde o aluno está inscrito
    $stmt = $pdo->prepare("
        SELECT c.*, 
               ci.data_inscricao,
               (SELECT COUNT(*) FROM curso_inscricoes ci2 WHERE ci2.id_curso = c.id_curso) as total_alunos,
               (SELECT COUNT(*) FROM materiais m WHERE m.id_curso = c.id_curso) as total_materiais,
               (SELECT COUNT(*) FROM curso_professores cp WHERE cp.id_curso = c.id_curso) as total_professores
        FROM cursos c
        INNER JOIN curso_inscricoes ci ON c.id_curso = ci.id_curso
        WHERE ci.id_utilizador = ?
        ORDER BY c.nome ASC
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $cursos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Obter todos os cursos disponíveis para inscrição
    $stmt_all = $pdo->prepare("
        SELECT c.*, 
               (SELECT COUNT(*) FROM curso_inscricoes ci2 WHERE ci2.id_curso = c.id_curso) as total_alunos
        FROM cursos c
        WHERE c.id_curso NOT IN (
            SELECT ci3.id_curso 
            FROM curso_inscricoes ci3 
            WHERE ci3.id_utilizador = ?
        )
        ORDER BY c.nome ASC
    ");
    $stmt_all->execute([$_SESSION['user_id']]);
    $cursos_disponiveis = $stmt_all->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $_SESSION['error'] = "Erro ao carregar cursos: " . $e->getMessage();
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
        <!-- Mensagens de sucesso/erro -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                <p><?= htmlspecialchars($_SESSION['success']) ?></p>
                <?php unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                <p><?= htmlspecialchars($_SESSION['error']) ?></p>
                <?php unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>
        
        <h1 class="text-3xl font-bold text-gray-800 mb-2">Cursos Inscritos</h1>
        <p class="text-gray-600 mb-8">Gerencie as suas inscrições em cursos</p>
        
        <!-- Meus Cursos -->
        <div class="bg-white rounded-lg shadow mb-8">
            <div class="p-6 border-b">
                <h2 class="text-xl font-bold text-gray-800">Meus Cursos (<?= count($cursos) ?>)</h2>
            </div>
            
            <div class="p-6">
                <?php if (empty($cursos)): ?>
                    <div class="text-center py-12">
                        <i class="fas fa-book-open text-5xl text-gray-300 mb-4"></i>
                        <p class="text-gray-500 text-lg mb-2">Não está inscrito em nenhum curso</p>
                        <p class="text-gray-400">Procure por cursos disponíveis abaixo e inscreva-se.</p>
                    </div>
                <?php else: ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        <?php foreach ($cursos as $curso): ?>
                        <div class="border rounded-lg p-6 hover:shadow-lg transition">
                            <div class="flex justify-between items-start mb-4">
                                <h3 class="font-bold text-lg text-gray-800"><?= htmlspecialchars($curso['nome']) ?></h3>
                            </div>
                            
                            <p class="text-gray-600 text-sm mb-4 line-clamp-2"><?= htmlspecialchars($curso['descricao']) ?></p>
                            
                            <div class="grid grid-cols-2 gap-3 text-sm text-gray-500 mb-6">
                                <div class="flex items-center">
                                    <i class="fas fa-users mr-2"></i>
                                    <span><?= $curso['total_alunos'] ?> alunos</span>
                                </div>
                                <div class="flex items-center">
                                    <i class="fas fa-file-alt mr-2"></i>
                                    <span><?= $curso['total_materiais'] ?> materiais</span>
                                </div>
                                <div class="flex items-center">
                                    <i class="fas fa-chalkboard-teacher mr-2"></i>
                                    <span><?= $curso['total_professores'] ?> professores</span>
                                </div>
                                <div class="flex items-center">
                                    <i class="fas fa-calendar-alt mr-2"></i>
                                    <span><?= date('d/m/Y', strtotime($curso['data_inscricao'])) ?></span>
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
                            
                            <div class="mt-4">
                                <form method="POST" action="cancelar_inscricao.php" style="display: inline;">
                                    <input type="hidden" name="curso_id" value="<?= $curso['id_curso'] ?>">
                                    <button type="submit" 
                                            onclick="return confirm('Tem certeza que deseja cancelar a inscrição no curso \'<?= htmlspecialchars($curso['nome']) ?>\'?')"
                                            class="text-sm text-red-600 hover:text-red-800">
                                        <i class="fas fa-sign-out-alt mr-1"></i> Cancelar Inscrição
                                    </button>
                                </form>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Cursos Disponíveis -->
        <div class="bg-white rounded-lg shadow">
            <div class="p-6 border-b">
                <h2 class="text-xl font-bold text-gray-800">Cursos Disponíveis (<?= count($cursos_disponiveis) ?>)</h2>
            </div>
            
            <div class="p-6">
                <?php if (empty($cursos_disponiveis)): ?>
                    <div class="text-center py-8">
                        <i class="fas fa-check-circle text-4xl text-green-500 mb-4"></i>
                        <p class="text-gray-500">Já está inscrito em todos os cursos disponíveis!</p>
                    </div>
                <?php else: ?>
                    <div class="space-y-4">
                        <?php foreach ($cursos_disponiveis as $curso): ?>
                        <div class="flex items-center justify-between p-4 border rounded-lg hover:bg-gray-50">
                            <div class="flex-1">
                                <h3 class="font-bold text-gray-800"><?= htmlspecialchars($curso['nome']) ?></h3>
                                <p class="text-sm text-gray-600 mb-2"><?= htmlspecialchars($curso['descricao']) ?></p>
                                <div class="flex items-center space-x-4 text-sm text-gray-500">
                                    <span class="flex items-center">
                                        <i class="fas fa-users mr-1"></i>
                                        <?= $curso['total_alunos'] ?> alunos inscritos
                                    </span>
                                </div>
                            </div>
                            <!-- Formulário para inscrever -->
                            <form method="POST" action="inscrever_curso.php" class="ml-4">
                                <input type="hidden" name="curso_id" value="<?= $curso['id_curso'] ?>">
                                <button type="submit" 
                                        class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition">
                                    <i class="fas fa-plus mr-2"></i> Inscrever
                                </button>
                            </form>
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