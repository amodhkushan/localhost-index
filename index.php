<?php
/**
 * Modern Luxury XAMPP Dashboard
 * Single-file PHP/CSS/JS solution for local project navigation.
 */

$dirPath = __DIR__;

// Exclude standard system directories and hidden files
$ignoredItems = [
    '.', '..', '.git', '.idea', '.vscode',
    'dashboard', 'webalizer', 'xampp',
    'favicon.ico', 'index.php'
];

function isAllowedLocalAddress($address)
{
    $packedAddress = @inet_pton($address);
    if ($packedAddress === false) {
        return false;
    }

    if (strlen($packedAddress) === 4) {
        $firstOctet = ord($packedAddress[0]);
        return $firstOctet === 127
            || $firstOctet === 10
            || $firstOctet === 192 && ord($packedAddress[1]) === 168;
    }

    if (hash_equals(str_repeat("\0", 15) . "\x01", $packedAddress)) {
        return true;
    }

    $mappedIpv4Prefix = str_repeat("\0", 10) . "\xff\xff";
    return substr($packedAddress, 0, 12) === $mappedIpv4Prefix
        && ord($packedAddress[12]) === 127;
}

function isTrustedLocalRequest()
{
    $hostHeader = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '';
    if ($hostHeader === '' || strpos($hostHeader, '@') !== false) {
        return false;
    }

    $host = parse_url('http://' . $hostHeader, PHP_URL_HOST);
    if (!is_string($host)) {
        return false;
    }
    $host = strtolower(trim($host, '[]'));
    if ($host !== 'localhost' && !isAllowedLocalAddress($host)) {
        return false;
    }

    foreach ([
        'HTTP_FORWARDED',
        'HTTP_X_FORWARDED_FOR',
        'HTTP_X_FORWARDED_HOST',
        'HTTP_X_FORWARDED_PROTO',
        'HTTP_X_FORWARDED_PORT',
        'HTTP_X_FORWARDED_SERVER',
        'HTTP_X_REAL_IP',
        'HTTP_VIA'
    ] as $header) {
        if (!empty($_SERVER[$header])) {
            return false;
        }
    }

    $remoteAddress = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
    return isAllowedLocalAddress($remoteAddress);
}

if (!isTrustedLocalRequest()) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=UTF-8');
    exit('This project dashboard is available only from this computer or a private local network.');
}

$projects = [];
if (is_dir($dirPath)) {
    $items = scandir($dirPath);
    foreach ($items as $item) {
        $fullPath = $dirPath . DIRECTORY_SEPARATOR . $item;
        if (is_dir($fullPath) && !is_link($fullPath) && !in_array($item, $ignoredItems, true)) {
            $hasGit = is_dir($fullPath . DIRECTORY_SEPARATOR . '.git');
            $createdAt = filectime($fullPath);
            $modifiedAt = filemtime($fullPath);
            $projects[] = [
                'name' => $item,
                'created_at' => $createdAt,
                'modified_at' => $modifiedAt,
                'modified' => date("M d, Y • H:i", $modifiedAt),
                'has_git' => $hasGit
            ];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Workspace — Localhost</title>
    <script>
        try {
            const savedTheme = localStorage.getItem('workspace-theme');
            if (savedTheme === 'light' || savedTheme === 'dark') {
                document.documentElement.dataset.theme = savedTheme;
            }
        } catch (error) {
            console.error('Unable to load the saved theme preference.', error);
        }
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-color: #000;
            --card-bg: #101010;
            --card-border: #292929;
            --card-border-hover: rgba(239, 68, 68, 0.55);
            --text-main: #f3f4f6;
            --text-muted: #a3a3a3;
            --accent-gradient: linear-gradient(135deg, #ef4444 0%, #dc2626 50%, #991b1b 100%);
            --accent-glow: rgba(220, 38, 38, 0.2);
            --glass-bg: #111;
            --line-color: rgba(255, 255, 255, 0.06);
            --nav-bg: rgba(255, 255, 255, 0.03);
            --nav-hover-bg: rgba(255, 255, 255, 0.08);
            --nav-hover-border: rgba(255, 255, 255, 0.15);
            --control-bg: #171717;
            --control-hover-bg: #242424;
            --control-hover-border: #555;
            --select-bg: #171111;
            --badge-bg: rgba(220, 38, 38, 0.16);
            --badge-text: #fca5a5;
            color-scheme: dark;
        }

        :root[data-theme="light"] {
            --bg-color: #f4f4f5;
            --card-bg: #fff;
            --card-border: #dedee2;
            --text-main: #18181b;
            --text-muted: #65656d;
            --glass-bg: #fff;
            --line-color: rgba(0, 0, 0, 0.09);
            --nav-bg: rgba(0, 0, 0, 0.025);
            --nav-hover-bg: rgba(0, 0, 0, 0.06);
            --nav-hover-border: rgba(0, 0, 0, 0.16);
            --control-bg: #f7f7f8;
            --control-hover-bg: #ededee;
            --control-hover-border: #b7b7bd;
            --select-bg: #fff;
            --badge-bg: rgba(220, 38, 38, 0.08);
            --badge-text: #b91c1c;
            color-scheme: light;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
        }

        body {
            background-color: var(--bg-color);
            color: var(--text-main);
            min-height: 100vh;
            padding: 3rem 2rem;
            background-image: none;
        }

        .container {
            max-width: 1280px;
            margin: 0 auto;
        }

        header {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            margin-bottom: 2.5rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid var(--line-color);
            animation: fadeIn 0.6s ease-out;
        }

        .brand-subtitle {
            font-size: 0.75rem;
            letter-spacing: 0.15em;
            text-transform: uppercase;
            font-weight: 600;
            background: var(--accent-gradient);
            background-clip: text;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 0.35rem;
        }

        h1 {
            font-size: 2.25rem;
            font-weight: 700;
            letter-spacing: -0.025em;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }

        .search-box {
            position: relative;
        }

        .search-box input {
            background: var(--glass-bg);
            border: 1px solid var(--card-border);
            border-radius: 9999px;
            padding: 0.6rem 1.25rem;
            color: var(--text-main);
            font-size: 0.875rem;
            outline: none;
            width: 240px;
            backdrop-filter: blur(12px);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .search-box input:focus {
            width: 300px;
            border-color: rgba(239, 68, 68, 0.7);
            box-shadow: 0 0 20px rgba(220, 38, 38, 0.2);
        }

        .nav-link {
            display: inline-flex;
            align-items: center;
            color: var(--text-muted);
            text-decoration: none;
            font-size: 0.875rem;
            font-weight: 500;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            transition: all 0.2s ease;
            background: var(--nav-bg);
            border: 1px solid var(--card-border);
        }

        .theme-toggle {
            cursor: pointer;
            white-space: nowrap;
        }

        .visually-hidden {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }

        .nav-link:hover {
            color: var(--text-main);
            background: var(--nav-hover-bg);
            border-color: var(--nav-hover-border);
        }

        .project-controls {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
            flex-wrap: wrap;
            margin-bottom: 1.5rem;
        }

        .git-filters {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .view-toggle {
            display: flex;
            align-items: center;
            overflow: hidden;
            border: 1px solid var(--card-border);
            border-radius: 8px;
        }

        .project-view-controls {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .filter-button,
        .sort-control select {
            color: var(--text-main);
            background: var(--glass-bg);
            border: 1px solid var(--card-border);
            border-radius: 8px;
            font-size: 0.825rem;
            padding: 0.6rem 0.85rem;
        }

        .filter-button {
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .filter-button:hover,
        .filter-button[aria-pressed="true"] {
            border-color: rgba(239, 68, 68, 0.7);
            background: rgba(220, 38, 38, 0.16);
        }

        .view-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            padding: 0;
            color: var(--text-muted);
            background: var(--glass-bg);
            border: 0;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .view-button + .view-button {
            border-left: 1px solid var(--card-border);
        }

        .view-button svg {
            width: 18px;
            height: 18px;
            fill: none;
            stroke: currentColor;
            stroke-width: 1.8;
            stroke-linecap: round;
            stroke-linejoin: round;
        }

        .view-button:hover,
        .view-button[aria-pressed="true"] {
            color: var(--text-main);
            background: rgba(220, 38, 38, 0.16);
        }

        .view-button:focus-visible {
            outline: 2px solid rgba(239, 68, 68, 0.8);
            outline-offset: -3px;
        }

        .sort-control {
            display: flex;
            align-items: center;
            gap: 0.65rem;
            color: var(--text-muted);
            font-size: 0.825rem;
        }

        .sort-control select {
            cursor: pointer;
        }

        .sort-control option {
            color: var(--text-main);
            background: var(--select-bg);
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(min(100%, 280px), 1fr));
            gap: 1rem;
        }

        .grid.list-view {
            grid-template-columns: 1fr;
            gap: 0.65rem;
        }

        .card {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 12px;
            padding: 1.25rem 1.35rem;
            text-decoration: none;
            color: inherit;
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-height: 128px;
            opacity: 0;
            animation: cardAppear 0.5s cubic-bezier(0.16, 1, 0.3, 1) forwards;
            transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1), 
                        border-color 0.3s ease, 
                        box-shadow 0.3s ease;
        }

        .card-link {
            position: absolute;
            inset: 0;
            z-index: 1;
            border-radius: inherit;
        }

        .card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 3px;
            height: 100%;
            background: var(--accent-gradient);
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .card:hover {
            transform: translateY(-4px);
            border-color: var(--card-border-hover);
            box-shadow: 0 12px 30px -10px var(--accent-glow);
        }

        .card:hover::before {
            opacity: 1;
        }

        .list-view .card {
            flex-direction: row;
            align-items: center;
            min-height: 0;
            gap: 1.5rem;
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1rem;
            position: relative;
            z-index: 2;
            pointer-events: none;
        }

        .list-view .card-header {
            flex: 1;
            align-items: center;
            margin-bottom: 0;
        }

        .card-title {
            font-size: 1.125rem;
            font-weight: 600;
            letter-spacing: -0.01em;
            color: var(--text-main);
            transition: color 0.2s ease;
        }

        .card:hover .card-title {
            background: var(--accent-gradient);
            background-clip: text;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .badge {
            font-size: 0.65rem;
            font-weight: 700;
            text-transform: uppercase;
            padding: 0.2rem 0.5rem;
            border-radius: 6px;
            letter-spacing: 0.05em;
            background: var(--badge-bg);
            color: var(--badge-text);
            border: 1px solid rgba(239, 68, 68, 0.4);
        }

        .card-footer {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 0.65rem;
            color: var(--text-muted);
            border-top: 1px solid var(--line-color);
            padding-top: 0.75rem;
            position: relative;
            z-index: 2;
            pointer-events: none;
        }

        .list-view .card-footer {
            flex-shrink: 0;
            align-items: center;
            border-top: 0;
            padding-top: 0;
        }

        .modified-meta {
            display: flex;
            flex-direction: column;
            gap: 0.15rem;
            min-width: 0;
            font-size: 0.75rem;
        }

        .card-actions {
            display: flex;
            gap: 0.4rem;
            flex-shrink: 0;
            pointer-events: auto;
        }

        .project-action-button {
            border: 1px solid var(--card-border);
            border-radius: 7px;
            background: var(--control-bg);
            color: var(--text-main);
            cursor: pointer;
            font-size: 0.72rem;
            font-weight: 600;
            padding: 0.4rem 0.65rem;
            transition: background 0.2s ease, border-color 0.2s ease;
        }

        .project-action-link {
            display: inline-flex;
            align-items: center;
            text-decoration: none;
            white-space: nowrap;
        }

        .project-action-button:hover {
            background: var(--control-hover-bg);
            border-color: var(--control-hover-border);
        }

        .system-meta {
            margin-top: 3rem;
            text-align: center;
            font-size: 0.825rem;
            color: var(--text-muted);
            opacity: 0.7;
        }

        @media (max-width: 900px) {
            body {
                padding: 2rem 1.5rem;
            }

            header {
                align-items: flex-start;
                gap: 1.5rem;
            }

            .header-actions {
                justify-content: flex-end;
                flex-wrap: wrap;
                gap: 0.65rem;
            }
        }

        @media (max-width: 600px) {
            body {
                padding: 1.25rem 1rem;
            }

            header {
                flex-direction: column;
                gap: 1.25rem;
                margin-bottom: 1.5rem;
                padding-bottom: 1.25rem;
            }

            h1 {
                font-size: 1.8rem;
            }

            .header-actions {
                width: 100%;
                justify-content: flex-start;
                gap: 0.5rem;
            }

            .search-box {
                flex: 1 1 100%;
            }

            .search-box input,
            .search-box input:focus {
                width: 100%;
            }

            .nav-link {
                flex: 1;
                justify-content: center;
                padding: 0.6rem 0.5rem;
                font-size: 0.8rem;
            }

            .project-controls {
                align-items: stretch;
                gap: 0.85rem;
                margin-bottom: 1rem;
            }

            .git-filters {
                width: 100%;
            }

            .filter-button {
                flex: 1;
                padding: 0.65rem 0.4rem;
                font-size: 0.78rem;
            }

            .sort-control {
                flex: 1;
                justify-content: space-between;
                min-width: 0;
            }

            .project-view-controls {
                width: 100%;
                justify-content: space-between;
                gap: 0.5rem;
            }

            .sort-control select {
                max-width: 72%;
                padding: 0.6rem;
            }

            .grid {
                grid-template-columns: 1fr;
                gap: 0.75rem;
            }

            .card {
                min-height: 116px;
                padding: 1rem 1.1rem;
            }

            .list-view .card {
                gap: 0.65rem;
                padding: 0.8rem;
            }

            .list-view .card-footer {
                gap: 0.5rem;
            }

            .card-actions {
                gap: 0.3rem;
            }

            .project-action-button {
                padding: 0.4rem 0.5rem;
                font-size: 0.68rem;
            }

            .system-meta {
                margin-top: 2rem;
                font-size: 0.75rem;
            }
        }

        /* Dynamic Entrance Animations */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes cardAppear {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Staggered Delay for Grid Cards */
        <?php for($i = 1; $i <= 30; $i++): ?>
            .card:nth-child(<?= $i ?>) { animation-delay: <?= $i * 0.04 ?>s; }
        <?php endfor; ?>
    </style>
</head>
<body>

    <div class="container">
        <header>
            <div>
                <div class="brand-subtitle">Local Development Environment</div>
                <h1>Projects Directory</h1>
            </div>
            <div class="header-actions">
                <div class="search-box">
                    <input type="text" id="projectSearch" placeholder="Search workspace..." autocomplete="off">
                </div>
                <a href="/phpmyadmin" target="_blank" class="nav-link">phpMyAdmin</a>
                <a href="/dashboard" target="_blank" class="nav-link">XAMPP</a>
                <button type="button" class="nav-link theme-toggle" id="themeToggle">
                    Switch to light mode
                </button>
            </div>
        </header>

        <section class="project-controls" aria-label="Project filters and sorting">
            <div class="git-filters" role="group" aria-label="Filter by Git repository">
                <button type="button" class="filter-button" data-git-filter="git" aria-pressed="false">Git projects</button>
                <button type="button" class="filter-button" data-git-filter="non-git" aria-pressed="false">Non-Git projects</button>
            </div>
            <div class="project-view-controls">
                <label class="sort-control" for="projectSort">
                    Sort by
                    <select id="projectSort">
                        <option value="name">A-Z</option>
                        <option value="created">Created date (newest first)</option>
                        <option value="modified" selected>Modified date (newest first)</option>
                    </select>
                </label>
                <div class="view-toggle" role="group" aria-label="Project view">
                    <button type="button" class="view-button" data-project-view="cards" aria-pressed="true">
                        <span class="visually-hidden">Grid view</span>
                        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                            <rect x="3" y="3" width="7" height="7" rx="1"></rect>
                            <rect x="14" y="3" width="7" height="7" rx="1"></rect>
                            <rect x="3" y="14" width="7" height="7" rx="1"></rect>
                            <rect x="14" y="14" width="7" height="7" rx="1"></rect>
                        </svg>
                    </button>
                    <button type="button" class="view-button" data-project-view="list" aria-pressed="false">
                        <span class="visually-hidden">List view</span>
                        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                            <path d="M9 6h12M9 12h12M9 18h12"></path>
                            <path d="M4 6h.01M4 12h.01M4 18h.01"></path>
                        </svg>
                    </button>
                </div>
            </div>
        </section>

        <main class="grid" id="projectGrid">
            <?php if (!empty($projects)): ?>
                <?php foreach ($projects as $project): ?>
                    <article class="card"
                       data-name="<?= htmlspecialchars(strtolower($project['name']), ENT_QUOTES, 'UTF-8'); ?>"
                       data-git="<?= $project['has_git'] ? 'true' : 'false'; ?>"
                       data-created="<?= $project['created_at']; ?>"
                       data-modified="<?= $project['modified_at']; ?>">
                        <a href="/<?= urlencode($project['name']); ?>" class="card-link"
                           aria-label="Open <?= htmlspecialchars($project['name'], ENT_QUOTES, 'UTF-8'); ?>"></a>
                        <div class="card-header">
                            <span class="card-title"><?= htmlspecialchars($project['name']); ?></span>
                            <?php if ($project['has_git']): ?>
                                <span class="badge">Git</span>
                            <?php endif; ?>
                        </div>
                        <div class="card-footer">
                            <div class="modified-meta">
                                <span>Modified</span>
                                <span><?= htmlspecialchars($project['modified'], ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                            <div class="card-actions">
                                <a href="/<?= urlencode($project['name']); ?>" target="_blank" rel="noopener noreferrer"
                                   class="project-action-button project-action-link">
                                    Open in new window
                                </a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="grid-column: 1 / -1; text-align: center; padding: 4rem; color: var(--text-muted);">
                    No project folders found in <code><?= htmlspecialchars($dirPath); ?></code>
                </div>
            <?php endif; ?>
        </main>

        <div class="system-meta">
            PHP <?= phpversion(); ?> &bull; Apache local server &bull; XAMPP Environment
        </div>
    </div>

    <script>
        // Real-time smooth client-side filtering
        const searchInput = document.getElementById('projectSearch');
        const cards = document.querySelectorAll('#projectGrid .card');
        const gitFilterButtons = document.querySelectorAll('[data-git-filter]');
        const viewButtons = document.querySelectorAll('[data-project-view]');
        const projectGrid = document.getElementById('projectGrid');
        const sortSelect = document.getElementById('projectSort');
        const themeToggle = document.getElementById('themeToggle');
        let gitFilter = 'all';

        function setTheme(theme, savePreference) {
            document.documentElement.dataset.theme = theme;
            const nextTheme = theme === 'light' ? 'dark' : 'light';
            const label = 'Switch to ' + nextTheme + ' mode';
            themeToggle.textContent = label;

            if (savePreference) {
                try {
                    localStorage.setItem('workspace-theme', theme);
                } catch (error) {
                    console.error('Unable to save the theme preference.', error);
                }
            }
        }

        setTheme(document.documentElement.dataset.theme || 'dark', false);
        themeToggle.addEventListener('click', () => {
            const currentTheme = document.documentElement.dataset.theme || 'dark';
            setTheme(currentTheme === 'dark' ? 'light' : 'dark', true);
        });

        function setProjectView(view, savePreference) {
            projectGrid.classList.toggle('list-view', view === 'list');
            viewButtons.forEach(button => {
                button.setAttribute(
                    'aria-pressed',
                    button.getAttribute('data-project-view') === view ? 'true' : 'false'
                );
            });

            if (savePreference) {
                try {
                    localStorage.setItem('workspace-project-view', view);
                } catch (error) {
                    console.error('Unable to save the project view preference.', error);
                }
            }
        }

        let savedProjectView = 'cards';
        try {
            const storedProjectView = localStorage.getItem('workspace-project-view');
            if (storedProjectView === 'cards' || storedProjectView === 'list') {
                savedProjectView = storedProjectView;
            }
        } catch (error) {
            console.error('Unable to load the project view preference.', error);
        }
        setProjectView(savedProjectView, false);

        viewButtons.forEach(button => {
            button.addEventListener('click', () => {
                setProjectView(button.getAttribute('data-project-view'), true);
            });
        });

        function updateProjects() {
            const query = searchInput.value.toLowerCase().trim();
            cards.forEach(card => {
                const name = card.getAttribute('data-name');
                const hasGit = card.getAttribute('data-git') === 'true';
                const matchesGit = gitFilter === 'all'
                    || (gitFilter === 'git' && hasGit)
                    || (gitFilter === 'non-git' && !hasGit);
                card.style.display = name.includes(query) && matchesGit ? 'flex' : 'none';
            });
        }

        searchInput.addEventListener('input', updateProjects);

        gitFilterButtons.forEach(button => {
            button.addEventListener('click', () => {
                const selectedFilter = button.getAttribute('data-git-filter');
                gitFilter = gitFilter === selectedFilter ? 'all' : selectedFilter;
                gitFilterButtons.forEach(filterButton => {
                    filterButton.setAttribute(
                        'aria-pressed',
                        filterButton.getAttribute('data-git-filter') === gitFilter ? 'true' : 'false'
                    );
                });
                updateProjects();
            });
        });

        function sortProjects() {
            const sortBy = sortSelect.value;
            const sortedCards = Array.from(cards).sort((a, b) => {
                if (sortBy === 'created' || sortBy === 'modified') {
                    const attribute = sortBy === 'created' ? 'data-created' : 'data-modified';
                    return Number(b.getAttribute(attribute)) - Number(a.getAttribute(attribute));
                }
                return a.getAttribute('data-name').localeCompare(b.getAttribute('data-name'));
            });
            sortedCards.forEach(card => document.getElementById('projectGrid').appendChild(card));
        }

        sortSelect.addEventListener('change', sortProjects);
        sortProjects();
    </script>
</body>
</html>