param(
    [ValidateSet('Iniciar', 'Detener', 'Eliminar', 'Analitica')]
    [string]$Accion = 'Iniciar'
)

$ErrorActionPreference = 'Stop'
. (Join-Path $PSScriptRoot 'Entorno-Local.ps1')
Set-LocalEnvironment
Set-Location -LiteralPath $projectRoot

$demoRoot = Join-Path $localRoot 'demostracion'
$demoStorage = Join-Path $demoRoot 'storage'
$stateFile = Join-Path $demoRoot 'procesos.json'
$credentials = Join-Path $demoRoot 'accesos.json'
$database = 'artesania_demo'
$marker = 'ARTESANIA_ECOMMERCE_LOCAL_DEMO'
$port = 8001
$url = "http://127.0.0.1:$port"
foreach ($path in $demoRoot,$demoStorage,$stateFile,$credentials) { Assert-LocalPath $path }

function Get-DemoProcess {
    param($State)
    if (-not $State) { return }
    $process = Get-Process -Id $State.id -ErrorAction SilentlyContinue
    if ($process -and $process.Path -ieq $phpExe -and $process.StartTime.ToUniversalTime().Ticks -eq $State.started) {
        return $process
    }
}

function Stop-DemoProcesses {
    if (-not (Test-Path -LiteralPath $stateFile -PathType Leaf)) { return }
    $state = [IO.File]::ReadAllText($stateFile) | ConvertFrom-Json
    foreach ($saved in $state.web,$state.scheduler) {
        $process = Get-DemoProcess $saved
        if ($process) {
            Stop-Process -InputObject $process
            if (-not $process.WaitForExit(5000)) { throw 'Un proceso de la demostración sigue activo.' }
        }
    }
    Remove-Item -LiteralPath $stateFile
}

function Get-DemoDatabaseMarker {
    Invoke-LocalCommand $dbPsql ($adminArgs + "SELECT coalesce(shobj_description(oid, 'pg_database'), 'sin-marca') FROM pg_database WHERE datname = '$database'")
}

if ($Accion -eq 'Detener') {
    Stop-DemoProcesses
    Write-Host 'Demostración detenida. Sus datos se conservan.'
    return
}

$env:PGPASSFILE = $dbAdminPass
$adminArgs = @('-X','-At','-w','-U','artesania_admin','-d','postgres','-v','ON_ERROR_STOP=1','-c')
if ([Net.NetworkInformation.IPGlobalProperties]::GetIPGlobalProperties().GetActiveTcpListeners().Port -contains $dbPort) {
    $cluster = Invoke-LocalCommand $dbPsql ($adminArgs + 'SHOW data_directory')
    if ([IO.Path]::GetFullPath($cluster.Replace('/','\')) -ine $dbData) {
        throw 'El puerto PostgreSQL pertenece a otro clúster.'
    }
} else {
    Start-LocalPostgres
}
$existing = Get-DemoDatabaseMarker
if ($existing -and $existing -cne $marker) {
    throw "La base $database existe con otra procedencia. Se conservará."
}

if ($Accion -eq 'Eliminar') {
    Stop-DemoProcesses
    if ($existing -ceq $marker) {
        Invoke-LocalCommand $dbPsql ($adminArgs + "DROP DATABASE $database")
    }
    if (Test-Path -LiteralPath $demoRoot -PathType Container) {
        $resolved = (Resolve-Path -LiteralPath $demoRoot).ProviderPath
        if ($resolved -ine (Join-Path $projectRoot '_local\demostracion')) { throw 'La ruta de la demostración no coincide.' }
        Assert-LocalPath $resolved
        if (Get-ChildItem -LiteralPath $resolved -Force -Recurse -Attributes ReparsePoint -ErrorAction SilentlyContinue) {
            throw 'La carpeta de la demostración contiene un enlace inesperado.'
        }
        Remove-Item -LiteralPath $resolved -Recurse -Force
    }
    Write-Host 'Base, archivos y accesos de demostración eliminados.'
    return
}

if ($Accion -eq 'Analitica' -and ($existing -cne $marker -or -not (Test-Path -LiteralPath $credentials -PathType Leaf))) {
    throw 'Inicializa la demostración antes de preparar su análisis predictivo.'
}
if ($Accion -eq 'Iniciar' -and (Test-Path -LiteralPath $stateFile -PathType Leaf)) {
    $previous = [IO.File]::ReadAllText($stateFile) | ConvertFrom-Json
    if ((Get-DemoProcess $previous.web) -and (Get-DemoProcess $previous.scheduler)) {
        Write-Host "Demostración activa en $url"
        return
    }
    Stop-DemoProcesses
}
if ($Accion -eq 'Iniciar' -and [Net.NetworkInformation.IPGlobalProperties]::GetIPGlobalProperties().GetActiveTcpListeners().Port -contains $port) {
    throw "El puerto local $port ya se encuentra en uso."
}
if (-not $existing) {
    Invoke-LocalCommand $dbPsql ($adminArgs + "CREATE DATABASE $database OWNER artesania_app")
    Invoke-LocalCommand $dbPsql ($adminArgs + "COMMENT ON DATABASE $database IS '$marker'")
}

foreach ($folder in 'media','storage\app\private','storage\app\public','storage\logs','storage\framework\views','storage\framework\cache\data','storage\framework\sessions','bootstrap') {
    $path = Join-Path $demoRoot $folder
    Assert-LocalPath $path
    [IO.Directory]::CreateDirectory($path) | Out-Null
}

if (-not (Test-Path -LiteralPath $credentials -PathType Leaf)) {
    $random = [Security.Cryptography.RandomNumberGenerator]::Create()
    try {
        $values = foreach ($index in 1..3) {
            $bytes = New-Object byte[] 32
            $random.GetBytes($bytes)
            [Convert]::ToBase64String($bytes)
        }
    } finally { $random.Dispose() }
    Write-LocalText $credentials (@{ administrador = $values[0]; cliente = $values[1]; clave = "base64:$($values[2])" } | ConvertTo-Json)
}

$private = [IO.File]::ReadAllText($credentials) | ConvertFrom-Json
$env:APP_KEY = $private.clave
$env:APP_ENV = 'local'
$env:APP_URL = $url
$env:APP_DEBUG = 'false'
$env:DB_CONNECTION = 'pgsql'
$env:DB_HOST = '127.0.0.1'
$env:DB_PORT = [string]$dbPort
$env:DB_DATABASE = $database
$env:DB_USERNAME = 'artesania_app'
$env:DB_PASSWORD = ''
$env:DB_URL = ''
$env:PGPASSFILE = $dbAppPass
$env:ARTESANIA_DEMO = 'true'
$env:MP_SANDBOX_ENABLED = 'false'
$env:MP_SANDBOX_ACCESS_TOKEN = ''
$env:MP_SANDBOX_WEBHOOK_SECRET = ''
$env:MAIL_MAILER = 'log'
$env:SESSION_DRIVER = 'database'
$env:SESSION_COOKIE = 'artesania_demo_session'
$env:SESSION_DOMAIN = ''
$env:CACHE_STORE = 'database'
$env:LARAVEL_STORAGE_PATH = $demoStorage

foreach ($name in 'CONFIG','EVENTS','PACKAGES','ROUTES','SERVICES') {
    $path = Join-Path $demoRoot "bootstrap\$($name.ToLowerInvariant()).php"
    Assert-LocalPath $path
    [Environment]::SetEnvironmentVariable("APP_$($name)_CACHE", $path.Substring($projectRoot.Length + 1), 'Process')
}
$env:VIEW_COMPILED_PATH = Join-Path $demoStorage 'framework\views'
if ($Accion -eq 'Analitica') {
    Invoke-LocalCommand $phpExe @('-c',$phpIni,'artisan','migrate','--force','--no-interaction')
    Invoke-LocalCommand $phpExe @('-c',$phpIni,'artisan','db:seed','--class=PredictiveDemoSeeder','--force','--no-interaction')
    Invoke-LocalCommand $phpExe @('-c',$phpIni,'artisan','predictive:train','--no-interaction')
    return
}
$manifest = Join-Path $PSScriptRoot 'demostracion\fotografias.json'
$downloader = Join-Path $PSScriptRoot 'demostracion\descargar.mjs'
foreach ($path in $manifest,$downloader,$env:VIEW_COMPILED_PATH) { Assert-LocalPath $path }

Invoke-LocalCommand $nodeExe @($downloader,$manifest,(Join-Path $demoRoot 'media'))
Invoke-LocalCommand $phpExe @('-c',$phpIni,'artisan','migrate','--force','--no-interaction')
Invoke-LocalCommand $phpExe @('-c',$phpIni,'artisan','db:seed','--class=DemonstrationSeeder','--force','--no-interaction')
Invoke-LocalCommand $phpExe @('-c',$phpIni,'artisan','db:seed','--class=PredictiveDemoSeeder','--force','--no-interaction')

$publicPath = Join-Path $projectRoot 'public'
$router = Join-Path $projectRoot 'vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php'
$artisan = Join-Path $projectRoot 'artisan'
$paths = @{}
foreach ($log in 'web-out','web-error','scheduler-out','scheduler-error') {
    $paths[$log] = Join-Path $demoRoot "storage\logs\$log.log"
    Assert-LocalPath $paths[$log]
}
foreach ($path in $publicPath,$router,$artisan) { Assert-LocalPath $path }

$state = @{}
try {
    $web = Start-Process -FilePath $phpExe -ArgumentList @('-c',$phpIni,'-S',"127.0.0.1:$port",'-t',$publicPath,$router) -WorkingDirectory $publicPath -RedirectStandardOutput $paths['web-out'] -RedirectStandardError $paths['web-error'] -WindowStyle Hidden -PassThru
    $state.web = @{ id = $web.Id; started = $web.StartTime.ToUniversalTime().Ticks }
    Write-LocalText $stateFile ($state | ConvertTo-Json)
    $scheduler = Start-Process -FilePath $phpExe -ArgumentList @('-c',$phpIni,$artisan,'schedule:work','--no-interaction') -WorkingDirectory $projectRoot -RedirectStandardOutput $paths['scheduler-out'] -RedirectStandardError $paths['scheduler-error'] -WindowStyle Hidden -PassThru
    $state.scheduler = @{ id = $scheduler.Id; started = $scheduler.StartTime.ToUniversalTime().Ticks }
    Write-LocalText $stateFile ($state | ConvertTo-Json)

    Add-Type -AssemblyName System.Net.Http
    $httpHandler = [Net.Http.HttpClientHandler]::new()
    $httpHandler.UseProxy = $false
    $http = [Net.Http.HttpClient]::new($httpHandler)
    try {
        $http.Timeout = [TimeSpan]::FromSeconds(3)
        $ready = $false
        for ($attempt = 0; $attempt -lt 12 -and -not $ready; $attempt++) {
            if ($web.HasExited -or $scheduler.HasExited) { throw 'Un proceso de la demostración terminó al arrancar.' }
            try { $ready = $http.GetAsync("$url/up").GetAwaiter().GetResult().IsSuccessStatusCode } catch {}
            if (-not $ready) { Start-Sleep -Milliseconds 250 }
        }
        if (-not $ready) { throw 'No respondió el servidor de demostración.' }
    } finally { $http.Dispose() }
} catch {
    Stop-DemoProcesses
    throw
}

Write-Host "Demostración activa en $url. Accesos locales en $credentials."
