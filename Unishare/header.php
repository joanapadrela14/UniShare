<?php
// includes/header.php


// Verificar se o utilizador está autenticado
$is_logged_in = isset($_SESSION['user_id']);
$user_tipo = $_SESSION['user_tipo'] ?? null;
$user_nome = $_SESSION['user_nome'] ?? 'Visitante';
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UniShare - Plataforma Académica</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .dropdown:hover .dropdown-menu {
            display: block;
        }
        
        .mobile-menu {
            transition: all 0.3s ease;
        }
        
        .active-menu {
            background-color: #10b981;
            color: white;
        }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Header/Navigation -->
    <header class="bg-white shadow-md">
        <nav class="container mx-auto px-4 py-4">
            <div class="flex justify-between items-center">
                <!-- Logo -->
                <div class="flex items-center space-x-2">
                    <a href="/unishare/index.php" class="flex items-center space-x-2">
                        <div class="bg-green-600 text-white p-2 rounded-lg">
                            <i class="fas fa-graduation-cap text-xl"></i>
                        </div>
                        <span class="text-xl font-bold text-gray-800">UniShare</span>
                    </a>
                </div>

                <!-- Desktop Menu -->
                <div class="hidden md:flex items-center space-x-6">
                    <?php if ($is_logged_in): ?>
                        <!-- Menu baseado no tipo de utilizador -->
                        <?php if ($user_tipo == 'administrador'): ?>
                            <!-- Menu Administrador -->
                            <a href="/unishare/admin/dashboard.php" 
                               class="text-gray-700 hover:text-green-600 font-medium <?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'text-green-600 border-b-2 border-green-600' : '' ?>">
                                <i class="fas fa-tachometer-alt mr-1"></i> Dashboard
                            </a>
                            <a href="/unishare/admin/gerir_utilizadores.php" 
                               class="text-gray-700 hover:text-green-600 font-medium <?= basename($_SERVER['PHP_SELF']) == 'gerir_utilizadores.php' ? 'text-green-600 border-b-2 border-green-600' : '' ?>">
                                <i class="fas fa-users mr-1"></i> Gerir Utilizadores
                            </a>
                            <a href="/unishare/admin/gerir_cursos.php" 
                               class="text-gray-700 hover:text-green-600 font-medium <?= basename($_SERVER['PHP_SELF']) == 'gerir_cursos.php' ? 'text-green-600 border-b-2 border-green-600' : '' ?>">
                                <i class="fas fa-book mr-1"></i> Gerir Cursos
                            </a>
                            <a href="/unishare/admin/gerir_materiais.php" 
                               class="text-gray-700 hover:text-green-600 font-medium <?= basename($_SERVER['PHP_SELF']) == 'gerir_materiais.php' ? 'text-green-600 border-b-2 border-green-600' : '' ?>">
                                <i class="fas fa-file-alt mr-1"></i> Gerir Materiais
                            </a>
                            <a href="/unishare/admin/relatorios.php" 
                               class="text-gray-700 hover:text-green-600 font-medium <?= basename($_SERVER['PHP_SELF']) == 'relatorios.php' ? 'text-green-600 border-b-2 border-green-600' : '' ?>">
                                <i class="fas fa-chart-bar mr-1"></i> Relatórios
                            </a>
                            
                        <?php elseif ($user_tipo == 'professor'): ?>
                            <!-- Menu Professor -->
                            <a href="/unishare/professor/meus_cursos.php" 
                               class="text-gray-700 hover:text-green-600 font-medium <?= basename($_SERVER['PHP_SELF']) == 'meus_cursos.php' ? 'text-green-600 border-b-2 border-green-600' : '' ?>">
                                <i class="fas fa-chalkboard-teacher mr-1"></i> Meus Cursos
                            </a>
                            <a href="/unishare/materiais/upload.php" 
                               class="text-gray-700 hover:text-green-600 font-medium <?= basename($_SERVER['PHP_SELF']) == 'upload.php' ? 'text-green-600 border-b-2 border-green-600' : '' ?>">
                                <i class="fas fa-share-alt mr-1"></i> Partilhar Material
                            </a>
                            <a href="/unishare/professor/estatisticas.php" 
                               class="text-gray-700 hover:text-green-600 font-medium <?= basename($_SERVER['PHP_SELF']) == 'estatisticas.php' ? 'text-green-600 border-b-2 border-green-600' : '' ?>">
                                <i class="fas fa-chart-line mr-1"></i> Estatísticas
                            </a>
                            
                        <?php elseif ($user_tipo == 'aluno'): ?>
                            <!-- Menu Aluno -->
                            <a href="/unishare/aluno/meus_materiais.php" 
                               class="text-gray-700 hover:text-green-600 font-medium <?= basename($_SERVER['PHP_SELF']) == 'meus_materiais.php' ? 'text-green-600 border-b-2 border-green-600' : '' ?>">
                                <i class="fas fa-folder-open mr-1"></i> Meus Materiais
                            </a>
                            <a href="/unishare/aluno/cursos_inscritos.php" 
                               class="text-gray-700 hover:text-green-600 font-medium <?= basename($_SERVER['PHP_SELF']) == 'cursos_inscritos.php' ? 'text-green-600 border-b-2 border-green-600' : '' ?>">
                                <i class="fas fa-book-open mr-1"></i> Cursos Inscritos
                            </a>
                            <a href="/unishare/aluno/descarregamentos.php" 
                               class="text-gray-700 hover:text-green-600 font-medium <?= basename($_SERVER['PHP_SELF']) == 'descarregamentos.php' ? 'text-green-600 border-b-2 border-green-600' : '' ?>">
                                <i class="fas fa-download mr-1"></i> Descarregamentos
                            </a>
                        <?php endif; ?>

                        <!-- Menu comum a todos os utilizadores autenticados -->
                        <div class="relative dropdown">
                            <button class="flex items-center space-x-2 text-gray-700 hover:text-green-600 font-medium focus:outline-none">
                                <div class="w-8 h-8 bg-green-600 text-white rounded-full flex items-center justify-center">
                                    <?= strtoupper(substr($user_nome, 0, 1)) ?>
                                </div>
                                <span><?= htmlspecialchars($user_nome) ?></span>
                                <i class="fas fa-chevron-down text-xs"></i>
                            </button>
                            <div class="dropdown-menu absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-lg py-2 hidden z-10">
                                <a href="/unishare/perfil.php" class="block px-4 py-2 text-gray-700 hover:bg-gray-100">
                                    <i class="fas fa-user mr-2"></i> Meu Perfil
                                </a>
                                <a href="/unishare/configuracoes.php" class="block px-4 py-2 text-gray-700 hover:bg-gray-100">
                                    <i class="fas fa-cog mr-2"></i> Configurações
                                </a>
                                <div class="border-t my-2"></div>
                                <a href="/unishare/auth/logout.php" class="block px-4 py-2 text-red-600 hover:bg-red-50">
                                    <i class="fas fa-sign-out-alt mr-2"></i> Terminar Sessão
                                </a>
                            </div>
                        </div>

                    <?php else: ?>
                        <!-- Menu para visitantes -->
                        <a href="/unishare/auth/login.php" class="text-gray-700 hover:text-green-600 font-medium">
                            <i class="fas fa-sign-in-alt mr-1"></i> Entrar
                        </a>
                        <a href="/unishare/auth/registar.php" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition font-medium">
                            <i class="fas fa-user-plus mr-1"></i> Registar
                        </a>
                    <?php endif; ?>
                </div>

                <!-- Mobile menu button -->
                <button id="mobileMenuButton" class="md:hidden text-gray-700">
                    <i class="fas fa-bars text-xl"></i>
                </button>
            </div>

            <!-- Mobile Menu -->
            <div id="mobileMenu" class="mobile-menu hidden md:hidden mt-4">
                <?php if ($is_logged_in): ?>
                    <!-- Menu mobile baseado no tipo de utilizador -->
                    <?php if ($user_tipo == 'administrador'): ?>
                        <a href="/unishare/admin/dashboard.php" class="block py-2 text-gray-700 hover:text-green-600">
                            <i class="fas fa-tachometer-alt mr-2"></i> Dashboard
                        </a>
                        <a href="/unishare/admin/gerir_utilizadores.php" class="block py-2 text-gray-700 hover:text-green-600">
                            <i class="fas fa-users mr-2"></i> Gerir Utilizadores
                        </a>
                        <a href="/unishare/admin/gerir_cursos.php" class="block py-2 text-gray-700 hover:text-green-600">
                            <i class="fas fa-book mr-2"></i> Gerir Cursos
                        </a>
                        <a href="/unishare/admin/gerir_materiais.php" class="block py-2 text-gray-700 hover:text-green-600">
                            <i class="fas fa-file-alt mr-2"></i> Gerir Materiais
                        </a>
                        <a href="/unishare/admin/relatorios.php" class="block py-2 text-gray-700 hover:text-green-600">
                            <i class="fas fa-chart-bar mr-2"></i> Relatórios
                        </a>
                        
                    <?php elseif ($user_tipo == 'professor'): ?>
                        <a href="/unishare/professor/meus_cursos.php" class="block py-2 text-gray-700 hover:text-green-600">
                            <i class="fas fa-chalkboard-teacher mr-2"></i> Meus Cursos
                        </a>
                        <a href="/unishare/materiais/upload.php" class="block py-2 text-gray-700 hover:text-green-600">
                            <i class="fas fa-share-alt mr-2"></i> Partilhar Material
                        </a>
                        <a href="/unishare/professor/estatisticas.php" class="block py-2 text-gray-700 hover:text-green-600">
                            <i class="fas fa-chart-line mr-2"></i> Estatísticas
                        </a>
                        
                    <?php elseif ($user_tipo == 'aluno'): ?>
                        <a href="/unishare/aluno/meus_materiais.php" class="block py-2 text-gray-700 hover:text-green-600">
                            <i class="fas fa-folder-open mr-2"></i> Meus Materiais
                        </a>
                        <a href="/unishare/aluno/cursos_inscritos.php" class="block py-2 text-gray-700 hover:text-green-600">
                            <i class="fas fa-book-open mr-2"></i> Cursos Inscritos
                        </a>
                        <a href="/unishare/aluno/descarregamentos.php" class="block py-2 text-gray-700 hover:text-green-600">
                            <i class="fas fa-download mr-2"></i> Descarregamentos
                        </a>
                    <?php endif; ?>
                    
                    <div class="border-t my-2"></div>
                    
                    <a href="/unishare/perfil.php" class="block py-2 text-gray-700 hover:text-green-600">
                        <i class="fas fa-user mr-2"></i> Meu Perfil
                    </a>
                    <a href="/unishare/configuracoes.php" class="block py-2 text-gray-700 hover:text-green-600">
                        <i class="fas fa-cog mr-2"></i> Configurações
                    </a>
                    <a href="/unishare/auth/logout.php" class="block py-2 text-red-600 hover:text-red-700">
                        <i class="fas fa-sign-out-alt mr-2"></i> Terminar Sessão
                    </a>
                    
                <?php else: ?>
                    <a href="/unishare/auth/login.php" class="block py-2 text-gray-700 hover:text-green-600">
                        <i class="fas fa-sign-in-alt mr-2"></i> Entrar
                    </a>
                    <a href="/unishare/auth/registar.php" class="block py-2 text-gray-700 hover:text-green-600">
                        <i class="fas fa-user-plus mr-2"></i> Registar
                    </a>
                <?php endif; ?>
            </div>
        </nav>
    </header>

    <script>
        // Toggle mobile menu
        document.getElementById('mobileMenuButton').addEventListener('click', function() {
            const mobileMenu = document.getElementById('mobileMenu');
            mobileMenu.classList.toggle('hidden');
        });

        // Close mobile menu when clicking outside
        document.addEventListener('click', function(event) {
            const mobileMenu = document.getElementById('mobileMenu');
            const mobileMenuButton = document.getElementById('mobileMenuButton');
            
            if (!mobileMenu.contains(event.target) && !mobileMenuButton.contains(event.target)) {
                mobileMenu.classList.add('hidden');
            }
        });

        // Dropdown functionality
        document.addEventListener('DOMContentLoaded', function() {
            const dropdowns = document.querySelectorAll('.dropdown');
            
            dropdowns.forEach(dropdown => {
                dropdown.addEventListener('mouseenter', function() {
                    this.querySelector('.dropdown-menu').classList.remove('hidden');
                });
                
                dropdown.addEventListener('mouseleave', function() {
                    this.querySelector('.dropdown-menu').classList.add('hidden');
                });
            });
        });
    </script>