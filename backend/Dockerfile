# Backend Laravel dijalankan dengan FrankenPHP (bukan php artisan serve,
# bukan PHP-FPM + Nginx). Image dasar dipin ke versi yang jelas, bukan latest.
# TIDAK ADA password/key/token yang ditulis di berkas ini: semua kredensial
# masuk lewat environment dari docker-compose.yml (yang membacanya dari .env).
#
# Tugas 9: container berjalan sebagai user non-root (appuser) dan
# mendengarkan port 8080, bukan 80, supaya tidak butuh hak istimewa
# untuk membuka port di bawah 1024. Kepemilikan folder yang harus
# ditulis aplikasi diperbaiki dengan COPY --chown dan chown eksplisit,
# bukan dengan menghapus baris USER.
FROM dunglas/frankenphp:1.13.3-php8.4

WORKDIR /app

# Ekstensi yang dibutuhkan Laravel + driver MySQL.
RUN install-php-extensions pdo_mysql zip intl opcache

# Tugas 6: curl dipakai healthcheck backend. Base image FrankenPHP
# tidak membawanya secara bawaan, jadi dipasang eksplisit di sini.
RUN apt-get update && apt-get install -y --no-install-recommends curl \
    && rm -rf /var/lib/apt/lists/*

# User non-root khusus aplikasi ini.
RUN groupadd --gid 10001 appuser \
    && useradd --uid 10001 --gid appuser --home-dir /app --no-create-home appuser

# Composer hanya untuk tahap build di dalam image ini.
COPY --from=composer:2.8.10 /usr/bin/composer /usr/bin/composer

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --optimize-autoloader --no-scripts

COPY --chown=appuser:appuser . .
RUN composer dump-autoload --optimize \
    && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views bootstrap/cache \
    && chown -R appuser:appuser storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

# Konfigurasi Caddy/FrankenPHP (mendengarkan port 8080 di container).
COPY docker/Caddyfile /etc/caddy/Caddyfile
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 8080

USER appuser

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
