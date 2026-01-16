<?php
// cursos/get_cursos.php
header('Content-Type: application/json');

// Configuração da conexão
require_once __DIR__ . '/../includes/db.php';

try {
    // Buscar todos os cursos ordenados por nome
    $sql = "SELECT id_curso, nome FROM cursos ORDER BY nome ASC";
    $stmt = $pdo->query($sql);
    $cursos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($cursos);
    
} catch (PDOException $e) {
    echo json_encode([
        'error' => 'Erro ao carregar cursos: ' . $e->getMessage(),
        'cursos' => []
    ]);
}
?>