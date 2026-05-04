# Enhanced Writer - Launch File Compare Tool
# This script opens the File Compare tool in your default browser

$scriptPath = Split-Path -Parent $MyInvocation.MyCommand.Path
$htmlFile = Join-Path $scriptPath "FileCompare.html"

if (Test-Path $htmlFile) {
    Write-Host "Launching File Compare Tool..." -ForegroundColor Cyan
    Start-Process $htmlFile
} else {
    Write-Host "ERROR: FileCompare.html not found!" -ForegroundColor Red
    Write-Host "Expected location: $htmlFile" -ForegroundColor Yellow
    Read-Host "Press Enter to exit"
}
