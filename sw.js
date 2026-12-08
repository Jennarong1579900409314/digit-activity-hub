// Service Worker for DIGIT.CRRU
// STRATEGY: Native Browser Network for HTML, PHP, API, Admin, and Navigation (ZERO ERR_FAILED risk)
// Network-First with safe cache fallback for same-origin static assets only

const CACHE_NAME = 'digit-crru-static-v23';
const STATIC_EXTENSIONS = /\.(css|js|png|jpe?g|webp|gif|ico|svg|woff2?|ttf)$/i;
const APP_SHELL_URLS = [
    './',
    './portfolio_login.php',
    './eligibility.php',
    './news.php',
    './manifest.json',
    './assets/css/kasalongkham.css',
    './assets/css/style.css',
    './assets/js/checkin-common.js',
    './assets/js/avatarGenerator.js',
    './assets/js/main.js',
    './assets/images/app-icon-192.png'
];

function fetchWithTimeout(request, timeoutMs, extraOptions) {
    if (typeof AbortController === 'undefined') {
        return fetch(request, extraOptions);
    }
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), timeoutMs);
    const opts = Object.assign({}, extraOptions || {}, { signal: controller.signal });
    return fetch(request, opts).finally(() => clearTimeout(timer));
}

function getOfflinePortfolioLoginPageHtml() {
    return `<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student e-Portfolio - DIGIT.CRRU</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Prompt", sans-serif; background: #f8fafc; color: #1e293b; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 16px; }
        .card { background: #fff; border-radius: 24px; box-shadow: 0 10px 25px -5px rgba(0,0,0,0.08), 0 8px 10px -6px rgba(0,0,0,0.04); max-width: 440px; width: 100%; padding: 28px 24px; border: 1px solid #e2e8f0; text-align: center; }
        .icon-circle { width: 64px; height: 64px; border-radius: 20px; background: #4f46e5; display: flex; align-items: center; justify-content: center; margin: 0 auto 16px; color: #fff; box-shadow: 0 8px 16px -4px rgba(79,70,229,0.4); }
        .badge { display: inline-block; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; background: #eef2ff; color: #4f46e5; border: 1px solid #c7d2fe; padding: 4px 12px; border-radius: 999px; margin-bottom: 8px; }
        h1 { font-size: 22px; font-weight: 800; color: #0f172a; margin-bottom: 6px; }
        p.sub { font-size: 13px; color: #64748b; margin-bottom: 20px; line-height: 1.5; }
        .form-group { margin-bottom: 14px; text-align: left; }
        label { display: block; font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 6px; }
        input { width: 100%; height: 48px; border: 1.5px solid #cbd5e1; border-radius: 14px; padding: 0 14px; font-size: 14px; outline: none; transition: border-color 0.2s; background: #f8fafc; }
        input:focus { border-color: #4f46e5; background: #fff; }
        .hint { font-size: 11px; color: #94a3b8; margin-top: 4px; display: block; }
        .btn-submit { width: 100%; height: 50px; background: #4f46e5; color: #fff; border: none; border-radius: 14px; font-size: 15px; font-weight: 700; cursor: pointer; margin-top: 8px; box-shadow: 0 6px 14px -3px rgba(79,70,229,0.4); transition: transform 0.1s; }
        .btn-submit:active { transform: scale(0.98); }
        .links { margin-top: 24px; display: flex; gap: 16px; justify-content: center; }
        .links a { font-size: 13px; color: #4f46e5; text-decoration: none; font-weight: 600; }
        .links a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="card">
        <div class="icon-circle">
            <svg width="32" height="32" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 14l9-5-9-5-9 5 9 5z"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 14v7"/></svg>
        </div>
        <span class="badge">Student Portal</span>
        <h1>ไม่สามารถเชื่อมต่อระบบได้</h1>
        <p class="sub">ระบบเข้าสู่ระบบ e-Portfolio จำเป็นต้องเชื่อมต่ออินเทอร์เน็ตเพื่อยืนยันรหัสความปลอดภัย (CSRF & CAPTCHA) กรุณาตรวจสอบสัญญาณเน็ตแล้วลองใหม่อีกครั้ง</p>

        <div class="links" style="flex-direction: column; gap: 10px; margin-top: 8px;">
            <button type="button" onclick="location.reload()" class="btn-submit">ลองเชื่อมต่อใหม่อีกครั้ง</button>
            <a href="./" style="display:block; padding:12px; border-radius:14px; background:#f1f5f9; color:#334155;">← กลับหน้าหลัก</a>
        </div>
    </div>
</body>
</html>`;
}

function getOfflineAdminPageHtml() {
    return `<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Portal - DIGIT.CRRU</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Prompt", sans-serif; background: #0f172a; color: #f8fafc; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 16px; }
        .card { background: #1e293b; border-radius: 24px; box-shadow: 0 10px 30px rgba(0,0,0,0.5); max-width: 440px; width: 100%; padding: 32px 24px; border: 1px solid #334155; text-align: center; }
        .icon-circle { width: 64px; height: 64px; border-radius: 20px; background: linear-gradient(135deg, #ef4444, #dc2626); display: flex; align-items: center; justify-content: center; margin: 0 auto 16px; color: #fff; box-shadow: 0 8px 16px -4px rgba(239,68,68,0.5); }
        .badge { display: inline-block; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; background: rgba(239,68,68,0.15); color: #f87171; border: 1px solid rgba(239,68,68,0.3); padding: 4px 12px; border-radius: 999px; margin-bottom: 8px; }
        h1 { font-size: 22px; font-weight: 800; color: #fff; margin-bottom: 6px; }
        p.sub { font-size: 13px; color: #94a3b8; margin-bottom: 24px; line-height: 1.5; }
        .btn-primary { display: block; width: 100%; height: 48px; line-height: 48px; background: linear-gradient(135deg, #ef4444, #dc2626); color: #fff; text-decoration: none; border-radius: 14px; font-size: 14px; font-weight: 700; box-shadow: 0 6px 14px -3px rgba(239,68,68,0.4); margin-bottom: 12px; }
        .btn-secondary { display: block; width: 100%; height: 44px; line-height: 44px; background: #334155; color: #cbd5e1; text-decoration: none; border-radius: 14px; font-size: 13px; font-weight: 600; }
    </style>
</head>
<body>
    <div class="card">
        <div class="icon-circle">
            <svg width="32" height="32" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
        </div>
        <span class="badge">Admin System</span>
        <h1>เข้าสู่ระบบผู้ดูแลระบบ</h1>
        <p class="sub">ระบบจัดการกิจกรรมนักศึกษา DIGIT.CRRU</p>

        <a href="admin/login.php" class="btn-primary">ไปที่หน้าล็อกอิน Admin ทันที</a>
        <a href="./" class="btn-secondary">← กลับหน้าหลัก</a>
    </div>
</body>
</html>`;
}

self.addEventListener('install', (event) => {
    self.skipWaiting();
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => {
            return Promise.allSettled(
                APP_SHELL_URLS.map((u) => fetchWithTimeout(u, 6000, { cache: 'no-cache' }).then((res) => {
                    if (res && res.status === 200) {
                        return cache.put(u, res);
                    }
                }).catch(() => {}))
            );
        }).catch(() => {})
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((cacheNames) => {
            return Promise.all(
                cacheNames.map((cacheName) => {
                    if (cacheName !== CACHE_NAME) {
                        return caches.delete(cacheName);
                    }
                })
            );
        }).then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    // Only handle standard GET requests
    if (event.request.method !== 'GET') {
        return;
    }

    // Ignore Chrome 'only-if-cached' quirk outside same-origin
    if (event.request.cache === 'only-if-cached' && event.request.mode !== 'same-origin') {
        return;
    }

    let url;
    try {
        url = new URL(event.request.url);
    } catch (e) {
        return;
    }

    // NEVER intercept cross-origin, API endpoints, live Cast screens, or worker scripts
    if (
        url.origin !== self.location.origin ||
        url.pathname.includes('/api/') ||
        url.pathname.endsWith('/cast.php') ||
        url.pathname.includes('/admin/cast') ||
        url.pathname.endsWith('sw.js') ||
        url.pathname.endsWith('OneSignalSDKWorker.js')
    ) {
        return;
    }

    // Handle top-level page navigations
    if (event.request.mode === 'navigate') {
        const isRootOrHome = url.pathname === '/' || url.pathname.endsWith('/index.php') || url.pathname === '/home' || url.pathname === '/index' || url.pathname === '';
        const isAdmin = url.pathname.includes('/admin/');
        const isPortfolioLogin = url.pathname.includes('portfolio_login') || url.pathname.includes('portfolio-login');

        // Handle Admin page navigations with generous timeout & helpful connection guide
        if (isAdmin) {
            event.respondWith(
                (async () => {
                    try {
                        return await fetchWithTimeout(event.request, 6000);
                    } catch (err) {
                        return new Response(getOfflineAdminPageHtml(), {
                            status: 200,
                            headers: { 'Content-Type': 'text/html; charset=utf-8' }
                        });
                    }
                })()
            );
            return;
        }

        // For non-homepage subpages (portfolio, eligibility, news, etc.)
        if (!isRootOrHome) {
            event.respondWith(
                (async () => {
                    try {
                        const networkResponse = await fetchWithTimeout(event.request, 6000);
                        if (networkResponse && networkResponse.status === 200) {
                            const clone = networkResponse.clone();
                            caches.open(CACHE_NAME).then((cache) => {
                                cache.put(event.request, clone).catch(() => {});
                            }).catch(() => {});
                        }
                        return networkResponse;
                    } catch (err) {
                        const cachedPage = await caches.match(event.request, { ignoreSearch: true })
                            || (isPortfolioLogin ? await caches.match('./portfolio_login.php', { ignoreSearch: true }) : null);
                        if (cachedPage) {
                            return cachedPage;
                        }
                        if (isPortfolioLogin) {
                            return new Response(getOfflinePortfolioLoginPageHtml(), {
                                status: 200,
                                headers: { 'Content-Type': 'text/html; charset=utf-8' }
                            });
                        }
                        return fetch(event.request);
                    }
                })()
            );
            return;
        }

        // For root homepage (index.php) ONLY:
        event.respondWith(
            (async () => {
                try {
                    const networkResponse = await fetchWithTimeout(event.request, 4500);
                    if (networkResponse && networkResponse.status === 200) {
                        const clone = networkResponse.clone();
                        caches.open(CACHE_NAME).then((cache) => {
                            cache.put(event.request, clone).catch(() => {});
                        }).catch(() => {});
                    }
                    return networkResponse;
                } catch (err) {
                    try {
                        const cachedPage = await caches.match(event.request, { ignoreSearch: true })
                            || await caches.match('./', { ignoreSearch: true })
                            || await caches.match('./index.php', { ignoreSearch: true });
                        if (cachedPage) {
                            const htmlText = await cachedPage.text();
                            const stateInjection = `<script>window.__LOADED_FROM_SW_CACHE = true; if (typeof window.refreshActivitiesLive === 'function') { setTimeout(() => window.refreshActivitiesLive(), 50); }</script>`;
                            const modifiedHtml = htmlText.includes('</body>')
                                ? htmlText.replace('</body>', stateInjection + '</body>')
                                : (htmlText + stateInjection);
                            return new Response(modifiedHtml, {
                                status: 200,
                                headers: {
                                    'Content-Type': 'text/html; charset=utf-8',
                                    'Cache-Control': 'no-store, no-cache, must-revalidate'
                                }
                            });
                        }
                    } catch (cacheErr) {}

                    return fetch(event.request);
                }
            })()
        );
        return;
    }

    // For static assets (.css, .js, images, fonts)
    if (STATIC_EXTENSIONS.test(url.pathname)) {
        event.respondWith(
            (async () => {
                try {
                    const response = await fetchWithTimeout(event.request, 8000);
                    if (response && response.status === 200 && response.type === 'basic') {
                        const responseClone = response.clone();
                        caches.open(CACHE_NAME).then((cache) => {
                            cache.put(event.request, responseClone);
                        }).catch(() => {});
                    }
                    return response;
                } catch (err) {
                    const cachedResponse = await caches.match(event.request, { ignoreSearch: true });
                    if (cachedResponse) {
                        return cachedResponse;
                    }
                    return new Response('', { status: 503, statusText: 'Service Unavailable (Offline)' });
                }
            })()
        );
        return;
    }
});
