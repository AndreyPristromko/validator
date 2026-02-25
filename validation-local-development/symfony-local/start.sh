#!/bin/bash

# Start supervisord in foreground mode
exec /usr/bin/supervisord -n -c /etc/supervisor/conf.d/supervisord.conf

# Start PHP-FPM
php-fpm 