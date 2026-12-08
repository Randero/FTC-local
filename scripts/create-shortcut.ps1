# Creates the "School Clinic" icon on the desktop (and, with -Startup, a start-with-Windows entry that
# starts the clinic quietly when the computer is switched on, without opening the browser).
param([switch]$Startup, [switch]$RemoveStartup)

$root = Split-Path -Parent $PSScriptRoot
$shell = New-Object -ComObject WScript.Shell
$powershell = Join-Path $env:SystemRoot 'System32\WindowsPowerShell\v1.0\powershell.exe'
$launcher = Join-Path $root 'scripts\launcher.ps1'

function Save-Shortcut($path, $arguments, $style, $description) {
    $link = $shell.CreateShortcut($path)
    $link.TargetPath = $powershell
    $link.Arguments = $arguments
    $link.WorkingDirectory = $root
    $link.IconLocation = (Join-Path $root 'scripts\clinic.ico')
    $link.WindowStyle = $style
    $link.Description = $description
    $link.Save()
}

if ($RemoveStartup) {
    $file = Join-Path ([Environment]::GetFolderPath('Startup')) 'School Clinic (background).lnk'
    if (Test-Path $file) { Remove-Item $file }
    Write-Host 'The clinic will no longer start by itself when Windows starts.'
    exit 0
}

if ($Startup) {
    $file = Join-Path ([Environment]::GetFolderPath('Startup')) 'School Clinic (background).lnk'
    Save-Shortcut $file "-NoProfile -ExecutionPolicy Bypass -WindowStyle Minimized -File `"$launcher`" -NoBrowser" 7 'Starts the School Clinic system quietly when Windows starts'
    Write-Host 'The clinic will now start by itself when this computer is switched on.'
    exit 0
}

$desktop = [Environment]::GetFolderPath('Desktop')
Save-Shortcut (Join-Path $desktop 'School Clinic.lnk') "-NoProfile -ExecutionPolicy Bypass -File `"$launcher`"" 1 'Start the School Clinic system and open the sign-in page'
Write-Host "The 'School Clinic' icon is now on the desktop. Double-click it to start the system and open the sign-in page."
