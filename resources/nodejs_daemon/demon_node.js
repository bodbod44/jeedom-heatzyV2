const fs = require('fs');
const net = require('net');
const http = require('http');
const https = require('https');
const { discover , connect , getState , sendCommand } = require("@heatzy/local");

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
        const timestamp = new Date().toLocaleString('sv-SE'); // AAAA-MM-JJ HH:mm:ss, heure locale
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

// 4. Actions disponibles : chacune retourne son résultat,
// l'envoi (synchrone ou asynchrone) est géré par le serveur socket
const actions = {
    discover: async () => {
        const devices = await discover();
        for (const device of devices) {
            log('info', `Module trouvé : ${device.ip} ${device.id} ${device.product}`);
        }
        return {devices : devices};
    },
    getconsigne: async (message) => {
        const device = await connect(message.ip, {
            productKey: message.product_key,
            autoReconnect: false,
        });
        try {
            const state = await getState(device);
            //log('info', JSON.stringify(state, null, 2));
            return {attr : state} ;
        } finally {
            await device.destroy();
        }
    },
    setconsigne: async (message) => {
        const device = await connect(message.ip, {
            productKey: message.product_key,
            autoReconnect: false,
        });
        try {
            log('info', 'message.command=' + message.command );
            const confirmed = await sendCommand(device, message.command );
            log('info', confirmed ? 'Command confirmed.' : 'Command sent but not confirmed.' );
        } finally {
            await device.destroy();
        }
    },
    stop: async () => {
        setTimeout(() => shutdown(0), 100); // laisse le temps d'envoyer la réponse
    }
};

// 5. Serveur Socket TCP (PHP -> Node.js)
// allowHalfOpen : indispensable, sinon Node ferme la socket dès le 'end' reçu,
// avant que l'action soit terminée
const server = net.createServer({ allowHalfOpen: true }, (socket) => {
    let buffer = '';
    socket.setEncoding('utf8');

    // Répond une seule fois puis ferme la connexion
    const reply = (state, result) => {
        if (!socket.writableEnded && !socket.destroyed) {
            socket.end(JSON.stringify({ state, result }));
        }
    };

    socket.on('data', (chunk) => { buffer += chunk; });

    socket.on('error', (err) => log('error', `Erreur client socket : ${err.message}`));

    socket.on('end', async () => {
        let message;
        try {
            message = JSON.parse(buffer);
        } catch (err) {
            log('error', `Erreur de décodage JSON sur le socket : ${err.message}`);
            return reply('error', 'JSON invalide');
        }

        // Vérification de sécurité avec l'API Key Jeedom
        if (!message || message.apikey !== API_KEY) {
            log('warning', 'Message rejeté : API Key invalide');
            return reply('error', 'API Key invalide');
        }

        // Ne pas écrire la clé API dans les logs
        const { apikey, ...ordre } = message;
        log('debug', `Ordre reçu de Jeedom : ${JSON.stringify(ordre)}`);

        const action = Object.hasOwn(actions, message.cmd) ? actions[message.cmd] : null;
        if (!action) {
            log('warning', `Action inconnue : ${message.cmd}`);
            return reply('error', 'Action inconnue');
        }

        if (!message.sync) reply('ok'); // asynchrone : PHP est libéré tout de suite

        try {
            const result = await action(message);
            if (message.sync) {
                reply('ok', result);
            } else {
                sendToJeedom({ cmd: message.cmd, success: true, result });
            }
        } catch (err) {
            log('error', `Erreur pendant l'action "${message.cmd}" : ${err.message}`);
            if (message.sync) {
                reply('error', err.message);
            } else {
                sendToJeedom({ cmd: message.cmd, success: false, error: err.message });
            }
        }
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

// 6. Arrêt propre sur signal système (SIGTERM envoyé par system::kill en PHP)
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