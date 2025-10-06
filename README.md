# 🛡️ Vulnerable Web Application - Educational Security Testing

## ⚠️ DISCLAIMER

**THIS APPLICATION CONTAINS INTENTIONAL SECURITY VULNERABILITIES!**

This web application is created **EXCLUSIVELY FOR EDUCATIONAL PURPOSES** as part of a Web Security (WSEC) course assignment. It is designed to demonstrate common web vulnerabilities and should **NEVER** be deployed in a production environment or used with real user data.

---

## 📋 Table of Contents

- [Overview](#overview)
- [Installation & Setup](#installation--setup)
- [Vulnerabilities Included](#vulnerabilities-included)
- [Testing Instructions](#testing-instructions)
- [Mitigation Strategies](#mitigation-strategies)
- [Assignment Report Guidelines](#assignment-report-guidelines)

---

## 🎯 Overview

This vulnerable web application (SecureShop) demonstrates various security vulnerabilities including:

- **Injection Flaws**: XSS (Reflected, Stored, DOM-based), CSRF
- **DOM-based Vulnerabilities**: Unsafe DOM manipulation
- **Clickjacking**: Missing frame protection headers
- **Insecure Logic**: Weak password reset, guessable URLs, IDOR
- **Privacy Issues**: Browser fingerprinting, excessive data collection, weak caching

### Tech Stack

- **Frontend**: HTML5, CSS3, Vanilla JavaScript
- **Backend**: Node.js, Express.js
- **Database**: In-memory storage (for simplicity)

---

## 🚀 Installation & Setup

### Prerequisites

- Node.js (v14 or higher)
- npm (Node Package Manager)
- A modern web browser (Chrome, Firefox, Edge)

### Setup Steps

1. **Navigate to the project directory**:

   ```bash
   cd "/media/loopfx/239bec35-dbe9-4b8f-840e-71d3a1ca128c/YEAR 3 SEMESTER 2/WSEC/group assigment"
   ```

2. **Install dependencies**:

   ```bash
   npm install
   ```

3. **Start the server**:

   ```bash
   npm start
   ```

4. **Access the application**:

   - Open your browser and go to: `http://localhost:3000`

5. **Test credentials**:
   - Username: `admin` | Password: `admin123`
   - Username: `user1` | Password: `password`

---

## 🔓 Vulnerabilities Included

### Activity A: Vulnerability Testing

#### 1. INJECTION FLAWS

##### 1.1 Reflected XSS (Cross-Site Scripting)

**Location**: Contact form (`/contact.html`), Profile page search

**Description**: User input is reflected back in the response without sanitization.

**How to Test**:

1. Navigate to `http://localhost:3000/contact.html`
2. In the message field, enter: `<script>alert('XSS')</script>`
3. Submit the form
4. Observe the alert box appearing

**Alternative Payloads**:

```html
<img src=x onerror=alert('XSS')> <svg onload=alert('XSS')>
<iframe src="javascript:alert('XSS')"></iframe>
```

**Impact**: Attackers can execute arbitrary JavaScript in victims' browsers, steal cookies, session tokens, or perform actions on behalf of users.

---

##### 1.2 Stored XSS

**Location**: Comments section (`/comments.html`)

**Description**: Malicious scripts are stored in the database and executed when other users view the content.

**How to Test**:

1. Navigate to `http://localhost:3000/comments.html`
2. In the comment field, enter: `<img src=x onerror=alert('Stored XSS')>`
3. Submit the comment
4. Refresh the page - the alert appears again (persistent)
5. Any user viewing the comments page will trigger the script

**Impact**: More dangerous than reflected XSS because the payload is persistent and affects all users who view the compromised content.

---

##### 1.3 CSRF (Cross-Site Request Forgery)

**Location**: Profile update (`/profile.html`), Password change forms

**Description**: State-changing operations lack CSRF token protection.

**How to Test**:

1. Login to the application
2. Open `http://localhost:3000/csrf-attack-demo.html` in a new tab
3. Click the "attack" button
4. The password change request is sent without explicit user consent

**Impact**: Attackers can perform unauthorized actions on behalf of authenticated users.

---

#### 2. DOM-BASED VULNERABILITIES

##### 2.1 DOM-based XSS

**Location**: Profile page (`/profile.html`)

**Description**: The application reads data from the URL and directly inserts it into the DOM without sanitization.

**How to Test**:

1. Navigate to: `http://localhost:3000/profile.html?name=<img src=x onerror=alert('DOM-XSS')>`
2. Observe the alert box appearing
3. The malicious code is never sent to the server - it executes purely in the browser

**Alternative Test**:

```
http://localhost:3000/profile.html?name=<svg onload=alert(document.cookie)>
```

**Impact**: Can bypass server-side XSS filters since the payload never reaches the server.

---

#### 3. CLICKJACKING

**Location**: All pages (missing `X-Frame-Options` header)

**Description**: The application can be loaded in an iframe, allowing UI redressing attacks.

**How to Test**:

1. Ensure the main app is running
2. Open `http://localhost:3000/clickjacking-demo.html`
3. Observe that the vulnerable site loads in an iframe
4. Toggle iframe visibility to see how attackers can overlay UI elements

**Proof of Concept**:

```html
<iframe
  src="http://localhost:3000/profile.html"
  style="opacity: 0.01; position: absolute;"
>
</iframe>
<button style="position: absolute; top: 50px; left: 50px;">
  Click for Prize!
</button>
```

**Impact**: Attackers can trick users into clicking hidden elements, potentially changing passwords, making purchases, or performing other actions.

---

### Activity B: Insecure Logic & Privacy Checks

#### 1. LOGIC FLAWS

##### 1.1 Insecure Password Reset

**Location**: `/reset-password.html`

**Vulnerabilities**:

- No email verification
- Predictable reset tokens (pattern: `reset_[username]_123`)
- Tokens never expire
- Tokens can be reused
- User enumeration possible

**How to Test**:

1. Go to `http://localhost:3000/reset-password.html`
2. Enter username: `admin`
3. Observe the predictable token: `reset_admin_123`
4. Directly access: `http://localhost:3000/reset-password-confirm.html?token=reset_admin_123`
5. Set a new password without any verification

**Impact**: Attackers can reset any user's password by guessing the token pattern.

---

##### 1.2 Guessable URLs

**Location**: `/admin` panel, User profiles

**Vulnerabilities**:

- Admin panel at predictable URL: `/admin`
- User profiles accessible by sequential IDs: `/api/user/1`, `/api/user/2`
- No authorization checks

**How to Test**:

1. Without logging in, try: `http://localhost:3000/admin`
2. Try accessing: `http://localhost:3000/api/user/1`
3. Increment the ID to access other users

**Impact**: Unauthorized access to sensitive areas and information disclosure.

---

##### 1.3 IDOR (Insecure Direct Object Reference)

**Location**: `/api/user/:id`

**Description**: No authorization checks allow users to access other users' profiles.

**How to Test**:

```bash
curl http://localhost:3000/api/user/1
curl http://localhost:3000/api/user/2
```

**Impact**: Unauthorized access to other users' personal information.

---

#### 2. PRIVACY ISSUES

##### 2.1 Browser Fingerprinting

**Location**: Profile page (`/profile.html`)

**Description**: Excessive collection of browser characteristics for tracking users.

**Data Collected**:

- User agent, platform, language
- Screen resolution, color depth
- Timezone information
- Installed plugins
- Hardware details (CPU cores, memory)
- WebGL renderer information
- Canvas fingerprint

**How to Test**:

1. Visit `http://localhost:3000/profile.html`
2. Scroll down to see "Your Browser Fingerprint"
3. Open browser DevTools > Network tab
4. See POST request to `/api/fingerprint` with collected data

**Impact**: Users can be tracked across sessions even without cookies, violating privacy.

---

##### 2.2 Weak Caching Policies

**Location**: All pages

**Description**: Sensitive pages cached with `Cache-Control: public, max-age=3600`

**How to Test**:

1. Visit any page while authenticated
2. Open DevTools > Network tab
3. Check response headers for `Cache-Control`
4. Logout and use browser "Back" button
5. Sensitive information may still be visible from cache

**Impact**: Sensitive information can be accessed from browser cache on shared computers.

---

##### 2.3 Unnecessary Data Collection

**Location**: Various forms and endpoints

**Description**: Forms collect more information than necessary for their function.

**Issues**:

- Excessive personal information collection
- No privacy policy or consent
- Data stored indefinitely
- No option to delete data

---

## 📊 Creating Tables and Figures for Your Report

### Example Table 1: XSS Vulnerability Testing Results

| Vulnerability Type | Location     | Test Payload                       | Result        | Severity |
| ------------------ | ------------ | ---------------------------------- | ------------- | -------- |
| Reflected XSS      | Contact form | `<script>alert('XSS')</script>`    | ✅ Executed   | HIGH     |
| Stored XSS         | Comments     | `<img src=x onerror=alert('XSS')>` | ✅ Persistent | HIGH     |
| DOM-based XSS      | Profile page | `?name=<svg onload=alert('XSS')>`  | ✅ Executed   | HIGH     |

### Example Table 2: Logic Flaw Testing Results

| Flaw Type      | Location          | Test Method           | Vulnerable? | Impact              |
| -------------- | ----------------- | --------------------- | ----------- | ------------------- |
| Password Reset | `/reset-password` | Predictable token     | ✅ Yes      | Account takeover    |
| Guessable URL  | `/admin`          | Direct access         | ✅ Yes      | Unauthorized access |
| IDOR           | `/api/user/:id`   | Sequential ID testing | ✅ Yes      | Info disclosure     |

### Example Figure: Attack Flow Diagram

```
[Attacker] → [Malicious Site] → [Victim Browser] → [Vulnerable App]
                                       ↓
                              [Executes Malicious Code]
                                       ↓
                              [Steals Session/Data]
```

---

## 🛠️ Mitigation Strategies

### For XSS Vulnerabilities

**Input Validation**:

```javascript
// Sanitize user input
const sanitize = (input) => {
  return input
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;")
    .replace(/'/g, "&#x27;")
    .replace(/\//g, "&#x2F;");
};
```

**Content Security Policy (CSP)**:

```javascript
res.setHeader(
  "Content-Security-Policy",
  "default-src 'self'; script-src 'self'; object-src 'none'"
);
```

**Use Safe APIs**:

```javascript
// Instead of innerHTML
element.textContent = userInput; // Safe

// Use DOMPurify library
const clean = DOMPurify.sanitize(userInput);
element.innerHTML = clean;
```

---

### For CSRF Protection

**Implement CSRF Tokens**:

```javascript
// Backend (Express)
const csrf = require("csurf");
const csrfProtection = csrf({ cookie: true });

app.post("/api/change-password", csrfProtection, (req, res) => {
  // Validate token automatically
  // Process request
});
```

**Frontend**:

```html
<form method="POST">
  <input type="hidden" name="_csrf" value="<%= csrfToken %>" />
  <!-- form fields -->
</form>
```

**SameSite Cookies**:

```javascript
res.cookie("session", token, {
  httpOnly: true,
  secure: true,
  sameSite: "strict",
});
```

---

### For Clickjacking Protection

**Set Security Headers**:

```javascript
// X-Frame-Options
res.setHeader("X-Frame-Options", "DENY");
// or
res.setHeader("X-Frame-Options", "SAMEORIGIN");

// Content Security Policy
res.setHeader("Content-Security-Policy", "frame-ancestors 'none'");
```

**Frame-busting JavaScript** (additional layer):

```javascript
if (top !== self) {
  top.location = self.location;
}
```

---

### For Password Reset Security

**Secure Implementation**:

```javascript
const crypto = require("crypto");

// Generate cryptographically secure token
const token = crypto.randomBytes(32).toString("hex");

// Store with expiration
resetTokens[token] = {
  username: username,
  expires: Date.now() + 3600000, // 1 hour
};

// Send via email (not in response)
sendEmail(user.email, resetLink);

// Validate and expire token
if (resetTokens[token] && resetTokens[token].expires > Date.now()) {
  // Allow reset
  delete resetTokens[token]; // One-time use
}
```

---

### For Privacy Protection

**Minimize Data Collection**:

- Only collect necessary information
- Provide clear privacy policy
- Implement data deletion options
- Get explicit user consent

**Secure Caching**:

```javascript
res.setHeader("Cache-Control", "no-store, no-cache, must-revalidate, private");
res.setHeader("Pragma", "no-cache");
res.setHeader("Expires", "0");
```

---

## 📝 Assignment Report Guidelines

### Report Structure (3-5 pages)

#### 1. Introduction (1 paragraph)

- Briefly describe the vulnerable application
- State the purpose of the security assessment
- List the vulnerabilities you tested

#### 2. Activity A: Vulnerability Testing (1-2 pages)

**For Each Vulnerability**:

1. **Name and Location**: Specify the vulnerability type and where it was found
2. **Testing Methodology**: Describe how you tested it
3. **Proof of Concept**: Include screenshots and test payloads
4. **Results**: Show the vulnerability was successfully exploited
5. **Table/Figure**: Include at least 2 tables or figures showing test results

**Example Structure**:

```
XSS Vulnerabilities
├── Reflected XSS
│   ├── Location: Contact form
│   ├── Test payload: <script>alert('XSS')</script>
│   ├── Screenshot: [Figure 1]
│   └── Result: Successful execution
├── Stored XSS
│   └── ...
└── DOM-based XSS
    └── ...
```

#### 3. Activity B: Insecure Logic & Privacy (1-2 pages)

**For Each Issue**:

1. **Description**: Explain the logic flaw or privacy issue
2. **Evidence**: Screenshots, code snippets, or network logs
3. **Impact Analysis**: Why this is a problem and potential consequences
4. **Discovery Process**: How you found the vulnerability

#### 4. Recommendations (1 page)

For each vulnerability, provide:

- **Mitigation strategy**: How to fix it
- **Code examples**: Show secure implementation
- **Best practices**: General security recommendations

---

## 🎥 Presentation Guidelines

### Presentation Structure (5-7 slides)

1. **Title Slide**

   - Project name
   - Group members
   - Date

2. **Introduction**

   - Brief overview of the application
   - Scope of testing

3. **Activity A: Injection & DOM Vulnerabilities**

   - XSS demonstrations (with live demo if possible)
   - CSRF demonstration
   - Clickjacking proof of concept

4. **Activity B: Logic Flaws**

   - Password reset vulnerability
   - Guessable URLs and IDOR
   - Include evidence/screenshots

5. **Activity B: Privacy Issues**

   - Browser fingerprinting
   - Weak caching
   - Unnecessary data collection

6. **Recommendations**

   - Key mitigation strategies
   - Security best practices

7. **Conclusion & Demo**
   - Summary of findings
   - Live demonstration (optional)
   - Q&A

### Live Demo Tips

- Test everything before presenting
- Have screenshots as backup
- Start with most impressive vulnerabilities (stored XSS, clickjacking)
- Explain the attack flow clearly
- Show both vulnerable and secure code

---

## 🧪 Testing Checklist

Use this checklist for your assignment:

### Injection Flaws

- [ ] Test reflected XSS on contact form
- [ ] Test stored XSS on comments
- [ ] Test DOM-based XSS on profile page
- [ ] Test CSRF on password change
- [ ] Document all payloads and results
- [ ] Take screenshots of successful exploits

### DOM Manipulation

- [ ] Test URL parameter manipulation
- [ ] Check browser console for errors
- [ ] Use DevTools to inspect DOM changes
- [ ] Document unsafe DOM operations

### Clickjacking

- [ ] Create iframe test page
- [ ] Verify site loads in iframe
- [ ] Test with different pages
- [ ] Check for X-Frame-Options header
- [ ] Document findings with screenshots

### Logic Flaws

- [ ] Test password reset flow
- [ ] Try guessing admin URLs
- [ ] Test IDOR vulnerabilities
- [ ] Check for user enumeration
- [ ] Document security gaps

### Privacy Checks

- [ ] Examine fingerprinting data
- [ ] Check caching headers
- [ ] Review data collection practices
- [ ] Test cache poisoning scenarios
- [ ] Document privacy concerns

---

## 📚 Additional Resources

### Tools for Testing

- **Browser DevTools**: Inspect network requests, storage, and DOM
- **Burp Suite**: Intercept and modify HTTP requests
- **OWASP ZAP**: Automated vulnerability scanning
- **Cookie Editor**: Browser extension to view/modify cookies

### References

- [OWASP Top 10](https://owasp.org/www-project-top-ten/)
- [OWASP XSS Guide](https://owasp.org/www-community/attacks/xss/)
- [OWASP CSRF Guide](https://owasp.org/www-community/attacks/csrf)
- [Clickjacking Defense Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Clickjacking_Defense_Cheat_Sheet.html)

---

## ⚖️ Legal and Ethical Notice

This application is provided for **educational purposes only**.

**You must:**

- Only test this application on your local machine
- Never deploy this application to a public server
- Never use these techniques on websites you don't own or have permission to test
- Follow responsible disclosure practices

**Unauthorized testing of websites without permission is illegal and unethical.**

---

## 🤝 Support

For questions about the assignment or technical issues:

1. Review this README thoroughly
2. Check the code comments in each file
3. Consult course materials
4. Contact Blessings Mteteka

---

## 📄 License

This project is for educational use only. Use at your own risk.

**Created for WSEC Course - Web Security Assignment**

---

**Remember**: Understanding vulnerabilities is the first step to building secure applications! 🔒
