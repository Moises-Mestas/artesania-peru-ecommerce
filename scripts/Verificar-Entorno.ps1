$ErrorActionPreference = 'Stop'
. (Join-Path $PSScriptRoot 'Entorno-Local.ps1')

Set-LocalEnvironment
Set-Location -LiteralPath $projectRoot
if (-not (Test-LocalPostgres)) { throw 'Ejecuta Iniciar-Entorno.ps1 antes de verificar la conexión.' }

function Confirm-Path {
    param([string]$Name, [string]$Actual, [string]$Expected)

    if (-not $Actual) { throw "$Name no devolvió una ruta." }
    Assert-LocalPath $Actual
    if ([IO.Path]::GetFullPath($Actual) -ine [IO.Path]::GetFullPath($Expected)) {
        throw "Ruta inesperada para $Name ($Actual)."
    }
    Write-Host "$Name = $Actual"
}

Invoke-LocalCommand $phpExe @('-c', $phpIni, '--version')
Invoke-LocalCommand $phpExe @('-c', $phpIni, '--ini')
Invoke-LocalCommand $phpExe @('-c', $phpIni, $composerPhar, '--no-plugins', '--no-scripts', '--no-interaction', '--version')
Invoke-LocalCommand $nodeExe @('--version')
Assert-LocalPath $npmCli
Invoke-LocalCommand $nodeExe @($npmCli, '--version')
Invoke-LocalCommand $gitExe @('--version')
Invoke-LocalCommand (Join-Path $dbBin 'postgres.exe') @('--version')

Confirm-Path 'TEMP' $env:TEMP $localTmp
Confirm-Path 'TMP' $env:TMP $localTmp
Confirm-Path 'TEMP (.NET)' ([IO.Path]::GetTempPath()) ($localTmp + '\')
Confirm-Path 'Composer COMPOSER_HOME' $env:COMPOSER_HOME (Join-Path $localConfig 'composer')
foreach ($setting in @{
    'cache-dir' = $env:COMPOSER_CACHE_DIR
    'data-dir' = (Join-Path $localCache 'composer\data')
}.GetEnumerator()) {
    $value = Invoke-LocalCommand $phpExe @(
        '-c', $phpIni, $composerPhar, '--no-plugins', '--no-scripts', '--no-interaction',
        'config', '--global', '--absolute', $setting.Key
    )
    Confirm-Path "Composer $($setting.Key)" $value $setting.Value
}
foreach ($setting in @{
    cache = $env:NPM_CONFIG_CACHE; prefix = $env:NPM_CONFIG_PREFIX; 'logs-dir' = $env:NPM_CONFIG_LOGS_DIR
    userconfig = $env:NPM_CONFIG_USERCONFIG; globalconfig = $env:NPM_CONFIG_GLOBALCONFIG
}.GetEnumerator()) {
    $value = Invoke-LocalCommand $nodeExe @($npmCli, 'config', 'get', $setting.Key)
    Confirm-Path "npm $($setting.Key)" $value $setting.Value
}
Confirm-Path 'Git config global' $env:GIT_CONFIG_GLOBAL (Join-Path $localConfig 'git\config')
Confirm-Path 'PGPASSFILE' $env:PGPASSFILE $dbAppPass

$phpProbe = @'
<?php
foreach (['ctype','curl','dom','fileinfo','filter','hash','intl','mbstring','openssl','pcre','PDO','pdo_pgsql','session','tokenizer','xml','zip'] as $extension) {
    if (!extension_loaded($extension)) {
        throw new RuntimeException("Missing PHP extension: $extension");
    }
}

session_start();
$_SESSION['probe'] = true;
$sessionFile = session_save_path() . '/sess_' . session_id();
session_write_close();
if (!is_file($sessionFile)) {
    throw new RuntimeException('Session file missing');
}
unlink($sessionFile);
$tmp = tempnam(sys_get_temp_dir(), 'probe');
if ($tmp === false) {
    throw new RuntimeException('Temporary file missing');
}
$writtenTemp = dirname($tmp);
unlink($tmp);
error_log('Verificacion del entorno PHP local.');

echo 'ini|', php_ini_loaded_file(), PHP_EOL;
echo 'temp|', $writtenTemp, PHP_EOL;
echo 'upload|', ini_get('upload_tmp_dir'), PHP_EOL;
echo 'sessions|', session_save_path(), PHP_EOL;
echo 'error_log|', ini_get('error_log'), PHP_EOL;

foreach (['artesania', 'artesania_test'] as $db) {
    $pdo = new PDO("pgsql:host=127.0.0.1;port=5433;dbname=$db;sslmode=disable", 'artesania_app', null);
    $identity = $pdo->query("select current_database(), current_user")->fetch(PDO::FETCH_NUM);
    if ($identity !== [$db, 'artesania_app']) {
        throw new RuntimeException('Unexpected database or role');
    }
    $pdo->beginTransaction();
    $pdo->exec('CREATE TABLE public.entorno_prueba (id integer)');
    $pdo->rollBack();
    echo 'pdo|', $db, PHP_EOL;
}
'@
$phpResults = $phpProbe | & $phpExe -c $phpIni
if ($LASTEXITCODE -ne 0) { throw "Falló la comprobación de PHP. Consulta $(Join-Path $localLogs 'php-errors.log')." }
$phpPaths = @{}
foreach ($row in $phpResults) {
    $key, $value = $row -split '\|', 2
    if ($key -eq 'pdo') { Write-Host "PDO verificado en $value" } else { $phpPaths[$key] = $value }
}
Confirm-Path 'php.ini cargado' $phpPaths.ini $phpIni
Confirm-Path 'Temporal de PHP' $phpPaths.temp (Join-Path $localTmp 'php')
Confirm-Path 'Temporales de carga' $phpPaths.upload (Join-Path $localTmp 'php\upload')
Confirm-Path 'Sesiones de PHP' $phpPaths.sessions (Join-Path $localTmp 'php\sessions')
$phpLog = Join-Path $localLogs 'php-errors.log'
Confirm-Path 'Registro de PHP' $phpPaths.error_log $phpLog
if (-not (Test-Path -LiteralPath $phpLog -PathType Leaf)) { throw 'Falta el registro de prueba de PHP.' }

$env:PGPASSFILE = $dbAdminPass
try {
    $sql = @'
SELECT name, setting FROM pg_settings
WHERE name IN ('data_directory','config_file','hba_file','ident_file','logging_collector','log_directory','listen_addresses','port','password_encryption')
UNION ALL SELECT 'server_version', current_setting('server_version')
UNION ALL SELECT 'log_file', pg_current_logfile()
UNION ALL SELECT 'app_privileged', (rolsuper OR rolcreatedb OR rolcreaterole OR rolreplication OR rolbypassrls)::text
    FROM pg_roles WHERE rolname = 'artesania_app'
UNION ALL SELECT 'hba_scram', bool_and(error IS NULL AND auth_method = 'scram-sha-256')::text
    FROM pg_hba_file_rules;
'@
    Assert-LocalPath $dbPsql
    $rows = $sql | & $dbPsql -X -w -h 127.0.0.1 -p $dbPort -U artesania_admin -d postgres -v ON_ERROR_STOP=1 -At -F '|'
    if ($LASTEXITCODE -ne 0) { throw 'Falló la lectura de las rutas efectivas de PostgreSQL.' }
} finally {
    $env:PGPASSFILE = $dbAppPass
}
$pg = @{}
foreach ($row in $rows) {
    $key, $value = $row -split '\|', 2
    $pg[$key] = $value
}

Confirm-Path 'Datos de PostgreSQL' $pg.data_directory $dbData
Confirm-Path 'Configuración de PostgreSQL' $pg.config_file (Join-Path $dbData 'postgresql.conf')
Confirm-Path 'Autenticación de PostgreSQL' $pg.hba_file (Join-Path $dbData 'pg_hba.conf')
Confirm-Path 'Identidades de PostgreSQL' $pg.ident_file (Join-Path $dbData 'pg_ident.conf')
Confirm-Path 'Directorio de registros de PostgreSQL' $pg.log_directory $dbLogs
Assert-LocalPath $pg.log_file
if (-not (Test-Path -LiteralPath $pg.log_file -PathType Leaf) -or
    [IO.Path]::GetFullPath((Split-Path -Parent $pg.log_file)) -ine [IO.Path]::GetFullPath($dbLogs)) {
    throw 'El servidor no está escribiendo su registro en la ruta esperada.'
}
if ($pg.port -ne [string]$dbPort -or $pg.listen_addresses -ne '127.0.0.1' -or
    $pg.logging_collector -ne 'on' -or $pg.password_encryption -ne 'scram-sha-256' -or
    $pg.app_privileged -ne 'false' -or $pg.hba_scram -ne 'true') {
    throw 'La configuración efectiva de PostgreSQL difiere de la esperada.'
}
$listeners = @([Net.NetworkInformation.IPGlobalProperties]::GetIPGlobalProperties().GetActiveTcpListeners() |
    Where-Object Port -eq $dbPort)
if ($listeners.Count -ne 1 -or $listeners[0].Address.ToString() -ne '127.0.0.1') {
    throw "La escucha del puerto $dbPort difiere de la esperada."
}
Write-Host "Servidor PostgreSQL $($pg.server_version) en 127.0.0.1:$dbPort. Registro activo: $($pg.log_file)"
