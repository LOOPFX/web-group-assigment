const express = require('express');
const bodyParser = require('body-parser');
const cookieParser = require('cookie-parser');
const path = require('path');

const app = express();
const PORT = 3000;

// Middleware
app.use(bodyParser.json());
app.use(bodyParser.urlencoded({ extended: true }));
app.use(cookieParser());

// VULNERABILITY: No security headers
// Missing: helmet, CORS restrictions, X-Frame-Options, CSP, etc.

// VULNERABILITY: Weak caching - cache sensitive pages
app.use((req, res, next) => {
    // Setting weak cache control headers
    res.set('Cache-Control', 'public, max-age=3600');
    // NOT setting security headers:
    // res.set('X-Frame-Options', 'DENY'); // Missing - allows clickjacking
    // res.set('X-Content-Type-Options', 'nosniff'); // Missing
    // res.set('Content-Security-Policy', "frame-ancestors 'none'"); // Missing
    next();
});

// Weak access control for comments page (simulates UX; remains vulnerable)
app.get('/comments.html', (req, res) => {
	if (!req.cookies.user) {
		return res.redirect('/login.html');
	}
	return res.sendFile(path.join(__dirname, 'public', 'comments.html'));
});

// Serve static files
app.use(express.static('public'));

// In-memory data stores (for demo purposes)
const users = {
    admin: { username: 'admin', password: 'admin123', email: 'admin@secureshop.com', role: 'admin' },
    user1: { username: 'user1', password: 'password', email: 'user1@secureshop.com', role: 'user' }
};

let comments = [];
let fingerprints = [];
let resetTokens = {};

// ==================== API ENDPOINTS ====================

// Login endpoint
app.post('/api/login', (req, res) => {
    const { username, password } = req.body;
    
    if (users[username] && users[username].password === password) {
        // VULNERABILITY: Insecure session management - using simple cookie
        res.cookie('user', username, { httpOnly: false, maxAge: 3600000 });
        res.json({ 
            success: true, 
            message: 'Login successful',
            user: { username: users[username].username, role: users[username].role }
        });
    } else {
        res.json({ success: false, message: 'Invalid credentials' });
    }
});

// Contact form endpoint (Reflected XSS vulnerability)
app.post('/api/contact', (req, res) => {
    const { name, email, subject, message } = req.body;
    
    // VULNERABILITY: No input sanitization - reflects user input
    res.json({
        success: true,
        name: name,
        email: email,
        subject: subject,
        message: message // Reflected without sanitization
    });
});

// Comments endpoint - GET (Stored XSS vulnerability)
app.get('/api/comments', (req, res) => {
    // VULNERABILITY: Returns stored comments without sanitization
    res.json(comments);
});

// Comments endpoint - POST (Stored XSS vulnerability)
app.post('/api/comments', (req, res) => {
    const { author, comment } = req.body;
    
    // VULNERABILITY: No input validation or sanitization
    const newComment = {
        id: comments.length + 1,
        author: author, // Stored without sanitization
        comment: comment, // Stored without sanitization
        date: new Date().toLocaleString()
    };
    
    comments.push(newComment);
    
    res.json({
        success: true,
        message: 'Comment posted successfully',
        comment: newComment
    });
});

// Profile update endpoint (CSRF vulnerability)
app.post('/api/profile', (req, res) => {
    // VULNERABILITY: No CSRF token validation
    const username = req.cookies.user || 'guest';
    const { email, bio } = req.body;
    
    if (users[username]) {
        users[username].email = email;
        users[username].bio = bio;
        res.json({ success: true, message: 'Profile updated successfully' });
    } else {
        res.json({ success: false, message: 'User not found' });
    }
});

// Password change endpoint (CSRF vulnerability)
app.post('/api/change-password', (req, res) => {
    // VULNERABILITY: No CSRF token validation
    const username = req.cookies.user || 'guest';
    const { currentPassword, newPassword } = req.body;
    
    if (users[username]) {
        if (users[username].password === currentPassword) {
            users[username].password = newPassword;
            res.json({ success: true, message: 'Password changed successfully' });
        } else {
            res.json({ success: false, message: 'Current password is incorrect' });
        }
    } else {
        res.json({ success: false, message: 'User not authenticated' });
    }
});

// Password reset request (Logic flaw vulnerability)
app.post('/api/reset-password', (req, res) => {
    const { username } = req.body;
    
    if (users[username]) {
        // VULNERABILITY: Predictable token generation
        const token = `reset_${username}_123`;
        resetTokens[token] = { username, timestamp: Date.now() };
        
        // VULNERABILITY: Exposing token in response (no email verification)
        res.json({
            success: true,
            message: 'Password reset token generated',
            token: token, // Should NEVER be returned directly
            vulnerability: 'Token is predictable and no email verification!'
        });
    } else {
        // VULNERABILITY: User enumeration - reveals if user exists
        res.json({ success: false, message: 'User not found' });
    }
});

// Password reset confirmation (Logic flaw vulnerability)
app.post('/api/reset-password-confirm', (req, res) => {
    const { token, newPassword } = req.body;
    
    // VULNERABILITY: Weak token validation
    if (resetTokens[token]) {
        const username = resetTokens[token].username;
        
        // VULNERABILITY: No expiration check on token
        // VULNERABILITY: Token can be reused
        
        if (users[username]) {
            users[username].password = newPassword;
            // Should delete token after use, but we don't for demo
            
            res.json({
                success: true,
                message: `Password reset successful for user: ${username}`,
                vulnerability: 'Token never expires and can be reused!'
            });
        } else {
            res.json({ success: false, message: 'User not found' });
        }
    } else {
        res.json({ success: false, message: 'Invalid or expired token' });
    }
});

// Browser fingerprint collection (Privacy issue)
app.post('/api/fingerprint', (req, res) => {
    // VULNERABILITY: Excessive data collection without user consent
    const fingerprint = {
        ...req.body,
        ip: req.ip,
        userAgent: req.get('user-agent'),
        acceptLanguage: req.get('accept-language'),
        timestamp: new Date().toISOString()
    };
    
    fingerprints.push(fingerprint);
    
    res.json({
        success: true,
        message: 'Fingerprint collected',
        totalCollected: fingerprints.length,
        vulnerability: 'Excessive tracking without user consent!'
    });
});

// VULNERABILITY: Guessable URL - Admin panel
app.get('/admin', (req, res) => {
    const username = req.cookies.user;
    
    // VULNERABILITY: Weak authorization check
    if (users[username] && users[username].role === 'admin') {
        res.send(`
            <!DOCTYPE html>
            <html lang="en">
            <head>
                <meta charset="UTF-8" />
                <meta name="viewport" content="width=device-width, initial-scale=1.0" />
                <title>Admin Panel</title>
                <script src="https://cdn.tailwindcss.com"></script>
            </head>
            <body class="bg-gray-50">
                <header class="border-b bg-white/80 backdrop-blur">
                    <nav class="mx-auto max-w-7xl px-6 py-4 flex items-center justify-between">
                        <a href="/" class="flex items-center gap-2 text-xl font-semibold text-gray-900">
                            <span>🛡️</span> <span>SecureShop</span>
                        </a>
                        <div class="text-sm text-gray-600">Admin</div>
                    </nav>
                </header>
                <main class="mx-auto max-w-7xl px-6 py-10 space-y-8">
                    <div class="rounded-2xl border bg-white p-6 shadow-sm">
                        <h1 class="text-2xl font-semibold text-gray-900">Admin Panel</h1>
                        <p class="mt-1 text-sm text-gray-600">Overview of application data.</p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <section class="rounded-2xl border bg-white p-6 shadow-sm">
                            <h2 class="text-lg font-semibold text-gray-900">Users</h2>
                            <pre class="mt-3 overflow-auto rounded-md bg-gray-50 p-4 text-sm text-gray-800">${JSON.stringify(users, null, 2)}</pre>
                        </section>
                        <section class="rounded-2xl border bg-white p-6 shadow-sm">
                            <h2 class="text-lg font-semibold text-gray-900">Comments</h2>
                            <pre class="mt-3 overflow-auto rounded-md bg-gray-50 p-4 text-sm text-gray-800">${JSON.stringify(comments, null, 2)}</pre>
                        </section>
                        <section class="rounded-2xl border bg-white p-6 shadow-sm">
                            <h2 class="text-lg font-semibold text-gray-900">Fingerprints</h2>
                            <pre class="mt-3 overflow-auto rounded-md bg-gray-50 p-4 text-sm text-gray-800">${JSON.stringify(fingerprints, null, 2)}</pre>
                        </section>
                    </div>
                </main>
                <footer class="border-t bg-white">
                    <div class="mx-auto max-w-7xl px-6 py-8 text-center text-sm text-gray-500">© 2025 SecureShop</div>
                </footer>
            </body>
            </html>
        `);
    } else {
        res.status(403).send('Access denied');
    }
});

// VULNERABILITY: User profile with predictable ID
app.get('/api/user/:id', (req, res) => {
    const userId = req.params.id;
    
    // VULNERABILITY: No authorization check - any user can view any profile
    // VULNERABILITY: Predictable resource IDs
    const userList = Object.values(users);
    const user = userList[userId - 1];
    
    if (user) {
        // VULNERABILITY: Exposing sensitive information
        res.json({
            username: user.username,
            email: user.email,
            role: user.role,
            vulnerability: 'No authorization check - IDOR vulnerability!'
        });
    } else {
        res.status(404).json({ error: 'User not found' });
    }
});

// Health check endpoint
app.get('/api/health', (req, res) => {
    res.json({
        status: 'running',
        vulnerabilities: {
            xss: 'Multiple locations (reflected, stored, DOM-based)',
            csrf: 'No CSRF protection on state-changing operations',
            clickjacking: 'No X-Frame-Options header',
            logicFlaws: 'Weak password reset, guessable URLs, IDOR',
            privacy: 'Browser fingerprinting, excessive data collection'
        }
    });
});

// Start server
app.listen(PORT, () => {
	console.log(`Server running at http://localhost:${PORT}`);
});

module.exports = app;
