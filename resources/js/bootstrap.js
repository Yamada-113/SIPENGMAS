import axios from 'axios';
window.axios = axios;

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

/**
 * Echo exposes an expressive API for subscribing to channels and listening
 * for events that are broadcast by Laravel. Echo and event broadcasting
 * allow your team to easily build robust real-time web applications.
 */

const userIdMeta = document.querySelector('meta[name="user-id"]');

if (userIdMeta?.content) {
    window.EchoReady = new Promise((resolve, reject) => {
        const initializeEcho = () => {
            Promise.all([import('laravel-echo'), import('pusher-js')])
                .then(([{ default: Echo }, { default: Pusher }]) => {
                    window.Pusher = Pusher;
                    window.Echo = new Echo({
                        broadcaster: 'reverb',
                        key: import.meta.env.VITE_REVERB_APP_KEY,
                        wsHost: import.meta.env.VITE_REVERB_HOST,
                        wsPort: import.meta.env.VITE_REVERB_PORT ?? 80,
                        wssPort: import.meta.env.VITE_REVERB_PORT ?? 443,
                        forceTLS: (import.meta.env.VITE_REVERB_SCHEME ?? 'https') === 'https',
                        enabledTransports: ['ws', 'wss'],
                    });
                    resolve(window.Echo);
                })
                .catch(reject);
        };

        if (typeof window.requestIdleCallback === 'function') {
            window.requestIdleCallback(initializeEcho, { timeout: 2000 });
        } else {
            window.setTimeout(initializeEcho, 0);
        }
    });
}