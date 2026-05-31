<?php
declare(strict_types=1);

/**
 * Premium Dynamic Dev Dashboard & Directory Index
 * Drop this file in your Laragon web root (C:\laragon\www\index.php).
 * It dynamically discovers subdirectories, processes project metadata (Git, Composer, NPM),
 * and provides responsive styling with instant client-side search, tags, and theme control.
 */

// ─── 1. CONFIGURATION ────────────────────────────────────────────────────────
$root = __DIR__;
$exclude = [
    '.', '..', 'info', 'phpmyadmin', '.git', '.github', '.idea', '.vscode',
    'node_modules', 'vendor', 'tmp', 'temp', 'logs', 'log', 'xampp', 'img'
];
$showHidden = false; // Set to true to list dot-directories
$hostname = 'localhost';
$vhostTld = 'test';  // Change if using another TLD (e.g. "localhost", "dev", "test")

// ─── 2. RUNTIME HELPERS ──────────────────────────────────────────────────────
function list_dirs(string $root, array $exclude, bool $showHidden): array {
    if (!is_dir($root)) return [];
    
    $all = array_filter(scandir($root), function ($item) use ($root) {
        return is_dir($root . DIRECTORY_SEPARATOR . $item);
    });

    $dirs = array_values(array_filter($all, function ($d) use ($exclude, $showHidden) {
        if (in_array($d, $exclude, true)) return false;
        if (!$showHidden && str_starts_with($d, '.')) return false;
        return true;
    }));

    natcasesort($dirs);
    return array_values($dirs);
}

function get_project_meta(string $path): array {
    $meta = [
        'has_git' => file_exists($path . DIRECTORY_SEPARATOR . '.git'),
        'mtime' => file_exists($path) ? filemtime($path) : time(),
        'has_npm' => file_exists($path . DIRECTORY_SEPARATOR . 'package.json'),
        'has_composer' => file_exists($path . DIRECTORY_SEPARATOR . 'composer.json'),
        'index_file' => null,
        'type' => 'Static HTML',
        'type_class' => 'badge-static'
    ];
    
    $candidates = ['index.php', 'index.html', 'index.htm'];
    foreach ($candidates as $f) {
        if (file_exists($path . DIRECTORY_SEPARATOR . $f)) {
            $meta['index_file'] = $f;
            break;
        }
    }
    
    if ($meta['has_composer']) {
        $meta['type'] = 'PHP (Composer)';
        $meta['type_class'] = 'badge-composer';
    } elseif ($meta['has_npm']) {
        $meta['type'] = 'Node.js/JS';
        $meta['type_class'] = 'badge-npm';
    } elseif ($meta['index_file']) {
        if (str_ends_with($meta['index_file'], '.php')) {
            $meta['type'] = 'PHP Site';
            $meta['type_class'] = 'badge-php';
        } else {
            $meta['type'] = 'Static HTML';
            $meta['type_class'] = 'badge-static';
        }
    } else {
        $meta['type'] = 'Empty Directory';
        $meta['type_class'] = 'badge-empty';
    }
    
    return $meta;
}

function format_time_ago(int $timestamp): string {
    $diff = time() - $timestamp;
    if ($diff < 5) return 'Just now';
    if ($diff < 60) return $diff . 's ago';
    if ($diff < 3600) return round($diff / 60) . 'm ago';
    if ($diff < 86400) return round($diff / 3600) . 'h ago';
    if ($diff < 2592000) return round($diff / 86400) . 'd ago';
    return date('M j, Y', $timestamp);
}

$dirs = list_dirs($root, $exclude, $showHidden);

// Server properties for diagnostic badges
$phpVersion = PHP_VERSION;
$serverSoftware = $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown Web Server';
$osProfile = PHP_OS_FAMILY . ' (' . php_uname('r') . ')';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="dark light">
    <script>
        (function(){
            try {
                var theme = localStorage.getItem('op-laragon-theme') || 'dark';
                document.documentElement.setAttribute('data-theme', theme);
            } catch(e){}
        })();
    </script>
    <title>Localhost Playground · Dev Hub</title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-color: #080c16;
            --card-bg: rgba(17, 24, 43, 0.7);
            --card-hover-bg: rgba(22, 32, 57, 0.85);
            --border-color: rgba(255, 255, 255, 0.08);
            --border-hover: rgba(108, 92, 231, 0.35);
            --text-main: #f3f4f6;
            --text-muted: #9ca3af;
            --primary: #6c5ce7;
            --primary-glow: rgba(108, 92, 231, 0.25);
            --accent: #00cec9;
            --accent-glow: rgba(0, 206, 201, 0.2);
            --success: #10b981;
            --badge-bg: rgba(255, 255, 255, 0.04);
            --glass-blur: blur(16px);
            --font-main: 'Plus Jakarta Sans', sans-serif;
            --font-mono: 'JetBrains Mono', monospace;
        }

        [data-theme="light"] {
            --bg-color: #f5f7fa;
            --card-bg: rgba(255, 255, 255, 0.8);
            --card-hover-bg: rgba(255, 255, 255, 0.95);
            --border-color: rgba(15, 23, 42, 0.08);
            --border-hover: rgba(108, 92, 231, 0.25);
            --text-main: #0f172a;
            --text-muted: #64748b;
            --primary: #6c5ce7;
            --primary-glow: rgba(108, 92, 231, 0.15);
            --accent: #00b894;
            --accent-glow: rgba(0, 184, 148, 0.15);
            --success: #059669;
            --badge-bg: rgba(15, 23, 42, 0.03);
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: var(--font-main);
            background-color: var(--bg-color);
            color: var(--text-main);
            min-height: 100vh;
            overflow-x: hidden;
            display: flex;
            flex-direction: column;
            position: relative;
        }

        /* --- Glowing Background Animation --- */
        .bg-glow-container {
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            z-index: -1;
            overflow: hidden;
            pointer-events: none;
        }

        .bg-blob {
            position: absolute;
            border-radius: 50%;
            filter: blur(100px);
            opacity: 0.18;
            animation: float 25s infinite alternate ease-in-out;
        }
        [data-theme="light"] .bg-blob {
            opacity: 0.12;
            filter: blur(80px);
        }

        .blob-1 {
            width: 600px; height: 600px;
            background: radial-gradient(circle, var(--primary) 0%, transparent 70%);
            top: -10%; right: -5%;
            animation-duration: 22s;
        }

        .blob-2 {
            width: 500px; height: 500px;
            background: radial-gradient(circle, var(--accent) 0%, transparent 70%);
            bottom: -15%; left: -5%;
            animation-duration: 28s;
        }

        @keyframes float {
            0% { transform: translate(0, 0) scale(1); }
            100% { transform: translate(60px, 40px) scale(1.08); }
        }

        /* --- Custom Navigation Header --- */
        header {
            border-bottom: 1px solid var(--border-color);
            background: rgba(8, 12, 22, 0.4);
            backdrop-filter: var(--glass-blur);
            position: sticky;
            top: 0;
            z-index: 50;
        }
        [data-theme="light"] header {
            background: rgba(245, 247, 250, 0.6);
        }

        .header-inner {
            max-width: 1280px;
            margin: 0 auto;
            padding: 16px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }

        .logo-group {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: var(--text-main);
        }

        .logo-icon {
            width: 38px; height: 38px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--accent) 100%);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-weight: 800;
            font-size: 18px;
            box-shadow: 0 4px 14px var(--primary-glow);
        }

        .logo-text {
            font-size: 18px;
            font-weight: 800;
            letter-spacing: -0.5px;
        }

        .logo-badge {
            font-size: 10px;
            background: var(--badge-bg);
            border: 1px solid var(--border-color);
            padding: 2px 8px;
            border-radius: 6px;
            color: var(--text-muted);
            font-weight: 600;
        }

        .nav-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .nav-btn {
            background: var(--badge-bg);
            border: 1px solid var(--border-color);
            color: var(--text-muted);
            padding: 8px 16px;
            border-radius: 9px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s ease;
        }

        .nav-btn:hover {
            color: var(--text-main);
            border-color: var(--primary);
            background: rgba(108, 92, 231, 0.08);
            transform: translateY(-1px);
        }

        .theme-btn {
            width: 38px; height: 38px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 9px;
            background: var(--badge-bg);
            border: 1px solid var(--border-color);
            color: var(--text-muted);
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .theme-btn:hover {
            color: var(--text-main);
            border-color: var(--primary);
            background: rgba(108, 92, 231, 0.08);
        }

        .theme-btn .sun { display: none; }
        [data-theme="light"] .theme-btn .sun { display: inline; }
        [data-theme="light"] .theme-btn .moon { display: none; }

        /* --- Main Content Section --- */
        main {
            max-width: 1280px;
            width: 100%;
            margin: 0 auto;
            padding: 32px 24px;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            gap: 32px;
        }

        /* --- Diagnostics Grid Banner --- */
        .system-banner {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 16px;
        }

        .sys-card {
            background: var(--card-bg);
            backdrop-filter: var(--glass-blur);
            border: 1px solid var(--border-color);
            padding: 16px 20px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            gap: 16px;
            transition: border-color 0.2s ease;
        }

        .sys-card:hover {
            border-color: rgba(255, 255, 255, 0.12);
        }
        [data-theme="light"] .sys-card:hover {
            border-color: rgba(15, 23, 42, 0.15);
        }

        .sys-icon-wrap {
            width: 44px; height: 44px;
            border-radius: 12px;
            background: var(--badge-bg);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary);
            border: 1px solid var(--border-color);
        }

        .sys-details {
            display: flex;
            flex-direction: column;
        }

        .sys-label {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: var(--text-muted);
            font-weight: 700;
            margin-bottom: 2px;
        }

        .sys-value {
            font-size: 15px;
            font-weight: 700;
            color: var(--text-main);
        }

        /* --- Toolbar System (Search & Filters) --- */
        .toolbar {
            background: var(--card-bg);
            backdrop-filter: var(--glass-blur);
            border: 1px solid var(--border-color);
            border-radius: 20px;
            padding: 20px;
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .search-row {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            width: 100%;
        }

        .search-box-wrap {
            flex: 1 1 300px;
            position: relative;
        }

        .search-input {
            width: 100%;
            padding: 14px 16px 14px 44px;
            border-radius: 12px;
            border: 1px solid var(--border-color);
            background: rgba(0,0,0,0.15);
            color: var(--text-main);
            font-family: var(--font-main);
            font-size: 14px;
            outline: none;
            transition: all 0.2s ease;
        }
        [data-theme="light"] .search-input {
            background: rgba(255, 255, 255, 0.5);
        }

        .search-input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 16px var(--primary-glow);
            background: rgba(0,0,0,0.25);
        }
        [data-theme="light"] .search-input:focus {
            background: #fff;
        }

        .search-icon {
            position: absolute;
            left: 16px; top: 50%;
            transform: translateY(-50%);
            width: 16px; height: 16px;
            color: var(--text-muted);
            pointer-events: none;
        }

        .hotkey-badge {
            position: absolute;
            right: 16px; top: 50%;
            transform: translateY(-50%);
            font-family: var(--font-mono);
            font-size: 11px;
            background: var(--badge-bg);
            border: 1px solid var(--border-color);
            padding: 2px 6px;
            border-radius: 4px;
            color: var(--text-muted);
            pointer-events: none;
        }

        .filter-row {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            align-items: center;
        }

        .filter-label {
            font-size: 12px;
            font-weight: 700;
            color: var(--text-muted);
            margin-right: 4px;
        }

        .chip-btn {
            background: var(--badge-bg);
            border: 1px solid var(--border-color);
            color: var(--text-muted);
            padding: 6px 14px;
            border-radius: 8px;
            font-size: 12.5px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.15s ease;
        }

        .chip-btn:hover {
            color: var(--text-main);
            border-color: var(--primary);
        }

        .chip-btn.active {
            background: var(--primary);
            color: #fff;
            border-color: var(--primary);
            box-shadow: 0 4px 12px var(--primary-glow);
        }

        /* --- Projects Grid --- */
        .project-section-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 8px;
        }

        .section-title {
            font-size: 20px;
            font-weight: 800;
            letter-spacing: -0.4px;
        }

        .section-meta {
            font-size: 13px;
            color: var(--text-muted);
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
        }

        .card {
            background: var(--card-bg);
            backdrop-filter: var(--glass-blur);
            border: 1px solid var(--border-color);
            border-radius: 20px;
            padding: 22px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 20px;
            transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }

        .card:hover {
            transform: translateY(-3px);
            border-color: var(--border-hover);
            background: var(--card-hover-bg);
            box-shadow: 0 10px 24px var(--primary-glow);
        }

        .card-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
        }

        .card-title-wrap {
            display: flex;
            flex-direction: column;
            gap: 4px;
            min-width: 0;
        }

        .card-name {
            font-size: 17px;
            font-weight: 700;
            color: var(--text-main);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .card-path {
            font-size: 11px;
            color: var(--text-muted);
            font-family: var(--font-mono);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .card-icon {
            width: 42px; height: 42px;
            border-radius: 10px;
            background: var(--badge-bg);
            border: 1px solid var(--border-color);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary);
            flex-shrink: 0;
        }

        .badge-row {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }

        .p-badge {
            font-size: 11px;
            font-weight: 600;
            padding: 4px 8px;
            border-radius: 6px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            border: 1px solid transparent;
        }

        .badge-composer { background: rgba(108, 92, 231, 0.08); color: #a5b4fc; border-color: rgba(108, 92, 231, 0.15); }
        .badge-npm { background: rgba(244, 63, 94, 0.08); color: #fda4af; border-color: rgba(244, 63, 94, 0.15); }
        .badge-php { background: rgba(59, 130, 246, 0.08); color: #93c5fd; border-color: rgba(59, 130, 246, 0.15); }
        .badge-static { background: rgba(16, 185, 129, 0.08); color: #6ee7b7; border-color: rgba(16, 185, 129, 0.15); }
        .badge-empty { background: rgba(100, 116, 139, 0.08); color: #cbd5e1; border-color: rgba(100, 116, 139, 0.15); }

        [data-theme="light"] .badge-composer { color: #4338ca; }
        [data-theme="light"] .badge-npm { color: #be123c; }
        [data-theme="light"] .badge-php { color: #1d4ed8; }
        [data-theme="light"] .badge-static { color: #047857; }
        [data-theme="light"] .badge-empty { color: #475569; }

        .git-badge {
            background: rgba(249, 115, 22, 0.08);
            color: #fdba74;
            border-color: rgba(249, 115, 22, 0.2);
        }
        [data-theme="light"] .git-badge { color: #c2410c; }

        .mtime-text {
            font-size: 11px;
            color: var(--text-muted);
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .card-actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            border-top: 1px solid var(--border-color);
            padding-top: 16px;
        }

        .action-btn {
            padding: 8px 12px;
            font-size: 12px;
            font-weight: 700;
            border-radius: 8px;
            text-align: center;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }

        .btn-open {
            background: var(--primary);
            color: #fff;
            box-shadow: 0 4px 10px var(--primary-glow);
        }

        .btn-open:hover {
            opacity: 0.9;
            transform: translateY(-1px);
        }

        .btn-vhost {
            background: var(--badge-bg);
            border: 1px solid var(--border-color);
            color: var(--text-main);
        }

        .btn-vhost:hover {
            border-color: var(--accent);
            background: rgba(0, 206, 201, 0.05);
            transform: translateY(-1px);
        }

        .btn-vscode {
            grid-column: span 2;
            background: rgba(0, 102, 204, 0.08);
            border: 1px solid rgba(0, 102, 204, 0.2);
            color: #93c5fd;
        }
        [data-theme="light"] .btn-vscode {
            color: #0066cc;
        }

        .btn-vscode:hover {
            background: rgba(0, 102, 204, 0.15);
            border-color: rgba(0, 102, 204, 0.3);
            transform: translateY(-1px);
        }

        /* --- Server Guides/Tips Accordion --- */
        .tips-section {
            background: var(--card-bg);
            backdrop-filter: var(--glass-blur);
            border: 1px solid var(--border-color);
            border-radius: 20px;
            padding: 24px;
        }

        .tips-title {
            font-size: 16px;
            font-weight: 800;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .tips-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            font-size: 12.5px;
            color: var(--text-muted);
            line-height: 1.6;
        }

        .tip-cell strong {
            color: var(--text-main);
            display: block;
            margin-bottom: 4px;
        }

        /* --- Footer --- */
        footer {
            border-top: 1px solid var(--border-color);
            padding: 32px 24px;
            text-align: center;
            font-size: 12px;
            color: var(--text-muted);
            margin-top: auto;
            background: rgba(8, 12, 22, 0.3);
        }
        [data-theme="light"] footer {
            background: rgba(245, 247, 250, 0.3);
        }

        footer code {
            font-family: var(--font-mono);
            font-size: 11px;
            background: var(--badge-bg);
            padding: 2px 6px;
            border-radius: 4px;
            color: var(--text-main);
        }

        /* --- Empty Search State --- */
        .empty-state {
            grid-column: 1 / -1;
            padding: 60px 20px;
            text-align: center;
            background: var(--card-bg);
            border-radius: 20px;
            border: 1px dashed var(--border-color);
            display: none;
        }

        .empty-state p {
            color: var(--text-muted);
            font-size: 14px;
        }

        /* --- SVG Icons --- */
        .icon {
            display: inline-block;
            width: 1.2em;
            height: 1.2em;
            stroke-width: 0;
            stroke: currentColor;
            fill: currentColor;
            vertical-align: middle;
        }
    </style>
</head>
<body>

    <!-- Glowing Background blobs -->
    <div class="bg-glow-container">
        <div class="bg-blob blob-1"></div>
        <div class="bg-blob blob-2"></div>
    </div>

    <!-- Sticky Navigation Bar -->
    <header>
        <div class="header-inner">
            <a href="http://localhost" class="logo-group">
                <div class="logo-icon">LH</div>
                <div class="logo-text">localhost</div>
                <span class="logo-badge"><?php echo count($dirs); ?> projects</span>
            </a>
            <div class="nav-actions">
                <a href="/info/phpinfo.php" class="nav-btn">
                    <svg class="icon" viewBox="0 0 24 24" style="width:15px;height:15px;"><path d="M19.14 12.94c.04-.3.06-.61.06-.94 0-.32-.02-.64-.07-.94l2.03-1.58c.18-.14.23-.41.12-.61l-1.92-3.32c-.12-.22-.37-.29-.59-.22l-2.39.96c-.5-.38-1.03-.7-1.62-.94l-.36-2.54c-.04-.24-.24-.41-.48-.41h-3.84c-.24 0-.43.17-.47.41l-.36 2.54c-.59.24-1.13.57-1.62.94l-2.39-.96c-.22-.08-.47 0-.59.22L2.74 8.87c-.12.21-.08.47.12.61l2.03 1.58c-.05.3-.09.63-.09.94s.02.64.07.94l-2.03 1.58c-.18.14-.23.41-.12.61l1.92 3.32c.12.22.37.29.59.22l2.39-.96c.5.38 1.03.7 1.62.94l.36 2.54c.05.24.24.41.48.41h3.84c.24 0 .44-.17.47-.41l.36-2.54c.59-.24 1.13-.56 1.62-.94l2.39.96c.22.08.47 0 .59-.22l1.92-3.32c.12-.22.07-.47-.12-.61l-2.01-1.58zM12 15.6c-1.98 0-3.6-1.62-3.6-3.6s1.62-3.6 3.6-3.6 3.6 1.62 3.6 3.6-1.62 3.6-3.6 3.6z"/></svg>
                    <span>phpinfo()</span>
                </a>
                <a href="/phpmyadmin/" target="_blank" rel="noopener noreferrer" class="nav-btn">
                    <svg class="icon" viewBox="0 0 24 24" style="width:15px;height:15px;"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 17.93c-3.95-.49-7-3.85-7-7.93 0-.62.08-1.21.21-1.79L9 15v1c0 1.1.9 2 2 2v1.93zm6.9-2.53c-.26-.81-1-1.4-1.9-1.4h-1v-3c0-.55-.45-1-1-1h-6v-2h2c.55 0 1-.45 1-1V7h2c1.1 0 2-.9 2-2v-.41c2.93 1.19 5 4.06 5 7.41 0 2.08-.8 3.97-2.1 5.4z"/></svg>
                    <span>phpMyAdmin</span>
                </a>
                <button class="theme-btn" id="theme-toggle" type="button" aria-label="Toggle light/dark theme" title="Toggle theme">
                    <svg class="moon" viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"/></svg>
                    <svg class="sun" viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M12 17a5 5 0 100-10 5 5 0 000 10zm0-13a1 1 0 011 1v1a1 1 0 11-2 0V5a1 1 0 011-1zm0 14a1 1 0 011 1v1a1 1 0 11-2 0v-1a1 1 0 011-1zM4 12a1 1 0 011-1h1a1 1 0 110 2H5a1 1 0 01-1-1zm14 0a1 1 0 011-1h1a1 1 0 110 2h-1a1 1 0 01-1-1zM6.34 6.34a1 1 0 011.41 0l.71.71A1 1 0 117.05 8.46l-.71-.71a1 1 0 010-1.41zm9.49 9.49a1 1 0 011.41 0l.71.71a1 1 0 11-1.41 1.41l-.71-.71a1 1 0 010-1.41zM17.66 6.34a1 1 0 010 1.41l-.71.71a1 1 0 11-1.41-1.41l.71-.71a1 1 0 011.41 0zM8.46 16.95a1 1 0 010 1.41l-.71.71a1 1 0 11-1.41-1.41l.71-.71a1 1 0 011.41 0z"/></svg>
                </button>
            </div>
        </div>
    </header>

    <!-- Main Section -->
    <main>
        
        <!-- System Info Banner -->
        <section class="system-banner">
            <div class="sys-card">
                <div class="sys-icon-wrap">
                    <svg style="width:20px;height:20px;" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-6h2v6zm0-8h-2V7h2v2z"/></svg>
                </div>
                <div class="sys-details">
                    <span class="sys-label">PHP Runtime</span>
                    <span class="sys-value">PHP <?php echo htmlspecialchars($phpVersion); ?></span>
                </div>
            </div>
            <div class="sys-card">
                <div class="sys-icon-wrap">
                    <svg style="width:20px;height:20px;" viewBox="0 0 24 24" fill="currentColor"><path d="M19 4H5c-1.11 0-2 .9-2 2v12c0 1.1.89 2 2 2h14c1.1 0 2-.9 2-2V6c0-1.1-.89-2-2-2zm-9 14H5V6h5v12zm9 0h-7V6h7v12z"/></svg>
                </div>
                <div class="sys-details">
                    <span class="sys-label">Web Server</span>
                    <span class="sys-value" style="font-size:12.5px;" title="<?php echo htmlspecialchars($serverSoftware); ?>">
                        <?php echo htmlspecialchars(strtok($serverSoftware, ' ')); ?>
                    </span>
                </div>
            </div>
            <div class="sys-card">
                <div class="sys-icon-wrap">
                    <svg style="width:20px;height:20px;" viewBox="0 0 24 24" fill="currentColor"><path d="M20 18c1.1 0 1.99-.9 1.99-2L22 6c0-1.1-.9-2-2-2H4c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2H0v2h24v-2h-4zM4 6h16v10H4V6z"/></svg>
                </div>
                <div class="sys-details">
                    <span class="sys-label">Host OS Profile</span>
                    <span class="sys-value"><?php echo htmlspecialchars($osProfile); ?></span>
                </div>
            </div>
        </section>

        <!-- Dynamic Filter and Search Row -->
        <section class="toolbar">
            <div class="search-row">
                <div class="search-box-wrap">
                    <svg class="search-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                    <input type="search" id="filter-input" class="search-input" placeholder="Search and filter projects by directory name... (Press '/' to focus)" autocomplete="off">
                    <kbd class="hotkey-badge">/</kbd>
                </div>
            </div>
            
            <div class="filter-row">
                <span class="filter-label">Quick Categories:</span>
                <button class="chip-btn active" onclick="setFilterType('all')">All projects</button>
                <button class="chip-btn" onclick="setFilterType('git')">Git repositories</button>
                <button class="chip-btn" onclick="setFilterType('composer')">PHP (Composer)</button>
                <button class="chip-btn" onclick="setFilterType('npm')">Node.js</button>
                <button class="chip-btn" onclick="setFilterType('static')">Static HTML</button>
            </div>
        </section>

        <!-- Projects Grid Section -->
        <section>
            <div class="project-section-header">
                <h2 class="section-title">Local Dev Directories</h2>
                <span class="section-meta">Displaying <span id="count-visible"><?php echo count($dirs); ?></span> of <?php echo count($dirs); ?> total</span>
            </div>
            
            <div class="grid" id="grid">
                <?php if (!$dirs): ?>
                    <div class="empty-state" style="display:block;">
                        <p>No project directories found.</p>
                        <p style="margin-top:6px; font-size:12px;">Create a folder in <code><?php echo htmlspecialchars($root); ?></code> and refresh to get started.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($dirs as $d): ?>
                        <?php 
                        $fullPath = $root . DIRECTORY_SEPARATOR . $d; 
                        $meta = get_project_meta($fullPath);
                        ?>
                        <article class="card" 
                                 data-name="<?php echo htmlspecialchars($d); ?>"
                                 data-git="<?php echo $meta['has_git'] ? 'true' : 'false'; ?>"
                                 data-composer="<?php echo $meta['has_composer'] ? 'true' : 'false'; ?>"
                                 data-npm="<?php echo $meta['has_npm'] ? 'true' : 'false'; ?>"
                                 data-static="<?php echo ($meta['index_file'] && !str_ends_with($meta['index_file'], '.php')) ? 'true' : 'false'; ?>">
                            
                            <div class="card-header">
                                <div class="card-title-wrap">
                                    <h3 class="card-name"><?php echo htmlspecialchars($d); ?></h3>
                                    <span class="card-path" title="<?php echo htmlspecialchars($fullPath); ?>">/<?php echo htmlspecialchars($d); ?></span>
                                </div>
                                <div class="card-icon">
                                    <svg style="width:20px;height:20px;" viewBox="0 0 24 24" fill="currentColor"><path d="M10 4H4c-1.1 0-1.99.9-1.99 2L2 18c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V8c0-1.1-.9-2-2-2h-8l-2-2z"/></svg>
                                </div>
                            </div>

                            <div class="badge-row">
                                <span class="p-badge <?php echo $meta['type_class']; ?>"><?php echo htmlspecialchars($meta['type']); ?></span>
                                <?php if ($meta['has_git']): ?>
                                    <span class="p-badge git-badge">
                                        <svg class="icon" viewBox="0 0 24 24" style="width:11px;height:11px;"><path d="M18.8 11.2c-.4-.4-.9-.4-1.3 0l-3.2 3.2v-4.1c.6-.4.9-1 .9-1.8 0-1.3-1-2.3-2.3-2.3S10.6 7.2 10.6 8.5c0 .8.4 1.4.9 1.8v4.1L8.3 11.2c-.4-.4-.9-.4-1.3 0l-1 1c-.4.4-.4.9 0 1.3l6 6c.2.2.4.3.7.3s.5-.1.7-.3l6-6c.4-.4.4-.9 0-1.3l-1.6-1.5z"/></svg>
                                        git
                                    </span>
                                <?php endif; ?>
                            </div>

                            <div class="mtime-text">
                                <svg class="icon" viewBox="0 0 24 24" style="width:12px;height:12px;"><path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10 10-4.5 10-10S17.5 2 12 2zm4.2 14.2L11 13V7h1.5v5.2l4.7 2.8-.8 1.2z"/></svg>
                                Modified: <?php echo format_time_ago($meta['mtime']); ?>
                            </div>

                            <div class="card-actions">
                                <a href="/<?php echo rawurlencode($d); ?>/" class="action-btn btn-open" title="Open local project folder root link">Open Site</a>
                                <a href="http://<?php echo htmlspecialchars($d . '.' . $vhostTld); ?>/" target="_blank" class="action-btn btn-vhost" title="Open Virtual Host URL">VHost</a>
                                <a href="vscode://file/<?php echo str_replace('\\', '/', $fullPath); ?>/" class="action-btn btn-vscode" title="Open direct folder in VS Code">
                                    <svg class="icon" viewBox="0 0 24 24" style="width:12px;height:12px;"><path d="M23.982 5.23a.51.51 0 00-.203-.36L19.467.458a.512.512 0 00-.693.072L10.16 11.028l-4.73-3.66a.512.512 0 00-.67.042L.211 11.724a.51.51 0 00-.012.723l5.05 5.097-5.068 5.122a.51.51 0 00.012.723l4.549 4.316a.512.512 0 00.67.042l4.73-3.66 8.613 10.5c.18.22.513.251.73.07l4.312-4.412a.51.51 0 00.203-.36V5.23zM3.766 12.083L1.51 9.805l4.341-3.327 2.217 2.215-4.302 3.39zm3.882 5.086l-2.217 2.215L1.09 16.057l2.256-2.278 4.302 3.39zm4.276-2.736l-4.52-3.565 8.948-8.945.064-.064 1.135 1.135L11.924 14.433zm4.52 3.565L11.924 14.43l5.626 5.626-1.135 1.135-.064-.064-4.427-4.427z"/></svg>
                                    VS Code
                                </a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
                
                <div class="empty-state" id="search-empty">
                    <p>No projects match your current filters or query.</p>
                </div>
            </div>
        </section>

        <!-- Development Guides Section -->
        <section class="tips-section">
            <h3 class="tips-title">
                <svg class="icon" viewBox="0 0 24 24" style="color:var(--primary);width:16px;height:16px;"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 17h-2v-2h2v2zm2.07-7.75l-.9.92C13.45 12.9 13 13.5 13 15h-2v-.5c0-1.1.45-2.1 1.17-2.83l1.24-1.26c.37-.36.59-.86.59-1.41 0-1.1-.9-2-2-2s-2 .9-2 2H7c0-2.76 2.24-5 5-5s5 2.24 5 5c0 1.04-.42 1.99-1.07 2.75z"/></svg>
                Local Dev Tips & Tricks
            </h3>
            <div class="tips-grid">
                <div class="tip-cell">
                    <strong>Virtual Hosts Configuration</strong>
                    <span>Laragon configures vhosts automatically on creation. Navigate to your app via <code>http://folder.test</code> (DNS loopback handles routing instantly).</span>
                </div>
                <div class="tip-cell">
                    <strong>Composer Dependencies</strong>
                    <span>Init projects inside folders using <code>composer init</code>. The dash detects <code>composer.json</code> instantly to enrich your dashboard details.</span>
                </div>
                <div class="tip-cell">
                    <strong>Local Databases & SSL</strong>
                    <span>Access standard MySQL ports locally with empty root passwords in sandbox. To secure development local hosts with SSL, trigger <code>Menu -> Apache -> SSL</code> inside Laragon console.</span>
                </div>
            </div>
        </section>
    </main>

    <!-- Footer Area -->
    <footer>
        <p>&copy; <?php echo date('Y'); ?> Local Developer Dashboard. Powered by <code>Laragon</code>. Developed by <a href="https://iamnaime.info.bd"><b>Fattain Naime</b></a></p>
    </footer>

    <!-- Interactive Dash Controllers Script -->
    <script>
        // Set global variables
        const filterInput = document.getElementById('filter-input');
        const grid = document.getElementById('grid');
        const countVisible = document.getElementById('count-visible');
        const searchEmpty = document.getElementById('search-empty');
        
        let currentFilterType = 'all';

        // Set focus hotkey (Press '/' to focus search)
        document.addEventListener('keydown', function(e) {
            if (e.key === '/' && document.activeElement !== filterInput) {
                e.preventDefault();
                filterInput.focus();
            }
            if (e.key === 'Escape' && document.activeElement === filterInput) {
                filterInput.value = '';
                applyFilters();
                filterInput.blur();
            }
        });

        // Event listener for search updates
        filterInput.addEventListener('input', applyFilters);

        // Filter chips switcher
        function setFilterType(type) {
            currentFilterType = type;
            
            // Toggle active states on chip buttons
            document.querySelectorAll('.chip-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            event.target.classList.add('active');
            
            applyFilters();
        }

        // Consolidated Filtering Logic
        function applyFilters() {
            const query = filterInput.value.trim().toLowerCase();
            let visibleCount = 0;
            const cards = grid.querySelectorAll('.card');

            cards.forEach(card => {
                const name = (card.getAttribute('data-name') || '').toLowerCase();
                const isGit = card.getAttribute('data-git') === 'true';
                const isComposer = card.getAttribute('data-composer') === 'true';
                const isNpm = card.getAttribute('data-npm') === 'true';
                const isStatic = card.getAttribute('data-static') === 'true';

                // Check text query matching
                const matchesQuery = !query || name.includes(query);

                // Check active category tag matching
                let matchesCategory = false;
                if (currentFilterType === 'all') {
                    matchesCategory = true;
                } else if (currentFilterType === 'git') {
                    matchesCategory = isGit;
                } else if (currentFilterType === 'composer') {
                    matchesCategory = isComposer;
                } else if (currentFilterType === 'npm') {
                    matchesCategory = isNpm;
                } else if (currentFilterType === 'static') {
                    matchesCategory = isStatic;
                }

                const show = matchesQuery && matchesCategory;
                card.style.display = show ? '' : 'none';
                
                if (show) visibleCount++;
            });

            // Handle empty states and update counters
            countVisible.textContent = visibleCount;
            if (visibleCount === 0 && cards.length > 0) {
                searchEmpty.style.display = 'block';
            } else {
                searchEmpty.style.display = 'none';
            }
        }

        // --- Light / dark theme toggle ---
        (function () {
            const btn = document.getElementById('theme-toggle');
            if (!btn) return;
            btn.addEventListener('click', function () {
                const cur = document.documentElement.getAttribute('data-theme') === 'light' ? 'light' : 'dark';
                const next = cur === 'light' ? 'dark' : 'light';
                document.documentElement.setAttribute('data-theme', next);
                try { localStorage.setItem('op-laragon-theme', next); } catch (e) {}
            });
        })();
    </script>
</body>
</html>
