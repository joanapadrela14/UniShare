<?php
// aluno/cancelar_inscricao.php
require_once __DIR__ . '/../includes/auth_aluno.php';
require_once __DIR__ . '/../includes/db_connection.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: cursos_inscritos.php');
    exit;
}

if (!isset($_POST['curso_id']) || !is_numeric($_POST['curso_id'])) {
    $_SESSION['error'] = 'ID do curso inválido';
    header('Location: cursos_inscritos.php');
    exit;
}

$curso_id = (int)$_POST['curso_id'];
$user_id = $_SESSION['user_id'];

try {
    // Verificar se está inscrito
    $stmt = $pdo->prepare("SELECT id_inscricao FROM curso_inscricoes WHERE id_curso = ? AND id_utilizador = ?");
    $stmt->execute([$curso_id, $user_id]);
    
    if (!$stmt->fetch()) {
        $_SESSION['error'] = 'Não está inscrito neste curso';
        header('Location: cursos_inscritos.php');
        exit;
    }
    
    // Cancelar inscrição
    $stmt = $pdo->prepare("DELETE FROM curso_inscricoes WHERE id_curso = ? AND id_utilizador = ?");
    $stmt->execute([$curso_id, $user_id]);
    
    $_SESSION['success'] = 'Inscrição cancelada com sucesso!';
    
} catch (PDOException $e) {
    $_SESSION['error'] = 'Erro ao cancelar inscrição: ' . $e->getMessage();
}

header('Location: cursos_inscritos.php');
exit;
?>