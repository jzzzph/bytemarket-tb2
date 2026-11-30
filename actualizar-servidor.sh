#!/usr/bin/env bash
# =============================================================================
# Actualiza una VM ya instalada de ByteMarket (versión 2):
#   1. Copia la última versión del tema (indicador de servidor, últimas consultas, blindaje).
#   2. Blinda Apache y PHP: oculta versiones, no lista carpetas, bloquea xmlrpc.php
#      y archivos sensibles, y agrega cabeceras de seguridad.
#   3. Desactiva el editor de archivos del panel de WordPress.
# Uso (dentro de la VM, en la carpeta del repositorio):
#   git pull && sudo bash actualizar-servidor.sh
# No pide contraseñas: usa el wp-config.php que ya existe.
# =============================================================================
set -euo pipefail
WEB=/var/www/html
AQUI="$(cd "$(dirname "$0")" && pwd)"

echo "== 1. Tema ByteMarket v2 =="
unzip -oq "$AQUI/bytemarket-tema.zip" -d "$WEB/wp-content/themes/"

echo "== 2. Blindaje de Apache y PHP =="
a2enmod rewrite headers >/dev/null
# "zz-" para que cargue después de security.conf de Ubuntu (que pone ServerTokens OS)
a2disconf bytemarket >/dev/null 2>&1 || true
cat > /etc/apache2/conf-available/zz-bytemarket.conf <<'CONF'
<Directory /var/www/html>
    AllowOverride All
    Options -Indexes +FollowSymLinks
</Directory>
# No mostrar versiones de Apache ni del sistema operativo
ServerTokens Prod
ServerSignature Off
TraceEnable Off
# xmlrpc.php: vía típica de ataques de fuerza bruta a WordPress
<Files "xmlrpc.php">
    Require all denied
</Files>
# Archivos que revelan configuración o versión
<FilesMatch "^(wp-config\.php|readme\.html|license\.txt|\.htaccess)$">
    Require all denied
</FilesMatch>
RedirectMatch 404 /\.git
<IfModule mod_headers.c>
    Header always set X-Content-Type-Options "nosniff"
    Header always set X-Frame-Options "SAMEORIGIN"
    Header always set Referrer-Policy "strict-origin-when-cross-origin"
    Header always unset X-Powered-By
</IfModule>
CONF
a2enconf zz-bytemarket >/dev/null
for d in /etc/php/*/apache2/conf.d; do
  printf 'expose_php = Off\n' > "$d/99-bytemarket.ini"
done

echo "== 3. WordPress: sin editor de archivos en el panel =="
if ! grep -q "DISALLOW_FILE_EDIT" "$WEB/wp-config.php"; then
  sed -i "s|/\* That's all, stop editing!|define( 'DISALLOW_FILE_EDIT', true );\n/* That's all, stop editing!|" "$WEB/wp-config.php"
fi

chown -R www-data:www-data "$WEB/wp-content/themes/bytemarket"
apache2ctl configtest
systemctl restart apache2

echo "== 4. Comprobaciones =="
echo -n "Página de salud: ";        curl -s http://localhost/salud.html
echo -n "xmlrpc.php (debe ser 403): "; curl -s -o /dev/null -w "%{http_code}\n" http://localhost/xmlrpc.php
echo -n "Cabecera Server: ";        curl -sI http://localhost/salud.html | grep -i '^server:' || true
echo -n "Indicador de servidor: ";  curl -s http://localhost/estado/ | grep -o 'Te atendió el <strong>[^<]*' | head -1 || true
echo "Listo. Versión 2 instalada."
