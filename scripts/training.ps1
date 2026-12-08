# Starts the PRACTICE copy of the clinic for training sessions, and (optionally) gives it a temporary public web address
# so nurses in another town can sign in from their own phone or computer while you guide them by video call.
#
#   - It uses its own database (school_clinic_training) filled with made-up students. The real clinic data is never touched.
#   - The public address exists only while this window is open. Press Enter in the window to stop.
#   -Reset      throw the practice data away and start again with fresh sample data
#   -NoTunnel   practice copy on this computer only (no public address)
#   -NoBrowser  do not open the sign-in page on this computer
#   -StopAfterSeconds N  close by itself after N seconds instead of waiting for Enter (for testing)
param([switch]$Reset, [switch]$NoTunnel, [switch]$NoBrowser, [int]$Port = 8090, [int]$StopAfterSeconds = 0)

$root = Split-Path -Parent $PSScriptRoot
Set-Location $root
$Host.UI.RawUI.WindowTitle = 'School Clinic: TRAINING'

function Say($text, $colour = 'Gray') { Write-Host "  $text" -ForegroundColor $colour }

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
    try { return ((Invoke-WebRequest -Uri $url -UseBasicParsing -TimeoutSec 8).StatusCode -eq 200) } catch { return $false }
}

function WaitFor($test, $seconds) {
    $end = (Get-Date).AddSeconds($seconds)
    while ((Get-Date) -lt $end) { if (& $test) { return $true }; Start-Sleep -Milliseconds 800 }
    return $false
}

function FindWamp {
    foreach ($dir in 'C:\wamp64', 'C:\wamp', 'D:\wamp64', 'D:\wamp') { if (Test-Path (Join-Path $dir 'wampmanager.exe')) { return $dir } }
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

function FindTunnel {
    $found = Get-Command cloudflared -ErrorAction SilentlyContinue
    if ($found) { return $found.Source }
    foreach ($path in "$env:ProgramFiles\cloudflared\cloudflared.exe", "${env:ProgramFiles(x86)}\cloudflared\cloudflared.exe", "$env:LOCALAPPDATA\Microsoft\WinGet\Links\cloudflared.exe") {
        if ($path -and (Test-Path $path)) { return $path }
    }
    return $null
}

function Stop-Tree($process) {
    if ($process -and -not $process.HasExited) { & taskkill /PID $process.Id /T /F 2>$null | Out-Null }
}

Clear-Host
Write-Host ''
Write-Host '  SCHOOL CLINIC: TRAINING SESSION' -ForegroundColor Yellow
Write-Host '  Practice copy with made-up students. Real clinic data is never touched.' -ForegroundColor Gray
Write-Host ''

if (-not (Test-Path (Join-Path $root '.env'))) { Say 'The clinic is not set up on this computer yet. Run scripts\setup.bat first.' 'Red'; Read-Host '  Press Enter to close'; exit 1 }

$wamp = FindWamp
$php = FindPhp $wamp
if (-not $php) { Say 'PHP 8.3 or newer was not found.' 'Red'; Read-Host '  Press Enter to close'; exit 1 }

# the database server (WAMP's MySQL)
$dbHost = EnvValue 'DB_HOST' '127.0.0.1'
$dbPort = [int](EnvValue 'DB_PORT' '3306')
if (-not (PortOpen $dbHost $dbPort)) {
    Say 'Starting the database (WAMP)...'
    if ($wamp) { Start-Process (Join-Path $wamp 'wampmanager.exe') }
    if (-not (WaitFor { PortOpen $dbHost $dbPort } 180)) { Say 'The database did not start. Open WAMP, wait until it is green, then run this again.' 'Red'; Read-Host '  Press Enter to close'; exit 1 }
}

# a password for the practice accounts, kept between sessions
$passwordFile = Join-Path $root 'storage\training-password.txt'
if (-not (Test-Path $passwordFile)) {
    $rng = New-Object System.Security.Cryptography.RNGCryptoServiceProvider
    $pick = { param($set, $n) $bytes = New-Object byte[] $n; $rng.GetBytes($bytes); -join ($bytes | ForEach-Object { $set[$_ % $set.Length] }) }
    $chars = (& $pick 'ABCDEFGHJKLMNPQRSTUVWXYZ' 3) + (& $pick 'abcdefghijkmnopqrstuvwxyz' 4) + (& $pick '23456789' 3) + (& $pick '!@#*-_+=?' 2)
    $password = -join ($chars.ToCharArray() | Sort-Object { Get-Random })
    Set-Content -Path $passwordFile -Value $password -Encoding ASCII
}
$password = (Get-Content $passwordFile -ErrorAction Stop | Select-Object -First 1).Trim()

# everything below runs with the practice settings. They exist only in this window, so the real clinic is untouched.
$env:CLINIC_TRAINING = 'true'
$env:DB_DATABASE = 'school_clinic_training'
$env:APP_ENV = 'local'
$env:APP_DEBUG = 'false'
$env:APP_URL = "http://localhost:$Port"
$env:SESSION_COOKIE = 'clinic_training_session'
$env:APP_CONFIG_CACHE = Join-Path $env:TEMP 'clinic-training-config.php'
$env:CLINIC_SEED_PASSWORD = $password
$env:CLINIC_ADMIN_PASSWORD = $password
$env:CLINIC_ADMIN_EMAIL = 'trainer@clinic.local'
$env:CLINIC_ADMIN_NAME = 'Training Administrator'
$env:CLINIC_SCHOOL_NAME = 'Practice Secondary School'
$env:CLINIC_SCHOOL_SHORT = 'PRACTICE'
$env:CLINIC_SCHOOL_ADDRESS = '1 School Road, Your Town'

if (Test-Path $env:APP_CONFIG_CACHE) { Remove-Item $env:APP_CONFIG_CACHE -Force }

Say 'Preparing the practice data...'
$arguments = @('artisan', 'clinic:training')
if ($Reset) { $arguments += '--reset' }
& $php @arguments
if ($LASTEXITCODE -ne 0) { Say 'The practice data could not be prepared. Details are in storage\logs\laravel.log' 'Red'; Read-Host '  Press Enter to close'; exit 1 }

# the practice website, reachable from this computer only; the tunnel (below) is what lets other people in
if (PortOpen '127.0.0.1' $Port) {
    $mine = $false
    try { $mine = ((Invoke-WebRequest -Uri "http://127.0.0.1:$Port/login" -UseBasicParsing -TimeoutSec 6).Content -match 'Training system') } catch { }
    if (-not $mine) { Say "Port $Port is being used by another program. Close it, or start with:  scripts\training.bat -Port 8095" 'Red'; Read-Host '  Press Enter to close'; exit 1 }
    Write-Host ''
    Say 'A training session is ALREADY RUNNING on this computer.' 'Yellow'
    Say 'Look in the taskbar for the other window titled "School Clinic: TRAINING". Its address and password are shown there.' 'Yellow'
    Say 'To start a fresh session instead, type S and press Enter: the old one is closed and its address stops working.' 'Yellow'
    $answer = Read-Host '  S = close the old session and start again, or just press Enter to leave it running'
    if ($answer -notmatch '^[sS]') { exit 0 }
    # close the old practice website and its public tunnel
    Get-NetTCPConnection -LocalPort $Port -State Listen -ErrorAction SilentlyContinue | ForEach-Object { & taskkill /PID $_.OwningProcess /T /F 2>$null | Out-Null }
    Get-CimInstance Win32_Process -Filter "Name='cloudflared.exe'" -ErrorAction SilentlyContinue | Where-Object { $_.CommandLine -match "localhost:$Port" } | ForEach-Object { & taskkill /PID $_.ProcessId /T /F 2>$null | Out-Null }
    Start-Sleep -Seconds 2
}
Say 'Starting the practice website...'
$server = Start-Process -FilePath $php -ArgumentList 'artisan', 'serve', '--host=127.0.0.1', "--port=$Port", '--no-reload' -WorkingDirectory $root -WindowStyle Hidden -PassThru
if (-not (WaitFor { SiteUp "http://127.0.0.1:$Port/login" } 90)) {
    Say 'The practice website did not start.' 'Red'; Stop-Tree $server; Read-Host '  Press Enter to close'; exit 1
}

$publicUrl = $null
$tunnel = $null
if (-not $NoTunnel) {
    $cloudflared = FindTunnel
    if (-not $cloudflared) {
        Say 'No tunnel program found, so the practice copy is only on this computer.' 'Yellow'
        Say 'To let nurses in another town sign in, install it once (Windows PowerShell):' 'Yellow'
        Say '    winget install --id Cloudflare.cloudflared' 'White'
        Say 'then run this again.' 'Yellow'
    } else {
        Say 'Opening a temporary public address...'
        $log = Join-Path $env:TEMP 'clinic-tunnel.log'
        if (Test-Path $log) { Remove-Item $log -Force }
        $tunnel = Start-Process -FilePath $cloudflared -ArgumentList 'tunnel', '--url', "http://localhost:$Port", '--no-autoupdate' -RedirectStandardError $log -WindowStyle Hidden -PassThru
        $found = WaitFor {
            if (Test-Path $log) {
                $m = [regex]::Match((Get-Content $log -Raw -ErrorAction SilentlyContinue), 'https://[a-z0-9-]+\.trycloudflare\.com')
                if ($m.Success) { $script:publicUrl = $m.Value; return $true }
            }
            return $false
        } 60
        if (-not $found) { Say 'The public address did not open. Check the internet connection and try again.' 'Red' }
    }
}

Write-Host ''
Write-Host '  ================================================================' -ForegroundColor DarkYellow
if ($publicUrl) {
    Write-Host '  SEND THIS ADDRESS TO THE NURSES:' -ForegroundColor Green
    Write-Host "      $publicUrl/login" -ForegroundColor White
    try { Set-Clipboard -Value "$publicUrl/login"; Say '(copied to the clipboard, paste it into WhatsApp or the meeting chat)' } catch { }
} else {
    Write-Host '  Practice copy on this computer:' -ForegroundColor Green
    Write-Host "      http://localhost:$Port/login" -ForegroundColor White
}
Write-Host ''
Write-Host '  Sign in with one of these (all use the same password):' -ForegroundColor Green
Write-Host '      nurse@clinic.local      School nurse' -ForegroundColor White
Write-Host '      doctor@clinic.local     Doctor' -ForegroundColor White
Write-Host '      lab@clinic.local        Laboratory' -ForegroundColor White
Write-Host '      pharmacy@clinic.local   Pharmacist' -ForegroundColor White
Write-Host '      records@clinic.local    Records officer' -ForegroundColor White
Write-Host '      trainer@clinic.local    Trainer (administrator)' -ForegroundColor White
Write-Host "      Password:  $password" -ForegroundColor Yellow
Write-Host '  ================================================================' -ForegroundColor DarkYellow
Write-Host ''
Say 'Keep this window open during the training. Do not share the address publicly.'
Say 'Practice data can be reset with scripts\training-reset.bat.'

if (-not $NoBrowser) { Start-Process "http://localhost:$Port/login" }

if ($StopAfterSeconds -gt 0) { Start-Sleep -Seconds $StopAfterSeconds } else { Read-Host '  Press Enter here when the training is finished to close the practice copy' }

Stop-Tree $tunnel
Stop-Tree $server
if (Test-Path $env:APP_CONFIG_CACHE) { Remove-Item $env:APP_CONFIG_CACHE -Force }
Say 'The practice copy and its public address are now closed.' 'Green'
Start-Sleep -Seconds 2
