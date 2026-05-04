@echo off
REM Calculator Launcher
REM Opens Calculator.html in app mode (borderless window)

cd /d "%~dp0"

REM Check if Calculator.html exists
if not exist "Calculator.html" (
    echo Error: Calculator.html not found!
    pause
    exit /b
)

echo Launching Calculator...

REM Try Chrome app mode first
set CHROME_PATH=C:\Program Files\Google\Chrome\Application\chrome.exe
if exist "%CHROME_PATH%" (
    start "" "%CHROME_PATH%" --app="file:///%CD:\=/%/Calculator.html" --window-size=420,800
    goto :end
)

REM Try Chrome (x86)
set CHROME_PATH=C:\Program Files (x86)\Google\Chrome\Application\chrome.exe
if exist "%CHROME_PATH%" (
    start "" "%CHROME_PATH%" --app="file:///%CD:\=/%/Calculator.html" --window-size=420,800
    goto :end
)

REM Try Edge app mode
set EDGE_PATH=C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe
if exist "%EDGE_PATH%" (
    start "" "%EDGE_PATH%" --app="file:///%CD:\=/%/Calculator.html" --window-size=420,800
    goto :end
)

REM Fallback to default browser with launcher
start "" "LaunchCalculator.html"

:end
