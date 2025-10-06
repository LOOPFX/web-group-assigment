# WSEC Group Assignment Report Template

**Group Members:**

- [Name 1]
- [Name 2]
- [Name 3]
- [Name 4]
- [Name 5]
- [Name 6]

**Date:** [Due Date: 15-10-25]

**Course:** Web Security (WSEC)

---

## 1. Introduction

[Write 1 paragraph introducing your project]

Example:

> This report presents a comprehensive security assessment of SecureShop, a deliberately vulnerable web application developed for educational purposes. The assessment was conducted to identify and demonstrate common web vulnerabilities including injection flaws, DOM-based vulnerabilities, clickjacking, insecure logic, and privacy issues. Our group utilized manual testing techniques, browser developer tools, and proof-of-concept exploits to evaluate the application's security posture. The findings are organized into two main activities: vulnerability testing and privacy analysis, with practical recommendations for remediation provided for each identified issue.

---

## 2. Activity A: Vulnerability Testing

### 2.1 Injection Flaws

#### 2.1.1 Reflected XSS Vulnerability

**Location:** Contact form (`/contact.html`)

**Description:**
The contact form accepts user input without proper sanitization or validation. When a user submits the form, the input is reflected back in the response and displayed using `innerHTML`, which allows the execution of arbitrary JavaScript code.

**Testing Methodology:**

1. Navigated to `http://localhost:3000/contact.html`
2. Filled in the contact form with standard information
3. Injected malicious payload in the message field: `<script>alert('Reflected XSS')</script>`
4. Submitted the form
5. Observed that the JavaScript executed immediately upon submission

**Test Payloads Used:**

- `<script>alert('XSS')</script>`
- `<img src=x onerror=alert('XSS')>`
- `<svg onload=alert(document.cookie)>`

**Results:**
All test payloads successfully executed, demonstrating that the application is vulnerable to reflected XSS attacks. The malicious script executed in the context of the vulnerable domain, allowing potential access to cookies, session tokens, and other sensitive information.

**Proof of Concept:**
[INSERT SCREENSHOT 1: Contact form with XSS payload]
[INSERT SCREENSHOT 2: Alert box appearing after submission]

**Table 1: XSS Vulnerability Test Results**

| Test # | Payload Type  | Location     | Payload Used                          | Result      | Severity |
| ------ | ------------- | ------------ | ------------------------------------- | ----------- | -------- |
| 1      | Reflected XSS | Contact form | `<script>alert('XSS')</script>`       | ✅ Executed | HIGH     |
| 2      | Reflected XSS | Contact form | `<img src=x onerror=alert('XSS')>`    | ✅ Executed | HIGH     |
| 3      | Reflected XSS | Contact form | `<svg onload=alert(document.cookie)>` | ✅ Executed | HIGH     |

**Impact:**

- Attackers can execute arbitrary JavaScript in victims' browsers
- Session cookies and tokens can be stolen
- Users can be redirected to malicious sites
- Keylogging and form hijacking possible
- Defacement of the website content

---

#### 2.1.2 Stored XSS Vulnerability

**Location:** Comments section (`/comments.html`)

**Description:**
The comments section stores user-submitted content in memory without sanitization. When other users view the comments page, the stored malicious scripts execute automatically, affecting all visitors.

**Testing Methodology:**

1. Navigated to `http://localhost:3000/comments.html`
2. Submitted a comment with the payload: `<img src=x onerror=alert('Stored XSS')>`
3. Refreshed the page to verify persistence
4. Opened the page in a different browser to verify cross-user impact

**Results:**
The malicious payload was stored and executed every time the comments page was loaded by any user. This demonstrates a persistent XSS vulnerability that is more severe than reflected XSS.

**Proof of Concept:**
[INSERT SCREENSHOT 3: Submitting malicious comment]
[INSERT SCREENSHOT 4: Alert appearing on page load]
[INSERT SCREENSHOT 5: Comment still executing after refresh]

**Impact:**

- Persistent attack affecting all users who view the page
- Can be used to create self-propagating XSS worms
- Higher severity than reflected XSS due to persistence
- Potential for widespread compromise

---

#### 2.1.3 CSRF (Cross-Site Request Forgery)

**Location:** Password change form (`/profile.html`), Profile update form

**Description:**
State-changing operations in the application do not implement CSRF token validation. This allows attackers to craft malicious pages that can submit requests on behalf of authenticated users.

**Testing Methodology:**

1. Logged into the application using credentials: `admin/admin123`
2. Created a separate HTML page with a form that submits to `/api/change-password`
3. Loaded the malicious page while still logged into the application
4. Observed that the password change request was accepted without validation

**Proof of Concept:**
[INSERT SCREENSHOT 6: CSRF attack demo page]
[INSERT SCREENSHOT 7: Successful password change without consent]

**Attack Code:**

```html
<form action="http://localhost:3000/api/change-password" method="POST">
  <input type="hidden" name="currentPassword" value="admin123" />
  <input type="hidden" name="newPassword" value="HACKED" />
</form>
<script>
  document.forms[0].submit();
</script>
```

**Impact:**

- Unauthorized password changes
- Unauthorized profile modifications
- Can be combined with social engineering for targeted attacks

**Table 2: CSRF Vulnerability Assessment**

| Form/Action     | CSRF Token Present | Result     | Severity |
| --------------- | ------------------ | ---------- | -------- |
| Password Change | ❌ No              | Vulnerable | HIGH     |
| Profile Update  | ❌ No              | Vulnerable | MEDIUM   |
| Contact Form    | ❌ No              | Vulnerable | LOW      |

---

### 2.2 DOM-based Vulnerabilities

#### 2.2.1 DOM-based XSS

**Location:** Profile page (`/profile.html`)

**Description:**
The profile page reads data from URL parameters and directly inserts it into the DOM using `innerHTML` without sanitization. This creates a DOM-based XSS vulnerability where the attack payload never reaches the server.

**Testing Methodology:**

1. Crafted a malicious URL: `http://localhost:3000/profile.html?name=<img src=x onerror=alert('DOM-XSS')>`
2. Navigated to the URL in the browser
3. Observed JavaScript execution
4. Verified in Network tab that the payload was not sent to the server

**Results:**
The malicious payload executed successfully. Browser developer tools confirmed that the attack occurred entirely client-side, with no server-side processing of the malicious parameter.

**Proof of Concept:**
[INSERT SCREENSHOT 8: URL with malicious parameter]
[INSERT SCREENSHOT 9: Alert executing]
[INSERT SCREENSHOT 10: Network tab showing no server request for parameter]

**Figure 1: DOM-based XSS Attack Flow**

```
User clicks malicious link
         ↓
Browser loads page with malicious URL parameter
         ↓
JavaScript reads URL parameter (client-side)
         ↓
Unsafe insertion into DOM via innerHTML
         ↓
Malicious script executes (no server involvement)
```

**Impact:**

- Bypasses server-side XSS filters
- Difficult to detect with traditional WAF rules
- Can be delivered via phishing links
- Same impact as other XSS types (session theft, etc.)

---

### 2.3 Clickjacking

**Location:** All pages (no frame protection)

**Description:**
The application does not implement frame-busting techniques or set the `X-Frame-Options` header. This allows the entire application to be loaded in an iframe on attacker-controlled sites.

**Testing Methodology:**

1. Created an HTML page with an iframe pointing to the vulnerable application
2. Positioned a transparent iframe over a fake UI element
3. Verified that the application loaded successfully in the iframe
4. Checked response headers using browser DevTools - confirmed no `X-Frame-Options` header

**HTML Proof of Concept:**

```html
<iframe
  src="http://localhost:3000/profile.html"
  style="opacity: 0.01; position: absolute; width: 100%; height: 100%;"
>
</iframe>
<button style="position: absolute; top: 200px; left: 200px;">
  Click for Free Prize!
</button>
```

**Results:**
The application loaded successfully in the iframe without restrictions. Users could be tricked into clicking hidden elements beneath the visible UI.

**Proof of Concept:**
[INSERT SCREENSHOT 11: Clickjacking demo page with visible iframe]
[INSERT SCREENSHOT 12: Network tab showing missing X-Frame-Options header]
[INSERT SCREENSHOT 13: Demonstration of invisible iframe overlay]

**Impact:**

- Users can be tricked into performing unintended actions
- Password changes, purchases, or data modifications possible
- Particularly dangerous for authenticated sessions
- Can be combined with other attacks

---

## 3. Activity B: Insecure Logic & Privacy Checks

### 3.1 Logic Flaws

#### 3.1.1 Insecure Password Reset

**Location:** Password reset functionality (`/reset-password.html`)

**Description:**
The password reset mechanism contains multiple critical flaws:

- No email verification
- Predictable token generation (pattern: `reset_[username]_123`)
- Tokens never expire
- Tokens can be reused
- User enumeration possible

**Testing Methodology:**

1. Requested password reset for username "admin"
2. Observed the token pattern: `reset_admin_123`
3. Tested tokens for other usernames: `reset_user1_123`, `reset_user2_123`
4. Successfully reset passwords using guessed tokens
5. Verified tokens don't expire by waiting and reusing them

**Results:**
All tested usernames followed the same predictable pattern. We successfully reset passwords for multiple accounts without any email verification or token validation.

**Proof of Concept:**
[INSERT SCREENSHOT 14: Predictable token generation]
[INSERT SCREENSHOT 15: Successful password reset with guessed token]

**Table 3: Password Reset Token Patterns**

| Username | Predictable Token | Direct Access URL                                  | Result   |
| -------- | ----------------- | -------------------------------------------------- | -------- |
| admin    | reset_admin_123   | /reset-password-confirm.html?token=reset_admin_123 | ✅ Works |
| user1    | reset_user1_123   | /reset-password-confirm.html?token=reset_user1_123 | ✅ Works |
| user2    | reset_user2_123   | /reset-password-confirm.html?token=reset_user2_123 | ✅ Works |

**Impact:**

- Complete account takeover possible
- No user identity verification
- Attackers can reset any user's password
- Critical security vulnerability

---

#### 3.1.2 Guessable URLs

**Location:** Admin panel (`/admin`), User profiles (`/api/user/:id`)

**Description:**
Sensitive administrative URLs follow predictable patterns and lack proper authorization checks. Resources are accessible using sequential IDs without authentication.

**Testing Methodology:**

1. Without logging in, attempted to access `/admin`
2. Attempted to access user profiles: `/api/user/1`, `/api/user/2`, `/api/user/3`
3. Documented accessible resources and exposed information

**Results:**
The admin panel and user profiles were accessible through predictable URLs. No authorization checks prevented unauthorized access.

**Proof of Concept:**
[INSERT SCREENSHOT 16: Admin panel access without authentication]
[INSERT SCREENSHOT 17: User profile data accessible by ID]

**Impact:**

- Unauthorized administrative access
- User data exposure (IDOR vulnerability)
- Information disclosure
- Privacy violations

---

#### 3.1.3 Missing Verification Steps

**Additional Logic Flaws Identified:**

- No rate limiting on login attempts
- User enumeration possible on login page
- Missing verification on account changes
- No re-authentication for sensitive operations

---

### 3.2 Privacy Analysis

#### 3.2.1 Browser Fingerprinting

**Location:** Profile page (`/profile.html`)

**Description:**
The application collects extensive browser information without user consent, creating a unique fingerprint for tracking purposes.

**Data Collected:**

- User agent and platform
- Screen resolution and color depth
- Timezone and language preferences
- Hardware specifications (CPU cores, memory)
- WebGL renderer information
- Canvas fingerprint
- Installed plugins
- Device identifiers

**Testing Methodology:**

1. Opened profile page with browser DevTools enabled
2. Monitored Network tab for POST requests
3. Examined data sent to `/api/fingerprint` endpoint
4. Documented all collected data points

**Results:**
Over 15 different data points were collected automatically without user consent or notification. This data creates a unique fingerprint that can track users across sessions even without cookies.

**Proof of Concept:**
[INSERT SCREENSHOT 18: Browser fingerprint data displayed on page]
[INSERT SCREENSHOT 19: Network request showing data sent to server]

**Table 4: Privacy Issues Summary**

| Issue                  | Description             | Data Points Collected      | User Consent | Impact |
| ---------------------- | ----------------------- | -------------------------- | ------------ | ------ |
| Browser Fingerprinting | Excessive tracking data | 15+ unique identifiers     | ❌ No        | HIGH   |
| Weak Caching           | Sensitive data cached   | All pages cached publicly  | N/A          | MEDIUM |
| Data Collection        | Unnecessary information | Personal details, behavior | ❌ No        | HIGH   |

**Impact:**

- Users can be tracked across sessions without cookies
- Privacy violations (GDPR, CCPA concerns)
- No opt-out mechanism
- Creates persistent user identifier

---

#### 3.2.2 Weak Caching Policies

**Location:** All pages

**Description:**
Sensitive pages are cached with public cache control headers, allowing private information to be stored in browser cache and potentially accessed by unauthorized users.

**Testing Methodology:**

1. Logged into the application
2. Navigated to profile page with sensitive information
3. Examined response headers in DevTools Network tab
4. Logged out and used browser "Back" button
5. Verified that cached data was still accessible

**Results:**
Response headers showed: `Cache-Control: public, max-age=3600`
Sensitive information remained visible in cache after logout.

**Proof of Concept:**
[INSERT SCREENSHOT 20: Response headers showing weak caching]

**Impact:**

- Sensitive data exposed on shared computers
- Information accessible after logout
- Privacy breach potential
- Compliance issues

**Proper Headers Should Be:**

```
Cache-Control: no-store, no-cache, must-revalidate, private
Pragma: no-cache
Expires: 0
```

---

## 4. Practical Recommendations

### 4.1 XSS Prevention

**Recommendation 1: Input Validation and Output Encoding**

```javascript
// Server-side: Sanitize input
const sanitizeInput = (input) => {
  return input
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;")
    .replace(/'/g, "&#x27;");
};

// Client-side: Use textContent instead of innerHTML
element.textContent = userInput; // Safe
// OR use a sanitization library
const clean = DOMPurify.sanitize(userInput);
element.innerHTML = clean;
```

**Recommendation 2: Content Security Policy (CSP)**

```javascript
app.use((req, res, next) => {
  res.setHeader(
    "Content-Security-Policy",
    "default-src 'self'; script-src 'self'; object-src 'none'"
  );
  next();
});
```

---

### 4.2 CSRF Protection

**Recommendation: Implement CSRF Tokens**

```javascript
// Install: npm install csurf
const csrf = require('csurf');
const csrfProtection = csrf({ cookie: true });

// Apply to forms
app.post('/api/change-password', csrfProtection, (req, res) => {
    // Token validated automatically
});

// In HTML template
<form method="POST">
    <input type="hidden" name="_csrf" value="<%= csrfToken %>">
    <!-- form fields -->
</form>
```

**Additional Measures:**

- Use SameSite cookies: `sameSite: 'strict'`
- Verify Referer headers
- Require custom headers for AJAX requests

---

### 4.3 Clickjacking Prevention

**Recommendation: Set Frame Protection Headers**

```javascript
app.use((req, res, next) => {
  res.setHeader("X-Frame-Options", "DENY");
  // OR for same-origin framing:
  // res.setHeader('X-Frame-Options', 'SAMEORIGIN');

  res.setHeader("Content-Security-Policy", "frame-ancestors 'none'");
  next();
});
```

---

### 4.4 Secure Password Reset

**Recommendation: Implement Secure Token Generation**

```javascript
const crypto = require("crypto");

// Generate cryptographically secure token
const generateResetToken = () => {
  return crypto.randomBytes(32).toString("hex");
};

// Store with expiration
const createResetToken = (username) => {
  const token = generateResetToken();
  resetTokens[token] = {
    username: username,
    expires: Date.now() + 3600000, // 1 hour
    used: false,
  };
  return token;
};

// Validate token
const validateResetToken = (token) => {
  const tokenData = resetTokens[token];
  if (!tokenData) return false;
  if (tokenData.used) return false;
  if (tokenData.expires < Date.now()) return false;
  return true;
};

// Mark as used after reset
tokenData.used = true;
```

**Additional Security:**

- Send reset link via email only
- Implement rate limiting
- Log all password reset attempts
- Notify users of reset requests

---

### 4.5 Authorization and Access Control

**Recommendation: Implement Proper Authorization**

```javascript
// Middleware to check authorization
const requireAuth = (req, res, next) => {
  if (!req.session || !req.session.user) {
    return res.status(401).json({ error: "Unauthorized" });
  }
  next();
};

const requireAdmin = (req, res, next) => {
  if (!req.session.user || req.session.user.role !== "admin") {
    return res.status(403).json({ error: "Forbidden" });
  }
  next();
};

// Apply to routes
app.get("/admin", requireAuth, requireAdmin, (req, res) => {
  // Admin content
});

// Fix IDOR vulnerability
app.get("/api/user/:id", requireAuth, (req, res) => {
  const requestedId = req.params.id;
  const currentUserId = req.session.user.id;

  // Users can only access their own profile
  if (requestedId !== currentUserId && req.session.user.role !== "admin") {
    return res.status(403).json({ error: "Access denied" });
  }

  // Return user data
});
```

---

### 4.6 Privacy Protection

**Recommendation 1: Minimize Data Collection**

- Only collect necessary information
- Provide clear privacy policy
- Implement consent mechanisms
- Allow data deletion

**Recommendation 2: Secure Caching**

```javascript
app.use((req, res, next) => {
  if (req.path.includes("/profile") || req.path.includes("/admin")) {
    res.setHeader(
      "Cache-Control",
      "no-store, no-cache, must-revalidate, private"
    );
    res.setHeader("Pragma", "no-cache");
    res.setHeader("Expires", "0");
  }
  next();
});
```

**Recommendation 3: Avoid Excessive Fingerprinting**

- Collect only necessary browser information
- Obtain explicit consent
- Provide opt-out mechanisms
- Comply with privacy regulations (GDPR, CCPA)

---

### 4.7 General Security Headers

**Recommendation: Implement Comprehensive Security Headers**

```javascript
const helmet = require("helmet");
app.use(helmet());

// Or manually:
app.use((req, res, next) => {
  res.setHeader("X-Content-Type-Options", "nosniff");
  res.setHeader("X-Frame-Options", "DENY");
  res.setHeader("X-XSS-Protection", "1; mode=block");
  res.setHeader(
    "Strict-Transport-Security",
    "max-age=31536000; includeSubDomains"
  );
  res.setHeader("Content-Security-Policy", "default-src 'self'");
  next();
});
```

---

## 5. Conclusion

This security assessment of SecureShop identified multiple critical vulnerabilities across all tested categories. The application demonstrated common web security weaknesses including:

**Critical Findings:**

- 3 types of XSS vulnerabilities (Reflected, Stored, DOM-based)
- CSRF vulnerabilities on state-changing operations
- Clickjacking due to missing frame protection
- Severe logic flaws in password reset mechanism
- Authorization bypass via IDOR and guessable URLs
- Privacy violations through excessive fingerprinting and weak caching

**Key Takeaways:**

1. Input validation and output encoding are essential for XSS prevention
2. CSRF protection must be implemented for all state-changing operations
3. Security headers provide critical defense-in-depth protection
4. Password reset mechanisms require secure token generation and verification
5. Authorization checks must be enforced on all sensitive operations
6. Privacy-by-design principles should guide data collection practices

All identified vulnerabilities can be remediated using industry-standard security practices as outlined in the recommendations section. Implementing these fixes would significantly improve the application's security posture and protect user data and privacy.

---

## 6. References

- OWASP Top 10 Web Application Security Risks: https://owasp.org/www-project-top-ten/
- OWASP XSS Prevention Cheat Sheet: https://cheatsheetseries.owasp.org/cheatsheets/Cross_Site_Scripting_Prevention_Cheat_Sheet.html
- OWASP CSRF Prevention Cheat Sheet: https://cheatsheetseries.owasp.org/cheatsheets/Cross-Site_Request_Forgery_Prevention_Cheat_Sheet.html
- Clickjacking Defense Cheat Sheet: https://cheatsheetseries.owasp.org/cheatsheets/Clickjacking_Defense_Cheat_Sheet.html
- OWASP Secure Password Storage: https://cheatsheetseries.owasp.org/cheatsheets/Password_Storage_Cheat_Sheet.html

---

**Report Prepared By:** [Group Name]
**Date:** [Submission Date]
**Course:** WSEC - Web Security
**Instructor:** [Instructor Name]
