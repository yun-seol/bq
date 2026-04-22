// Performance Optimization Module

class PerformanceOptimizer {
    constructor() {
        this.criticalCSS = '';
        this.deferredResources = [];
        this.lazyImages = [];
        this.observer = null;
        
        this.init();
    }
    
    init() {
        this.setupLazyLoading();
        this.setupCriticalCSS();
        this.setupResourceHints();
        this.setupServiceWorker();
        this.monitorPerformance();
        this.optimizeImages();
    }
    
    // Enhanced Lazy Loading Implementation
    setupLazyLoading() {
        // Lazy load images
        this.observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const img = entry.target;
                    this.loadImage(img);
                    this.observer.unobserve(img);
                }
            });
        }, {
            rootMargin: '50px 0px',
            threshold: 0.01
        });
        
        // Observe all images with data-src
        document.querySelectorAll('img[data-src]').forEach(img => {
            this.observer.observe(img);
        });
        
        // Lazy load CSS
        this.setupLazyCSS();
        
        // Lazy load JavaScript modules
        this.setupLazyJS();
    }
    
    loadImage(img) {
        const src = img.dataset.src;
        const srcset = img.dataset.srcset;
        
        if (src) {
            // Create a new image to preload
            const imageLoader = new Image();
            
            imageLoader.onload = () => {
                img.src = src;
                if (srcset) img.srcset = srcset;
                img.classList.add('loaded');
                img.classList.remove('loading');
            };
            
            imageLoader.onerror = () => {
                img.src = '/assets/images/placeholder.jpg';
                img.classList.add('error');
                img.classList.remove('loading');
            };
            
            img.classList.add('loading');
            imageLoader.src = src;
        }
    }
    
    setupLazyCSS() {
        // Lazy load non-critical CSS
        const lazyCSS = [
            '/assets/css/components.css',
            '/assets/css/animations.css',
            '/assets/css/print.css'
        ];
        
        lazyCSS.forEach(href => {
            this.loadCSS(href);
        });
    }
    
    loadCSS(href) {
        const link = document.createElement('link');
        link.rel = 'stylesheet';
        link.href = href;
        link.media = 'print';
        link.onload = () => {
            link.media = 'all';
        };
        document.head.appendChild(link);
    }
    
    setupLazyJS() {
        // Lazy load JavaScript modules based on user interaction
        const lazyModules = {
            '.reservation-form': () => import('./pages/reservation.js'),
            '.plant-search': () => import('./pages/plants.js'),
            '.notice-section': () => import('./pages/notice.js')
        };
        
        Object.entries(lazyModules).forEach(([selector, moduleLoader]) => {
            const element = document.querySelector(selector);
            if (element) {
                const loadModule = () => {
                    moduleLoader().then(module => {
                        console.log(`Lazy loaded module for ${selector}`);
                    }).catch(err => {
                        console.error(`Failed to load module for ${selector}:`, err);
                    });
                };
                
                // Load on first interaction
                element.addEventListener('click', loadModule, { once: true });
                element.addEventListener('focus', loadModule, { once: true });
            }
        });
    }
    
    // Critical CSS Implementation
    setupCriticalCSS() {
        this.criticalCSS = `
            /* Critical Above-the-fold CSS */
            * {
                box-sizing: border-box;
                margin: 0;
                padding: 0;
            }
            
            body {
                font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
                line-height: 1.6;
                color: #333;
                background: #fff;
            }
            
            .header {
                position: sticky;
                top: 0;
                z-index: 1000;
                background: #fff;
                box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            }
            
            .nav {
                display: flex;
                justify-content: space-between;
                align-items: center;
                padding: 1rem 2rem;
                max-width: 1200px;
                margin: 0 auto;
            }
            
            .hero {
                height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                color: white;
                text-align: center;
            }
            
            .btn {
                display: inline-block;
                padding: 12px 24px;
                border: none;
                border-radius: 4px;
                text-decoration: none;
                font-weight: 500;
                cursor: pointer;
                transition: all 0.3s ease;
            }
            
            .btn-primary {
                background: #007bff;
                color: white;
            }
            
            .btn-primary:hover {
                background: #0056b3;
                transform: translateY(-2px);
            }
            
            /* Loading states */
            .loading {
                opacity: 0.6;
                filter: blur(2px);
                transition: all 0.3s ease;
            }
            
            .loaded {
                opacity: 1;
                filter: blur(0);
            }
            
            /* Responsive */
            @media (max-width: 768px) {
                .nav {
                    padding: 1rem;
                }
                
                .hero {
                    height: 70vh;
                    padding: 2rem 1rem;
                }
            }
        `;
        
        // Inject critical CSS immediately
        const style = document.createElement('style');
        style.textContent = this.criticalCSS;
        document.head.insertBefore(style, document.head.firstChild);
    }
    
    // Resource Hints for better loading
    setupResourceHints() {
        const hints = [
            // DNS prefetch for external domains
            { rel: 'dns-prefetch', href: '//fonts.googleapis.com' },
            { rel: 'dns-prefetch', href: '//api.openweathermap.org' },
            
            // Preconnect for critical resources
            { rel: 'preconnect', href: '//fonts.gstatic.com', crossorigin: true },
            
            // Prefetch for likely next pages
            { rel: 'prefetch', href: '/plants/' },
            { rel: 'prefetch', href: '/reservation/' },
            
            // Preload critical resources
            { rel: 'preload', href: '/assets/fonts/main.woff2', as: 'font', type: 'font/woff2', crossorigin: true },
            { rel: 'preload', href: '/assets/images/hero-bg.jpg', as: 'image' }
        ];
        
        hints.forEach(hint => {
            const link = document.createElement('link');
            Object.assign(link, hint);
            document.head.appendChild(link);
        });
    }
    
    // Service Worker for Caching
    setupServiceWorker() {
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/sw.js')
                    .then(registration => {
                        console.log('SW registered: ', registration);
                    })
                    .catch(registrationError => {
                        console.log('SW registration failed: ', registrationError);
                    });
            });
        }
    }
    
    // Performance Monitoring
    monitorPerformance() {
        // Web Vitals monitoring
        this.measureCLS();
        this.measureFID();
        this.measureLCP();
        this.measureTTFB();
        
        // Custom metrics
        this.measureResourceLoadTime();
        this.measureInteractionDelay();
    }
    
    measureCLS() {
        let clsValue = 0;
        let clsEntries = [];
        
        const observer = new PerformanceObserver((list) => {
            for (const entry of list.getEntries()) {
                if (!entry.hadRecentInput) {
                    clsEntries.push(entry);
                    clsValue += entry.value;
                }
            }
            console.log('CLS:', clsValue);
        });
        
        observer.observe({ type: 'layout-shift', buffered: true });
    }
    
    measureFID() {
        const observer = new PerformanceObserver((list) => {
            for (const entry of list.getEntries()) {
                console.log('FID:', entry.processingStart - entry.startTime);
            }
        });
        
        observer.observe({ type: 'first-input', buffered: true });
    }
    
    measureLCP() {
        const observer = new PerformanceObserver((list) => {
            const entries = list.getEntries();
            const lastEntry = entries[entries.length - 1];
            console.log('LCP:', lastEntry.startTime);
        });
        
        observer.observe({ type: 'largest-contentful-paint', buffered: true });
    }
    
    measureTTFB() {
        const navEntry = performance.getEntriesByType('navigation')[0];
        const ttfb = navEntry.responseStart - navEntry.requestStart;
        console.log('TTFB:', ttfb);
    }
    
    measureResourceLoadTime() {
        window.addEventListener('load', () => {
            const resources = performance.getEntriesByType('resource');
            resources.forEach(resource => {
                if (resource.duration > 1000) { // Resources taking more than 1s
                    console.warn(`Slow resource: ${resource.name} (${resource.duration}ms)`);
                }
            });
        });
    }
    
    measureInteractionDelay() {
        const interactions = ['click', 'keydown', 'touchstart'];
        
        interactions.forEach(type => {
            document.addEventListener(type, (e) => {
                const start = performance.now();
                
                requestAnimationFrame(() => {
                    const delay = performance.now() - start;
                    if (delay > 100) { // Interactions taking more than 100ms
                        console.warn(`Slow interaction: ${type} (${delay}ms)`);
                    }
                });
            });
        });
    }
    
    // Image Optimization
    optimizeImages() {
        // Add responsive image srcset
        document.querySelectorAll('img[data-sizes]').forEach(img => {
            const sizes = JSON.parse(img.dataset.sizes);
            const srcset = Object.entries(sizes)
                .map(([size, url]) => `${url} ${size}w`)
                .join(', ');
            
            img.srcset = srcset;
            img.sizes = '(max-width: 768px) 100vw, (max-width: 1200px) 50vw, 33vw';
        });
        
        // Convert images to WebP when supported
        this.setupWebPSupport();
    }
    
    setupWebPSupport() {
        const supportsWebP = this.checkWebPSupport();
        
        if (supportsWebP) {
            document.querySelectorAll('img[data-src]').forEach(img => {
                const src = img.dataset.src;
                if (src && !src.includes('.webp')) {
                    const webpSrc = src.replace(/\.(jpg|jpeg|png)$/i, '.webp');
                    
                    // Check if WebP version exists
                    fetch(webpSrc, { method: 'HEAD' })
                        .then(response => {
                            if (response.ok) {
                                img.dataset.src = webpSrc;
                            }
                        })
                        .catch(() => {
                            // WebP version doesn't exist, keep original
                        });
                }
            });
        }
    }
    
    checkWebPSupport() {
        const canvas = document.createElement('canvas');
        canvas.width = 1;
        canvas.height = 1;
        return canvas.toDataURL('image/webp').indexOf('data:image/webp') === 0;
    }
    
    // CSS and JS Minification (development helper)
    minifyResources() {
        // This would typically be done during build process
        console.log('Minification should be done during build process');
        
        // Remove unused CSS
        this.removeUnusedCSS();
    }
    
    removeUnusedCSS() {
        // Simple unused CSS detection
        const stylesheets = document.querySelectorAll('style, link[rel="stylesheet"]');
        const usedSelectors = new Set();
        
        // Collect all used selectors
        document.querySelectorAll('*').forEach(element => {
            usedSelectors.add(element.tagName.toLowerCase());
            
            if (element.id) {
                usedSelectors.add(`#${element.id}`);
            }
            
            element.classList.forEach(className => {
                usedSelectors.add(`.${className}`);
            });
        });
        
        console.log('Used selectors:', usedSelectors.size);
    }
    
    // Caching Strategies
    setupCaching() {
        // Cache static resources
        const staticResources = [
            '/assets/css/main.css',
            '/assets/js/common.js',
            '/assets/images/logo.png'
        ];
        
        if ('caches' in window) {
            caches.open('static-v1').then(cache => {
                cache.addAll(staticResources);
            });
        }
    }
    
    // Resource bundling and code splitting
    setupResourceBundling() {
        // Dynamic imports for code splitting
        const loadPageModule = (page) => {
            switch (page) {
                case 'plants':
                    return import('./pages/plants.js');
                case 'reservation':
                    return import('./pages/reservation.js');
                case 'notice':
                    return import('./pages/notice.js');
                default:
                    return Promise.resolve();
            }
        };
        
        // Preload modules based on navigation hints
        document.querySelectorAll('a[href]').forEach(link => {
            link.addEventListener('mouseenter', () => {
                const page = this.getPageFromURL(link.href);
                if (page) {
                    loadPageModule(page);
                }
            });
        });
    }
    
    getPageFromURL(url) {
        const path = new URL(url, window.location.origin).pathname;
        return path.split('/')[1] || 'home';
    }
    
    // Font optimization
    optimizeFonts() {
        // Preload critical fonts
        const criticalFonts = [
            '/assets/fonts/main-regular.woff2',
            '/assets/fonts/main-bold.woff2'
        ];
        
        criticalFonts.forEach(font => {
            const link = document.createElement('link');
            link.rel = 'preload';
            link.as = 'font';
            link.type = 'font/woff2';
            link.crossOrigin = 'anonymous';
            link.href = font;
            document.head.appendChild(link);
        });
        
        // Font display optimization
        const fontFaces = document.querySelectorAll('@font-face');
        fontFaces.forEach(fontFace => {
            fontFace.style.fontDisplay = 'swap';
        });
    }
    
    // Database query optimization for PHP backend
    generateOptimizationReport() {
        const report = {
            timestamp: new Date().toISOString(),
            performance: {
                lcp: this.lastLCP || 0,
                fid: this.lastFID || 0,
                cls: this.lastCLS || 0,
                ttfb: this.lastTTFB || 0
            },
            resources: {
                total: performance.getEntriesByType('resource').length,
                slow: performance.getEntriesByType('resource').filter(r => r.duration > 1000).length
            },
            optimization: {
                lazyImagesCount: document.querySelectorAll('img[data-src]').length,
                criticalCSSLoaded: !!document.querySelector('style'),
                serviceWorkerActive: navigator.serviceWorker?.controller ? true : false
            }
        };
        
        console.log('Performance Report:', report);
        return report;
    }
}

// Initialize performance optimizer
document.addEventListener('DOMContentLoaded', () => {
    const optimizer = new PerformanceOptimizer();
    
    // Make it globally available for debugging
    window.performanceOptimizer = optimizer;
});

// Export for module use
if (typeof module !== 'undefined' && module.exports) {
    module.exports = PerformanceOptimizer;
}