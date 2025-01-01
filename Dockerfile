# Вибір базового образу для PHP
FROM php:8.2-fpm

# Встановлення Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Встановлення необхідних пакетів
RUN apt-get update && apt-get install -y \
    git \
    unzip \
    zip \
    libzip-dev \
    libssl-dev \
    && docker-php-ext-install pdo pdo_mysql pcntl zip \
    && apt-get clean

# Додавання змінних з дефолтними значеннями для UID/GID
ARG USER_ID=1000
ARG GROUP_ID=1000

# Створення групи та користувача
RUN groupadd -g ${GROUP_ID} hostgroup && \
    useradd -m -u ${USER_ID} -g hostgroup -s /bin/bash hostuser

# Встановлення робочої директорії
WORKDIR /var/www

# Копіювання файлів проекту
COPY . .

# Встановлення прав доступу
RUN chown -R hostuser:hostgroup /var/www

# Встановлення залежностей Laravel
RUN composer install

RUN echo "upload_max_filesize = 50M" >> /usr/local/etc/php/conf.d/uploads.ini
RUN echo "post_max_size = 50M" >> /usr/local/etc/php/conf.d/uploads.ini

# Вказівка портів для бекенда
EXPOSE 8000 6001

# Запуск контейнера від імені користувача
USER hostuser
