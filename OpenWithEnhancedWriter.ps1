# OpenWithEnhancedWriter.ps1
# This script allows you to open files with Enhanced Writer via SendTo

param(
    [Parameter(Mandatory=$true)]
    [string]$FilePath
)

# Get the directory where this script is located
$scriptDir = Split-Path -Parent $MyInvocation.MyCommand.Path
$htmlFile = Join-Path $scriptDir "QuickText.html"

# Check if the file exists
if (-not (Test-Path $FilePath)) {
    Write-Host "File not found: $FilePath"
    Read-Host "Press Enter to exit"
    exit 1
}

# Read the file content
$content = Get-Content -Path $FilePath -Raw -Encoding UTF8

# Get file extension to determine type
$extension = [System.IO.Path]::GetExtension($FilePath).ToLower()
$fileType = if ($extension -eq ".txt") { "txt" } else { "html" }

# Get the full absolute path
$fullPath = (Resolve-Path $FilePath).Path

# Write content, type, and full path to temporary files
$tempContentFile = Join-Path $scriptDir "_ew_temp_content.txt"
$tempTypeFile = Join-Path $scriptDir "_ew_temp_type.txt"
$tempPathFile = Join-Path $scriptDir "_ew_temp_path.txt"

$content | Out-File -FilePath $tempContentFile -Encoding UTF8 -NoNewline
$fileType | Out-File -FilePath $tempTypeFile -Encoding UTF8 -NoNewline
$fullPath | Out-File -FilePath $tempPathFile -Encoding UTF8 -NoNewline

# Create a flag file to indicate we should load from temp files
$tempFlagFile = Join-Path $scriptDir "_ew_temp_flag.txt"
"true" | Out-File -FilePath $tempFlagFile -Encoding UTF8 -NoNewline

# Launch the HTML file directly (no URL params needed)
Start-Process $htmlFile

Write-Host "File opened in Enhanced Writer"
