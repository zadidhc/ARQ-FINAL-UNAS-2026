$ErrorActionPreference = "Continue"
$PHP = "C:\laragon\bin\php\php-8.3.36-Win32-vs16-x64\php.exe"
$Base = "C:\PROYECTOS\ARQ-FINAL\STORE_FB3.FDB"
$Esperada = "C:/PROYECTOS/ARQ-FINAL/STORE_FB3.FDB"
$Fallos = 0

function Revisar($Nombre, $Correcto) {
    if ($Correcto) {
        Write-Host "[OK] $Nombre" -ForegroundColor Green
    } else {
        Write-Host "[ERROR] $Nombre" -ForegroundColor Red
        $script:Fallos++
    }
}

Write-Host "`n=== VERIFICACION ARQUITECTURA ===" -ForegroundColor Cyan

Revisar "PHP instalado" (Test-Path $PHP)
Revisar "Laravel artisan" (Test-Path ".\artisan")
Revisar "Base Firebird de pruebas" (Test-Path $Base)

$Servicio = Get-Service -Name "FirebirdServerDefaultInstance" -ErrorAction SilentlyContinue
Revisar "Servicio Firebird activo" ($null -ne $Servicio -and $Servicio.Status -eq "Running")

$DllPath = "C:\Program Files\Firebird\Firebird_3_0"
$env:PATH = "$DllPath;$env:PATH"

if (Test-Path $PHP) {
    $Modulos = & $PHP -m 2>&1
    Revisar "PDO_Firebird disponible" ([bool]($Modulos | Select-String -Pattern "^PDO_Firebird$"))
}

$Configuracion = Get-Content ".env" -ErrorAction SilentlyContinue
$RutaEnv = $Configuracion |
    Where-Object { $_ -match "^DB_DATABASE=" } |
    Select-Object -First 1

$RutaEnv = ($RutaEnv -replace "^DB_DATABASE=", "").Trim().Trim('"')
Revisar "Laravel apunta a copia de pruebas" ($RutaEnv -eq $Esperada)

$Puerto = $false
$Cliente = New-Object System.Net.Sockets.TcpClient
try {
    $Conexion = $Cliente.BeginConnect("127.0.0.1", 3050, $null, $null)
    if ($Conexion.AsyncWaitHandle.WaitOne(1500)) {
        $Cliente.EndConnect($Conexion)
        $Puerto = $true
    }
} catch {
    $Puerto = $false
} finally {
    $Cliente.Close()
}
Revisar "Puerto Firebird 3050" $Puerto

if ((Test-Path $PHP) -and (Test-Path ".\artisan") -and
    ($RutaEnv -eq $Esperada)) {

    $Rutas = & $PHP artisan route:list --path=login 2>&1
    Revisar "Rutas de login" ($LASTEXITCODE -eq 0 -and
        [bool]($Rutas | Select-String -Pattern "login"))

    $Migraciones = & $PHP artisan migrate:status 2>&1
    Revisar "Migraciones consultables" ($LASTEXITCODE -eq 0)
}

try {
    $Respuesta = Invoke-WebRequest `
        -Uri "http://127.0.0.1:8090/login" `
        -UseBasicParsing -TimeoutSec 5
    Revisar "Login HTTP 200" ($Respuesta.StatusCode -eq 200)
} catch {
    Revisar "Login HTTP 200 (servidor encendido)" $false
}

git rev-parse --is-inside-work-tree 1>$null 2>$null
Revisar "Repositorio Git" ($LASTEXITCODE -eq 0)

Write-Host "`n=== CAMBIOS GIT ===" -ForegroundColor Cyan
git status --short

Write-Host "`n=== RESULTADO ===" -ForegroundColor Cyan
if ($Fallos -eq 0) {
    Write-Host "ENTORNO VERIFICADO" -ForegroundColor Green
} else {
    Write-Host "$Fallos comprobaciones fallaron" -ForegroundColor Yellow
}

if ($Fallos -gt 0) { exit 1 }
