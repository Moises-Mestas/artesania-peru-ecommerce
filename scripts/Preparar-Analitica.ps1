$ErrorActionPreference = 'Stop'
. (Join-Path $PSScriptRoot 'Entorno-Local.ps1')
Set-LocalEnvironment
Set-Location -LiteralPath $projectRoot

$version = '3.13.17'
$hash = 'dce409744b088f94c6e37ba41f8100c384c27e029e843237364c602d30d475e5'
$archive = Join-Path $localRoot "downloads\python.$version.nupkg"
$runtime = Join-Path $localTools "python-$version"
$python = Join-Path $runtime 'tools\python.exe'
$workspace = Join-Path $localRoot 'analitica'
$venv = Join-Path $workspace 'venv'
$venvPython = Join-Path $venv 'Scripts\python.exe'
$requirements = Join-Path $projectRoot 'analytics\requirements.lock'
$env:PIP_CONFIG_FILE = Join-Path $workspace 'pip.ini'
$env:PIP_CACHE_DIR = Join-Path $workspace 'cache'
$env:HOME = $env:USERPROFILE
$env:XDG_CACHE_HOME = $env:PIP_CACHE_DIR
$env:PYTHONDONTWRITEBYTECODE = '1'
foreach ($path in $archive,$runtime,$python,$workspace,$venv,$venvPython,$requirements,$env:PIP_CONFIG_FILE,$env:PIP_CACHE_DIR,$env:HOME) {
    Assert-LocalPath $path
}
foreach ($folder in $workspace,$env:PIP_CACHE_DIR,(Join-Path $workspace 'tmp')) {
    [IO.Directory]::CreateDirectory($folder) | Out-Null
}
$env:TEMP = $env:TMP = $env:TMPDIR = Join-Path $workspace 'tmp'
Write-LocalText $env:PIP_CONFIG_FILE "[global]$([Environment]::NewLine)"
if (-not (Test-Path -LiteralPath $archive -PathType Leaf)) {
    $url = "https://api.nuget.org/v3-flatcontainer/python/$version/python.$version.nupkg"
    $part = "$archive.part"
    Assert-LocalPath $part
    if (-not (Test-Path -LiteralPath $nodeExe -PathType Leaf)) { throw "Falta Node portátil en $nodeExe" }
    Invoke-LocalCommand $nodeExe @('--version')
    try {
        $download = "const f = require('node:fs'); fetch(process.argv[1]).then(async r => {if (!r.ok) throw Error(r.status); f.writeFileSync(process.argv[2],Buffer.from(await r.arrayBuffer()))}).catch(e => {console.error(e);process.exitCode=1})"
        Invoke-LocalCommand $nodeExe @('-e', $download, $url, $part)
        if ((Get-FileHash -LiteralPath $part -Algorithm SHA256).Hash -ine $hash) { throw 'SHA-256 de Python incorrecto.' }
        Move-Item -LiteralPath $part -Destination $archive
    } finally {
        if (Test-Path -LiteralPath $part -PathType Leaf) { Remove-Item -LiteralPath $part }
    }
}
if ((Get-FileHash -LiteralPath $archive -Algorithm SHA256).Hash -ine $hash) { throw 'SHA-256 de Python incorrecto.' }

if (-not (Test-Path -LiteralPath $python -PathType Leaf)) {
    Add-Type -AssemblyName System.IO.Compression.FileSystem
    $zip = [IO.Compression.ZipFile]::OpenRead($archive)
    try {
        $entries = @($zip.Entries | Where-Object { $_.Name -and $_.FullName.StartsWith('tools/') })
        foreach ($entry in $entries) {
            $target = [IO.Path]::GetFullPath((Join-Path $runtime $entry.FullName))
            if (-not $target.StartsWith("$runtime\tools\", [StringComparison]::OrdinalIgnoreCase)) { throw 'Entrada inesperada en el paquete de Python.' }
            Assert-LocalPath $target
        }
        foreach ($entry in $entries) {
            $target = Join-Path $runtime $entry.FullName
            [IO.Directory]::CreateDirectory([IO.Path]::GetDirectoryName($target)) | Out-Null
            [IO.Compression.ZipFileExtensions]::ExtractToFile($entry, $target, $true)
        }
    } finally { $zip.Dispose() }
}
if ((Get-Item -LiteralPath $python).VersionInfo.ProductVersion -notlike "$version*") { throw 'Versión inesperada de Python.' }
Invoke-LocalCommand $python @('-I','-B','--version')
if (-not (Test-Path -LiteralPath $venvPython -PathType Leaf)) {
    Invoke-LocalCommand $python @('-I','-B','-m','venv',$venv)
}
$pythonPaths = & $venvPython -I -B -c 'import sys, tempfile; print(sys.executable); print(sys.prefix); print(sys.base_prefix); print(tempfile.gettempdir())'
if ($LASTEXITCODE -ne 0) { throw 'No se pudieron comprobar las rutas efectivas de Python.' }
foreach ($path in $pythonPaths) { Assert-LocalPath $path }
$pythonPaths
Invoke-LocalCommand $venvPython @('-I','-B','-m','pip','--isolated','--disable-pip-version-check','--cache-dir',$env:PIP_CACHE_DIR,'install','--only-binary=:all:','--index-url','https://pypi.org/simple','-r',$requirements)
Invoke-LocalCommand $venvPython @('-I','-B','-m','pip','--isolated','--disable-pip-version-check','check')
