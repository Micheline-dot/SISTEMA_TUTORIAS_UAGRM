/*
 * (+) CU19 Service worker de los avisos push — Sistema de Tutorías UAGRM.
 *
 * El mensaje push llega vacío de datos personales ({"tipo":"notificacion"}); aquí se
 * pide al servidor la última notificación, identificándose con el endpoint y la clave
 * "auth" de este dispositivo (secreto que solo conocen el navegador y el servidor).
 *
 * - Si hay una pestaña del sistema visible: no se muestra el aviso del sistema; la
 *   página reproduce el sonido y actualiza la campana.
 * - Si no: se muestra el aviso del sistema operativo (y la página, si está abierta en
 *   segundo plano, reproduce el sonido).
 */
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (e) => e.waitUntil(self.clients.claim()));

self.addEventListener('push', (e) => e.waitUntil(alRecibir()));

async function alRecibir() {
    let datos = null;
    try {
        const s = await self.registration.pushManager.getSubscription();
        if (s) {
            const j = s.toJSON();
            const r = await fetch('/avisos-push/ultima', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({ endpoint: j.endpoint, auth: j.keys && j.keys.auth }),
                credentials: 'omit',
                cache: 'no-store',
            });
            if (r.ok) datos = await r.json();
        }
    } catch (err) {
        // Sin conexión con el servidor: se muestra un aviso genérico.
    }

    const n = datos && datos.ultima ? datos.ultima : null;
    const ventanas = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
    ventanas.forEach((v) => v.postMessage({ tipo: 'notificacion', ultima: n }));

    if (ventanas.some((v) => v.visibilityState === 'visible')) return;

    return self.registration.showNotification(n ? n.titulo : 'Tutorías UAGRM', {
        body: n ? n.mensaje : 'Tienes notificaciones nuevas.',
        tag: n ? 'notif-' + n.id : 'notif',
        icon: '/favicon.ico',
        data: { url: n ? n.url : '/notificaciones' },
    });
}

self.addEventListener('notificationclick', (e) => {
    e.notification.close();
    const destino = new URL((e.notification.data && e.notification.data.url) || '/notificaciones', self.location.origin);
    if (destino.origin !== self.location.origin) return;

    e.waitUntil((async () => {
        const ventanas = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
        for (const v of ventanas) {
            if ('focus' in v) {
                await v.focus();
                if ('navigate' in v) return v.navigate(destino.href);
                return;
            }
        }
        return self.clients.openWindow(destino.href);
    })());
});
