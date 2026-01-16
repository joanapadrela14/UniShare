<?php
// admin/dashboard.php
require_once __DIR__ . '/../includes/auth_admin.php';
require_once __DIR__ . '/../includes/db_connection.php';

$title = "Dashboard Administrador - UniShare";

// Inicializar variáveis
$total_users = 0;
$total_cursos = 0;
$total_materiais = 0;
$total_downloads = 0;
$recent_materiais = [];
$recent_users = [];
$error = null;

try {
    // Total de utilizadores
    $stmt_users = $pdo->query("SELECT COUNT(*) FROM utilizadores");
    $total_users = $stmt_users->fetchColumn();
    
    // Total de cursos
    $stmt_cursos = $pdo->query("SELECT COUNT(*) FROM cursos");
    $total_cursos = $stmt_cursos->fetchColumn();
    
    // Total de materiais
    $stmt_materiais = $pdo->query("SELECT COUNT(*) FROM materiais");
    $total_materiais = $stmt_materiais->fetchColumn();
    
    // Total de downloads
    $stmt_downloads = $pdo->query("SELECT COUNT(*) FROM downloads");
    $total_downloads = $stmt_downloads->fetchColumn();
    
    // Últimos 5 materiais
    $stmt_recent_materiais = $pdo->query("
        SELECT m.*, u.nome as autor, c.nome as curso_nome
        FROM materiais m
        JOIN utilizadores u ON m.id_utilizador = u.id_utilizador
        JOIN cursos c ON m.id_curso = c.id_curso
        ORDER BY m.data_upload DESC
        LIMIT 5
    ");
    $recent_materiais = $stmt_recent_materiais->fetchAll(PDO::FETCH_ASSOC);
    
    // Últimos 5 utilizadores registados
    $stmt_recent_users = $pdo->query("
        SELECT id_utilizador, nome, email, tipo, data_registo
        FROM utilizadores
        ORDER BY data_registo DESC
        LIMIT 5
    ");
    $recent_users = $stmt_recent_users->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $error = "Erro ao carregar estatísticas: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-gray-100">
    <?php include(__DIR__ . '/../includes/header.php'); ?>
    
    <div class="container mx-auto px-4 py-8">
        <?php if ($error): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                <p><?= htmlspecialchars($error) ?></p>
            </div>
        <?php endif; ?>
        
        <h1 class="text-3xl font-bold text-gray-800 mb-6">Dashboard Administrador</h1>
        
        <!-- Cards de Estatísticas -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="p-3 rounded-full bg-blue-100 text-blue-600 mr-4">
                        <i class="fas fa-users text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">Total de Utilizadores</p>
                        <p class="text-2xl font-bold"><?= $total_users ?></p>
                    </div>
                </div>
                <div class="mt-4">
                    <a href="gerir_utilizadores.php" class="text-blue-600 hover:text-blue-800 text-sm font-medium">
                        Ver todos <i class="fas fa-arrow-right ml-1"></i>
                    </a>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="p-3 rounded-full bg-green-100 text-green-600 mr-4">
                        <i class="fas fa-book text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">Total de Cursos</p>
                        <p class="text-2xl font-bold"><?= $total_cursos ?></p>
                    </div>
                </div>
                <div class="mt-4">
                    <a href="gerir_cursos.php" class="text-green-600 hover:text-green-800 text-sm font-medium">
                        Ver todos <i class="fas fa-arrow-right ml-1"></i>
                    </a>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="p-3 rounded-full bg-purple-100 text-purple-600 mr-4">
                        <i class="fas fa-file-alt text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">Total de Materiais</p>
                        <p class="text-2xl font-bold"><?= $total_materiais ?></p>
                    </div>
                </div>
                <div class="mt-4">
                    <a href="gerir_materiais.php" class="text-purple-600 hover:text-purple-800 text-sm font-medium">
                        Ver todos <i class="fas fa-arrow-right ml-1"></i>
                    </a>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="p-3 rounded-full bg-yellow-100 text-yellow-600 mr-4">
                        <i class="fas fa-download text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">Total de Downloads</p>
                        <p class="text-2xl font-bold"><?= $total_downloads ?></p>
                    </div>
                </div>
                <div class="mt-4">
                    <a href="relatorios.php" class="text-yellow-600 hover:text-yellow-800 text-sm font-medium">
                        Ver relatórios <i class="fas fa-arrow-right ml-1"></i>
                    </a>
                </div>
            </div>
        </div>
        
        <!-- Gráficos e Listas -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <!-- Últimos Materiais -->
            <div class="bg-white rounded-lg shadow">
                <div class="p-6 border-b">
                    <h2 class="text-xl font-bold text-gray-800">Materiais Recentes</h2>
                </div>
                <div class="p-6">
                    <div class="space-y-4">
                        <?php if (!empty($recent_materiais)): ?>
                            <?php foreach ($recent_materiais as $material): ?>
                            <div class="flex items-center justify-between p-3 hover:bg-gray-50 rounded-lg">
                                <div>
                                    <p class="font-medium"><?= htmlspecialchars($material['titulo']) ?></p>
                                    <p class="text-sm text-gray-500">
                                        Por <?= htmlspecialchars($material['autor']) ?> • <?= htmlspecialchars($material['curso_nome']) ?>
                                    </p>
                                </div>
                                <div class="text-sm text-gray-500">
                                    <?= date('d/m/Y', strtotime($material['data_upload'])) ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="text-gray-500 text-center py-4">Nenhum material encontrado.</p>
                        <?php endif; ?>
                    </div>
                    <div class="mt-4">
                        <a href="gerir_materiais.php" class="text-green-600 hover:text-green-800 font-medium">
                            Ver todos os materiais <i class="fas fa-arrow-right ml-1"></i>
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Últimos Utilizadores -->
            <div class="bg-white rounded-lg shadow">
                <div class="p-6 border-b">
                    <h2 class="text-xl font-bold text-gray-800">Novos Utilizadores</h2>
                </div>
                <div class="p-6">
                    <div class="space-y-4">
                        <?php if (!empty($recent_users)): ?>
                            <?php foreach ($recent_users as $user): ?>
                            <div class="flex items-center justify-between p-3 hover:bg-gray-50 rounded-lg">
                                <div class="flex items-center">
                                    <div class="w-10 h-10 bg-green-600 text-white rounded-full flex items-center justify-center mr-3">
                                        <?= strtoupper(substr($user['nome'], 0, 1)) ?>
                                    </div>
                                    <div>
                                        <p class="font-medium"><?= htmlspecialchars($user['nome']) ?></p>
                                        <p class="text-sm text-gray-500">
                                            <?= htmlspecialchars($user['email']) ?>
                                        </p>
                                    </div>
                                </div>
                                <div>
                                    <span class="px-2 py-1 text-xs rounded-full 
                                        <?= $user['tipo'] == 'administrador' ? 'bg-red-100 text-red-800' : 
                                           ($user['tipo'] == 'professor' ? 'bg-blue-100 text-blue-800' : 'bg-green-100 text-green-800') ?>">
                                        <?= ucfirst($user['tipo']) ?>
                                    </span>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="text-gray-500 text-center py-4">Nenhum utilizador encontrado.</p>
                        <?php endif; ?>
                    </div>
                    <div class="mt-4">
                        <a href="gerir_utilizadores.php" class="text-green-600 hover:text-green-800 font-medium">
                            Ver todos os utilizadores <i class="fas fa-arrow-right ml-1"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Ações Rápidas -->
        <div class="mt-8 bg-white rounded-lg shadow">
            <div class="p-6 border-b">
                <h2 class="text-xl font-bold text-gray-800">Ações Rápidas</h2>
            </div>
            <div class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <a href="gerir_utilizadores.php?action=add" 
                       class="flex items-center justify-center p-4 bg-blue-50 hover:bg-blue-100 rounded-lg transition">
                        <i class="fas fa-user-plus text-blue-600 text-xl mr-3"></i>
                        <span class="font-medium text-blue-800">Adicionar Utilizador</span>
                    </a>
                    
                    <a href="gerir_cursos.php?action=add" 
                       class="flex items-center justify-center p-4 bg-green-50 hover:bg-green-100 rounded-lg transition">
                        <i class="fas fa-book-medical text-green-600 text-xl mr-3"></i>
                        <span class="font-medium text-green-800">Criar Novo Curso</span>
                    </a>
                    
                    <a href="relatorios.php" 
                       class="flex items-center justify-center p-4 bg-purple-50 hover:bg-purple-100 rounded-lg transition">
                        <i class="fas fa-chart-pie text-purple-600 text-xl mr-3"></i>
                        <span class="font-medium text-purple-800">Gerar Relatório</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <?php include(__DIR__ . '/../includes/footer.php'); ?>
</body>
</html>