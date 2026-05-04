@echo off
REM OpenWithEnhancedWriter.bat
REM This batch file allows you to open files with Enhanced Writer via SendTo

setlocal enabledelayedexpansion

REM Get the file path passed as argument
set "FILEPATH=%~1"

REM Check if file exists
if not exist "%FILEPATH%" (
    echo File not found: %FILEPATH%
    pause
    exit /b 1
)

REM Get the directory where this script is located
set "SCRIPTDIR=%~dp0"
set "HTMLFILE=%SCRIPTDIR%QuickText.html"

REM Launch PowerShell script to handle the file
powershell.exe -ExecutionPolicy Bypass -File "%SCRIPTDIR%OpenWithEnhancedWriter.ps1" "%FILEPATH%"
