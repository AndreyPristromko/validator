# Use the official PHP image as the base image
FROM php:8.2-fpm

# Declare build arguments
ARG DATABASE_HOST
ARG DATABASE_NAME
ARG DATABASE_PASSWORD
ARG DATABASE_PORT
ARG DATABASE_USER

# Install system dependencies
RUN apt-get update && apt-get install -y \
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
    supervisor \
    procps \
    && rm -rf /var/lib/apt/lists/*

# Create supervisor log directory
RUN mkdir -p /var/log/supervisor

# Create Symfony log directory and set permissions
RUN mkdir -p /root/.symfony5/log && \
    chmod -R 777 /root/.symfony5

# Copy supervisor configuration
COPY validation-local-development/symfony-local/supervisor.conf /etc/supervisor/conf.d/supervisord.conf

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


# Create .env file with database configuration
RUN echo "DATABASE_URL=pgsql://${DATABASE_USER}:${DATABASE_PASSWORD}@${DATABASE_HOST}:${DATABASE_PORT}/${DATABASE_NAME}" >> .env

# Configure PHP-FPM
RUN echo '[global]\n\
error_log = /proc/self/fd/2\n\
daemonize = no\n\
\n\
[www]\n\
user = www-data\n\
group = www-data\n\
listen = 0.0.0.0:9000\n\
pm = dynamic\n\
pm.max_children = 5\n\
pm.start_servers = 2\n\
pm.min_spare_servers = 1\n\
pm.max_spare_servers = 3\n\
access.log = /proc/self/fd/2\n\
clear_env = no\n\
catch_workers_output = yes\n\
decorate_workers_output = no' > /usr/local/etc/php-fpm.d/zz-docker.conf

# Install Composer
COPY --from=composer:2.5 /usr/bin/composer /usr/bin/composer

# Set working directory
WORKDIR /var/www/html

# Copy the Symfony application
COPY . .

# Set environment variables for Symfony
RUN echo "DATABASE_USER=${DATABASE_USER}" >> .env && \
    echo "DATABASE_HOST=${DATABASE_HOST}" >> .env && \
    echo "DATABASE_NAME=${DATABASE_NAME}" >> .env && \
    echo "DATABASE_PASSWORD=${DATABASE_PASSWORD}" >> .env && \
    echo "DATABASE_PORT=${DATABASE_PORT}" >> .env && \
    echo "ENQUEUE_DSN=kafka://ydb-03.serverless.yandexcloud.net:9093" >> .env && \
    echo "CORS_ALLOW_ORIGIN=${CORS_ALLOW_ORIGIN}" >> .env && \
    echo "DATABASE_SSL_MODE=disable" >> .env

# Install Symfony dependencies
#RUN composer install --no-dev --optimize-autoloader
RUN composer install --optimize-autoloader --no-scripts

RUN curl -sS https://get.symfony.com/cli/installer | bash \
    && mv /root/.symfony*/bin/symfony /usr/local/bin/symfony

# Build the Symfony application
RUN php bin/console cache:clear
RUN php bin/console cache:warmup

# Install Xdebug after composer and cache warmup to avoid interfering with composer
RUN pecl install xdebug && docker-php-ext-enable xdebug

# Xdebug configuration
COPY /validation-local-development/symfony-local/xdebug.ini /usr/local/etc/php/conf.d/xdebug.ini

# Expose the port the app will run on
EXPOSE 8000 9003

# Copy startup script
COPY validation-local-development/symfony-local/start.sh /usr/local/bin/start.sh
RUN chmod +x /usr/local/bin/start.sh

# Start the application
CMD ["/usr/local/bin/start.sh"]
