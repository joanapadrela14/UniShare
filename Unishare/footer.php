    </main>
    
    <footer class="bg-gray-900 text-white mt-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
                <!-- Logo e Descrição -->
                <div class="col-span-1 md:col-span-2">
                    <div class="flex items-center space-x-3 mb-4">
                        <div class="w-12 h-12 bg-gradient-to-r from-green-500 to-green-700 rounded-lg flex items-center justify-center">
                            <span class="text-white font-bold text-2xl">U</span>
                        </div>
                        <span class="text-2xl font-bold">UniShare</span>
                    </div>
                    <p class="text-gray-300 mb-6 max-w-md">
                        Plataforma de partilha de materiais universitários criada por e para estudantes. 
                        Partilha conhecimento, descobre recursos e colabora com a comunidade académica.
                    </p>
                    <div class="flex space-x-4">
                        <a href="#" class="text-gray-300 hover:text-white transition">
                            <i class="fab fa-facebook-f text-xl"></i>
                        </a>
                        <a href="#" class="text-gray-300 hover:text-white transition">
                            <i class="fab fa-twitter text-xl"></i>
                        </a>
                        <a href="#" class="text-gray-300 hover:text-white transition">
                            <i class="fab fa-instagram text-xl"></i>
                        </a>
                        <a href="#" class="text-gray-300 hover:text-white transition">
                            <i class="fab fa-linkedin-in text-xl"></i>
                        </a>
                    </div>
                </div>
                
                <!-- Links Rápidos -->
                <div>
                    <h3 class="text-lg font-semibold mb-4">Links Rápidos</h3>
                    <ul class="space-y-2">
                        <li><a href="/unishare/index.php" class="text-gray-300 hover:text-white transition">Início</a></li>
                        <li><a href="/unishare/cursos/index.php" class="text-gray-300 hover:text-white transition">Cursos</a></li>
                        <li><a href="/unishare/materiais/index.php" class="text-gray-300 hover:text-white transition">Materiais</a></li>
                        <li><a href="/unishare/auth/login.php" class="text-gray-300 hover:text-white transition">Entrar</a></li>
                        <li><a href="/unishare/auth/register.php" class="text-gray-300 hover:text-white transition">Registar</a></li>
                    </ul>
                </div>
                
                <!-- Contactos -->
                <div>
                    <h3 class="text-lg font-semibold mb-4">Contactos</h3>
                    <ul class="space-y-3">
                        <li class="flex items-start space-x-3">
                            <i class="fas fa-envelope text-green-400 mt-1"></i>
                            <span class="text-gray-300">suporte@unishare.pt</span>
                        </li>
                        <li class="flex items-start space-x-3">
                            <i class="fas fa-phone text-green-400 mt-1"></i>
                            <span class="text-gray-300">+351 123 456 789</span>
                        </li>
                        <li class="flex items-start space-x-3">
                            <i class="fas fa-map-marker-alt text-green-400 mt-1"></i>
                            <span class="text-gray-300">Universidade do Minho, Braga</span>
                        </li>
                    </ul>
                </div>
            </div>
            
            <div class="border-t border-gray-800 mt-8 pt-8 text-center text-gray-400">
                <p>&copy; <?= date('Y') ?> UniShare. Todos os direitos reservados.</p>
                <p class="mt-2 text-sm">
                    <a href="#" class="hover:text-white transition">Política de Privacidade</a> • 
                    <a href="#" class="hover:text-white transition">Termos de Uso</a>
                </p>
            </div>
        </div>
    </footer>
    
    <!-- Scripts -->
    <script>
        // Dropdown functionality
        document.addEventListener('DOMContentLoaded', function() {
            // Toggle mobile menu
            const mobileMenuButton = document.getElementById('mobileMenuButton');
            const mobileMenu = document.getElementById('mobileMenu');
            
            if (mobileMenuButton && mobileMenu) {
                mobileMenuButton.addEventListener('click', function() {
                    mobileMenu.classList.toggle('hidden');
                });
            }
            
            // Close dropdowns when clicking outside
            document.addEventListener('click', function(event) {
                const dropdowns = document.querySelectorAll('.dropdown');
                dropdowns.forEach(function(dropdown) {
                    if (!dropdown.contains(event.target)) {
                        const menu = dropdown.querySelector('.dropdown-menu');
                        if (menu) menu.style.display = 'none';
                    }
                });
            });
        });
        
        // Toast notification system
        function showToast(message, type = 'success') {
            const toast = document.createElement('div');
            toast.className = `fixed top-4 right-4 px-6 py-3 rounded-lg shadow-lg text-white z-50 transform transition-all duration-300 ${
                type === 'success' ? 'bg-green-600' : 
                type === 'error' ? 'bg-red-600' : 
                'bg-blue-600'
            }`;
            toast.innerHTML = `
                <div class="flex items-center">
                    <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'} mr-3"></i>
                    <span>${message}</span>
                </div>
            `;
            document.body.appendChild(toast);
            
            setTimeout(() => {
                toast.style.opacity = '0';
                toast.style.transform = 'translateX(100%)';
                setTimeout(() => toast.remove(), 300);
            }, 3000);
        }
        
        // Check for URL success/error parameters
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.has('success')) {
            showToast('Operação realizada com sucesso!', 'success');
            // Remove parameter from URL
            window.history.replaceState({}, document.title, window.location.pathname);
        }
        if (urlParams.has('error')) {
            showToast(urlParams.get('error'), 'error');
            window.history.replaceState({}, document.title, window.location.pathname);
        }
    </script>
</body>
</html>
