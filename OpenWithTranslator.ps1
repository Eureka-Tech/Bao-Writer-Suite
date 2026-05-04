# OpenWithTranslator.ps1
# This script allows you to send text files to the Translator via SendTo

param(
    [Parameter(Mandatory=$true)]
    [string]$FilePath
)

# Get the directory where this script is located
$scriptDir = Split-Path -Parent $MyInvocation.MyCommand.Path
$translatorPath = Join-Path $scriptDir "Translator.html"

# Clean up old temp files first
$tempContentFile = Join-Path $scriptDir "_translator_temp_content.txt"
$tempFlagFile = Join-Path $scriptDir "_translator_temp_flag.txt"
if (Test-Path $tempFlagFile) { Remove-Item $tempFlagFile -Force }
if (Test-Path $tempContentFile) { Remove-Item $tempContentFile -Force }

# Check if the file exists
if (-not (Test-Path $FilePath)) {
    Write-Host "File not found: $FilePath"
    Read-Host "Press Enter to exit"
    exit 1
}

# Read the file content
$content = Get-Content -Path $FilePath -Raw -Encoding UTF8

# Write content to temporary file that Translator will read
$tempContentFile = Join-Path $scriptDir "_translator_temp_content.txt"
$content | Out-File -FilePath $tempContentFile -Encoding UTF8 -NoNewline

# Create a flag file to indicate we should load from temp file
$tempFlagFile = Join-Path $scriptDir "_translator_temp_flag.txt"
"true" | Out-File -FilePath $tempFlagFile -Encoding UTF8 -NoNewline

# Launch Translator
Write-Host "Opening text in Translator..." -ForegroundColor Cyan

# Convert path to file:/// URL format
$fileUrl = "file:///" + $translatorPath.Replace('\', '/')

# Try Chrome app mode first
$chromePaths = @(
    "C:\Program Files\Google\Chrome\Application\chrome.exe",
    "C:\Program Files (x86)\Google\Chrome\Application\chrome.exe"
)

$launched = $false

foreach ($chromePath in $chromePaths) {
    if (Test-Path $chromePath) {
        Write-Host "Opening with Chrome app mode..." -ForegroundColor Green
        Start-Process $chromePath -ArgumentList "--app=$fileUrl", "--window-size=640,900"
        $launched = $true
        break
    }
}

# Try Edge app mode if Chrome not found
if (-not $launched) {
    $edgePath = "C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe"
    if (Test-Path $edgePath) {
        Write-Host "Opening with Edge app mode..." -ForegroundColor Green
        Start-Process $edgePath -ArgumentList "--app=$fileUrl", "--window-size=640,900"
        $launched = $true
    }
}

# Fallback to default browser
if (-not $launched) {
    Write-Host "Opening with default browser..." -ForegroundColor Yellow
    Start-Process $translatorPath
}

Write-Host "Text loaded in Translator"
