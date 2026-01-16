<?php
// perfil.php
session_start();
require_once __DIR__ . '/includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: /unishare/auth/login.php");
    exit();
}

$title = "Meu Perfil - UniShare";

// Obter informações do utilizador
try {
    $stmt = $pdo->prepare("
        SELECT u.*, 
               (SELECT COUNT(*) FROM materiais m WHERE m.id_utilizador = u.id_utilizador) as total_materiais,
               (SELECT COUNT(*) FROM downloads d WHERE d.id_utilizador = u.id_utilizador) as total_downloads,
               (SELECT COUNT(*) FROM favoritos f WHERE f.id_utilizador = u.id_utilizador) as total_favoritos
        FROM utilizadores u
        WHERE u.id_utilizador = ?
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        header("Location: /unishare/auth/login.php");
        exit();
    }
    
    // Obter atividades recentes
    $stmt_activities = $pdo->prepare("
        SELECT * FROM atividades 
        WHERE id_utilizador = ? 
        ORDER BY data DESC 
        LIMIT 10
    ");
    $stmt_activities->execute([$_SESSION['user_id']]);
    $atividades = $stmt_activities->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $error = "Erro ao carregar perfil: " . $e->getMessage();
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
    <?php include(__DIR__ . '/includes/header.php'); ?>
    
    <div class="container mx-auto px-4 py-8">
        <h1 class="text-3xl font-bold text-gray-800 mb-8">Meu Perfil</h1>
        
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Informações do Perfil -->
            <div class="lg:col-span-2">
                <div class="bg-white rounded-lg shadow">
                    <div class="p-6 border-b">
                        <h2 class="text-xl font-bold text-gray-800">Informações Pessoais</h2>
                    </div>
                    <div class="p-6">
                        <div class="flex flex-col md:flex-row items-start md:items-center mb-8">
                            <div class="mb-4 md:mb-0 md:mr-8">
                                <div class="w-32 h-32 bg-green-600 text-white rounded-full flex items-center justify-center text-4xl font-bold">
                                    <?= strtoupper(substr($user['nome'], 0, 1)) ?>
                                </div>
                            </div>
                            <div class="flex-1">
                                <h3 class="text-2xl font-bold text-gray-800 mb-2"><?= htmlspecialchars($user['nome']) ?></h3>
                                <div class="flex items-center space-x-4 mb-4">
                                    <span class="px-3 py-1 text-sm rounded-full 
                                        <?= $user['tipo'] == 'administrador' ? 'bg-red-100 text-red-800' : 
                                           ($user['tipo'] == 'professor' ? 'bg-blue-100 text-blue-800' : 'bg-green-100 text-green-800') ?>">
                                        <?= ucfirst($user['tipo']) ?>
                                    </span>
                                    <span class="flex items-center text-gray-600">
                                        <i class="fas fa-coins text-yellow-500 mr-1"></i>
                                        <?= $user['pontos'] ?> pontos
                                    </span>
                                </div>
                                <p class="text-gray-600">
                                    <i class="fas fa-envelope mr-2"></i>
                                    <?= htmlspecialchars($user['email']) ?>
                                </p>
                                <p class="text-gray-600 mt-2">
                                    <i class="fas fa-calendar-alt mr-2"></i>
                                    Membro desde <?= date('d/m/Y', strtotime($user['data_registo'])) ?>
                                </p>
                            </div>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-8">
                            <div class="bg-gray-50 p-4 rounded-lg text-center">
                                <p class="text-2xl font-bold text-gray-800"><?= $user['total_materiais'] ?></p>
                                <p class="text-sm text-gray-600">Materiais Partilhados</p>
                            </div>
                            <div class="bg-gray-50 p-4 rounded-lg text-center">
                                <p class="text-2xl font-bold text-gray-800"><?= $user['total_downloads'] ?></p>
                                <p class="text-sm text-gray-600">Descarregamentos</p>
                            </div>
                            <div class="bg-gray-50 p-4 rounded-lg text-center">
                                <p class="text-2xl font-bold text-gray-800"><?= $user['total_favoritos'] ?></p>
                                <p class="text-sm text-gray-600">Favoritos</p>
                            </div>
                        </div>
                        
                        <div class="border-t pt-6">
                            <h4 class="text-lg font-bold text-gray-800 mb-4">Biografia</h4>
                            <?php if ($user['biografia']): ?>
                                <p class="text-gray-600"><?= htmlspecialchars($user['biografia']) ?></p>
                            <?php else: ?>
                                <p class="text-gray-500 italic">Nenhuma biografia definida.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Atividades Recentes -->
                <div class="mt-8 bg-white rounded-lg shadow">
                    <div class="p-6 border-b">
                        <h2 class="text-xl font-bold text-gray-800">Atividades Recentes</h2>
                    </div>
                    <div class="p-6">
                        <?php if (empty($atividades)): ?>
                            <p class="text-gray-500 text-center py-4">Nenhuma atividade recente</p>
                        <?php else: ?>
                            <div class="space-y-4">
                                <?php foreach ($atividades as $atividade): ?>
                                <div class="flex items-start">
                                    <div class="flex-shrink-0 mr-4">
                                        <div class="w-10 h-10 bg-green-100 text-green-600 rounded-full flex items-center justify-center">
                                            <i class="fas fa-<?= 
                                                $atividade['tipo'] == 'upload' ? 'upload' : 
                                                ($atividade['tipo'] == 'download' ? 'download' : 
                                                ($atividade['tipo'] == 'favorito' ? 'star' : 'bell')) 
                                            ?>"></i>
                                        </div>
                                    </div>
                                    <div class="flex-1">
                                        <p class="text-gray-800"><?= htmlspecialchars($atividade['descricao']) ?></p>
                                        <p class="text-sm text-gray-500 mt-1">
                                            <?= date('d/m/Y H:i', strtotime($atividade['data'])) ?>
                                        </p>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Ações Rápidas -->
            <div>
                <div class="bg-white rounded-lg shadow mb-6">
                    <div class="p-6 border-b">
                        <h2 class="text-xl font-bold text-gray-800">Ações Rápidas</h2>
                    </div>
                    <div class="p-6">
                        <div class="space-y-4">
                            <a href="/unishare/configuracoes.php" 
                               class="flex items-center p-3 bg-blue-50 hover:bg-blue-100 rounded-lg transition">
                                <i class="fas fa-cog text-blue-600 mr-3"></i>
                                <span class="font-medium text-blue-800">Configurações da Conta</span>
                            </a>
                            
                            <a href="/unishare/materiais/upload.php" 
                               class="flex items-center p-3 bg-green-50 hover:bg-green-100 rounded-lg transition">
                                <i class="fas fa-share-alt text-green-600 mr-3"></i>
                                <span class="font-medium text-green-800">Partilhar Material</span>
                            </a>
                            
                            <?php if ($_SESSION['user_tipo'] == 'aluno'): ?>
                            <a href="/unishare/aluno/cursos_inscritos.php" 
                               class="flex items-center p-3 bg-purple-50 hover:bg-purple-100 rounded-lg transition">
                                <i class="fas fa-book-open text-purple-600 mr-3"></i>
                                <span class="font-medium text-purple-800">Gerir Inscrições</span>
                            </a>
                            <?php elseif ($_SESSION['user_tipo'] == 'professor'): ?>
                            <a href="/unishare/professor/meus_cursos.php" 
                               class="flex items-center p-3 bg-purple-50 hover:bg-purple-100 rounded-lg transition">
                                <i class="fas fa-chalkboard-teacher text-purple-600 mr-3"></i>
                                <span class="font-medium text-purple-800">Meus Cursos</span>
                            </a>
                            <?php endif; ?>
                            
                            <a href="/unishare/materiais/" 
                               class="flex items-center p-3 bg-yellow-50 hover:bg-yellow-100 rounded-lg transition">
                                <i class="fas fa-search text-yellow-600 mr-3"></i>
                                <span class="font-medium text-yellow-800">Procurar Materiais</span>
                            </a>
                        </div>
                    </div>
                </div>
                
                <!-- Pontos e Recompensas -->
                <div class="bg-white rounded-lg shadow">
                    <div class="p-6 border-b">
                        <h2 class="text-xl font-bold text-gray-800">Pontos e Recompensas</h2>
                    </div>
                    <div class="p-6">
                        <div class="text-center mb-6">
                            <div class="text-4xl font-bold text-yellow-600 mb-2"><?= $user['pontos'] ?></div>
                            <p class="text-gray-600">pontos acumulados</p>
                        </div>
                        
                        <div class="space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="text-sm text-gray-600">Partilhar material</span>
                                <span class="text-sm font-bold text-green-600">+10 pontos</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-sm text-gray-600">Material verificado</span>
                                <span class="text-sm font-bold text-green-600">+5 pontos</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-sm text-gray-600">Comentar material</span>
                                <span class="text-sm font-bold text-green-600">+2 pontos</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-sm text-gray-600">Avaliar material</span>
                                <span class="text-sm font-bold text-green-600">+1 ponto</span>
                            </div>
                        </div>
                        
                        <div class="mt-6">
                            <a href="/unishare/recompensas.php" 
                               class="block text-center bg-yellow-500 text-white py-2 rounded-lg hover:bg-yellow-600 transition">
                                Ver Recompensas Disponíveis
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <?php include(__DIR__ . '/includes/footer.php'); ?>
</body>
</html>