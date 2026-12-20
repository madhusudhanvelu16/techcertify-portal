<?php
/**
 * TechCertify — Submission Confirmation & Printable Admit Summary / GST Receipt
 * Reads from $_SESSION['last_registration'] or looks up ?id=TC-2026-XXXXX.
 */

declare(strict_types=1);

session_start();

require_once __DIR__ . '/includes/config.php';

$record = null;
$requestedId = isset($_GET['id']) ? trim((string) $_GET['id']) : '';

if ($requestedId !== '') {
    $record = tc_find_registration($requestedId);
}
if (!$record && isset($_SESSION['last_registration']) && is_array($_SESSION['last_registration'])) {
    if ($requestedId === '' || ($_SESSION['last_registration']['registration_id'] ?? '') === $requestedId) {
        $record = $_SESSION['last_registration'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $record ? tc_e($record['registration_id']) . ' — ' : '' ?>Registration Confirmation — TechCertify</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <header class="site-header no-print">
    <div class="container header-inner">
      <a href="index.html" class="brand">
        <span class="brand-mark" aria-hidden="true">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M12 2 3 7l9 5 9-5-9-5Z"/><path d="m3 12 9 5 9-5"/><path d="m3 17 9 5 9-5"/>
          </svg>
        </span>
        <span>TechCertify <span class="brand-sub">Certification Portal</span></span>
      </a>
      <nav class="nav-links" id="navLinks" aria-label="Primary navigation">
        <a href="index.html" class="nav-link">Home</a>
        <a href="register.html" class="nav-link">Register</a>
        <a href="admin.php" class="nav-link">Admin Viewer</a>
      </nav>
      <div class="header-actions">
        <a href="register.html" class="btn btn-primary btn-sm btn-desktop-only">New Registration</a>
        <button class="nav-toggle" id="navToggle" type="button" aria-label="Toggle navigation menu" aria-expanded="false">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
            <line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>
          </svg>
        </button>
      </div>
    </div>
  </header>

  <main class="container">
    <?php if (!$record): ?>
      <div class="confirm-wrap">
        <div class="form-card" style="padding:40px 32px;text-align:center;">
          <span class="badge badge-amber" style="margin-bottom:14px;">No Registration Found</span>
          <h1 style="font-size:1.6rem;margin-bottom:10px;">We could not locate that confirmation receipt</h1>
          <p style="color:var(--ink-secondary);max-width:52ch;margin:0 auto 24px;">
            Your session may have expired, or the Registration ID in the URL does not match a saved record. Start a new registration or check the Admin Viewer.
          </p>
          <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;">
            <a href="register.html" class="btn btn-primary">Register Now</a>
            <a href="admin.php" class="btn btn-secondary">Open Admin Viewer</a>
          </div>
        </div>
      </div>
    <?php else:
      $app = $record['applicant'];
      $addr = $app['address'];
      $qual = $record['qualification'];
      $exam = $record['exam'];
      $fees = $record['fees'];
    ?>
      <div class="confirm-wrap">
        <!-- Green Confirmation Header / Print Banner -->
        <div class="confirm-hero">
          <div class="confirm-hero-left">
            <div class="confirm-icon" aria-hidden="true">
              <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
            </div>
            <div>
              <h1>Registration Confirmed</h1>
              <p>Official Admit Summary &amp; GST Tax Receipt &bull; <?= tc_e($record['submitted_at']) ?></p>
            </div>
          </div>
          <div class="reg-id-box">
            <small>Registration ID</small>
            <strong><?= tc_e($record['registration_id']) ?></strong>
          </div>
        </div>

        <!-- Printable Receipt Card -->
        <article class="receipt-card">
          <!-- Applicant Information -->
          <section class="receipt-block">
            <h2>1. Applicant Details</h2>
            <div class="receipt-kv-grid">
              <div>
                <div class="rv-k">Full Legal Name</div>
                <div class="rv-v"><?= tc_e($app['full_name']) ?></div>
              </div>
              <div>
                <div class="rv-k">Email Address</div>
                <div class="rv-v"><?= tc_e($app['email']) ?></div>
              </div>
              <div>
                <div class="rv-k">Mobile Number</div>
                <div class="rv-v mono"><?= tc_e($app['mobile']) ?></div>
              </div>
              <div>
                <div class="rv-k">Date of Birth</div>
                <div class="rv-v"><?= tc_e($app['dob']) ?></div>
              </div>
              <div>
                <div class="rv-k">Government ID (Masked)</div>
                <div class="rv-v mono"><?= tc_e($app['gov_id_type']) ?> &bull; <?= tc_e($app['gov_id_masked']) ?></div>
              </div>
              <div>
                <div class="rv-k">Emergency Contact</div>
                <div class="rv-v">
                  <?php if (!empty($app['emergency_name'])): ?>
                    <?= tc_e($app['emergency_name']) ?><?= !empty($app['emergency_phone']) ? ' (' . tc_e($app['emergency_phone']) . ')' : '' ?>
                  <?php else: ?>
                    Not provided
                  <?php endif; ?>
                </div>
              </div>
              <div style="grid-column: 1 / -1;">
                <div class="rv-k">Mailing Address</div>
                <div class="rv-v">
                  <?= tc_e($addr['street']) ?>, <?= tc_e($addr['city']) ?>, <?= tc_e($addr['state']) ?> – <?= tc_e($addr['pin_code']) ?>, <?= tc_e($addr['country']) ?>
                </div>
              </div>
            </div>
          </section>

          <!-- Qualification & Experience -->
          <section class="receipt-block">
            <h2>2. Qualification &amp; Experience</h2>
            <div class="receipt-kv-grid">
              <div>
                <div class="rv-k">Highest Qualification</div>
                <div class="rv-v"><?= tc_e($qual['highest']) ?></div>
              </div>
              <div>
                <div class="rv-k">Specialization</div>
                <div class="rv-v"><?= tc_e($qual['specialization']) ?></div>
              </div>
              <div>
                <div class="rv-k">University / Institution</div>
                <div class="rv-v"><?= tc_e($qual['institution']) ?></div>
              </div>
              <div>
                <div class="rv-k">Graduation Year</div>
                <div class="rv-v tabular"><?= tc_e((string) $qual['grad_year']) ?></div>
              </div>
              <div>
                <div class="rv-k">Current Status</div>
                <div class="rv-v"><?= tc_e($qual['current_status']) ?></div>
              </div>
              <div>
                <div class="rv-k">Years of Experience</div>
                <div class="rv-v"><?= tc_e($qual['experience_years']) ?> years</div>
              </div>
              <div>
                <div class="rv-k">Organization / Role</div>
                <div class="rv-v"><?= !empty($qual['organization']) ? tc_e($qual['organization']) : 'Not provided' ?></div>
              </div>
              <div>
                <div class="rv-k">Transcript Upload</div>
                <div class="rv-v">
                  <?php if (!empty($qual['transcript'])): ?>
                    <span class="badge badge-green">Verified</span>
                    <?= tc_e($qual['transcript']['original_name']) ?>
                  <?php else: ?>
                    Not uploaded
                  <?php endif; ?>
                </div>
              </div>
              <div style="grid-column: 1 / -1;">
                <div class="rv-k">Technical Skills</div>
                <div class="rv-v">
                  <?= !empty($qual['skills']) ? tc_e(implode(', ', $qual['skills'])) : 'None specified' ?>
                </div>
              </div>
            </div>
          </section>

          <!-- Examination Preferences -->
          <section class="receipt-block">
            <h2>3. Examination Schedule &amp; Delivery</h2>
            <div class="receipt-kv-grid">
              <div>
                <div class="rv-k">Delivery Mode</div>
                <div class="rv-v">
                  <?= $exam['mode'] === 'online' ? 'Online Proctored Exam' : 'In-Person Test Center' ?>
                </div>
              </div>
              <?php if ($exam['mode'] === 'in-person'): ?>
                <div>
                  <div class="rv-k">Primary Center</div>
                  <div class="rv-v"><?= tc_e($exam['primary_center']) ?></div>
                </div>
                <div>
                  <div class="rv-k">Backup Center</div>
                  <div class="rv-v"><?= tc_e($exam['backup_center']) ?></div>
                </div>
              <?php else: ?>
                <div style="grid-column: span 2;">
                  <div class="rv-k">System Readiness Check</div>
                  <div class="rv-v"><span class="badge badge-green"><?= (int) $exam['sys_checks_confirmed'] ?>/5 Items Confirmed</span> (Webcam, Mic, Internet, Browser, Quiet Room)</div>
                </div>
              <?php endif; ?>
              <div>
                <div class="rv-k">Preferred Date</div>
                <div class="rv-v mono"><?= tc_e($exam['date']) ?></div>
              </div>
              <div>
                <div class="rv-k">Time Slot (IST)</div>
                <div class="rv-v"><?= tc_e($exam['slot']) ?></div>
              </div>
              <div>
                <div class="rv-k">Exam Language</div>
                <div class="rv-v"><?= tc_e($exam['language']) ?></div>
              </div>
              <?php if (!empty($exam['accommodations'])): ?>
                <div style="grid-column: 1 / -1;">
                  <div class="rv-k">Special Accommodations Requested</div>
                  <div class="rv-v"><?= !empty($exam['accommodation_notes']) ? tc_e($exam['accommodation_notes']) : 'Yes (details pending follow-up)' ?></div>
                </div>
              <?php endif; ?>
            </div>
          </section>

          <!-- Selected Certifications & Itemized GST Fee Receipt -->
          <section class="receipt-block">
            <h2>4. Selected Certifications &amp; Itemized GST Receipt</h2>
            <div class="data-table-wrap">
              <table class="data-table">
                <thead>
                  <tr>
                    <th>Exam Code</th>
                    <th>Certification Title</th>
                    <th>Domain</th>
                    <th>Level</th>
                    <th class="text-right">Fee (INR)</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($fees['items'] as $item): ?>
                    <tr>
                      <td class="mono"><?= tc_e($item['code']) ?></td>
                      <td><strong><?= tc_e($item['title']) ?></strong></td>
                      <td><?= tc_e($item['domain']) ?></td>
                      <td><?= tc_e($item['level']) ?></td>
                      <td class="text-right"><?= tc_format_inr($item['fee']) ?></td>
                    </tr>
                  <?php endforeach; ?>
                  <?php if ($fees['study_kit'] > 0): ?>
                    <tr>
                      <td class="mono">ADDON-KIT</td>
                      <td><strong>Official Study Kit &amp; Mock Exams</strong> (<?= (int) $fees['count'] ?> &times; ₹2,500)</td>
                      <td>Digital Resource</td>
                      <td>Bundle</td>
                      <td class="text-right"><?= tc_format_inr($fees['study_kit']) ?></td>
                    </tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>

            <div class="receipt-totals">
              <div class="fee-line">
                <span>Exam Subtotal</span>
                <span><?= tc_format_inr($fees['subtotal']) ?></span>
              </div>
              <?php if ($fees['study_kit'] > 0): ?>
                <div class="fee-line">
                  <span>Study Kit &amp; Mock Exams</span>
                  <span><?= tc_format_inr($fees['study_kit']) ?></span>
                </div>
              <?php endif; ?>
              <?php if ($fees['bundle_discount'] > 0): ?>
                <div class="fee-line discount">
                  <span>Multi-Exam Bundle Discount (10%)</span>
                  <span>-<?= tc_format_inr($fees['bundle_discount']) ?></span>
                </div>
              <?php endif; ?>
              <?php if ($fees['promo_discount'] > 0): ?>
                <div class="fee-line discount">
                  <span>Promo Code (<?= tc_e($fees['promo_code']) ?>)</span>
                  <span>-<?= tc_format_inr($fees['promo_discount']) ?></span>
                </div>
              <?php endif; ?>
              <div class="fee-line">
                <span>Taxable Value (SAC 999293)</span>
                <span><?= tc_format_inr($fees['taxable']) ?></span>
              </div>
              <div class="fee-line">
                <span>GST (18%)</span>
                <span><?= tc_format_inr($fees['gst']) ?></span>
              </div>
              <div class="fee-line total">
                <span>Total Payable</span>
                <span><?= tc_format_inr($fees['total']) ?></span>
              </div>
            </div>
          </section>

          <section class="receipt-block" style="font-size:0.8rem;color:var(--ink-muted);">
            <strong>Candidate Instructions:</strong> Please carry the original physical Government Photo ID (<?= tc_e($app['gov_id_type']) ?> ending in <?= tc_e(substr($app['gov_id_masked'], -4)) ?>) and a printed or digital copy of this Admit Summary. Report 30 minutes prior to your scheduled IST slot. All totals above were independently computed and verified by the TechCertify server.
          </section>
        </article>

        <!-- Action Buttons (Hidden when printing) -->
        <div class="confirm-actions no-print">
          <button type="button" class="btn btn-primary btn-lg" onclick="window.print()">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
            Print / Download Admit Summary
          </button>
          <a href="register.html" class="btn btn-secondary btn-lg">Submit Another Registration</a>
          <a href="admin.php" class="btn btn-ghost btn-lg">View All Submissions</a>
        </div>
      </div>
    <?php endif; ?>
  </main>

  <footer class="site-footer no-print">
    <div class="container">
      <div class="footer-bottom" style="padding-top:0;border-top:none;">
        <span>&copy; 2026 TechCertify — Official Registration Confirmation</span>
        <span>Server-Verified Fee Receipt &bull; GST 18%</span>
      </div>
    </div>
  </footer>
  <script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>
  <script src="js/script.js"></script>
</body>
</html>
