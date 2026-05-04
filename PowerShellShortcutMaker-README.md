# PowerShell Shortcut Maker

A user-friendly tool to create Windows shortcuts for PowerShell scripts with customizable options.

## Features

- **Drag & Drop Interface** - Simply drag a .ps1 file onto the interface
- **Customizable Options**:
  - ✅ Execution Policy Bypass
  - ✅ Hide Console Window  
  - ✅ No Profile (faster startup)
  - ✅ Keep Console Open (for debugging)
  - ✅ Run as Administrator
  - ✅ Custom script arguments
- **Flexible Output Locations**:
  - Same folder as script
  - Desktop
  - Windows SendTo folder
- **Custom Shortcut Names** - Optional custom naming

## Installation

### Quick Start

1. Double-click `LaunchPowerShellShortcutMaker.bat` or `LaunchPowerShellShortcutMaker.ps1`
2. The tool will open in your default browser
3. Drag a .ps1 file onto the interface and configure your options

### SendTo Integration (Recommended)

To add "Create PowerShell Shortcut" to your right-click SendTo menu:

#### Method 1: Automatic (Easy)

1. Right-click `LaunchPowerShellShortcutMaker.bat`
2. Select "Create shortcut"
3. Press `Win + R`, type `shell:sendto`, press Enter
4. Move the shortcut into the SendTo folder that opens
5. Rename it to "Create PowerShell Shortcut"

Now you can:
- Right-click any .ps1 file → Send To → Create PowerShell Shortcut

#### Method 2: Command Line

Open PowerShell and run:

```powershell
$toolPath = "FULL\PATH\TO\LaunchPowerShellShortcutMaker.bat"
$sendToFolder = [Environment]::GetFolderPath("ApplicationData") + "\Microsoft\Windows\SendTo"
$shortcutPath = Join-Path $sendToFolder "Create PowerShell Shortcut.lnk"

$WshShell = New-Object -ComObject WScript.Shell
$shortcut = $WshShell.CreateShortcut($shortcutPath)
$shortcut.TargetPath = $toolPath
$shortcut.WorkingDirectory = Split-Path $toolPath -Parent
$shortcut.Description = "Create PowerShell Shortcut"
$shortcut.Save()

Write-Host "SendTo shortcut created!" -ForegroundColor Green
```

Replace `FULL\PATH\TO\` with the actual path to your Enhanced Writer folder.

### Open With Integration

To add this tool to the "Open With" menu for .ps1 files:

1. Right-click any .ps1 file
2. Select "Open with" → "Choose another app"
3. Click "More apps" → Scroll down and click "Look for another app on this PC"
4. Navigate to your Enhanced Writer folder
5. Select `OpenWithPowerShellShortcutMaker.bat`
6. Optionally check "Always use this app to open .ps1 files" if desired

## Usage

### Basic Usage

1. Launch the tool (double-click `LaunchPowerShellShortcutMaker.bat`)
2. Drag a .ps1 file onto the drop zone
3. Configure your options:
   - Check/uncheck PowerShell options as needed
   - Add custom arguments if your script requires parameters
   - Choose where to save the shortcut
   - Optionally provide a custom name
4. Click "Create Shortcut"

### Use Cases

#### Case 1: Hidden Background Script (TSR/Service)
Perfect for scripts like Monitor-Change.ps1 that run in the system tray:
- ✅ Execution Policy Bypass
- ✅ Hide Console Window
- ⬜ No Profile
- ⬜ Keep Console Open
- ⬜ Run as Administrator

#### Case 2: Debugging a Script
When you want to see output and errors:
- ✅ Execution Policy Bypass
- ⬜ Hide Console Window
- ⬜ No Profile
- ✅ Keep Console Open (keeps console visible after script ends)
- ⬜ Run as Administrator

#### Case 3: Admin Tools
For scripts that need elevated privileges:
- ✅ Execution Policy Bypass
- ✅ Hide Console Window (or unchecked to see output)
- ⬜ No Profile
- ⬜ Keep Console Open
- ✅ Run as Administrator

#### Case 4: Fast Startup Utility
For frequently-run simple scripts:
- ✅ Execution Policy Bypass
- ✅ Hide Console Window
- ✅ No Profile (skips loading profile for faster startup)
- ⬜ Keep Console Open
- ⬜ Run as Administrator

### Custom Arguments Examples

If your script accepts parameters, add them in the "Custom Arguments" field:

```powershell
# Script with named parameters
-WatchFolder "C:\MyFolder" -OutputFolder "C:\Output"

# Script with positional parameters
"C:\MyFolder" "C:\Output"

# Script with switches and values
-Verbose -LogLevel Debug -MaxFiles 100
```

### Output Locations

- **Same folder as script**: Creates shortcut next to the .ps1 file
- **Desktop**: Creates shortcut on your Desktop
- **SendTo folder**: Creates shortcut in Windows SendTo menu (appears when you right-click files)

## How It Works

The tool consists of two parts:

1. **HTML Interface** (`PowerShellShortcutMaker.html`)
   - Modern, user-friendly web interface
   - Runs in your default browser
   - Handles file selection and option configuration

2. **PowerShell Backend** (`PowerShellShortcutMaker-Backend.ps1`)
   - Runs hidden in the background
   - Creates the actual .lnk shortcut files
   - Uses WScript.Shell COM object for shortcut creation
   - Modifies shortcut bytes to enable "Run as Administrator"

Communication happens through temporary flag files in your system temp folder.

## Troubleshooting

### "Script cannot be loaded because running scripts is disabled"

Run this in PowerShell as Administrator:
```powershell
Set-ExecutionPolicy -ExecutionPolicy RemoteSigned -Scope CurrentUser
```

### Shortcut doesn't appear

- Check that the target location exists and is writable
- Try creating the shortcut in "Same folder as script" first to test
- Ensure the backend service is running (check Task Manager for hidden PowerShell processes)

### "Run as Administrator" doesn't work

The tool modifies the .lnk file bytes to set the admin flag. If this doesn't work:
1. Right-click the created shortcut
2. Select Properties → Advanced
3. Manually check "Run as administrator"

## Files

- `PowerShellShortcutMaker.html` - Main HTML interface
- `PowerShellShortcutMaker-Backend.ps1` - Backend service for creating shortcuts
- `LaunchPowerShellShortcutMaker.bat` - Batch launcher
- `LaunchPowerShellShortcutMaker.ps1` - PowerShell launcher
- `OpenWithPowerShellShortcutMaker.bat` - Open With integration (batch)
- `OpenWithPowerShellShortcutMaker.ps1` - Open With integration (PowerShell)
- `PowerShellShortcutMaker-README.md` - This file

## Tips

- **Default Settings**: The tool starts with "Execution Policy Bypass" and "Hide Console Window" checked - these are the most common options for deployment shortcuts
- **Testing**: Create shortcuts on your Desktop first to test, then recreate in your desired location
- **Hidden Scripts**: For TSR/background scripts, always use "Hide Console Window"
- **Debugging**: Temporarily uncheck "Hide Console Window" and check "Keep Console Open" to see errors
- **SendTo Power User Tip**: Once you add shortcuts to the SendTo folder, you can create shortcuts for multiple .ps1 files at once by selecting them all, right-clicking, and using SendTo

## Author

Created as part of the Enhanced Writer tool suite.

## Version

1.0.0 - Initial Release (April 2026)
