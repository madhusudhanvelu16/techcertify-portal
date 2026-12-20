/**
 * TechCertify — Online Technical Certification Registration Portal
 * Client-side Vanilla JS (ES6+) & jQuery 3.7.1 Logic
 *
 * Handles:
 *  - Home page certification showcase & domain filtering
 *  - Multi-step registration navigation & smooth jQuery transitions
 *  - Real-time field validation with inline error feedback
 *  - Technical skill chip toggling & custom skill creation
 *  - Optional transcript upload validation & preview (PDF/JPG/PNG, <= 5 MB)
 *  - Certification search/filter, multi-select fee calculation, bundle & promo discounts
 *  - Dynamic In-Person vs Online Proctored mode toggle (.slideDown/.slideUp)
 *  - Special accommodations toggle (.slideToggle)
 *  - Live sticky Registration Summary & GST Breakdown sidebar
 *  - Step 5 Review rendering with Edit navigation
 *  - Fill Sample demo button
 *  - AJAX multipart POST submission to process.php with graceful error handling
 */

'use strict';

// ============================================================================
// Certification Catalog (Matches server-side includes/config.php exactly)
// ============================================================================
const CERTIFICATIONS = [
  {
    id: 'cloud-solutions-assoc',
    code: 'TC-CLD-101',
    title: 'Cloud Solutions Architect – Associate',
    domain: 'Cloud & DevOps',
    level: 'Associate',
    fee: 12500,
    duration: '120 mins',
    questions: '65 Qs',
    desc: 'Design resilient, secure, and cost-optimized cloud architectures across compute, networking, and storage.'
  },
  {
    id: 'k8s-devops-pro',
    code: 'TC-CLD-204',
    title: 'Kubernetes & DevOps Engineer – Professional',
    domain: 'Cloud & DevOps',
    level: 'Professional',
    fee: 18000,
    duration: '150 mins',
    questions: '75 Qs',
    desc: 'Master container orchestration, Helm, GitOps CI/CD pipelines, observability, and cluster hardening.'
  },
  {
    id: 'cyber-analyst-assoc',
    code: 'TC-SEC-102',
    title: 'Certified Cybersecurity Analyst – Associate',
    domain: 'Cybersecurity',
    level: 'Associate',
    fee: 14000,
    duration: '120 mins',
    questions: '70 Qs',
    desc: 'Perform threat monitoring, vulnerability assessment, SIEM triage, and incident response operations.'
  },
  {
    id: 'zero-trust-expert',
    code: 'TC-SEC-301',
    title: 'Zero-Trust Security Architect – Expert',
    domain: 'Cybersecurity',
    level: 'Expert',
    fee: 24500,
    duration: '180 mins',
    questions: '80 Qs',
    desc: 'Architect enterprise IAM, micro-segmentation, PKI, cryptography, and zero-trust governance frameworks.'
  },
  {
    id: 'ml-genai-pro',
    code: 'TC-AI-205',
    title: 'Machine Learning & GenAI Engineer – Professional',
    domain: 'AI & Data',
    level: 'Professional',
    fee: 19500,
    duration: '150 mins',
    questions: '70 Qs',
    desc: 'Build, evaluate, and deploy production ML pipelines, RAG systems, and LLM applications responsibly.'
  },
  {
    id: 'data-eng-assoc',
    code: 'TC-AI-103',
    title: 'Data Engineering & Analytics Specialist – Associate',
    domain: 'AI & Data',
    level: 'Associate',
    fee: 11500,
    duration: '120 mins',
    questions: '65 Qs',
    desc: 'Develop scalable ETL/ELT workflows, dimensional warehouses, streaming ingestion, and SQL analytics.'
  },
  {
    id: 'fullstack-arch-pro',
    code: 'TC-ARC-202',
    title: 'Full-Stack Web Systems Architect – Professional',
    domain: 'Architecture',
    level: 'Professional',
    fee: 16000,
    duration: '150 mins',
    questions: '70 Qs',
    desc: 'Engineer high-availability APIs, caching layers, database scaling strategies, and secure web platforms.'
  },
  {
    id: 'distributed-sys-expert',
    code: 'TC-ARC-305',
    title: 'Distributed Systems & Microservices – Expert',
    domain: 'Architecture',
    level: 'Expert',
    fee: 22000,
    duration: '180 mins',
    questions: '80 Qs',
    desc: 'Design fault-tolerant event-driven systems, consensus protocols, observability, and global scale reliability.'
  }
];

const STUDY_KIT_PER_EXAM = 2500;
const GST_RATE = 0.18;
const MAX_UPLOAD_BYTES = 5 * 1024 * 1024;
const ALLOWED_EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png'];
const PROMO_CODES = {
  TECH10: { type: 'percent', value: 10, label: '10% additional discount applied!' },
  EARLY500: { type: 'flat', value: 500, label: 'Flat ₹500 early bird discount applied!' }
};

const ID_RULES = {
  Aadhaar: {
    placeholder: 'e.g., 234567890123 (12 digits)',
    hint: 'Enter 12-digit Aadhaar number (spaces optional). Stored masked as last 4 digits.',
    validate: (v) => /^\d{12}$/.test(v.replace(/\s+/g, '')),
    message: 'Aadhaar number must contain exactly 12 digits.'
  },
  'PAN Card': {
    placeholder: 'e.g., ABCDE1234F',
    hint: 'Format: 5 uppercase letters, 4 digits, 1 uppercase letter.',
    validate: (v) => /^[A-Z]{5}\d{4}[A-Z]$/i.test(v.trim()),
    message: 'PAN Card must follow format ABCDE1234F.'
  },
  Passport: {
    placeholder: 'e.g., K1234567',
    hint: 'Enter 6–12 alphanumeric characters.',
    validate: (v) => /^[A-Z0-9]{6,12}$/i.test(v.replace(/\s+/g, '')),
    message: 'Passport number must be 6 to 12 alphanumeric characters.'
  },
  "Driver's License": {
    placeholder: 'e.g., TN2420220012345',
    hint: 'Enter 8–20 alphanumeric characters (hyphens/spaces allowed).',
    validate: (v) => /^[A-Z0-9]{8,20}$/i.test(v.replace(/[\s-]+/g, '')),
    message: "Driver's License must be 8 to 20 alphanumeric characters."
  }
};

// ============================================================================
// Formatting & Helper Utilities
// ============================================================================
function formatINR(amount) {
  const num = Math.round(Number(amount) || 0);
  return '₹' + num.toLocaleString('en-IN');
}

function escapeHTML(str) {
  return String(str ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

function getLevelBadgeClass(level) {
  if (level === 'Associate') return 'badge-green';
  if (level === 'Professional') return 'badge-blue';
  return 'badge-amber';
}

function getMinExamDateStr() {
  const d = new Date();
  d.setDate(d.getDate() + 3);
  const y = d.getFullYear();
  const m = String(d.getMonth() + 1).padStart(2, '0');
  const day = String(d.getDate()).padStart(2, '0');
  return `${y}-${m}-${day}`;
}

function maskIdPreview(raw) {
  const cleaned = String(raw || '').replace(/\s+/g, '');
  if (cleaned.length <= 4) return cleaned;
  return '•'.repeat(cleaned.length - 4) + cleaned.slice(-4);
}

function showToast(message, isError = false) {
  const $toast = $('#toast');
  if (!$toast.length) return;
  $toast.text(message).toggleClass('error', isError).stop(true, true).fadeIn(200);
  clearTimeout(window.__tcToastTimer);
  window.__tcToastTimer = setTimeout(() => {
    $toast.fadeOut(300);
  }, 3400);
}

// ============================================================================
// Shared Navigation Initialization
// ============================================================================
$(document).ready(function () {
  // Mobile nav toggle
  $('#navToggle').on('click', function () {
    const $nav = $('#navLinks');
    const isOpen = $nav.toggleClass('open').hasClass('open');
    $(this).attr('aria-expanded', String(isOpen));
  });

  // Home page certification grid
  if ($('#homeCertGrid').length) {
    initHomePage();
  }

  // Registration page flow
  if ($('#registrationForm').length) {
    initRegistrationPage();
  }
});

// ============================================================================
// Home Page Showcase
// ============================================================================
function initHomePage() {
  function renderHomeCards(domain) {
    const list = domain === 'all'
      ? CERTIFICATIONS
      : CERTIFICATIONS.filter((c) => c.domain === domain);

    const html = list.map((c) => `
      <article class="track-card">
        <div class="track-meta">
          <span class="badge ${getLevelBadgeClass(c.level)}">${escapeHTML(c.level)}</span>
          <span class="track-code">${escapeHTML(c.code)}</span>
        </div>
        <h3>${escapeHTML(c.title)}</h3>
        <p class="track-desc">${escapeHTML(c.desc)}</p>
        <div class="track-details">
          <span>${escapeHTML(c.domain)}</span>
          <span>&bull;</span>
          <span>${escapeHTML(c.duration)}</span>
          <span>&bull;</span>
          <span>${escapeHTML(c.questions)}</span>
        </div>
        <div class="track-footer">
          <div class="track-price">
            ${formatINR(c.fee)}
            <small>+ 18% GST</small>
          </div>
          <a href="register.html?cert=${encodeURIComponent(c.id)}" class="btn btn-primary btn-sm">
            Register
          </a>
        </div>
      </article>
    `).join('');

    $('#homeCertGrid').stop(true, true).hide().html(html).fadeIn(220);
  }

  renderHomeCards('all');

  $('#homeFilterPills').on('click', '.filter-pill', function () {
    $('#homeFilterPills .filter-pill').removeClass('active');
    $(this).addClass('active');
    renderHomeCards($(this).data('domain'));
  });
}

// ============================================================================
// Registration Portal Controller
// ============================================================================
function initRegistrationPage() {
  const state = {
    currentStep: 1,
    totalSteps: 5,
    maxVisited: 1,
    selectedCerts: new Set(),
    selectedSkills: new Set(),
    appliedPromo: ''
  };

  // Dynamic minimum exam date (+3 days)
  const minExamDate = getMinExamDateStr();
  $('#exam_date').attr('min', minExamDate);

  // Set reasonable DOB max (at least 15 years old)
  const maxDob = new Date();
  maxDob.setFullYear(maxDob.getFullYear() - 15);
  $('#dob').attr('max', maxDob.toISOString().split('T')[0]);

  // Pre-select cert from URL query param (?cert=...)
  const params = new URLSearchParams(window.location.search);
  const preCert = params.get('cert');
  if (preCert && CERTIFICATIONS.some((c) => c.id === preCert)) {
    state.selectedCerts.add(preCert);
    showToast('Pre-selected certification from Home Page.');
  }

  // ---- Fee Calculator (Matches process.php formula identically) ----
  function computeFees() {
    let subtotal = 0;
    const chosen = [];
    CERTIFICATIONS.forEach((c) => {
      if (state.selectedCerts.has(c.id)) {
        subtotal += c.fee;
        chosen.push(c);
      }
    });

    const count = chosen.length;
    const includeKit = $('#include_study_kit').is(':checked');
    const studyKit = includeKit ? count * STUDY_KIT_PER_EXAM : 0;
    const gross = subtotal + studyKit;
    const bundleDiscount = count >= 2 ? Math.round(subtotal * 0.10) : 0;
    const afterBundle = gross - bundleDiscount;

    let promoDiscount = 0;
    if (state.appliedPromo && PROMO_CODES[state.appliedPromo] && afterBundle > 0) {
      const rule = PROMO_CODES[state.appliedPromo];
      promoDiscount = rule.type === 'percent'
        ? Math.round(afterBundle * (rule.value / 100))
        : Math.min(rule.value, afterBundle);
    }

    const taxable = Math.max(0, afterBundle - promoDiscount);
    const gst = Math.round(taxable * GST_RATE);
    const total = taxable + gst;

    return { chosen, count, includeKit, subtotal, studyKit, bundleDiscount, promoDiscount, taxable, gst, total };
  }

  // ---- Render Certification Catalog ----
  function renderCatalog() {
    const query = ($('#certSearch').val() || '').trim().toLowerCase();
    const domain = $('#domainFilter').val();
    const level = $('#levelFilter').val();

    const filtered = CERTIFICATIONS.filter((c) => {
      if (domain !== 'all' && c.domain !== domain) return false;
      if (level !== 'all' && c.level !== level) return false;
      if (query) {
        const hay = `${c.title} ${c.code} ${c.domain} ${c.level} ${c.desc}`.toLowerCase();
        if (!hay.includes(query)) return false;
      }
      return true;
    });

    $('#catalogShowingCount').text(filtered.length);
    $('#catalogSelectedCount').text(state.selectedCerts.size);

    if (!filtered.length) {
      $('#certCatalogGrid').html(
        '<div class="empty-catalog">No certifications match your search filters. Try clearing your search query or switching to All Domains.</div>'
      );
      return;
    }

    const html = filtered.map((c) => {
      const checked = state.selectedCerts.has(c.id);
      return `
        <label class="cert-option ${checked ? 'selected' : ''}" data-cert-id="${escapeHTML(c.id)}">
          <input type="checkbox" name="certifications[]" value="${escapeHTML(c.id)}" ${checked ? 'checked' : ''}>
          <div class="cert-option-top">
            <div>
              <span class="badge ${getLevelBadgeClass(c.level)}" style="margin-bottom:6px;">${escapeHTML(c.level)}</span>
              <h3>${escapeHTML(c.title)}</h3>
            </div>
            <span class="cert-check-ui" aria-hidden="true">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
            </span>
          </div>
          <p class="cert-option-desc">${escapeHTML(c.desc)}</p>
          <div class="cert-option-foot">
            <span class="field-hint">${escapeHTML(c.domain)} &bull; ${escapeHTML(c.duration)}</span>
            <span class="cert-option-price">${formatINR(c.fee)}</span>
          </div>
        </label>
      `;
    }).join('');

    $('#certCatalogGrid').html(html);
  }

  // ---- Update Sidebar & Bundle Banner ----
  function updateSummary() {
    const f = computeFees();

    // Hidden selection count & bundle banner
    $('#catalogSelectedCount').text(f.count);
    if (f.count >= 2) {
      $('#bundleBannerText').html(
        `Bundle discount unlocked! You are saving <strong>${formatINR(f.bundleDiscount)}</strong> (10% off exam fees) across ${f.count} certifications.`
      );
      $('#bundleBanner').css({ background: '#ecfdf5', borderColor: '#6ee7b7', color: '#065f46' });
    } else {
      $('#bundleBannerText').text(
        f.count === 1
          ? 'Add 1 more certification to unlock an automatic 10% multi-exam bundle discount!'
          : 'Select 2 or more certifications to automatically save 10% on exam fees!'
      );
      $('#bundleBanner').css({ background: '', borderColor: '', color: '' });
    }

    // Study kit card state
    $('#studyKitCard').toggleClass('active', f.includeKit);

    // Selected exams in sidebar
    if (f.count === 0) {
      $('#sidebarEmpty').show();
      $('#sidebarCertList').hide().empty();
    } else {
      $('#sidebarEmpty').hide();
      const items = f.chosen.map((c) => `
        <li class="summary-cert-item">
          <span class="name">${escapeHTML(c.title)}</span>
          <span class="price">${formatINR(c.fee)}</span>
        </li>
      `).join('');
      $('#sidebarCertList').html(items).show();
    }

    $('#sumSubtotal').text(formatINR(f.subtotal));

    if (f.studyKit > 0) {
      $('#sumStudyKitQty').text(f.count);
      $('#sumStudyKit').text(formatINR(f.studyKit));
      $('#sumStudyKitRow').slideDown(160);
    } else {
      $('#sumStudyKitRow').slideUp(160);
    }

    if (f.bundleDiscount > 0) {
      $('#sumBundle').text('-' + formatINR(f.bundleDiscount));
      $('#sumBundleRow').slideDown(160);
    } else {
      $('#sumBundleRow').slideUp(160);
    }

    if (f.promoDiscount > 0 && state.appliedPromo) {
      $('#sumPromoLabel').text(state.appliedPromo);
      $('#sumPromo').text('-' + formatINR(f.promoDiscount));
      $('#sumPromoRow').slideDown(160);
    } else {
      $('#sumPromoRow').slideUp(160);
    }

    $('#sumGst').text(formatINR(f.gst));
    $('#sumTotal').text(formatINR(f.total));

    // Exam preferences meta
    const mode = $('input[name="exam_mode"]:checked').val();
    if (mode === 'online') {
      const checksDone = $('.sys-check:checked').length;
      $('#sumMode').text('Online Proctored');
      $('#sumCenter').text(`${checksDone}/5 checks ready`);
    } else {
      const pri = $('#primary_center').val();
      const bak = $('#backup_center').val();
      $('#sumMode').text('In-Person Test Center');
      $('#sumCenter').text(pri ? (bak ? `${pri} (Backup: ${bak})` : pri) : 'Not selected');
    }

    $('#sumDate').text($('#exam_date').val() || 'Not selected');
    const slotText = $('#exam_slot').val();
    $('#sumSlot').text(slotText ? slotText.split(' (')[0] : 'Not selected');

    // Also refresh Step 5 breakdown if visible
    if (state.currentStep === 5) {
      renderReview();
    }
  }

  // ---- Field Error Helpers ----
  function setError(fieldId, msg) {
    const $err = $(`#err-${fieldId}`);
    if (!$err.length) return;
    const $field = $err.closest('.field');
    if (msg) {
      $err.text(msg).show();
      $field.addClass('has-error').removeClass('is-valid');
    } else {
      $err.text('').hide();
      $field.removeClass('has-error');
      const $ctrl = $(`#${fieldId}`);
      if ($ctrl.length && String($ctrl.val() || '').trim() !== '') {
        $field.addClass('is-valid');
      } else {
        $field.removeClass('is-valid');
      }
    }
  }

  function clearAllErrors() {
    $('.field').removeClass('has-error is-valid');
    $('.field-error').text('').hide();
    $('#formGlobalAlert').removeClass('show').hide().empty();
  }

  // ---- Individual Field Validator ----
  function validateField(id) {
    const val = String($(`#${id}`).val() || '').trim();

    switch (id) {
      case 'full_name':
        if (val.length < 3) { setError(id, 'Please enter your full legal name (at least 3 characters).'); return false; }
        if (!/^[a-zA-Z\s.'-]+$/.test(val)) { setError(id, 'Name can only contain letters, spaces, dots, hyphens, and apostrophes.'); return false; }
        setError(id, ''); return true;

      case 'email':
        if (!val) { setError(id, 'Email address is required.'); return false; }
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(val)) { setError(id, 'Please enter a valid email address.'); return false; }
        setError(id, ''); return true;

      case 'mobile': {
        const digits = val.replace(/\D/g, '');
        const clean = digits.length === 12 && digits.startsWith('91') ? digits.slice(2) : digits;
        if (!/^[6-9]\d{9}$/.test(clean)) { setError(id, 'Enter a valid 10-digit Indian mobile number starting with 6–9.'); return false; }
        setError(id, ''); return true;
      }

      case 'dob': {
        if (!val) { setError(id, 'Date of birth is required.'); return false; }
        const dobDate = new Date(val + 'T00:00:00');
        const now = new Date();
        const age = (now - dobDate) / (365.25 * 24 * 60 * 60 * 1000);
        if (isNaN(dobDate.getTime()) || dobDate >= now) { setError(id, 'Date of birth must be a valid past date.'); return false; }
        if (age < 15 || age > 95) { setError(id, 'Applicant age must be between 15 and 95 years.'); return false; }
        setError(id, ''); return true;
      }

      case 'gov_id_type':
        if (!val) { setError(id, 'Please select a government ID type.'); return false; }
        setError(id, ''); return true;

      case 'gov_id_number': {
        const idType = $('#gov_id_type').val();
        if (!val) { setError(id, 'Government ID number is required.'); return false; }
        if (idType && ID_RULES[idType] && !ID_RULES[idType].validate(val)) {
          setError(id, ID_RULES[idType].message);
          return false;
        }
        setError(id, ''); return true;
      }

      case 'street':
        if (val.length < 5) { setError(id, 'Please enter your complete street address.'); return false; }
        setError(id, ''); return true;

      case 'city':
      case 'state':
        if (val.length < 2) { setError(id, `Please enter a valid ${id}.`); return false; }
        setError(id, ''); return true;

      case 'pin_code': {
        const country = $('#country').val();
        if (!val) { setError(id, 'PIN / Postal code is required.'); return false; }
        if (country === 'India' && !/^\d{6}$/.test(val)) {
          setError(id, 'Indian PIN code must be exactly 6 digits.'); return false;
        }
        if (country !== 'India' && !/^[A-Za-z0-9\s-]{4,10}$/.test(val)) {
          setError(id, 'Enter a valid postal code (4–10 characters).'); return false;
        }
        setError(id, ''); return true;
      }

      case 'country':
        if (!val) { setError(id, 'Please select a country.'); return false; }
        setError(id, ''); return true;

      case 'qualification':
      case 'current_status':
      case 'experience_years':
      case 'exam_slot':
      case 'exam_language':
        if (!val) { setError(id, 'Please make a selection.'); return false; }
        setError(id, ''); return true;

      case 'specialization':
      case 'institution':
        if (val.length < 2) { setError(id, 'This field is required.'); return false; }
        setError(id, ''); return true;

      case 'grad_year': {
        const yr = parseInt(val, 10);
        if (!yr || yr < 1970 || yr > 2032) { setError(id, 'Enter a graduation year between 1970 and 2032.'); return false; }
        setError(id, ''); return true;
      }

      case 'primary_center':
        if ($('input[name="exam_mode"]:checked').val() !== 'in-person') { setError(id, ''); return true; }
        if (!val) { setError(id, 'Select a primary test center.'); return false; }
        setError(id, ''); return true;

      case 'backup_center':
        if ($('input[name="exam_mode"]:checked').val() !== 'in-person') { setError(id, ''); return true; }
        if (!val) { setError(id, 'Select a backup test center.'); return false; }
        if (val === $('#primary_center').val()) { setError(id, 'Backup center must be different from primary center.'); return false; }
        setError(id, ''); return true;

      case 'exam_date':
        if (!val) { setError(id, 'Preferred exam date is required.'); return false; }
        if (val < minExamDate) { setError(id, `Exam date must be on or after ${minExamDate} (min 3 days ahead).`); return false; }
        setError(id, ''); return true;

      default:
        return true;
    }
  }

  // ---- Step-level Validation ----
  function validateStep(step) {
    let valid = true;

    if (step === 1) {
      ['full_name', 'email', 'mobile', 'dob', 'gov_id_type', 'gov_id_number', 'street', 'city', 'state', 'pin_code', 'country']
        .forEach((id) => { if (!validateField(id)) valid = false; });
    } else if (step === 2) {
      ['qualification', 'specialization', 'institution', 'grad_year', 'current_status', 'experience_years']
        .forEach((id) => { if (!validateField(id)) valid = false; });
      if (!validateUploadFile()) valid = false;
    } else if (step === 3) {
      if (state.selectedCerts.size < 1) {
        $('#err-certifications').text('Please select at least 1 certification exam to continue.').show();
        valid = false;
      } else {
        $('#err-certifications').text('').hide();
      }
    } else if (step === 4) {
      const mode = $('input[name="exam_mode"]:checked').val();
      if (mode === 'in-person') {
        if (!validateField('primary_center')) valid = false;
        if (!validateField('backup_center')) valid = false;
        $('#err-sys_checks').text('').hide();
      } else {
        if ($('.sys-check:checked').length < 5) {
          $('#err-sys_checks').text('Please confirm all 5 system readiness items for Online Proctored mode.').show();
          valid = false;
        } else {
          $('#err-sys_checks').text('').hide();
        }
      }
      ['exam_date', 'exam_slot', 'exam_language'].forEach((id) => { if (!validateField(id)) valid = false; });
    } else if (step === 5) {
      if (!$('#declaration').is(':checked')) {
        $('#err-declaration').text('You must accept the declaration before submitting your registration.').show();
        valid = false;
      } else {
        $('#err-declaration').text('').hide();
      }
    }

    return valid;
  }

  // ---- Step Navigation ----
  function goToStep(step, scrollTop = true) {
    if (step < 1 || step > state.totalSteps) return;
    state.currentStep = step;
    if (step > state.maxVisited) state.maxVisited = step;

    $('.form-step').removeClass('active').hide();
    $(`#step-${step}`).addClass('active').stop(true, true).fadeIn(220);

    // Update stepper UI
    $('.step-item').each(function () {
      const s = Number($(this).data('step'));
      $(this).removeClass('active completed');
      if (s === step) {
        $(this).addClass('active');
      } else if (s < step) {
        $(this).addClass('completed');
      }
    });

    const pct = (step / state.totalSteps) * 100;
    $('#progressBarFill').css('width', pct + '%');

    $('#prevStepBtn').prop('disabled', step === 1);
    if (step === state.totalSteps) {
      $('#nextStepBtn').hide();
      $('#submitBtn').show();
      renderReview();
    } else {
      $('#nextStepBtn').show();
      $('#submitBtn').hide();
    }

    if (scrollTop) {
      $('html, body').animate({ scrollTop: Math.max(0, $('.stepper-wrap').offset().top - 72) }, 220);
    }
  }

  $('#nextStepBtn').on('click', function () {
    if (!validateStep(state.currentStep)) {
      const $firstErr = $(`#step-${state.currentStep} .has-error`).first();
      if ($firstErr.length) {
        $('html, body').animate({ scrollTop: $firstErr.offset().top - 120 }, 220);
      }
      showToast('Please fix the highlighted fields before proceeding.', true);
      return;
    }
    goToStep(state.currentStep + 1);
  });

  $('#prevStepBtn').on('click', function () {
    goToStep(state.currentStep - 1);
  });

  $('#stepper').on('click', '.step-item', function () {
    const target = Number($(this).data('step'));
    if (target <= state.currentStep) {
      goToStep(target);
    } else {
      // Validate intermediate steps before jumping forward
      for (let s = state.currentStep; s < target; s++) {
        if (!validateStep(s)) {
          goToStep(s);
          showToast(`Please complete Step ${s} before jumping ahead.`, true);
          return;
        }
      }
      goToStep(target);
    }
  });

  // Review "Edit" buttons
  $('#registrationForm').on('click', '[data-goto-step]', function () {
    goToStep(Number($(this).data('goto-step')));
  });

  // ---- Real-time Validation Listeners ----
  const blurIds = '#full_name, #email, #mobile, #dob, #gov_id_type, #gov_id_number, #street, #city, #state, #pin_code, #country, #qualification, #specialization, #institution, #grad_year, #current_status, #experience_years, #primary_center, #backup_center, #exam_date, #exam_slot, #exam_language';
  $(blurIds).on('blur change', function () {
    validateField(this.id);
    updateSummary();
  });

  $('#gov_id_type').on('change', function () {
    const rule = ID_RULES[$(this).val()];
    if (rule) {
      $('#gov_id_number').attr('placeholder', rule.placeholder);
      $('#govIdHint').text(rule.hint);
    } else {
      $('#gov_id_number').attr('placeholder', 'Select ID type first');
      $('#govIdHint').text('For privacy, only the last 4 digits are stored and displayed after submission.');
    }
    if ($('#gov_id_number').val().trim()) validateField('gov_id_number');
  });

  $('#country').on('change', function () {
    if ($('#pin_code').val().trim()) validateField('pin_code');
  });

  $('#primary_center').on('change', function () {
    if ($('#backup_center').val()) validateField('backup_center');
  });

  $('#declaration').on('change', function () {
    if ($(this).is(':checked')) $('#err-declaration').text('').hide();
  });

  // ---- Technical Skills Chip Manager ----
  function syncSkillsHidden() {
    const arr = Array.from(state.selectedSkills);
    $('#skillsHidden').val(arr.join(','));
    $('#selectedSkillsCount').text(arr.length);
  }

  $('#skillChipPool').on('click', '.skill-chip', function () {
    const skill = String($(this).data('skill'));
    if (state.selectedSkills.has(skill)) {
      state.selectedSkills.delete(skill);
      $(this).removeClass('selected');
    } else {
      state.selectedSkills.add(skill);
      $(this).addClass('selected');
    }
    syncSkillsHidden();
  });

  function addCustomSkill() {
    const raw = $('#customSkillInput').val().trim();
    if (!raw) return;
    if (raw.length > 40) {
      showToast('Skill name must be 40 characters or less.', true);
      return;
    }
    const exists = Array.from(state.selectedSkills).some((s) => s.toLowerCase() === raw.toLowerCase());
    if (exists) {
      showToast('That skill is already added.', true);
      $('#customSkillInput').val('');
      return;
    }

    // Highlight existing chip if it matches a built-in chip
    const $existingChip = $('#skillChipPool .skill-chip').filter(function () {
      return String($(this).data('skill')).toLowerCase() === raw.toLowerCase();
    });
    if ($existingChip.length) {
      const canonical = String($existingChip.data('skill'));
      state.selectedSkills.add(canonical);
      $existingChip.addClass('selected');
    } else {
      state.selectedSkills.add(raw);
      const $btn = $('<button>', {
        type: 'button',
        class: 'skill-chip selected',
        'data-skill': raw
      }).html(`${escapeHTML(raw)} <span class="chip-remove" aria-hidden="true">&times;</span>`);
      $('#skillChipPool').append($btn);
    }

    $('#customSkillInput').val('');
    syncSkillsHidden();
  }

  $('#addCustomSkillBtn').on('click', addCustomSkill);
  $('#customSkillInput').on('keydown', function (e) {
    if (e.key === 'Enter') {
      e.preventDefault();
      addCustomSkill();
    }
  });

  // ---- File Upload Validation & Preview ----
  function validateUploadFile() {
    const input = document.getElementById('transcript');
    if (!input || !input.files || !input.files.length) {
      $('#err-transcript').text('').hide();
      $('#filePreview').removeClass('show');
      return true;
    }

    const file = input.files[0];
    const ext = file.name.includes('.') ? file.name.split('.').pop().toLowerCase() : '';
    if (!ALLOWED_EXTENSIONS.includes(ext)) {
      $('#err-transcript').text('Invalid file format. Only PDF, JPG, JPEG, and PNG files are allowed.').show();
      $('#filePreview').removeClass('show');
      return false;
    }
    if (file.size > MAX_UPLOAD_BYTES) {
      $('#err-transcript').text('File exceeds the 5 MB limit. Please upload a smaller file.').show();
      $('#filePreview').removeClass('show');
      return false;
    }

    const sizeText = file.size >= 1024 * 1024
      ? (file.size / (1024 * 1024)).toFixed(2) + ' MB'
      : Math.max(1, Math.round(file.size / 1024)) + ' KB';

    $('#filePreviewName').text(file.name);
    $('#filePreviewSize').text(`${ext.toUpperCase()} • ${sizeText}`);
    $('#filePreview').addClass('show');
    $('#err-transcript').text('').hide();
    return true;
  }

  $('#transcript').on('change', validateUploadFile);

  $('#removeFileBtn').on('click', function () {
    $('#transcript').val('');
    $('#filePreview').removeClass('show');
    $('#err-transcript').text('').hide();
  });

  const $dropzone = $('#uploadDropzone');
  $dropzone.on('dragover dragenter', function (e) {
    e.preventDefault();
    $(this).addClass('dragover');
  }).on('dragleave dragend drop', function (e) {
    e.preventDefault();
    $(this).removeClass('dragover');
  });

  // ---- Certification Search, Filter & Multi-Select ----
  $('#certSearch').on('input', renderCatalog);
  $('#domainFilter, #levelFilter').on('change', renderCatalog);

  $('#certCatalogGrid').on('change', 'input[type="checkbox"]', function () {
    const id = $(this).val();
    const $card = $(this).closest('.cert-option');
    if ($(this).is(':checked')) {
      state.selectedCerts.add(id);
      $card.addClass('selected');
    } else {
      state.selectedCerts.delete(id);
      $card.removeClass('selected');
    }
    if (state.selectedCerts.size > 0) {
      $('#err-certifications').text('').hide();
    }
    updateSummary();
  });

  $('#include_study_kit').on('change', updateSummary);

  // ---- Exam Mode Toggle (Animated with jQuery .slideDown / .slideUp) ----
  $('input[name="exam_mode"]').on('change', function () {
    const mode = $(this).val();
    $('.mode-radio-card').removeClass('selected');
    $(this).closest('.mode-radio-card').addClass('selected');

    if (mode === 'online') {
      $('#inPersonPanel').stop(true, true).slideUp(200);
      $('#onlinePanel').stop(true, true).slideDown(220);
      setError('primary_center', '');
      setError('backup_center', '');
    } else {
      $('#onlinePanel').stop(true, true).slideUp(200);
      $('#inPersonPanel').stop(true, true).slideDown(220);
      $('#err-sys_checks').text('').hide();
    }
    updateSummary();
  });

  $('.sys-check').on('change', function () {
    if ($('.sys-check:checked').length === 5) {
      $('#err-sys_checks').text('').hide();
    }
    updateSummary();
  });

  // Special accommodations toggle
  $('#accommodations').on('change', function () {
    $('#accommodationNotesWrap').stop(true, true).slideToggle(200);
  });

  // ---- Promo Code Handler ----
  function applyPromoCode(rawCode) {
    const code = String(rawCode || '').trim().toUpperCase();
    $('#promo_code').val(code);

    if (!code) {
      state.appliedPromo = '';
      $('#promoStatus').removeClass('ok err').hide();
      $('#clearPromoBtn').hide();
      updateSummary();
      return;
    }

    if (PROMO_CODES[code]) {
      state.appliedPromo = code;
      $('#promoStatus').removeClass('err').addClass('ok')
        .text(`${code}: ${PROMO_CODES[code].label}`).show();
      $('#clearPromoBtn').show();
      showToast(`Promo code ${code} applied!`);
    } else {
      state.appliedPromo = '';
      $('#promoStatus').removeClass('ok').addClass('err')
        .text('Invalid promo code. Try TECH10 or EARLY500.').show();
      $('#clearPromoBtn').hide();
    }
    updateSummary();
  }

  $('#applyPromoBtn').on('click', () => applyPromoCode($('#promo_code').val()));
  $('#promo_code').on('keydown', function (e) {
    if (e.key === 'Enter') {
      e.preventDefault();
      applyPromoCode($(this).val());
    }
  });
  $('#clearPromoBtn').on('click', () => applyPromoCode(''));
  $('.promo-chip-btn').on('click', function () {
    applyPromoCode($(this).data('promo'));
  });

  // ---- Render Step 5 Review ----
  function renderReview() {
    const f = computeFees();
    const mode = $('input[name="exam_mode"]:checked').val();
    const skills = Array.from(state.selectedSkills);
    const fileInput = document.getElementById('transcript');
    const fileName = fileInput && fileInput.files && fileInput.files[0] ? fileInput.files[0].name : 'Not uploaded';

    const rv = (label, value) => `
      <div class="review-item">
        <div class="rv-label">${escapeHTML(label)}</div>
        <div class="rv-val">${escapeHTML(value || '—')}</div>
      </div>
    `;

    const modeDetailsHtml = mode === 'online'
      ? rv('Delivery Mode', 'Online Proctored') + rv('Readiness Checklist', `${$('.sys-check:checked').length} of 5 confirmed`)
      : rv('Delivery Mode', 'In-Person Test Center') + rv('Centers', `${$('#primary_center').val() || '—'} (Backup: ${$('#backup_center').val() || '—'})`);

    const reviewHtml = `
      <div class="review-section">
        <div class="review-section-head">
          <h3>Applicant Details</h3>
          <button type="button" class="btn btn-ghost btn-sm" data-goto-step="1">Edit</button>
        </div>
        <div class="review-grid">
          ${rv('Full Legal Name', $('#full_name').val())}
          ${rv('Email', $('#email').val())}
          ${rv('Mobile', '+91 ' + $('#mobile').val())}
          ${rv('Date of Birth', $('#dob').val())}
          ${rv('Government ID', `${$('#gov_id_type').val()} • ${maskIdPreview($('#gov_id_number').val())}`)}
          ${rv('Address', `${$('#street').val()}, ${$('#city').val()}, ${$('#state').val()} - ${$('#pin_code').val()}, ${$('#country').val()}`)}
          ${rv('Emergency Contact', $('#emergency_name').val() ? `${$('#emergency_name').val()} (${$('#emergency_phone').val() || 'No phone'})` : 'Not provided')}
        </div>
      </div>

      <div class="review-section">
        <div class="review-section-head">
          <h3>Qualification &amp; Experience</h3>
          <button type="button" class="btn btn-ghost btn-sm" data-goto-step="2">Edit</button>
        </div>
        <div class="review-grid">
          ${rv('Highest Qualification', $('#qualification').val())}
          ${rv('Specialization', $('#specialization').val())}
          ${rv('Institution', $('#institution').val())}
          ${rv('Graduation Year', $('#grad_year').val())}
          ${rv('Current Status', $('#current_status').val())}
          ${rv('Experience', $('#experience_years').val() + ' years')}
          ${rv('Organization / Role', $('#organization').val() || 'Not provided')}
          ${rv('Technical Skills', skills.length ? skills.join(', ') : 'None selected')}
          ${rv('Transcript / Degree', fileName)}
        </div>
      </div>

      <div class="review-section">
        <div class="review-section-head">
          <h3>Examination Preferences</h3>
          <button type="button" class="btn btn-ghost btn-sm" data-goto-step="4">Edit</button>
        </div>
        <div class="review-grid">
          ${modeDetailsHtml}
          ${rv('Exam Date', $('#exam_date').val())}
          ${rv('Time Slot (IST)', $('#exam_slot').val())}
          ${rv('Exam Language', $('#exam_language').val())}
          ${rv('Special Accommodations', $('#accommodations').is(':checked') ? ($('#accommodation_notes').val() || 'Requested') : 'None')}
          ${rv('Promo Code', state.appliedPromo || 'None')}
        </div>
      </div>
    `;

    $('#reviewContent').html(reviewHtml);

    const examRows = f.chosen.map((c) => `
      <div class="fee-line">
        <span>${escapeHTML(c.title)} <small style="color:var(--ink-muted);">(${escapeHTML(c.code)})</small></span>
        <strong>${formatINR(c.fee)}</strong>
      </div>
    `).join('');

    const feeHtml = `
      <div class="fee-lines" style="border-top:none;padding-top:0;">
        ${examRows || '<p class="field-hint">No certifications selected.</p>'}
        <div class="fee-line" style="padding-top:8px;border-top:1px dashed var(--border-strong);">
          <span>Exam Subtotal</span>
          <span>${formatINR(f.subtotal)}</span>
        </div>
        ${f.studyKit > 0 ? `<div class="fee-line"><span>Official Study Kit &amp; Mock Exams (${f.count} × ₹2,500)</span><span>${formatINR(f.studyKit)}</span></div>` : ''}
        ${f.bundleDiscount > 0 ? `<div class="fee-line discount"><span>Multi-Exam Bundle Discount (10% of exam subtotal)</span><span>-${formatINR(f.bundleDiscount)}</span></div>` : ''}
        ${f.promoDiscount > 0 ? `<div class="fee-line discount"><span>Promo Discount (${escapeHTML(state.appliedPromo)})</span><span>-${formatINR(f.promoDiscount)}</span></div>` : ''}
        <div class="fee-line">
          <span>Taxable Amount</span>
          <span>${formatINR(f.taxable)}</span>
        </div>
        <div class="fee-line">
          <span>GST (18%)</span>
          <span>${formatINR(f.gst)}</span>
        </div>
        <div class="fee-line total">
          <span>Total Payable</span>
          <span>${formatINR(f.total)}</span>
        </div>
      </div>
    `;

    $('#reviewFeeBreakdown').html(feeHtml);
  }

  // ---- Fill Sample Demo Button ----
  $('#fillSampleBtn').on('click', function () {
    clearAllErrors();

    // Step 1: Applicant Details
    $('#full_name').val('Priya Narayanan');
    $('#email').val('priya.narayanan@example.com');
    $('#mobile').val('9840123456');
    $('#dob').val('1999-05-14');
    $('#gov_id_type').val('Aadhaar').trigger('change');
    $('#gov_id_number').val('458912349876');
    $('#street').val('42 Anna Salai, Teynampet');
    $('#city').val('Chennai');
    $('#state').val('Tamil Nadu');
    $('#pin_code').val('600018');
    $('#country').val('India');
    $('#emergency_name').val('Karthik Narayanan');
    $('#emergency_phone').val('+91 98401 99887');

    // Step 2: Qualification & Experience
    $('#qualification').val('B.E. / B.Tech');
    $('#specialization').val('Computer Science & Engineering');
    $('#institution').val('College of Engineering, Guindy');
    $('#grad_year').val('2021');
    $('#current_status').val('Employed');
    $('#experience_years').val('2-4');
    $('#organization').val('CloudScale Systems — DevOps Engineer');

    // Skills
    state.selectedSkills.clear();
    $('#skillChipPool .skill-chip').removeClass('selected');
    ['AWS', 'Docker', 'Kubernetes', 'Linux', 'Terraform', 'Python'].forEach((sk) => {
      state.selectedSkills.add(sk);
      $(`#skillChipPool .skill-chip[data-skill="${sk}"]`).addClass('selected');
    });
    syncSkillsHidden();

    // Step 3: Certifications (select 2 to demonstrate 10% bundle discount)
    state.selectedCerts.clear();
    state.selectedCerts.add('cloud-solutions-assoc');
    state.selectedCerts.add('k8s-devops-pro');
    $('#include_study_kit').prop('checked', true);
    renderCatalog();

    // Step 4: Exam preferences
    $('input[name="exam_mode"][value="in-person"]').prop('checked', true).trigger('change');
    $('#primary_center').val('Bengaluru');
    $('#backup_center').val('Hosur');
    const demoDate = new Date();
    demoDate.setDate(demoDate.getDate() + 14);
    $('#exam_date').val(demoDate.toISOString().split('T')[0]);
    $('#exam_slot').val('Morning (09:00 AM - 11:30 AM IST)');
    $('#exam_language').val('English');
    applyPromoCode('TECH10');

    // Declaration
    $('#declaration').prop('checked', true);

    updateSummary();
    showToast('Sample applicant data filled (2 exams + Study Kit + TECH10).');
  });

  // ---- Clear / Reset Form ----
  $('#resetFormBtn').on('click', function () {
    document.getElementById('registrationForm').reset();
    state.selectedCerts.clear();
    state.selectedSkills.clear();
    state.appliedPromo = '';
    $('#skillChipPool .skill-chip').removeClass('selected');
    syncSkillsHidden();
    $('#filePreview').removeClass('show');
    $('#promoStatus').removeClass('ok err').hide();
    $('#clearPromoBtn').hide();
    $('#onlinePanel').hide();
    $('#inPersonPanel').show();
    $('.mode-radio-card').removeClass('selected');
    $('.mode-radio-card[data-mode="in-person"]').addClass('selected');
    $('#accommodationNotesWrap').hide();
    clearAllErrors();
    renderCatalog();
    updateSummary();
    goToStep(1);
    showToast('Form cleared.');
  });

  // ---- AJAX Form Submission with Server Error Mapping ----
  $('#registrationForm').on('submit', function (e) {
    e.preventDefault();

    // Ensure ALL steps pass client-side checks first
    for (let s = 1; s <= 5; s++) {
      if (!validateStep(s)) {
        goToStep(s);
        showToast(`Please resolve validation errors in Step ${s}.`, true);
        return;
      }
    }

    // Build FormData directly from form, ensuring selected certifications & promo are present
    const formData = new FormData(this);
    formData.delete('certifications[]');
    state.selectedCerts.forEach((id) => formData.append('certifications[]', id));
    formData.set('promo_code', state.appliedPromo || '');
    formData.set('skills', Array.from(state.selectedSkills).join(','));

    const $btn = $('#submitBtn');
    const $status = $('#submitStatus');
    $btn.prop('disabled', true);
    $('#prevStepBtn').prop('disabled', true);
    $status.addClass('show');
    $('#formGlobalAlert').removeClass('show').hide().empty();

    $.ajax({
      url: 'process.php',
      type: 'POST',
      data: formData,
      processData: false,
      contentType: false,
      dataType: 'json',
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
      success: function (res) {
        if (res && res.ok && res.redirect) {
          showToast(`Registration confirmed: ${res.registration_id}`);
          window.location.href = res.redirect;
        } else {
          showServerErrors(res && res.errors ? res.errors : { general: 'Unexpected server response. Please try again.' });
        }
      },
      error: function (xhr) {
        let errors = { general: 'Unable to reach the server. Please check that PHP is running and try again.' };
        if (xhr.responseJSON && xhr.responseJSON.errors) {
          errors = xhr.responseJSON.errors;
        }
        showServerErrors(errors);
      },
      complete: function () {
        $btn.prop('disabled', false);
        $('#prevStepBtn').prop('disabled', state.currentStep === 1);
        $status.removeClass('show');
      }
    });
  });

  function showServerErrors(errors) {
    const items = Object.entries(errors).map(([field, msg]) => {
      setError(field, msg);
      return `<li>${escapeHTML(msg)}</li>`;
    }).join('');

    $('#formGlobalAlert')
      .html(`<strong>Server validation reported the following issue(s):</strong><ul>${items}</ul>`)
      .addClass('show')
      .slideDown(200);

    $('html, body').animate({ scrollTop: 0 }, 240);
    showToast('Submission failed validation. Review errors above.', true);
  }

  // Initial render
  renderCatalog();
  updateSummary();
  goToStep(1, false);
}
