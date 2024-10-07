FROM 211725788353.dkr.ecr.eu-west-1.amazonaws.com/paydo-main:php8.1.2-fpm AS php

#+++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
RUN echo 'PS1="\[\033[36m\]\u\[\033[m\]@\[\033[95;1m\]dlocal.php:\[\033[34m\]\w\[\033[m\]\$ "' >> ~/.bashrc
RUN echo 'PS1="\[\033[36m\]\u\[\033[m\]@\[\033[95;1m\]dlocal.php:\[\033[34m\]\w\[\033[m\]\$ "' >> /var/www/.bashrc
#+++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

RUN apt-get update -y && apt-get install -y libxml2-dev && apt-get clean -y
COPY docker/php.ini /usr/local/etc/php/conf.d/
COPY docker/daemon/ /etc/
COPY --chown=www-data:www-data . /var/www/dlocal

WORKDIR /var/www/dlocal

ENV COMPOSER_ALLOW_SUPERUSER=1
RUN composer install --no-scripts --no-interaction --optimize-autoloader --no-dev
RUN chmod +x /var/www/openpayd/bin/console
RUN ln -fs /usr/share/zoneinfo/UTC /etc/localtime && dpkg-reconfigure -f noninteractive tzdata


CMD ["/usr/local/sbin/php-fpm", "--nodaemonize"]


FROM nginx:1.25-alpine AS nginx

RUN mkdir -p /var/www/dlocal/public

#+++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
RUN echo 'PS1="\[\033[36m\]\u\[\033[m\]@\[\033[95;1m\]dlocal.nginx:\[\033[34m\]\w\[\033[m\]\$ "' >> ~/.bashrc
RUN echo 'PS1="\[\033[36m\]\u\[\033[m\]@\[\033[95;1m\]dlocal.nginx:\[\033[34m\]\w\[\033[m\]\$ "' >> /var/www/.bashrc
#+++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

RUN rm -f /etc/nginx/nginx.conf /etc/nginx/sites-enabled/* /etc/nginx/conf.d/*

COPY docker/nginx.conf /etc/nginx/
COPY --chown=nginx:nginx public /var/www/dlocal/public

WORKDIR /var/www/dlocal/public

CMD ["nginx", "-g", "daemon off;"]
