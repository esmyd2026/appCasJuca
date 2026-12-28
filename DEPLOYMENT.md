# Despliegue en el servidor con Oracle

Guía para poner este backend a correr en el otro servidor (el que ya tiene
Laragon + PHP y la conexión Oracle funcionando vía archivo TNS). Está escrita
para ese caso concreto: una red local, sin salida a internet, con un único
servidor Windows + Laragon.

---

## 1. Antes de empezar: decisiones de red (léelo primero)

Esto es lo que más dolores de cabeza evita si se decide *antes* de instalar.

### 1.1. IP fija para el servidor: **192.168.1.82** (ya confirmada)

El servidor va a recibir conexiones de: el panel web (desde cualquier PC de la
red) y la app Flutter (desde los equipos Zebra). Ambos necesitan una
dirección estable.

**Qué pasa si la IP cambia:** nada se rompe del lado del servidor — Laravel,
MySQL y Oracle no dependen de la IP de red del servidor para hablar entre sí
(ver sección 1.3). Lo que sí se rompe es todo lo que *apunta* a esa IP desde
afuera:

- El navegador de los administradores (favoritos/accesos directos al panel).
- **La app Flutter ya compilada** — la URL del backend queda fija dentro del
  APK en el momento de compilarlo (`--dart-define=API_BASE_URL=...`). Si la IP
  cambia, cada Zebra con el APK viejo deja de conectar hasta que se les instale
  un APK nuevo compilado con la IP correcta.

**Recomendación:** antes de instalar nada, reserva una IP fija para este
servidor en el router (DHCP reservation / IP reservation, se configura por la
dirección MAC de la tarjeta de red del servidor). Así la IP no cambia nunca
aunque el servidor se reinicie o el router renueve las concesiones DHCP. Es
más simple que montar un servidor DNS interno solo para esto.

Si no es posible reservarla en el router, la alternativa es asignar una IP
estática directamente en las propiedades de red de Windows en ese servidor.

### 1.2. Puerto: **8080** (decidido — el 80 ya está ocupado en ese servidor)

Lo que usamos en esta PC de desarrollo (`php artisan serve`) es **solo para
pruebas** — es un servidor de un solo hilo, se muere si cierras la terminal o
la sesión de PowerShell, y no se reinicia solo. Para el servidor real, usa el
**Apache que trae Laragon** (o Nginx si lo prefieres), que Laragon puede dejar
corriendo todo el tiempo.

Se verificó con `netstat -ano | findstr ":8080"` y `:8000` en ese servidor:
ninguno de los dos está en uso. Se eligió **8080** por ser el puerto alterno
HTTP más estándar (menos probable que choque con un `php artisan serve`
casual de otro proyecto, que por convención usa el 8000).

En Laragon: menú **Apache → apache.conf** o edita directamente
`laragon\etc\apache2\httpd.conf`, busca la línea `Listen 80` y cámbiala (o
agrega una línea adicional) a `Listen 8080`. Reinicia Apache desde Laragon.
A partir de ahí, toda URL al backend lleva el puerto: `http://192.168.1.82:8080`.

### 1.3. Lo que NO depende de la IP de red del servidor

Para evitar confusión: la IP de red del servidor (la que vas a fijar en 1.1)
solo importa para que *otros equipos* lo encuentren. No afecta:

- **MySQL**: Laravel se conecta a `127.0.0.1` (localhost) porque MySQL vive en
  la misma máquina. Esto no cambia nunca, sin importar la IP de red.
- **Oracle**: se configura con la dirección/alias del *servidor de Oracle*
  (que es otra máquina), no con la IP de este servidor Laravel.

---

## 2. Requisitos en el servidor

- **PHP 8.3 o 8.4** (no 8.5). El proyecto solo exige `^8.3` en `composer.json`,
  y la extensión `oci8` para PHP 8.5 —recién salido— probablemente no tenga
  build disponible todavía en PECL. Laragon permite tener varias versiones de
  PHP instaladas y cambiar entre ellas desde su menú.
- **Extensión `oci8`** instalada y cargada en ese PHP:
  1. Confirma versión exacta de PHP, arquitectura (x64) y Thread Safety:
     `php -i | findstr "Thread Safety"` y `php -v`.
  2. Descarga el DLL que coincida exactamente de
     `https://windows.php.net/downloads/pecl/releases/oci8/`.
  3. Copia el DLL a la carpeta `ext` de esa instalación de PHP.
  4. Agrega `extension=php_oci8_19.dll` (el nombre exacto del archivo) a
     `php.ini`.
  5. Si van a usar el alias TNS que ya tienen: define la variable de entorno
     de **sistema** `TNS_ADMIN` apuntando a la carpeta que contiene
     `tnsnames.ora`.
  6. Reinicia Apache. Verifica con `php -m | findstr oci8`.
- **MySQL/MariaDB** (lo trae Laragon) para los datos propios de la app
  (usuarios, roles, permisos, dispositivos, auditoría, clientes).
- **Composer** y **Node.js** (Laragon los incluye) para instalar dependencias
  y compilar los assets del panel.
- **Git**, si van a clonar el repositorio (o copiar los archivos por otro medio
  si no usan Git).

---

## 3. Clonar y configurar el proyecto

```powershell
# Dentro de la carpeta www de Laragon en el servidor
git clone <url-del-repositorio> appCasJuca
cd appCasJuca

composer install --no-dev --optimize-autoloader
npm install
npm run build

copy .env.example .env
php artisan key:generate
```

### 3.1. Completa el `.env`

```env
APP_NAME=CasJuca
APP_ENV=production
APP_DEBUG=false
APP_URL=http://192.168.1.82:8080

# Base de datos propia de la app (MySQL local)
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=casjuca
DB_USERNAME=<usuario_mysql>
DB_PASSWORD=<password_mysql>

# Oracle — usa UNA de las dos opciones:
# Opción A: ya tienen el alias en tnsnames.ora
ORACLE_TNS=<alias_configurado>
# Opción B: conexión directa, sin tnsnames.ora
ORACLE_HOST=
ORACLE_PORT=1521
ORACLE_SERVICE_NAME=
ORACLE_USERNAME=
ORACLE_PASSWORD=
```

Puntos importantes:

- `APP_ENV=production` y `APP_DEBUG=false` — nunca dejes `APP_DEBUG=true` en
  un servidor real, expone información sensible en los errores.
- `DB_DATABASE`/`DB_USERNAME`/`DB_PASSWORD` de MySQL: pueden ser una base
  nueva en ese servidor (créala en Laragon/HeidiSQL) — no hace falta que sea
  la misma base que uso aquí en desarrollo.
- Nunca subas el `.env` real a Git (ya está en `.gitignore`).

### 3.2. Migra y siembra la base

```powershell
php artisan migrate --force
php artisan db:seed --force
```

Esto crea las tablas y los 5 usuarios de prueba (`superadmin`, `administrador`,
`supervisor`, `operador`, `consulta`, todos con contraseña `password`) —
cámbiales la contraseña real desde el panel apenas entres, o créales cuentas
nuevas y desactiva estas.

### 3.3. Verifica que arrancó bien

```powershell
php artisan about
```

Debe mostrar `Environment: production`, `Debug Mode: OFF` (o ENABLED, mal
símbolo si dice ENABLED).

---

## 4. Configurar el Virtual Host de Apache (Laragon)

1. Asegúrate de que el **DocumentRoot** apunte a la carpeta `public/` del
   proyecto, **no** a la raíz del repo (error común: sirve el código fuente en
   vez de la aplicación). Laragon normalmente detecta esto solo si el proyecto
   está en `www/` y usa su convención, pero verifícalo igual.
2. Como el puerto es 8080 (sección 1.2), asegúrate de que el `VirtualHost` en
   `httpd-vhosts.conf` escuche ahí (`<VirtualHost *:8080>`).
3. Da permisos de escritura a `storage/` y `bootstrap/cache/` (Laragon en
   Windows normalmente no tiene problema de permisos como Linux, pero
   verifícalo si ves errores 500).
4. Reinicia Apache desde Laragon.
5. (Recomendado) Configura Apache para iniciar automáticamente con Windows —
   en Laragon: clic derecho sobre Apache → "Start on boot", o usa NSSM para
   registrarlo como servicio de Windows. Así el backend sigue arriba aunque
   nadie tenga Laragon abierto o el servidor se reinicie.

---

## 5. Firewall

Mismo comando que usamos aquí, con el puerto 8080. Ejecuta en **PowerShell
como Administrador**:

```powershell
New-NetFirewallRule -DisplayName "CasJuca Backend" -Direction Inbound -Protocol TCP -LocalPort 8080 -Action Allow -Profile Private
```

Si el servidor está en el perfil de red "Dominio" en vez de "Private" (típico
en redes de oficina con Active Directory), agrega también
`-Profile Domain`, o usa `-Profile Any` si no estás seguro.

---

## 6. Recompilar y redistribuir el APK

La app Flutter necesita apuntar a la IP/puerto real del servidor:

```bash
cd mobile
flutter build apk --release --split-per-abi --dart-define=API_BASE_URL=http://192.168.1.82:8080/api/v1
```

Instala `app-arm64-v8a-release.apk` en los equipos Zebra (la mayoría son
arm64). Si la IP del servidor cambia más adelante, este es el paso que hay
que repetir y redistribuir — por eso la IP fija de la sección 1.1 importa
tanto.

---

## 7. Checklist final de verificación

- [ ] `http://192.168.1.82:8080/login` carga el panel desde otra PC de la red.
- [ ] Puedes iniciar sesión con `superadmin` / `password` (y lo primero que
      haces es cambiarle la contraseña).
- [ ] Panel → **Conexión Oracle** → "Probar conexión" dice conexión exitosa.
- [ ] El APK recién compilado puede iniciar sesión y guardar/sincronizar un
      cliente de prueba (igual que probamos en desarrollo).
- [ ] Cambiaste las contraseñas de los usuarios de prueba o desactivaste los
      que no vayan a usar.

---

## 8. Resumen rápido: "¿y si...?"

| Pregunta | Respuesta |
|---|---|
| ¿Cambia la IP del servidor? | Repite el paso 6 (recompilar y redistribuir el APK). Por eso conviene fijarla (1.1). |
| ¿El puerto 80 ya lo usa otra plataforma? | Ya resuelto: se usa el 8080 en Apache (1.2), firewall (5) y APK (6). |
| ¿Cambia la IP/dirección de Oracle? | Solo actualiza `ORACLE_TNS` u `ORACLE_HOST` en el `.env` de este servidor — no afecta nada más. |
| ¿Necesito abrir el firewall para MySQL u Oracle? | No. Este servidor habla con ambos como cliente saliente; el firewall solo debe abrir el puerto por el que *entran* las conexiones del panel y la app (paso 5). |
