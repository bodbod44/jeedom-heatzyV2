const fs = require('fs');
const net = require('net');
const http = require('http');
const https = require('https');
const { discover } = require("@heatzy/local");

// 1. Récupération des arguments passés par Jeedom (--loglevel, --socketport, etc.)
const args = {};
process.argv.slice(2).forEach((val, index, array) => {
    if (val.startsWith('--')) {
        args[val.slice(2)] = array[index + 1];
    }
});

const LOG_LEVEL = args.loglevel || 'error';
const SOCKET_PORT = parseInt(args.socketport || '55098', 10);
const CALLBACK_URL = args.callback;
const API_KEY = args.apikey;
const PID_FILE = args.pid;

// Système de logs compatible avec le niveau Jeedom
const levels = { debug: 0, info: 1, warning: 2, error: 3, none: 4 };
const currentLevel = levels[LOG_LEVEL] !== undefined ? levels[LOG_LEVEL] : 1;

function log(level, msg) {
    if (levels[level] >= currentLevel) {
        const timestamp = new Date().toISOString().replace('T', ' ').substring(0, 19);
        console.log(`[${timestamp}][${level.toUpperCase()}] : ${msg}`);
    }
}

// 2. Écriture immédiate du fichier PID (indispensable pour deamon_info() en PHP)
if (PID_FILE) {
    try {
        fs.writeFileSync(PID_FILE, process.pid.toString(), 'utf8');
        log('info', `Démarrage démon Node.js (PID: ${process.pid})`);
    } catch (err) {
        log('error', `Impossible d'écrire le fichier PID (${PID_FILE}) : ${err.message}`);
        process.exit(1);
    }
}

// 3. Fonction d'envoi vers Jeedom (Node.js -> PHP via HTTP POST)
function sendToJeedom(payload) {
    if (!CALLBACK_URL || !API_KEY) {
        log('error', 'Callback URL ou API Key manquante');
        return;
    }

    const urlObj = new URL(CALLBACK_URL);
    urlObj.searchParams.append('apikey', API_KEY);

    const data = JSON.stringify(payload);
    const client = urlObj.protocol === 'https:' ? https : http;

    const options = {
        hostname: urlObj.hostname,
        port: urlObj.port || (urlObj.protocol === 'https:' ? 443 : 80),
        path: urlObj.pathname + urlObj.search,
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Content-Length': Buffer.byteLength(data)
        }
    };

    const req = client.request(options, (res) => {
        if (res.statusCode !== 200) {
            log('warning', `Réponse inattendue de Jeedom (HTTP ${res.statusCode})`);
        }
        res.resume(); // Libère la mémoire de la réponse
    });

    req.on('error', (err) => {
        log('error', `Erreur lors de l'envoi vers Jeedom : ${err.message}`);
    });

    req.write(data);
    req.end();
}

// 4. Serveur Socket TCP (PHP -> Node.js)
const server = net.createServer((socket) => {
    let buffer = '';

    socket.on('data', (chunk) => {
        buffer += chunk.toString();
        
        // On vérifie si le message est complet (ex: terminé par un saut de ligne)
        //if (!buffer.endsWith('\n')) return;
        // Traitement si synchrone
        //socket.end({ cmd: 'fin' });
    });

    socket.on('end', async () => {
        if (!buffer) return;

        let message;
        try {
            message = JSON.parse(buffer);
        } catch (err) {
            log('error', `Erreur de décodage JSON sur le socket : ${err.message}`);
            return;
        }

        // Vérification de sécurité avec l'API Key Jeedom
        if (message.apikey !== API_KEY) {
            log('warning', 'Message rejeté : API Key invalide');
            return;
        }

        // Ne pas écrire la clé API dans les logs
        const { apikey, ...ordre } = message;
        log('debug', `Ordre reçu de Jeedom : ${JSON.stringify(ordre)}`);

        try {
            if (message.action === 'discover') {
                const devices = await discover();
                for (const device of devices) {
                    log('info', `Module trouvé : ${device.ip} ${device.id} ${device.product}`);
                }
                // Réponse synchrone directement sur le même socket
                sendToJeedom({ cmd: 'discover', devices });
            } else if (message.action === 'stop') {
                shutdown();
            } else {
                log('warning', `Action inconnue : ${message.action}`);
            }
        } catch (err) {
            log('error', `Erreur pendant l'action "${message.action}" : ${err.message}`);
        }
    });

    socket.on('error', (err) => {
        log('error', `Erreur client socket : ${err.message}`);
    });
});

server.listen(SOCKET_PORT, '127.0.0.1', () => {
    log('info', `Serveur Socket en écoute sur 127.0.0.1:${SOCKET_PORT}`);
    // Optionnel : notifier Jeedom que le démon Node est prêt
    sendToJeedom({ cmd: 'daemon_started' });
});

server.on('error', (err) => {
    log('error', `Erreur critique du serveur Socket : ${err.message}`);
    shutdown(1);
});

// 5. Arrêt propre sur signal système (SIGTERM envoyé par system::kill en PHP)
function shutdown(code = 0) {
    log('info', 'Arrêt du démon Node.js...');
    server.close();
    if (PID_FILE && fs.existsSync(PID_FILE)) {
        try {
            fs.unlinkSync(PID_FILE);
        } catch (e) {}
    }
    process.exit(code);
}

process.on('SIGTERM', () => shutdown(0));
process.on('SIGINT', () => shutdown(0));