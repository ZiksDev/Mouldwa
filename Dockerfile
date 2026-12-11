# Image utilisée par Railway : PHP + Apache + extensions MySQL
FROM php:8.3-apache

RUN docker-php-ext-install mysqli pdo_mysql

# Réglages PHP de production (erreurs jamais affichées) + cookies de session protégés
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
 && printf "session.cookie_httponly=1\nsession.cookie_secure=1\nsession.cookie_samesite=Lax\n" > "$PHP_INI_DIR/conf.d/session.ini"

# Railway choisit le port avec la variable PORT (80 par défaut)
ENV PORT=80
RUN sed -i 's/Listen 80/Listen ${PORT}/' /etc/apache2/ports.conf \
 && sed -i 's/:80>/:${PORT}>/' /etc/apache2/sites-available/000-default.conf

COPY . /var/www/html/

# Au démarrage : Apache doit pouvoir écrire les images dans le volume,
# et un seul module "mpm" doit être actif (sinon Apache refuse de démarrer)
CMD chown -R www-data:www-data /var/www/html/public/uploads \
 && a2dismod -qf mpm_event mpm_worker \
 && a2enmod -q mpm_prefork \
 && exec apache2-foreground
