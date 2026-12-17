# Extraccion de metadatos Firebird

## Objetivo
Obtener el DDL y el diccionario de datos del sistema
sin modificar tablas ni registros.

## Requisitos
- Firebird 3 instalado.
- Herramienta isql.exe.
- Acceso autorizado a una base de pruebas.
- PowerShell 5.1.

## Extraer DDL

Definir las rutas correspondientes a cada computadora:

    $Isql = "C:\Program Files\Firebird\Firebird_3_0\isql.exe"
    $Base = "localhost/3050:C:\PROYECTOS\ARQ-FINAL\STORE_FB3.FDB"
    $Salida = "C:\PROYECTOS\ARQ-FINAL\AUDITORIA"

Crear la carpeta de salida:

    New-Item -ItemType Directory -Force $Salida | Out-Null

Solicitar la credencial de Firebird:

    $Credencial = Get-Credential -UserName "SYSDBA"

Ejecutar la extraccion:

    try {
        $env:ISC_PASSWORD = $Credencial.GetNetworkCredential().Password
        & $Isql -user SYSDBA -x -output "$Salida\estructura_firebird.sql" $Base
        if ($LASTEXITCODE -ne 0) {
            throw "Error al extraer DDL"
        }
    }
    finally {
        Remove-Item Env:\ISC_PASSWORD -ErrorAction SilentlyContinue
        Remove-Variable Credencial -ErrorAction SilentlyContinue
    }

## Diccionario de datos

Consultar las tablas de metadatos:
- RDB$RELATIONS: tablas y vistas.
- RDB$RELATION_FIELDS: columnas.
- RDB$FIELDS: tipos, tamanos y dominios.
- RDB$RELATION_CONSTRAINTS: restricciones.
- RDB$REF_CONSTRAINTS: referencias.
- RDB$INDICES: indices.
- RDB$TRIGGERS: triggers.
- RDB$PROCEDURES: procedimientos.
- RDB$EXCEPTIONS: excepciones.
- RDB$GENERATORS: secuencias.
- RDB$DEPENDENCIES: dependencias.

Exportar los resultados desde FlameRobin a CSV.

## Seguridad

No ejecutar el SQL generado contra otra base.
No publicar bases FDB, respaldos FBK ni credenciales.
Revisar el DDL antes de cualquier publicacion.
Utilizar preferentemente copias de pruebas.
