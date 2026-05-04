@echo off
REM OpenWithTranslator.bat
REM Batch wrapper for the PowerShell script

powershell.exe -ExecutionPolicy Bypass -File "%~dp0OpenWithTranslator.ps1" "%~1"
