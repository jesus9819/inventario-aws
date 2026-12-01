#!/bin/bash
# EC2 user data (Ubuntu) - instala Apache + PHP y despliega la app de inventario.
# Se pega en "Detalles avanzados > Datos de usuario" al lanzar php-server-1, 2 y 3.
# Antes de usarlo, reemplazar CAMBIA_ESTA_CLAVE por la clave real del usuario
# inventario_app (la clave real NUNCA se sube al repositorio).
set -euo pipefail
exec > /var/log/user-data.log 2>&1

REPO_URL="https://github.com/jesus9819/inventario-aws.git"
VERSION="v1.1"
DB_HOST="172.31.15.170"        # IP privada de mysql-server
DB_PASS="CAMBIA_ESTA_CLAVE"

export DEBIAN_FRONTEND=noninteractive
apt-get update -y
apt-get install -y apache2 php libapache2-mod-php php-mysql php-mbstring git
apt-get install -y mysql-client || true

# Iniciar Apache y habilitarlo al arranque
systemctl enable --now apache2

# Despliegue del código (misma versión en los 3 servidores)
rm -rf /opt/inventario
git clone --branch "$VERSION" --depth 1 "$REPO_URL" /opt/inventario
rm -f /var/www/html/index.html
cp -r /opt/inventario/app/* /var/www/html/
chown -R www-data:www-data /var/www/html

# Credenciales como variables de entorno de Apache (fuera del repositorio y del webroot)
cat > /etc/apache2/conf-available/inventario-env.conf <<CONF
SetEnv DB_HOST "${DB_HOST}"
SetEnv DB_PORT "3306"
SetEnv DB_NAME "inventario_db"
SetEnv DB_USER "inventario_app"
SetEnv DB_PASS "${DB_PASS}"
CONF
chmod 600 /etc/apache2/conf-available/inventario-env.conf
a2enconf inventario-env
systemctl restart apache2
echo "Despliegue terminado"
