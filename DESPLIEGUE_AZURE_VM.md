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
/home/azureuser/maguita/
├── canasta_familiar_api/   (Laravel)
├── canasta_familiar_app/   (fuente Flutter)
└── web/                    (salida de `flutter build web`)
```

## Variables a reemplazar
- `IP_PUBLICA` → IP pública de la VM en Azure (**`68.211.178.7`**).
- `DOMINIO` → dominio comprado (ej. `caserita.app`). Reemplázalo en Nginx, `.env` y al compilar Flutter.
- `<TU_REPO_GIT>` → URL del repositorio.
- `azureuser` → usuario SSH de la VM (ajústalo si es otro).
- `CLAVE_DB` → contraseña fuerte para el usuario MySQL.

> **Rutas:** esta guía usa `/home/azureuser/maguita`. Si prefieres servir desde
> `/var/www/maguita/repo`, reemplaza esa ruta en **todos** los comandos y en Nginx.
> Servir desde `/var/www` es lo más recomendado por permisos/seguridad.
>
> **Paso 5:** ya usa los comandos reales de este equipo (ruta absoluta del proyecto
> en la Mac e IP `68.211.178.7`); el resto de secciones dejan `IP_PUBLICA` como
> marcador para que reutilices la guía con otra IP/dominio.

---

## 0. Abrir puertos en Azure (NSG)
Portal → VM → *Networking* → *Add inbound port rule*: permitir **22 (SSH)**, **80 (HTTP)** y **443 (HTTPS)**.

### Paso 2 detallado: abrir HTTPS (443)

#### En Azure Portal (NSG)
1. Entra a [portal.azure.com](https://portal.azure.com) → **Máquinas virtuales** → selecciona tu VM.
2. Menú izquierdo: **Redes** / **Networking** → clic en **Agregar regla de puerto de entrada** (*Add inbound port rule*).
3. Completa:
   - **Origen (Source):** `Any`
   - **Intervalos de puertos de origen:** `*`
   - **Destino (Destination):** `Any`
   - **Servicio (Service):** `HTTPS` (rellena el puerto 443) *(o en puertos de destino pon `443`)*
   - **Protocolo:** `TCP`
   - **Acción:** `Allow` / `Permitir`
   - **Prioridad:** la que sugiera (ej. `310`), debe ser única y menor que reglas de denegación
   - **Nombre:** `Allow-HTTPS-443`
4. Clic en **Agregar/Save**.

> Nota: si en *Redes* ves un NSG asociado a la NIC y otro a la subred, agrega la regla en el NSG que tenga las reglas efectivas (normalmente el de la NIC).

#### En la VM (ufw)
Conéctate por SSH a la VM y ejecuta:
```bash
sudo ufw allow OpenSSH && sudo ufw allow 'Nginx Full' && sudo ufw --force enable
sudo ufw status
```
Debe aparecer `80` y `443` (`Nginx Full`) como `ALLOW`.

#### Verificación
- Azure: en *Redes* debe verse la regla `Allow-HTTPS-443` permitida.
- VM: `sudo ufw status numbered`
- Nginx escuchará en 443 recién después de instalar el certificado (sección 7.1); abrir el puerto ahora evita bloqueos cuando se active SSL.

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

Verifica PHP y el socket de PHP-FPM:
```bash
php -v
php -m | grep -i '^openssl$'   # Passport necesita openssl (normalmente ya viene)
# Extensiones que Laravel/Passport necesitan (deben aparecer todas):
php -m | grep -iE '^(openssl|pdo_mysql|mbstring|xml|ctype|json|bcmath|fileinfo|tokenizer|curl)$'
ls /run/php/                   # debe existir php8.3-fpm.sock
```
> Si falta alguna extensión, instala su paquete: `sudo apt install php8.3-<ext>`.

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
git clone <TU_REPO_GIT> /home/azureuser/maguita

# OBLIGATORIO: en Ubuntu el home suele ser 750 y www-data (Nginx/PHP-FPM) no
# puede ni entrar. Sin esto: /api da "File not found." y el frontend da 500.
chmod o+x /home/azureuser
```
> Verifica con `namei -l /home/azureuser/maguita` que `azureuser` permita entrar a
> "others" (`drwxr-x--x`). Ese `x` es imprescindible para que Nginx/PHP-FPM lean
> los archivos dentro de `/home`.

## 4. Configurar Laravel
```bash
cd /home/azureuser/maguita/canasta_familiar_api

# Permisos para poder correr composer/artisan como tu usuario
sudo chown -R "$USER":www-data storage bootstrap/cache
sudo chmod -R ug+rwX storage bootstrap/cache

COMPOSER_MEMORY_LIMIT=-1 composer install --optimize-autoloader
cp .env.example .env
nano .env
```
Ajustar en `.env` (el resto de valores ya vienen en `.env.example`):
```ini
APP_NAME=caserita
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=http://IP_PUBLICA
APP_LOCALE=es
APP_FALLBACK_LOCALE=es

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=caserita
DB_USERNAME=caserita
DB_PASSWORD=CLAVE_DB

LOG_LEVEL=warning
```
> `APP_KEY` se genera con el `key:generate` de abajo. Protege el archivo:
> `chmod 600 .env` (contiene credenciales).

Luego:
```bash
php artisan key:generate
php artisan optimize:clear
php artisan migrate --force
php artisan passport:keys --force
php artisan db:seed --force
php artisan storage:link
php artisan config:cache
sudo chown -R www-data:www-data storage bootstrap/cache
```

> **Importante:** `passport:keys` + `db:seed` **son el reemplazo de
> `passport:install`**. En este proyecto **no se debe usar `passport:install`**.

#### ¿Por qué NO usar `passport:install`?
En tu versión de Passport, `passport:install` ejecuta internamente:

1. `passport:keys` → genera las llaves de cifrado.
2. `vendor:publish --tag=passport-config` → publica el config.
3. `vendor:publish --tag=passport-migrations` → **vuelve a publicar las migraciones OAuth**.

El paso 3 es el problema: como las migraciones OAuth **ya están en el proyecto**
(`2026_11_29_...`), las publica otra vez con una fecha nueva (`AAAA_MM_DD_...`).
Al migrar, la primera copia crea las tablas y la segunda choca con
`Table '...' already exists`. `passport:install` **no tiene opción para omitir**
esa republicación.

Por eso se usan sus equivalentes, sin el paso problemático:
- `php artisan passport:keys --force`  ≡ paso 1 de `passport:install`.
- `php artisan db:seed --force`        ≡ crea el cliente personal (lo que haría
  `passport:client --personal`, pero desde `DatabaseSeeder`, con el nombre `caserita`).

`db:seed` además crea roles y usuarios demo (`admin@caserita.com` / `password`)
— **cambiar esas contraseñas**.

#### Límites de subida de PHP (imágenes de productos)
Nginx permite 25 MB (`client_max_body_size`), pero **PHP por defecto limita a 2 MB**
(`upload_max_filesize`), lo que hace fallar la subida de imágenes. Ajusta PHP-FPM
y CLI para que coincidan:
```bash
sudo tee /etc/php/8.3/fpm/conf.d/99-caserita.ini >/dev/null <<'EOF'
upload_max_filesize = 25M
post_max_size = 25M
memory_limit = 256M
EOF
sudo cp /etc/php/8.3/fpm/conf.d/99-caserita.ini /etc/php/8.3/cli/conf.d/99-caserita.ini
sudo systemctl restart php8.3-fpm
php -i | grep -E 'upload_max_filesize|post_max_size'   # verifica los valores
```
> Debe coincidir con `client_max_body_size 25M` del paso 7 (Nginx).

## 5. Compilar Flutter Web en local y subirlo a la VM
El build se hace **en tu máquina**, no en la VM: así no necesitas instalar el SDK
de Flutter en el servidor y evitas consumir sus recursos. La URL de la API se
incrusta en el build (con `--dart-define`), por lo que se compila apuntando a la
IP/dominio públicos antes de subir.

Requisitos en tu máquina: Flutter (`flutter --version`) y `rsync`. Si es la
primera vez que compilas para web, habilítalo con `flutter config --enable-web`.

```bash
# 1) Compilar para producción (API en la VM)
cd "/Users/danieldelgado/Documents/Pukara Soft/maguita/canasta_familiar_app"
flutter build web --release --dart-define=API_BASE_URL=http://68.211.178.7/api

# 2) Crear destino en la VM (solo la primera vez)
ssh azureuser@68.211.178.7 "mkdir -p /home/azureuser/maguita/web"

# 3) Subir el build (--delete borra archivos viejos del destino)
rsync -avz --delete build/web/ azureuser@68.211.178.7:/home/azureuser/maguita/web/

# 4) Verificar
curl -I http://68.211.178.7/
```

> - La ruta absoluta `/Users/danieldelgado/...` y la IP `68.211.178.7` son de este
>   equipo; ajústalas si cambian (otra máquina, otra IP o un dominio).
> - Si cambias la IP o el dominio, **vuelve a compilar** (la URL quedó incrustada).
> - Debe quedar `/home/azureuser/maguita/web/index.html`; si falta, la raíz da
>   **500** (bucle de `try_files`).
> - El usuario `www-data` (Nginx) debe poder atravesar tu home; si da **403/500**:
>   `sudo chmod o+x /home/azureuser`.
> - Solo se sube HTML/JS/asset estáticos; tras subir **no** hace falta reiniciar
>   Nginx, basta recargar el navegador.
> - Las imágenes/subidas se sirven por `/storage` desde la API (ver Nginx).
> - Para probar un build de release contra el backend local:
>   `flutter build web --release --dart-define=API_BASE_URL=http://localhost:8000/api`.

## 6. Compilar la app Android (APK/AAB)
La app Android se compila también **en local** (no en la VM) y se instala
directamente en el celular o se publica en Google Play. El `AndroidManifest.xml`
ya incluye `INTERNET` y `android:usesCleartextTraffic="true"`, así que funciona
con la API por `http://` (sin HTTPS). Si no ves esas líneas, agrégalas en
`android/app/src/main/AndroidManifest.xml`.

Requisitos en tu máquina: Android SDK + JDK. Verifica con:
```bash
flutter doctor -v   # debe mostrar "Android toolchain" en verde
```

```bash
# 1) Compilar APK release apuntando a la API de la VM
cd "/Users/danieldelgado/Documents/Pukara Soft/maguita/canasta_familiar_app"
flutter pub get
flutter build apk --release --dart-define=API_BASE_URL=http://68.211.178.7/api
# Salida: build/app/outputs/flutter-apk/app-release.apk

# 2) (Opcional) APKs por arquitectura, más livianos
flutter build apk --release --split-per-abi \
  --dart-define=API_BASE_URL=http://68.211.178.7/api
# Salida: app-armeabi-v7a-release.apk, app-arm64-v8a-release.apk, app-x86_64-release.apk

# 3) (Opcional) App Bundle para Google Play
flutter build appbundle --release \
  --dart-define=API_BASE_URL=http://68.211.178.7/api
# Salida: build/app/outputs/bundle/release/app-release.aab

# 4) Instalar en un dispositivo conectado por USB
adb install -r build/app/outputs/flutter-apk/app-release.apk

# 5) O correr directo en el dispositivo
flutter run --release --dart-define=API_BASE_URL=http://68.211.178.7/api
```

> - Para el **emulador Android** contra el backend local usa `10.0.2.2` (no
>   `localhost`): `flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api`.
> - La IP queda **incrustada** en el APK: si cambia, vuelve a compilar.
> - El `build.gradle.kts` firma el release con las **claves debug**: sirve para
>   probar/instalar, pero para Play Store configura un keystore de release
>   (`signingConfigs` + `key.properties`).
> - El APK es independiente del build web: subir la web (paso 5) no afecta a la app.

## 7. Configurar Nginx
```bash
sudo tee /etc/nginx/sites-available/maguita >/dev/null <<'EOF'
server {
    listen 80 default_server;
    listen [::]:80 default_server;
    server_name DOMINIO www.DOMINIO;

    root /home/azureuser/maguita/web;
    index index.html;
    client_max_body_size 25M;

    # API Laravel -> siempre a public/index.php
    location ^~ /api {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME /home/azureuser/maguita/canasta_familiar_api/public/index.php;
        fastcgi_param SCRIPT_NAME     /index.php;
        fastcgi_param DOCUMENT_ROOT   /home/azureuser/maguita/canasta_familiar_api/public;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    }

    # Archivos públicos de Laravel
    location ^~ /storage/ {
        alias /home/azureuser/maguita/canasta_familiar_api/storage/app/public/;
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

## 7.1 Dominio y HTTPS (Cloudflare)

### 1) DNS en Cloudflare
En Cloudflare → **DNS → Records** crea:
- `A`  **Name:** `@`  **IPv4:** `IP_PUBLICA`  **Proxy:** `DNS only` (gris) mientras emites el certificado.
- `CNAME` **Name:** `www` **Target:** `DOMINIO` **Proxy:** `DNS only` (gris).

Verifica propagación:
```bash
dig +short DOMINIO
curl -I http://DOMINIO
```

### 2) Ajustar Laravel al dominio (en la VM)
En `canasta_familiar_api/.env`:
```ini
APP_URL=https://DOMINIO
```
Luego:
```bash
cd /home/azureuser/maguita/canasta_familiar_api
php artisan config:clear && php artisan cache:clear && php artisan config:cache
```

### 3) Emitir SSL con Let's Encrypt
Instala certbot y genera el certificado (Nginx debe responder por puerto 80 con `server_name DOMINIO`):
```bash
sudo apt install -y certbot python3-certbot-nginx
sudo certbot --nginx -d DOMINIO -d www.DOMINIO
sudo nginx -t && sudo systemctl reload nginx
```
Certbot configurará `listen 443 ssl` y la redirección HTTP→HTTPS.

Notas importantes:
- Usa el **dominio real/FQDN** (ej. `caserita.com`), no solo `caserita`. Si no incluye un punto, Let's Encrypt falla con `Domain name needs at least one dot`.
- Antes de ejecutar certbot, confirma que el dominio apunta a la VM: `dig +short DOMINIO` debe devolver `IP_PUBLICA`.
- El correo que pide certbot es para avisos de renovación/seguridad.
- Si aparece `UnexpectedValueException ... storage/logs/laravel.log ... Permission denied` al correr comandos artisan, corrige permisos y reintenta:
  ```bash
  cd /home/azureuser/maguita/canasta_familiar_api
  sudo chown -R $USER:www-data storage bootstrap/cache
  sudo chmod -R ug+rwX storage bootstrap/cache
  ```

### 4) Recompilar Flutter con el dominio (en tu Mac)
La URL de API queda incrustada en el build web, por eso hay que recompilar:
```bash
cd "/Users/danieldelgado/Documents/Pukara Soft/maguita/canasta_familiar_app"
flutter clean && flutter pub get
flutter build web --release --dart-define=API_BASE_URL=https://DOMINIO/api
scp -r build/web/* azureuser@IP_PUBLICA:/home/azureuser/maguita/web/
```

### 5) (Opcional) Activar proxy naranja de Cloudflare
Cuando HTTPS funcione en origen:
- En Cloudflare activa el proxy (naranja) en los registros.
- En **SSL/TLS** selecciona **Full (strict)**.
- Renueva certificado automáticamente: `sudo systemctl status certbot.timer`.

## 8. Verificar
```bash
curl -I http://IP_PUBLICA/    # esperado: HTTP/1.1 200 OK (o redirección a HTTPS si ya hay certbot)
curl -I https://DOMINIO/      # esperado: HTTP/2 200
curl -s -X POST https://DOMINIO/api/iniciar-sesion \
  -H 'Content-Type: application/json' -H 'Accept: application/json' \
  -d '{"correo":"admin@caserita.com","contrasena":"password"}'
```
- `/` debe responder **200** (sirve el `index.html` de Flutter).
- El POST debe devolver un JSON con `"token"`.
- Si `/` da **500** → falta `index.html` o `www-data` no puede leer (ver Troubleshooting).
- Si `/api` da **`File not found.`** → PHP-FPM no puede leer `public/index.php` (permisos).

Abrir `https://DOMINIO` para la web.

---

## Solución de problemas

### Ver los logs
Antes de diagnosticar, revisa los logs reales:
```bash
sudo tail -f /var/log/nginx/error.log          # errores de Nginx (permisos, rewrites)
sudo tail -f /var/log/nginx/access.log         # peticiones recibidas
sudo journalctl -u php8.3-fpm -f               # PHP-FPM (caídas, errores)
sudo tail -f /home/azureuser/maguita/canasta_familiar_api/storage/logs/laravel.log
```

### `There are no commands defined in the "passport" namespace`
Causa: el `PassportServiceProvider` no está cargado en la VM.
```bash
cd /home/azureuser/maguita/canasta_familiar_api
composer show laravel/passport
ls vendor/laravel/passport >/dev/null 2>&1 && echo "PASSPORT OK" || echo "PASSPORT FALTA"
grep -n passport bootstrap/cache/packages.php
```
- Falta en `vendor/` → `composer install --optimize-autoloader`.
- Existe pero no aparece en `packages.php` → `composer dump-autoload -o && php artisan package:discover`.
- `bootstrap/cache` no escribible → `sudo chown -R "$USER":www-data bootstrap/cache`.
- Luego reintentar: `php artisan optimize:clear && php artisan passport:keys --force`.

### `Class "Laravel\Passport\Passport" not found`
Causa: el paquete no está en `vendor/` (composer install incompleto) o el
`composer.lock` commiteado está desactualizado y no incluye `laravel/passport`.
```bash
cd /home/azureuser/maguita/canasta_familiar_api
grep passport composer.json
COMPOSER_MEMORY_LIMIT=-1 composer install --optimize-autoloader
# si el lock está viejo: composer update laravel/passport --with-dependencies
ls vendor/laravel/passport
```

### `Table '...' already exists` al migrar
Migración parcial previa (MySQL no hace transaccional el DDL). En un despliegue
nuevo, rehaz la base:
```bash
php artisan migrate:fresh --seed --force
```

### `Table 'oauth_auth_codes' already exists` (migraciones OAuth duplicadas)
Causa: se ejecutó `passport:install`, que publicó las migraciones OAuth otra vez
con una fecha nueva (`AAAA_MM_DD_HHMMSS_create_oauth_*.php`), duplicando las
originales (`2026_11_29_151955..151959`). Por eso `migrate` crea las tablas con
el primer set y falla al repetirlas con el segundo.
```bash
cd /home/azureuser/maguita/canasta_familiar_api

# 1) Ver las duplicadas (las de fecha nueva; ajusta la fecha si es otra)
ls -1 database/migrations | grep create_oauth

# 2) Borrar SOLO las duplicadas creadas por passport:install
rm -f database/migrations/2026_12_06_*_create_oauth_*.php

# 3) Confirmar que ya no queda ninguna de esa fecha
ls -1 database/migrations | grep 2026_12_06

# 4) Rehacer base + seed y regenerar llaves
php artisan migrate:fresh --seed --force
php artisan passport:keys --force
```
> El prefijo de fecha (`2026_12_06`) es el día en que corriste `passport:install`;
> ajústalo al que aparezca en tu `ls`. Las originales (`2026_11_29_...`) se conservan.

### `storage/logs/laravel.log could not be opened in append mode`
`storage` o `bootstrap/cache` no son escribibles por el usuario que corre Artisan.
```bash
sudo chown -R "$USER":www-data storage bootstrap/cache
sudo chmod -R ug+rwX storage bootstrap/cache
sudo touch storage/logs/laravel.log
sudo chown "$USER":www-data storage/logs/laravel.log
```

### Error 500 en `/` (rewrite or internal redirection cycle)
Causa: `try_files $uri $uri/ /index.html` entra en bucle porque **no existe
`index.html`** (no se subió `build/web`) o `www-data` no puede leerlo (permisos).
```bash
# ¿existe el build?
ls -la /home/azureuser/maguita/web/index.html
# ¿puede www-data entrar al home? (debe haber 'x' en "others")
namei -l /home/azureuser/maguita/web/index.html
sudo chmod o+x /home/azureuser
# si no existe el index.html: compilar y subir (paso 5)
```
Para confirmar, mira el log: `sudo tail -n 20 /var/log/nginx/error.log`
(busca `Permission denied` y `rewrite or internal redirection cycle`).

### `File not found.` en `/api/*`
Causa: Nginx sí llega a PHP-FPM, pero éste **no puede abrir `public/index.php`**
(ruta incorrecta o `www-data` sin acceso al home).
```bash
ls -l /home/azureuser/maguita/canasta_familiar_api/public/index.php
namei -l /home/azureuser/maguita/canasta_familiar_api/public/index.php
sudo -u www-data test -r /home/azureuser/maguita/canasta_familiar_api/public/index.php \
  && echo "OK: www-data lee" || echo "FALLA: revisar permisos del home"
sudo chmod o+x /home/azureuser
```
> Si `namei` muestra `/home/azureuser` como `drwxr-x---`, falta el `x` para
> "others"; con `sudo chmod o+x /home/azureuser` se resuelve. No necesitas
> `chmod -R 777`: los archivos ya suelen estar en `664` y carpetas en `775`.

### Las imágenes (`/storage/...`) dan 404
Verifica `php artisan storage:link` y que el `alias` de Nginx apunte a `storage/app/public/`.

### Error 502 Bad Gateway
Socket de PHP-FPM incorrecto. Confirma con `ls /run/php/` y ajusta `fastcgi_pass`.

---

## Actualizar el despliegue tras un `git push`

Flujo para actualizar la VM cuando subes cambios con `git push` desde tu máquina.
**No** vuelvas a correr `db:seed` ni `passport:install` en una actualización:
`db:seed` duplicaría datos demo y `passport:install` republica migraciones OAuth.

### En tu máquina (antes del `git push`)
- Si cambió `composer.json`, **commitea también `composer.lock`** (si no, la VM no
  instalará el paquete nuevo):
  ```bash
  cd canasta_familiar_api
  composer update <paquete> --with-dependencies   # o `composer update --lock`
  git add composer.json composer.lock && git commit -m "deps: actualizar ..."
  ```
- Si cambió el frontend, recompila y sube el build:
  ```bash
  cd "/Users/danieldelgado/Documents/Pukara Soft/maguita/canasta_familiar_app"
  flutter build web --release --dart-define=API_BASE_URL=http://68.211.178.7/api
  rsync -avz --delete build/web/ azureuser@68.211.178.7:/home/azureuser/maguita/web/
  ```
- `git push`.

### En la VM (después del `git push`)
```bash
cd /home/azureuser/maguita
git pull

cd canasta_familiar_api

# 1) Permisos para correr composer/artisan como tu usuario
sudo chown -R "$USER":www-data storage bootstrap/cache
sudo chmod -R ug+rwX storage bootstrap/cache

# 2) Dependencias PHP según el lock
COMPOSER_MEMORY_LIMIT=-1 composer install --optimize-autoloader --no-dev

# 3) Aplicar migraciones nuevas
php artisan migrate --force

# 4) Refrescar cachés
php artisan optimize:clear
php artisan config:cache
php artisan view:cache
#   Evita `route:cache`: routes/web.php usa una closure (fallaría).

# 5) Devolver storage/cache al usuario web
sudo chown -R www-data:www-data storage bootstrap/cache

# 6) Si cambiaste Nginx o PHP-FPM en este push:
sudo nginx -t && sudo systemctl reload nginx
sudo systemctl reload php8.3-fpm
```

Notas:
- Si `composer install` avisa que el lock está desactualizado o que falta un
  paquete, es que olvidaste commitear `composer.lock` (ver sección anterior).
- Alternativa si preferís no reasignar dueños: ejecuta los comandos como el
  usuario web con `sudo -u www-data php artisan ...`.
- `php artisan storage:link` solo hace falta la primera vez (o si borraste
  `public/storage`).
- `passport:keys --force` solo si rotas las llaves; **no** es parte del update normal.

---

## Pendientes de seguridad
- Cambiar contraseñas de los usuarios sembrados.
- `chmod 600 /home/azureuser/maguita/canasta_familiar_api/.env` (no debe ser
  legible por otros usuarios) y nunca commitear `.env`.
- Mantener **HTTPS** activo (certificado renovado) y `APP_URL`/build Flutter apuntando al dominio (`https://DOMINIO/api`).
- `APP_DEBUG=false` en producción (ya incluido).
- Considerar mover el proyecto fuera de `/home` (p. ej. `/var/www/maguita`) en
  lugar de habilitar `chmod o+x /home/azureuser`.

## Respaldos
Respaldo de la base de datos (programable con `cron`):
```bash
mysqldump -u caserita -p caserita > ~/respaldo_caserita_$(date +%F_%H%M).sql
```
También respalda `storage/app/public` (imágenes subidas) con:
```bash
tar -czf ~/respaldo_storage_$(date +%F_%H%M).tar.gz \
  /home/azureuser/maguita/canasta_familiar_api/storage/app/public
```
