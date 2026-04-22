document.addEventListener('DOMContentLoaded', function() {
    // 네비게이션 기능 초기화
    initializeNavigation();
    
    function initializeNavigation() {
        // 드롭다운 메뉴 토글 (템플릿 호환: .has-dropdown, .dropdown 모두 지원)
        const navItems = document.querySelectorAll('.nav-item.has-dropdown, .nav-item.dropdown');
        navItems.forEach(item => {
            const link = item.querySelector('.nav-link');
            const dropdown = item.querySelector('.dropdown-menu');
            if (!link || !dropdown) return;
            
            // 마우스 오버/아웃 이벤트
            item.addEventListener('mouseenter', function() {
                this.classList.add('open');
                link.setAttribute('aria-expanded', 'true');
            });
            
            item.addEventListener('mouseleave', function() {
                this.classList.remove('open');
                link.setAttribute('aria-expanded', 'false');
            });
            
            // 키보드 접근성
            link.addEventListener('focus', function() {
                item.classList.add('open');
                this.setAttribute('aria-expanded', 'true');
            });
            
            // ESC 키로 메뉴 닫기
            dropdown.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    item.classList.remove('open');
                    link.setAttribute('aria-expanded', 'false');
                    link.focus();
                }
            });
        });
        
        // 모바일 메뉴 토글
        const mobileMenuToggle = document.querySelector('[data-mobile-menu-toggle]');
        const mobileMenuOverlay = document.querySelector('[data-mobile-menu-overlay]');
        const mobileMenuClose = document.querySelector('[data-mobile-menu-close]');
        const body = document.body;
        
        if (mobileMenuToggle && mobileMenuOverlay) {
            mobileMenuToggle.addEventListener('click', function() {
                mobileMenuOverlay.classList.add('active');
                body.classList.add('mobile-menu-open');
                this.setAttribute('aria-label', '메뉴 닫기');
            });
        }
        
        if (mobileMenuClose && mobileMenuOverlay) {
            mobileMenuClose.addEventListener('click', closeMobileMenu);
        }
        
        // 오버레이 클릭으로 메뉴 닫기
        if (mobileMenuOverlay) {
            mobileMenuOverlay.addEventListener('click', function(e) {
                if (e.target === this) {
                    closeMobileMenu();
                }
            });
        }
        
        // 모바일 서브메뉴 토글
        const submenuToggles = document.querySelectorAll('[data-submenu-toggle]');
        submenuToggles.forEach(toggle => {
            toggle.addEventListener('click', function() {
                const menuItem = this.closest('.mobile-menu-item');
                if (!menuItem) return;
                const submenu = menuItem.querySelector('.mobile-submenu');
                if (!submenu) return;
                const isOpen = menuItem.classList.contains('open');
                
                // 다른 열린 서브메뉴들 닫기
                submenuToggles.forEach(otherToggle => {
                    if (otherToggle !== this) {
                        const otherItem = otherToggle.closest('.mobile-menu-item');
                        if (otherItem) otherItem.classList.remove('open');
                    }
                });
                
                // 현재 서브메뉴 토글
                menuItem.classList.toggle('open');
                this.setAttribute('aria-label', 
                    isOpen ? 
                    this.textContent + ' 하위메뉴 열기' : 
                    this.textContent + ' 하위메뉴 닫기'
                );
            });
        });
        
        function closeMobileMenu() {
            if (!mobileMenuOverlay) return;
            mobileMenuOverlay.classList.remove('active');
            body.classList.remove('mobile-menu-open');
            if (mobileMenuToggle) {
                mobileMenuToggle.setAttribute('aria-label', '메뉴 열기');
            }
            
            // 모든 서브메뉴 닫기
            document.querySelectorAll('.mobile-menu-item.open').forEach(item => {
                item.classList.remove('open');
            });
        }
        
        // ESC 키로 모바일 메뉴 닫기
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && mobileMenuOverlay && mobileMenuOverlay.classList.contains('active')) {
                closeMobileMenu();
            }
        });
    }
});
