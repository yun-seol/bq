// Common JavaScript for Botanical Garden Website

document.addEventListener('DOMContentLoaded', function() {
    // Mobile menu toggle
    const menuToggle = document.querySelector('.btn-menu-toggle');
    const gnb = document.querySelector('#gnb');
    
    if (menuToggle) {
        menuToggle.addEventListener('click', function() {
            gnb.classList.toggle('active');
            this.classList.toggle('active');
        });
    }

    // Smooth scroll for anchor links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });

    // Search functionality
    const searchBtn = document.querySelector('.btn-search');
    const searchInput = document.querySelector('#search-input');
    
    if (searchBtn && searchInput) {
        searchBtn.addEventListener('click', function() {
            const keyword = searchInput.value.trim();
            if (keyword) {
                // Redirect to search results page
                window.location.href = `/search.php?q=${encodeURIComponent(keyword)}`;
            }
        });
        
        searchInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                searchBtn.click();
            }
        });
    }

    // Dropdown menu handling
    const gnbItems = document.querySelectorAll('.gnb-item');
    
    gnbItems.forEach(item => {
        const link = item.querySelector('.gnb-link');
        const subMenu = item.querySelector('.sub-menu');
        
        if (subMenu) {
            let timeout;
            
            item.addEventListener('mouseenter', function() {
                clearTimeout(timeout);
                subMenu.style.opacity = '1';
                subMenu.style.visibility = 'visible';
            });
            
            item.addEventListener('mouseleave', function() {
                timeout = setTimeout(() => {
                    subMenu.style.opacity = '0';
                    subMenu.style.visibility = 'hidden';
                }, 200);
            });
        }
    });

    // Form validation
    const forms = document.querySelectorAll('form');
    
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            const requiredFields = form.querySelectorAll('[required]');
            let isValid = true;
            
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    isValid = false;
                    field.classList.add('error');
                    
                    // Remove error class after user types
                    field.addEventListener('input', function() {
                        this.classList.remove('error');
                    }, { once: true });
                }
            });
            
            if (!isValid) {
                e.preventDefault();
                alert('필수 항목을 모두 입력해주세요.');
            }
        });
    });

    // Image lazy loading
    const images = document.querySelectorAll('img[data-src]');
    
    if ('IntersectionObserver' in window) {
        const imageObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const img = entry.target;
                    img.src = img.dataset.src;
                    img.classList.remove('lazy');
                    imageObserver.unobserve(img);
                }
            });
        });
        
        images.forEach(img => imageObserver.observe(img));
    }

    // Back to top button
    const backToTop = document.createElement('button');
    backToTop.innerHTML = '↑';
    backToTop.classList.add('back-to-top');
    backToTop.style.cssText = `
        position: fixed;
        bottom: 30px;
        right: 30px;
        width: 50px;
        height: 50px;
        background: var(--primary-color);
        color: white;
        border: none;
        border-radius: 50%;
        font-size: 20px;
        cursor: pointer;
        opacity: 0;
        visibility: hidden;
        transition: all 0.3s ease;
        z-index: 1000;
    `;
    
    document.body.appendChild(backToTop);
    
    window.addEventListener('scroll', function() {
        if (window.scrollY > 300) {
            backToTop.style.opacity = '1';
            backToTop.style.visibility = 'visible';
        } else {
            backToTop.style.opacity = '0';
            backToTop.style.visibility = 'hidden';
        }
    });
    
    backToTop.addEventListener('click', function() {
        window.scrollTo({
            top: 0,
            behavior: 'smooth'
        });
    });

    // Loading animation
    const loadingOverlay = document.createElement('div');
    loadingOverlay.id = 'loading-overlay';
    loadingOverlay.style.cssText = `
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(255, 255, 255, 0.9);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 9999;
        opacity: 0;
        visibility: hidden;
        transition: all 0.3s ease;
    `;
    
    loadingOverlay.innerHTML = `
        <div style="text-align: center;">
            <div style="width: 40px; height: 40px; border: 4px solid var(--border-color); border-top: 4px solid var(--primary-color); border-radius: 50%; animation: spin 1s linear infinite; margin-bottom: 16px;"></div>
            <p style="color: var(--text-color); margin: 0;">로딩중...</p>
        </div>
    `;
    
    document.body.appendChild(loadingOverlay);
    
    // Add CSS animation for spinner
    const style = document.createElement('style');
    style.textContent = `
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        .error {
            border-color: #dc3545 !important;
            box-shadow: 0 0 0 2px rgba(220, 53, 69, 0.1) !important;
        }
        
        @media (max-width: 768px) {
            #gnb {
                position: fixed;
                top: 80px;
                left: 0;
                width: 100%;
                background: white;
                box-shadow: var(--shadow);
                transform: translateY(-100%);
                opacity: 0;
                visibility: hidden;
                transition: all 0.3s ease;
                z-index: 999;
            }
            
            #gnb.active {
                transform: translateY(0);
                opacity: 1;
                visibility: visible;
            }
            
            .gnb-list {
                flex-direction: column;
                padding: 20px;
            }
            
            .gnb-item {
                margin: 0;
                border-bottom: 1px solid var(--border-color);
            }
            
            .gnb-link {
                padding: 16px 0;
            }
            
            .sub-menu {
                position: static;
                transform: none;
                box-shadow: none;
                border: none;
                background: var(--bg-light);
                margin-top: 8px;
                opacity: 1;
                visibility: visible;
            }
            
            .btn-menu-toggle.active span:nth-child(1) {
                transform: rotate(45deg) translate(5px, 5px);
            }
            
            .btn-menu-toggle.active span:nth-child(2) {
                opacity: 0;
            }
            
            .btn-menu-toggle.active span:nth-child(3) {
                transform: rotate(-45deg) translate(7px, -6px);
            }
        }
    `;
    document.head.appendChild(style);

    // Show loading on form submissions and page navigations
    window.showLoading = function() {
        loadingOverlay.style.opacity = '1';
        loadingOverlay.style.visibility = 'visible';
    };
    
    window.hideLoading = function() {
        loadingOverlay.style.opacity = '0';
        loadingOverlay.style.visibility = 'hidden';
    };
    
    // Auto-hide loading on page load
    window.addEventListener('load', hideLoading);
    
    // Show loading on external link clicks
    document.querySelectorAll('a[href^="http"]').forEach(link => {
        if (!link.href.includes(window.location.hostname)) {
            link.addEventListener('click', showLoading);
        }
    });
    
    // Initialize interactive features
    interactiveFeatures.initLightbox();
    interactiveFeatures.initAccordion();
    interactiveFeatures.initTabs();
    
    // Custom CSS for interactive features
    const interactiveStyles = document.createElement('style');
    interactiveStyles.textContent = `
        /* Lightbox styles */
        .lightbox-content {
            position: relative;
            max-width: 90vw;
            max-height: 90vh;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 20px 40px rgba(0,0,0,0.3);
        }
        
        .lightbox-close {
            position: absolute;
            top: 16px;
            right: 16px;
            width: 40px;
            height: 40px;
            background: rgba(0,0,0,0.5);
            color: white;
            border: none;
            border-radius: 50%;
            font-size: 24px;
            cursor: pointer;
            z-index: 10001;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background 0.3s ease;
        }
        
        .lightbox-close:hover {
            background: rgba(0,0,0,0.7);
        }
        
        .lightbox-image {
            max-width: 100%;
            max-height: calc(90vh - 60px);
            display: block;
        }
        
        .lightbox-caption {
            padding: 16px;
            margin: 0;
            background: #f8f9fa;
            color: var(--text-color);
            font-size: 14px;
        }
        
        /* Accordion styles */
        .accordion-item {
            border-bottom: 1px solid var(--border-color);
        }
        
        .accordion-header {
            padding: 20px;
            background: var(--bg-light);
            cursor: pointer;
            transition: background 0.3s ease;
            position: relative;
        }
        
        .accordion-header:hover {
            background: var(--bg-hover);
        }
        
        .accordion-header::after {
            content: '+';
            position: absolute;
            right: 20px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 20px;
            font-weight: bold;
            transition: transform 0.3s ease;
        }
        
        .accordion-item.active .accordion-header::after {
            transform: translateY(-50%) rotate(45deg);
        }
        
        .accordion-content {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease;
            background: white;
        }
        
        .accordion-content > * {
            padding: 20px;
        }
        
        /* Tab styles */
        .tabs {
            border: 1px solid var(--border-color);
            border-radius: 8px;
            overflow: hidden;
        }
        
        .tab-buttons {
            display: flex;
            background: var(--bg-light);
            border-bottom: 1px solid var(--border-color);
        }
        
        .tab-button {
            flex: 1;
            padding: 16px 20px;
            background: none;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
        }
        
        .tab-button:hover {
            background: var(--bg-hover);
        }
        
        .tab-button.active {
            background: white;
            color: var(--primary-color);
            font-weight: 500;
        }
        
        .tab-button.active::after {
            content: '';
            position: absolute;
            bottom: -1px;
            left: 0;
            right: 0;
            height: 2px;
            background: var(--primary-color);
        }
        
        .tab-content {
            display: none;
            padding: 20px;
        }
        
        .tab-content.active {
            display: block;
        }
        
        /* Confirm modal styles */
        .confirm-content {
            background: white;
            border-radius: 8px;
            padding: 32px;
            max-width: 400px;
            width: 90%;
            box-shadow: 0 20px 40px rgba(0,0,0,0.3);
        }
        
        .confirm-message {
            margin: 0 0 24px 0;
            font-size: 16px;
            line-height: 1.5;
            color: var(--text-color);
        }
        
        .confirm-buttons {
            display: flex;
            gap: 12px;
            justify-content: flex-end;
        }
        
        /* Enhanced error styling */
        .field-error {
            animation: shake 0.3s ease-in-out;
        }
        
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-4px); }
            75% { transform: translateX(4px); }
        }
    `;
    document.head.appendChild(interactiveStyles);
});

// Advanced form validation utilities
window.formValidator = {
    rules: {
        required: (value) => value.trim().length > 0,
        email: (value) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value),
        phone: (value) => /^(\d{2,3}-\d{3,4}-\d{4}|\d{10,11})$/.test(value.replace(/\s/g, '')),
        minLength: (value, length) => value.length >= length,
        maxLength: (value, length) => value.length <= length,
        number: (value) => !isNaN(value) && !isNaN(parseFloat(value)),
        date: (value) => !isNaN(Date.parse(value)),
        url: (value) => /^(https?|ftp):\/\/[^\s/$.?#].[^\s]*$/i.test(value)
    },
    
    messages: {
        required: '이 필드는 필수입니다.',
        email: '올바른 이메일 형식을 입력해주세요.',
        phone: '올바른 전화번호 형식을 입력해주세요.',
        minLength: '최소 {length}자 이상 입력해주세요.',
        maxLength: '최대 {length}자까지 입력 가능합니다.',
        number: '숫자만 입력 가능합니다.',
        date: '올바른 날짜 형식을 입력해주세요.',
        url: '올바른 URL 형식을 입력해주세요.'
    },
    
    validate: function(field, rules) {
        const value = field.value;
        const errors = [];
        
        for (const rule of rules) {
            const [ruleName, ruleValue] = rule.split(':');
            
            if (ruleName === 'required' && !this.rules.required(value)) {
                errors.push(this.messages.required);
            } else if (ruleName === 'email' && value && !this.rules.email(value)) {
                errors.push(this.messages.email);
            } else if (ruleName === 'phone' && value && !this.rules.phone(value)) {
                errors.push(this.messages.phone);
            } else if (ruleName === 'minLength' && value && !this.rules.minLength(value, parseInt(ruleValue))) {
                errors.push(this.messages.minLength.replace('{length}', ruleValue));
            } else if (ruleName === 'maxLength' && value && !this.rules.maxLength(value, parseInt(ruleValue))) {
                errors.push(this.messages.maxLength.replace('{length}', ruleValue));
            } else if (ruleName === 'number' && value && !this.rules.number(value)) {
                errors.push(this.messages.number);
            } else if (ruleName === 'date' && value && !this.rules.date(value)) {
                errors.push(this.messages.date);
            } else if (ruleName === 'url' && value && !this.rules.url(value)) {
                errors.push(this.messages.url);
            }
        }
        
        return errors;
    },
    
    showError: function(field, errors) {
        this.clearError(field);
        
        if (errors.length > 0) {
            field.classList.add('error');
            
            const errorDiv = document.createElement('div');
            errorDiv.className = 'field-error';
            errorDiv.textContent = errors[0];
            errorDiv.style.cssText = `
                color: #dc3545;
                font-size: 14px;
                margin-top: 4px;
                display: block;
            `;
            
            field.parentNode.appendChild(errorDiv);
            return false;
        }
        
        field.classList.remove('error');
        return true;
    },
    
    clearError: function(field) {
        field.classList.remove('error');
        const errorDiv = field.parentNode.querySelector('.field-error');
        if (errorDiv) {
            errorDiv.remove();
        }
    }
};

// AJAX helper functions
window.ajaxHelper = {
    request: function(url, options = {}) {
        const defaultOptions = {
            method: 'GET',
            headers: {
                'Content-Type': 'application/json'
            },
            timeout: 10000
        };
        
        const config = { ...defaultOptions, ...options };
        
        return new Promise((resolve, reject) => {
            const xhr = new XMLHttpRequest();
            
            xhr.timeout = config.timeout;
            xhr.onload = function() {
                if (xhr.status >= 200 && xhr.status < 300) {
                    try {
                        const response = JSON.parse(xhr.responseText);
                        resolve(response);
                    } catch (e) {
                        resolve(xhr.responseText);
                    }
                } else {
                    reject(new Error(`HTTP ${xhr.status}: ${xhr.statusText}`));
                }
            };
            
            xhr.onerror = () => reject(new Error('Network error'));
            xhr.ontimeout = () => reject(new Error('Request timeout'));
            
            xhr.open(config.method, url);
            
            if (config.headers) {
                Object.keys(config.headers).forEach(key => {
                    xhr.setRequestHeader(key, config.headers[key]);
                });
            }
            
            if (config.body) {
                xhr.send(typeof config.body === 'object' ? JSON.stringify(config.body) : config.body);
            } else {
                xhr.send();
            }
        });
    },
    
    get: function(url, params = {}) {
        const queryString = Object.keys(params)
            .map(key => `${encodeURIComponent(key)}=${encodeURIComponent(params[key])}`)
            .join('&');
            
        const fullUrl = queryString ? `${url}?${queryString}` : url;
        return this.request(fullUrl);
    },
    
    post: function(url, data) {
        return this.request(url, {
            method: 'POST',
            body: data,
            headers: {
                'Content-Type': 'application/json'
            }
        });
    },
    
    put: function(url, data) {
        return this.request(url, {
            method: 'PUT',
            body: data
        });
    },
    
    delete: function(url) {
        return this.request(url, {
            method: 'DELETE'
        });
    }
};

// Interactive features
window.interactiveFeatures = {
    // Image lightbox
    initLightbox: function() {
        const images = document.querySelectorAll('[data-lightbox]');
        
        images.forEach(img => {
            img.addEventListener('click', (e) => {
                e.preventDefault();
                this.showLightbox(img.src, img.alt || '');
            });
        });
    },
    
    showLightbox: function(src, alt) {
        const lightbox = document.createElement('div');
        lightbox.className = 'lightbox-overlay';
        lightbox.innerHTML = `
            <div class="lightbox-content">
                <button class="lightbox-close">&times;</button>
                <img src="${src}" alt="${alt}" class="lightbox-image">
                <p class="lightbox-caption">${alt}</p>
            </div>
        `;
        
        lightbox.style.cssText = `
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.9);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 10000;
            opacity: 0;
            transition: opacity 0.3s ease;
        `;
        
        document.body.appendChild(lightbox);
        
        setTimeout(() => {
            lightbox.style.opacity = '1';
        }, 10);
        
        const closeBtn = lightbox.querySelector('.lightbox-close');
        const closeLightbox = () => {
            lightbox.style.opacity = '0';
            setTimeout(() => {
                if (lightbox.parentNode) {
                    lightbox.parentNode.removeChild(lightbox);
                }
            }, 300);
        };
        
        closeBtn.addEventListener('click', closeLightbox);
        lightbox.addEventListener('click', (e) => {
            if (e.target === lightbox) {
                closeLightbox();
            }
        });
        
        document.addEventListener('keydown', function escHandler(e) {
            if (e.key === 'Escape') {
                closeLightbox();
                document.removeEventListener('keydown', escHandler);
            }
        });
    },
    
    // Accordion menus
    initAccordion: function() {
        const accordions = document.querySelectorAll('.accordion');
        
        accordions.forEach(accordion => {
            const headers = accordion.querySelectorAll('.accordion-header');
            
            headers.forEach(header => {
                header.addEventListener('click', () => {
                    const item = header.parentElement;
                    const content = item.querySelector('.accordion-content');
                    const isActive = item.classList.contains('active');
                    
                    // Close all other items
                    accordion.querySelectorAll('.accordion-item').forEach(otherItem => {
                        if (otherItem !== item) {
                            otherItem.classList.remove('active');
                            const otherContent = otherItem.querySelector('.accordion-content');
                            otherContent.style.maxHeight = '0';
                        }
                    });
                    
                    // Toggle current item
                    if (isActive) {
                        item.classList.remove('active');
                        content.style.maxHeight = '0';
                    } else {
                        item.classList.add('active');
                        content.style.maxHeight = content.scrollHeight + 'px';
                    }
                });
            });
        });
    },
    
    // Tab navigation
    initTabs: function() {
        const tabContainers = document.querySelectorAll('.tabs');
        
        tabContainers.forEach(container => {
            const tabButtons = container.querySelectorAll('.tab-button');
            const tabContents = container.querySelectorAll('.tab-content');
            
            tabButtons.forEach(button => {
                button.addEventListener('click', () => {
                    const targetId = button.dataset.tab;
                    
                    // Remove active class from all buttons and contents
                    tabButtons.forEach(btn => btn.classList.remove('active'));
                    tabContents.forEach(content => content.classList.remove('active'));
                    
                    // Add active class to clicked button and corresponding content
                    button.classList.add('active');
                    const targetContent = container.querySelector(`#${targetId}`);
                    if (targetContent) {
                        targetContent.classList.add('active');
                    }
                });
            });
        });
    }
};

// Utility functions
window.utils = {
    // Format phone number
    formatPhone: function(phone) {
        const cleaned = phone.replace(/\D/g, '');
        const match = cleaned.match(/^(\d{3})(\d{4})(\d{4})$/);
        if (match) {
            return match[1] + '-' + match[2] + '-' + match[3];
        }
        return phone;
    },
    
    // Format price
    formatPrice: function(price) {
        return parseInt(price).toLocaleString() + '원';
    },
    
    // Validate email
    validateEmail: function(email) {
        const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return re.test(email);
    },
    
    // Format date
    formatDate: function(date, format = 'YYYY-MM-DD') {
        const d = new Date(date);
        const year = d.getFullYear();
        const month = String(d.getMonth() + 1).padStart(2, '0');
        const day = String(d.getDate()).padStart(2, '0');
        const hours = String(d.getHours()).padStart(2, '0');
        const minutes = String(d.getMinutes()).padStart(2, '0');
        
        return format
            .replace('YYYY', year)
            .replace('MM', month)
            .replace('DD', day)
            .replace('HH', hours)
            .replace('mm', minutes);
    },
    
    // Debounce function
    debounce: function(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    },
    
    // Throttle function
    throttle: function(func, limit) {
        let inThrottle;
        return function() {
            const args = arguments;
            const context = this;
            if (!inThrottle) {
                func.apply(context, args);
                inThrottle = true;
                setTimeout(() => inThrottle = false, limit);
            }
        };
    },
    
    // Show toast message
    showToast: function(message, type = 'info', duration = 3000) {
        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        toast.textContent = message;
        toast.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 16px 24px;
            background: var(--primary-color);
            color: white;
            border-radius: 8px;
            box-shadow: var(--shadow);
            z-index: 10000;
            opacity: 0;
            transform: translateX(100%);
            transition: all 0.3s ease;
        `;
        
        if (type === 'error') {
            toast.style.background = '#dc3545';
        } else if (type === 'success') {
            toast.style.background = '#28a745';
        } else if (type === 'warning') {
            toast.style.background = '#ffc107';
            toast.style.color = '#212529';
        }
        
        document.body.appendChild(toast);
        
        setTimeout(() => {
            toast.style.opacity = '1';
            toast.style.transform = 'translateX(0)';
        }, 100);
        
        setTimeout(() => {
            toast.style.opacity = '0';
            toast.style.transform = 'translateX(100%)';
            setTimeout(() => {
                if (toast.parentNode) {
                    toast.parentNode.removeChild(toast);
                }
            }, 300);
        }, duration);
    },
    
    // Show confirmation modal
    showConfirm: function(message, onConfirm, onCancel) {
        const modal = document.createElement('div');
        modal.className = 'confirm-modal';
        modal.innerHTML = `
            <div class="confirm-content">
                <p class="confirm-message">${message}</p>
                <div class="confirm-buttons">
                    <button class="btn btn-secondary confirm-cancel">취소</button>
                    <button class="btn btn-primary confirm-ok">확인</button>
                </div>
            </div>
        `;
        
        modal.style.cssText = `
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 10000;
            opacity: 0;
            transition: opacity 0.3s ease;
        `;
        
        document.body.appendChild(modal);
        
        setTimeout(() => {
            modal.style.opacity = '1';
        }, 10);
        
        const closeModal = () => {
            modal.style.opacity = '0';
            setTimeout(() => {
                if (modal.parentNode) {
                    modal.parentNode.removeChild(modal);
                }
            }, 300);
        };
        
        modal.querySelector('.confirm-ok').addEventListener('click', () => {
            if (onConfirm) onConfirm();
            closeModal();
        });
        
        modal.querySelector('.confirm-cancel').addEventListener('click', () => {
            if (onCancel) onCancel();
            closeModal();
        });
    },
    
    // Local storage helpers
    storage: {
        set: function(key, value) {
            try {
                localStorage.setItem(key, JSON.stringify(value));
                return true;
            } catch (e) {
                console.error('Storage set error:', e);
                return false;
            }
        },
        
        get: function(key, defaultValue = null) {
            try {
                const item = localStorage.getItem(key);
                return item ? JSON.parse(item) : defaultValue;
            } catch (e) {
                console.error('Storage get error:', e);
                return defaultValue;
            }
        },
        
        remove: function(key) {
            try {
                localStorage.removeItem(key);
                return true;
            } catch (e) {
                console.error('Storage remove error:', e);
                return false;
            }
        },
        
        clear: function() {
            try {
                localStorage.clear();
                return true;
            } catch (e) {
                console.error('Storage clear error:', e);
                return false;
            }
        }
    }
};