# Use the official PHP image as the base image
FROM php:8.2-fpm

# Install system dependencies
RUN apt-get update && apt-get install -y \
    curl \
    git \
    zip \
    unzip \
    libpng-dev \
    libpq-dev \
    libxml2-dev \
    libicu-dev \
    libonig-dev \
    libzip-dev \
    librdkafka-dev \
    procps \
    vim \
    supervisor \
    nginx \
    && rm -rf /var/lib/apt/lists/*

# Create www-data user if not exists and setup permissions
RUN usermod -u 1000 www-data && groupmod -g 1000 www-data

# Install YC CLI
RUN curl -sSL https://storage.yandexcloud.net/yandexcloud-yc/install.sh | \
    bash -s -- -a -i /usr/local/yandex-cloud

# Script to get secrets
COPY .ci/docker-entrypoint.sh /usr/local/bin/
RUN chmod +x /usr/local/bin/docker-entrypoint.sh

# Install PHP extensions
RUN docker-php-ext-install \
    pdo \
    pdo_pgsql \
    soap \
    intl \
    opcache \
    zip \
    gd \
    bcmath

# Configure OPcache for production performance
RUN echo "opcache.enable=1" >> /usr/local/etc/php/conf.d/opcache.ini && \
    echo "opcache.memory_consumption=256" >> /usr/local/etc/php/conf.d/opcache.ini && \
    echo "opcache.max_accelerated_files=20000" >> /usr/local/etc/php/conf.d/opcache.ini && \
    echo "opcache.revalidate_freq=0" >> /usr/local/etc/php/conf.d/opcache.ini && \
    echo "opcache.validate_timestamps=0" >> /usr/local/etc/php/conf.d/opcache.ini && \
    echo "opcache.save_comments=1" >> /usr/local/etc/php/conf.d/opcache.ini && \
    echo "opcache.fast_shutdown=1" >> /usr/local/etc/php/conf.d/opcache.ini

#php fpm configs
COPY <<zz-docker.conf /usr/local/etc/php-fpm.d/
[global]
;error_log = /proc/self/fd/2
daemonize = no
log_level = notice

[www]
listen = 127.0.0.1:9000
pm = dynamic
pm.max_children = 50
pm.start_servers = 5
pm.min_spare_servers = 5
pm.max_spare_servers = 35
pm.max_requests = 1000
;access.log = /proc/self/fd/2
;catch_workers_output = yes
;decorate_workers_output = no
;request_terminate_timeout = 300s
php_admin_flag[log_errors] = on
php_admin_flag[fastcgi.logging] = off
php_admin_flag[display_errors] = off
php_admin_value[memory_limit] = 2000M
php_admin_value[upload_max_filesize] = 2048M
php_admin_value[post_max_size] = 2048M
php_admin_value[error_log] = /proc/self/fd/2
access.format = '{"php_fpm_access":{"time_start":"%t","time_end":"%T","duration_sec":"%{seconds}d","remote_addr":"%{REMOTE_ADDR}e","memory_mb":"%{megabytes}M","cpu_total":"%C","cpu_user":"%{user}C","cpu_system":"%{system}C","pid":"%p","status":%s,"method":"%m","request_uri":"%{REQUEST_URI}e", "script_name":"%f","pool_name":"%n","query_str":"%q"},"request_id":"%{HTTP_X_REQUEST_ID}e"}'
zz-docker.conf

# Install Composer
COPY --from=composer:2.5 /usr/bin/composer /usr/bin/composer

# Set working directory
WORKDIR /var/www/html

# Copy the Symfony application
COPY .. .

# Дать права на запись для cache и других директорий var
RUN mkdir -p /var/www/html/var/cache \
    && mkdir -p /var/www/html/var/log \
    && chown -R www-data:www-data /var/www/html/var \
    && chmod -R 755 /var/www/html/var

# Install Symfony dependencies
#RUN composer install --no-dev --optimize-autoloader
RUN composer install --optimize-autoloader --no-scripts

RUN curl -sS https://get.symfony.com/cli/installer | bash \
    && mv /root/.symfony*/bin/symfony /usr/local/bin/symfony

# placeholder for doctrine
RUN mkdir -p src/Entity

RUN mkdir -p src/Call/Entity

# Switch to www-data user before building cache
USER www-data

# Build the Symfony application
RUN php bin/console cache:clear
RUN php bin/console cache:warmup

# Switch back to root for final setup
USER root

# Ensure permissions are correct (cache should already be owned by www-data)
RUN chmod -R 755 /var/www/html/var \
    && chmod -R 777 /tmp

# Supervisor config
COPY .ci/supervisord.conf /etc/supervisor/supervisord.conf
COPY .ci/messenger-worker.conf /etc/supervisor/conf.d/messenger-worker.conf

# Nginx configuration
COPY .ci/nginx.conf /etc/nginx/nginx.conf

# Create nginx log directory and supervisor socket
RUN mkdir -p /var/log/nginx && \
    touch /var/run/supervisor.sock && \
    chmod 777 /var/run/supervisor.sock

# Expose the port if needed
# Expose the port if needed
EXPOSE 8002

# Get secrets & run migrations
ENTRYPOINT ["/usr/local/bin/docker-entrypoint.sh"]
# Start supervisor with nginx + php-fpm + workers
CMD ["/usr/bin/supervisord", "-c", "/etc/supervisor/supervisord.conf"]
