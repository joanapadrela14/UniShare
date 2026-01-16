<?php
// /includes/header.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UniShare - Plataforma de Partilha Académica</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #7c3aed;
            --primary-dark: #5b21b6;
            --secondary: #10b981;
            --secondary-dark: #059669;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
        }
        
        .btn-primary:hover {
            background: linear-gradient(135deg, var(--primary-dark) 0%, #4c1d95 100%);
        }
        
        .btn-secondary {
            background: linear-gradient(135deg, var(--secondary) 0%, var(--secondary-dark) 100%);
        }
        
        .btn-secondary:hover {
            background: linear-gradient(135deg, var(--secondary-dark) 0%, #047857 100%);
        }
    </style>
</head>
<body class="bg-gray-50 min-h-screen">
    <!-- Header/Navigation -->
    <header class="bg-white shadow-sm">
        <nav class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <!-- Logo -->
                <div class="flex items-center">
                    <a href="/unishare/index.php" class="flex items-center space-x-2">
                        <div class="w-10 h-10 bg-gradient-to-r from-purple-600 to-purple-800 rounded-lg flex items-center justify-center">
                            <i class="fas fa-share-alt text-white text-xl"></i>
                        </div>
                        <span class="text-xl font-bold text-gray-900">UniShare</span>
                    </a>
                </div>

                <!-- Desktop Navigation -->
                <div class="hidden md:flex items-center space-x-8">
                    <a href="/unishare/index.php" class="text-gray-700 hover:text-purple-600 font-medium">Início</a>
                    <a href="/unishare/materiais/" class="text-gray-700 hover:text-purple-600 font-medium">Materiais</a>
                    <a href="/unishare/cursos/" class="text-gray-700 hover:text-purple-600 font-medium">Cursos</a>
                    <a href="/unishare/professores/" class="text-gray-700 hover:text-purple-600 font-medium">Professores</a>
                    
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <!-- User dropdown -->
                        <div class="relative group">
                            <button class="flex items-center space-x-2 text-gray-700 hover:text-purple-600">
                                <div class="w-8 h-8 bg-gradient-to-r from-green-500 to-green-700 rounded-full flex items-center justify-center text-white font-semibold">
                                    <?= isset($_SESSION['user_nome']) ? strtoupper(substr($_SESSION['user_nome'], 0, 1)) : 'U' ?>
                                </div>
                                <span><?= $_SESSION['user_nome'] ?? 'Utilizador' ?></span>
                                <i class="fas fa-chevron-down text-xs"></i>
                            </button>
                            
                            <div class="absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-lg py-2 z-50 hidden group-hover:block">
                                <a href="/unishare/perfil/" class="block px-4 py-2 text-gray-700 hover:bg-gray-100">Meu Perfil</a>
                                <a href="/unishare/materiais/upload.php" class="block px-4 py-2 text-gray-700 hover:bg-gray-100">Upload Material</a>
                                <a href="/unishare/meus-materiais/" class="block px-4 py-2 text-gray-700 hover:bg-gray-100">Meus Materiais</a>
                                
                                <?php if (isset($_SESSION['user_tipo']) && $_SESSION['user_tipo'] === 'administrador'): ?>
                                    <div class="border-t my-1"></div>
                                    <a href="/unishare/admin/painel-admin.php" class="block px-4 py-2 text-purple-600 hover:bg-purple-50 font-medium">
                                        <i class="fas fa-cog mr-2"></i>Administração
                                    </a>
                                <?php endif; ?>
                                
                                <div class="border-t my-1"></div>
                                <a href="/unishare/logout.php" class="block px-4 py-2 text-red-600 hover:bg-red-50">
                                    <i class="fas fa-sign-out-alt mr-2"></i>Sair
                                </a>
                            </div>
                        </div>
                    <?php else: ?>
                        <!-- Login/Register buttons -->
                        <div class="flex items-center space-x-4">
                            <a href="/unishare/login.php" class="text-gray-700 hover:text-purple-600 font-medium">Entrar</a>
                            <a href="/unishare/registar.php" class="px-4 py-2 btn-primary text-white rounded-lg font-medium">Registar</a>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Mobile menu button -->
                <div class="md:hidden">
                    <button id="mobile-menu-button" class="text-gray-700">
                        <i class="fas fa-bars text-xl"></i>
                    </button>
                </div>
            </div>

            <!-- Mobile Navigation -->
            <div id="mobile-menu" class="md:hidden hidden py-4 border-t">
                <div class="space-y-3">
                    <a href="/unishare/index.php" class="block text-gray-700 hover:text-purple-600 font-medium">Início</a>
                    <a href="/unishare/materiais/" class="block text-gray-700 hover:text-purple-600 font-medium">Materiais</a>
                    <a href="/unishare/cursos/" class="block text-gray-700 hover:text-purple-600 font-medium">Cursos</a>
                    
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <div class="pt-3 border-t">
                            <div class="flex items-center space-x-3 mb-3">
                                <div class="w-10 h-10 bg-gradient-to-r from-green-500 to-green-700 rounded-full flex items-center justify-center text-white font-semibold">
                                    <?= isset($_SESSION['user_nome']) ? strtoupper(substr($_SESSION['user_nome'], 0, 1)) : 'U' ?>
                                </div>
                                <div>
                                    <p class="font-medium"><?= $_SESSION['user_nome'] ?? 'Utilizador' ?></p>
                                    <p class="text-sm text-gray-500"><?= $_SESSION['user_tipo'] ?? '' ?></p>
                                </div>
                            </div>
                            
                            <a href="/unishare/perfil/" class="block py-2 text-gray-700 hover:text-purple-600">
                                <i class="fas fa-user mr-2"></i>Meu Perfil
                            </a>
                            <a href="/unishare/materiais/upload.php" class="block py-2 text-gray-700 hover:text-purple-600">
                                <i class="fas fa-upload mr-2"></i>Upload Material
                            </a>
                            <a href="/unishare/meus-materiais/" class="block py-2 text-gray-700 hover:text-purple-600">
                                <i class="fas fa-book mr-2"></i>Meus Materiais
                            </a>
                            
                            <?php if (isset($_SESSION['user_tipo']) && $_SESSION['user_tipo'] === 'administrador'): ?>
                                <a href="/unishare/admin/painel-admin.php" class="block py-2 text-purple-600 font-medium">
                                    <i class="fas fa-cog mr-2"></i>Administração
                                </a>
                            <?php endif; ?>
                            
                            <a href="/unishare/logout.php" class="block py-2 text-red-600">
                                <i class="fas fa-sign-out-alt mr-2"></i>Sair
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="pt-3 border-t">
                            <a href="/unishare/login.php" class="block py-2 text-gray-700 hover:text-purple-600">Entrar</a>
                            <a href="/unishare/registar.php" class="block py-2 btn-primary text-white rounded-lg text-center font-medium">Registar</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </nav>
    </header>

    <!-- Main Content -->
    <main>