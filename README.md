# ByteMarket Perú: sitio web tolerante a fallos (TB2)

Trabajo final del curso 1ASI0758 Arquitectura de Computadoras y Sistemas Operativos (UPC, 2026-20).
Tienda online ficticia de tecnología hecha con WordPress, desplegada en AWS con balanceador de carga,
Auto Scaling en dos zonas de disponibilidad y base de datos externa en Amazon RDS for MySQL.

## Archivos

| Archivo | Para qué sirve |
|---|---|
| `bytemarket-tema.zip` | Tema propio de WordPress (plantillas PHP, estilos, fuente y JavaScript). |
| `bytemarket-contenido.php` | Carga en la base de datos las categorías, los 14 productos y las páginas. Se ejecuta una sola vez por sitio. |
| `instalar-servidor-web.sh` | Instala Apache, PHP, WordPress y el tema en Ubuntu Server 24.04 y lo conecta a RDS. |

## Instalación en una VM EC2 (Ubuntu 24.04)

```bash
git clone https://github.com/jzzzph/bytemarket-tb2.git
cd bytemarket-tb2
export DB_HOST="endpoint-de-rds"
export DB_USER="wpadmin"
export DB_PASS="clave-de-rds"
export SITE_URL="http://IP-o-DNS-del-balanceador"
export WP_ADMIN_PASS="clave-para-wp-admin"
sudo -E bash instalar-servidor-web.sh
```

Luego abrir `http://IP-de-la-VM/estado/`: debe mostrar la base de datos como "Conectada".

## Páginas útiles para la demostración

- `/estado/`: muestra qué instancia EC2 y qué zona atendió la visita, y si la base de datos responde.
- `/salud.html`: página mínima que usa el balanceador para el health check.
- `/contacto/`: el formulario guarda las consultas en la base de datos externa.

Nunca subir a este repositorio claves, `wp-config.php` ni archivos `.pem` o `.ppk`.
