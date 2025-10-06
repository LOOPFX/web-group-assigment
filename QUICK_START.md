# Quick Start Guide

## Installation

```bash
# Navigate to project directory
cd "YEAR 3 SEMESTER 2/WSEC/group assigment"

# Install dependencies
npm install

# Start the server
npm start
```

## Access the Application

Open your browser to: **http://localhost:3000**

## Test Credentials

- **Admin**: username: `admin` | password: `admin123`
- **User**: username: `user1` | password: `password`

## Quick Tests

### 1. XSS (Reflected) - Contact Form

1. Go to: http://localhost:3000/contact.html
2. In message field, enter: `<script>alert('XSS')</script>`
3. Submit → Alert should appear

### 2. XSS (Stored) - Comments

1. Go to: http://localhost:3000/comments.html
2. In comment field, enter: `<img src=x onerror=alert('Stored XSS')>`
3. Submit → Alert appears and persists

### 3. XSS (DOM-based) - Profile

1. Go to: http://localhost:3000/profile.html?name=<img src=x onerror=alert('DOM')>
2. Alert should appear

### 4. Clickjacking

1. Go to: http://localhost:3000/clickjacking-demo.html
2. See the vulnerable site loaded in iframe

### 5. CSRF Attack

1. Login first
2. Go to: http://localhost:3000/csrf-attack-demo.html
3. Click the button to see CSRF attack

### 6. Password Reset Flaw

1. Go to: http://localhost:3000/reset-password.html
2. Enter username: `admin`
3. Note the predictable token: `reset_admin_123`

### 7. Guessable URLs

1. Try: http://localhost:3000/admin
2. Try: http://localhost:3000/api/user/1

## All Vulnerabilities at a Glance

| #   | Vulnerability          | Test URL                        | Severity |
| --- | ---------------------- | ------------------------------- | -------- |
| 1   | Reflected XSS          | /contact.html                   | HIGH     |
| 2   | Stored XSS             | /comments.html                  | HIGH     |
| 3   | DOM-based XSS          | /profile.html?name=...          | HIGH     |
| 4   | CSRF                   | /profile.html (password change) | MEDIUM   |
| 5   | Clickjacking           | All pages                       | MEDIUM   |
| 6   | Weak Password Reset    | /reset-password.html            | HIGH     |
| 7   | Guessable URLs         | /admin                          | MEDIUM   |
| 8   | IDOR                   | /api/user/:id                   | HIGH     |
| 9   | Browser Fingerprinting | /profile.html                   | LOW      |
| 10  | Weak Caching           | All pages                       | MEDIUM   |

## File Structure

```
.
├── server.js                      # Backend server (Express.js)
├── package.json                   # Dependencies
├── README.md                      # Full documentation
├── TESTING_GUIDE.md              # Detailed testing instructions
├── QUICK_START.md                # This file
└── public/
    ├── index.html                # Home page
    ├── login.html                # Login page
    ├── profile.html              # Profile (DOM-based XSS)
    ├── contact.html              # Contact form (Reflected XSS)
    ├── comments.html             # Comments (Stored XSS)
    ├── reset-password.html       # Password reset (Logic flaw)
    ├── reset-password-confirm.html
    ├── clickjacking-demo.html    # Clickjacking demo
    ├── csrf-attack-demo.html     # CSRF attack demo
    └── css/
        └── style.css             # Styles

```

## Troubleshooting

### Port already in use?

```bash
# Kill process on port 3000
lsof -ti:3000 | xargs kill -9
```

### Dependencies not installing?

```bash
# Clear cache and reinstall
npm cache clean --force
rm -rf node_modules
npm install
```

### Browser blocks XSS?

- Try different browsers
- Try alternative payloads
- Disable XSS Auditor (for testing only!)

## Next Steps

1. ✅ Install and run the application
2. ✅ Test each vulnerability manually
3. ✅ Take screenshots for your report
4. ✅ Read TESTING_GUIDE.md for detailed instructions
5. ✅ Read README.md for full documentation

## Important Reminders

⚠️ **This is a VULNERABLE application**

- For educational use ONLY
- Test only on localhost

## Need Help?

- Read the full README.md
- Check TESTING_GUIDE.md for detailed test steps
- Look at code comments in server.js and HTML files
- Check browser console for errors

---

**Created for WSEC Web Security Assignment**
