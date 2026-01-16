<?php
// api/unenroll_course.php
require_once __DIR__ . '/../includes/db_connection.php';
require_once __DIR__ . '/../includes/auth_aluno.php';

header('Content-Type: application/json');

$response = [
    'success' => false,
    'message' => ''
];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $response['message'] = 'Método não permitido';
    echo json_encode($response);
    exit;
}

// Ler dados JSON do corpo da requisição
$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['course_id']) || !is_numeric($data['course_id'])) {
    $response['message'] = 'ID do curso inválido';
    echo json_encode($response);
    exit;
}

$course_id = (int)$data['course_id'];
$user_id = $_SESSION['user_id'];

try {
    // Verificar se está inscrito
    $stmt = $pdo->prepare("SELECT id_inscricao FROM curso_inscricoes WHERE id_curso = ? AND id_utilizador = ?");
    $stmt->execute([$course_id, $user_id]);
    
    if (!$stmt->fetch()) {
        $response['message'] = 'Não está inscrito neste curso';
        echo json_encode($response);
        exit;
    }
    
    // Cancelar inscrição
    $stmt = $pdo->prepare("DELETE FROM curso_inscricoes WHERE id_curso = ? AND id_utilizador = ?");
    $stmt->execute([$course_id, $user_id]);
    
    $response['success'] = true;
    $response['message'] = 'Inscrição cancelada com sucesso';
    
} catch (PDOException $e) {
    $response['message'] = 'Erro ao cancelar inscrição: ' . $e->getMessage();
}

echo json_encode($response);
?>