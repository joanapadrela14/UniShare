<?php
/**
 * Script para criar tabelas adicionais necessárias
 * Execute este script uma vez para criar as tabelas que faltam
 */

require_once __DIR__ . '/db.php';

try {
    echo "Criando tabelas adicionais...<br>";
    
    // Tabela de downloads
    $sql_downloads = "CREATE TABLE IF NOT EXISTS downloads (
        id_download INT(11) PRIMARY KEY AUTO_INCREMENT,
        id_material INT(11) NOT NULL,
        id_utilizador INT(11) NOT NULL,
        data_download TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (id_material) REFERENCES materiais(id_material) ON DELETE CASCADE,
        FOREIGN KEY (id_utilizador) REFERENCES utilizadores(id_utilizador) ON DELETE CASCADE
    )";
    
    $pdo->exec($sql_downloads);
    echo "✓ Tabela 'downloads' criada<br>";
    
    // Tabela de notificações
    $sql_notificacoes = "CREATE TABLE IF NOT EXISTS notificacoes (
        id_notificacao INT(11) PRIMARY KEY AUTO_INCREMENT,
        id_utilizador INT(11) NOT NULL,
        titulo VARCHAR(255) NOT NULL,
        mensagem TEXT NOT NULL,
        tipo ENUM('info', 'success', 'warning', 'error') DEFAULT 'info',
        lida BOOLEAN DEFAULT FALSE,
        data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (id_utilizador) REFERENCES utilizadores(id_utilizador) ON DELETE CASCADE
    )";
    
    $pdo->exec($sql_notificacoes);
    echo "✓ Tabela 'notificacoes' criada<br>";
    
    // Tabela de inscrições em cursos
    $sql_inscricoes = "CREATE TABLE IF NOT EXISTS inscricoes_cursos (
        id_inscricao INT(11) PRIMARY KEY AUTO_INCREMENT,
        id_curso INT(11) NOT NULL,
        id_utilizador INT(11) NOT NULL,
        data_inscricao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        notificar_novos_materiais BOOLEAN DEFAULT TRUE,
        FOREIGN KEY (id_curso) REFERENCES cursos(id_curso) ON DELETE CASCADE,
        FOREIGN KEY (id_utilizador) REFERENCES utilizadores(id_utilizador) ON DELETE CASCADE,
        UNIQUE KEY unique_inscricao (id_curso, id_utilizador)
    )";
    
    $pdo->exec($sql_inscricoes);
    echo "✓ Tabela 'inscricoes_cursos' criada<br>";
    
    // Tabela de avaliações
    $sql_avaliacoes = "CREATE TABLE IF NOT EXISTS avaliacoes (
        id_avaliacao INT(11) PRIMARY KEY AUTO_INCREMENT,
        id_material INT(11) NOT NULL,
        id_utilizador INT(11) NOT NULL,
        classificacao INT(1) CHECK (classificacao >= 1 AND classificacao <= 5),
        comentario TEXT,
        data_avaliacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (id_material) REFERENCES materiais(id_material) ON DELETE CASCADE,
        FOREIGN KEY (id_utilizador) REFERENCES utilizadores(id_utilizador) ON DELETE CASCADE,
        UNIQUE KEY unique_avaliacao (id_material, id_utilizador)
    )";
    
    $pdo->exec($sql_avaliacoes);
    echo "✓ Tabela 'avaliacoes' criada<br>";
    
    echo "<br>✅ Todas as tabelas foram criadas com sucesso!";
    
} catch (PDOException $e) {
    echo "❌ Erro ao criar tabelas: " . $e->getMessage();
}
?>