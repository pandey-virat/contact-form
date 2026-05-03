# Contact Form — README
**Stack:** Vue 3 · PHP 7.4+ · JSON flat-file storage  
**Anti-spam:** Honeypot field + Google reCAPTCHA v3  
**No build step required** — drop files on any PHP host and go.

---

## File Structure

```
contact-form/
├── index.html          ← The form UI (Vue 3, self-contained)
├── submit.php          ← Backend: validates, emails, and saves data
├── submissions.json    ← Auto-created on first submission (git-ignore this!)
├── .htaccess           ← Apache security rules (blocks direct file access)
└── README.md           ← This file
```

---

## Dependencies

| Dependency | Version | How it's loaded | Required? |
|---|---|---|---|
| Vue 3 | 3.x | CDN (unpkg) | Yes |
| Google reCAPTCHA v3 | v3 | CDN (Google) | Yes — get free keys |
| Google Fonts | — | CDN | No — remove if offline |
| PHPMailer | 6.x | Optional (see below) | No — mail() works without it |

**No npm install. No composer install.** Everything loads from CDN or is built-in PHP.

---

## Setup Steps

### Step 1 — Get reCAPTCHA Keys (5 minutes, free)

1. Go to https://www.google.com/recaptcha/admin
2. Click **+** to create a new site
3. Label: anything (e.g. "My Website Contact Form")
4. reCAPTCHA type: **reCAPTCHA v3**
5. Domains: add your domain (e.g. `yourdomain.com`) — also add `localhost` for testing
6. Copy the two keys:
   - **Site Key** → goes in `index.html` (public, safe to expose)
   - **Secret Key** → goes in `submit.php` (private, never expose in client code)

### Step 2 — Configure index.html

Find and replace both occurrences of `YOUR_SITE_KEY` in `index.html`:

```html
<!-- Line ~20 -->
<script src="https://www.google.com/recaptcha/api.js?render=YOUR_SITE_KEY"></script>

<!-- Line ~170 (inside the Vue script) -->
const recaptchaToken = await grecaptcha.execute('YOUR_SITE_KEY', { action: 'contact_form' });
```

Replace `YOUR_SITE_KEY` with your actual Site Key from Step 1.

### Step 3 — Configure submit.php

Open `submit.php` and update the four constants at the top:

```php
define('TO_EMAIL',        'you@yourdomain.com');        // ← Your inbox
define('FROM_EMAIL',      'noreply@yourdomain.com');    // ← Must match your domain
define('RECAPTCHA_SECRET','YOUR_SECRET_KEY');           // ← Secret key from Step 1
```

### Step 4 — Upload to Server

Upload all files to your server's public directory (e.g. `public_html/` or `www/`).

```
public_html/
├── index.html
├── submit.php
├── .htaccess
└── (submissions.json will be created automatically)
```

**Permissions:**
- `submit.php` → 644
- `.htaccess` → 644
- The folder itself → 755

### Step 5 — Test It

1. Open your site in a browser
2. Submit the form with a real name and email
3. Check:
   - [ ] You receive an email at `TO_EMAIL`
   - [ ] `submissions.json` appears in the folder with the entry
   - [ ] Success message shows on screen
   - [ ] Visiting `yourdomain.com/submissions.json` shows a 403 Forbidden (thanks to .htaccess)

---

## Embedding on Additional Pages

### Option A — iframe (quickest, zero code changes)

Add this wherever you want the form to appear on any page:

```html
<iframe
  src="/contact-form/index.html"
  title="Contact Form"
  style="width: 100%; border: none; min-height: 520px;"
  loading="lazy"
></iframe>
```

**Pros:** Drop-and-forget, no JS conflicts.  
**Cons:** Can't match the parent page's exact fonts/colors.

---

### Option B — Inline Embed (recommended for seamless integration)

Copy the `<style>` block and `<div id="app">` from `index.html` into your page's HTML. Then add the script tags to the `<head>` or bottom of `<body>`:

```html
<!-- In <head> -->
<script src="https://www.google.com/recaptcha/api.js?render=YOUR_SITE_KEY"></script>
<script src="https://unpkg.com/vue@3/dist/vue.global.js"></script>

<!-- Where you want the form -->
<div id="app">
  <!-- paste the form HTML here -->
</div>

<!-- Before </body> -->
<script>
  <!-- paste the Vue createApp() script here -->
</script>
```

**Note:** If your page already uses Vue 3, you don't need the CDN `<script>` again. Just mount the contact form as a component.

---

### Option C — Vue Component (if your site uses Vue)

Convert the form into a `.vue` single-file component:

```vue
<!-- ContactForm.vue -->
<template>
  <!-- paste the <div id="app"> content here, removing id="app" -->
</template>

<script>
export default {
  name: 'ContactForm',
  data() { /* paste data() here */ },
  methods: { /* paste methods here */ }
}
</script>

<style scoped>
  /* paste the CSS here */
</style>
```

Then use it anywhere:
```html
<ContactForm />
```

---

## Improving Email Deliverability (Optional but Recommended)

PHP's built-in `mail()` works but can land in spam. For production sites, swap in **PHPMailer** with SMTP:

### Install PHPMailer (via Composer)

```bash
composer require phpmailer/phpmailer
```

### Replace the mail block in submit.php

```php
use PHPMailer\PHPMailer\PHPMailer;
require 'vendor/autoload.php';

$mailer = new PHPMailer(true);
$mailer->isSMTP();
$mailer->Host       = 'smtp.gmail.com';   // or smtp.sendgrid.net, etc.
$mailer->SMTPAuth   = true;
$mailer->Username   = 'you@gmail.com';
$mailer->Password   = 'your-app-password'; // Gmail App Password, not your login password
$mailer->SMTPSecure = 'tls';
$mailer->Port       = 587;

$mailer->setFrom(FROM_EMAIL, 'Contact Form');
$mailer->addAddress(TO_EMAIL);
$mailer->addReplyTo($email, $name);
$mailer->Subject = EMAIL_SUBJECT;
$mailer->Body    = $email_body;

$mail_sent = $mailer->send();
```

**Free SMTP options:** Gmail (500/day), Brevo (300/day), Resend (100/day).

---

## Viewing Stored Submissions

`submissions.json` grows with each submission. To read it:

**On the server (SSH):**
```bash
cat submissions.json | python3 -m json.tool
```

**In PHP (admin view):**
```php
$data = json_decode(file_get_contents('submissions.json'), true);
foreach ($data as $row) {
    echo $row['name'] . ' — ' . $row['submitted_at'] . "\n";
}
```

**Export to CSV (quick and dirty):**
```php
$data = json_decode(file_get_contents('submissions.json'), true);
$fp = fopen('export.csv', 'w');
fputcsv($fp, ['ID', 'Name', 'Email', 'Date', 'Score']);
foreach ($data as $row) {
    fputcsv($fp, [$row['id'], $row['name'], $row['email'], $row['submitted_at'], $row['score']]);
}
fclose($fp);
```

---

## Anti-Spam Explained

### Honeypot
A field named `website` is present in the HTML but made invisible with CSS (`position: absolute; left: -9999px`). Real users never see it and never fill it. Bots fill every field they find. If `website` has a value → PHP silently discards the submission (returns fake success so bots don't retry).

### reCAPTCHA v3
Google's script silently observes the user's behaviour (mouse movements, typing pattern, browser fingerprint). When the form is submitted, it returns a **score from 0.0 to 1.0**. Below 0.5 → likely a bot → PHP rejects. The user never sees a checkbox or puzzle.

You can tune `RECAPTCHA_MIN_SCORE` in `submit.php`:
- `0.3` → less aggressive (more bots slip through)
- `0.7` → more aggressive (may occasionally block real users)
- `0.5` → recommended default

---

## Troubleshooting

| Problem | Likely cause | Fix |
|---|---|---|
| Emails go to spam | mail() has poor reputation | Switch to SMTP (PHPMailer) |
| 403 on submit.php | Server blocks POST | Check your host's PHP config |
| reCAPTCHA score always 0.1 | Wrong site key / domain mismatch | Re-check keys; add `localhost` to allowed domains |
| submissions.json not created | Folder permissions | Set folder to 755, check PHP has write access |
| Form submits but no email | mail() disabled on host | Use SMTP instead |

---

## Security Notes

- `submissions.json` is protected by `.htaccess` — no one can browse to it directly
- Honeypot field is `aria-hidden="true"` — screen readers skip it
- All user input is sanitized with `strip_tags()` and `filter_var()` before use
- reCAPTCHA secret key is server-side only — never exposed to the browser
- `LOCK_EX` in `file_put_contents()` prevents race conditions on simultaneous submissions

---

## Customisation Quick Reference

| What to change | Where | Variable |
|---|---|---|
| Brand colors | `index.html` `<style>` | `--color-accent`, `--color-primary` |
| Heading text | `index.html` template | `<h1>Get in touch</h1>` |
| Success message | `index.html` template | Text inside `v-if="status === 'success'"` |
| Recipient email | `submit.php` | `TO_EMAIL` |
| Spam sensitivity | `submit.php` | `RECAPTCHA_MIN_SCORE` |
| Email format | `submit.php` | `$email_body` string |
