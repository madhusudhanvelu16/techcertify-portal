<?php
/**
 * TechCertify — Shared Server Configuration, Catalog & Helpers
 * Single source of truth used by process.php, confirmation.php, and admin.php.
 */

declare(strict_types=1);

date_default_timezone_set('Asia/Kolkata');

const TC_STUDY_KIT_PER_EXAM = 2500;
const TC_GST_RATE = 0.18;
const TC_MAX_UPLOAD_BYTES = 5 * 1024 * 1024; // 5 MB
const TC_DATA_DIR = __DIR__ . '/../data';
const TC_DATA_FILE = __DIR__ . '/../data/registrations.json';
const TC_UPLOAD_DIR = __DIR__ . '/../uploads';

/**
 * Authoritative certification catalog & pricing (never trust client-supplied fees).
 */
function tc_certifications(): array
{
    return [
        'cloud-solutions-assoc' => [
            'id' => 'cloud-solutions-assoc',
            'code' => 'TC-CLD-101',
            'title' => 'Cloud Solutions Architect – Associate',
            'domain' => 'Cloud & DevOps',
            'level' => 'Associate',
            'fee' => 12500,
            'duration' => '120 mins',
        ],
        'k8s-devops-pro' => [
            'id' => 'k8s-devops-pro',
            'code' => 'TC-CLD-204',
            'title' => 'Kubernetes & DevOps Engineer – Professional',
            'domain' => 'Cloud & DevOps',
            'level' => 'Professional',
            'fee' => 18000,
            'duration' => '150 mins',
        ],
        'cyber-analyst-assoc' => [
            'id' => 'cyber-analyst-assoc',
            'code' => 'TC-SEC-102',
            'title' => 'Certified Cybersecurity Analyst – Associate',
            'domain' => 'Cybersecurity',
            'level' => 'Associate',
            'fee' => 14000,
            'duration' => '120 mins',
        ],
        'zero-trust-expert' => [
            'id' => 'zero-trust-expert',
            'code' => 'TC-SEC-301',
            'title' => 'Zero-Trust Security Architect – Expert',
            'domain' => 'Cybersecurity',
            'level' => 'Expert',
            'fee' => 24500,
            'duration' => '180 mins',
        ],
        'ml-genai-pro' => [
            'id' => 'ml-genai-pro',
            'code' => 'TC-AI-205',
            'title' => 'Machine Learning & GenAI Engineer – Professional',
            'domain' => 'AI & Data',
            'level' => 'Professional',
            'fee' => 19500,
            'duration' => '150 mins',
        ],
        'data-eng-assoc' => [
            'id' => 'data-eng-assoc',
            'code' => 'TC-AI-103',
            'title' => 'Data Engineering & Analytics Specialist – Associate',
            'domain' => 'AI & Data',
            'level' => 'Associate',
            'fee' => 11500,
            'duration' => '120 mins',
        ],
        'fullstack-arch-pro' => [
            'id' => 'fullstack-arch-pro',
            'code' => 'TC-ARC-202',
            'title' => 'Full-Stack Web Systems Architect – Professional',
            'domain' => 'Architecture',
            'level' => 'Professional',
            'fee' => 16000,
            'duration' => '150 mins',
        ],
        'distributed-sys-expert' => [
            'id' => 'distributed-sys-expert',
            'code' => 'TC-ARC-305',
            'title' => 'Distributed Systems & Microservices – Expert',
            'domain' => 'Architecture',
            'level' => 'Expert',
            'fee' => 22000,
            'duration' => '180 mins',
        ],
    ];
}

function tc_promo_codes(): array
{
    return [
        'TECH10' => ['type' => 'percent', 'value' => 10],
        'EARLY500' => ['type' => 'flat', 'value' => 500],
    ];
}

function tc_allowed_centers(): array
{
    return ['Hosur', 'Bengaluru', 'Chennai', 'Coimbatore', 'Hyderabad', 'Mumbai', 'New Delhi'];
}

function tc_allowed_slots(): array
{
    return [
        'Morning (09:00 AM - 11:30 AM IST)',
        'Midday (12:00 PM - 02:30 PM IST)',
        'Afternoon (03:00 PM - 05:30 PM IST)',
        'Evening (06:00 PM - 08:30 PM IST)',
    ];
}

function tc_allowed_languages(): array
{
    return ['English', 'Hindi', 'Tamil'];
}

function tc_allowed_qualifications(): array
{
    return ['B.E. / B.Tech', 'M.E. / M.Tech', 'B.Sc / BCA', 'M.Sc / MCA', 'Diploma', 'Ph.D.', 'Other'];
}

function tc_allowed_statuses(): array
{
    return ['Student', 'Employed', 'Freelancer', 'Between Roles'];
}

function tc_allowed_experience(): array
{
    return ['0-1', '2-4', '5-7', '8+'];
}

function tc_allowed_id_types(): array
{
    return ['Aadhaar', 'Passport', 'PAN Card', "Driver's License"];
}

/**
 * Clean & escape output safely for HTML rendering.
 */
function tc_e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Sanitize plain input string (trim, strip control characters).
 */
function tc_clean(mixed $value): string
{
    $str = is_string($value) ? $value : '';
    $str = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $str) ?? '';
    return trim($str);
}

/**
 * UTF-8-safe string helpers that work with or without ext-mbstring.
 */
function tc_strlen(string $str): int
{
    if (function_exists('mb_strlen')) {
        return mb_strlen($str, 'UTF-8');
    }
    if (function_exists('iconv_strlen')) {
        $len = iconv_strlen($str, 'UTF-8');
        if ($len !== false) {
            return $len;
        }
    }
    return strlen($str);
}

function tc_substr(string $str, int $start, ?int $length = null): string
{
    if (function_exists('mb_substr')) {
        return mb_substr($str, $start, $length, 'UTF-8');
    }
    if (function_exists('iconv_substr')) {
        $sub = $length === null
            ? iconv_substr($str, $start, iconv_strlen($str, 'UTF-8') ?: strlen($str), 'UTF-8')
            : iconv_substr($str, $start, $length, 'UTF-8');
        if ($sub !== false) {
            return $sub;
        }
    }
    return $length === null ? substr($str, $start) : substr($str, $start, $length);
}

function tc_strtolower(string $str): string
{
    return function_exists('mb_strtolower') ? mb_strtolower($str, 'UTF-8') : strtolower($str);
}

/**
 * Detect real MIME type for uploaded PDF/JPG/PNG files.
 * Uses finfo when available, otherwise checks file magic bytes securely.
 */
function tc_detect_mime(string $path): string
{
    if (class_exists('finfo')) {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $detected = $finfo->file($path);
        if (is_string($detected) && $detected !== '') {
            return $detected;
        }
    }

    if (function_exists('mime_content_type')) {
        $detected = @mime_content_type($path);
        if (is_string($detected) && $detected !== '') {
            return $detected;
        }
    }

    // Magic-byte signature verification fallback
    $fh = @fopen($path, 'rb');
    if (!$fh) {
        return '';
    }
    $head = fread($fh, 8) ?: '';
    fclose($fh);

    if (str_starts_with($head, '%PDF-')) {
        return 'application/pdf';
    }
    if (str_starts_with($head, "\x89PNG\r\n\x1a\n")) {
        return 'image/png';
    }
    if (str_starts_with($head, "\xFF\xD8\xFF")) {
        return 'image/jpeg';
    }

    return '';
}

/**
 * Format rupee integer using Indian numbering system (e.g., ₹1,23,456).
 */
function tc_format_inr(int|float $amount): string
{
    $num = (int) round($amount);
    $neg = $num < 0;
    $num = abs($num);
    $str = (string) $num;

    if (strlen($str) > 3) {
        $last3 = substr($str, -3);
        $rest = substr($str, 0, -3);
        $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest) ?? $rest;
        $formatted = $rest . ',' . $last3;
    } else {
        $formatted = $str;
    }

    return ($neg ? '-' : '') . '₹' . $formatted;
}

/**
 * Mask a government ID so only the last 4 characters are stored/displayed.
 */
function tc_mask_gov_id(string $raw): string
{
    $clean = preg_replace('/\s+/', '', strtoupper($raw)) ?? '';
    $len = strlen($clean);
    if ($len <= 4) {
        return str_repeat('X', $len);
    }
    return str_repeat('•', $len - 4) . substr($clean, -4);
}

/**
 * Recompute fees strictly on the server from authoritative catalog prices.
 */
function tc_calculate_fees(array $selectedIds, bool $includeStudyKit, string $promoCode): array
{
    $catalog = tc_certifications();
    $promos = tc_promo_codes();

    $items = [];
    $subtotal = 0;

    foreach ($selectedIds as $id) {
        if (isset($catalog[$id])) {
            $items[] = $catalog[$id];
            $subtotal += (int) $catalog[$id]['fee'];
        }
    }

    $count = count($items);
    $studyKit = $includeStudyKit ? ($count * TC_STUDY_KIT_PER_EXAM) : 0;
    $gross = $subtotal + $studyKit;
    $bundleDiscount = $count >= 2 ? (int) round($subtotal * 0.10) : 0;
    $afterBundle = $gross - $bundleDiscount;

    $normalizedPromo = strtoupper(trim($promoCode));
    $promoDiscount = 0;
    $appliedPromo = '';

    if ($normalizedPromo !== '' && isset($promos[$normalizedPromo]) && $afterBundle > 0) {
        $rule = $promos[$normalizedPromo];
        $promoDiscount = $rule['type'] === 'percent'
            ? (int) round($afterBundle * ($rule['value'] / 100))
            : min((int) $rule['value'], $afterBundle);
        $appliedPromo = $normalizedPromo;
    }

    $taxable = max(0, $afterBundle - $promoDiscount);
    $gst = (int) round($taxable * TC_GST_RATE);
    $total = $taxable + $gst;

    return [
        'items' => $items,
        'count' => $count,
        'include_study_kit' => $includeStudyKit,
        'subtotal' => $subtotal,
        'study_kit' => $studyKit,
        'bundle_discount' => $bundleDiscount,
        'promo_code' => $appliedPromo,
        'promo_discount' => $promoDiscount,
        'taxable' => $taxable,
        'gst' => $gst,
        'total' => $total,
    ];
}

/**
 * Ensure data and upload directories exist and are writable.
 */
function tc_ensure_dirs(): void
{
    if (!is_dir(TC_DATA_DIR)) {
        @mkdir(TC_DATA_DIR, 0775, true);
    }
    if (!is_dir(TC_UPLOAD_DIR)) {
        @mkdir(TC_UPLOAD_DIR, 0775, true);
    }
    if (!file_exists(TC_DATA_FILE)) {
        @file_put_contents(TC_DATA_FILE, "[]\n", LOCK_EX);
    }
}

/**
 * Load all saved registrations from data/registrations.json safely.
 */
function tc_load_registrations(): array
{
    tc_ensure_dirs();
    $raw = @file_get_contents(TC_DATA_FILE);
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

/**
 * Atomically append a registration record using an exclusive file lock.
 */
function tc_save_registration(array $record): bool
{
    tc_ensure_dirs();
    $fp = @fopen(TC_DATA_FILE, 'c+');
    if (!$fp) {
        return false;
    }

    if (!flock($fp, LOCK_EX)) {
        fclose($fp);
        return false;
    }

    $size = filesize(TC_DATA_FILE);
    $content = $size > 0 ? fread($fp, $size) : '[]';
    $records = json_decode($content ?: '[]', true);
    if (!is_array($records)) {
        $records = [];
    }

    // Prepend newest record so admin view shows latest first
    array_unshift($records, $record);

    rewind($fp);
    ftruncate($fp, 0);
    $written = fwrite($fp, json_encode($records, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n");
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);

    return $written !== false;
}

/**
 * Generate a unique Registration ID in format TC-2026-XXXXX.
 */
function tc_generate_reg_id(array $existing): string
{
    $existingIds = array_column($existing, 'registration_id');
    $year = '2026';

    for ($i = 0; $i < 20; $i++) {
        $rand = str_pad((string) random_int(10000, 99999), 5, '0', STR_PAD_LEFT);
        $candidate = "TC-{$year}-{$rand}";
        if (!in_array($candidate, $existingIds, true)) {
            return $candidate;
        }
    }

    return "TC-{$year}-" . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
}

/**
 * Find a single registration by ID.
 */
function tc_find_registration(string $regId): ?array
{
    if (!preg_match('/^TC-\d{4}-[A-Z0-9]{5}$/', $regId)) {
        return null;
    }
    foreach (tc_load_registrations() as $rec) {
        if (($rec['registration_id'] ?? '') === $regId) {
            return $rec;
        }
    }
    return null;
}
