@echo off
REM Enhanced Writer - Open With File Compare
REM This batch file opens one or more files directly in File Compare

cd /d "%~dp0"

powershell.exe -ExecutionPolicy Bypass -File "OpenWithFileCompare.ps1" %*
