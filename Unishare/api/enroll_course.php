<?php
// api/enroll_course.php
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
    // Verificar se o curso existe
    $stmt = $pdo->prepare("SELECT id_curso FROM cursos WHERE id_curso = ?");
    $stmt->execute([$course_id]);
    
    if (!$stmt->fetch()) {
        $response['message'] = 'Curso não encontrado';
        echo json_encode($response);
        exit;
    }
    
    // Verificar se já está inscrito
    $stmt = $pdo->prepare("SELECT id_inscricao FROM curso_inscricoes WHERE id_curso = ? AND id_utilizador = ?");
    $stmt->execute([$course_id, $user_id]);
    
    if ($stmt->fetch()) {
        $response['message'] = 'Já está inscrito neste curso';
        echo json_encode($response);
        exit;
    }
    
    // Inscrever no curso
    $stmt = $pdo->prepare("INSERT INTO curso_inscricoes (id_curso, id_utilizador, data_inscricao) VALUES (?, ?, NOW())");
    $stmt->execute([$course_id, $user_id]);
    
    $response['success'] = true;
    $response['message'] = 'Inscrição realizada com sucesso';
    
} catch (PDOException $e) {
    $response['message'] = 'Erro ao inscrever no curso: ' . $e->getMessage();
}

echo json_encode($response);
?>