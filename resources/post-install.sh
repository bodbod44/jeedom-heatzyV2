#!/bin/bash
cd /var/www/html/plugins/heatzy/resources/nodejs_daemon/
npm install git+https://github.com/heatzy-labs/heatzy-local-js --save
chown -R www-data:www-data /var/www/html/plugins/heatzy/resources/nodejs_daemon/

chmod +x /var/www/html/plugins/heatzy/resources/post-install.sh