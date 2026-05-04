# Enhanced Writer - SendTo Setup Instructions

## How to Add to Windows "SendTo" Menu

Follow these steps to add Enhanced Writer and Translator to your right-click "SendTo" menu:

### Quick Setup - Enhanced Writer

1. Press `Win + R` to open the Run dialog
2. Type `shell:sendto` and press Enter
3. Create a shortcut in the SendTo folder that opens:
   - **Target:** `"d:\Dropbox\Programming\Ai assisted apps\Enhanced Writer\OpenWithEnhancedWriter.bat"`
   - **Name:** `Enhanced Writer`

### Quick Setup - Translator

1. Press `Win + R` to open the Run dialog
2. Type `shell:sendto` and press Enter
3. Create a shortcut in the SendTo folder that opens:
   - **Target:** `"d:\Dropbox\Programming\Ai assisted apps\Enhanced Writer\OpenWithTranslator.bat"`
   - **Name:** `Translate Text`

### Method 2: Detailed Steps

#### For Enhanced Writer:
1. Open File Explorer
2. Navigate to: `%APPDATA%\Microsoft\Windows\SendTo`
   - Or press `Win + R`, type `shell:sendto`, and press Enter
3. Right-click in the folder → New → Shortcut
4. For the location, browse to and select:
   `OpenWithEnhancedWriter.bat`
5. Name it "Enhanced Writer"
6. Click Finish

#### For Translator:
1. In the same SendTo folder
2. Right-click → New → Shortcut
3. For the location, browse to and select:
   `OpenWithTranslator.bat`
4. Name it "Translate Text"
5. Click Finish

### How to Use

Once set up, you can:

**Enhanced Writer:**
1. Right-click any .txt or .html file
2. Select "Send to" → "Enhanced Writer"
3. The file opens automatically with full editing capabilities

**Translator:**
1. Right-click any .txt file
2. Select "Send to" → "Translate Text"
3. The text loads in the Translator ready to translate into multiple languages

### Integration with Enhanced Writer

When working in Enhanced Writer:
- **Select text** in the editor
- Click the **"Translator"** button
- The selected text (or all text if nothing selected) opens in the Translator
- This works great for translating portions of your document!

### Supported File Types

- `.txt` - Plain text files (opens as plain text)
- `.html` or `.htm` - HTML files (opens with formatting preserved)
- The path is saved such that it can be imported by button-click. Browsers do NOT allow the full path statement of passed/dropped files.

### Alternative Methods

You can also:
- **Drag & drop** files directly onto the Enhanced Writer window
- Use the **Open TXT** or **Open DOC** buttons in the toolbar
- Double-click `QuickText.html` and use the file buttons

---

**Note:** The first time you use this, Windows might ask you to confirm running the batch file. This is normal security behavior.
