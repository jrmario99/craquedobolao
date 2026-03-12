import axios from 'axios';
window.axios = axios;

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

/**
 * Laravel Echo — Reverb WebSockets
 * Só inicializa se a VITE_REVERB_APP_KEY estiver definida.
 */
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.Pusher = Pusher;

if (import.meta.env.VITE_REVERB_APP_KEY) {
    window.Echo = new Echo({
        broadcaster:       'reverb',
        key:               import.meta.env.VITE_REVERB_APP_KEY,
        wsHost:            import.meta.env.VITE_REVERB_HOST       ?? window.location.hostname,
        wsPort:            import.meta.env.VITE_REVERB_PORT       ?? 8080,
        wssPort:           import.meta.env.VITE_REVERB_PORT       ?? 8080,
        scheme:            import.meta.env.VITE_REVERB_SCHEME     ?? 'http',
        forceTLS:          (import.meta.env.VITE_REVERB_SCHEME ?? 'http') === 'https',
        enabledTransports: ['ws', 'wss'],
    });
}
