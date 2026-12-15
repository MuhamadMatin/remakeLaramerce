#!/bin/sh
set -eu

PORT="${PORT:-8080}"

mkdir -p \
  /tmp/nginx_client_body \
  /tmp/nginx_proxy \
  /tmp/nginx_fastcgi \
  /tmp/nginx_uwsgi \
  /tmp/nginx_scgi

sed "s/__PORT__/${PORT}/g" /etc/nginx/nginx.heroku.conf.template > /tmp/nginx.conf

php artisan config:cache
php artisan route:cache
php artisan view:cache

php-fpm -F &
FPM_PID=$!

nginx -e stderr -c /tmp/nginx.conf -g "daemon off;" &
NGINX_PID=$!

cleanup() {
  kill -TERM "$NGINX_PID" "$FPM_PID" 2>/dev/null || true
  wait "$NGINX_PID" "$FPM_PID" 2>/dev/null || true
}

trap cleanup TERM INT QUIT

while kill -0 "$FPM_PID" 2>/dev/null && kill -0 "$NGINX_PID" 2>/dev/null; do
  sleep 1
done

cleanup
exit 1
