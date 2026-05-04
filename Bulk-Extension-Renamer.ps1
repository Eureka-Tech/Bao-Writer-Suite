#requires -version 5.1

<#
.SYNOPSIS
    Bulk file extension renamer - drag files onto the shortcut to rename their extensions
.DESCRIPTION
    Drag one or more files onto this script's shortcut. You'll be prompted for the new extension,
    and all files will be renamed in-place (same folder) without Windows extension warnings.
.NOTES
    Author: Enhanced Writer Tools
    Date: 2026-04-11
#>

# ============================
# USER SETTINGS
# ============================

# Show console window? (false = hidden, true = visible for debugging)
$ShowConsole = $false

# Sound feedback
$EnableSounds = $true

# ============================
# FUNCTIONS
# ============================

function Show-InputBox {
    param(
        [string]$Message,
        [string]$Title,
        [string]$DefaultValue = ""
    )
    
    Add-Type -AssemblyName Microsoft.VisualBasic
    return [Microsoft.VisualBasic.Interaction]::InputBox($Message, $Title, $DefaultValue)
}

function Show-MessageBox {
    param(
        [string]$Message,
        [string]$Title,
        [string]$Icon = "Information"
    )
    
    Add-Type -AssemblyName System.Windows.Forms
    $iconType = switch ($Icon) {
        "Error"       { [System.Windows.Forms.MessageBoxIcon]::Error }
        "Warning"     { [System.Windows.Forms.MessageBoxIcon]::Warning }
        "Information" { [System.Windows.Forms.MessageBoxIcon]::Information }
        default       { [System.Windows.Forms.MessageBoxIcon]::Information }
    }
    
    [System.Windows.Forms.MessageBox]::Show($Message, $Title, 
        [System.Windows.Forms.MessageBoxButtons]::OK, $iconType)
}

function Play-BeepSuccess {
    if ($EnableSounds) {
        [console]::beep(1200, 100)
        Start-Sleep -Milliseconds 50
        [console]::beep(1400, 100)
    }
}

function Play-BeepError {
    if ($EnableSounds) {
        [console]::beep(400, 300)
    }
}

# ============================
# MAIN SCRIPT
# ============================

# Check if files were dropped
if ($args.Count -eq 0) {
    Play-BeepError
    Show-MessageBox -Message "No files detected.`n`nDrag one or more files onto this script's shortcut to rename their extensions." `
                    -Title "Bulk Extension Renamer" -Icon "Warning"
    exit
}

# Filter to only actual files (not folders)
$files = $args | Where-Object { Test-Path $_ -PathType Leaf }

if ($files.Count -eq 0) {
    Play-BeepError
    Show-MessageBox -Message "No valid files detected.`n`nOnly files can be renamed (folders are ignored)." `
                    -Title "Bulk Extension Renamer" -Icon "Warning"
    exit
}

# Get current extensions for display
$currentExtensions = $files | ForEach-Object { [System.IO.Path]::GetExtension($_) } | Select-Object -Unique

# Build prompt message
if ($currentExtensions.Count -eq 1) {
    $extInfo = "Current extension: $currentExtensions"
} else {
    $extList = $currentExtensions -join ", "
    $extInfo = "Current extensions: $extList"
}

$promptMsg = "Enter the new extension for $($files.Count) file(s):`n`n$extInfo`n`nNew extension (with or without dot):"

# Prompt for new extension
$newExt = Show-InputBox -Message $promptMsg -Title "Bulk Extension Renamer" -DefaultValue ""

# Check if user cancelled
if ([string]::IsNullOrWhiteSpace($newExt)) {
    Show-MessageBox -Message "Operation cancelled by user." -Title "Cancelled" -Icon "Information"
    exit
}

# Normalize extension (ensure it starts with a dot)
$newExt = $newExt.Trim()
if (-not $newExt.StartsWith(".")) {
    $newExt = ".$newExt"
}

# Validate extension format (no invalid characters)
if ($newExt -match '[\\/:*?"<>|]') {
    Play-BeepError
    Show-MessageBox -Message "Invalid extension: $newExt`n`nExtensions cannot contain: \ / : * ? `" < > |" `
                    -Title "Invalid Extension" -Icon "Error"
    exit
}

# Rename files
$successCount = 0
$errorCount = 0
$errors = @()

foreach ($file in $files) {
    try {
        $fileInfo = Get-Item -LiteralPath $file
        $directory = $fileInfo.DirectoryName
        $baseName = [System.IO.Path]::GetFileNameWithoutExtension($fileInfo.Name)
        $newName = "$baseName$newExt"
        $newPath = Join-Path $directory $newName
        
        # Check if target already exists
        if ((Test-Path -LiteralPath $newPath) -and ($newPath -ne $file)) {
            $errors += "File already exists: $newName"
            $errorCount++
            continue
        }
        
        # Rename the file (bypasses Windows extension warning)
        Rename-Item -LiteralPath $file -NewName $newName -Force -ErrorAction Stop
        $successCount++
        
    } catch {
        $errors += "Failed to rename $($fileInfo.Name): $($_.Exception.Message)"
        $errorCount++
    }
}

# Build result message
$resultMsg = "Extension Rename Complete!`n`n"
$resultMsg += "Successfully renamed: $successCount file(s)`n"

if ($errorCount -gt 0) {
    $resultMsg += "Failed: $errorCount file(s)`n`n"
    $resultMsg += "Errors:`n" + ($errors -join "`n")
    Play-BeepError
    Show-MessageBox -Message $resultMsg -Title "Bulk Extension Renamer - Partial Success" -Icon "Warning"
} else {
    Play-BeepSuccess
    Show-MessageBox -Message $resultMsg -Title "Bulk Extension Renamer - Success" -Icon "Information"
}
