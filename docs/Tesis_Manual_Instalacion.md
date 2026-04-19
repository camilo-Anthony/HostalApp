# MANUAL TÉCNICO DE INSTALACIÓN Y DESPLIEGUE (Requisito de Anexo para Tesis)

Este documento detalla los requerimientos de hardware, software y los procesos de automatización por consola para levantar el proyecto "HostalApp" desde código fuente hasta un entorno cien por ciento operativo, demostrando conocimiento en DevOps y despliegue de frameworks modernos.

---

## 1. REQUISITOS DEL SISTEMA (System Requirements)

Para garantizar el ciclo de ejecución del framework Laravel y los compiladores web (Vite), el servidor de destino debe poseer estrictamente lo siguiente:

### 1.1 Requisitos de Software
*   **Lenguaje Base:** PHP 8.2 o superior.
*   **Gestor de Dependencias Backend:** Composer v2.x.
*   **Motor de Base de Datos:** SQLite (Desarrollo) o MySQL 8.0+ / PostgreSQL 14+ (Producción).
*   **Gestor de Dependencias Frontend:** Node.js (v18+) y NPM.
*   **Servidor Web:** Apache 2.4 o Nginx (Recomendado para entornos de Producción).
*   **Extensiones PHP Obligatorias:** BCMath, Ctype, Fileinfo, JSON, Mbstring, OpenSSL, PDO, Tokenizer, XML, cURL.

### 1.2 Requisitos de Hardware (Servidor Mínimo de Producción)
*   **CPU:** 1 Core / 1 vCPU
*   **Memoria RAM:** Mínimo 1 GB (Recomendado 2 GB para soportar picos transaccionales).
*   **Almacenamiento:** 15 GB SSD (Para almacenamiento futuro de copias de seguridad e historiales .PDF).

---

## 2. INSTALACIÓN EN ENTORNO DE DESARROLLO (LOCAL)

El proceso de despliegue inicial asume que el repositorio de Git acaba de ser clonado en la máquina del desarrollador. Desde la terminal, situado en la raíz del proyecto, se deben ejecutar los siguientes comandos precompilados:

**Paso 1: Restaurar el Ecosistema Backend**
El código fuente omite la carpeta `/vendor`. Es obligatorio obligar a Composer a mapear y descargar todos los drivers y dependencias del framework:
```bash
composer install
```

**Paso 2: Restaurar el Ecosistema Frontend (Motor CSS/JS)**
Se deben descargar e instalar los paquetes de Node Modules y ejecutar la integración de Vue/Tailwind/CSS con Vite:
```bash
npm install
```

**Paso 3: Construcción de Variables de Entorno**
Copiar la plantilla de variables sensibles de servidor (Donde se guardan firmas JWT, Keys o Claves BDD):
```bash
cp .env.example .env
```
Inmediatamente, desencriptar la primera capa generando la llave algorítmica de la aplicación:
```bash
php artisan key:generate
```

**Paso 4: Inicialización de Estructuras (Base de Datos)**
Construir todas las tablas (Migraciones) e inyectar el lote de datos inicial necesario para operar (Seeders: Usuarios Admin, Permisos e Informaciones Básicas):
```bash
php artisan migrate --seed
```
*Garantiza que el archivo `database/database.sqlite` exista o la conexión MySQL en el `.env` sea válida.*

**Paso 5: Enlaces Físicos (Storage Symlink)**
HostalApp requiere manejar archivos (como el Logo del Config). Para que la carpeta de almacenamiento seguro sea expuesta la internet:
```bash
php artisan storage:link
```

**Paso 6: Ejecución de Servidores Locales**
Se necesitan dos procesos paralelos en el servidor de pruebas para mantener el backend y el hot-reload del frontend en tiempo real:
```bash
php artisan serve
```
*(Mantener consola abierta o enviar a segundo plano)*
```bash
npm run dev
```

---

## 3. DESPLIEGUE EN PRODUCCIÓN (VPS / SERVIDOR DEDICADO)

La transición a producción requiere optimizaciones profundas para mitigar cuellos de botella mediante "caché en frío". Al desplegar HostalApp en un hosting público, se exige lo siguiente:

**1. Compilación Definitiva de Assets (Frontend)**
Ya no debe usarse `npm run dev` en producción, se deben minificar los archivos en un *bundle* ciego:
```bash
npm run build
```

**2. Destruir Cachés Reactivas y Generar Optimización de Rutas**
Laravel necesita memorizar sus subprocesos para no recalcularlos bajo cada ataque HTTP de usuarios:
```bash
composer install --optimize-autoloader --no-dev
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

**3. Tareas Programadas (Automations - Cronjobs)**
Para que el motor prevenga fugas (Ej: *Check-outs vencidos, o anulación de Reservas no pagadas*), el Sistema Operativo del servidor (Linux Ubuntu o similar) debe registrar un CRONTAB que golpee el núcleo interno de Laravel cada minuto.
`* * * * * cd /ruta-absoluta-a-hostalapp && php artisan schedule:run >> /dev/null 2>&1`

---

## 4. RESOLUCIÓN DE PROBLEMAS (TROUBLESHOOTING) BÁSICO

*   **Error 500 al Cargar Interfaces:** Usualmente a causa de permisos de escritura a nivel Linux. La carpeta `/storage` y `/bootstrap/cache` requieren delegar propietario obligatoriamente: `chmod -R 775 storage`.
*   **Error de Clave de Sesión:** Si Laravel escupe "No app key has been specified", el administrador evadió el esquema de seguridad (Paso 3, `php artisan key:generate`).
*   **Recursos (Imágenes/CSS) Rotos 404:** Debido a mala configuración en el archivo `.env`, variable `APP_URL`, que no condice con el dominio HTTP exacto de la cadena DNS real.
