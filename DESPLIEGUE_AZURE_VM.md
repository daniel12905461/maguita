# Despliegue en VM de Azure — Caserita

Guía para publicar la API (Laravel 12 + Passport) y la web (Flutter Web) en una sola VM Ubuntu.

## Arquitectura

- **Nginx :80** como único punto de entrada.
  - `/`        → Flutter Web (archivos estáticos).
  - `/api/*`   → Laravel vía PHP-FPM (`public/index.php`).
  - `/storage/`→ archivos públicos de Laravel (imágenes de productos).
- **PHP 8.3 + PHP-FPM**, **MySQL local** en la misma VM.
- Todo por el mismo origen (IP:80), por lo que **no hace falta CORS**.

```
/var/www/maguita/
├── repo/
│   ├── canasta_familiar_api/   (Laravel)
│   └── canasta_familiar_app/   (fuente Flutter)
└── repo/web/                   (salida de `flutter build web`)
```

## Variables a reemplazar
- `IP_PUBLICA` → IP pública de la VM en Azure.
- `<TU_REPO_GIT>` → URL del repositorio.
- `USUARIO` → usuario SSH de la VM (p. ej. `azureuser`).
- `CLAVE_DB` → contraseña fuerte para el usuario MySQL.

---

## 0. Abrir puertos en Azure (NSG)
Portal → VM → *Networking* → *Add inbound port rule*: permitir **22 (SSH)** y **80 (HTTP)**.

```bash
sudo ufw allow OpenSSH && sudo ufw allow 'Nginx Full' && sudo ufw --force enable
```

> El NSG de Azure y `ufw` son firewalls independientes: abre los puertos en **ambos**.

## 1. Instalar el stack
```bash
sudo apt update && sudo apt upgrade -y
sudo apt install -y nginx mysql-server git unzip curl software-properties-common
sudo add-apt-repository ppa:ondrej/php -y && sudo apt update
sudo apt install -y php8.3-fpm php8.3-cli php8.3-mysql php8.3-mbstring \
  php8.3-xml php8.3-bcmath php8.3-curl php8.3-zip php8.3-gd php8.3-fileinfo
curl -sS https://getcomposer.org/installer | php && sudo mv composer.phar /usr/local/bin/composer
```

Verifica el socket de PHP-FPM: `ls /run/php/` (debe existir `php8.3-fpm.sock`).

## 2. Crear base de datos MySQL
```bash
sudo mysql
```
```sql
CREATE DATABASE caserita CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'caserita'@'localhost' IDENTIFIED BY 'CLAVE_DB';
GRANT ALL PRIVILEGES ON caserita.* TO 'caserita'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

## 3. Subir el código
```bash
sudo mkdir -p /var/www/maguita
sudo chown -R $USER:www-data /var/www/maguita
git clone <TU_REPO_GIT> /var/www/maguita/repo
```

## 4. Configurar Laravel
```bash
cd /var/www/maguita/repo/canasta_familiar_api
composer install --optimize-autoloader
cp .env.example .env
nano .env
```
Ajustar en `.env`:
```ini
APP_ENV=production
APP_DEBUG=false
APP_URL=http://IP_PUBLICA
DB_DATABASE=caserita
DB_USERNAME=caserita
DB_PASSWORD=CLAVE_DB
```
Luego:
```bash
php artisan key:generate
php artisan optimize:clear
php artisan migrate --force
php artisan passport:install --force
php artisan db:seed --force
php artisan storage:link
php artisan config:cache
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R ug+rwX storage bootstrap/cache
```

> `db:seed` crea roles, el cliente Passport `caserita` y usuarios demo
> (`admin@caserita.com` / `password`). **Cambiar esas contraseñas.**

## 5. Compilar Flutter Web (en local)
La URL de la API se incrusta en el build:
```bash
cd canasta_familiar_app
flutter build web --release --dart-define=API_BASE_URL=http://IP_PUBLICA/api
rsync -avz --delete build/web/ USUARIO@IP_PUBLICA:/var/www/maguita/repo/web/
```
> Si cambias la IP o el dominio, vuelve a compilar.

## 6. Configurar Nginx
```bash
sudo tee /etc/nginx/sites-available/maguita >/dev/null <<'EOF'
server {
    listen 80 default_server;
    listen [::]:80 default_server;
    server_name _;

    root /var/www/maguita/repo/web;
    index index.html;
    client_max_body_size 25M;

    # API Laravel -> siempre a public/index.php
    location ^~ /api {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME /var/www/maguita/repo/canasta_familiar_api/public/index.php;
        fastcgi_param SCRIPT_NAME     /index.php;
        fastcgi_param DOCUMENT_ROOT   /var/www/maguita/repo/canasta_familiar_api/public;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    }

    # Archivos públicos de Laravel
    location ^~ /storage/ {
        alias /var/www/maguita/repo/canasta_familiar_api/storage/app/public/;
        try_files $uri =404;
    }

    # Flutter Web (SPA)
    location / {
        try_files $uri $uri/ /index.html;
    }

    location ~ /\.(?!well-known) { deny all; }
}
EOF

sudo ln -sf /etc/nginx/sites-available/maguita /etc/nginx/sites-enabled/maguita
sudo rm -f /etc/nginx/sites-enabled/default
sudo nginx -t && sudo systemctl reload nginx
```

## 7. Verificar
```bash
curl -I http://IP_PUBLICA/
curl -s -X POST http://IP_PUBLICA/api/iniciar-sesion \
  -H 'Content-Type: application/json' -H 'Accept: application/json' \
  -d '{"correo":"admin@caserita.com","contrasena":"password"}'
```
Si el POST devuelve `token`, la API funciona. Abrir `http://IP_PUBLICA` para la web.

---

## Solución de problemas

### `There are no commands defined in the "passport" namespace`
Causa: el `PassportServiceProvider` no está cargado en la VM.
```bash
cd /var/www/maguita/repo/canasta_familiar_api
composer show laravel/passport
ls vendor/laravel/passport >/dev/null 2>&1 && echo "PASSPORT OK" || echo "PASSPORT FALTA"
grep -n passport bootstrap/cache/packages.php
```
- Falta en `vendor/` → `composer install --optimize-autoloader`.
- Existe pero no aparece en `packages.php` → `composer dump-autoload -o && php artisan package:discover`.
- `bootstrap/cache` no escribible → `sudo chown -R $USER:www-data bootstrap/cache`.
- Luego reintentar: `php artisan optimize:clear && php artisan passport:install --force`.

### Las imágenes (`/storage/...`) dan 404
Verifica `php artisan storage:link` y que el `alias` de Nginx apunte a `storage/app/public/`.

### Error 502 Bad Gateway
Socket de PHP-FPM incorrecto. Confirma con `ls /run/php/` y ajusta `fastcgi_pass`.

---

## Actualizar el despliegue
```bash
cd /var/www/maguita/repo
git pull
cd canasta_familiar_api
composer install --optimize-autoloader
php artisan migrate --force
php artisan config:cache
sudo chown -R www-data:www-data storage bootstrap/cache
# y volver a subir build/web si cambió el frontend
```

## Pendientes de seguridad
- Cambiar contraseñas de los usuarios sembrados.
- Migrar a **HTTPS** cuando haya dominio: `certbot`, `listen 443 ssl`, actualizar
  `APP_URL` y recompilar Flutter con `https://DOMINIO/api`.
- `APP_DEBUG=false` en producción (ya incluido).
