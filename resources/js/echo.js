import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.Pusher = Pusher;

const configuredHost = import.meta.env.VITE_REVERB_HOST;
const isLocalPlaceholder = !configuredHost || configuredHost === '127.0.0.1' || configuredHost === 'localhost';
const wsHost = isLocalPlaceholder ? window.location.hostname : configuredHost;

const scheme = import.meta.env.VITE_REVERB_SCHEME || (window.location.protocol === 'https:' ? 'https' : 'http');
const port = Number(import.meta.env.VITE_REVERB_PORT || (scheme === 'https' ? 443 : 8080));

window.Echo = new Echo({
    broadcaster: 'reverb',

    key: import.meta.env.VITE_REVERB_APP_KEY,

    wsHost,

    wsPort: port,

    wssPort: port,

    forceTLS: scheme === 'https',

    enabledTransports: ['ws', 'wss'],
});
