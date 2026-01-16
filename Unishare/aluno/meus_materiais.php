<?php
// aluno/meus_materiais.php
require_once __DIR__ . '/../includes/auth_aluno.php';

$title = "Meus Materiais - UniShare";

// Inicializar todas as variáveis
$total_m = 0;
$total_d = 0;
$materiais = [];
$favoritos = [];
$error = null;

try {
    // Total de materiais nos cursos inscritos
    $stmt_total_m = $pdo->prepare("
        SELECT COUNT(*) as total
        FROM materiais m
        INNER JOIN curso_inscricoes ci ON m.id_curso = ci.id_curso
        WHERE ci.id_utilizador = ?
    ");
    $stmt_total_m->execute([$_SESSION['user_id']]);
    $total_m = $stmt_total_m->fetchColumn();
    
    // Total de downloads do aluno (da tabela downloads)
    $stmt_total_d = $pdo->prepare("
        SELECT COUNT(*) as total
        FROM downloads
        WHERE id_utilizador = ?
    ");
    $stmt_total_d->execute([$_SESSION['user_id']]);
    $total_d = $stmt_total_d->fetchColumn();
    
    // Materiais dos cursos inscritos - REMOVIDO c.departamento
    $stmt = $pdo->prepare("
        SELECT m.*, 
               u.nome as autor_nome,
               c.nome as curso_nome,
               (SELECT COUNT(*) FROM downloads d WHERE d.id_material = m.id_material) as total_downloads,
               (SELECT COUNT(*) FROM favoritos f WHERE f.id_material = m.id_material AND f.id_utilizador = :user_id) as is_favorite
        FROM materiais m
        JOIN utilizadores u ON m.id_utilizador = u.id_utilizador
        JOIN cursos c ON m.id_curso = c.id_curso
        INNER JOIN curso_inscricoes ci ON m.id_curso = ci.id_curso
        WHERE ci.id_utilizador = :user_id
        ORDER BY m.data_upload DESC
    ");
    $stmt->execute(['user_id' => $_SESSION['user_id']]);
    $materiais = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Materiais favoritos
    $stmt_fav = $pdo->prepare("
        SELECT m.*, 
               u.nome as autor_nome,
               c.nome as curso_nome,
               (SELECT COUNT(*) FROM downloads d WHERE d.id_material = m.id_material) as total_downloads
        FROM materiais m
        JOIN favoritos f ON m.id_material = f.id_material
        JOIN utilizadores u ON m.id_utilizador = u.id_utilizador
        JOIN cursos c ON m.id_curso = c.id_curso
        WHERE f.id_utilizador = ?
        ORDER BY f.data_favorito DESC
    ");
    $stmt_fav->execute([$_SESSION['user_id']]);
    $favoritos = $stmt_fav->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $error = "Erro ao carregar materiais: " . $e->getMessage();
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
</head>
<body class="bg-gray-100">
    <?php include(__DIR__ . '/../includes/header.php'); ?>
    
    <div class="container mx-auto px-4 py-8">
        <h1 class="text-3xl font-bold text-gray-800 mb-2">Meus Materiais</h1>
        <p class="text-gray-600 mb-8">Todos os materiais dos seus cursos</p>
        
        <?php if ($error): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                <p><?= htmlspecialchars($error) ?></p>
            </div>
        <?php endif; ?>
        
        <!-- Cards de Estatísticas -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="p-3 rounded-full bg-blue-100 text-blue-600 mr-4">
                        <i class="fas fa-file-alt text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">Materiais Disponíveis</p>
                        <p class="text-2xl font-bold"><?= $total_m ?></p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="p-3 rounded-full bg-green-100 text-green-600 mr-4">
                        <i class="fas fa-download text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">Total de Downloads</p>
                        <p class="text-2xl font-bold"><?= $total_d ?></p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="p-3 rounded-full bg-yellow-100 text-yellow-600 mr-4">
                        <i class="fas fa-star text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">Favoritos</p>
                        <p class="text-2xl font-bold"><?= count($favoritos) ?></p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Materiais -->
        <div class="bg-white rounded-lg shadow mb-8">
            <div class="p-6 border-b">
                <h2 class="text-xl font-bold text-gray-800">Todos os Materiais (<?= count($materiais) ?>)</h2>
            </div>
            
            <div class="p-6">
                <?php if (empty($materiais)): ?>
                    <div class="text-center py-12">
                        <i class="fas fa-folder-open text-5xl text-gray-300 mb-4"></i>
                        <p class="text-gray-500 text-lg mb-2">Nenhum material disponível</p>
                        <p class="text-gray-400">Inscreva-se em cursos para ter acesso aos materiais.</p>
                    </div>
                <?php else: ?>
                    <div class="space-y-4">
                        <?php foreach ($materiais as $material): ?>
                        <div class="flex items-center justify-between p-4 border rounded-lg hover:bg-gray-50">
                            <div class="flex-1">
                                <div class="flex items-start">
                                    <div class="mr-4">
                                        <?php
                                        $icon = 'fa-file-alt';
                                        $color = 'text-gray-500';
                                        $ext = strtolower(pathinfo($material['ficheiro'], PATHINFO_EXTENSION));
                                        
                                        switch ($ext) {
                                            case 'pdf':
                                                $icon = 'fa-file-pdf';
                                                $color = 'text-red-500';
                                                break;
                                            case 'doc':
                                            case 'docx':
                                                $icon = 'fa-file-word';
                                                $color = 'text-blue-500';
                                                break;
                                            case 'xls':
                                            case 'xlsx':
                                                $icon = 'fa-file-excel';
                                                $color = 'text-green-500';
                                                break;
                                            case 'ppt':
                                            case 'pptx':
                                                $icon = 'fa-file-powerpoint';
                                                $color = 'text-orange-500';
                                                break;
                                            case 'zip':
                                            case 'rar':
                                                $icon = 'fa-file-archive';
                                                $color = 'text-yellow-500';
                                                break;
                                        }
                                        ?>
                                        <i class="fas <?= $icon ?> text-2xl <?= $color ?>"></i>
                                    </div>
                                    <div class="flex-1">
                                        <h3 class="font-bold text-gray-800"><?= htmlspecialchars($material['titulo']) ?></h3>
                                        <p class="text-sm text-gray-600 mb-1"><?= htmlspecialchars($material['descricao']) ?></p>
                                        <div class="flex flex-wrap items-center gap-3 text-sm text-gray-500">
                                            <span class="flex items-center">
                                                <i class="fas fa-user mr-1"></i>
                                                <?= htmlspecialchars($material['autor_nome']) ?>
                                            </span>
                                            <span class="flex items-center">
                                                <i class="fas fa-book mr-1"></i>
                                                <?= htmlspecialchars($material['curso_nome']) ?>
                                            </span>
                                            <span class="flex items-center">
                                                <i class="fas fa-download mr-1"></i>
                                                <?= $material['total_downloads'] ?> downloads
                                            </span>
                                            <span class="flex items-center">
                                                <i class="fas fa-calendar-alt mr-1"></i>
                                                <?= date('d/m/Y', strtotime($material['data_upload'])) ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="flex items-center space-x-2 ml-4">
                                <a href="/unishare/aluno/download.php?id=<?= $material['id_material'] ?>" 
                                   class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition">
                                    <i class="fas fa-download mr-1"></i> Download
                                </a>
                                <button onclick="toggleFavorite(<?= $material['id_material'] ?>, this)" 
                                        class="p-2 rounded-full hover:bg-gray-200 transition">
                                    <i class="fas fa-star <?= $material['is_favorite'] ? 'text-yellow-500' : 'text-gray-300' ?>"></i>
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Favoritos -->
        <div class="bg-white rounded-lg shadow">
            <div class="p-6 border-b">
                <h2 class="text-xl font-bold text-gray-800">Meus Favoritos (<?= count($favoritos) ?>)</h2>
            </div>
            
            <div class="p-6">
                <?php if (empty($favoritos)): ?>
                    <div class="text-center py-8">
                        <i class="fas fa-star text-4xl text-gray-300 mb-4"></i>
                        <p class="text-gray-500">Nenhum material favoritado</p>
                        <p class="text-gray-400 text-sm mt-2">Clique no ícone de estrela para favoritar materiais.</p>
                    </div>
                <?php else: ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        <?php foreach ($favoritos as $fav): ?>
                        <div class="border rounded-lg p-4 hover:shadow-lg transition">
                            <div class="flex justify-between items-start mb-3">
                                <div>
                                    <h3 class="font-bold text-gray-800"><?= htmlspecialchars($fav['titulo']) ?></h3>
                                    <p class="text-sm text-gray-600"><?= htmlspecialchars($fav['curso_nome']) ?></p>
                                </div>
                                <i class="fas fa-star text-yellow-500"></i>
                            </div>
                            
                            <p class="text-sm text-gray-500 mb-4 line-clamp-2"><?= htmlspecialchars($fav['descricao']) ?></p>
                            
                            <div class="flex items-center justify-between text-sm text-gray-500 mb-4">
                                <span>
                                    <i class="fas fa-user mr-1"></i>
                                    <?= htmlspecialchars($fav['autor_nome']) ?>
                                </span>
                                <span>
                                    <i class="fas fa-download mr-1"></i>
                                    <?= $fav['total_downloads'] ?>
                                </span>
                            </div>
                            
                            <div class="flex space-x-2">
                                <a href="/unishare/aluno/download.php?id=<?= $fav['id_material'] ?>" 
                                   class="flex-1 text-center bg-green-600 text-white py-2 rounded-lg hover:bg-green-700 transition">
                                    <i class="fas fa-download mr-1"></i> Download
                                </a>
                                <button onclick="removeFavorite(<?= $fav['id_material'] ?>, this)" 
                                        class="px-3 text-red-600 hover:text-red-800">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <?php include(__DIR__ . '/../includes/footer.php'); ?>
    
    <script>
    function toggleFavorite(materialId, button) {
        const icon = button.querySelector('i');
        const isFavorite = icon.classList.contains('text-yellow-500');
        
        fetch('/unishare/api/toggle_favorite.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                material_id: materialId,
                action: isFavorite ? 'remove' : 'add'
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                if (isFavorite) {
                    icon.classList.remove('text-yellow-500');
                    icon.classList.add('text-gray-300');
                } else {
                    icon.classList.remove('text-gray-300');
                    icon.classList.add('text-yellow-500');
                }
                setTimeout(() => location.reload(), 500);
            } else {
                alert('Erro: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Erro ao atualizar favorito');
        });
    }
    
    function removeFavorite(materialId, button) {
        if (confirm('Remover dos favoritos?')) {
            fetch('/unishare/api/toggle_favorite.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    material_id: materialId,
                    action: 'remove'
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    button.closest('.border').remove();
                    setTimeout(() => location.reload(), 500);
                } else {
                    alert('Erro: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Erro ao remover favorito');
            });
        }
    }
    </script>
</body>
</html>