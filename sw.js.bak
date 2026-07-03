// 轻量 Service Worker - 仅缓存静态资源，不干扰动态请求
self.addEventListener('install', function(e) {
    e.waitUntil(
        caches.open('av8x-static-v1').then(function(cache) {
            return cache.addAll([
                '/assets/css/admin.css',
                '/assets/mobile-fix.css'
            ]);
        })
    );
});

self.addEventListener('fetch', function(e) {
    // 只处理静态资源请求（图片、CSS、JS、字体）
    if (e.request.url.match(/\.(jpg|jpeg|png|gif|webp|css|js|woff2?|ttf|eot|svg|ico)$/)) {
        e.respondWith(
            caches.match(e.request).then(function(response) {
                return response || fetch(e.request).catch(function() {
                    // 如果网络也失败，返回空响应，不再报错
                    return new Response('', { status: 408 });
                });
            })
        );
    }
    // 其他请求（PHP页面、视频、API等）完全不拦截，直接放行
});