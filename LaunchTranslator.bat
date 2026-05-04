@echo off
REM Translator Launcher (Windows Batch)
REM Opens Translator.html in a borderless app window

set "translatorPath=%~dp0Translator.html"

if not exist "%translatorPath%" (
    echo Error: Translator.html not found!
    pause
    exit /b
)

echo Launching Translator...

REM Try Chrome app mode first
set "chromePath=%ProgramFiles%\Google\Chrome\Application\chrome.exe"
if exist "%chromePath%" (
    echo Opening with Chrome app mode...
    start "" "%chromePath%" --app="file:///%translatorPath:\=/%" --window-size=640,900
    exit /b
)

set "chromePath=%ProgramFiles(x86)%\Google\Chrome\Application\chrome.exe"
if exist "%chromePath%" (
    echo Opening with Chrome app mode...
    start "" "%chromePath%" --app="file:///%translatorPath:\=/%" --window-size=640,900
    exit /b
)

REM Try Edge app mode
set "edgePath=%ProgramFiles(x86)%\Microsoft\Edge\Application\msedge.exe"
if exist "%edgePath%" (
    echo Opening with Edge app mode...
    start "" "%edgePath%" --app="file:///%translatorPath:\=/%" --window-size=640,900
    exit /b
)

REM Fallback to launcher HTML
echo Opening with default browser...
start "" "%~dp0LaunchTranslator.html"
