param(
    [string]$BindAddress = '127.0.0.1',
    [ValidateRange(1, 65535)]
    [int]$Port = 8000
)

$ErrorActionPreference = 'Stop'

$projectRoot = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$envPath = Join-Path $projectRoot '.env'

if (-not (Test-Path -LiteralPath $envPath)) {
    throw 'File .env tidak ditemukan. Buat dan isi konfigurasi database terlebih dahulu.'
}

$envContent = [System.IO.File]::ReadAllText($envPath)
$connectionMatch = [regex]::Match($envContent, '(?m)^DB_CONNECTION\s*=\s*(?<value>.*?)\s*$')
$urlMatch = [regex]::Match($envContent, '(?m)^DB_URL\s*=\s*(?<value>.*?)\s*$')

if (-not $connectionMatch.Success -or $connectionMatch.Groups['value'].Value.Trim().Trim('"', "'") -ne 'pgsql') {
    throw 'Atur DB_CONNECTION=pgsql di file .env untuk memakai database bersama.'
}

if (-not $urlMatch.Success) {
    throw 'DB_URL tidak ditemukan di file .env.'
}

$databaseUrl = $urlMatch.Groups['value'].Value.Trim().Trim('"', "'")
$databaseUri = $null
if (-not [System.Uri]::TryCreate($databaseUrl, [System.UriKind]::Absolute, [ref]$databaseUri)) {
    throw 'DB_URL bukan URL database yang valid.'
}

if ($databaseUri.Host -notmatch '\.neon\.tech$') {
    throw 'Skrip ini hanya mendukung URL database Neon.'
}

$endpoint = $databaseUri.Host.Split('.')[0] -replace '-pooler$', ''
$routerPath = Join-Path $projectRoot 'vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php'
$publicPath = Join-Path $projectRoot 'public'

if (-not (Test-Path -LiteralPath $routerPath)) {
    throw 'File server Laravel tidak ditemukan. Jalankan composer install terlebih dahulu.'
}

$phpArguments = @()
$modules = & php -m 2>$null
if ($modules -notcontains 'pdo_pgsql') {
    $modules = & php -d extension=php_pdo_pgsql.dll -m 2>$null
    if ($LASTEXITCODE -ne 0 -or $modules -notcontains 'pdo_pgsql') {
        throw 'Ekstensi pdo_pgsql tidak dapat dimuat oleh PHP. Pastikan PHP XAMPP dan php_pdo_pgsql.dll tersedia.'
    }

    $phpArguments = @('-d', 'extension=php_pdo_pgsql.dll')
}

$env:PGOPTIONS = 'endpoint=' + $endpoint
Push-Location $publicPath
try {
    & php @phpArguments -S "${BindAddress}:$Port" $routerPath
    exit $LASTEXITCODE
}
finally {
    Pop-Location
}
