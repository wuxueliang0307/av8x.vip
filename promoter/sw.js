// ============================================================
// 推广员后台 Service Worker
// 路径: /promoter/sw.js
// 版本: v2.0
// ============================================================

const CACHE_NAME = 'promoter-cache-v2';
const OFFLINE_URL = '/promoter/offline.php'; // 可选的离线页面，如不存在可注释

// 需要缓存的静态资源（核心页面和公共资源）
const STATIC_URLS = [
    // 核心页面
    '/promoter/index.php',
    '/promoter/account.php',
    '/promoter/qrcode.php',
    '/promoter/stats.php',
    '/promoter/settings.php',
    '/promoter/materials.php',
    '/promoter/sub_promoters.php',

    // 公共 CSS 和 JS
    'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css',
    'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/js/all.min.js',

    // 本地资源
    '/assets/js/qrcode.min.js',
    '/assets/pwa_icon2.png',
];

// ============================================================
// 安装事件：缓存静态资源
// ============================================================
self.addEventListener('install', event => {
    event.waitUntil(
        caches.open(CACHE_NAME)
            .then(cache => {
                console.log('[SW] 缓存静态资源...');
                return cache.addAll(STATIC_URLS);
            })
            .then(() => {
                console.log('[SW] 安装完成');
                // 跳过等待，立即激活
                return self.skipWaiting();
            })
            .catch(err => {
                console.error('[SW] 缓存失败:', err);
            })
    );
});

// ============================================================
// 激活事件：清理旧缓存，接管页面
// ============================================================
self.addEventListener('activate', event => {
    event.waitUntil(
        caches.keys().then(cacheNames => {
            return Promise.all(
                cacheNames.map(cacheName => {
                    if (cacheName !== CACHE_NAME) {
                        console.log('[SW] 删除旧缓存:', cacheName);
                        return caches.delete(cacheName);
                    }
                })
            );
        })
        .then(() => {
            console.log('[SW] 激活完成，接管页面');
            return self.clients.claim();
        })
    );
});

// ============================================================
// 请求拦截：缓存优先，网络更新策略
// ============================================================
self.addEventListener('fetch', event => {
    const request = event.request;

    // 跳过非 GET 请求（如 POST）
    if (request.method !== 'GET') {
        return;
    }

    // 跳过第三方请求（如其他域名的资源），但 Font Awesome 已缓存，可保留
    const url = new URL(request.url);

    // 如果是登录/退出等动态接口，不缓存（以 /api/ 开头）
    if (url.pathname.startsWith('/api/') || url.pathname.includes('logout')) {
        return;
    }

    // 策略：优先缓存，网络更新（stale-while-revalidate）
    event.respondWith(
        caches.match(request)
            .then(cachedResponse => {
                // 如果有缓存，立即返回缓存，同时在后台更新缓存
                if (cachedResponse) {
                    // 发起网络请求更新缓存（非阻塞）
                    fetch(request)
                        .then(networkResponse => {
                            // 如果网络请求成功，更新缓存
                            if (networkResponse && networkResponse.status === 200) {
                                caches.open(CACHE_NAME)
                                    .then(cache => {
                                        cache.put(request, networkResponse);
                                        console.log('[SW] 缓存更新:', request.url);
                                    })
                                    .catch(err => console.warn('[SW] 更新缓存失败:', err));
                            }
                        })
                        .catch(err => console.warn('[SW] 网络请求失败，保留缓存:', err));
                    return cachedResponse;
                }

                // 如果没有缓存，发起网络请求并缓存结果
                return fetch(request)
                    .then(networkResponse => {
                        // 只缓存成功的响应
                        if (networkResponse && networkResponse.status === 200) {
                            const responseClone = networkResponse.clone();
                            caches.open(CACHE_NAME)
                                .then(cache => {
                                    cache.put(request, responseClone);
                                    console.log('[SW] 缓存新资源:', request.url);
                                })
                                .catch(err => console.warn('[SW] 缓存新资源失败:', err));
                        }
                        return networkResponse;
                    })
                    .catch(() => {
                        // 网络失败，且无缓存，返回离线页面（如果存在）
                        if (OFFLINE_URL && request.mode === 'navigate') {
                            return caches.match(OFFLINE_URL);
                        }
                        // 否则返回简单错误响应
                        return new Response('网络连接失败，请检查网络', {
                            status: 503,
                            statusText: 'Service Unavailable'
                        });
                    });
            })
    );
});

// ============================================================
// 推送通知（可选，暂未实现）
// ============================================================
self.addEventListener('push', event => {
    // 可扩展推送通知功能
});

console.log('[SW] Service Worker 加载完成');