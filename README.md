# Localhost Project Dashboard

> A modern, luxury local development dashboard for XAMPP / Apache environments, providing lightning-fast project navigation, git detection, real-time filtering, sorting, and dynamic theme switching.

![PHP Version](https://img.shields.io/badge/PHP-%3E%3D_7.4%2F8.x-777BB4?style=flat-square&logo=php&logoColor=white)
![HTML5](https://img.shields.io/badge/HTML5-E34F26?style=flat-square&logo=html5&logoColor=white)
![CSS3](https://img.shields.io/badge/CSS3-1572B6?style=flat-square&logo=css3&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-F7DF1E?style=flat-square&logo=javascript&logoColor=black)
![License](https://img.shields.io/badge/License-MIT-blue.svg?style=flat-square)

---

## Overview

The **Localhost Project Dashboard** is a clean, single-file PHP solution designed to replace the default XAMPP index page. It automatically scans your htdocs root directory, detects active Git repositories, tracks file modification times, and presents a responsive, beautifully styled workspace interface equipped with dark/light mode toggles, grid/list view toggles, instant client-side search, and multi-criteria sorting.

---

## Key Features

- **Automated Directory Scanning:** Dynamically discovers project directories in your local server root while ignoring system folders (`.git`, `xampp`, `dashboard`, `.vscode`, etc.).
- **Git Repository Detection:** Instantly identifies whether a project contains an active `.git` repository and badges it accordingly.
- **Advanced Filtering & Sorting:**
  - Real-time client-side search box.
  - Filter projects by **Git** vs. **Non-Git** status.
  - Sort projects by **A-Z (Name)**, **Created date (newest first)**, and **Modified date (newest first)**.
- **View Modes:** Toggle between modern **Grid view** and compact **List view**, with state persistence via `localStorage`.
- **Dynamic Theme Engine:** Seamless switching between **Dark Mode** and **Light Mode** with persistent user preference storage.
- **Robust Local Security:** Restricts access strictly to local loopback addresses (`127.0.0.1`, `::1`), private network IP ranges, and blocks untrusted proxy/forwarding headers (`X-Forwarded-For`, etc.), returning `403 Forbidden` for external requests.
- **Quick Links:** Fast navigation links to `phpMyAdmin` and the standard XAMPP dashboard.

---

## Tech Stack

- **Backend:** PHP (native file system scanning, server-side local IP security validation)
- **Frontend Styling:** HTML5, CSS3 (CSS Custom Properties, Flexbox, Grid, smooth animations, responsive media queries)
- **Typography:** Google Fonts (*Plus Jakarta Sans*)
- **Interactivity:** Vanilla JavaScript (ES6+, DOM manipulation, `localStorage`)

---

## Project Structure

```text
localhost-index/
├── index.php         # Single-file controller, security guard, UI, and client scripts
└── README.md         # Project documentation
```

---

## Prerequisites & Installation

### Prerequisites
- **XAMPP** (or any local Apache + PHP development stack supporting PHP 7.4 or 8.x).

### Installation
1. Navigate to your local server document root (typically `C:\xampp\htdocs\` on Windows or `/Applications/XAMPP/htdocs/` on macOS).
2. Place the `localhost-index` directory (containing `index.php`) inside your htdocs root.
3. Access your local development dashboard in your browser:
   ```text
   http://localhost/localhost-index/
   ```
   *(Alternatively, rename `index.php` or set `localhost-index` as your document root to load it directly at `http://localhost/`)*

---

## Configuration & Usage

- **Excluding Folders:** To exclude specific directories from appearing on the dashboard, add folder names to the `$ignoredItems` array in `index.php`:
  ```php
  $ignoredItems = [
      '.', '..', '.git', '.idea', '.vscode',
      'dashboard', 'webalizer', 'xampp',
      'favicon.ico', 'index.php', 'your-custom-folder'
  ];
  ```
- **Security Validation:** The script automatically verifies that incoming connections originate from trusted loopback or private local network addresses. If accessed externally without a private/local IP, a `403 Forbidden` response is returned.

---

## Screenshots

| Dark Mode (Grid View) | Light Mode (List View) |
| :---: | :---: |
| *[Preview Placeholder: Sleek dark interface with project cards and red gradient accents]* | *[Preview Placeholder: Clean light interface with structured row listings]* |

---

## License

Distributed under the [MIT License](LICENSE). Feel free to use, modify, and adapt for your local development workflow.
