{{--
    (+) CU19 Avisos de notificaciones nuevas en este navegador.
      Caso 2 (pestaña abierta): al subir la campana suena /sonidos/notificacion.mp3 y, si la
              pestaña está en segundo plano, se muestra el aviso del sistema operativo.
      Caso 3 (Web Push): el service worker (/sw.js) recibe el aviso aunque la pestaña esté
              cerrada. Requiere HTTPS y las claves VAPID (php artisan tutorias:vapid).
    Preferencias en localStorage: sonido (por navegador) y avisos del sistema (por usuario).
--}}
@php
    $avisosConfig = [
        'usuario' => (string) auth()->id(),
        'clavePush' => app(\App\Business\Notificaciones\UseCases\GestionarAvisosPush::class)->clavePublica(),
        'csrf' => csrf_token(),
        'urlPush' => route('notificaciones.push.suscribir', [], false),
        'sonido' => asset('sonidos/notificacion.mp3'),
    ];
@endphp
<script>
(() => {
    if (window.AvisosTutorias) return;
    const C = @json($avisosConfig);
    const K = { ultima: 'avisos:ultima:' + C.usuario, sistema: 'avisos:sistema:' + C.usuario, sonido: 'avisos:sonido', sync: 'avisos:sync:' + C.usuario };
    const guardado = {
        get: (k, s = localStorage) => { try { return s.getItem(k); } catch (e) { return null; } },
        set: (k, v, s = localStorage) => { try { s.setItem(k, v); } catch (e) {} },
    };
    const soportaAvisos = 'Notification' in window;
    const soportaPush = soportaAvisos && 'serviceWorker' in navigator && 'PushManager' in window && window.isSecureContext && !!C.clavePush;
    let pushActivo = false;
    let audio = null;

    const sonidoActivo = () => guardado.get(K.sonido) !== 'off';
    const sistemaActivo = () => guardado.get(K.sistema) === 'on';

    function sonar(forzar = false) {
        if (!forzar && !sonidoActivo()) return Promise.resolve(false);
        try {
            audio = audio || new Audio(C.sonido);
            audio.currentTime = 0;
            return audio.play().then(() => true).catch(() => false);
        } catch (e) { return Promise.resolve(false); }
    }

    /** Una notificación nueva (desde la campana o desde el service worker). Suena una sola vez aunque haya varias pestañas. */
    function nueva(n) {
        if (!n || !n.id) return;
        const id = parseInt(n.id, 10);
        if (id <= parseInt(guardado.get(K.ultima) || '0', 10)) return;
        guardado.set(K.ultima, String(id));
        sonar();
        // Caso 2: aviso del sistema desde la página (si no hay push, que ya lo muestra).
        if (!pushActivo && soportaAvisos && sistemaActivo() && Notification.permission === 'granted' && document.hidden) {
            try {
                const aviso = new Notification(n.titulo || 'Tutorías UAGRM', { body: n.mensaje || '', tag: 'notif-' + id, icon: '/favicon.ico' });
                aviso.onclick = () => { window.focus(); if (n.url && n.url.startsWith('/')) location.href = n.url; aviso.close(); };
            } catch (e) {}
        }
    }

    function leerCampana() {
        const c = document.querySelector('.campana[data-ultima-id]');
        if (!c || !c.dataset.ultimaId) return null;
        return { id: c.dataset.ultimaId, titulo: c.dataset.ultimaTitulo, mensaje: c.dataset.ultimaMensaje, url: c.dataset.ultimaUrl };
    }

    // ---- Web Push ----
    function claveBinaria(b64) {
        const relleno = '='.repeat((4 - b64.length % 4) % 4);
        const crudo = atob((b64 + relleno).replace(/-/g, '+').replace(/_/g, '/'));
        return Uint8Array.from(crudo, (ch) => ch.charCodeAt(0));
    }
    async function registro() {
        if (!('serviceWorker' in navigator) || !window.isSecureContext) return null;
        return navigator.serviceWorker.register('/sw.js', { scope: '/' });
    }
    async function suscripcion() {
        const r = soportaPush ? await registro() : null;
        return r ? r.pushManager.getSubscription() : null;
    }
    function llamar(metodo, cuerpo) {
        return fetch(C.urlPush, {
            method: metodo, credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': C.csrf, 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify(cuerpo), keepalive: true,
        });
    }
    async function asegurarPush() {
        const r = await registro();
        let s = await r.pushManager.getSubscription();
        if (!s) s = await r.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: claveBinaria(C.clavePush) });
        if (guardado.get(K.sync, sessionStorage) !== s.endpoint) {
            const resp = await llamar('POST', s.toJSON());
            if (!resp.ok) throw new Error('El servidor no aceptó el dispositivo.');
            guardado.set(K.sync, s.endpoint, sessionStorage);
        }
        pushActivo = true;
        return s;
    }
    async function quitarPush() {
        const s = await suscripcion();
        if (s) {
            try { await llamar('DELETE', { endpoint: s.endpoint }); } catch (e) {}
            try { await s.unsubscribe(); } catch (e) {}
        }
        pushActivo = false;
        guardado.set(K.sync, '', sessionStorage);
    }

    // ---- API para el panel de "Mis notificaciones" ----
    async function estado() {
        const permiso = soportaAvisos ? Notification.permission : 'no-soportado';
        return { permiso, sistema: sistemaActivo() && permiso === 'granted', push: pushActivo, pushDisponible: soportaPush, sonido: sonidoActivo() };
    }
    async function activar() {
        if (!soportaAvisos) throw new Error('Este navegador no permite avisos del sistema.');
        const permiso = await Notification.requestPermission();
        if (permiso !== 'granted') return estado();
        guardado.set(K.sistema, 'on');
        if (soportaPush) await asegurarPush();
        return estado();
    }
    async function desactivar() {
        guardado.set(K.sistema, 'off');
        await quitarPush();
        return estado();
    }

    window.AvisosTutorias = {
        estado, activar, desactivar,
        setSonido: (on) => guardado.set(K.sonido, on ? 'on' : 'off'),
        probarSonido: () => sonar(true),
    };

    // ---- Arranque ----
    const actual = leerCampana();
    if (guardado.get(K.ultima) === null) {
        guardado.set(K.ultima, actual ? String(actual.id) : '0');   // primera vez: sin sonido
    } else {
        nueva(actual);                                             // llegó mientras no estaba
    }

    // La campana se actualiza cada 30 s (wire:poll) o al instante con el push.
    new MutationObserver(() => nueva(leerCampana()))
        .observe(document.body, { subtree: true, attributes: true, attributeFilter: ['data-ultima-id'] });

    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.addEventListener('message', (e) => {
            if (!e.data || e.data.tipo !== 'notificacion') return;
            nueva(e.data.ultima);
            if (window.Livewire) window.Livewire.dispatch('notificaciones-actualizadas');
        });
    }

    if (soportaPush) {
        if (sistemaActivo() && Notification.permission === 'granted') {
            asegurarPush().catch(() => {});                        // re-suscribe tras volver a iniciar sesión
        } else {
            quitarPush().catch(() => {});                          // el navegador quedó suscrito por otra cuenta
        }
    }

    // Al cerrar sesión, este navegador deja de recibir los avisos de esta cuenta.
    document.addEventListener('submit', (e) => {
        const f = e.target;
        if (!(f instanceof HTMLFormElement) || f.dataset.avisosListo || !soportaPush) return;
        if (!/\/logout$/.test(new URL(f.action, location.href).pathname)) return;
        e.preventDefault();
        const seguir = () => { f.dataset.avisosListo = '1'; f.submit(); };
        Promise.race([quitarPush(), new Promise((r) => setTimeout(r, 1500))]).finally(seguir);
    }, true);
})();

window.avisosPanel = () => ({
    e: { permiso: 'default', sistema: false, push: false, pushDisponible: false, sonido: true },
    ocupado: false,
    mensaje: '',
    async cargar() { this.e = await window.AvisosTutorias.estado(); },
    async activar() { await this.correr(() => window.AvisosTutorias.activar(), 'Avisos activados en este dispositivo.'); },
    async desactivar() { await this.correr(() => window.AvisosTutorias.desactivar(), 'Avisos desactivados en este dispositivo.'); },
    async correr(accion, ok) {
        this.ocupado = true; this.mensaje = '';
        try {
            this.e = await accion();
            this.mensaje = this.e.permiso === 'denied'
                ? 'El navegador tiene bloqueados los avisos de este sitio. Habilítalos desde el candado de la barra de direcciones.'
                : ok;
        } catch (err) { this.mensaje = err.message || 'No se pudo completar la acción.'; }
        this.ocupado = false;
    },
    cambiarSonido() { window.AvisosTutorias.setSonido(this.e.sonido); },
    async probar() {
        const sono = await window.AvisosTutorias.probarSonido();
        this.mensaje = sono ? '' : 'No se pudo reproducir el sonido (¿falta el archivo public/sonidos/notificacion.mp3?).';
    },
});
</script>
