import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

const root = document.getElementById('workspace-activity');
const status = document.getElementById('activity-status');
let revision = Number(root.dataset.revision);
let subscription = 0;

function apply(snapshot) {
    if (snapshot.revision < revision) return;
    revision = snapshot.revision;
    root.dataset.revision = String(revision);
    for (const element of root.querySelectorAll('[data-count]')) {
        element.textContent = Number(snapshot[element.dataset.count]).toLocaleString();
    }
}

const echo = new Echo({
    broadcaster: 'reverb', Pusher, key: root.dataset.key,
    wsHost: location.hostname, wsPort: Number(location.port) || 80,
    wssPort: Number(location.port) || 443, forceTLS: location.protocol === 'https:',
    enabledTransports: ['ws', 'wss'], disableStats: true,
    auth: {headers: {'X-CSRF-TOKEN': root.dataset.token}},
});

echo.connector.pusher.connection.bind('state_change', ({current}) => {
    if (current !== 'connected') {
        subscription++;
        status.textContent = 'Reconnecting…';
    }
});
echo.private(root.dataset.channel)
    .listen('.workspace.activity', apply)
    .subscribed(async () => {
        const generation = ++subscription;
        try {
            const response = await fetch(root.dataset.snapshot, {
                headers: {Accept: 'application/json'}, cache: 'no-store',
            });
            if (!response.ok) throw new Error('Workspace unavailable');
            const snapshot = await response.json();
            if (generation !== subscription) return;
            apply(snapshot);
            status.textContent = 'Live';
        } catch {
            if (generation === subscription) status.textContent = 'Reconnect failed. Reload to refresh.';
        }
    })
    .error(() => { status.textContent = 'Subscription unavailable. Reload to reconnect.'; });
