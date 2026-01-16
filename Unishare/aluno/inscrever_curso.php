<?php
// aluno/inscrever_curso.php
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
    // Verificar se o curso existe
    $stmt = $pdo->prepare("SELECT id_curso FROM cursos WHERE id_curso = ?");
    $stmt->execute([$curso_id]);
    
    if (!$stmt->fetch()) {
        $_SESSION['error'] = 'Curso não encontrado';
        header('Location: cursos_inscritos.php');
        exit;
    }
    
    // Verificar se já está inscrito
    $stmt = $pdo->prepare("SELECT id_inscricao FROM curso_inscricoes WHERE id_curso = ? AND id_utilizador = ?");
    $stmt->execute([$curso_id, $user_id]);
    
    if ($stmt->fetch()) {
        $_SESSION['error'] = 'Já está inscrito neste curso';
        header('Location: cursos_inscritos.php');
        exit;
    }
    
    // Inscrever no curso
    $stmt = $pdo->prepare("INSERT INTO curso_inscricoes (id_curso, id_utilizador, data_inscricao) VALUES (?, ?, NOW())");
    $stmt->execute([$curso_id, $user_id]);
    
    $_SESSION['success'] = 'Inscrição realizada com sucesso!';
    
} catch (PDOException $e) {
    $_SESSION['error'] = 'Erro ao inscrever no curso: ' . $e->getMessage();
}

header('Location: cursos_inscritos.php');
exit;
?>