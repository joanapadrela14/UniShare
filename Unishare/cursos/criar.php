<?php
// cursos/criar.php
session_start();
require_once __DIR__ . '/../includes/db.php';

// Verificar se o utilizador tem permissão (professor ou administrador)
if (!isset($_SESSION['user_tipo']) || !in_array($_SESSION['user_tipo'], ['professor', 'administrador'])) {
    header("Location: /unishare/cursos/?error=Acesso não autorizado");
    exit();
}
// NO PROCESSAMENTO DO FORMULÁRIO
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // ... seu código existente ...
    
    // ANTES DE INSERIR, verificar novamente o user_id
    $user_id = $_SESSION['user_id'] ?? null;
    
    if (!$user_id) {
        $erro = 'Erro de autenticação. Por favor, faça login novamente.';
    } else {
        try {
            // Verificar se o user existe
            $stmt_check = $pdo->prepare("SELECT id_utilizador FROM utilizadores WHERE id_utilizador = ?");
            $stmt_check->execute([$user_id]);
            
            if (!$stmt_check->fetch()) {
                $erro = 'Erro de autenticação. A sua conta não foi encontrada.';
            } else {
                // Inserir o material
                $stmt = $pdo->prepare("
                    INSERT INTO materiais 
                    (id_utilizador, id_curso, titulo, descricao, tipo, ficheiro_url, data_upload) 
                    VALUES (?, ?, ?, ?, ?, ?, NOW())
                ");
                
                $stmt->execute([
                    $user_id, // ← USAR A VARIÁVEL VERIFICADA
                    $id_curso,
                    $titulo,
                    $descricao,
                    $tipo,
                    $ficheiro_url
                ]);
                
                // ... resto do código ...
            }
        } catch (PDOException $e) {
            error_log("Erro SQL: " . $e->getMessage());
            error_log("Query: INSERT INTO materiais VALUES ($user_id, $id_curso, ...)");
            $erro = 'Erro ao guardar material: ' . $e->getMessage();
        }
    }
}
// Processar formulário quando for enviado
$erro = '';
$sucesso = '';
$nome = '';
$descricao = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome'] ?? '');
    $descricao = trim($_POST['descricao'] ?? '');
    
    // Validação
    if (empty($nome)) {
        $erro = 'O nome do curso é obrigatório!';
    } elseif (strlen($nome) > 100) {
        $erro = 'O nome do curso não pode exceder 100 caracteres!';
    } else {
        // Inserir na base de dados
        try {
            $stmt = $pdo->prepare("INSERT INTO cursos (nome, descricao) VALUES (?, ?)");
            $stmt->execute([$nome, $descricao]);
            
            $sucesso = 'Curso criado com sucesso!';
            $curso_id = $pdo->lastInsertId();
            
            // Limpar campos após sucesso
            $nome = '';
            $descricao = '';
            
            // Redirecionar para a página do novo curso após 2 segundos
            echo '<script>
                setTimeout(function() {
                    window.location.href = "detalhe.php?id=' . $curso_id . '";
                }, 2000);
            </script>';
            
        } catch (PDOException $e) {
            $erro = 'Erro ao criar curso: ' . $e->getMessage();
        }
    }
}

$title = "Criar Novo Curso - UniShare";
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .form-input, .form-textarea {
            transition: all 0.3s ease;
            border: 2px solid #e5e7eb;
        }
        
        .form-input:focus, .form-textarea:focus {
            border-color: #10b981;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1);
        }
        
        .char-count.warning {
            color: #f59e0b;
        }
        
        .char-count.danger {
            color: #dc2626;
        }
        
        .loading {
            display: none;
            width: 20px;
            height: 20px;
            border: 3px solid #f3f3f3;
            border-top: 3px solid #10b981;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin-right: 10px;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body class="bg-gray-50 min-h-screen">
    <?php include(__DIR__ . '/../header.php'); ?>
    
    <main class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Breadcrumb -->
        <nav class="mb-6">
            <ol class="flex items-center space-x-2 text-sm text-gray-600">
                <li><a href="/unishare/index.php" class="hover:text-green-600">Início</a></li>
                <li><i class="fas fa-chevron-right text-gray-400"></i></li>
                <li><a href="/unishare/cursos/" class="hover:text-green-600">Cursos</a></li>
                <li><i class="fas fa-chevron-right text-gray-400"></i></li>
                <li class="font-medium text-gray-900">Criar Curso</li>
            </ol>
        </nav>
        
        <!-- Cabeçalho -->
        <div class="mb-8 text-center">
            <h1 class="text-3xl font-bold text-gray-900 mb-3">Criar Novo Curso</h1>
            <p class="text-gray-600">Preencha os dados abaixo para criar um novo curso na plataforma UniShare</p>
        </div>
        
        <!-- Mensagens de erro/sucesso -->
        <?php if ($erro): ?>
            <div class="mb-6 p-4 bg-red-50 border-l-4 border-red-500 rounded-r-lg">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <i class="fas fa-exclamation-circle text-red-400"></i>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm text-red-700"><?= htmlspecialchars($erro) ?></p>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        
        <?php if ($sucesso): ?>
            <div class="mb-6 p-4 bg-green-50 border-l-4 border-green-500 rounded-r-lg">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <i class="fas fa-check-circle text-green-400"></i>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm text-green-700"><?= htmlspecialchars($sucesso) ?></p>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Formulário -->
        <div class="bg-white rounded-xl shadow-lg overflow-hidden">
            <div class="p-8">
                <form method="POST" action="" id="cursoForm">
                    <div class="space-y-6">
                        <!-- Nome do Curso -->
                        <div>
                            <label for="nome" class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-book text-green-600 mr-2"></i>
                                Nome do Curso *
                            </label>
                            <input type="text" 
                                   id="nome" 
                                   name="nome" 
                                   value="<?= htmlspecialchars($nome) ?>" 
                                   maxlength="100" 
                                   class="form-input w-full px-4 py-3 rounded-lg"
                                   placeholder="Ex: Engenharia Informática"
                                   required />
                            <div class="char-count mt-2 text-sm text-gray-500" id="nomeCount">
                                <span id="nomeChars">0</span>/100 caracteres
                            </div>
                        </div>
                        
                        <!-- Descrição -->
                        <div>
                            <label for="descricao" class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-align-left text-blue-600 mr-2"></i>
                                Descrição *
                            </label>
                            <textarea id="descricao" 
                                      name="descricao" 
                                      maxlength="1000" 
                                      class="form-textarea w-full px-4 py-3 rounded-lg"
                                      rows="6"
                                      placeholder="Descreva o conteúdo, objetivos e competências do curso..."
                                      required><?= htmlspecialchars($descricao) ?></textarea>
                            <div class="char-count mt-2 text-sm text-gray-500" id="descCount">
                                <span id="descChars">0</span>/1000 caracteres
                            </div>
                        </div>
                        
                        <!-- Botões -->
                        <div class="pt-6 border-t border-gray-200">
                            <div class="flex flex-col sm:flex-row gap-4">
                                <button type="submit" 
                                        class="flex-1 inline-flex justify-center items-center px-6 py-3 bg-gradient-to-r from-green-600 to-green-800 text-white font-medium rounded-lg hover:from-green-700 hover:to-green-900 transition shadow-md"
                                        id="submitBtn">
                                    <span class="loading" id="loadingSpinner"></span>
                                    <span id="btnText">
                                        <i class="fas fa-plus-circle mr-2"></i>
                                        Criar Curso
                                    </span>
                                </button>
                                
                                <a href="/unishare/cursos/" 
                                   class="flex-1 inline-flex justify-center items-center px-6 py-3 bg-gray-200 text-gray-700 font-medium rounded-lg hover:bg-gray-300 transition">
                                    <i class="fas fa-times mr-2"></i>
                                    Cancelar
                                </a>
                            </div>
                            
                            <p class="mt-4 text-sm text-gray-500 text-center">
                                <i class="fas fa-info-circle mr-1"></i>
                                Após criar o curso, poderá adicionar materiais e gerir conteúdos.
                            </p>
                        </div>
                    </div>
                </form>
            </div>
            
            <!-- Dicas e informações -->
            <div class="bg-gray-50 px-8 py-6 border-t border-gray-200">
                <h3 class="text-sm font-medium text-gray-900 mb-3">
                    <i class="fas fa-lightbulb text-yellow-500 mr-2"></i>
                    Dicas para criar um bom curso:
                </h3>
                <ul class="space-y-2 text-sm text-gray-600">
                    <li class="flex items-start">
                        <i class="fas fa-check text-green-500 mt-1 mr-2"></i>
                        <span>Use um nome claro e descritivo</span>
                    </li>
                    <li class="flex items-start">
                        <i class="fas fa-check text-green-500 mt-1 mr-2"></i>
                        <span>Inclua objetivos e competências na descrição</span>
                    </li>
                    <li class="flex items-start">
                        <i class="fas fa-check text-green-500 mt-1 mr-2"></i>
                        <span>Mencione os tópicos principais que serão abordados</span>
                    </li>
                    <li class="flex items-start">
                        <i class="fas fa-check text-green-500 mt-1 mr-2"></i>
                        <span>Pode editar o curso posteriormente se necessário</span>
                    </li>
                </ul>
            </div>
        </div>
    </main>
    
    <?php include(__DIR__ . '/../footer.php'); ?>
    
    <script>
        // Elementos do DOM
        const nomeInput = document.getElementById('nome');
        const descInput = document.getElementById('descricao');
        const nomeChars = document.getElementById('nomeChars');
        const descChars = document.getElementById('descChars');
        const nomeCount = document.getElementById('nomeCount');
        const descCount = document.getElementById('descCount');
        const cursoForm = document.getElementById('cursoForm');
        const submitBtn = document.getElementById('submitBtn');
        const btnText = document.getElementById('btnText');
        const loadingSpinner = document.getElementById('loadingSpinner');
        
        // Valores iniciais
        nomeChars.textContent = nomeInput.value.length;
        descChars.textContent = descInput.value.length;
        
        // Atualizar contadores em tempo real
        nomeInput.addEventListener('input', function() {
            const count = this.value.length;
            nomeChars.textContent = count;
            updateCharCountStyle(nomeCount, count, 100);
        });
        
        descInput.addEventListener('input', function() {
            const count = this.value.length;
            descChars.textContent = count;
            updateCharCountStyle(descCount, count, 1000);
        });
        
        // Estilizar contador baseado no uso
        function updateCharCountStyle(element, count, max) {
            element.classList.remove('warning', 'danger');
            
            const percentage = (count / max) * 100;
            if (percentage >= 90) {
                element.classList.add('danger');
            } else if (percentage >= 75) {
                element.classList.add('warning');
            }
        }
        
        // Validação do formulário
        cursoForm.addEventListener('submit', function(e) {
            const nome = nomeInput.value.trim();
            
            if (!nome) {
                e.preventDefault();
                alert('O nome do curso é obrigatório!');
                nomeInput.focus();
                return;
            }
            
            if (nome.length > 100) {
                e.preventDefault();
                alert('O nome do curso não pode exceder 100 caracteres!');
                nomeInput.focus();
                return;
            }
            
            // Mostrar loading
            loadingSpinner.style.display = 'inline-block';
            btnText.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>A criar...';
            submitBtn.disabled = true;
            
            // O formulário será submetido normalmente
        });
        
        // Atualizar estilos iniciais
        updateCharCountStyle(nomeCount, nomeInput.value.length, 100);
        updateCharCountStyle(descCount, descInput.value.length, 1000);
        
        // Focar no primeiro campo
        document.addEventListener('DOMContentLoaded', function() {
            nomeInput.focus();
        });
    </script>
</body>
</html>