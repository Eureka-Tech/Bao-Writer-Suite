# Launch PowerShell Shortcut Maker
# This script opens the HTA interface (no backend needed)

# Get script directory
$scriptDir = Split-Path -Parent $MyInvocation.MyCommand.Path

# Open HTA interface
$htaPath = Join-Path $scriptDir "PowerShellShortcutMaker.hta"
Start-Process $htaPath

Write-Host "PowerShell Shortcut Maker launched!" -ForegroundColor Green
