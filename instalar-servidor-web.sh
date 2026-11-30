#!/usr/bin/env bash
# =============================================================================
# Instala el servidor web de ByteMarket en una VM Ubuntu Server 24.04 (EC2).
#   Apache 2 + PHP + WordPress + tema ByteMarket, conectado a una BD EXTERNA (RDS MySQL).
#
# Uso (dentro de la VM, en la carpeta donde subiste estos archivos):
#   export DB_HOST="tu-endpoint.rds.amazonaws.com"   # endpoint de RDS
#   export DB_NAME="wordpress"
#   export DB_USER="wpadmin"
#   export DB_PASS="la-clave-que-pusiste-en-RDS"
#   sudo -E bash instalar-servidor-web.sh
#
# La primera VM instala WordPress y carga el contenido en la BD.
# Las siguientes VMs (o la imagen AMI) solo necesitan Apache + PHP + archivos:
# detectan que la BD ya tiene el sitio y no lo vuelven a instalar.
# =============================================================================
set -euo pipefail

: "${DB_HOST:?Falta DB_HOST (endpoint de RDS)}"
: "${DB_NAME:=wordpress}"
: "${DB_USER:?Falta DB_USER}"
: "${DB_PASS:?Falta DB_PASS}"
WEB=/var/www/html
AQUI="$(cd "$(dirname "$0")" && pwd)"

echo "== 1. Paquetes del sistema =="
apt-get update -y
DEBIAN_FRONTEND=noninteractive apt-get upgrade -y
DEBIAN_FRONTEND=noninteractive apt-get install -y apache2 php libapache2-mod-php php-mysql php-curl \
  php-gd php-mbstring php-xml php-zip php-intl unzip curl mysql-client

echo "== 2. Probar conexión con la BD externa =="
if ! mysql -h "$DB_HOST" -u "$DB_USER" -p"$DB_PASS" -e "CREATE DATABASE IF NOT EXISTS \`$DB_NAME\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"; then
  echo "ERROR: no se pudo conectar a $DB_HOST. Revisa el endpoint, el usuario y el grupo de seguridad de RDS (puerto 3306)." >&2
  exit 1
fi

echo "== 3. WordPress =="
if [ ! -f "$WEB/wp-includes/version.php" ]; then
  curl -fsSL -o /tmp/wordpress.tar.gz https://wordpress.org/latest.tar.gz
  tar -xzf /tmp/wordpress.tar.gz -C /tmp
  rm -f "$WEB/index.html"
  cp -r /tmp/wordpress/* "$WEB/"
fi

echo "== 4. wp-config.php (conexión a RDS) =="
if [ ! -f "$WEB/wp-config.php" ]; then
  SALTS="$(curl -fsSL https://api.wordpress.org/secret-key/1.1/salt/)"
  export DB_HOST DB_NAME DB_USER DB_PASS SALTS
  # Se edita con PHP para que claves con caracteres especiales no rompan el archivo.
  php <<'PHP'
<?php
$f = '/var/www/html/wp-config-sample.php';
$c = file_get_contents( $f );
$v = fn( $x ) => var_export( getenv( $x ), true ); // valor entre comillas y escapado
$c = preg_replace( "/define\( *'DB_NAME'.*\n/", "define( 'DB_NAME', {$v('DB_NAME')} );\n", $c );
$c = preg_replace( "/define\( *'DB_USER'.*\n/", "define( 'DB_USER', {$v('DB_USER')} );\n", $c );
$c = preg_replace( "/define\( *'DB_PASSWORD'.*\n/", "define( 'DB_PASSWORD', {$v('DB_PASS')} );\n", $c );
$c = preg_replace( "/define\( *'DB_HOST'.*\n/", "define( 'DB_HOST', {$v('DB_HOST')} );\n", $c );
// Claves de seguridad únicas
$c = preg_replace( "/define\( *'(AUTH|SECURE_AUTH|LOGGED_IN|NONCE)_(KEY|SALT)'.*\n/", '', $c );
$c = str_replace( '/**#@-*/', getenv( 'SALTS' ) . "\n/**#@-*/", $c );
// Detrás del balanceador: respetar HTTPS si el ALB lo termina
$extra = "if ( isset( \$_SERVER['HTTP_X_FORWARDED_PROTO'] ) && 'https' === \$_SERVER['HTTP_X_FORWARDED_PROTO'] ) {\n\t\$_SERVER['HTTPS'] = 'on';\n}\ndefine( 'FS_METHOD', 'direct' );\n// RDS MySQL 8.4 puede exigir conexiones cifradas: WordPress se conecta a la BD por SSL.\ndefine( 'MYSQL_CLIENT_FLAGS', MYSQLI_CLIENT_SSL );\n\n";
$c = str_replace( "/* That's all, stop editing!", $extra . "/* That's all, stop editing!", $c );
file_put_contents( '/var/www/html/wp-config.php', $c );
PHP
  chmod 640 "$WEB/wp-config.php"
fi

echo "== 5. Tema ByteMarket =="
unzip -oq "$AQUI/bytemarket-tema.zip" -d "$WEB/wp-content/themes/"

echo "== 6. Apache: enlaces permanentes y página de salud para el balanceador =="
a2enmod rewrite >/dev/null
cat > /etc/apache2/conf-available/bytemarket.conf <<'CONF'
<Directory /var/www/html>
    AllowOverride All
</Directory>
ServerTokens Prod
ServerSignature Off
CONF
a2enconf bytemarket >/dev/null
cat > "$WEB/.htaccess" <<'HT'
# BEGIN WordPress
<IfModule mod_rewrite.c>
RewriteEngine On
RewriteBase /
RewriteRule ^index\.php$ - [L]
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule . /index.php [L]
</IfModule>
# END WordPress
HT
echo "ok" > "$WEB/salud.html"   # el Target Group del ALB revisa esta ruta
chown -R www-data:www-data "$WEB"
systemctl enable apache2
systemctl restart apache2

echo "== 7. Instalar el sitio en la BD (solo si aún no existe) =="
if [ ! -x /usr/local/bin/wp ]; then
  curl -fsSL -o /usr/local/bin/wp https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar
  chmod +x /usr/local/bin/wp
fi
WP="sudo -u www-data /usr/local/bin/wp --path=$WEB"
if $WP core is-installed 2>/dev/null; then
  echo "La BD ya tiene el sitio instalado (otra VM lo hizo). Esta VM solo sirve las páginas."
else
  : "${SITE_URL:?Falta SITE_URL (ej. http://DNS-del-balanceador o http://IP-de-la-VM)}"
  : "${WP_ADMIN_PASS:?Falta WP_ADMIN_PASS (clave del administrador de WordPress)}"
  $WP core install --url="$SITE_URL" --title="ByteMarket Perú" --admin_user="${WP_ADMIN_USER:-admin}" \
    --admin_password="$WP_ADMIN_PASS" --admin_email="${WP_ADMIN_EMAIL:-admin@bytemarket.pe}" --skip-email
  $WP language core install es_PE --activate || true
  php "$AQUI/bytemarket-contenido.php" "$WEB"
  chown -R www-data:www-data "$WEB"
fi

echo "== 8. Blindaje y tema v2 =="
bash "$AQUI/actualizar-servidor.sh"

echo
echo "Listo. Prueba en el navegador: http://$(curl -s -m 2 https://checkip.amazonaws.com || echo IP-DE-LA-VM)/estado/"
