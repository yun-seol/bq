        </main>
        
        <!-- Footer -->
        <footer class="bg-white border-t border-gray-200 py-4 px-6 w-full mt-auto">
            <div class="flex flex-col md:flex-row justify-between items-center">
                <p class="text-sm text-gray-600">
                    &copy; <?php echo date('Y'); ?> Botanical Garden. All rights reserved.
                </p>
                <div class="mt-2 md:mt-0">
                    <span class="text-xs text-gray-500">
                        v1.0.0 | 
                        <span id="serverTime" class="font-mono"><?php echo date('Y-m-d H:i:s'); ?></span>
                    </span>
                </div>
            </div>
        </footer>
        </div>
    </div>

    <!-- Alpine.js -->
    <script src="https://cdn.jsdelivr.net/gh/alpinejs/alpine@v2.8.2/dist/alpine.min.js" defer></script>
    
    <!-- Custom JavaScript -->
    <script>
        // Toggle mobile menu
        document.addEventListener('DOMContentLoaded', function() {
            const mobileMenuButton = document.getElementById('mobileMenuButton');
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('mainContent');
            const toggleSidebar = document.getElementById('toggleSidebar');
            const notificationButton = document.getElementById('notificationButton');
            const notificationDropdown = document.getElementById('notificationDropdown');
            const userMenuButton = document.getElementById('userMenuButton');
            const userDropdown = document.getElementById('userDropdown');
            
            // Toggle sidebar on mobile (unified with desktop behavior)
            if (mobileMenuButton && sidebar && mainContent) {
                mobileMenuButton.addEventListener('click', function(e) {
                    e.stopPropagation();
                    sidebar.classList.toggle('collapsed');
                    mainContent.classList.toggle('expanded');
                    const isCollapsed = sidebar.classList.contains('collapsed');
                    localStorage.setItem('sidebarCollapsed', isCollapsed);
                });
            }
            
            // Toggle sidebar on desktop
            if (toggleSidebar && sidebar && mainContent) {
                let isCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
                
                const toggleSidebarState = () => {
                    isCollapsed = !isCollapsed;
                    localStorage.setItem('sidebarCollapsed', isCollapsed);
                    
                    if (isCollapsed) {
                        sidebar.classList.add('collapsed');
                        mainContent.classList.add('expanded');
                        toggleSidebar.innerHTML = '<i class="fas fa-chevron-right"></i>';
                    } else {
                        sidebar.classList.remove('collapsed');
                        mainContent.classList.remove('expanded');
                        toggleSidebar.innerHTML = '<i class="fas fa-chevron-left"></i>';
                    }
                };
                
                // Initialize sidebar state
                if (isCollapsed) {
                    sidebar.classList.add('collapsed');
                    mainContent.classList.add('expanded');
                    toggleSidebar.innerHTML = '<i class="fas fa-chevron-right"></i>';
                }
                
                toggleSidebar.addEventListener('click', toggleSidebarState);
            }
            
            // Toggle notifications dropdown
            if (notificationButton && notificationDropdown) {
                notificationButton.addEventListener('click', function(e) {
                    e.stopPropagation();
                    notificationDropdown.classList.toggle('hidden');
                    userDropdown.classList.add('hidden');
                });
            }
            
            // Toggle user dropdown
            if (userMenuButton && userDropdown) {
                userMenuButton.addEventListener('click', function(e) {
                    e.stopPropagation();
                    userDropdown.classList.toggle('hidden');
                    notificationDropdown.classList.add('hidden');
                });
            }
            
            // Close dropdowns when clicking outside
            document.addEventListener('click', function() {
                if (notificationDropdown) notificationDropdown.classList.add('hidden');
                if (userDropdown) userDropdown.classList.add('hidden');
            });
            
            // Update server time every second
            function updateServerTime() {
                const now = new Date();
                const timeString = now.getFullYear() + '-' + 
                    String(now.getMonth() + 1).padStart(2, '0') + '-' + 
                    String(now.getDate()).padStart(2, '0') + ' ' + 
                    String(now.getHours()).padStart(2, '0') + ':' + 
                    String(now.getMinutes()).padStart(2, '0') + ':' + 
                    String(now.getSeconds()).padStart(2, '0');
                
                const timeElement = document.getElementById('serverTime');
                if (timeElement) {
                    timeElement.textContent = timeString;
                }
            }
            
            setInterval(updateServerTime, 1000);
            
            // Show loading overlay for form submissions
            const forms = document.querySelectorAll('form');
            forms.forEach(form => {
                form.addEventListener('submit', function() {
                    const loadingOverlay = document.getElementById('loadingOverlay');
                    if (loadingOverlay) {
                        loadingOverlay.classList.remove('hidden');
                    }
                });
            });
            
            // Auto-hide flash messages after 5 seconds
            setTimeout(function() {
                const flashMessages = document.querySelectorAll('.fixed.top-4.right-4');
                flashMessages.forEach(message => {
                    message.style.transition = 'opacity 0.5s ease-out';
                    message.style.opacity = '0';
                    setTimeout(() => message.remove(), 500);
                });
            }, 5000);
            
            // Initialize dropdown menus
            const dropdownButtons = document.querySelectorAll('button[aria-expanded]');
            dropdownButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const expanded = this.getAttribute('aria-expanded') === 'true' || false;
                    this.setAttribute('aria-expanded', !expanded);
                    const dropdown = this.nextElementSibling;
                    if (dropdown) {
                        dropdown.classList.toggle('hidden');
                    }
                });
            });

            // Ensure page starts at the top (some browsers restore scroll position)
            setTimeout(function(){
                try { window.scrollTo({ top: 0, left: 0, behavior: 'auto' }); } catch (e) { window.scrollTo(0, 0); }
            }, 0);
        });
        
        // Show toast notification
        function showToast(message, type = 'success') {
            const toast = document.getElementById('toast');
            const toastMessage = document.getElementById('toast-message');
            
            if (toast && toastMessage) {
                // Update message and style based on type
                toastMessage.textContent = message;
                
                // Reset classes
                toast.className = 'fixed top-4 right-4 z-50 px-6 py-3 rounded-lg shadow-lg flex items-center';
                
                // Add type-specific classes
                if (type === 'success') {
                    toast.classList.add('bg-green-500', 'text-white');
                } else if (type === 'error') {
                    toast.classList.add('bg-red-500', 'text-white');
                } else if (type === 'warning') {
                    toast.classList.add('bg-yellow-500', 'text-white');
                } else {
                    toast.classList.add('bg-gray-800', 'text-white');
                }
                
                // Show toast
                toast.classList.remove('hidden');
                
                // Hide after 5 seconds
                setTimeout(() => {
                    toast.classList.add('hidden');
                }, 5000);
            }
        }
        
        // Show loading overlay
        function showLoading() {
            const loadingOverlay = document.getElementById('loadingOverlay');
            if (loadingOverlay) {
                loadingOverlay.classList.remove('hidden');
            }
        }
        
        // Hide loading overlay
        function hideLoading() {
            const loadingOverlay = document.getElementById('loadingOverlay');
            if (loadingOverlay) {
                loadingOverlay.classList.add('hidden');
            }
        }
        
        // Confirm dialog
        function confirmDialog(message, callback) {
            if (confirm(message)) {
                if (typeof callback === 'function') {
                    callback();
                }
                return true;
            }
            return false;
        }
    </script>
</body>
</html>
