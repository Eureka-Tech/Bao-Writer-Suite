@echo off
REM Currency Converter Launcher (Windows Batch)
REM Opens CurrencyConverter.html in a borderless app window

set "converterPath=%~dp0CurrencyConverter.html"

if not exist "%converterPath%" (
    echo Error: CurrencyConverter.html not found!
    pause
    exit /b
)

echo Launching Currency Converter...

REM Try Chrome app mode first
set "chromePath=%ProgramFiles%\Google\Chrome\Application\chrome.exe"
if exist "%chromePath%" (
    echo Opening with Chrome app mode...
    start "" "%chromePath%" --app="file:///%converterPath:\=/%" --window-size=440,800
    exit /b
)

set "chromePath=%ProgramFiles(x86)%\Google\Chrome\Application\chrome.exe"
if exist "%chromePath%" (
    echo Opening with Chrome app mode...
    start "" "%chromePath%" --app="file:///%converterPath:\=/%" --window-size=440,800
    exit /b
)

REM Try Edge app mode
set "edgePath=%ProgramFiles(x86)%\Microsoft\Edge\Application\msedge.exe"
if exist "%edgePath%" (
    echo Opening with Edge app mode...
    start "" "%edgePath%" --app="file:///%converterPath:\=/%" --window-size=440,800
    exit /b
)

REM Fallback to launcher HTML
echo Opening with default browser...
start "" "%~dp0LaunchCurrencyConverter.html"
