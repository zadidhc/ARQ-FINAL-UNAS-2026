# SisInventarios

Aplicación web para gestión de inventarios compatible con el sistema legacy en Firebird 3, desarrollada para el Examen Final de Arquitectura de Software (UNAS).

## Objetivo del examen

Extender el sistema web garantizando compatibilidad total de registros y autenticación con el sistema anterior:
- Autenticación contra la tabla legacy `FBUSERSV4` con su algoritmo de cifrado y control de acceso por rol (`ADMIN` y `ALMACEN`).
- Registro de entradas y salidas de productos (`/movimientos`) desde celular, tablet o PC.
- Transferencias entre almacenes (`/traslados`) con cuadre contable.
- Inserciones en `REGISTRO` compatibles con los reportes y triggers del sistema legacy.

## Tecnologías utilizadas

- **Backend:** PHP 8.3, Laravel 12
- **Base de datos:** Firebird 3 (`PDO_Firebird`, paquete `xgrz/firebird-support`)
- **Frontend:** Blade + CSS nativo responsivo + JavaScript Vanilla (fetch/JSON)
- **Pruebas:** PHPUnit 11

## Arquitectura (MVC + Capa de Servicios)

- **Rutas (`routes/`):** separadas por dominio (`web.php`, `auth_legacy.php`, `movimientos.php`, `traslados.php`), protegidas por `auth` y el middleware global de categoría.
- **Controladores (`app/Http/Controllers/`):** validan peticiones HTTP, delegan la lógica de negocio a servicios y retornan vistas Blade o respuestas JSON.
- **Capa de Servicios (`app/Services/`):**
  - `Almacen/`: `LineasMovimiento`, `RegistrarMovimiento`, `AjustarStock`, `BuscadorProductos`, `RegistrarSalidaEntrada`, `RegistrarTraslado`.
  - `Auth/`: `CifradoLegacy`.
- **Modelos (`app/Models/`):** `Cuenta`, `Registro`, `UsuarioLegacy` (solo lectura mediante `SoloLectura`) y `User`.

## Integración con Firebird 3

- **Transacciones seguras:** `App\Database\FirebirdConnection` desactiva `autocommit` dentro de `transaction()` para asegurar atomicidad y rollback real en `pdo_firebird` con PHP 8.3.
- **Triggers y columnas calculadas:** no se actualiza `CUENTAS.CANTIDAD` ni `CUENTAS.MONTO` directamente; los triggers `RECALCULO_*` los recalculan al insertar en `REGISTRO`. Las columnas `FECHADETALLE` y `UNIDADPRODUCTO` son `COMPUTED BY` y se excluyen del `INSERT`.
- **Generador:** los valores de `NOREG` y `DUAL` se obtienen de `GENNROREG` bajo bloqueo `WITH LOCK` en `CUENTAS`.
- **Charset:** las columnas Firebird están en `WIN1252`; la conexión mantiene `DB_CHARSET=UTF8` para que Firebird realice la transliteración automática (conservando tildes, `ñ` y `Nº`).

## Autenticación legacy y roles

- **Proveedor (`FirebirdLegacyUserProvider`):** autentica `NICK` y `CLAVE` sobre `FBUSERSV4` usando `CifradoLegacy` (sustitución de caracteres equivalente a `cifrado.pas`, sin bcrypt ni `remember_token`).
- **Control de acceso (`AutorizarCategoriaLegacy`):**
  - `ADMIN`: acceso completo a todos los módulos (`/cuentas`, `/registros`, `/almacen`, `/ajuste-stock`, `/movimientos`, `/traslados`, `/estado`).
  - `ALMACEN`: acceso restringido únicamente a `/almacen/*`, `/ajuste-stock/*`, `/traslados/*` y `/productos/buscar`. Cualquier otra ruta responde `HTTP 403`.
  - Otras categorías (como `VENDEDOR`) o usuarios sin categoría autorizada reciben `HTTP 403`.

## Módulos implementados

- **Login (`/login`):** autenticación legacy con bloqueo temporal tras intentos fallidos y botón para mostrar/ocultar contraseña.
- **Consultas (`/cuentas`, `/registros`, `/estado`):** catálogo jerárquico de cuentas/productos, historial de movimientos por operación (`DUAL`) y estado de conexión Firebird.
- **Almacén y Ajuste de stock (`/almacen/nuevo`, `/ajuste-stock`):** bajas/altas y conteo físico contra contrapartida `3707`.
- **Entradas y salidas (`/movimientos` + `GET /productos/buscar`):** buscador multicriterio separado por `;` y filtro por almacén (`CUENTAS.PU`), registro de salidas (`Merma` → `593109`, `Salidas` → `5932`) y entradas (`Sobrantes` → `5932`) con `TIPO_SESION = 3` y `TURNO = 0`.
- **Traslados (`/traslados`):** transferencia entre cuentas origen y destino con generación de 3 filas en `REGISTRO` (`TIPO_SESION = 30`, incluyendo línea `Dif.`).

## Documentación adicional

- [Diagrama de arquitectura y capas](docs/ARQUITECTURA.md)
- [Diccionario de datos (`CUENTAS`, `REGISTRO`, `FBUSERSV4`)](docs/DICCIONARIO_DATOS.md)
- [Guía de extracción de metadatos y DDL Firebird](docs/EXTRACCION_FIREBIRD.md)

## Estructura de carpetas

```text
app/
├── Auth/                # Provider legacy (FBUSERSV4)
├── Database/            # FirebirdConnection y gramática de esquema
├── Enums/               # TipoMovimiento
├── Http/
│   ├── Controllers/     # Controladores por módulo y Auth
│   └── Middleware/      # AutorizarCategoriaLegacy
├── Models/              # Cuenta, Registro, UsuarioLegacy, User
└── Services/            # Lógica transaccional (Almacen/, Auth/)
config/                  # database.php, auth.php, inventario.php, movimientos.php
resources/views/         # Layouts, auth, movimientos, traslados, cuentas, registros
routes/                  # web.php, auth_legacy.php, movimientos.php, traslados.php
tests/                   # Unit/, Feature/, Integration/
```

## Configuración y ejecución

Requisitos: PHP 8.3 (x64) con extensión `pdo_firebird`, `fbclient.dll` accesible en el entorno, Firebird 3 y Composer 2.

```powershell
composer install
copy .env.example .env
php artisan key:generate
```

Variables principales en `.env` (completar con los valores de tu entorno local):

```dotenv
DB_CONNECTION=firebird
DB_HOST=localhost
DB_PORT=3050
DB_DATABASE="RUTA_LOCAL_A_COPIA.FDB"
DB_USERNAME=USUARIO_BD
DB_PASSWORD=CLAVE_BD
DB_CHARSET=UTF8
MOV_COLUMNA_PRECIO=PU
```

Iniciar el servidor local:

```powershell
php artisan serve --port=8090
```

## Comandos de pruebas

```powershell
php artisan test --testsuite=Unit
php artisan test --testsuite=Feature
php artisan test --testsuite=Integration
```

Las pruebas apuntan a la ruta configurada en `DB_DATABASE_PRUEBAS` (o `storage/firebird/STORE_PRUEBAS.FDB`), nunca a la base productiva.

## Decisiones técnicas importantes

- **Compatibilidad estricta con `REGISTRO`:** cada operación inserta únicamente en `REGISTRO` con la estructura exacta esperada por los procedimientos y reportes legacy (`DUAL = primer NOREG - 1` en `/movimientos`; `DUAL = primer NOREG` en `/traslados` y `/ajuste-stock`).
- **Autorización centralizada en middleware:** los permisos por rol se aplican a nivel de ruta HTTP (`AutorizarCategoriaLegacy`) además de ocultarse en la barra de navegación.
- **Modelos legacy inmutables:** el trait `SoloLectura` bloquea escrituras accidentales fuera de los servicios transaccionales autorizados.

## Limitaciones verificadas

- El motivo por defecto para entradas en `/movimientos` (`Sobrantes` → cuenta `5932`) está parametrizado en `config/movimientos.php` como pendiente de confirmación oficial al no existir archivo de referencia de entradas.
- Las rutas de `Integration` dependen de contar con la base de pruebas configurada en `DB_DATABASE_PRUEBAS`.
- En el entorno de validación automática sin depuración remota de Chrome activa (`DevToolsActivePort`), la inspección visual en viewport móvil de 375 px queda sujeta a verificación manual en navegador.

## Integrantes

- **Zadid Huayllacayan Chagua**
- **Abdias Loreña Castro**
- **Abigail Lopez Avila**
