# 🚀 Premium Local Host Developer Dashboard (Laragon / XAMPP)
<img width="1300" height="852" alt="Screenshot 2026-05-31 133757" src="https://github.com/user-attachments/assets/dc799b52-9a55-4327-bd95-f69846614626" />


A premium, highly interactive, and beautiful single-file **Localhost Developer Dashboard** designed to replace the standard, boring default index pages of local server suites like Laragon and XAMPP.

Developed by [**Fattain Naime**](https://iamnaime.info.bd).

---

## 🎨 Overview & Why It Exists

Standard local development server index pages are often generic, dull, and provide very little utility beyond basic links. This project transforms your web root (`C:\laragon\www\index.php` or `htdocs/index.php`) into a **premium visual developer console**. It doesn't just list folders; it analyzes them on-the-fly to extract technical profiles, git configurations, modification times, and developer shortcuts.

Designed with **glassmorphism**, floating ambient animation blobs, responsive fluid grids, and a **Light/Dark mode switcher** with zero heavy backend frameworks required.

---

## ✨ Features & Capabilities

### 🔍 1. Smart Project Auto-Discovery
Every time you create a new directory inside your web root, it is immediately registered on refresh. The dashboard automatically scans files to enrich the directory details.

### 🏷️ 2. Tech Stack Profiling
No more guessing what type of codebase a folder contains. The script inspects subdirectories for structural configuration manifests:
- 📦 **PHP (Composer)**: Displays a purple `PHP (Composer)` badge if `composer.json` is found.
- ⚡ **Node.js**: Displays a pink `Node.js/JS` badge if `package.json` is found.
- 🐘 **PHP Site**: Displays a blue `PHP Site` badge if an `index.php` is detected.
- 🌐 **Static HTML**: Displays a green `Static HTML` badge if an `index.html` file exists.
- 📁 **Empty/General**: Categorizes folders appropriately without clutter.

### 🌿 3. Active Git Detection
Scans each local project folder for a `.git/` repository configuration and appends a dedicated orange **Git** badge with a vector branch icon, helping you identify tracked folders instantly.

### 🕒 4. Human-Readable Modified Stats
Pulls file modified headers (`filemtime`) to output exactly when you last touched a project (e.g. `Just now`, `5m ago`, `2h ago`, `Yesterday`, or standard date formats).

### ⌨️ 5. Keyboard Search Hotkeys & Filters
- **Interactive Tags**: Filter projects instantly with one click: `All`, `Git`, `PHP (Composer)`, `Node.js`, or `Static HTML`.
- **Keyboard Shortcut**: Press `/` anywhere on the dashboard to immediately focus the filter input. Press `Escape` to clear.

### 💻 6. Direct VS Code Integration
Includes a premium **VS Code** action button on every card utilizing the `vscode://file/{path}` protocol scheme. Click to launch the local folder directly inside VS Code from your web browser!

---

## 🛠️ Installation & How to Use

Setting up your new dev playground takes less than 30 seconds:

1. **Download the File**:
   Copy the `index.php` file contents.

2. **Locate your Web Root**:
   - **Laragon**: `C:\laragon\www\`
   - **XAMPP**: `C:\xampp\htdocs\`
   - **MAMP / Linux**: your default public `html/` directory.

3. **Deploy**:
   Rename your existing index file to `index_backup.php` (if you wish to keep it) and save this file directly as `index.php` in your web root.

4. **Run**:
   Open [http://localhost](http://localhost) in your web browser.

---

## ⚠️ Limitations & Technical Scope

- **Single-Level Depth**: To maintain ultra-fast page response times, the script only scans root-level folders of your web root. It does not recursively traverse nested folders.
- **Local Protocol Bounds**: The "VS Code" button relies on the local browser protocol handler. You may need to authorize the browser to launch VS Code on the first click.
- **VHost Routing**: The `VHost` link assumes standard virtual host formatting (`http://project-name.test`). Ensure your virtual host mapping and hosts file loops are active (Laragon handles this automatically, XAMPP requires manual Apache setup).

---

## ⚙️ Customization

Inside [index.php](file:///C:/laragon/www/index.php), you can configure standard array exclusions or server parameters at the top of the file:

```php
// --- Configuration --------------------------------------------------------
$root = __DIR__;
$exclude = [
    '.', '..', 'info', 'phpmyadmin', '.git', '.github', '.idea', '.vscode',
    'node_modules', 'vendor', 'tmp', 'temp', 'logs', 'log', 'xampp', 'img'
];
$showHidden = false; // Set to true to list dot-directories
$hostname = 'localhost';
$vhostTld = 'test';  // Change if using another TLD (e.g. "localhost", "dev", "test")
```

---

## ✒️ Developer & Attribution

- **Developed By**: [Fattain Naime](https://iamnaime.info.bd)
- **Built For**: The developer community, looking to elevate their local dev environment aesthetics and efficiency.
