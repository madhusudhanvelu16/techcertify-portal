<?php
/**
 * TechCertify — Server-Side Form Processor (PHP 8+)
 *
 * Independently validates & sanitizes every submitted field, checks optional
 * transcript uploads (extension + MIME + 5 MB size), masks government ID to
 * the last 4 digits, recomputes fees & 18% GST from authoritative catalog
 * prices, persists the record to data/registrations.json with file locking,
 * stores the summary in $_SESSION, and responds cleanly to both AJAX and
 * standard HTML POST requests.
 */

declare(strict_types=1);

session_start();

require_once __DIR__ . '/includes/config.php';

$isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH'])
    && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

/**
 * Emit either a JSON error response (for AJAX) or a clean HTML error page.
 */
function tc_respond_error(array $errors, int $statusCode, bool $isAjax): void
{
    http_response_code($statusCode);

    if ($isAjax) {
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode([
            'ok' => false,
            'errors' => $errors,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Standard non-AJAX error response (safe HTML5 page)
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
      <meta charset="UTF-8">
      <meta name="viewport" content="width=device-width, initial-scale=1.0">
      <title>Validation Error — TechCertify</title>
      <link rel="stylesheet" href="css/style.css">
    </head>
    <body>
      <header class="site-header">
        <div class="container header-inner">
          <a href="index.html" class="brand">
            <span class="brand-mark" aria-hidden="true">TC</span>
            <span>TechCertify <span class="brand-sub">Certification Portal</span></span>
          </a>
          <a href="register.html" class="btn btn-secondary btn-sm">Back to Form</a>
        </div>
      </header>
      <main class="container" style="padding:48px 24px;max-width:740px;">
        <div class="form-card" style="padding:32px;">
          <span class="badge badge-red" style="margin-bottom:12px;">Server Validation Failed</span>
          <h1 style="font-size:1.5rem;margin-bottom:10px;">Unable to Process Registration</h1>
          <p style="color:var(--ink-secondary);margin-bottom:18px;">Please correct the following issue(s) and submit the registration form again:</p>
          <div class="alert alert-danger show" role="alert">
            <ul>
              <?php foreach ($errors as $msg): ?>
                <li><?= tc_e($msg) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
          <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:20px;">
            <a href="register.html" class="btn btn-primary">Return to Registration Form</a>
            <a href="index.html" class="btn btn-secondary">Go to Home Page</a>
          </div>
        </div>
      </main>
    </body>
    </html>
    <?php
    exit;
}

// Enforce POST method only
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    if ($isAjax) {
        tc_respond_error(['method' => 'Invalid request method. Use POST.'], 405, true);
    }
    header('Location: register.html');
    exit;
}

// Detect oversized POST body exceeding PHP post_max_size
if (empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    tc_respond_error(['transcript' => 'Uploaded request exceeds server maximum size limit. Please upload a file under 5 MB.'], 413, $isAjax);
}

$errors = [];

// ----------------------------------------------------------------------------
// 1. Applicant Details Validation
// ----------------------------------------------------------------------------
$fullName = tc_clean($_POST['full_name'] ?? '');
$email = tc_clean($_POST['email'] ?? '');
$mobileRaw = tc_clean($_POST['mobile'] ?? '');
$dob = tc_clean($_POST['dob'] ?? '');
$govIdType = tc_clean($_POST['gov_id_type'] ?? '');
$govIdRaw = tc_clean($_POST['gov_id_number'] ?? '');
$street = tc_clean($_POST['street'] ?? '');
$city = tc_clean($_POST['city'] ?? '');
$state = tc_clean($_POST['state'] ?? '');
$pinCode = tc_clean($_POST['pin_code'] ?? '');
$country = tc_clean($_POST['country'] ?? '');
$emergencyName = tc_clean($_POST['emergency_name'] ?? '');
$emergencyPhone = tc_clean($_POST['emergency_phone'] ?? '');

if (tc_strlen($fullName) < 3 || tc_strlen($fullName) > 100 || !preg_match("/^[a-zA-Z\s.'-]+$/", $fullName)) {
    $errors['full_name'] = 'Enter a valid full legal name (3–100 characters, letters only).';
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 120) {
    $errors['email'] = 'Enter a valid email address.';
}

$mobileDigits = preg_replace('/\D/', '', $mobileRaw) ?? '';
if (strlen($mobileDigits) === 12 && str_starts_with($mobileDigits, '91')) {
    $mobileDigits = substr($mobileDigits, 2);
}
if (!preg_match('/^[6-9]\d{9}$/', $mobileDigits)) {
    $errors['mobile'] = 'Enter a valid 10-digit Indian mobile number starting with 6–9.';
}

$dobObj = DateTimeImmutable::createFromFormat('Y-m-d', $dob);
$today = new DateTimeImmutable('today');
if (!$dobObj || $dobObj->format('Y-m-d') !== $dob || $dobObj >= $today) {
    $errors['dob'] = 'Enter a valid past date of birth (YYYY-MM-DD).';
} else {
    $age = $dobObj->diff($today)->y;
    if ($age < 15 || $age > 95) {
        $errors['dob'] = 'Applicant age must be between 15 and 95 years.';
    }
}

if (!in_array($govIdType, tc_allowed_id_types(), true)) {
    $errors['gov_id_type'] = 'Select a valid government ID type.';
} else {
    $idCompact = preg_replace('/[\s-]+/', '', strtoupper($govIdRaw)) ?? '';
    $validId = match ($govIdType) {
        'Aadhaar' => (bool) preg_match('/^\d{12}$/', $idCompact),
        'PAN Card' => (bool) preg_match('/^[A-Z]{5}\d{4}[A-Z]$/', $idCompact),
        'Passport' => (bool) preg_match('/^[A-Z0-9]{6,12}$/', $idCompact),
        "Driver's License" => (bool) preg_match('/^[A-Z0-9]{8,20}$/', $idCompact),
        default => false,
    };
    if (!$validId) {
        $errors['gov_id_number'] = "Enter a valid {$govIdType} number.";
    }
}

if (tc_strlen($street) < 5 || tc_strlen($street) > 180) {
    $errors['street'] = 'Enter a valid street address (minimum 5 characters).';
}
if (tc_strlen($city) < 2 || tc_strlen($city) > 80) {
    $errors['city'] = 'Enter a valid city name.';
}
if (tc_strlen($state) < 2 || tc_strlen($state) > 80) {
    $errors['state'] = 'Enter a valid state or province.';
}
if ($country === '') {
    $errors['country'] = 'Select a country.';
} elseif ($country === 'India' && !preg_match('/^\d{6}$/', $pinCode)) {
    $errors['pin_code'] = 'Indian PIN code must be exactly 6 digits.';
} elseif ($country !== 'India' && !preg_match('/^[A-Za-z0-9\s-]{4,10}$/', $pinCode)) {
    $errors['pin_code'] = 'Enter a valid postal code (4–10 characters).';
}

// ----------------------------------------------------------------------------
// 2. Qualification & Experience Validation
// ----------------------------------------------------------------------------
$qualification = tc_clean($_POST['qualification'] ?? '');
$specialization = tc_clean($_POST['specialization'] ?? '');
$institution = tc_clean($_POST['institution'] ?? '');
$gradYearRaw = tc_clean($_POST['grad_year'] ?? '');
$currentStatus = tc_clean($_POST['current_status'] ?? '');
$experienceYears = tc_clean($_POST['experience_years'] ?? '');
$organization = tc_clean($_POST['organization'] ?? '');
$skillsRaw = tc_clean($_POST['skills'] ?? '');

if (!in_array($qualification, tc_allowed_qualifications(), true)) {
    $errors['qualification'] = 'Select a valid highest qualification.';
}
if (tc_strlen($specialization) < 2 || tc_strlen($specialization) > 100) {
    $errors['specialization'] = 'Enter your academic specialization.';
}
if (tc_strlen($institution) < 2 || tc_strlen($institution) > 140) {
    $errors['institution'] = 'Enter your university or institution name.';
}
$gradYear = filter_var($gradYearRaw, FILTER_VALIDATE_INT);
if ($gradYear === false || $gradYear < 1970 || $gradYear > 2032) {
    $errors['grad_year'] = 'Graduation year must be between 1970 and 2032.';
}
if (!in_array($currentStatus, tc_allowed_statuses(), true)) {
    $errors['current_status'] = 'Select a valid current status.';
}
if (!in_array($experienceYears, tc_allowed_experience(), true)) {
    $errors['experience_years'] = 'Select valid years of experience.';
}

// Parse & sanitize skills list
$skills = [];
if ($skillsRaw !== '') {
    foreach (explode(',', $skillsRaw) as $s) {
        $s = tc_clean($s);
        if ($s !== '' && tc_strlen($s) <= 40 && count($skills) < 25) {
            $skills[] = $s;
        }
    }
    $skills = array_values(array_unique($skills));
}

// ----------------------------------------------------------------------------
// 3. Certification Selection Validation
// ----------------------------------------------------------------------------
$catalog = tc_certifications();
$rawCerts = $_POST['certifications'] ?? [];
if (!is_array($rawCerts)) {
    $rawCerts = [$rawCerts];
}

$selectedCertIds = [];
foreach ($rawCerts as $cid) {
    $cid = tc_clean($cid);
    if (isset($catalog[$cid]) && !in_array($cid, $selectedCertIds, true)) {
        $selectedCertIds[] = $cid;
    }
}

if (count($selectedCertIds) < 1) {
    $errors['certifications'] = 'Select at least one valid certification exam.';
}

$includeStudyKit = isset($_POST['include_study_kit']) && $_POST['include_study_kit'] === '1';

// ----------------------------------------------------------------------------
// 4. Examination Preferences Validation
// ----------------------------------------------------------------------------
$examMode = tc_clean($_POST['exam_mode'] ?? '');
$primaryCenter = tc_clean($_POST['primary_center'] ?? '');
$backupCenter = tc_clean($_POST['backup_center'] ?? '');
$sysChecksRaw = $_POST['sys_checks'] ?? [];
$sysChecks = is_array($sysChecksRaw) ? array_values(array_unique(array_map('tc_clean', $sysChecksRaw))) : [];
$examDate = tc_clean($_POST['exam_date'] ?? '');
$examSlot = tc_clean($_POST['exam_slot'] ?? '');
$examLanguage = tc_clean($_POST['exam_language'] ?? '');
$accommodations = isset($_POST['accommodations']) && $_POST['accommodations'] === '1';
$accommodationNotes = tc_substr(tc_clean($_POST['accommodation_notes'] ?? ''), 0, 500);
$promoInput = strtoupper(tc_clean($_POST['promo_code'] ?? ''));

$requiredSysChecks = ['webcam', 'microphone', 'internet', 'browser', 'environment'];

if ($examMode === 'in-person') {
    $centers = tc_allowed_centers();
    if (!in_array($primaryCenter, $centers, true)) {
        $errors['primary_center'] = 'Select a valid primary test center.';
    }
    if (!in_array($backupCenter, $centers, true)) {
        $errors['backup_center'] = 'Select a valid backup test center.';
    } elseif ($backupCenter === $primaryCenter) {
        $errors['backup_center'] = 'Backup test center must differ from primary test center.';
    }
} elseif ($examMode === 'online') {
    $missing = array_diff($requiredSysChecks, $sysChecks);
    if (!empty($missing)) {
        $errors['sys_checks'] = 'All 5 online system readiness checks must be confirmed.';
    }
    $primaryCenter = '';
    $backupCenter = '';
} else {
    $errors['exam_mode'] = 'Select a valid exam delivery mode (in-person or online).';
}

$minDate = $today->modify('+3 days');
$examDateObj = DateTimeImmutable::createFromFormat('Y-m-d', $examDate);
if (!$examDateObj || $examDateObj->format('Y-m-d') !== $examDate) {
    $errors['exam_date'] = 'Enter a valid preferred exam date (YYYY-MM-DD).';
} elseif ($examDateObj < $minDate) {
    $errors['exam_date'] = 'Preferred exam date must be at least 3 days ahead (' . $minDate->format('Y-m-d') . ' or later).';
}

if (!in_array($examSlot, tc_allowed_slots(), true)) {
    $errors['exam_slot'] = 'Select a valid exam time slot.';
}
if (!in_array($examLanguage, tc_allowed_languages(), true)) {
    $errors['exam_language'] = 'Select a valid exam language.';
}

if ($promoInput !== '' && !isset(tc_promo_codes()[$promoInput])) {
    $errors['promo_code'] = 'Invalid promo code. Allowed codes: TECH10, EARLY500.';
}

// ----------------------------------------------------------------------------
// 5. Declaration Check
// ----------------------------------------------------------------------------
$declaration = isset($_POST['declaration']) && $_POST['declaration'] === '1';
if (!$declaration) {
    $errors['declaration'] = 'You must accept the applicant declaration to complete registration.';
}

// ----------------------------------------------------------------------------
// 6. Optional File Upload Validation (PDF / JPG / PNG, max 5 MB)
// ----------------------------------------------------------------------------
$uploadedFile = null;
if (isset($_FILES['transcript']) && is_array($_FILES['transcript'])) {
    $errCode = (int) ($_FILES['transcript']['error'] ?? UPLOAD_ERR_NO_FILE);

    if ($errCode !== UPLOAD_ERR_NO_FILE) {
        if ($errCode === UPLOAD_ERR_INI_SIZE || $errCode === UPLOAD_ERR_FORM_SIZE) {
            $errors['transcript'] = 'Uploaded file exceeds the 5 MB size limit.';
        } elseif ($errCode !== UPLOAD_ERR_OK) {
            $errors['transcript'] = 'File upload failed. Please try again.';
        } else {
            $tmpPath = (string) $_FILES['transcript']['tmp_name'];
            $origName = basename((string) $_FILES['transcript']['name']);
            $size = (int) $_FILES['transcript']['size'];
            $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

            $allowedExts = ['pdf', 'jpg', 'jpeg', 'png'];
            $allowedMimes = [
                'application/pdf' => 'pdf',
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
            ];

            if ($size <= 0 || $size > TC_MAX_UPLOAD_BYTES) {
                $errors['transcript'] = 'Uploaded file must be between 1 byte and 5 MB.';
            } elseif (!in_array($ext, $allowedExts, true)) {
                $errors['transcript'] = 'Only PDF, JPG, JPEG, and PNG files are allowed.';
            } elseif (!is_uploaded_file($tmpPath)) {
                $errors['transcript'] = 'Invalid file upload detected.';
            } else {
                $realMime = tc_detect_mime($tmpPath);
                if (!isset($allowedMimes[$realMime])) {
                    $errors['transcript'] = 'File content does not match allowed types (PDF, JPG, PNG).';
                } else {
                    $safeExt = $allowedMimes[$realMime];
                    $storedName = 'transcript_' . date('Ymd') . '_' . bin2hex(random_bytes(8)) . '.' . $safeExt;
                    tc_ensure_dirs();
                    $destPath = TC_UPLOAD_DIR . '/' . $storedName;

                    if (!move_uploaded_file($tmpPath, $destPath)) {
                        $errors['transcript'] = 'Server could not store the uploaded file. Check directory permissions.';
                    } else {
                        $uploadedFile = [
                            'original_name' => tc_substr(preg_replace('/[^\w.\- ]/', '_', $origName) ?? $storedName, 0, 120),
                            'stored_name' => $storedName,
                            'mime_type' => $realMime,
                            'size_bytes' => $size,
                        ];
                    }
                }
            }
        }
    }
}

// Abort if any validation rule failed
if (!empty($errors)) {
    // Remove orphaned upload if validation failed elsewhere
    if ($uploadedFile !== null) {
        @unlink(TC_UPLOAD_DIR . '/' . $uploadedFile['stored_name']);
    }
    tc_respond_error($errors, 422, $isAjax);
}

// ----------------------------------------------------------------------------
// 7. Recompute Fees Server-Side, Mask ID & Persist Record
// ----------------------------------------------------------------------------
$fees = tc_calculate_fees($selectedCertIds, $includeStudyKit, $promoInput);
$existingRecords = tc_load_registrations();
$regId = tc_generate_reg_id($existingRecords);
$maskedGovId = tc_mask_gov_id($govIdRaw);

$record = [
    'registration_id' => $regId,
    'submitted_at' => (new DateTimeImmutable('now'))->format('Y-m-d H:i:s T'),
    'applicant' => [
        'full_name' => $fullName,
        'email' => $email,
        'mobile' => '+91 ' . $mobileDigits,
        'dob' => $dob,
        'gov_id_type' => $govIdType,
        'gov_id_masked' => $maskedGovId,
        'address' => [
            'street' => $street,
            'city' => $city,
            'state' => $state,
            'pin_code' => $pinCode,
            'country' => $country,
        ],
        'emergency_name' => $emergencyName,
        'emergency_phone' => $emergencyPhone,
    ],
    'qualification' => [
        'highest' => $qualification,
        'specialization' => $specialization,
        'institution' => $institution,
        'grad_year' => (int) $gradYear,
        'current_status' => $currentStatus,
        'experience_years' => $experienceYears,
        'organization' => $organization,
        'skills' => $skills,
        'transcript' => $uploadedFile,
    ],
    'exam' => [
        'mode' => $examMode,
        'primary_center' => $primaryCenter,
        'backup_center' => $backupCenter,
        'sys_checks_confirmed' => $examMode === 'online' ? count($requiredSysChecks) : 0,
        'date' => $examDate,
        'slot' => $examSlot,
        'language' => $examLanguage,
        'accommodations' => $accommodations,
        'accommodation_notes' => $accommodations ? $accommodationNotes : '',
    ],
    'fees' => $fees,
];

if (!tc_save_registration($record)) {
    tc_respond_error(['storage' => 'Unable to save registration record to storage. Please check server write permissions.'], 500, $isAjax);
}

$_SESSION['last_registration'] = $record;

$redirectUrl = 'confirmation.php?id=' . urlencode($regId);

if ($isAjax) {
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode([
        'ok' => true,
        'registration_id' => $regId,
        'redirect' => $redirectUrl,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

header('Location: ' . $redirectUrl);
exit;
