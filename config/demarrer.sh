#!/bin/sh
# Prépare la base puis lance Apache sur le port donné par l'hébergeur.
set -e
: "${APP_SECRET:?APP_SECRET est obligatoire}"

case "$DATABASE_URL" in
    sqlite:*) ;;
    *) php bin/console doctrine:migrations:migrate --no-interaction ;;
esac
if [ "$DEMO" = "1" ]; then
    php bin/console app:demo
fi
chown -R www-data:www-data var

sed -i "s/^Listen .*/Listen ${PORT:-8080}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost .*>/<VirtualHost *:${PORT:-8080}>/" /etc/apache2/sites-enabled/000-default.conf
exec apache2-foreground
