# Diccionario de Datos (Tablas Principales)

Resumen de las tablas legacy utilizadas directamente por la aplicación, verificado contra el DDL extraído con `isql.exe` y los modelos/servicios del proyecto. Todas las columnas de texto usan `CHARACTER SET WIN1252` por defecto de la base.

---

## 1. `CUENTAS`
Plan de cuentas jerárquico que almacena tanto cuentas contables como productos (`ESPRODUCTO = 1`).

- **Clave primaria:** `NOREG` (`INTEGER NOT NULL`).
- **Índices:** `IDX_CUENTAS1` (`DETALLE`), `IDX_CUENTAS2` (`LINK`), `IDX_CUENTAS3` (`PRODUCTO`), `IDX_CUENTAS4` (`CODIGOS`), `CUENTA_IDX3_NEW1` (`ULINK`).
- **Triggers sobre la tabla:** `RECALCULO_C_INSERTAR`, `RECALCULO_C_ACTUALIZAR`, `RECALCULO_C_BORRADO` (propagan cambios de `MONTO` hacia la cuenta padre `ULINK`).

| Columna | Tipo Firebird | Nulo | Uso verificado en el sistema |
|---|---|---|---|
| `NOREG` | `INTEGER` | NO | PK. Identificador interno seleccionado al bloquear producto (`WITH LOCK`). |
| `LINK` | `VARCHAR(32)` | SÍ | Código único lógico de la cuenta o producto (p. ej. `20801`, `593109`, `5932`). |
| `ULINK` | `VARCHAR(32)` | SÍ | Código `LINK` de la cuenta padre (p. ej. `208` → `20801` → producto). |
| `DETALLE` | `VARCHAR(128)` | SÍ | Nombre de cuenta o descripción del producto. |
| `PRODUCTO` | `VARCHAR(18)` | SÍ | Código de barras o código comercial del producto. |
| `UNIDAD` | `VARCHAR(18)` | SÍ | Unidad de medida (p. ej. `NIU`). |
| `ESPRODUCTO` | `SMALLINT` | SÍ | `1` identifica productos (`default 1`); `0` o `NULL` cuentas contables. |
| `CANTIDAD` | `NUMERIC(16, 6)` | SÍ | Stock actual del producto (recalculado por triggers desde `REGISTRO`). |
| `PC` | `NUMERIC(16, 6)` | SÍ | Precio/costo de compra utilizado al valorizar movimientos de almacén. |
| `PV` | `NUMERIC(16, 6)` | SÍ | Precio base registrado junto con `PC` en movimientos. |
| `PU` | `NUMERIC(16, 6)` | SÍ | Precio unitario de venta mostrado en el buscador (`/productos/buscar`). |
| `MONTO` | `NUMERIC(16, 6)` | SÍ | Saldo monetario acumulado (mantenido por triggers). |
| `STOCKMINIMO` | `NUMERIC(12, 4)` | SÍ | Umbral para alerta de stock bajo (`Cuenta::stockBajo()`). |
| `CODIGOS` | `VARCHAR(190)` | SÍ | Códigos alternos usados en búsqueda (`Cuenta::scopeBuscar`). |

---

## 2. `REGISTRO`
Libro de movimientos y asientos contables/de inventario. La aplicación web solo realiza `INSERT` en esta tabla.

- **Clave primaria:** `NOREG` (`INTEGER NOT NULL`, generado con `GENNROREG`).
- **Índices:** `IDX_REGISTRO` (`DUAL`), `IDX_REGISTRO1` (`CANCELADO`), `IDX_REGISTRO2` (`NUMOP`), `IDX_REGISTRO3` (`PRODUCTO`), `CUENTA_IDX2_NEW` (`FECHA`), `CUENTA_IDX3_NEW` (`ULINK`).
- **Triggers sobre la tabla:** `RECALCULO_R_INSERTAR`, `RECALCULO_R_ACTUALIZAR`, `RECALCULO_R_BORRADO` (actualizan `CUENTAS.MONTO` y `CUENTAS.CANTIDAD` filtrando por `ULINK`; si `CANTIDAD IS NULL`, solo actualizan `MONTO`).

| Columna | Tipo Firebird | Nulo | Uso verificado en el sistema |
|---|---|---|---|
| `NOREG` | `INTEGER` | NO | PK obtenida de `GEN_ID(GENNROREG, 1)`. |
| `DUAL` | `INTEGER` | SÍ | Agrupa todas las líneas de una operación (`primer NOREG - 1` en `/movimientos`; `primer NOREG` en `/traslados` y `/ajuste-stock`). |
| `FECHA` | `DATE` | SÍ | Fecha contable/operativa del movimiento (`YYYY-MM-DD`). |
| `DETALLE` | `VARCHAR(250)` | SÍ | Glosa del movimiento (en `/movimientos` truncado a 64 caracteres). |
| `UNIDAD` | `VARCHAR(18)` | SÍ | Unidad del producto (`NIU`, etc.). |
| `PRODUCTO` | `VARCHAR(18)` | SÍ | Código del producto. |
| `CALCULO` | `SMALLINT` | SÍ | `0` en movimientos de almacén y traslados. |
| `CANCELADO` | `INTEGER` | SÍ | `0` en movimientos de almacén y traslados. |
| `TURNO` | `SMALLINT` | SÍ | `0` (Mañana) en `/movimientos`; `-1` en `/almacen`, `/ajuste-stock` y `/traslados`. |
| `TIPO_SESION` | `SMALLINT` | SÍ | `3` = Almacén (`/movimientos`, `/almacen`, `/ajuste-stock`); `30` = Traslados. |
| `TIPOOPERACION` | `SMALLINT` | SÍ | `NULL` en `/movimientos`; `0` en `/almacen`, `/ajuste-stock` y `/traslados`. |
| `NICK` | `VARCHAR(32)` | SÍ | Usuario en mayúsculas que registra la operación. |
| `CODIGO_VENDEDOR` | `VARCHAR(36)` | SÍ | Igual a `NICK` en movimientos y traslados. |
| `ULINK` | `VARCHAR(32)` | SÍ | Apunta a `CUENTAS.LINK` (producto o cuenta contrapartida). |
| `CANTIDAD` | `NUMERIC(16, 6)` | SÍ | Variación de unidades (`NULL` permitido en la fila `Dif.` de traslados). |
| `PC` / `PV` | `NUMERIC(16, 6)` | SÍ | Costo unitario (`PC`) usado en la operación. |
| `MONTO` | `NUMERIC(16, 6)` | SÍ | Importe de la línea (`CANTIDAD * PC`, suma cero por operación). |
| `NUMOP` | `VARCHAR(16)` | SÍ | Número de comprobante (`''` en salidas/entradas/traslados). |
| `RESPONSABLE`, `DNIATIENDE`, `DNIMEDICO`, `RCPNUMOP`, `REFERENCIA`, `CODIGOSUNAT` | `VARCHAR(10..255)` | SÍ | Cadena vacía `''` en registros compatibles con `salidas.xlsx`. |
| `FECHADETALLE` | `VARCHAR(139)` | SÍ | **COMPUTED BY** `(FECHA||' '||DETALLE)` — **no se inserta**. |
| `UNIDADPRODUCTO` | `VARCHAR(52)` | SÍ | **COMPUTED BY** `(UNIDAD||' '||PRODUCTO||'x'||CAST(CAST(PV AS DECIMAL(10,4)) AS VARCHAR(14)))` — **no se inserta**. |

---

## 3. `FBUSERSV4`
Usuarios y roles del sistema legacy utilizados en la autenticación.

- **Clave primaria:** `NICK` (`VARCHAR(32) NOT NULL`).

| Columna | Tipo Firebird | Nulo | Uso verificado en el sistema |
|---|---|---|---|
| `NICK` | `VARCHAR(32)` | NO | PK. Identificador de inicio de sesión (comparado sin espacios finales y en mayúsculas). |
| `CATEGORIA` | `VARCHAR(24)` | SÍ | Rol del usuario (`ADMIN` o `ALMACEN` habilitados en `AutorizarCategoriaLegacy`). |
| `CLAVE` | `VARCHAR(18)` | SÍ | Contraseña cifrada mediante el algoritmo de sustitución `cifrado.pas` (`CifradoLegacy`). |
| `NOMBRE`, `APELLIDOPAT`, `APELLIDOMAT` | `VARCHAR(32)` | SÍ | Datos nominales del usuario. |

---

## Relaciones verificadas y no confirmadas en DDL

> [!NOTE]
> El esquema Firebird extraído (`estructura_firebird.sql`) **no declara restricciones `FOREIGN KEY` (`RDB$REF_CONSTRAINTS`)** entre estas tablas; las relaciones son lógicas y mantenidas por la aplicación y los triggers:

- `CUENTAS.ULINK` → `CUENTAS.LINK` *(jerarquía padre-hijo en el plan de cuentas; relación lógica verificada en `Cuenta::padre()` / `hijas()` y triggers `RECALCULO_C_*`, sin FK física)*.
- `REGISTRO.ULINK` → `CUENTAS.LINK` *(imputación del movimiento a cuenta o producto; relación lógica verificada en `Registro::cuenta()` y triggers `RECALCULO_R_*`, sin FK física)*.
- `REGISTRO.NICK` → `FBUSERSV4.NICK` *(no confirmada como FK física ni validada por trigger; en pruebas o registros legacy puede contener valores como `SYSDBA` o usuarios del sistema)*.
