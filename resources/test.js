/**
 * Example script to discover Gizwits LAN devices in your network.
 *
 * Usage: node discovery.js
 *
 * To see debug output call like: DEBUG=heatzy-local* node discovery.js
 *
 * If you have a firewall, you may need to allow responses with:
 *   sudo ufw allow proto udp from 0.0.0.0/0 port 12414
 */

const {discover} = require('../index');

console.log('Discovering Gizwits LAN devices ...');

discover().then(devices => {
    devices.forEach(device => {
        const product = device.product ? `${device.product.name} (${device.product.status})` : 'unknown product';
        console.log(`${product}: ${device.id} discovered on ${device.ip}`);
    });
}).catch(error => {
    console.error(`Discovery failed: ${error.message}`);
    process.exitCode = 1;
});