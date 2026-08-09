# nginx needs the document root to resolve try_files and serve static files,
# so it ships its own copy of public/ rather than sharing a volume with
# php-fpm — a named volume would keep serving stale assets after a rebuild.
FROM nginx:1.27-alpine

COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf
COPY public /var/www/html/public
