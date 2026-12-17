# Arquitectura del Sistema (`SisInventarios`)

Arquitectura en capas sobre **Laravel 12 (MVC)** + **Capa de Servicios** integrada con **Firebird 3** (`PDO_Firebird`), conservando la autenticación, permisos y triggers del sistema legacy.

```mermaid
flowchart TB
    subgraph Usuarios["Actores y Roles (FBUSERSV4.CATEGORIA)"]
        U_ADMIN["Usuario ADMIN\n(acceso total)"]
        U_ALMACEN["Usuario ALMACEN\n(almacén, ajuste, traslados, buscador)"]
    end

    subgraph UI["Interfaz Web Blade (resources/views/)"]
        V_LAYOUT["layouts/app.blade.php\n(menú condicionado por rol)"]
        V_LOGIN["auth/login.blade.php"]
        V_MOV["movimientos/index.blade.php"]
        V_TRAS["traslados/index.blade.php"]
        V_ALM["almacen/create.blade.php\najuste-stock/index.blade.php"]
        V_CONS["cuentas/ · registros/ · estado.blade.php"]
    end

    subgraph Routing["Rutas y Seguridad"]
        R_WEB["routes/web.php\nroutes/auth_legacy.php\nroutes/movimientos.php\nroutes/traslados.php"]
        MW_AUTH["Middleware auth + guest"]
        MW_CAT["AutorizarCategoriaLegacy\n(ADMIN: todo | ALMACEN: rutas permitidas | resto: 403)"]
    end

    subgraph Controllers["Controladores Laravel MVC (app/Http/Controllers/)"]
        C_AUTH["Auth/LoginController"]
        C_MOV["MovimientoController"]
        C_TRAS["TrasladoController"]
        C_ALM["AlmacenController\nAjusteStockController"]
        C_CONS["CuentaController · RegistroController\nEstadoController"]
    end

    subgraph Services["Servicios de Negocio y Auth (app/Services/ y app/Auth/)"]
        S_AUTH["FirebirdLegacyUserProvider\n+ CifradoLegacy"]
        S_BUSC["BuscadorProductos"]
        S_MOV["RegistrarSalidaEntrada"]
        S_TRAS["RegistrarTraslado"]
        S_ALM["RegistrarMovimiento\nAjustarStock"]
        S_LIN["LineasMovimiento\n(construcción de filas REGISTRO)"]
        S_EST["EstadoBaseDatos"]
    end

    subgraph Data["Modelos y Conexión Firebird (app/Models/ y app/Database/)"]
        M_USR["UsuarioLegacy (SoloLectura)"]
        M_CTA["Cuenta (SoloLectura)"]
        M_REG["Registro (SoloLectura)"]
        DB_FB["FirebirdConnection\n(transacciones sin autocommit, DB_CHARSET=UTF8)"]
    end

    subgraph Firebird["Base de Datos Firebird 3 (STORE)"]
        T_USERS[("FBUSERSV4")]
        T_CUENTAS[("CUENTAS\n(plan de cuentas y productos)")]
        T_REGISTRO[("REGISTRO\n(asientos y movimientos)")]
        GEN_REG[["Generador GENNROREG\n(NOREG y DUAL)"]]
        TRG_REG{{"Triggers REGISTRO\nRECALCULO_R_INSERTAR\nRECALCULO_R_ACTUALIZAR\nRECALCULO_R_BORRADO"}}
        TRG_CTA{{"Triggers CUENTAS\nRECALCULO_C_INSERTAR\nRECALCULO_C_ACTUALIZAR\nRECALCULO_C_BORRADO"}}
    end

    U_ADMIN --> UI
    U_ALMACEN --> UI
    V_LAYOUT --> V_MOV & V_TRAS & V_ALM & V_CONS
    UI --> R_WEB --> MW_CAT --> MW_AUTH

    MW_AUTH --> C_AUTH & C_MOV & C_TRAS & C_ALM & C_CONS

    C_AUTH --> S_AUTH
    C_MOV --> S_BUSC & S_MOV
    C_TRAS --> S_TRAS
    C_ALM --> S_ALM
    C_CONS --> M_CTA & M_REG & S_EST

    S_MOV & S_TRAS & S_ALM --> S_LIN
    S_AUTH --> M_USR
    S_BUSC & C_TRAS --> M_CTA
    S_MOV & S_TRAS & S_ALM --> DB_FB
    M_USR & M_CTA & M_REG --> DB_FB
    S_EST --> DB_FB

    M_USR -->|SELECT| T_USERS
    M_CTA -->|SELECT| T_CUENTAS
    M_REG -->|SELECT| T_REGISTRO
    DB_FB -->|GEN_ID| GEN_REG
    DB_FB -->|SELECT WITH LOCK| T_CUENTAS
    DB_FB -->|INSERT| T_REGISTRO

    T_REGISTRO -->|AFTER INSERT / BEFORE UPDATE-DELETE| TRG_REG
    TRG_REG -->|Recalcula CANTIDAD y MONTO| T_CUENTAS
    T_CUENTAS -->|Propaga MONTO al padre ULINK| TRG_CTA
```

## Responsabilidades por capa

1. **Interfaz Blade (`resources/views/`):** renderiza formularios responsivos y oculta enlaces según la categoría del usuario autenticado (`layouts/app.blade.php`), sin confiar en el cliente para la autorización real.
2. **Rutas y Middleware (`routes/` y `app/Http/Middleware/`):** agrupan los endpoints por módulo (`web.php`, `auth_legacy.php`, `movimientos.php`, `traslados.php`). `AutorizarCategoriaLegacy` valida `FBUSERSV4.CATEGORIA` en cada petición HTTP (`ADMIN` accede a todo; `ALMACEN` solo a `/almacen/*`, `/ajuste-stock/*`, `/traslados/*` y `/productos/buscar`; cualquier otro caso recibe `HTTP 403`).
3. **Controladores MVC (`app/Http/Controllers/`):** validan la entrada HTTP (`Request::validate`), resuelven el usuario de sesión (`username`) y devuelven vistas o JSON. No contienen lógica SQL transaccional ni cálculos contables.
4. **Servicios de negocio y autenticación (`app/Services/`, `app/Auth/`):** encapsulan las reglas del sistema legacy. `CifradoLegacy` replica `cifrado.pas`; `LineasMovimiento` arma pares de líneas cuadradas a cero; `RegistrarSalidaEntrada`, `RegistrarTraslado`, `RegistrarMovimiento` y `AjustarStock` ejecutan transacciones con bloqueo `WITH LOCK` e insertan únicamente en `REGISTRO`.
5. **Modelos y Conexión Firebird (`app/Models/`, `app/Database/`):** `Cuenta`, `Registro` y `UsuarioLegacy` heredan de `FirebirdModel` con el trait `SoloLectura` para impedir escrituras fuera de los servicios autorizados. `FirebirdConnection` controla `autocommit` en transacciones sobre `PDO_Firebird`.
6. **Base de datos Firebird 3:** `GENNROREG` provee identificadores únicos (`NOREG`, `DUAL`). Los triggers `RECALCULO_R_*` y `RECALCULO_C_*` mantienen consistentes `CANTIDAD` (stock) y `MONTO` (saldo) en `CUENTAS` tras cada `INSERT` en `REGISTRO`.
