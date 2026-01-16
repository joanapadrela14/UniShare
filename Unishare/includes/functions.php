<?php
// Adicione estas funções ao final do seu /includes/functions.php

/**
 * Obter display amigável para tipo de material
 */
function get_tipo_material_display($tipo) {
    $tipos = [
        'documento' => 'Documento',
        'video' => 'Vídeo',
        'link' => 'Link',
        'apresentacao' => 'Apresentação',
        'exercicio' => 'Exercício',
        'outro' => 'Outro'
    ];
    
    return $tipos[$tipo] ?? ucfirst($tipo);
}

/**
 * Verificar se o utilizador tem permissão para ver material
 */
function can_view_material($material_id, $user_id, $user_tipo) {
    global $pdo;
    
    try {
        $sql = "SELECT m.visibilidade, m.id_curso, m.id_utilizador, 
                       (SELECT COUNT(*) FROM utilizadores_cursos WHERE id_utilizador = ? AND id_curso = m.id_curso) as inscrito,
                       (SELECT COUNT(*) FROM professores_cursos WHERE id_professor = ? AND id_curso = m.id_curso) as professor
                FROM materiais m
                WHERE m.id_material = ?";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$user_id, $user_id, $material_id]);
        $material = $stmt->fetch();
        
        if (!$material) {
            return false;
        }
        
        // Administradores podem ver tudo
        if ($user_tipo === 'administrador') {
            return true;
        }
        
        // Dono do material pode ver
        if ($material['id_utilizador'] == $user_id) {
            return true;
        }
        
        // Verificar visibilidade
        switch ($material['visibilidade']) {
            case 'publico':
                return true;
                
            case 'curso':
                // Professores do curso podem ver
                if ($material['professor'] > 0) {
                    return true;
                }
                // Alunos inscritos podem ver
                if ($user_tipo === 'aluno' && $material['inscrito'] > 0) {
                    return true;
                }
                return false;
                
            case 'privado':
                return false;
                
            default:
                return false;
        }
        
    } catch (PDOException $e) {
        error_log("Erro ao verificar permissão de visualização: " . $e->getMessage());
        return false;
    }
}

/**
 * Registrar download de material
 */
function registrar_download($material_id, $user_id) {
    global $pdo;
    
    try {
        // Verificar se já fez download hoje
        $sql_check = "SELECT COUNT(*) as count FROM downloads 
                     WHERE id_material = ? AND id_utilizador = ? 
                     AND DATE(data_download) = CURDATE()";
        
        $stmt = $pdo->prepare($sql_check);
        $stmt->execute([$material_id, $user_id]);
        $result = $stmt->fetch();
        
        // Se já fez download hoje, não registrar novamente
        if ($result['count'] == 0) {
            $sql = "INSERT INTO downloads (id_material, id_utilizador, data_download) 
                    VALUES (?, ?, NOW())";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$material_id, $user_id]);
            
            // Atualizar contador de downloads no material
            $sql_update = "UPDATE materiais 
                          SET total_downloads = total_downloads + 1 
                          WHERE id_material = ?";
            
            $stmt = $pdo->prepare($sql_update);
            $stmt->execute([$material_id]);
            
            return true;
        }
        
        return false;
        
    } catch (PDOException $e) {
        error_log("Erro ao registrar download: " . $e->getMessage());
        return false;
    }
}

/**
 * Formatar tamanho do arquivo
 */
function format_file_size($bytes) {
    if ($bytes == 0) return '0 Bytes';
    
    $k = 1024;
    $sizes = ['Bytes', 'KB', 'MB', 'GB'];
    $i = floor(log($bytes) / log($k));
    
    return number_format($bytes / pow($k, $i), 2) . ' ' . $sizes[$i];
}
?>