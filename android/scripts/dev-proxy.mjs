/**
 * Alleen voor lokaal ontwikkelen: maakt de website (Herd, https://project-in-beweging.test) bereikbaar
 * voor de Android-emulator op http://10.0.2.2:8000 (zie ../docs/09-android-app.md).
 *
 * Waarom niet "php artisan serve"? Die sluit na elk antwoord meteen de verbinding, en dan mist de
 * emulator op Windows vaak de laatste bytes van grote antwoorden (cURL error 18). Deze proxy houdt
 * de verbinding met de app open (keep-alive), zodat alles aankomt.
 *
 * Gebruik (in android/):  npm run api
 * Instellingen (omgevingsvariabelen):
 *   UPMOVE_SITE_URL   adres van de site          (standaard https://project-in-beweging.test)
 *   UPMOVE_PROXY_HOST waarop de proxy luistert   (standaard 127.0.0.1; 0.0.0.0 voor een echte telefoon)
 *   UPMOVE_PROXY_PORT poort                      (standaard 8000)
 */
import http from 'node:http';
import https from 'node:https';

const site = new URL(process.env.UPMOVE_SITE_URL ?? 'https://project-in-beweging.test');
const host = process.env.UPMOVE_PROXY_HOST ?? '127.0.0.1';
const port = Number(process.env.UPMOVE_PROXY_PORT ?? 8000);
const client = site.protocol === 'https:' ? https : http;

// Herd gebruikt een eigen, lokaal certificaat. Alleen daarvoor de controle overslaan.
const localSite = site.hostname.endsWith('.test') || site.hostname === 'localhost' || site.hostname === '127.0.0.1';
const agent = new client.Agent({ keepAlive: true, rejectUnauthorized: !localSite });

// Headers die alleen voor één verbinding gelden, niet doorgeven.
const hopByHop = ['connection', 'keep-alive', 'proxy-connection', 'transfer-encoding', 'upgrade', 'te', 'trailer'];

const withoutHopByHop = (headers) => Object.fromEntries(
    Object.entries(headers).filter(([name]) => !hopByHop.includes(name.toLowerCase())),
);

const server = http.createServer((request, response) => {
    const upstream = client.request({
        protocol: site.protocol,
        hostname: site.hostname,
        port: site.port || (site.protocol === 'https:' ? 443 : 80),
        method: request.method,
        path: request.url,
        agent,
        headers: { ...withoutHopByHop(request.headers), host: site.host },
    }, (answer) => {
        response.writeHead(answer.statusCode ?? 502, withoutHopByHop(answer.headers));
        answer.pipe(response);
    });

    upstream.on('error', (error) => {
        console.error(`dev-proxy: ${request.method} ${request.url} mislukt: ${error.message}`);

        if (!response.headersSent) {
            response.writeHead(502, { 'Content-Type': 'text/plain; charset=utf-8' });
        }

        response.end('De website is niet bereikbaar. Draait Herd?');
    });

    request.pipe(upstream);
});

server.keepAliveTimeout = 30_000;

server.listen(port, host, () => {
    console.log(`dev-proxy: http://${host}:${port} -> ${site.origin} (emulator: http://10.0.2.2:${port})`);
});
