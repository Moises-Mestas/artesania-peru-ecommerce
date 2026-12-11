$ErrorActionPreference = 'Stop'
. (Join-Path $PSScriptRoot 'Entorno-Local.ps1')

Initialize-LocalStorage
Set-LocalEnvironment
Set-Location -LiteralPath $projectRoot

$system = [Environment]::GetFolderPath([Environment+SpecialFolder]::System)
$curl = Join-Path $system 'curl.exe'
if (-not [Environment]::Is64BitOperatingSystem -or
    -not (Test-Path -LiteralPath (Join-Path $system 'vcruntime140.dll')) -or
    -not (Test-Path -LiteralPath (Join-Path $system 'vcruntime140_1.dll')) -or
    -not (Test-Path -LiteralPath (Join-Path $system 'msvcp140.dll'))) {
    throw 'Comprueba los prerrequisitos x64 de Visual C++ antes de continuar. Una instalación del runtime del sistema escribiría en C:.'
}
if (-not (Test-Path -LiteralPath $curl -PathType Leaf)) { throw 'No se encontró el cliente HTTPS de Windows.' }

$packages = @(
    @{
        Tool = 'php'; File = 'php-8.4.28-nts-Win32-vs17-x64.zip'; Executable = 'php.exe'
        Source = 'https://downloads.php.net/~windows/releases/php-8.4.28-nts-Win32-vs17-x64.zip'
        Hash = 'c1f9280588b7b6ad7b518969022f0b0175f106fab9d0639ad0e4ce7cd47ac1ed'
    },
    @{
        Tool = 'composer'; File = 'composer-2.11.4.phar'; Executable = 'composer.phar'
        Source = 'https://getcomposer.org/download/2.11.4/composer.phar'
        Hash = '564e8ef1c09f08d3e3244b652e61379ee5153a8ea014debce0490ac9f81ec8de'
    },
    @{
        Tool = 'node'; File = 'node-v24.24.0-win-x64.zip'; Executable = 'node.exe'
        Source = 'https://nodejs.org/dist/v24.24.0/node-v24.24.0-win-x64.zip'
        Checksum = 'https://nodejs.org/dist/v24.24.0/SHASUMS256.txt'
        ArchiveRoot = 'node-v24.24.0-win-x64'
    },
    @{
        Tool = 'git'; File = 'MinGit-2.56.1.2-64-bit.zip'; Executable = 'cmd\git.exe'
        Source = 'https://github.com/git-for-windows/git/releases/download/v2.56.1.windows.2/MinGit-2.56.1.2-64-bit.zip'
        Hash = 'e9a9cad9be796c049d2bf709aadb728d85615011675b8e0c67548bda66f30d28'
    },
    @{
        Tool = 'postgresql'; File = 'postgresql-17.12-4-windows-x64-binaries.zip'; Executable = 'bin\postgres.exe'
        Source = 'https://get.enterprisedb.com/postgresql/postgresql-17.12-4-windows-x64-binaries.zip'
        Checksum = 'https://get.enterprisedb.com/postgresql/postgresql-17.12-4-windows-x64-binaries.zip.sha256'
        ArchiveRoot = 'pgsql'
    }
)

function Receive-LocalFile {
    param([string]$Source, [string]$Destination)

    Assert-LocalPath $Destination
    if (Test-Path -LiteralPath $Destination -PathType Leaf) { return }

    Write-Host "Descargando $Source"
    $partial = "$Destination.partial"
    Assert-LocalPath $partial
    & $curl -q --fail --location --silent --show-error --remove-on-error --connect-timeout 20 --max-time 600 --proto '=https' --proto-redir '=https' --output $partial $Source
    if ($LASTEXITCODE -ne 0) { throw "La descarga falló (curl: $LASTEXITCODE): $Source" }
    Move-Item -LiteralPath $partial -Destination $Destination
}

Add-Type -AssemblyName System.IO.Compression.FileSystem
foreach ($package in $packages) {
    $destination = Join-Path $localTools $package.Tool
    $executable = Join-Path $destination $package.Executable
    Assert-LocalPath $executable
    if (Test-Path -LiteralPath $executable -PathType Leaf) {
        Write-Host "Disponible: $executable"
        continue
    }
    if (Test-Path -LiteralPath $destination) { throw "Directorio de herramienta incompleto: $destination" }

    $file = Join-Path (Join-Path $localRoot 'downloads') $package.File
    $expected = $package.Hash
    if ($package.Checksum) {
        $checksum = "$file.sha256"
        Receive-LocalFile $package.Checksum $checksum
        $escapedName = [regex]::Escape($package.File)
        $pattern = '(?im)^\s*([a-f0-9]{64})(?:[ \t]+\*?' + $escapedName + ')?[ \t]*\r?$'
        $entries = [regex]::Matches([IO.File]::ReadAllText($checksum), $pattern)
        if ($entries.Count -ne 1) { throw "No se encontró una huella SHA-256 inequívoca para $($package.File)." }
        $expected = $entries[0].Groups[1].Value
    }

    Receive-LocalFile $package.Source $file
    $actual = (Get-FileHash -LiteralPath $file -Algorithm SHA256).Hash
    if ($actual -ine $expected) { throw "SHA-256 no coincide para $file. Se detuvo la extracción." }
    Write-Host "SHA-256 verificado para $($package.File): $actual"

    $stage = Join-Path (Join-Path $localRoot 'staging') ([guid]::NewGuid().ToString('N'))
    Assert-LocalPath $stage
    if ($package.Tool -eq 'composer') {
        [IO.Directory]::CreateDirectory($stage) | Out-Null
        Copy-Item -LiteralPath $file -Destination (Join-Path $stage 'composer.phar')
    } elseif ($package.Tool -eq 'postgresql') {
        # El ZIP de EDB también contiene pgAdmin, StackBuilder y archivos de desarrollo.
        $archive = [IO.Compression.ZipFile]::OpenRead($file)
        try {
            foreach ($entry in $archive.Entries) {
                if (-not $entry.Name -or
                    $entry.FullName -notmatch '^pgsql[/\\](?:(?:bin|lib|share)[/\\]|(?:server_license|commandlinetools_3rd_party_licenses)\.txt$)') {
                    continue
                }
                $target = [IO.Path]::GetFullPath((Join-Path $stage $entry.FullName))
                if (-not $target.StartsWith("$stage\pgsql\", [StringComparison]::OrdinalIgnoreCase)) {
                    throw "Ruta inesperada dentro del ZIP de PostgreSQL: $($entry.FullName)"
                }
                [IO.Directory]::CreateDirectory([IO.Path]::GetDirectoryName($target)) | Out-Null
                [IO.Compression.ZipFileExtensions]::ExtractToFile($entry, $target)
            }
        } finally {
            $archive.Dispose()
        }
    } else {
        [IO.Compression.ZipFile]::ExtractToDirectory($file, $stage)
    }

    $extracted = $stage
    if ($package.ArchiveRoot) { $extracted = Join-Path $stage $package.ArchiveRoot }
    if (-not (Test-Path -LiteralPath (Join-Path $extracted $package.Executable) -PathType Leaf)) {
        throw "Estructura inesperada del archivo $file"
    }
    Move-Item -LiteralPath $extracted -Destination $destination
    if ($extracted -ne $stage) { [IO.Directory]::Delete($stage) }
}

$extensionDir = (Join-Path (Split-Path -Parent $phpExe) 'ext').Replace('\','/')
$phpTemp = (Join-Path $localTmp 'php').Replace('\','/')
$phpLog = (Join-Path $localLogs 'php-errors.log').Replace('\','/')
$ini = @"
[PHP]
extension_dir = "$extensionDir"
extension=curl
extension=fileinfo
extension=intl
extension=mbstring
extension=openssl
extension=pdo_pgsql
extension=zip
upload_max_filesize = 5M
post_max_size = 48M
date.timezone = America/Lima
sys_temp_dir = "$phpTemp"
upload_tmp_dir = "$phpTemp/upload"
session.save_path = "$phpTemp/sessions"
log_errors = On
error_log = "$phpLog"
"@
Write-LocalText $phpIni $ini

$composerConfig = @{
    config = @{
        'data-dir' = Join-Path $localCache 'composer\data'
    }
} | ConvertTo-Json
Write-LocalText (Join-Path $env:COMPOSER_HOME 'config.json') $composerConfig

$launcher = @'
@echo off
"%~dp0..\php\php.exe" -c "%~dp0..\..\config\php\php.ini" "%~dp0composer.phar" %*
'@
Write-LocalText (Join-Path (Split-Path -Parent $composerPhar) 'composer.cmd') ($launcher + [Environment]::NewLine)
foreach ($config in @($env:NPM_CONFIG_USERCONFIG, $env:NPM_CONFIG_GLOBALCONFIG, $env:GIT_CONFIG_GLOBAL)) {
    if (-not (Test-Path -LiteralPath $config -PathType Leaf)) { Write-LocalText $config '' }
}
