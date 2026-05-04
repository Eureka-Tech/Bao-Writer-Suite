# PowerShell Shortcut Maker - Backend Service
# Monitors temp folder for shortcut creation requests from HTML frontend

# Get temp folder path
$tempPath = [System.IO.Path]::GetTempPath()
$flagFile = Join-Path $tempPath "_shortcut_temp_flag.txt"
$pathFile = Join-Path $tempPath "_shortcut_temp_path.txt"
$dataFile = Join-Path $tempPath "_shortcut_temp_data.txt"

Write-Host "PowerShell Shortcut Maker - Backend Service Running" -ForegroundColor Cyan
Write-Host "Monitoring for shortcut creation requests..." -ForegroundColor Gray
Write-Host "Press Ctrl+C to stop" -ForegroundColor Yellow
Write-Host ""

# Main monitoring loop
while ($true) {
    Start-Sleep -Milliseconds 200
    
    if (Test-Path $flagFile) {
        try {
            $flag = Get-Content $flagFile -Raw -ErrorAction Stop
            
            if ($flag -eq "CREATE") {
                Write-Host "[$(Get-Date -Format 'HH:mm:ss')] Shortcut request received..." -ForegroundColor Green
                
                # Read request data
                $jsonData = Get-Content $dataFile -Raw
                $request = $jsonData | ConvertFrom-Json
                
                # Determine shortcut location
                $shortcutFolder = switch ($request.location) {
                    "desktop" {
                        [Environment]::GetFolderPath("Desktop")
                    }
                    "sendto" {
                        [Environment]::GetFolderPath("ApplicationData") + "\Microsoft\Windows\SendTo"
                    }
                    default {
                        Split-Path $request.filePath -Parent
                    }
                }
                
                # Determine shortcut name
                if ($request.shortcutName) {
                    $shortcutName = $request.shortcutName
                } else {
                    $scriptName = [System.IO.Path]::GetFileNameWithoutExtension($request.filePath)
                    $shortcutName = $scriptName
                }
                
                # Ensure .lnk extension
                if (-not $shortcutName.EndsWith(".lnk")) {
                    $shortcutName += ".lnk"
                }
                
                $shortcutPath = Join-Path $shortcutFolder $shortcutName
                
                Write-Host "  Creating: $shortcutPath" -ForegroundColor Cyan
                
                # Create shortcut using WScript.Shell COM object
                $WshShell = New-Object -ComObject WScript.Shell
                $shortcut = $WshShell.CreateShortcut($shortcutPath)
                
                # Parse command into target and arguments
                $commandParts = $request.command -split ' ', 2
                $shortcut.TargetPath = "powershell.exe"
                
                if ($commandParts.Count -gt 1) {
                    # Remove "powershell.exe" from arguments
                    $arguments = $commandParts[1]
                    $shortcut.Arguments = $arguments
                }
                
                $shortcut.WorkingDirectory = Split-Path $request.filePath -Parent
                $shortcut.Description = "PowerShell script: $([System.IO.Path]::GetFileName($request.filePath))"
                
                # Set icon to PowerShell icon
                $shortcut.IconLocation = "powershell.exe,0"
                
                $shortcut.Save()
                [System.Runtime.Interopservices.Marshal]::ReleaseComObject($WshShell) | Out-Null
                
                # If Run as Admin is checked, modify the shortcut bytes
                if ($request.runAsAdmin) {
                    Write-Host "  Setting 'Run as Administrator' flag..." -ForegroundColor Cyan
                    
                    # Read the .lnk file as bytes
                    $bytes = [System.IO.File]::ReadAllBytes($shortcutPath)
                    
                    # The byte at position 21 (0x15) controls the shortcut flags
                    # Setting bit 5 (0x20) enables "Run as administrator"
                    if ($bytes[21] -band 0x20) {
                        # Already set
                    } else {
                        $bytes[21] = $bytes[21] -bor 0x20
                        [System.IO.File]::WriteAllBytes($shortcutPath, $bytes)
                    }
                }
                
                Write-Host "  ✓ Shortcut created successfully!" -ForegroundColor Green
                Write-Host ""
                
                # Write success response
                Set-Content $pathFile -Value $shortcutPath -NoNewline
                Set-Content $flagFile -Value "DONE" -NoNewline
                
            }
        }
        catch {
            Write-Host "  ✗ Error: $($_.Exception.Message)" -ForegroundColor Red
            Write-Host ""
            
            # Write error response
            $errorMsg = "ERROR:" + $_.Exception.Message
            Set-Content $flagFile -Value $errorMsg -NoNewline
        }
    }
}
