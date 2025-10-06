# Testing Guide for WSEC Assignment

This document provides step-by-step instructions for testing each vulnerability for your assignment report.

## Setup

1. Start the server: `npm start`
2. Open browser to `http://localhost:3000`
3. Keep DevTools open (F12) for testing

---

## Test 1: Reflected XSS (Contact Form)

### Steps:

1. Navigate to `http://localhost:3000/contact.html`
2. Fill in the form:
   - Name: `Test User`
   - Email: `test@example.com`
   - Subject: `Testing`
   - Message: `<script>alert('Reflected XSS')</script>`
3. Click "Send Message"

### Expected Result:

- Alert box appears with "Reflected XSS"
- The malicious script is reflected back and executed

### For Report:

- Take screenshot of alert box
- Take screenshot of form submission
- Note: This is a HIGH severity vulnerability

---

## Test 2: Stored XSS (Comments)

### Steps:

1. Navigate to `http://localhost:3000/comments.html`
2. Fill in the comment form:
   - Name: `Attacker`
   - Comment: `<img src=x onerror=alert('Stored XSS')>`
3. Submit the comment
4. Refresh the page

### Expected Result:

- Alert box appears immediately after submission
- Alert box appears again on refresh (persistent)
- Alert appears for ALL users viewing the page

### Additional Tests:

Try these payloads:

```html
<svg onload="alert(document.cookie)">
  <iframe src="javascript:alert('XSS')"><body onload=alert('XSS')></iframe>
</svg>
```

### For Report:

- Screenshot before submission
- Screenshot of alert appearing
- Screenshot after page refresh showing persistence
- Explain why stored XSS is more dangerous than reflected

---

## Test 3: DOM-based XSS (Profile Page)

### Steps:

1. Navigate to `http://localhost:3000/profile.html?name=<img src=x onerror=alert('DOM-XSS')>`
2. Observe the result

### Expected Result:

- Alert box appears
- Check DevTools Console - no server request for the name parameter
- The attack executes entirely in the browser

### Alternative Tests:

```
?name=<svg onload=alert('DOM')>
?name=<iframe src="javascript:alert('DOM')">
```

### For Report:

- Screenshot of URL with payload
- Screenshot of alert
- Explain how DOM-based XSS differs from server-side XSS
- Note: Payload never reaches server

---

## Test 4: CSRF (Password Change)

### Steps:

1. Login with credentials:
   - Username: `admin`
   - Password: `admin123`
2. Keep that tab open
3. Open a new tab to `http://localhost:3000/csrf-attack-demo.html`
4. Click the "attack" button

### Expected Result:

- Request is sent to change password
- No CSRF token validation
- Attack succeeds (may see CORS error but vulnerability exists)

### Manual Test:

Create a file `csrf-test.html`:

```html
<html>
  <body onload="document.forms[0].submit()">
    <form action="http://localhost:3000/api/change-password" method="POST">
      <input type="hidden" name="currentPassword" value="admin123" />
      <input type="hidden" name="newPassword" value="HACKED" />
    </form>
  </body>
</html>
```

### For Report:

- Screenshot of attack demo page
- Screenshot of result
- Explain CSRF attack flow
- Show the lack of CSRF token in form

---

## Test 5: Clickjacking

### Steps:

1. Ensure main app is running
2. Open `http://localhost:3000/clickjacking-demo.html`
3. Observe the iframe loading the profile page
4. Click the "Make iframe invisible" button
5. Try clicking the fake "Win $1000" button

### Expected Result:

- Vulnerable site loads in iframe successfully
- With iframe invisible, clicks go through to underlying page
- No X-Frame-Options header blocking the iframe

### Testing with DevTools:

1. Open DevTools > Network tab
2. Reload clickjacking demo page
3. Check response headers of iframe request
4. Confirm no `X-Frame-Options` header present

### For Report:

- Screenshot of visible iframe
- Screenshot showing lack of X-Frame-Options header
- Diagram showing attack flow
- Explain UI redressing concept

---

## Test 6: Insecure Password Reset

### Steps:

1. Navigate to `http://localhost:3000/reset-password.html`
2. Enter username: `admin`
3. Click "Reset Password"
4. Observe the predictable token: `reset_admin_123`
5. Note the reset URL provided
6. Try accessing: `http://localhost:3000/reset-password-confirm.html?token=reset_user1_123`

### Expected Result:

- Token follows predictable pattern
- Can guess tokens for other users
- No email verification required
- Direct access to reset page works

### For Report:

- Screenshot showing predictable token
- Screenshot of successful password reset
- Create table showing token pattern for different users:

| Username | Predictable Token |
| -------- | ----------------- |
| admin    | reset_admin_123   |
| user1    | reset_user1_123   |
| user2    | reset_user2_123   |

---

## Test 7: Guessable URLs / IDOR

### Steps:

1. Without logging in, try: `http://localhost:3000/admin`
2. Try accessing: `http://localhost:3000/api/user/1`
3. Try: `http://localhost:3000/api/user/2`

### Using curl:

```bash
curl http://localhost:3000/api/user/1
curl http://localhost:3000/api/user/2
```

### Expected Result:

- Admin URL is easily guessable
- User profiles accessible by sequential IDs
- No authorization checks
- Sensitive information disclosed

### For Report:

- Screenshot of unauthorized admin access
- Screenshot of API responses
- Create table:

| URL Pattern | Access Level     | Vulnerability |
| ----------- | ---------------- | ------------- |
| /admin      | Should be hidden | Guessable URL |
| /api/user/1 | Any user         | IDOR          |
| /api/user/2 | Any user         | IDOR          |

---

## Test 8: Browser Fingerprinting

### Steps:

1. Navigate to `http://localhost:3000/profile.html`
2. Scroll down to "Your Browser Fingerprint" section
3. Open DevTools > Network tab
4. Find POST request to `/api/fingerprint`
5. Examine the collected data

### Expected Result:

- Extensive browser information collected
- Data includes: user agent, screen resolution, timezone, plugins, WebGL info, canvas fingerprint
- No user consent requested
- Data sent to server automatically

### For Report:

- Screenshot of fingerprint data
- Screenshot of network request
- List all collected data points
- Explain privacy implications

---

## Test 9: Weak Caching

### Steps:

1. Login to the application
2. Navigate to profile page
3. Open DevTools > Network tab
4. Reload the page
5. Check response headers
6. Look for `Cache-Control` header

### Expected Result:

- Sensitive pages cached with `Cache-Control: public, max-age=3600`
- Private information stored in browser cache
- Information visible after logout

### Manual Test:

1. Login and view sensitive data
2. Logout
3. Use browser "Back" button
4. Sensitive data may still be visible from cache

### For Report:

- Screenshot of Cache-Control header
- Explain security risk
- Show proper caching headers:
  - `Cache-Control: no-store, no-cache, must-revalidate, private`

---

## Creating Tables for Report

### Table 1: XSS Vulnerability Summary

```
| Type | Location | Test Payload | Result | Severity |
|------|----------|--------------|--------|----------|
| Reflected | Contact form | <script>alert('XSS')</script> | ✅ Executed | HIGH |
| Stored | Comments | <img src=x onerror=alert('XSS')> | ✅ Persistent | HIGH |
| DOM-based | Profile | ?name=<svg onload=alert('XSS')> | ✅ Executed | HIGH |
```

### Table 2: CSRF Testing Results

```
| Form | CSRF Token Present | Test Result | Impact |
|------|-------------------|-------------|--------|
| Password Change | ❌ No | Vulnerable | Account takeover |
| Profile Update | ❌ No | Vulnerable | Data modification |
| Contact Form | ❌ No | Vulnerable | Spam submission |
```

### Table 3: Logic Flaws Summary

```
| Vulnerability | Location | Description | Severity |
|--------------|----------|-------------|----------|
| Weak Password Reset | /reset-password | Predictable tokens | HIGH |
| Guessable URLs | /admin | Predictable admin path | MEDIUM |
| IDOR | /api/user/:id | Sequential IDs, no auth | HIGH |
| User Enumeration | Login/Reset | Reveals valid usernames | MEDIUM |
```

### Table 4: Privacy Issues

```
| Issue | Description | Data Collected | Risk Level |
|-------|-------------|----------------|------------|
| Browser Fingerprinting | Excessive tracking | 15+ data points | HIGH |
| Weak Caching | Sensitive data cached | All pages | MEDIUM |
| No Consent | Data collected without permission | All user data | HIGH |
```

---

## Creating Figures for Report

### Figure 1: XSS Attack Flow

```
[Attacker]
    ↓
[Submits malicious payload]
    ↓
[Vulnerable Web App]
    ↓ (No sanitization)
[Stored in database / Reflected in response]
    ↓
[Victim's Browser]
    ↓
[Executes malicious script]
    ↓
[Session stolen / Actions performed]
```

### Figure 2: CSRF Attack Flow

```
[Victim logged into vulnerable site]
    ↓
[Visits attacker's site]
    ↓
[Attacker's site sends forged request]
    ↓
[Browser includes victim's credentials]
    ↓
[Vulnerable site accepts request]
    ↓
[Unauthorized action performed]
```

### Figure 3: Clickjacking Visual

```
+----------------------------------+
|  Attacker's Page                 |
|  +----------------------------+  |
|  | [Click for Prize!] Button  |  |
|  +----------------------------+  |
|         ↑                        |
|  +----------------------------+  |
|  | Invisible iframe           |  |
|  | [Password Change Button]   |  |
|  +----------------------------+  |
+----------------------------------+
User thinks they're clicking prize button
but actually clicking password change!
```

---

## Evidence Collection Checklist

For each vulnerability, collect:

- [ ] Screenshot of test setup
- [ ] Screenshot of payload/input
- [ ] Screenshot of successful exploit
- [ ] Network tab showing requests/responses
- [ ] Response headers (for security header issues)
- [ ] Browser console output (if relevant)
- [ ] Code snippet showing vulnerable code
- [ ] Code snippet showing fix

---

## Demo Recording Tips

If recording a demonstration:

1. **Start with overview**: Show the home page
2. **XSS Demo**: Show reflected, stored, and DOM-based in order
3. **CSRF Demo**: Show attack page and result
4. **Clickjacking**: Show visible and invisible iframe
5. **Logic Flaws**: Demo password reset and guessable URLs
6. **Privacy Issues**: Show fingerprinting data collection
7. **Conclusion**: Summarize findings

Keep demo under 5 minutes for presentation.

---

## Common Issues and Solutions

### Issue: CORS blocks CSRF attack

**Solution**: This is expected in modern browsers. Explain that:

- Real attacks use form submission (not fetch/XHR)
- Forms don't trigger CORS preflight
- The vulnerability still exists

### Issue: Browser blocks some XSS

**Solution**:

- Try different browsers
- Explain browser XSS filters
- Use alternative payloads
- Note: Vulnerability exists even if browser blocks it

### Issue: Can't see fingerprint data

**Solution**:

- Check browser console for errors
- Ensure JavaScript is enabled
- Try different browser

---

## Report Writing Tips

### Introduction Template:

```
This report presents a security assessment of SecureShop, a deliberately
vulnerable web application designed for educational purposes. The assessment
focused on identifying injection vulnerabilities (XSS, CSRF), DOM-based
issues, clickjacking, insecure logic, and privacy concerns. Testing was
conducted using manual techniques and browser developer tools on a local
development environment.
```

### Vulnerability Description Template:

```
Vulnerability: [Name]
Location: [Page/Endpoint]
Type: [Category]
Severity: [HIGH/MEDIUM/LOW]

Description:
[Explain what the vulnerability is]

Testing Method:
[How you tested it]

Results:
[What happened]

Proof of Concept:
[Payload used]
[Screenshot]

Impact:
[Why this is dangerous]

Mitigation:
[How to fix it]
```

---

## Questions to Answer in Report

1. **What makes stored XSS more dangerous than reflected XSS?**
2. **How does DOM-based XSS differ from server-side XSS?**
3. **Why doesn't CORS fully protect against CSRF?**
4. **What headers prevent clickjacking?**
5. **Why are predictable tokens dangerous?**
6. **What is IDOR and why is it a problem?**
7. **How does browser fingerprinting violate privacy?**
8. **Why should sensitive pages not be cached?**

---
