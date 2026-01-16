<?php
// download.php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth-check.php';

session_start();

// Verificar se o utilizador está autenticado
if (!is_logged_in()) {
    header("Location: /unishare/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_tipo = $_SESSION['user_tipo'];

// Obter ID do material
$material_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($material_id <= 0) {
    header("Location: /unishare/materiais/");
    exit();
}

// Buscar informações do material
try {
    $sql = "SELECT m.*, c.nome as curso_nome, u.nome as autor_nome
            FROM materiais m
            LEFT JOIN cursos c ON m.id_curso = c.id_curso
            LEFT JOIN utilizadores u ON m.id_utilizador = u.id_utilizador
            WHERE m.id_material = ? AND m.estado = 'aprovado'";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$material_id]);
    $material = $stmt->fetch();
    
    if (!$material) {
        $_SESSION['error'] = "Material não encontrado ou não disponível.";
        header("Location: /unishare/materiais/");
        exit();
    }
    
} catch (PDOException $e) {
    error_log("Erro ao buscar material: " . $e->getMessage());
    $_SESSION['error'] = "Erro ao carregar material.";
    header("Location: /unishare/materiais/");
    exit();
}

// Verificar permissões de visualização
if (!can_view_material($material_id, $user_id, $user_tipo)) {
    $_SESSION['error'] = "Não tem permissão para descarregar este material.";
    header("Location: /unishare/materiais/");
    exit();
}

// Registrar download
registrar_download($material_id, $user_id);

// Preparar arquivo para download
if ($material['tipo'] === 'link') {
    header("Location: " . $material['arquivo_url']);
    exit();
} else {
    $file_path = __DIR__ . '/../uploads/materiais/' . date('Y/m', strtotime($material['data_upload'])) . '/' . $material['arquivo_nome'];
    
    if (!file_exists($file_path)) {
        $_SESSION['error'] = "Arquivo não encontrado no servidor.";
        header("Location: /unishare/materiais/visualizar.php?id=" . $material_id);
        exit();
    }
    
    // Configurar headers para download
    header('Content-Description: File Transfer');
    header('Content-Type: ' . $material['arquivo_tipo']);
    header('Content-Disposition: attachment; filename="' . basename($material['arquivo_nome']) . '"');
    header('Expires: 0');
    header('Cache-Control: must-revalidate');
    header('Pragma: public');
    header('Content-Length: ' . filesize($file_path));
    
    // Limpar buffer de saída
    flush();
    
    // Ler arquivo e enviar para o cliente
    readfile($file_path);
    
    // Registrar log adicional
    try {
        $sql_log = "INSERT INTO logs_download (id_material, id_utilizador, data_download, user_agent, ip_address) 
                   VALUES (?, ?, NOW(), ?, ?)";
        $stmt = $pdo->prepare($sql_log);
        $stmt->execute([
            $material_id,
            $user_id,
            $_SERVER['HTTP_USER_AGENT'],
            $_SERVER['REMOTE_ADDR']
        ]);
    } catch (PDOException $e) {
        error_log("Erro ao registrar log de download: " . $e->getMessage());
    }
    
    exit();
}
?>