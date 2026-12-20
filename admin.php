<?php
/**
 * TechCertify — Lightweight Faculty / Demo Submissions Viewer
 * Lists saved registrations from data/registrations.json with masked IDs,
 * search, mode filtering, KPI summary cards, and receipt links.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';

$allRecords = tc_load_registrations();

$search = tc_clean($_GET['q'] ?? '');
$modeFilter = tc_clean($_GET['mode'] ?? 'all');

// Compute KPIs across all saved submissions
$totalRegistrations = count($allRecords);
$totalRevenue = 0;
$totalExamsBooked = 0;
$inPersonCount = 0;
$onlineCount = 0;

foreach ($allRecords as $r) {
    $totalRevenue += (int) ($r['fees']['total'] ?? 0);
    $totalExamsBooked += (int) ($r['fees']['count'] ?? 0);
    if (($r['exam']['mode'] ?? '') === 'online') {
        $onlineCount++;
    } else {
        $inPersonCount++;
    }
}

// Apply filter criteria for table display
$filtered = array_filter($allRecords, function (array $r) use ($search, $modeFilter): bool {
    if ($modeFilter !== 'all' && ($r['exam']['mode'] ?? '') !== $modeFilter) {
        return false;
    }
    if ($search !== '') {
        $q = tc_strtolower($search);
        $examTitles = implode(' ', array_column($r['fees']['items'] ?? [], 'title'));
        $hay = tc_strtolower(implode(' ', [
            $r['registration_id'] ?? '',
            $r['applicant']['full_name'] ?? '',
            $r['applicant']['email'] ?? '',
            $r['exam']['primary_center'] ?? '',
            $examTitles,
        ]));
        return str_contains($hay, $q);
    }
    return true;
});
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Submissions Viewer — TechCertify</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <header class="site-header">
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
        <a href="admin.php" class="nav-link active">Admin Viewer</a>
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

  <section class="page-banner">
    <div class="container page-banner-inner">
      <div>
        <h1>Saved Registrations Viewer</h1>
        <p>Lightweight faculty/demo viewer reading from <code>data/registrations.json</code>. All government IDs are stored and shown masked.</p>
      </div>
      <div class="banner-actions">
        <span class="badge badge-green">Privacy: Masked IDs Only</span>
      </div>
    </div>
  </section>

  <main class="container" style="padding:28px 24px 64px;">
    <!-- KPI Summary Cards -->
    <section class="admin-kpis" aria-label="Registration statistics">
      <div class="stat-card">
        <div class="stat-value tabular"><?= $totalRegistrations ?></div>
        <div class="stat-label">Total Registrations</div>
      </div>
      <div class="stat-card">
        <div class="stat-value tabular"><?= $totalExamsBooked ?></div>
        <div class="stat-label">Total Exams Booked</div>
      </div>
      <div class="stat-card">
        <div class="stat-value tabular"><?= tc_format_inr($totalRevenue) ?></div>
        <div class="stat-label">Total Revenue (incl. GST)</div>
      </div>
      <div class="stat-card">
        <div class="stat-value tabular"><?= $inPersonCount ?> / <?= $onlineCount ?></div>
        <div class="stat-label">In-Person / Online</div>
      </div>
    </section>

    <!-- Search & Filter Toolbar -->
    <form class="admin-toolbar" method="GET" action="admin.php">
      <div class="admin-search-group">
        <input type="search" name="q" class="input" value="<?= tc_e($search) ?>" placeholder="Search by ID, applicant name, email, city, or exam...">
        <select name="mode" class="select" style="max-width:190px;">
          <option value="all" <?= $modeFilter === 'all' ? 'selected' : '' ?>>All Modes</option>
          <option value="in-person" <?= $modeFilter === 'in-person' ? 'selected' : '' ?>>In-Person</option>
          <option value="online" <?= $modeFilter === 'online' ? 'selected' : '' ?>>Online Proctored</option>
        </select>
        <button type="submit" class="btn btn-primary">Filter</button>
      </div>
      <?php if ($search !== '' || $modeFilter !== 'all'): ?>
        <a href="admin.php" class="btn btn-secondary btn-sm">Clear Filters</a>
      <?php endif; ?>
    </form>

    <!-- Data Table -->
    <div class="form-card">
      <?php if (empty($filtered)): ?>
        <div style="padding:48px 24px;text-align:center;color:var(--ink-muted);">
          <p style="font-size:1.05rem;font-weight:600;color:var(--ink);margin-bottom:8px;">
            <?= $totalRegistrations === 0 ? 'No registrations saved yet' : 'No matching registrations found' ?>
          </p>
          <p style="margin-bottom:18px;">
            <?= $totalRegistrations === 0 ? 'Submit the registration form to see live records appear here.' : 'Try adjusting your search keywords or mode filter.' ?>
          </p>
          <a href="register.html" class="btn btn-primary btn-sm">Go to Registration Form</a>
        </div>
      <?php else: ?>
        <div class="data-table-wrap" style="border:none;border-radius:0;">
          <table class="data-table">
            <thead>
              <tr>
                <th>Registration ID</th>
                <th>Applicant</th>
                <th>Masked Gov ID</th>
                <th>Certifications</th>
                <th>Mode &amp; Schedule</th>
                <th>Transcript</th>
                <th class="text-right">Total (GST)</th>
                <th>Receipt</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($filtered as $rec):
                $app = $rec['applicant'] ?? [];
                $exam = $rec['exam'] ?? [];
                $fees = $rec['fees'] ?? [];
                $transcript = $rec['qualification']['transcript'] ?? null;
                $items = $fees['items'] ?? [];
              ?>
                <tr>
                  <td>
                    <strong class="mono" style="color:var(--primary);"><?= tc_e($rec['registration_id'] ?? '') ?></strong>
                    <div style="font-size:0.75rem;color:var(--ink-muted);margin-top:2px;"><?= tc_e($rec['submitted_at'] ?? '') ?></div>
                  </td>
                  <td>
                    <strong><?= tc_e($app['full_name'] ?? '') ?></strong>
                    <div style="font-size:0.78rem;color:var(--ink-muted);"><?= tc_e($app['email'] ?? '') ?></div>
                    <div style="font-size:0.78rem;color:var(--ink-muted);" class="mono"><?= tc_e($app['mobile'] ?? '') ?></div>
                  </td>
                  <td>
                    <span class="badge badge-slate"><?= tc_e($app['gov_id_type'] ?? '') ?></span>
                    <div class="mono" style="font-size:0.8rem;margin-top:4px;"><?= tc_e($app['gov_id_masked'] ?? '') ?></div>
                  </td>
                  <td>
                    <div style="font-weight:600;font-size:0.84rem;">
                      <?= count($items) ?> exam<?= count($items) === 1 ? '' : 's' ?>
                      <?php if (!empty($fees['study_kit'])): ?>
                        <span class="badge badge-blue" style="margin-left:4px;">+Kit</span>
                      <?php endif; ?>
                    </div>
                    <div style="font-size:0.77rem;color:var(--ink-secondary);margin-top:3px;">
                      <?= tc_e(implode(', ', array_column($items, 'code'))) ?>
                    </div>
                  </td>
                  <td>
                    <?php if (($exam['mode'] ?? '') === 'online'): ?>
                      <span class="badge badge-green">Online Proctored</span>
                    <?php else: ?>
                      <span class="badge badge-blue">In-Person: <?= tc_e($exam['primary_center'] ?? '') ?></span>
                    <?php endif; ?>
                    <div style="font-size:0.77rem;color:var(--ink-muted);margin-top:4px;" class="mono">
                      <?= tc_e($exam['date'] ?? '') ?>
                    </div>
                  </td>
                  <td>
                    <?php if ($transcript && !empty($transcript['stored_name'])): ?>
                      <a href="uploads/<?= tc_e($transcript['stored_name']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-secondary btn-sm">View File</a>
                    <?php else: ?>
                      <span style="font-size:0.8rem;color:var(--ink-muted);">None</span>
                    <?php endif; ?>
                  </td>
                  <td class="text-right">
                    <strong><?= tc_format_inr($fees['total'] ?? 0) ?></strong>
                    <?php if (!empty($fees['promo_code'])): ?>
                      <div style="font-size:0.72rem;color:#15803d;"><?= tc_e($fees['promo_code']) ?></div>
                    <?php endif; ?>
                  </td>
                  <td>
                    <a href="confirmation.php?id=<?= urlencode((string) ($rec['registration_id'] ?? '')) ?>" class="btn btn-ghost btn-sm">Receipt</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </main>

  <footer class="site-footer">
    <div class="container">
      <div class="footer-bottom" style="padding-top:0;border-top:none;">
        <span>&copy; 2026 TechCertify — Faculty / Demo Viewer</span>
        <span>Showing <?= count($filtered) ?> of <?= $totalRegistrations ?> record(s)</span>
      </div>
    </div>
  </footer>
  <script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>
  <script src="js/script.js"></script>
</body>
</html>
