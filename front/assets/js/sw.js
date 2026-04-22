// Service Worker for Caching Strategy

const CACHE_NAME = 'newyunsl-v1.0.0';
const STATIC_CACHE = 'static-v1';
const DYNAMIC_CACHE = 'dynamic-v1';
const IMAGE_CACHE = 'images-v1';

// Resources to cache immediately
const STATIC_ASSETS = [
    '/',
    '/assets/css/main.css',
    '/assets/css/components.css',
    '/assets/js/common.js',
    '/assets/js/performance.js',
    '/assets/images/logo.png',
    '/assets/images/favicon.ico',
    '/assets/fonts/main-regular.woff2',
    '/assets/fonts/main-bold.woff2',
    '/offline.html'
];

// Resources to cache on demand
const CACHE_STRATEGIES = {
    '/assets/js/pages/': 'stale-while-revalidate',
    '/assets/images/': 'cache-first',
    '/api/': 'network-first',
    '/assets/css/': 'stale-while-revalidate'
};

// Install event - cache static assets
self.addEventListener('install', event => {
    console.log('Service Worker installing...');
    
    event.waitUntil(
        caches.open(STATIC_CACHE)
            .then(cache => {
                console.log('Caching static assets...');
                return cache.addAll(STATIC_ASSETS);
            })
            .then(() => {
                console.log('Static assets cached successfully');
                return self.skipWaiting();
            })
            .catch(error => {
                console.error('Failed to cache static assets:', error);
            })
    );
});

// Activate event - clean up old caches
self.addEventListener('activate', event => {
    console.log('Service Worker activating...');
    
    event.waitUntil(
        caches.keys()
            .then(cacheNames => {
                return Promise.all(
                    cacheNames.map(cacheName => {
                        if (cacheName !== STATIC_CACHE && 
                            cacheName !== DYNAMIC_CACHE && 
                            cacheName !== IMAGE_CACHE) {
                            console.log('Deleting old cache:', cacheName);
                            return caches.delete(cacheName);
                        }
                    })
                );
            })
            .then(() => {
                console.log('Old caches cleaned up');
                return self.clients.claim();
            })
    );
});

// Fetch event - implement caching strategies
self.addEventListener('fetch', event => {
    const { request } = event;
    const url = new URL(request.url);
    
    // Skip non-GET requests
    if (request.method !== 'GET') {
        return;
    }
    
    // Skip Chrome extensions
    if (url.protocol === 'chrome-extension:') {
        return;
    }
    
    event.respondWith(handleRequest(request));
});

async function handleRequest(request) {
    const url = new URL(request.url);
    
    try {
        // Static assets - cache first
        if (isStaticAsset(url.pathname)) {
            return await cacheFirst(request, STATIC_CACHE);
        }
        
        // Images - cache first with fallback
        if (isImage(url.pathname)) {
            return await cacheFirst(request, IMAGE_CACHE);
        }
        
        // API requests - network first
        if (url.pathname.startsWith('/api/')) {
            return await networkFirst(request, DYNAMIC_CACHE);
        }
        
        // CSS/JS modules - stale while revalidate
        if (isCSSOrJS(url.pathname)) {
            return await staleWhileRevalidate(request, DYNAMIC_CACHE);
        }
        
        // HTML pages - network first with offline fallback
        if (isHTMLRequest(request)) {
            return await networkFirstWithOffline(request, DYNAMIC_CACHE);
        }
        
        // Default - network first
        return await networkFirst(request, DYNAMIC_CACHE);
        
    } catch (error) {
        console.error('Fetch error:', error);
        return await handleFetchError(request);
    }
}

// Cache First Strategy
async function cacheFirst(request, cacheName) {
    const cache = await caches.open(cacheName);
    const cached = await cache.match(request);
    
    if (cached) {
        // Update cache in background
        updateCacheInBackground(request, cache);
        return cached;
    }
    
    const response = await fetch(request);
    
    if (response.ok) {
        cache.put(request, response.clone());
    }
    
    return response;
}

// Network First Strategy
async function networkFirst(request, cacheName) {
    const cache = await caches.open(cacheName);
    
    try {
        const response = await fetch(request);
        
        if (response.ok) {
            cache.put(request, response.clone());
        }
        
        return response;
    } catch (error) {
        const cached = await cache.match(request);
        
        if (cached) {
            return cached;
        }
        
        throw error;
    }
}

// Stale While Revalidate Strategy
async function staleWhileRevalidate(request, cacheName) {
    const cache = await caches.open(cacheName);
    const cached = await cache.match(request);
    
    // Always try to update cache in background
    const fetchPromise = fetch(request).then(response => {
        if (response.ok) {
            cache.put(request, response.clone());
        }
        return response;
    });
    
    // Return cached version immediately if available
    if (cached) {
        return cached;
    }
    
    // Wait for network if no cache
    return await fetchPromise;
}

// Network First with Offline Fallback
async function networkFirstWithOffline(request, cacheName) {
    const cache = await caches.open(cacheName);
    
    try {
        const response = await fetch(request);
        
        if (response.ok) {
            cache.put(request, response.clone());
        }
        
        return response;
    } catch (error) {
        const cached = await cache.match(request);
        
        if (cached) {
            return cached;
        }
        
        // Return offline page for HTML requests
        if (isHTMLRequest(request)) {
            const offlinePage = await cache.match('/offline.html');
            if (offlinePage) {
                return offlinePage;
            }
        }
        
        throw error;
    }
}

// Update cache in background
async function updateCacheInBackground(request, cache) {
    try {
        const response = await fetch(request);
        if (response.ok) {
            cache.put(request, response.clone());
        }
    } catch (error) {
        console.log('Background cache update failed:', error);
    }
}

// Handle fetch errors
async function handleFetchError(request) {
    const cache = await caches.open(STATIC_CACHE);
    
    if (isHTMLRequest(request)) {
        const offlinePage = await cache.match('/offline.html');
        if (offlinePage) {
            return offlinePage;
        }
    }
    
    if (isImage(request.url)) {
        const placeholder = await cache.match('/assets/images/placeholder.jpg');
        if (placeholder) {
            return placeholder;
        }
    }
    
    return new Response('Network error occurred', {
        status: 408,
        headers: { 'Content-Type': 'text/plain' }
    });
}

// Helper functions
function isStaticAsset(pathname) {
    return pathname.includes('/assets/css/main.css') ||
           pathname.includes('/assets/js/common.js') ||
           pathname.includes('/assets/fonts/') ||
           pathname.includes('/favicon.ico');
}

function isImage(pathname) {
    return /\.(jpg|jpeg|png|gif|webp|svg)$/i.test(pathname);
}

function isCSSOrJS(pathname) {
    return /\.(css|js)$/i.test(pathname) && !isStaticAsset(pathname);
}

function isHTMLRequest(request) {
    return request.headers.get('accept')?.includes('text/html');
}

// Background sync for offline form submissions
self.addEventListener('sync', event => {
    if (event.tag === 'background-sync') {
        event.waitUntil(doBackgroundSync());
    }
});

async function doBackgroundSync() {
    console.log('Performing background sync...');
    
    // Process offline form submissions
    const offlineSubmissions = await getOfflineSubmissions();
    
    for (const submission of offlineSubmissions) {
        try {
            await fetch(submission.url, {
                method: submission.method,
                headers: submission.headers,
                body: submission.body
            });
            
            // Remove successful submission
            await removeOfflineSubmission(submission.id);
            
        } catch (error) {
            console.error('Failed to sync submission:', error);
        }
    }
}

async function getOfflineSubmissions() {
    // In a real implementation, this would read from IndexedDB
    return [];
}

async function removeOfflineSubmission(id) {
    // In a real implementation, this would remove from IndexedDB
    console.log('Removing offline submission:', id);
}

// Push notification handling
self.addEventListener('push', event => {
    if (!event.data) return;
    
    const data = event.data.json();
    const options = {
        body: data.body,
        icon: '/assets/images/icon-192.png',
        badge: '/assets/images/badge-72.png',
        vibrate: [100, 50, 100],
        data: {
            dateOfArrival: Date.now(),
            primaryKey: data.primaryKey
        },
        actions: [
            {
                action: 'explore',
                title: '자세히 보기',
                icon: '/assets/images/checkmark.png'
            },
            {
                action: 'close',
                title: '닫기',
                icon: '/assets/images/xmark.png'
            }
        ]
    };
    
    event.waitUntil(
        self.registration.showNotification(data.title, options)
    );
});

// Notification click handling
self.addEventListener('notificationclick', event => {
    event.notification.close();
    
    if (event.action === 'explore') {
        event.waitUntil(
            clients.openWindow('/')
        );
    }
});

// Cache size management
async function cleanupCaches() {
    const cacheNames = await caches.keys();
    
    for (const cacheName of cacheNames) {
        if (cacheName === IMAGE_CACHE) {
            await limitCacheSize(cacheName, 50); // Limit to 50 images
        } else if (cacheName === DYNAMIC_CACHE) {
            await limitCacheSize(cacheName, 100); // Limit to 100 dynamic resources
        }
    }
}

async function limitCacheSize(cacheName, limit) {
    const cache = await caches.open(cacheName);
    const keys = await cache.keys();
    
    if (keys.length > limit) {
        // Remove oldest entries
        const keysToDelete = keys.slice(0, keys.length - limit);
        
        for (const key of keysToDelete) {
            await cache.delete(key);
        }
    }
}

// Periodic cache cleanup
setInterval(cleanupCaches, 24 * 60 * 60 * 1000); // Daily cleanup

// Message handling for cache updates
self.addEventListener('message', event => {
    if (event.data && event.data.type === 'SKIP_WAITING') {
        self.skipWaiting();
    }
    
    if (event.data && event.data.type === 'CACHE_UPDATE') {
        event.ports[0].postMessage('Cache update initiated');
        updateAllCaches();
    }
});

async function updateAllCaches() {
    const cacheNames = await caches.keys();
    
    for (const cacheName of cacheNames) {
        const cache = await caches.open(cacheName);
        const keys = await cache.keys();
        
        for (const request of keys) {
            try {
                const response = await fetch(request);
                if (response.ok) {
                    await cache.put(request, response);
                }
            } catch (error) {
                console.log('Failed to update cache for:', request.url);
            }
        }
    }
}