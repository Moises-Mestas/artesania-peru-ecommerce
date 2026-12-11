$projectRoot = Split-Path -Parent $PSScriptRoot
if ($projectRoot -ine 'D:\VACACIONES2027\ARTESANIA_ECOMMERCE') {
    throw "Raíz del proyecto inesperada: $projectRoot"
}

$localRoot = Join-Path $projectRoot '_local'
$localConfig = Join-Path $localRoot 'config'
$localTmp = Join-Path $localRoot 'tmp'
$localCache = Join-Path $localRoot 'cache'
$localLogs = Join-Path $localRoot 'logs'
$localTools = Join-Path $localRoot 'tools'
$dbRoot = Join-Path $localRoot 'postgresql'
$dbData = Join-Path $dbRoot 'data'
$dbLogs = Join-Path $dbRoot 'logs'
$dbPort = 5433
$dbBin = Join-Path $localTools 'postgresql\bin'
$dbCtl = Join-Path $dbBin 'pg_ctl.exe'
$dbPsql = Join-Path $dbBin 'psql.exe'
$dbAdminPass = Join-Path $localConfig 'postgresql\admin.pgpass'
$dbAppPass = Join-Path $localConfig 'postgresql\app.pgpass'
$phpExe = Join-Path $localTools 'php\php.exe'
$phpIni = Join-Path $localConfig 'php\php.ini'
$composerPhar = Join-Path $localTools 'composer\composer.phar'
$nodeExe = Join-Path $localTools 'node\node.exe'
$npmCli = Join-Path $localTools 'node\node_modules\npm\bin\npm-cli.js'
$gitExe = Join-Path $localTools 'git\cmd\git.exe'

function Assert-LocalPath {
    param([Parameter(Mandatory)][string]$Path)

    $fullPath = [IO.Path]::GetFullPath($Path)
    if ($fullPath -ine $projectRoot -and
        -not $fullPath.StartsWith("$projectRoot\", [StringComparison]::OrdinalIgnoreCase)) {
        throw "Ruta fuera del proyecto: $fullPath"
    }

    for ($part = $fullPath; $part; $part = [IO.Path]::GetDirectoryName($part)) {
        $entry = Get-Item -LiteralPath $part -Force -ErrorAction SilentlyContinue
        if ($entry -and ($entry.Attributes -band [IO.FileAttributes]::ReparsePoint)) {
            throw "La ruta contiene un enlace o punto de unión: $part"
        }
    }
}

function Initialize-LocalStorage {
    Assert-LocalPath $localRoot
    if (-not (Test-Path -LiteralPath $localRoot -PathType Container)) {
        New-Item -Path $localRoot -ItemType Directory | Out-Null
    }

    # El proceso normal y el que prepara el entorno pueden usar cuentas de Windows distintas.
    $projectOwner = (Get-Acl -LiteralPath $projectRoot).GetOwner([Security.Principal.SecurityIdentifier])
    $currentIdentity = [Security.Principal.WindowsIdentity]::GetCurrent().User
    $acl = Get-Acl -LiteralPath $localRoot
    if (-not $acl.AreAccessRulesProtected) {
        $acl.SetAccessRuleProtection($true, $false)
        foreach ($sid in @($projectOwner.Value, $currentIdentity.Value, 'S-1-5-18', 'S-1-5-32-544') | Select-Object -Unique) {
            $identity = [Security.Principal.SecurityIdentifier]::new($sid)
            $rule = [Security.AccessControl.FileSystemAccessRule]::new(
                $identity, 'FullControl', 'ContainerInherit,ObjectInherit', 'None', 'Allow'
            )
            $acl.SetAccessRule($rule)
        }
        Set-Acl -LiteralPath $localRoot -AclObject $acl
    }

    $privateAcl = Get-Acl -LiteralPath $localRoot
    $wideGroups = 'S-1-1-0','S-1-5-11','S-1-5-32-545'
    $unsafeRules = @($privateAcl.GetAccessRules($true, $true, [Security.Principal.SecurityIdentifier]) |
        Where-Object { $_.AccessControlType -eq 'Allow' -and $_.IdentityReference.Value -in $wideGroups })
    if (-not $privateAcl.AreAccessRulesProtected -or $unsafeRules.Count) {
        throw "No se pudieron verificar los permisos privados de $localRoot"
    }

    $folders = @(
        'downloads', 'staging', 'tools', 'backups', 'postgresql\logs',
        'config\php\scan', 'config\composer', 'config\npm', 'config\git', 'config\postgresql',
        'config\profile\AppData\Local', 'config\profile\AppData\Roaming',
        'cache\composer\data', 'cache\npm\prefix', 'cache\node',
        'tmp\php\upload', 'tmp\php\sessions', 'logs\npm'
    )
    foreach ($folder in $folders) {
        $path = Join-Path $localRoot $folder
        Assert-LocalPath $path
        [IO.Directory]::CreateDirectory($path) | Out-Null
    }
}

function Set-LocalEnvironment {
    $profileDir = Join-Path $localConfig 'profile'
    $paths = [ordered]@{
        TEMP                   = $localTmp
        TMP                    = $localTmp
        TMPDIR                 = $localTmp
        USERPROFILE            = $profileDir
        APPDATA                = Join-Path $profileDir 'AppData\Roaming'
        LOCALAPPDATA           = Join-Path $profileDir 'AppData\Local'
        XDG_CACHE_HOME         = $localCache
        XDG_CONFIG_HOME        = $localConfig
        XDG_DATA_HOME          = $profileDir
        XDG_STATE_HOME         = $localLogs
        PHPRC                  = Split-Path -Parent $phpIni
        PHP_INI_SCAN_DIR       = Join-Path $localConfig 'php\scan'
        COMPOSER_HOME          = Join-Path $localConfig 'composer'
        COMPOSER_CACHE_DIR     = Join-Path $localCache 'composer'
        NPM_CONFIG_CACHE       = Join-Path $localCache 'npm'
        NPM_CONFIG_PREFIX      = Join-Path $localCache 'npm\prefix'
        NPM_CONFIG_LOGS_DIR    = Join-Path $localLogs 'npm'
        NPM_CONFIG_USERCONFIG  = Join-Path $localConfig 'npm\user.npmrc'
        NPM_CONFIG_GLOBALCONFIG = Join-Path $localConfig 'npm\global.npmrc'
        NODE_COMPILE_CACHE     = Join-Path $localCache 'node'
        NODE_REPL_HISTORY      = Join-Path $localConfig 'node_history'
        GIT_CONFIG_GLOBAL      = Join-Path $localConfig 'git\config'
        PGDATA                 = $dbData
        PGPASSFILE             = $dbAppPass
        PGSERVICEFILE          = Join-Path $localConfig 'postgresql\pg_service.conf'
        PGSYSCONFDIR           = Join-Path $localConfig 'postgresql'
        PSQLRC                 = Join-Path $localConfig 'postgresql\psqlrc'
        PSQL_HISTORY           = Join-Path $localConfig 'postgresql\psql_history'
        CURL_HOME              = $profileDir
    }
    foreach ($path in $paths.Values) { Assert-LocalPath $path }

    # Las variables heredadas pueden anular los destinos explícitos o cargar código externo.
    Get-ChildItem Env: | Where-Object {
        $_.Name -match '^(COMPOSER($|_)|NPM_CONFIG_|GIT_|PG[A-Z]+$|PSQL)' -or
        $_.Name -in 'NODE_OPTIONS','NODE_PATH','NODE_V8_COVERAGE'
    } | ForEach-Object { [Environment]::SetEnvironmentVariable($_.Name, $null, 'Process') }

    foreach ($entry in $paths.GetEnumerator()) {
        [Environment]::SetEnvironmentVariable($entry.Key, $entry.Value, 'Process')
    }
    $env:HOMEDRIVE = 'D:'
    $env:HOMEPATH = $profileDir.Substring(2)
    $env:GIT_CONFIG_NOSYSTEM = '1'
    $env:GIT_ATTR_NOSYSTEM = '1'
    $env:PGHOST = '127.0.0.1'
    $env:PGPORT = [string]$dbPort

    $toolPaths = @(
        (Split-Path -Parent $phpExe), (Split-Path -Parent $composerPhar), (Split-Path -Parent $nodeExe),
        (Split-Path -Parent $gitExe), $dbBin, (Join-Path $localCache 'npm\prefix')
    )
    foreach ($path in $toolPaths) { Assert-LocalPath $path }
    $windows = [Environment]::GetFolderPath([Environment+SpecialFolder]::Windows)
    $env:Path = ($toolPaths + @((Join-Path $windows 'System32'), $windows)) -join ';'
}

function Write-LocalText {
    param([string]$Path, [AllowEmptyString()][string]$Text)

    Assert-LocalPath $Path
    [IO.File]::WriteAllText($Path, $Text, [Text.UTF8Encoding]::new($false))
}

function Invoke-LocalCommand {
    param([string]$File, [string[]]$Arguments)

    Assert-LocalPath $File
    if (-not (Test-Path -LiteralPath $File -PathType Leaf)) { throw "Falta la herramienta $File" }
    & $File @Arguments
    if ($LASTEXITCODE -ne 0) { throw "Error $LASTEXITCODE al ejecutar $([IO.Path]::GetFileName($File))." }
}

function Test-LocalPostgres {
    Assert-LocalPath $dbCtl
    Assert-LocalPath (Join-Path $dbData 'postmaster.pid')
    if (-not (Test-Path -LiteralPath (Join-Path $dbData 'PG_VERSION') -PathType Leaf)) {
        throw "El clúster todavía no está inicializado en $dbData"
    }
    if (-not (Test-Path -LiteralPath $dbCtl -PathType Leaf)) { throw "Falta la herramienta $dbCtl" }
    & $dbCtl status -D $dbData | Out-Null
    switch ($LASTEXITCODE) {
        0 { return $true }
        3 { return $false }
        default { throw "No se pudo determinar el estado del clúster (pg_ctl: $LASTEXITCODE)." }
    }
}

function Start-LocalPostgres {
    if (Test-LocalPostgres) { return }

    foreach ($configFile in 'postgresql.conf','postgresql.auto.conf','artesania-local.conf','pg_hba.conf','pg_ident.conf') {
        Assert-LocalPath (Join-Path $dbData $configFile)
    }
    $listeners = [Net.NetworkInformation.IPGlobalProperties]::GetIPGlobalProperties().GetActiveTcpListeners()
    if ($listeners.Port -contains $dbPort) { throw "El puerto $dbPort ya está ocupado." }

    $logFile = Join-Path $dbLogs 'arranque.log'
    Assert-LocalPath $logFile
    Invoke-LocalCommand $dbCtl @('start', '-D', $dbData, '-l', $logFile, '-w', '-t', '60')
}

function Stop-LocalPostgres {
    if (Test-LocalPostgres) {
        Invoke-LocalCommand $dbCtl @('stop', '-D', $dbData, '-m', 'fast', '-w', '-t', '60')
    }
}

function Get-LocalOrderScheduler {
    $stateFile = Join-Path $localRoot 'order-scheduler.json'
    Assert-LocalPath $stateFile
    if (-not (Test-Path -LiteralPath $stateFile -PathType Leaf)) { return }

    $state = [IO.File]::ReadAllText($stateFile) | ConvertFrom-Json
    $process = Get-Process -Id $state.id -ErrorAction SilentlyContinue
    if ($process -and $process.Path -ieq $phpExe -and $process.StartTime.ToUniversalTime().Ticks -eq $state.started) {
        return $process
    }
}

function Start-LocalOrderScheduler {
    if (Get-LocalOrderScheduler) { return }

    $artisan = Join-Path $projectRoot 'artisan'
    $stdout = Join-Path $localLogs 'order-scheduler-out.log'
    $stderr = Join-Path $localLogs 'order-scheduler-errors.log'
    foreach ($path in $phpExe,$phpIni,$artisan,$stdout,$stderr) { Assert-LocalPath $path }
    if (-not (Test-Path -LiteralPath $artisan -PathType Leaf)) { return }

    $process = Start-Process -FilePath $phpExe -ArgumentList @('-c',$phpIni,$artisan,'schedule:work','--no-interaction') -WorkingDirectory $projectRoot -RedirectStandardOutput $stdout -RedirectStandardError $stderr -WindowStyle Hidden -PassThru
    if ($process.HasExited) { throw "El programador de pedidos terminó al arrancar. Consulta $stderr." }

    $state = @{ id = $process.Id; started = $process.StartTime.ToUniversalTime().Ticks } | ConvertTo-Json -Compress
    Write-LocalText (Join-Path $localRoot 'order-scheduler.json') $state
}

function Stop-LocalOrderScheduler {
    $process = Get-LocalOrderScheduler
    if ($process) {
        Stop-Process -InputObject $process
        if (-not $process.WaitForExit(5000)) { throw 'El programador de pedidos no se detuvo.' }
    }

    $stateFile = Join-Path $localRoot 'order-scheduler.json'
    Assert-LocalPath $stateFile
    if (Test-Path -LiteralPath $stateFile -PathType Leaf) { Remove-Item -LiteralPath $stateFile }
}
