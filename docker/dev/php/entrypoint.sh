#!/bin/bash
set -eu

ln -fs /usr/share/zoneinfo/UTC /etc/localtime && dpkg-reconfigure -f noninteractive tzdata

chown -R www-data:www-data /var/www

/usr/local/sbin/php-fpm --nodaemonize
