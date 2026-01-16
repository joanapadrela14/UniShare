<?php
// /includes/footer.php
?>
        </main>

        <!-- Footer -->
        <footer class="bg-gray-900 text-white mt-16">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
                    <!-- Logo and description -->
                    <div class="md:col-span-1">
                        <div class="flex items-center space-x-2 mb-4">
                            <div class="w-10 h-10 bg-gradient-to-r from-purple-500 to-purple-700 rounded-lg flex items-center justify-center">
                                <i class="fas fa-share-alt text-white text-xl"></i>
                            </div>
                            <span class="text-xl font-bold">UniShare</span>
                        </div>
                        <p class="text-gray-400 text-sm">
                            Plataforma de partilha de materiais académicos para a comunidade universitária.
                        </p>
                    </div>

                    <!-- Quick Links -->
                    <div>
                        <h3 class="font-semibold text-lg mb-4">Links Rápidos</h3>
                        <ul class="space-y-2">
                            <li><a href="/unishare/index.php" class="text-gray-400 hover:text-white">Início</a></li>
                            <li><a href="/unishare/materiais/" class="text-gray-400 hover:text-white">Materiais</a></li>
                            <li><a href="/unishare/cursos/" class="text-gray-400 hover:text-white">Cursos</a></li>
                            <li><a href="/unishare/professores/" class="text-gray-400 hover:text-white">Professores</a></li>
                        </ul>
                    </div>

                    <!-- Resources -->
                    <div>
                        <h3 class="font-semibold text-lg mb-4">Recursos</h3>
                        <ul class="space-y-2">
                            <li><a href="/unishare/sobre.php" class="text-gray-400 hover:text-white">Sobre Nós</a></li>
                            <li><a href="/unishare/contacto.php" class="text-gray-400 hover:text-white">Contacto</a></li>
                            <li><a href="/unishare/faq.php" class="text-gray-400 hover:text-white">FAQ</a></li>
                            <li><a href="/unishare/privacidade.php" class="text-gray-400 hover:text-white">Privacidade</a></li>
                        </ul>
                    </div>

                    <!-- Contact Info -->
                    <div>
                        <h3 class="font-semibold text-lg mb-4">Contacto</h3>
                        <ul class="space-y-2 text-gray-400">
                            <li class="flex items-center">
                                <i class="fas fa-envelope mr-2"></i>
                                <span>suporte@unishare.pt</span>
                            </li>
                            <li class="flex items-center">
                                <i class="fas fa-phone mr-2"></i>
                                <span>+351 123 456 789</span>
                            </li>
                            <li class="flex items-center">
                                <i class="fas fa-map-marker-alt mr-2"></i>
                                <span>Universidade do Porto</span>
                            </li>
                        </ul>
                        
                        <!-- Social Media -->
                        <div class="mt-6 flex space-x-4">
                            <a href="#" class="w-10 h-10 bg-gray-800 rounded-full flex items-center justify-center hover:bg-purple-600">
                                <i class="fab fa-facebook-f"></i>
                            </a>
                            <a href="#" class="w-10 h-10 bg-gray-800 rounded-full flex items-center justify-center hover:bg-blue-400">
                                <i class="fab fa-twitter"></i>
                            </a>
                            <a href="#" class="w-10 h-10 bg-gray-800 rounded-full flex items-center justify-center hover:bg-pink-600">
                                <i class="fab fa-instagram"></i>
                            </a>
                            <a href="#" class="w-10 h-10 bg-gray-800 rounded-full flex items-center justify-center hover:bg-blue-700">
                                <i class="fab fa-linkedin-in"></i>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Copyright -->
                <div class="border-t border-gray-800 mt-8 pt-8 text-center text-gray-400 text-sm">
                    <p>&copy; <?= date('Y') ?> UniShare. Todos os direitos reservados.</p>
                    <p class="mt-2">Desenvolvido com <i class="fas fa-heart text-red-500"></i> para a comunidade académica</p>
                </div>
            </div>
        </footer>

        <!-- Mobile Menu Script -->
        <script>
            document.getElementById('mobile-menu-button').addEventListener('click', function() {
                const menu = document.getElementById('mobile-menu');
                menu.classList.toggle('hidden');
            });

            // Close mobile menu when clicking outside
            document.addEventListener('click', function(event) {
                const menu = document.getElementById('mobile-menu');
                const button = document.getElementById('mobile-menu-button');
                
                if (!menu.contains(event.target) && !button.contains(event.target)) {
                    menu.classList.add('hidden');
                }
            });
        </script>
    </body>
</html>