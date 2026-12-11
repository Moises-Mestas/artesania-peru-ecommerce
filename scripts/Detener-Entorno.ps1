$ErrorActionPreference = 'Stop'
. (Join-Path $PSScriptRoot 'Entorno-Local.ps1')

Set-LocalEnvironment
Stop-LocalOrderScheduler
Stop-LocalPostgres
Write-Host "Clúster PostgreSQL local detenido."
