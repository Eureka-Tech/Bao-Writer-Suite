# Open PowerShell script file with Shortcut Maker
# Usage: Right-click a .ps1 file -> Open With -> This PowerShell script

param(
    [Parameter(Mandatory=$true)]
    [string]$FilePath
)

# Check if file exists
if (-not (Test-Path $FilePath)) {
    Write-Host "File not found: $FilePath" -ForegroundColor Red
    Read-Host "Press Enter to exit"
    exit 1
}

# Check if it's a .ps1 file
if ([System.IO.Path]::GetExtension($FilePath) -ne ".ps1") {
    Write-Host "This tool only works with .ps1 files" -ForegroundColor Red
    Read-Host "Press Enter to exit"
    exit 1
}

# Get script directory
$scriptDir = Split-Path -Parent $MyInvocation.MyCommand.Path

# Open HTA interface
$htaPath = Join-Path $scriptDir "PowerShellShortcutMaker.hta"
Start-Process $htaPath

Write-Host "PowerShell Shortcut Maker opened with file: $FilePath" -ForegroundColor Green
