/*
 * Aanpassingen voor de WebView van de app; komt in elke pagina (zie App\Http\Middleware\AddAppScript).
 * Niets hiervan verandert hoe de pagina eruitziet. Het draait vóór de scripts van de site, dus elke
 * fetch() van de site loopt hierdoorheen.
 *
 * 1. keepalive: op de site loopt een fetch met { keepalive: true } door als je wegnavigeert
 *    (bijvoorbeeld het opslaan van instellingen). In de WebView (gezien op Android) raakt NativePHP dan de body
 *    kwijt. In de app is keepalive niet nodig (de PHP-server zit in de app zelf), dus het gaat uit.
 *
 * 2. Body kwijt: NativePHP geeft de body apart door en wacht daar maar kort op. Vooral bij het
 *    eerste verzoek na het laden van een pagina komt PHP dan een leeg verzoek binnen. We zetten de
 *    header X-UpMove-Has-Body; ziet de app (App\Http\Middleware\RetryMissingBody) een leeg verzoek
 *    met die header, dan antwoordt hij 409 + X-UpMove-Retry en sturen we het opnieuw. Er is dan nog
 *    niets uitgevoerd, dus opnieuw sturen geeft geen dubbele like of dubbele opslag.
 *
 * (Het dubbele CSRF-token lost App\Http\Middleware\CollapseDuplicateCsrfHeaders op.)
 */
(function () {
    var originalFetch = window.fetch;

    if (typeof originalFetch !== 'function' || originalFetch.upmoveWebviewFix) {
        return;
    }

    var MAX_ATTEMPTS = 4;

    function wait(ms) {
        return new Promise(function (resolve) {
            setTimeout(resolve, ms);
        });
    }

    var patchedFetch = function (input, init) {
        var self = this;
        var method = String((init && init.method) || (input instanceof Request ? input.method : 'GET')).toUpperCase();
        var hasBody = !!(init && init.body != null) && method !== 'GET' && method !== 'HEAD';

        if (!init || !hasBody) {
            return originalFetch.call(self, input, init);
        }

        var headers = new Headers(init.headers || {});
        headers.set('X-UpMove-Has-Body', '1');
        var options = Object.assign({}, init, { keepalive: false, headers: headers });

        var attempt = function (number) {
            return originalFetch.call(self, input, options).then(function (response) {
                if (response.status === 409 && response.headers.get('X-UpMove-Retry') && number < MAX_ATTEMPTS) {
                    return wait(50 * number).then(function () {
                        return attempt(number + 1);
                    });
                }

                return response;
            });
        };

        return attempt(1);
    };

    patchedFetch.upmoveWebviewFix = true;
    window.fetch = patchedFetch;
})();
