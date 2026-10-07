# Levanta el sitio en http://localhost:8080 con el servidor embebido de PHP.
# Uso: powershell -ExecutionPolicy Bypass -File dev\servidor.ps1 [-Puerto 8080]
param([int]$Puerto = 8080)

$raiz = Split-Path -Parent $PSScriptRoot
$php = (Get-Command php).Source
$ext = Join-Path (Split-Path -Parent $php) 'ext'

Set-Location $raiz
& $php -c (Join-Path $PSScriptRoot 'php.ini') -d "extension_dir=$ext" -S "localhost:$Puerto" -t $raiz (Join-Path $PSScriptRoot 'router.php')
