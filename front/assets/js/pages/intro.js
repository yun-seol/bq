// Introduction pages JavaScript

document.addEventListener('DOMContentLoaded', function() {
    // Sidebar menu active state
    const sidebarLinks = document.querySelectorAll('.sidebar-menu a');
    const currentPath = window.location.pathname;
    
    sidebarLinks.forEach(link => {
        if (link.href.includes(currentPath)) {
            link.classList.add('active');
        }
        
        link.addEventListener('click', function() {
            sidebarLinks.forEach(l => l.classList.remove('active'));
            this.classList.add('active');
        });
    });
    
    // Image gallery functionality
    const galleryItems = document.querySelectorAll('.gallery-item');
    galleryItems.forEach(item => {
        item.addEventListener('click', function() {
            const imageSrc = this.dataset.image;
            if (imageSrc) {
                openImageModal(imageSrc, this.textContent);
            } else {
                // For demo purposes, show placeholder
                utils.showToast('이미지를 불러올 수 없습니다.', 'info');
            }
        });
        
        // Add hover effect
        item.addEventListener('mouseenter', function() {
            this.style.transform = 'scale(1.05)';
        });
        
        item.addEventListener('mouseleave', function() {
            this.style.transform = 'scale(1)';
        });
    });
    
    // Create image modal
    function openImageModal(src, alt) {
        const modal = document.createElement('div');
        modal.className = 'image-modal';
        modal.style.cssText = `
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.9);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 10000;
            cursor: pointer;
        `;
        
        modal.innerHTML = `
            <div style="position: relative; max-width: 90%; max-height: 90%;">
                <img src="${src}" alt="${alt}" style="width: 100%; height: auto; border-radius: 8px;">
                <div style="position: absolute; top: -40px; right: 0; color: white; font-size: 24px; cursor: pointer;">&times;</div>
                <div style="position: absolute; bottom: -40px; left: 0; color: white; font-size: 16px;">${alt}</div>
            </div>
        `;
        
        document.body.appendChild(modal);
        
        // Close modal on click
        modal.addEventListener('click', function() {
            document.body.removeChild(modal);
        });
        
        // Close on escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                document.body.removeChild(modal);
            }
        }, { once: true });
    }
    
    // Table responsive handling
    const tables = document.querySelectorAll('.content-table');
    tables.forEach(table => {
        const wrapper = document.createElement('div');
        wrapper.className = 'table-wrapper';
        wrapper.style.cssText = `
            overflow-x: auto;
            margin: 24px 0;
            border-radius: 8px;
            box-shadow: var(--shadow-light);
        `;
        
        table.parentNode.insertBefore(wrapper, table);
        wrapper.appendChild(table);
    });
    
    // Info cards animation
    const infoCards = document.querySelectorAll('.info-card');
    
    const observeCards = new IntersectionObserver((entries) => {
        entries.forEach((entry, index) => {
            if (entry.isIntersecting) {
                setTimeout(() => {
                    entry.target.style.transform = 'translateY(0)';
                    entry.target.style.opacity = '1';
                }, index * 100);
            }
        });
    }, { threshold: 0.1 });
    
    infoCards.forEach(card => {
        card.style.transform = 'translateY(30px)';
        card.style.opacity = '0';
        card.style.transition = 'all 0.6s ease';
        observeCards.observe(card);
    });
    
    // Smooth scroll for table of contents (if exists)
    const tocLinks = document.querySelectorAll('a[href^="#"]');
    tocLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            const targetId = this.getAttribute('href');
            const targetElement = document.querySelector(targetId);
            
            if (targetElement) {
                const offsetTop = targetElement.getBoundingClientRect().top + window.pageYOffset - 80;
                window.scrollTo({
                    top: offsetTop,
                    behavior: 'smooth'
                });
            }
        });
    });
    
    // Print functionality
    function addPrintButton() {
        const printBtn = document.createElement('button');
        printBtn.textContent = '인쇄하기';
        printBtn.className = 'btn btn-secondary';
        printBtn.style.cssText = `
            position: fixed;
            top: 120px;
            right: 20px;
            z-index: 1000;
            display: none;
        `;
        
        printBtn.addEventListener('click', function() {
            window.print();
        });
        
        document.body.appendChild(printBtn);
        
        // Show print button on desktop
        if (window.innerWidth > 768) {
            printBtn.style.display = 'block';
        }
    }
    
    // Progress indicator for long content
    function addProgressIndicator() {
        const progress = document.createElement('div');
        progress.className = 'reading-progress';
        progress.style.cssText = `
            position: fixed;
            top: 0;
            left: 0;
            width: 0%;
            height: 3px;
            background: var(--primary-color);
            z-index: 1001;
            transition: width 0.3s ease;
        `;
        
        document.body.appendChild(progress);
        
        window.addEventListener('scroll', function() {
            const windowHeight = window.innerHeight;
            const documentHeight = document.documentElement.scrollHeight - windowHeight;
            const scrolled = window.scrollY;
            const progressPercent = (scrolled / documentHeight) * 100;
            
            progress.style.width = Math.min(progressPercent, 100) + '%';
        });
    }
    
    // Initialize features for content pages
    const mainContent = document.querySelector('.main-content');
    if (mainContent && mainContent.scrollHeight > window.innerHeight * 2) {
        addPrintButton();
        addProgressIndicator();
    }
    
    // Search within page content
    function addPageSearch() {
        const searchContainer = document.createElement('div');
        searchContainer.className = 'page-search';
        searchContainer.style.cssText = `
            position: sticky;
            top: 80px;
            background: var(--bg-light);
            padding: 16px;
            border-radius: 8px;
            margin-bottom: 24px;
            z-index: 100;
        `;
        
        searchContainer.innerHTML = `
            <input type="text" placeholder="페이지 내용 검색..." style="
                width: 100%;
                padding: 8px 12px;
                border: 1px solid var(--border-color);
                border-radius: 6px;
                font-size: 14px;
            ">
            <div class="search-results-count" style="
                margin-top: 8px;
                font-size: 12px;
                color: var(--text-light);
                display: none;
            "></div>
        `;
        
        const sidebar = document.querySelector('.sidebar');
        if (sidebar) {
            sidebar.insertBefore(searchContainer, sidebar.firstChild);
            
            const searchInput = searchContainer.querySelector('input');
            const resultsCount = searchContainer.querySelector('.search-results-count');
            
            searchInput.addEventListener('input', function() {
                const query = this.value.toLowerCase().trim();
                const mainContent = document.querySelector('.main-content');
                
                if (query.length > 2) {\n                    highlightPageContent(mainContent, query, resultsCount);\n                } else {\n                    clearPageHighlights(mainContent, resultsCount);\n                }\n            });\n        }\n    }\n    \n    function highlightPageContent(container, query, resultsCount) {\n        clearPageHighlights(container, resultsCount);\n        \n        const walker = document.createTreeWalker(\n            container,\n            NodeFilter.SHOW_TEXT,\n            null,\n            false\n        );\n        \n        const textNodes = [];\n        let node;\n        \n        while (node = walker.nextNode()) {\n            if (node.nodeValue.toLowerCase().includes(query)) {\n                textNodes.push(node);\n            }\n        }\n        \n        textNodes.forEach(textNode => {\n            const parent = textNode.parentNode;\n            const text = textNode.nodeValue;\n            const regex = new RegExp(`(${query})`, 'gi');\n            const highlightedText = text.replace(regex, '<mark class=\"page-highlight\">$1</mark>');\n            \n            const wrapper = document.createElement('span');\n            wrapper.innerHTML = highlightedText;\n            parent.replaceChild(wrapper, textNode);\n        });\n        \n        // Show results count\n        const highlights = container.querySelectorAll('.page-highlight');\n        if (highlights.length > 0) {\n            resultsCount.style.display = 'block';\n            resultsCount.textContent = `${highlights.length}개 결과 발견`;\n        }\n    }\n    \n    function clearPageHighlights(container, resultsCount) {\n        const highlights = container.querySelectorAll('.page-highlight');\n        highlights.forEach(highlight => {\n            const parent = highlight.parentNode;\n            parent.replaceChild(document.createTextNode(highlight.textContent), highlight);\n            parent.normalize();\n        });\n        \n        resultsCount.style.display = 'none';\n    }\n    \n    // Add page search for content-heavy pages\n    if (document.querySelector('.sidebar') && document.querySelector('.main-content')) {\n        addPageSearch();\n    }\n    \n    console.log('Introduction page initialized');\n});