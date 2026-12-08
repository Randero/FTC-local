# One-click launcher for School Clinic.
# Starts WAMP (database) if it is not running, starts the clinic website if it is not running,
# then opens the sign-in page in the default browser. Safe to click again at any time.
#   -NoBrowser   start everything but do not open the browser (used when Windows starts)
#   -Port 8000   port for the built-in web server (used when WAMP's Apache is not serving the site)
param([switch]$NoBrowser, [int]$Port = 8000)

$root = Split-Path -Parent $PSScriptRoot
Set-Location $root
$Host.UI.RawUI.WindowTitle = 'School Clinic'

function Say($text) { Write-Host "  $text" }

function Fail($text) {
    Add-Type -AssemblyName System.Windows.Forms
    [System.Windows.Forms.MessageBox]::Show($text, 'School Clinic', 'OK', 'Warning') | Out-Null
    exit 1
}

function EnvValue($key, $default) {
    $line = Get-Content (Join-Path $root '.env') -ErrorAction SilentlyContinue | Where-Object { $_ -match "^$key=" } | Select-Object -First 1
    if (-not $line) { return $default }
    $value = ($line -split '=', 2)[1].Trim().Trim('"')
    if ($value -eq '') { return $default }
    return $value
}

function PortOpen($hostName, $port) {
    try {
        $client = New-Object System.Net.Sockets.TcpClient
        $result = $client.BeginConnect($hostName, $port, $null, $null)
        $ok = $result.AsyncWaitHandle.WaitOne(800) -and $client.Connected
        $client.Close()
        return $ok
    } catch { return $false }
}

function SiteUp($url) {
    try { return ((Invoke-WebRequest -Uri $url -UseBasicParsing -TimeoutSec 6).StatusCode -eq 200) } catch { return $false }
}

function WaitFor($test, $seconds) {
    $end = (Get-Date).AddSeconds($seconds)
    while ((Get-Date) -lt $end) {
        if (& $test) { return $true }
        Start-Sleep -Milliseconds 800
    }
    return $false
}

function FindWamp {
    foreach ($dir in 'C:\wamp64', 'C:\wamp', 'D:\wamp64', 'D:\wamp') {
        if (Test-Path (Join-Path $dir 'wampmanager.exe')) { return $dir }
    }
    return $null
}

function FindPhp($wamp) {
    if ($env:PHP_EXE -and (Test-Path $env:PHP_EXE)) { return $env:PHP_EXE }
    if ($wamp) {
        foreach ($version in '8.3', '8.4', '8.5') {
            $folder = Get-ChildItem (Join-Path $wamp 'bin\php') -Directory -Filter "php$version*" -ErrorAction SilentlyContinue | Sort-Object Name -Descending | Select-Object -First 1
            if ($folder -and (Test-Path (Join-Path $folder.FullName 'php.exe'))) { return (Join-Path $folder.FullName 'php.exe') }
        }
    }
    $found = Get-Command php -ErrorAction SilentlyContinue
    if ($found) { return $found.Source }
    return $null
}

Clear-Host
Write-Host ''
Write-Host '  SCHOOL CLINIC' -ForegroundColor Cyan
Write-Host '  Starting the system. Please wait a moment...' -ForegroundColor Gray
Write-Host ''

if (-not (Test-Path (Join-Path $root '.env'))) {
    Fail "The clinic has not been set up on this computer yet.`n`nOpen the 'scripts' folder and double-click setup.bat first."
}

$wamp = FindWamp
$php = FindPhp $wamp
if (-not $php) { Fail 'PHP 8.3 or newer was not found. Please install WAMP with PHP 8.3 or newer.' }

# 1. the database (WAMP's MySQL)
$dbHost = EnvValue 'DB_HOST' '127.0.0.1'
$dbPort = [int](EnvValue 'DB_PORT' '3306')
if (-not (PortOpen $dbHost $dbPort)) {
    Say 'Starting the database (WAMP)...'
    if ($wamp) { Start-Process (Join-Path $wamp 'wampmanager.exe') }
    if (-not (WaitFor { PortOpen $dbHost $dbPort } 180)) {
        Fail "The database did not start.`n`nPlease open WAMP (the W icon near the clock) and wait until it turns green, then click School Clinic again."
    }
}
Say 'Database is running.'

# 2. the website: WAMP's Apache at APP_URL if it is serving the clinic, otherwise the built-in server
$appUrl = (EnvValue 'APP_URL' 'http://localhost').TrimEnd('/')
$loginUrl = "$appUrl/login"
if (-not (SiteUp $loginUrl)) {
    $loginUrl = "http://localhost:$Port/login"
    if (-not (PortOpen '127.0.0.1' $Port)) {
        Say 'Starting the clinic website...'
        Start-Process -FilePath $php -ArgumentList 'artisan', 'serve', '--host=0.0.0.0', "--port=$Port", '--no-reload' -WorkingDirectory $root -WindowStyle Hidden
    }
    if (-not (WaitFor { SiteUp "http://127.0.0.1:$Port/login" } 90)) {
        Fail "The clinic website did not start.`n`nPlease tell the system administrator. Details are in storage\logs\laravel.log"
    }
}
Say 'The clinic is ready.'

if (-not $NoBrowser) {
    Say 'Opening the sign-in page...'
    Start-Process $loginUrl
}
Start-Sleep -Seconds 2
