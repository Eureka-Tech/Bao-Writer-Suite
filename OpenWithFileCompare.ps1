# Enhanced Writer - Open With File Compare
# This script opens one or more files directly in File Compare
# Can be used with "Send To" or command line

param(
    [Parameter(ValueFromRemainingArguments=$true)]
    [string[]]$FilePaths
)

$scriptPath = Split-Path -Parent $MyInvocation.MyCommand.Path
$htmlFile = Join-Path $scriptPath "FileCompare.html"

if (-not (Test-Path $htmlFile)) {
    Write-Host "ERROR: FileCompare.html not found!" -ForegroundColor Red
    Read-Host "Press Enter to exit"
    exit
}

# If files are provided, write them to temp files for the HTML to read
if ($FilePaths -and $FilePaths.Count -gt 0) {
    Write-Host "Opening $($FilePaths.Count) file(s) in File Compare..." -ForegroundColor Cyan
    
    # Write file paths to temp files for JavaScript to read
    for ($i = 0; $i -lt [Math]::Min($FilePaths.Count, 3); $i++) {
        $filePath = $FilePaths[$i]
        if (Test-Path $filePath) {
            $tempPath = Join-Path $scriptPath "_fc_temp_path$($i+1).txt"
            $filePath | Out-File -FilePath $tempPath -Encoding UTF8 -NoNewline
            Write-Host "  File $($i+1): $filePath" -ForegroundColor Green
        }
    }
}

# Launch the HTML file
Start-Process $htmlFile
