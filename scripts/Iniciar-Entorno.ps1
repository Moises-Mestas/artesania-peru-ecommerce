$ErrorActionPreference = 'Stop'
. (Join-Path $PSScriptRoot 'Entorno-Local.ps1')

Set-LocalEnvironment
Set-Location -LiteralPath $projectRoot
Start-LocalPostgres
Start-LocalOrderScheduler
Write-Host "Entorno activo en esta sesión. PostgreSQL escucha en 127.0.0.1:$dbPort."
