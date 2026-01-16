<?php
session_start();
require_once __DIR__ . '/../includes/db.php';

$title = "Cursos - UniShare";

// Parâmetros de pesquisa
$search = $_GET['search'] ?? '';

// Construir query (SUA ESTRUTURA)
$where = "1=1";
$params = [];

if (!empty($search)) {
    $where .= " AND (cursos.nome LIKE ? OR cursos.descricao LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
}

try {
    // Buscar cursos (SUA ESTRUTURA)
    $sql = "SELECT cursos.*, 
                   COUNT(materiais.id_material) as total_materiais 
            FROM cursos 
            LEFT JOIN materiais ON cursos.id_curso = materiais.id_curso 
            WHERE $where 
            GROUP BY cursos.id_curso 
            ORDER BY cursos.criado_em DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $cursos = $stmt->fetchAll();
    
} catch (PDOException $e) {
    // Se houver erro no JOIN, buscar apenas cursos
    try {
        $sql = "SELECT * FROM cursos WHERE $where ORDER BY criado_em DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $cursos = $stmt->fetchAll();
        
        // Adicionar contagem zero
        foreach ($cursos as &$curso) {
            $curso['total_materiais'] = 0;
        }
        
    } catch (PDOException $e2) {
        error_log("Erro ao buscar cursos: " . $e2->getMessage());
        $cursos = [];
    }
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
    <style>
        .curso-card {
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }
        
        .curso-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(5, 150, 105, 0.15);
            border-color: #10b981;
        }
        
        .badge-materiais {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            font-size: 0.75rem;
            font-weight: 600;
            border-radius: 9999px;
            background-color: #d1fae5;
            color: #065f46;
        }
    </style>
</head>
<body class="bg-gray-50 min-h-screen">
    <?php include(__DIR__ . '/../header.php'); ?>
    
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Cabeçalho -->
        <div class="mb-8">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900 mb-2">Catálogo de Cursos</h1>
                    <p class="text-gray-600">Explore todos os cursos disponíveis na UniShare</p>
                </div>
                
                <?php if (isset($_SESSION['user_tipo']) && in_array($_SESSION['user_tipo'], ['professor', 'administrador'])): ?>
                <a href="/unishare/cursos/criar.php" 
                   class="mt-4 md:mt-0 px-6 py-3 bg-gradient-to-r from-green-600 to-green-800 text-white rounded-lg hover:from-green-700 hover:to-green-900 font-medium transition shadow-sm inline-flex items-center">
                    <i class="fas fa-plus-circle mr-2"></i> Criar Novo Curso
                </a>
                <?php endif; ?>
            </div>
            
            <!-- Barra de pesquisa -->
            <div class="bg-white rounded-xl shadow p-6">
                <form method="GET" action="" class="flex flex-col md:flex-row gap-4">
                    <div class="flex-grow">
                        <div class="relative">
                            <i class="fas fa-search absolute left-4 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                            <input type="text" 
                                   name="search" 
                                   value="<?= htmlspecialchars($search) ?>"
                                   placeholder="Pesquisar cursos por nome ou descrição..."
                                   class="w-full pl-12 pr-4 py-3 border-2 border-gray-200 rounded-lg focus:border-green-500 focus:ring-2 focus:ring-green-200 transition">
                        </div>
                    </div>
                    
                    <div class="flex gap-4">
                        <button type="submit" 
                                class="px-6 py-3 bg-gradient-to-r from-green-600 to-green-800 text-white rounded-lg hover:from-green-700 hover:to-green-900 font-medium transition shadow-md inline-flex items-center">
                            <i class="fas fa-search mr-2"></i> Pesquisar
                        </button>
                        
                        <?php if (!empty($search)): ?>
                        <a href="index.php" 
                           class="px-6 py-3 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition font-medium inline-flex items-center">
                            <i class="fas fa-times mr-2"></i> Limpar
                        </a>
                        <?php endif; ?>
                    </div>
                </form>
                
                <?php if (!empty($search)): ?>
                <div class="mt-4 p-3 bg-blue-50 rounded-lg">
                    <p class="text-blue-700 text-sm">
                        <i class="fas fa-info-circle mr-2"></i>
                        Mostrando resultados para: <span class="font-semibold">"<?= htmlspecialchars($search) ?>"</span>
                    </p>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Lista de cursos -->
        <?php if (empty($cursos)): ?>
            <div class="text-center py-16 bg-white rounded-xl shadow">
                <i class="fas fa-book-open text-gray-300 text-6xl mb-6"></i>
                <h2 class="text-2xl font-semibold text-gray-700 mb-4">
                    <?php if (!empty($search)): ?>
                        Nenhum curso encontrado
                    <?php else: ?>
                        Nenhum curso disponível
                    <?php endif; ?>
                </h2>
                <p class="text-gray-500 max-w-md mx-auto mb-8">
                    <?php if (!empty($search)): ?>
                        Não encontramos cursos correspondentes à sua pesquisa. Tente outros termos.
                    <?php else: ?>
                        Ainda não há cursos cadastrados na plataforma. Seja o primeiro a criar um!
                    <?php endif; ?>
                </p>
                <div class="space-y-4">
                    <?php if (!empty($search)): ?>
                    <a href="index.php" 
                       class="inline-flex items-center px-6 py-3 bg-green-600 text-white rounded-lg hover:bg-green-700 transition font-medium">
                        <i class="fas fa-arrow-left mr-2"></i> Ver todos os cursos
                    </a>
                    <?php endif; ?>
                    
                    <?php if (isset($_SESSION['user_tipo']) && in_array($_SESSION['user_tipo'], ['professor', 'administrador'])): ?>
                    <a href="/unishare/cursos/criar.php" 
                       class="inline-flex items-center px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition font-medium ml-4">
                        <i class="fas fa-plus-circle mr-2"></i> Criar primeiro curso
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="mb-6 flex justify-between items-center">
                <h2 class="text-xl font-semibold text-gray-800">
                    <?= count($cursos) ?> curso(s) disponível(is)
                </h2>
                <div class="text-sm text-gray-500">
                    Ordenados por: <span class="font-medium">Mais recentes</span>
                </div>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($cursos as $curso): ?>
                <div class="curso-card bg-white rounded-xl shadow-lg overflow-hidden">
                    <div class="p-6">
                        <div class="flex justify-between items-start mb-4">
                            <div>
                                <h3 class="text-xl font-bold text-gray-900 mb-1 leading-tight">
                                    <?= htmlspecialchars($curso['nome']) ?>
                                </h3>
                                <div class="text-xs text-gray-500">
                                    <i class="far fa-calendar mr-1"></i>
                                    <?= date('d/m/Y', strtotime($curso['criado_em'])) ?>
                                </div>
                            </div>
                            <span class="badge-materiais">
                                <?= $curso['total_materiais'] ?> mat.
                            </span>
                        </div>
                        
                        <?php if (!empty($curso['descricao'])): ?>
                        <p class="text-gray-600 mb-6 line-clamp-3 text-sm leading-relaxed">
                            <?= htmlspecialchars($curso['descricao']) ?>
                        </p>
                        <?php else: ?>
                        <p class="text-gray-400 mb-6 italic text-sm">Sem descrição disponível</p>
                        <?php endif; ?>
                        
                        <div class="flex justify-between items-center pt-4 border-t border-gray-100">
                            <a href="detalhe.php?id=<?= $curso['id_curso'] ?>" 
                               class="inline-flex items-center text-green-600 hover:text-green-800 font-medium group">
                                Ver curso completo
                                <i class="fas fa-arrow-right ml-2 group-hover:translate-x-1 transition-transform"></i>
                            </a>
                            
                            <?php if ($curso['total_materiais'] > 0): ?>
                            <span class="text-xs text-gray-500">
                                <i class="fas fa-file-alt mr-1"></i>
                                <?= $curso['total_materiais'] ?> material(is)
                            </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Rodapé do card -->
                    <div class="px-6 py-3 bg-gray-50 border-t border-gray-100">
                        <div class="flex justify-between items-center text-sm">
                            <span class="text-gray-600">ID: #<?= $curso['id_curso'] ?></span>
                            <a href="detalhe.php?id=<?= $curso['id_curso'] ?>" 
                               class="text-green-600 hover:text-green-800 font-medium">
                                Aceder <i class="fas fa-external-link-alt ml-1 text-xs"></i>
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <!-- CTA para criar curso -->
        <?php if (isset($_SESSION['user_tipo']) && in_array($_SESSION['user_tipo'], ['professor', 'administrador'])): ?>
        <div class="mt-12 bg-gradient-to-r from-green-50 to-blue-50 rounded-xl shadow-inner p-8 text-center border border-green-100">
            <h3 class="text-2xl font-bold text-gray-900 mb-4">Tem um curso para partilhar?</h3>
            <p class="text-gray-600 max-w-2xl mx-auto mb-6">
                Ajude a comunidade académica partilhando os seus conhecimentos. Crie um novo curso e comece a partilhar materiais.
            </p>
            <a href="/unishare/cursos/criar.php" 
               class="inline-flex items-center px-8 py-4 bg-gradient-to-r from-green-600 to-green-800 text-white rounded-lg hover:from-green-700 hover:to-green-900 font-medium transition shadow-lg text-lg">
                <i class="fas fa-plus-circle mr-3"></i> Criar Novo Curso
            </a>
        </div>
        <?php endif; ?>
    </main>
    
    <?php include(__DIR__ . '/../footer.php'); ?>
    
    <script>
        // Animar entrada dos cards
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.curso-card');
            cards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                
                setTimeout(() => {
                    card.style.transition = 'opacity 0.5s, transform 0.5s, border-color 0.3s';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 100);
            });
            
            // Efeito de pesquisa em tempo real (opcional)
            const searchInput = document.querySelector('input[name="search"]');
            if (searchInput) {
                let searchTimeout;
                searchInput.addEventListener('input', function() {
                    clearTimeout(searchTimeout);
                    if (this.value.length >= 3 || this.value.length === 0) {
                        searchTimeout = setTimeout(() => {
                            this.form.submit();
                        }, 500);
                    }
                });
            }
        });
    </script>
</body>
</html>