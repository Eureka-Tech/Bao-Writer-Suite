@echo off
REM Open PowerShell script file with Shortcut Maker
REM Usage: Right-click a .ps1 file -> Open With -> This batch file

REM Check if file was provided
if "%~1"=="" (
    echo No file provided
    pause
    exit /b 1
)

REM Check if it's a .ps1 file
if /i not "%~x1"==".ps1" (
    echo This tool only works with .ps1 files
    pause
    exit /b 1
)

REM Open HTA interface
start "" "%~dp0PowerShellShortcutMaker.hta"

exit
