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
            <html>
            <head>
                <title>Admin Panel</title>
                <link rel="stylesheet" href="/css/style.css">
            </head>
            <body>
                <div class="container" style="margin-top: 2rem;">
                    <div class="card">
                        <h1> Admin Panel</h1>
                        <div class="alert alert-error">
                            <p><strong>Vulnerability Found:</strong> Guessable URL!</p>
                            <p>This admin panel is accessible at a predictable URL: /admin</p>
                        </div>
                        <h3>All Users:</h3>
                        <pre>${JSON.stringify(users, null, 2)}</pre>
                        <h3>All Comments:</h3>
                        <pre>${JSON.stringify(comments, null, 2)}</pre>
                        <h3>Collected Fingerprints:</h3>
                        <pre>${JSON.stringify(fingerprints, null, 2)}</pre>
                    </div>
                </div>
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
    console.log('╔════════════════════════════════════════════════════════════════╗');
    console.log('║                                                                ║');
    console.log('║        VULNERABLE WEB APPLICATION - EDUCATIONAL USE ONLY     ║');
    console.log('║                                                                ║');
    console.log('╚════════════════════════════════════════════════════════════════╝');
    console.log('');
    console.log(`✅ Server running on http://localhost:${PORT}`);
    console.log('');
    console.log('⚠️  WARNING: This application contains intentional vulnerabilities!');
    console.log('⚠️  DO NOT deploy in production or use with real data!');
    console.log('');
    console.log('📋 Available endpoints:');
    console.log('   🏠 Main app:          http://localhost:3000');
    console.log('   👤 Profile:           http://localhost:3000/profile.html');
    console.log('   💬 Comments:          http://localhost:3000/comments.html');
    console.log('   📧 Contact:           http://localhost:3000/contact.html');
    console.log('   🔐 Login:             http://localhost:3000/login.html');
    console.log('   🔑 Password Reset:    http://localhost:3000/reset-password.html');
    console.log('');
    console.log('🎯 Attack demos:');
    console.log('   🖱️  Clickjacking:     http://localhost:3000/clickjacking-demo.html');
    console.log('   🎭 CSRF:              http://localhost:3000/csrf-attack-demo.html');
    console.log('');
    console.log('🔍 Vulnerabilities included:');
    console.log('   ❌ Reflected XSS      ❌ Stored XSS        ❌ DOM-based XSS');
    console.log('   ❌ CSRF               ❌ Clickjacking      ❌ Weak Password Reset');
    console.log('   ❌ Guessable URLs     ❌ IDOR              ❌ Browser Fingerprinting');
    console.log('   ❌ Weak Caching       ❌ User Enumeration  ❌ No Security Headers');
    console.log('');
    console.log('═══════════════════════════════════════════════════════════════════');
});

module.exports = app;
