(function () {
    let opener = null;
    let requestId = 0;

    function closePanel() {
        requestId++;
        const panel = document.querySelector('[data-report-panel]');
        const overlay = document.querySelector('[data-report-overlay]');
        document.body.classList.remove('campaign-report-panel-open');
        if (!panel || panel.hidden) return;
        panel.hidden = overlay.hidden = true;
        panel.setAttribute('aria-hidden', 'true');
        panel.querySelector('[data-report-preview]').srcdoc = '';
        if (opener && opener.isConnected) opener.focus();
    }

    document.addEventListener('click', async function (event) {
        const button = event.target.closest('[data-report-open]');
        if (button) {
            opener = button;
            const panel = document.querySelector('[data-report-panel]');
            const overlay = document.querySelector('[data-report-overlay]');
            if (!panel || !overlay) return;
            const currentRequest = ++requestId;
            panel.querySelector('[data-report-email]').textContent = button.textContent.trim();
            panel.querySelector('[data-report-subject]').textContent = 'Loading email…';
            panel.querySelector('[data-report-from]').textContent = '';
            panel.querySelector('[data-report-copy-note]').textContent = '';
            panel.querySelector('[data-report-history]').textContent = 'Loading delivery history…';
            panel.querySelector('[data-report-preview]').srcdoc = '';
            panel.querySelector('[data-report-full]').href = button.dataset.full;
            panel.hidden = overlay.hidden = false;
            panel.setAttribute('aria-hidden', 'false');
            document.body.classList.add('campaign-report-panel-open');
            panel.querySelector('[data-report-close]').focus();
            try {
                const response = await fetch(button.dataset.detail, {
                    credentials: 'same-origin', headers: {Accept: 'application/json'}
                });
                if (!response.ok) throw new Error('Recipient details could not be loaded.');
                const detail = await response.json();
                if (currentRequest !== requestId || !panel.isConnected) return;
                panel.querySelector('[data-report-email]').textContent = detail.email;
                panel.querySelector('[data-report-subject]').textContent = detail.subject || 'Email details';
                panel.querySelector('[data-report-from]').textContent = detail.from ? `From ${detail.from}` : '';
                panel.querySelector('[data-report-copy-note]').textContent = detail.historical
                    ? 'Historical preview reconstructed from the campaign. This message predates saved delivery copies.'
                    : 'Submitted email copy';
                const history = panel.querySelector('[data-report-history]');
                history.replaceChildren();
                (detail.events || []).forEach(({label, at}) => {
                    const term = document.createElement('dt');
                    term.textContent = label;
                    const value = document.createElement('dd');
                    value.textContent = at;
                    history.append(term, value);
                });
                if (detail.failure_reason) {
                    const term = document.createElement('dt');
                    term.textContent = 'Failure';
                    const value = document.createElement('dd');
                    value.textContent = detail.failure_reason;
                    history.append(term, value);
                }
                if (!history.children.length) history.textContent = 'No delivery events recorded yet.';
                const previewPolicy = '<meta http-equiv="Content-Security-Policy" content="default-src \'none\'; img-src data:; style-src \'unsafe-inline\'; font-src data:">';
                panel.querySelector('[data-report-preview]').srcdoc = previewPolicy + (detail.html || '<p>No email copy is available.</p>');
            } catch (error) {
                if (currentRequest === requestId && panel.isConnected) {
                    panel.querySelector('[data-report-subject]').textContent = 'Email unavailable';
                    panel.querySelector('[data-report-history]').textContent = error.message;
                }
            }
        } else if (event.target.closest('[data-report-close], [data-report-overlay]')) {
            closePanel();
        }
    });
    document.addEventListener('keydown', function (event) {
        const panel = document.querySelector('[data-report-panel]:not([hidden])');
        if (!panel) return;
        if (event.key === 'Escape') closePanel();
        if (event.key !== 'Tab') return;
        const first = panel.querySelector('[data-report-close]');
        const last = panel.querySelector('[data-report-full]');
        if ((event.shiftKey && document.activeElement === first) || (!event.shiftKey && document.activeElement === last)) {
            event.preventDefault();
            (event.shiftKey ? last : first).focus();
        }
    });

}());
