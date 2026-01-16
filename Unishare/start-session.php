<?php
// start-session.php
session_start();

// Destruir sessão antiga se existir
session_destroy();

// Iniciar nova sessão
session_start();

// Definir TODOS os dados necessários
$_SESSION['user_id'] = 1;
$_SESSION['user_tipo'] = 'aluno'; // Pode mudar para 'professor' ou 'administrador'
$_SESSION['user_nome'] = 'Maria Silva';
$_SESSION['user_email'] = 'maria@unishare.pt';
$_SESSION['universidade'] = 'Universidade do Porto';
$_SESSION['curso_universitario'] = 'Engenharia Informática';

echo "<div style='max-width: 800px; margin: 50px auto; padding: 20px; background: white; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);'>";
echo "<h1 style='color: #7c3aed; text-align: center;'>✅ Sessão Criada com Sucesso!</h1>";
echo "<div style='background: #f3f4f6; padding: 20px; border-radius: 8px; margin: 20px 0;'>";
echo "<h3>Dados da Sessão:</h3>";
echo "<pre style='background: white; padding: 15px; border-radius: 5px;'>";
print_r($_SESSION);
echo "</pre>";
echo "</div>";

echo "<h3>Testar Páginas:</h3>";
echo "<div style='display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 10px; margin: 20px 0;'>";
echo "<a href='/unishare/materiais/' style='padding: 12px; background: #7c3aed; color: white; text-align: center; border-radius: 6px; text-decoration: none;'>📚 Materiais</a>";
echo "<a href='/unishare/materiais/upload.php' style='padding: 12px; background: #10b981; color: white; text-align: center; border-radius: 6px; text-decoration: none;'>⬆️ Upload</a>";
echo "<a href='/unishare/materiais/visualizar.php?id=1' style='padding: 12px; background: #3b82f6; color: white; text-align: center; border-radius: 6px; text-decoration: none;'>👁️ Visualizar</a>";
echo "<a href='/unishare/admin/painel-admin.php' style='padding: 12px; background: #8b5cf6; color: white; text-align: center; border-radius: 6px; text-decoration: none;'>⚙️ Painel Admin</a>";
echo "</div>";

echo "<p><strong>Nota:</strong> Se mudar para administrador, edite este arquivo e mude 'aluno' para 'administrador'</p>";
echo "</div>";
?>