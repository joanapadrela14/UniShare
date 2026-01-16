<?php
// admin/teste.php
$path = __DIR__ . '/../includes/db_connection.php';
echo "Caminho: " . $path . "<br>";
echo "Arquivo existe? " . (file_exists($path) ? 'SIM' : 'NÃO') . "<br>";

// Verificar diretório atual
echo "Diretório atual: " . __DIR__ . "<br>";
?>