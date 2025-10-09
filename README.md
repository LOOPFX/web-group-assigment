# VulnBlog (PHP + SQLite) — Educational Vulnerable Web App

Important: This application is intentionally vulnerable. Do NOT deploy to production or use with real data.

## Quick Start

1) Install PHP 8+ with SQLite extension enabled.

2) Install dependencies and create the database:

```bash
php migrate.php
```

3) Start the PHP development server (serves the `public/` folder at http://localhost:3000):

```bash
php -S localhost:3000 -t public
```

4) Open the app gateway (home page):

```
http://localhost:3000/
```

## Test Accounts

- admin / admin123 (role: admin)
- user1 / password (role: user)

## Project Structure

```
web-group-assigment/
├── data/
│   └── database.sqlite        # SQLite database (created by migrate.php)
│
├── public/                    # Public web root (gateway is index.php)
│   ├── index.php              # Home page (lists posts)
│   ├── login.php              # Login (SQL concatenation)
│   ├── logout.php             # Logout (destroys session)
│   ├── profile.php            # User profile (CSRF-vulnerable updates, fingerprinting)
│   ├── contact.php            # Reflected XSS demo
│   ├── reset.php              # Weak password reset (predictable tokens)
│   ├── post.php               # Single post + comments (stored XSS)
│   ├── admin.php              # Guessable admin panel (weak role check)
│   └── track.php              # Browser fingerprint collection endpoint
│
├── migrate.php                # Creates tables and seeds sample data
└── README.md                  # This guide
```

## Features (and Intentional Vulnerabilities)

- XSS
  - Reflected XSS: `contact.php` echoes submitted values directly
  - Stored XSS: comments on `post.php` render unsanitized HTML
  - DOM/URL-based XSS: every page injects raw query string into the DOM
- SQL Injection
  - Login `login.php` builds SQL via string concatenation
- CSRF
  - Profile updates and comments submit with no CSRF protections
- Clickjacking
  - No frame protection headers; app can be embedded in iframes
- Weak Session Management
  - Default PHP session, no hardening, broad trust in session user
- Guessable URLs / IDOR-like Surfaces
  - `admin.php` path is predictable
  - Direct ID parameters (e.g., `post.php?id=...`) without strict validation
- Weak Password Reset
  - Predictable tokens in `reset.php`, exposed in responses, no expiry
- Privacy Issues
  - `profile.php` collects browser data and posts to `track.php`
- Weak Caching
  - `index.php` sets public caching

## Primary Pages

- Home (gateway): `GET /` — lists posts and links to posts
- Post details + comments: `GET/POST /post.php?id=...`
- Login: `GET/POST /login.php`
- Logout: `POST /logout.php`
- Profile: `GET/POST /profile.php` (requires login)
- Contact: `GET/POST /contact.php`
- Password reset: `GET/POST /reset.php`
- Admin panel: `GET /admin.php` (requires login as admin)

## Notes

- TailwindCSS is included via CDN on each page for a sleek UI.
- This code is intentionally insecure and simplified for teaching and demonstrations.
- To reset the database, delete `data/database.sqlite` and re-run `php migrate.php`.

A. Vulnerability Testing (Injection, DOM, Clickjacking)
1. Injection Flaws
o Look for at least one injection vulnerability (e.g., XSS or CSRF).
o Use simple, harmless tests like inserting special characters or
<script>alert("test")</script> to check input fields.
2. DOM-based Vulnerabilities
o Use browser developer tools to inspect how the website handles dynamic
content.
o Check if the DOM can be manipulated to cause unexpected behavior (e.g., DOMbased XSS).
3. Clickjacking
o Test if the site can be framed in an iframe.
o Create a simple HTML page with an iframe pointing to the target site to see if it
loads.
What to Include in Your Report:
• At least two tables or figures showing your tests and results.
• A short explanation of each vulnerability found.
• If possible, include a proof-of-concept demo (e.g., a harmless pop-up for XSS).
B. Insecure Logic & Privacy Checks
1. Logic Flaws
o Look for weaknesses in how the site functions, such as:
▪ Password reset without proper checks
▪ Guessable URLs
▪ Missing verification steps
2. Privacy Analysis
o Check how the site handles user information. Look for:
▪ Unnecessary data collection
▪ Browser fingerprinting techniques
▪ Weak caching policies or cache poisoning ris