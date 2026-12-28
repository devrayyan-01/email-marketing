// DOMParser parses with scripting disabled. Drop the resulting fallback forms
// before a live refresh can duplicate controls or bind them to a different row.
export function parseSnapshot(html) {
    const snapshot = new DOMParser().parseFromString(html, 'text/html');
    for (const fallback of snapshot.querySelectorAll('noscript')) fallback.remove();
    return snapshot;
}
