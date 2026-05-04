@echo off
REM Enhanced Writer - Launch File Compare Tool
REM This batch file opens the File Compare tool

cd /d "%~dp0"

if exist "FileCompare.html" (
    echo Launching File Compare Tool...
    start "" "FileCompare.html"
) else (
    echo ERROR: FileCompare.html not found!
    pause
)
