#!/bin/bash
cd /var/www/html/plugins/heatzy/resources/
npm install git+https://github.com/heatzy-labs/heatzy-local-js --save
chown -R www-data:www-data /var/www/html/plugins/heatzy/resources/

chmod +x /var/www/html/plugins/heatzy/resources/post-install.sh