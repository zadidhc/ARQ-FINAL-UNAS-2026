$ErrorActionPreference = "Stop"

if ((git status --porcelain)) {
    throw "Hay cambios pendientes."
}

git fetch origin
if ($LASTEXITCODE -ne 0) {
    throw "No se pudo actualizar Git."
}

Write-Host "`n=== REVISION DE RAMAS ===" -ForegroundColor Cyan

foreach ($Rama in @("zadid", "abi", "abdias")) {
    $Base = git merge-base origin/master "origin/$Rama"

    if ($LASTEXITCODE -ne 0) {
        Write-Host "[ERROR] $Rama no disponible" -ForegroundColor Red
        continue
    }

    $Cambios = git log --oneline "origin/master..origin/$Rama"

    if (-not $Cambios) {
        Write-Host "[SIN CAMBIOS] $Rama" -ForegroundColor Yellow
    } else {
        Write-Host "[PENDIENTE] $Rama" -ForegroundColor Cyan
        $Cambios
    }
}

Write-Host "`nNo se modificaron archivos ni ramas." -ForegroundColor Green
