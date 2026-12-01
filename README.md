# Inventario de Productos — AWS EC2 + MySQL + Application Load Balancer

Proyecto final AWS — Universidad Autónoma del Caribe.

Aplicación PHP (CRUD de productos) desplegada en 3 instancias EC2 detrás de un
Application Load Balancer, usando una base MySQL compartida en una cuarta instancia.
Cada página muestra qué servidor PHP atendió la solicitud (nombre, hostname, IP
privada, ID de instancia y zona).

## Funcionalidades
- CRUD de productos: ver, registrar, editar y eliminar (con confirmación).
- Código `P-001`, `P-002`… generado a partir del ID de MySQL (no se repite entre servidores).
- Categoría con lista desplegable de las existentes o valor nuevo escrito a mano.
- Buscador por código, nombre o categoría y aviso de stock bajo (< 10 unidades).
- Cada página muestra el servidor que atendió la solicitud y quién creó/modificó cada producto.

## Arquitectura
- `mysql-server` (us-east-2a, grupo `mysql-sg`): MySQL 8, base `inventario_db`.
- `php-server-1/2/3` (us-east-2a/2b/2c, grupo `php-sg`): Apache + PHP + esta app.
- `alb-inventario` (grupo `alb-sg`): listener HTTP:80 → target group `tg-inventario`
  (health check `/health.php`).
- Reglas: `alb-sg` 80 desde Internet · `php-sg` 80 solo desde `alb-sg`, 22 desde mi IP ·
  `mysql-sg` 3306 solo desde `php-sg`, 22 desde mi IP.

## Despliegue
1. Crear los tres security groups con las reglas anteriores (región us-east-2).
2. Lanzar `mysql-server` (Ubuntu), instalar MySQL:
   `sudo apt install -y mysql-server`, configurar `bind-address = 0.0.0.0`
   y ejecutar `sql/inventario.sql` con una clave propia.
3. Editar `scripts/user-data.sh` (REPO_URL, DB_HOST = IP privada de MySQL, DB_PASS)
   y lanzar `php-server-1/2/3` con ese user data, IMDSv2 y
   "Permitir etiquetas en metadatos" activado.
4. Crear el target group `tg-inventario` (HTTP:80, health check `/health.php`)
   y registrar las 3 instancias.
5. Crear el ALB `alb-inventario` (internet-facing, `alb-sg`, listener HTTP:80 → tg-inventario).
6. Abrir `http://<DNS del ALB>/`.

## Estructura
- `app/` código PHP. `componentes.php` reúne los componentes visuales reutilizables
  (cabecera, menú, identidad del servidor, alertas, tarjetas, campos de formulario);
  `lib.php` la conexión, validación y utilidades; `config.php` lee las credenciales de variables de entorno
  de Apache (`/etc/apache2/conf-available/inventario-env.conf`, fuera del repositorio).
- `sql/` script de base de datos.
- `scripts/` user data de instalación automática.

## Actualizar la versión en los 3 servidores
Crear un tag nuevo (p. ej. `v1.2`) y en cada servidor PHP ejecutar:
`sudo rm -rf /opt/inventario && sudo git clone --branch v1.2 --depth 1 https://github.com/jesus9819/inventario-aws.git /opt/inventario && sudo cp -r /opt/inventario/app/* /var/www/html/ && sudo chown -R www-data:www-data /var/www/html`

## Seguridad
- Consultas con PDO y prepared statements (sin inyección SQL).
- El usuario `inventario_app` solo tiene SELECT/INSERT/UPDATE/DELETE sobre `inventario_db`.
- No se incluyen contraseñas, archivos .pem ni credenciales AWS en el repositorio.
