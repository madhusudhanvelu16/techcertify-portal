# TechCertify — Online Technical Certification Registration Portal

A complete, submission-ready **Online Technical Certification Registration Portal** built strictly with the lab stack: **Semantic HTML5**, **CSS3**, **Vanilla JavaScript (ES6+)**, **jQuery 3.7.1 (CDN)**, **PHP 8+**, and **Docker (`php:8.2-apache`)** ready for **Google Cloud Run** or free PHP hosts.

> **No React, no TypeScript, no Node.js backend, and no build step required.**

---

## Project Structure

```text
.
├── index.html          # Home page (hero, featured tracks, filters, discounts, modes, CTA)
├── register.html       # 5-step registration form + live sticky fee summary sidebar
├── process.php         # Server-side PHP 8+ validator, fee calculator, upload handler & storage
├── confirmation.php    # Printable Admit Summary & itemized 18% GST tax receipt
├── admin.php           # Lightweight faculty/demo submissions viewer (masked Gov IDs)
├── includes/
│   └── config.php      # Shared catalog, pricing, fee calculator, masking & JSON locking helpers
├── css/
│   └── style.css       # Responsive CSS3 design system (Flexbox/Grid, animations, @media print)
├── js/
│   └── script.js       # ES6+ & jQuery logic (validation, stepper, search, fees, Fill Sample, AJAX)
├── data/
│   └── .gitkeep        # Stores data/registrations.json (locked via flock on write)
├── uploads/
│   └── .htaccess       # Blocks PHP/script execution inside uploaded files directory
├── .htaccess           # Security headers & blocks direct HTTP access to data/ and includes/
├── Dockerfile          # PHP 8.2 + Apache container configured for Cloud Run (PORT 8080)
├── .dockerignore       # Keeps container image clean
└── README.md           # Documentation, rubric checklist, local & cloud deployment guide
```

---

## Quick Start (Local PHP Server)

**Requirement:** PHP 8.0+ (tested on PHP 8.2 / 8.5)

```bash
php -S localhost:8080
```

Open in your browser:
- **Home Page:** `http://localhost:8080/index.html`
- **Registration Form:** `http://localhost:8080/register.html`
- **Admin Viewer:** `http://localhost:8080/admin.php`

> **Tip:** Click **Fill Sample** in the top navigation bar on `register.html` to auto-fill realistic applicant data, 2 certifications (triggering the 10% bundle discount), Study Kit, and promo code `TECH10`.

---

## Pricing, Discount & GST Formula

Both **client-side (`js/script.js`)** and **server-side (`includes/config.php`)** use the exact same integer-rounded INR formula. On submission, `process.php` ignores client totals and recomputes everything from authoritative catalog prices:

1. **Exam Subtotal** = Sum of selected certification fees
2. **Official Study Kit & Mock Exams** = `count × ₹2,500` (if selected)
3. **Multi-Exam Bundle Discount** = `10%` of Exam Subtotal (automatic for `2+` certifications)
4. **After Bundle** = `Exam Subtotal + Study Kit − Bundle Discount`
5. **Promo Discount** = `TECH10` (`10%` of After Bundle) or `EARLY500` (flat `₹500`)
6. **Taxable Amount** = `max(0, After Bundle − Promo Discount)`
7. **GST (18%)** = `round(Taxable Amount × 0.18)`
8. **Total Payable** = `Taxable Amount + GST`

### Certification Catalog (8 Exams)

| Code | Certification Title | Domain | Level | Fee (INR) |
|------|---------------------|--------|-------|-----------|
| `TC-CLD-101` | Cloud Solutions Architect – Associate | Cloud & DevOps | Associate | ₹12,500 |
| `TC-CLD-204` | Kubernetes & DevOps Engineer – Professional | Cloud & DevOps | Professional | ₹18,000 |
| `TC-SEC-102` | Certified Cybersecurity Analyst – Associate | Cybersecurity | Associate | ₹14,000 |
| `TC-SEC-301` | Zero-Trust Security Architect – Expert | Cybersecurity | Expert | ₹24,500 |
| `TC-AI-205` | Machine Learning & GenAI Engineer – Professional | AI & Data | Professional | ₹19,500 |
| `TC-AI-103` | Data Engineering & Analytics Specialist – Associate | AI & Data | Associate | ₹11,500 |
| `TC-ARC-202` | Full-Stack Web Systems Architect – Professional | Architecture | Professional | ₹16,000 |
| `TC-ARC-305` | Distributed Systems & Microservices – Expert | Architecture | Expert | ₹22,000 |

---

## Security Features

- **Server-side Fee Recomputation:** Prevents tampering with prices, discounts, or GST in DevTools.
- **Government ID Masking:** Masks Aadhaar / Passport / PAN / Driver's License to last 4 characters before saving to `data/registrations.json` and `$_SESSION`.
- **XSS Output Escaping:** Uses `htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')` via `tc_e()`.
- **Upload Hardening:** Validates extension (`pdf`, `jpg`, `jpeg`, `png`), max size (`5 MB`), real MIME type (`finfo_file`), renames files randomly, and blocks script execution in `uploads/.htaccess`.
- **Concurrent File Locking:** Uses `flock($fp, LOCK_EX)` when writing `data/registrations.json`.
- **Independent Validation:** Works both via AJAX (`X-Requested-With: XMLHttpRequest`) and direct non-JS `POST` requests to `process.php`.

---

## Cloud Deployment

### Option 1: Docker Local Verification

```bash
docker build -t techcertify-portal .
docker run --rm -p 8080:8080 techcertify-portal
```

Visit `http://localhost:8080`.

### Option 2: Google Cloud Run (Recommended)

```bash
# 1. Authenticate and set your project
gcloud auth login
gcloud config set project YOUR_PROJECT_ID

# 2. Deploy directly from source using Dockerfile (listens on port 8080)
gcloud run deploy techcertify-portal \
  --source . \
  --region asia-south1 \
  --port 8080 \
  --allow-unauthenticated
```

> **Note on Ephemeral Storage:** On Cloud Run, local container storage (`data/registrations.json` and `uploads/`) resets when a container scales down or redeploys. For persistent production storage across revisions, mount a Cloud Storage FUSE bucket or swap `tc_save_registration()` in `includes/config.php` to PDO (Cloud SQL / SQLite / MySQL).

### Option 3: Render / Railway (Docker)

1. Push this repository to GitHub.
2. Create a new **Web Service** on [Render](https://render.com) or [Railway](https://railway.app).
3. Select **Deploy from Dockerfile** — the app automatically binds to port `8080` (`PORT` env var supported).

### Option 4: InfinityFree / Shared PHP 8+ Hosting

1. Upload all project files (except `Dockerfile` and `.dockerignore`) into `htdocs/`.
2. Ensure `data/` and `uploads/` folders are writable (`755`/`775`).
3. Visit your assigned domain — no database setup required!

---

## Rubric & Verification Checklist

- [x] **Semantic HTML5** (`index.html`, `register.html`, `confirmation.php`, `admin.php`)
- [x] **Custom CSS3** with Flexbox/Grid, responsive breakpoints (375px / 768px / 1024px / 1440px), stepper bar, error/success states, and `@media print` stylesheet
- [x] **Vanilla ES6+ JS & jQuery 3.7.1 CDN** (`$(document).ready`, selectors, `.fadeIn()`, `.slideDown()`, `.slideToggle()`, live fee calculation, skill chip toggle, search/filter, Fill Sample button, AJAX submit)
- [x] **All 5 Required Form Sections** (Applicant Details, Qualification & Experience, 8 Certifications + Study Kit + 10% Bundle, In-Person vs Online Proctored + Promo Codes, Review & Declaration)
- [x] **PHP 8+ Processing** (independent server validation, `htmlspecialchars()`, server-side fee + 18% GST recomputation, MIME/size-checked file upload, Gov ID masking, `TC-2026-XXXXX` ID generation, `data/registrations.json` persistence, `$_SESSION` handoff)
- [x] **Confirmation Receipt** (printable Admit Summary + GST Tax Invoice + submit another registration)
- [x] **Admin Demo Viewer** (`admin.php` with KPI cards, search, mode filter, masked IDs, transcript & receipt links)
- [x] **Cloud-Ready Container** (`Dockerfile` with PHP 8.2 + Apache exposing port `8080` + `.dockerignore`)
