<?php
// CORREÇÃO: Iniciar sessão no TOPO do arquivo
session_start();
require_once 'includes/db.php';

$title = "UniShare - Partilha de Materiais Universitários";
$user = null;

// CORREÇÃO: Verificar se user_id existe antes de usar
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    
    try {
        $stmt = $pdo->prepare("SELECT nome, tipo FROM utilizadores WHERE id_utilizador = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Erro ao buscar usuário: " . $e->getMessage());
    }

    // Buscar cursos em destaque
    try {
        $stmtCursos = $pdo->query("SELECT id_curso, nome, descricao FROM cursos ORDER BY id_curso DESC LIMIT 4");
        $cursos = $stmtCursos->fetchAll();
    } catch (PDOException $e) {
        error_log("Erro ao buscar cursos: " . $e->getMessage());
        $cursos = [];
    }
} else {
    $cursos = []; // Array vazio se não estiver logado
}

// CORREÇÃO: Adicionar função truncate_text se não existir
if (!function_exists('truncate_text')) {
    function truncate_text($text, $length = 100) {
        if (strlen($text) > $length) {
            return substr($text, 0, $length) . '...';
        }
        return $text;
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8" />
    <title><?= $title ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .hero-section {
            background: linear-gradient(135deg, #059669 0%, #065f46 100%);
            color: white;
            padding: 4rem 1rem;
            border-radius: 1rem;
            margin-bottom: 2rem;
        }
        .curso-card {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border: 1px solid #e5e7eb;
        }
        .curso-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(5, 150, 105, 0.1);
            border-color: #059669;
        }
        .curso-imagem-placeholder {
            background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%);
            height: 160px;
            border-radius: 0.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .stats-card {
            background: white;
            border-radius: 0.75rem;
            padding: 1.5rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            border: 1px solid #e5e7eb;
        }
    </style>
</head>
<body class="bg-gray-50 min-h-screen flex flex-col">
    <?php 
    // Verificar se o header.php existe antes de incluir
    if (file_exists('header.php')) {
        include('header.php');
    } else {
        // Header básico se o arquivo não existir
        echo '<header class="bg-white shadow py-4">
                <div class="max-w-7xl mx-auto px-4">
                    <a href="/unishare/index.php" class="text-xl font-bold text-gray-800">UniShare</a>
                </div>
              </header>';
    }
    ?>

    <main class="flex-grow max-w-7xl mx-auto px-4 py-8">
        <!-- Hero Section -->
        <section class="hero-section text-center">
            <h1 class="text-4xl md:text-5xl font-bold mb-4">Bem-vindo à UniShare</h1>
            <p class="text-xl mb-8 max-w-3xl mx-auto">
                Partilha de materiais universitários, colaboração académica e aprendizagem em comunidade.
            </p>
            <div class="flex flex-col sm:flex-row gap-4 justify-center">
                <a href="cursos/index.php"
                class="inline-block bg-white text-green-700 font-semibold px-6 py-3 rounded-lg hover:bg-gray-50 transition shadow-lg">
                    <i class="fas fa-book mr-2"></i>Explorar Cursos
                </a>
                <?php if (!$user): ?>
                <a href="auth/register.php"
                class="inline-block bg-white text-green-700 font-semibold px-6 py-3 rounded-lg hover:bg-gray-50 transition shadow-lg">
                    <i class="fas fa-user-plus mr-2"></i>Juntar-se à Comunidade
                </a>
                <?php endif; ?>
            </div>
        </section>

        <!-- Estatísticas -->
        <?php if ($user): ?>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-12">
            <div class="stats-card">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center mr-4">
                        <i class="fas fa-graduation-cap text-green-600 text-xl"></i>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-gray-800">Meus Cursos</h3>
                        <p class="text-2xl font-bold text-gray-900">
                            <?php 
                            try {
                                if ($user['tipo'] === 'professor' || $user['tipo'] === 'administrador') {
                                    $stmt = $pdo->prepare("SELECT COUNT(DISTINCT id_curso) as count FROM professores_cursos WHERE id_professor = ?");
                                    $stmt->execute([$user_id]);
                                } else {
                                    $stmt = $pdo->prepare("SELECT COUNT(DISTINCT m.id_curso) as count FROM materiais m WHERE m.id_utilizador = ?");
                                    $stmt->execute([$user_id]);
                                }
                                $result = $stmt->fetch();
                                echo $result['count'] ?? '0';
                            } catch (Exception $e) {
                                echo '0';
                            }
                            ?>
                        </p>
                    </div>
                </div>
            </div>
            
            <div class="stats-card">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center mr-4">
                        <i class="fas fa-file-alt text-blue-600 text-xl"></i>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-gray-800">Meus Materiais</h3>
                        <p class="text-2xl font-bold text-gray-900">
                            <?php 
                            try {
                                $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM materiais WHERE id_utilizador = ?");
                                $stmt->execute([$user_id]);
                                $result = $stmt->fetch();
                                echo $result['count'] ?? '0';
                            } catch (Exception $e) {
                                echo '0';
                            }
                            ?>
                        </p>
                    </div>
                </div>
            </div>
            
            <div class="stats-card">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center mr-4">
                        <i class="fas fa-users text-purple-600 text-xl"></i>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-gray-800">Comunidade</h3>
                        <p class="text-2xl font-bold text-gray-900">
                            <?php 
                            try {
                                $stmt = $pdo->query("SELECT COUNT(*) as count FROM utilizadores");
                                $result = $stmt->fetch();
                                echo $result['count'] ?? '0';
                            } catch (Exception $e) {
                                echo '0';
                            }
                            ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Cursos em Destaque -->
        <section class="mb-12">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-2xl font-bold text-gray-900">Cursos em Destaque</h2>
                <a href="cursos/index.php" class="text-green-600 hover:text-green-800 font-medium">
                    Ver todos os cursos <i class="fas fa-arrow-right ml-1"></i>
                </a>
            </div>
            
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                <?php if (!empty($cursos)): ?>
                    <?php foreach ($cursos as $curso): ?>
                        <div class="curso-card bg-white p-6 rounded-xl">
                            <div class="curso-imagem-placeholder mb-4">
                                <i class="fas fa-graduation-cap text-green-500 text-5xl"></i>
                            </div>
                            <h3 class="font-bold text-lg text-gray-900 mb-2"><?= htmlspecialchars($curso['nome']) ?></h3>
                            <p class="text-gray-600 mb-4 text-sm"><?= truncate_text($curso['descricao'] ?? '', 80) ?></p>
                            <a href="cursos/detalhes.php?id=<?= $curso['id_curso'] ?>"
                            class="text-green-600 font-medium hover:text-green-800 inline-flex items-center">
                                Aceder ao curso
                                <i class="fas fa-arrow-right ml-2"></i>
                            </a>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <!-- Cursos padrão se não houver cursos na BD -->
                    <div class="curso-card bg-white p-6 rounded-xl">
                        <div class="curso-imagem-placeholder mb-4">
                            <i class="fas fa-comments text-blue-500 text-5xl"></i>
                        </div>
                        <h3 class="font-bold text-lg text-gray-900 mb-2">Comunicação na Web</h3>
                        <p class="text-gray-600 mb-4 text-sm">Não te deixes enganar, aqui é Marketing</p>
                        <a href="#" class="text-green-600 font-medium hover:text-green-800 inline-flex items-center">
                            Saiba mais <i class="fas fa-arrow-right ml-2"></i>
                        </a>
                    </div>
                    
                    <div class="curso-card bg-white p-6 rounded-xl">
                        <div class="curso-imagem-placeholder mb-4">
                            <i class="fas fa-heart text-green-500 text-5xl"></i>
                        </div>
                        <h3 class="font-bold text-lg text-gray-900 mb-2">Medicina</h3>
                        <p class="text-gray-600 mb-4 text-sm">Connosco aprendes mais sobre o teu corpo</p>
                        <a href="#" class="text-green-600 font-medium hover:text-green-800 inline-flex items-center">
                            Saiba mais <i class="fas fa-arrow-right ml-2"></i>
                        </a>
                    </div>
                    
                    <div class="curso-card bg-white p-6 rounded-xl">
                        <div class="curso-imagem-placeholder mb-4">
                            <i class="fas fa-chart-line text-purple-500 text-5xl"></i>
                        </div>
                        <h3 class="font-bold text-lg text-gray-900 mb-2">Contabilidade</h3>
                        <p class="text-gray-600 mb-4 text-sm">Aprende a mexer nos milhões... nem que seja só no Excel</p>
                        <a href="#" class="text-green-600 font-medium hover:text-green-800 inline-flex items-center">
                            Saiba mais <i class="fas fa-arrow-right ml-2"></i>
                        </a>
                    </div>
                  
                <?php endif; ?>
            </div>
        </section>

        <!-- Como funciona -->
        <section class="bg-white rounded-xl shadow p-8 mb-12">
            <h2 class="text-2xl font-bold text-gray-900 mb-8 text-center">Como Funciona a UniShare</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <div class="text-center">
                    <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-user-plus text-green-600 text-2xl"></i>
                    </div>
                    <h3 class="font-semibold text-lg mb-2">1. Regista-te</h3>
                    <p class="text-gray-600">Cria uma conta gratuita como estudante ou professor.</p>
                </div>
                <div class="text-center">
                    <div class="w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-book text-blue-600 text-2xl"></i>
                    </div>
                    <h3 class="font-semibold text-lg mb-2">2. Explora Cursos</h3>
                    <p class="text-gray-600">Encontra cursos da tua área ou cria os teus próprios.</p>
                </div>
                <div class="text-center">
                    <div class="w-16 h-16 bg-purple-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-share-alt text-purple-600 text-2xl"></i>
                    </div>
                    <h3 class="font-semibold text-lg mb-2">3. Partilha Conhecimento</h3>
                    <p class="text-gray-600">Partilha e descobre materiais de estudo com a comunidade.</p>
                </div>
            </div>
        </section>
    </main>
    
    <?php 
    // Verificar se o footer.php existe antes de incluir
    if (file_exists('footer.php')) {
        include('footer.php');
    } else {
        // Footer básico
        echo '<footer class="bg-gray-800 text-white py-8">
                <div class="max-w-7xl mx-auto px-4 text-center">
                    <p>&copy; ' . date('Y') . ' UniShare. Todos os direitos reservados.</p>
                </div>
              </footer>';
    }
    ?>
    
    <script>
        // Animações simples para os cards
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.curso-card');
            cards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-5px)';
                });
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });
        });
    </script>
</body>
</html>