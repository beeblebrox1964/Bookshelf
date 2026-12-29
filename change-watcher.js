/**
 * Fragt regelmäßig eine Prüfsumme ab und blendet bei Änderungen einen Hinweis zum Aktualisieren ein.
 *
 * createChangeWatcher({ url, shelfId?, revision, message, interval? })
 *   markCurrent(revision): Seite ist aktuell, Hinweis ausblenden
 *   sync(): eigene Änderung übernehmen, ohne Hinweis (nicht, wenn bereits ein Hinweis steht)
 */
(function (global) {
    'use strict';

    const POLLING_INTERVAL = 15 * 60 * 1000; // 15 Minuten in Millisekunden

    global.createChangeWatcher = function (options) {
        const originalTitle = document.title;
        let revision = options.revision || null;
        let generation = 0;
        let changed = false;
        let banner = null;

        function fetchRevision() {
            const query = options.shelfId ? '?shelf_id=' + encodeURIComponent(options.shelfId) : '';
            return fetch(options.url + query, { credentials: 'same-origin', cache: 'no-store' })
                .then(function (response) { return response.ok ? response.json() : null; })
                .then(function (data) { return data && data.success ? data.revision : null; })
                .catch(function () { return null; });
        }

        function showBanner() {
            banner = document.createElement('div');
            banner.setAttribute('role', 'status');
            banner.style.cssText = 'position:fixed;left:50%;bottom:20px;transform:translateX(-50%);z-index:1000;' +
                'display:flex;gap:12px;align-items:center;max-width:90vw;padding:12px 16px;border-radius:8px;' +
                'background:#333;color:#fff;box-shadow:0 5px 20px rgba(0,0,0,0.3);font-family:inherit;';
            const text = document.createElement('span');
            text.textContent = options.message;
            const button = document.createElement('button');
            button.type = 'button';
            button.textContent = 'Jetzt aktualisieren';
            button.style.cssText = 'padding:8px 12px;border:0;border-radius:5px;background:#667eea;color:#fff;cursor:pointer;';
            button.addEventListener('click', function () { location.reload(); });
            banner.append(text, button);
            document.body.appendChild(banner);
            document.title = '● ' + originalTitle;
        }

        function check() {
            if (changed || revision === null || document.hidden) return;
            const started = generation;
            fetchRevision().then(function (latest) {
                if (latest === null || changed || started !== generation || latest === revision) return;
                changed = true;
                showBanner();
            });
        }

        setInterval(check, options.interval || POLLING_INTERVAL);
        document.addEventListener('visibilitychange', check);

        return {
            markCurrent: function (latest) {
                revision = latest;
                generation++;
                changed = false;
                document.title = originalTitle;
                if (banner) {
                    banner.remove();
                    banner = null;
                }
            },
            sync: function () {
                if (changed) return;
                const started = ++generation;
                fetchRevision().then(function (latest) {
                    if (latest !== null && started === generation && !changed) revision = latest;
                });
            }
        };
    };
})(window);
