<?php
session_start();
require_once __DIR__ . '/../includes/db.php';

if (!isset($_GET['id'])) {
    header("Location: /unishare/cursos/");
    exit();
}

$curso_id = intval($_GET['id']);

try {
    // Buscar curso (SUA ESTRUTURA)
    $stmt = $pdo->prepare("SELECT * FROM cursos WHERE id_curso = ?");
    $stmt->execute([$curso_id]);
    $curso = $stmt->fetch();
    
    if (!$curso) {
        header("Location: /unishare/cursos/?error=Curso não encontrado");
        exit();
    }
    
    // Buscar materiais do curso (se a tabela materiais existir)
    $materiais = [];
    try {
        $stmt_materiais = $pdo->prepare("SELECT m.*, u.nome as autor 
                                        FROM materiais m 
                                        JOIN utilizadores u ON m.id_utilizador = u.id_utilizador 
                                        WHERE m.id_curso = ? 
                                        ORDER BY m.data_upload DESC");
        $stmt_materiais->execute([$curso_id]);
        $materiais = $stmt_materiais->fetchAll();
    } catch (Exception $e) {
        // Tabela materiais pode não existir ainda
        error_log("Aviso: Tabela materiais não encontrada ou erro: " . $e->getMessage());
    }
    
} catch (PDOException $e) {
    error_log("Erro ao buscar curso: " . $e->getMessage());
    header("Location: /unishare/cursos/?error=Erro ao carregar curso");
    exit();
}

$title = $curso['nome'] . " - UniShare";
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
        <!-- Breadcrumb -->
        <nav class="mb-6">
            <ol class="flex items-center space-x-2 text-sm text-gray-600">
                <li><a href="/unishare/index.php" class="hover:text-green-600">Início</a></li>
                <li><i class="fas fa-chevron-right text-gray-400"></i></li>
                <li><a href="/unishare/cursos/" class="hover:text-green-600">Cursos</a></li>
                <li><i class="fas fa-chevron-right text-gray-400"></i></li>
                <li class="font-medium text-gray-900"><?= htmlspecialchars($curso['nome']) ?></li>
            </ol>
        </nav>
        
        <!-- Cabeçalho do curso -->
        <div class="bg-white rounded-xl shadow-lg p-8 mb-8">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6">
                <div class="flex-1">
                    <h1 class="text-3xl font-bold text-gray-900 mb-2">
                        <i class="fas fa-book text-green-600 mr-2"></i>
                        <?= htmlspecialchars($curso['nome']) ?>
                    </h1>
                    <div class="flex items-center text-gray-600 text-sm">
                        <i class="fas fa-calendar-alt mr-2"></i>
                        <span>Adicionado em: <?= date('d/m/Y', strtotime($curso['criado_em'])) ?></span>
                    </div>
                </div>
                
                <?php if (isset($_SESSION['user_id'])): ?>
                <div class="mt-4 md:mt-0">
                    <a href="/unishare/materiais/upload.php?curso=<?= $curso_id ?>" 
                       class="px-6 py-3 bg-gradient-to-r from-green-600 to-green-800 text-white rounded-lg hover:from-green-700 hover:to-green-900 font-medium transition shadow-sm inline-flex items-center">
                        <i class="fas fa-upload mr-2"></i> Partilhar Material
                    </a>
                </div>
                <?php endif; ?>
            </div>
            
            <?php if (!empty($curso['descricao'])): ?>
            <div class="mt-6 p-6 bg-gray-50 rounded-lg">
                <h2 class="text-xl font-semibold text-gray-800 mb-4">
                    <i class="fas fa-info-circle text-blue-600 mr-2"></i>
                    Descrição do Curso
                </h2>
                <div class="prose max-w-none">
                    <p class="text-gray-700 leading-relaxed"><?= nl2br(htmlspecialchars($curso['descricao'])) ?></p>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Estatísticas rápidas -->
            <div class="mt-6 grid grid-cols-2 md:grid-cols-4 gap-4">
                <div class="text-center p-4 bg-green-50 rounded-lg border border-green-100">
                    <div class="text-2xl font-bold text-green-700"><?= count($materiais) ?></div>
                    <div class="text-sm text-green-600">Materiais</div>
                </div>
                <div class="text-center p-4 bg-blue-50 rounded-lg border border-blue-100">
                    <div class="text-2xl font-bold text-blue-700">
                        <?= date('Y', strtotime($curso['criado_em'])) ?>
                    </div>
                    <div class="text-sm text-blue-600">Ano</div>
                </div>
                <div class="text-center p-4 bg-purple-50 rounded-lg border border-purple-100">
                    <div class="text-2xl font-bold text-purple-700">
                        <?= isset($_SESSION['user_id']) ? 'Ativo' : 'Disponível' ?>
                    </div>
                    <div class="text-sm text-purple-600">Status</div>
                </div>
                <div class="text-center p-4 bg-yellow-50 rounded-lg border border-yellow-100">
                    <div class="text-2xl font-bold text-yellow-700">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="text-sm text-yellow-600">Comunidade</div>
                </div>
            </div>
        </div>
        
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Materiais do curso -->
            <div class="lg:col-span-2">
                <div class="bg-white rounded-xl shadow p-6">
                    <div class="flex justify-between items-center mb-6">
                        <h2 class="text-xl font-bold text-gray-900">
                            <i class="fas fa-file-alt mr-2 text-green-600"></i>
                            Materiais Disponíveis
                        </h2>
                        <?php if (isset($_SESSION['user_id'])): ?>
                        <a href="/unishare/materiais/upload.php?curso=<?= $curso_id ?>" 
                           class="text-green-600 hover:text-green-800 font-medium text-sm inline-flex items-center">
                            <i class="fas fa-plus mr-1"></i> Adicionar
                        </a>
                        <?php endif; ?>
                    </div>
                    
                    <?php if (empty($materiais)): ?>
                        <div class="text-center py-12">
                            <i class="fas fa-folder-open text-gray-300 text-5xl mb-4"></i>
                            <h3 class="text-lg font-semibold text-gray-700 mb-2">Nenhum material disponível</h3>
                            <p class="text-gray-500 mb-6">Ainda não há materiais partilhados para este curso.</p>
                            <?php if (isset($_SESSION['user_id'])): ?>
                            <a href="/unishare/materiais/upload.php?curso=<?= $curso_id ?>" 
                               class="inline-flex items-center px-6 py-3 bg-green-600 text-white rounded-lg hover:bg-green-700 transition">
                                <i class="fas fa-plus-circle mr-2"></i> Seja o primeiro a partilhar
                            </a>
                            <?php else: ?>
                            <a href="/unishare/auth/login.php" 
                               class="inline-flex items-center px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                                <i class="fas fa-sign-in-alt mr-2"></i> Entre para partilhar
                            </a>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div class="space-y-4">
                            <?php foreach ($materiais as $material): ?>
                            <div class="p-4 border border-gray-200 rounded-lg hover:border-green-500 transition duration-300 hover:shadow-md">
                                <div class="flex items-start justify-between">
                                    <div class="flex-1">
                                        <h3 class="font-semibold text-gray-900 mb-1 text-lg">
                                            <?= htmlspecialchars($material['titulo']) ?>
                                        </h3>
                                        <div class="flex flex-wrap items-center text-sm text-gray-600 gap-3 mb-2">
                                            <span class="inline-flex items-center">
                                                <i class="fas fa-user mr-1"></i>
                                                <?= htmlspecialchars($material['autor']) ?>
                                            </span>
                                            <span class="inline-flex items-center">
                                                <i class="fas fa-calendar mr-1"></i>
                                                <?= date('d/m/Y', strtotime($material['data_upload'])) ?>
                                            </span>
                                            <?php if (!empty($material['tipo'])): ?>
                                            <span class="inline-flex items-center px-2 py-1 bg-gray-100 rounded text-xs">
                                                <?= htmlspecialchars($material['tipo']) ?>
                                            </span>
                                            <?php endif; ?>
                                        </div>
                                        <?php if (!empty($material['descricao'])): ?>
                                        <p class="text-gray-600 text-sm"><?= htmlspecialchars(substr($material['descricao'], 0, 150)) ?>...</p>
                                        <?php endif; ?>
                                    </div>
                                    <div class="ml-4 flex flex-col items-center">
                                        <a href="/unishare/materiais/visualizar.php?id=<?= $material['id_material'] ?>" 
                                           class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition inline-flex items-center mb-2">
                                            <i class="fas fa-eye mr-2"></i> Ver
                                        </a>
                                        <span class="text-xs text-gray-500">
                                            <i class="fas fa-download mr-1"></i>
                                            <?= $material['downloads'] ?? 0 ?> downloads
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Ações e informações -->
            <div class="space-y-6">
                <!-- Ações rápidas -->
                <div class="bg-white rounded-xl shadow p-6">
                    <h3 class="font-semibold text-gray-800 mb-4 text-lg">
                        <i class="fas fa-bolt text-yellow-600 mr-2"></i>
                        Ações Rápidas
                    </h3>
                    <div class="space-y-3">
                        <a href="/unishare/materiais/?curso=<?= $curso_id ?>" 
                           class="block w-full text-center px-4 py-3 bg-blue-100 text-blue-700 rounded-lg hover:bg-blue-200 transition font-medium">
                            <i class="fas fa-search mr-2"></i> Explorar todos os materiais
                        </a>
                        
                        <?php if (isset($_SESSION['user_tipo']) && in_array($_SESSION['user_tipo'], ['professor', 'administrador'])): ?>
                        <a href="/unishare/cursos/editar.php?id=<?= $curso_id ?>" 
                           class="block w-full text-center px-4 py-3 bg-yellow-100 text-yellow-700 rounded-lg hover:bg-yellow-200 transition font-medium">
                            <i class="fas fa-edit mr-2"></i> Editar informações do curso
                        </a>
                        <?php endif; ?>
                        
                        <a href="/unishare/cursos/" 
                           class="block w-full text-center px-4 py-3 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition font-medium">
                            <i class="fas fa-arrow-left mr-2"></i> Voltar à lista de cursos
                        </a>
                    </div>
                </div>
                
                <!-- Informações do curso -->
                <div class="bg-white rounded-xl shadow p-6">
                    <h3 class="font-semibold text-gray-800 mb-4 text-lg">
                        <i class="fas fa-info-circle text-purple-600 mr-2"></i>
                        Informações
                    </h3>
                    <div class="space-y-4">
                        <div>
                            <h4 class="font-medium text-gray-700 mb-1">Identificador do Curso</h4>
                            <p class="text-sm text-gray-600">ID: #<?= $curso['id_curso'] ?></p>
                        </div>
                        <div>
                            <h4 class="font-medium text-gray-700 mb-1">Data de criação</h4>
                            <p class="text-sm text-gray-600"><?= date('d/m/Y H:i', strtotime($curso['criado_em'])) ?></p>
                        </div>
                        <div>
                            <h4 class="font-medium text-gray-700 mb-1">Partilhar curso</h4>
                            <div class="flex space-x-2">
                                <button onclick="shareCourse()" 
                                        class="flex-1 text-center px-3 py-2 bg-blue-50 text-blue-600 rounded hover:bg-blue-100 transition text-sm">
                                    <i class="fab fa-facebook mr-1"></i>
                                </button>
                                <button onclick="shareCourse()" 
                                        class="flex-1 text-center px-3 py-2 bg-blue-400 text-white rounded hover:bg-blue-500 transition text-sm">
                                    <i class="fab fa-twitter mr-1"></i>
                                </button>
                                <button onclick="shareCourse()" 
                                        class="flex-1 text-center px-3 py-2 bg-pink-500 text-white rounded hover:bg-pink-600 transition text-sm">
                                    <i class="fab fa-whatsapp mr-1"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
    
    <?php include(__DIR__ . '/../footer.php'); ?>
    
    <script>
        function shareCourse() {
            const courseName = "<?= addslashes($curso['nome']) ?>";
            const courseUrl = window.location.href;
            
            if (navigator.share) {
                navigator.share({
                    title: courseName,
                    text: 'Confira este curso na UniShare: ' + courseName,
                    url: courseUrl
                });
            } else {
                // Fallback para copiar URL
                navigator.clipboard.writeText(courseUrl).then(() => {
                    alert('Link do curso copiado para a área de transferência!');
                });
            }
        }
        
        // Animar entrada dos materiais
        document.addEventListener('DOMContentLoaded', function() {
            const materials = document.querySelectorAll('.hover\\:border-green-500');
            materials.forEach((material, index) => {
                material.style.opacity = '0';
                material.style.transform = 'translateY(20px)';
                
                setTimeout(() => {
                    material.style.transition = 'opacity 0.5s, transform 0.5s';
                    material.style.opacity = '1';
                    material.style.transform = 'translateY(0)';
                }, index * 100);
            });
        });
    </script>
</body>
</html>