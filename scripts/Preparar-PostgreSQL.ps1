$ErrorActionPreference = 'Stop'
. (Join-Path $PSScriptRoot 'Entorno-Local.ps1')

Initialize-LocalStorage
Set-LocalEnvironment
Set-Location -LiteralPath $projectRoot

$initdb = Join-Path $dbBin 'initdb.exe'
Assert-LocalPath $initdb
if (-not (Test-Path -LiteralPath $initdb -PathType Leaf)) { throw 'Falta el PostgreSQL portátil.' }

function Get-OrCreatePassword {
    param([string]$File, [string]$Role, [bool]$Initialized)

    Assert-LocalPath $File
    $prefix = "127.0.0.1:{0}:*:{1}:" -f $dbPort, $Role
    if (Test-Path -LiteralPath $File -PathType Leaf) {
        $line = [IO.File]::ReadAllText($File).TrimEnd()
        if ($line -cnotmatch ('^' + [regex]::Escape($prefix) + '([a-f0-9]{64})$')) {
            throw "El archivo de credenciales tiene un formato inesperado: $File"
        }
        return $Matches[1]
    }
    if ($Initialized) { throw "Faltan las credenciales del clúster existente: $File" }

    $bytes = [byte[]]::new(32)
    $rng = [Security.Cryptography.RandomNumberGenerator]::Create()
    try { $rng.GetBytes($bytes) } finally { $rng.Dispose() }
    $password = [BitConverter]::ToString($bytes).Replace('-','').ToLowerInvariant()
    Write-LocalText $File ($prefix + $password + [Environment]::NewLine)
    return $password
}

$versionFile = Join-Path $dbData 'PG_VERSION'
Assert-LocalPath $versionFile
$initialized = Test-Path -LiteralPath $versionFile -PathType Leaf
$adminPassword = Get-OrCreatePassword $dbAdminPass 'artesania_admin' $initialized
$appPassword = Get-OrCreatePassword $dbAppPass 'artesania_app' $initialized

if (-not $initialized) {
    $passwordFile = Join-Path $localTmp ("initdb-{0}.txt" -f [guid]::NewGuid().ToString('N'))
    Write-LocalText $passwordFile ($adminPassword + [Environment]::NewLine)
    try {
        Invoke-LocalCommand $initdb @(
            '-D', $dbData, '-U', 'artesania_admin', '--encoding=UTF8', '--locale=C',
            '--auth=scram-sha-256', '--pwfile', $passwordFile, '--no-instructions'
        )
    } finally {
        Remove-Item -LiteralPath $passwordFile
    }
}
$adminPassword = $null

$mainConfig = Join-Path $dbData 'postgresql.conf'
$localDbConfig = Join-Path $dbData 'artesania-local.conf'
Assert-LocalPath $mainConfig
Assert-LocalPath $localDbConfig
$dbLogSetting = $dbLogs.Replace('\','/')
$configText = @"
listen_addresses = '127.0.0.1'
port = $dbPort
password_encryption = 'scram-sha-256'
logging_collector = on
log_destination = 'stderr'
log_directory = '$dbLogSetting'
log_filename = 'postgresql-%Y-%m-%d.log'
"@
if (-not (Test-Path -LiteralPath $localDbConfig -PathType Leaf)) {
    Write-LocalText $localDbConfig ($configText + [Environment]::NewLine)
}
$include = "include = 'artesania-local.conf'"
if ((Get-Content -LiteralPath $mainConfig) -notcontains $include) {
    Add-Content -LiteralPath $mainConfig -Value $include -Encoding ASCII
}

Start-LocalPostgres
$env:PGPASSFILE = $dbAdminPass
$env:ARTESANIA_SETUP_PASSWORD = $appPassword
try {
    $setup = @'
SET log_min_error_statement = 'panic';
\getenv app_password ARTESANIA_SETUP_PASSWORD
SELECT format('CREATE ROLE artesania_app LOGIN PASSWORD %L', :'app_password')
WHERE NOT EXISTS (SELECT FROM pg_roles WHERE rolname = 'artesania_app')
\gexec
\unset app_password
SELECT format('CREATE DATABASE %I OWNER artesania_app', dbname)
FROM (VALUES ('artesania'), ('artesania_test')) AS targets(dbname)
WHERE NOT EXISTS (SELECT FROM pg_database WHERE datname = targets.dbname)
\gexec
REVOKE CONNECT ON DATABASE artesania, artesania_test FROM PUBLIC;
'@
    Assert-LocalPath $dbPsql
    $setup | & $dbPsql -X -w -h 127.0.0.1 -p $dbPort -U artesania_admin -d postgres -v ON_ERROR_STOP=1
    if ($LASTEXITCODE -ne 0) { throw 'Falló la preparación del rol o de las bases locales.' }
} finally {
    $env:PGPASSFILE = $dbAppPass
    [Environment]::SetEnvironmentVariable('ARTESANIA_SETUP_PASSWORD', $null, 'Process')
    $appPassword = $null
}

Write-Host "Bases artesania y artesania_test disponibles en 127.0.0.1:$dbPort."
