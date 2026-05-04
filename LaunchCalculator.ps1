# Calculator Launcher for Windows
# Opens Calculator.html in a borderless app window

$scriptPath = Split-Path -Parent $MyInvocation.MyCommand.Path
$calculatorPath = Join-Path $scriptPath "Calculator.html"

# Check if file exists
if (-not (Test-Path $calculatorPath)) {
    Write-Host "Error: Calculator.html not found!" -ForegroundColor Red
    Read-Host "Press Enter to exit"
    exit
}

Write-Host "Launching Calculator..." -ForegroundColor Cyan

# Convert path to file:/// URL format
$fileUrl = "file:///" + $calculatorPath.Replace('\', '/')

# Try Chrome app mode first
$chromePaths = @(
    "C:\Program Files\Google\Chrome\Application\chrome.exe",
    "C:\Program Files (x86)\Google\Chrome\Application\chrome.exe"
)

$launched = $false

foreach ($chromePath in $chromePaths) {
    if (Test-Path $chromePath) {
        Write-Host "Opening with Chrome app mode..." -ForegroundColor Green
        Start-Process $chromePath -ArgumentList "--app=$fileUrl", "--window-size=420,800"
        $launched = $true
        break
    }
}

# Try Edge app mode if Chrome not found
if (-not $launched) {
    $edgePath = "C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe"
    if (Test-Path $edgePath) {
        Write-Host "Opening with Edge app mode..." -ForegroundColor Green
        Start-Process $edgePath -ArgumentList "--app=$fileUrl", "--window-size=420,800"
        $launched = $true
    }
}

# Fallback to launcher HTML
if (-not $launched) {
    Write-Host "Opening with default browser..." -ForegroundColor Yellow
    $launcherPath = Join-Path $scriptPath "LaunchCalculator.html"
    Start-Process $launcherPath
}
