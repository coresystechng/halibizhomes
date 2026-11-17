<?php

declare(strict_types=1);

function admin_escape($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function admin_render_head(string $title): void
{
    ?>
    <head>
      <meta charset="UTF-8">
      <meta name="viewport" content="width=device-width, initial-scale=1.0">
      <meta name="robots" content="noindex, nofollow">
      <title><?= admin_escape($title) ?> | Halibiz Admin</title>
      <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
      <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
      <link rel="stylesheet" href="../assets/css/style.css">
      <link rel="icon" href="../assets/images/logo/logo_cropped.ico">
      <style media="print">
        .flexown-detail-page {
          background: #fff !important;
          color: #000;
        }

        .flexown-detail-page > header,
        .flexown-detail-page .d-print-none {
          display: none !important;
        }

        .flexown-detail-page > main {
          width: 100%;
          max-width: none;
          padding: 0 !important;
          font-size: 10.5pt;
          line-height: 1.35;
        }

        .flexown-detail-page > main > img {
          display: block !important;
          width: 85px;
          margin-bottom: 0.75rem !important;
        }

        .flexown-record-layout {
          display: block;
          margin: 0 !important;
        }

        .flexown-record {
          width: 100%;
          margin: 0;
          padding: 0;
        }

        .flexown-record .card {
          border: 0;
          box-shadow: none !important;
        }

        .flexown-record .card-body {
          padding: 0;
        }

        .flexown-record h2 {
          color: inherit !important;
          font-size: 14pt;
        }

        .flexown-record .badge {
          background: transparent !important;
          color: inherit !important;
          border: 1px solid currentColor;
        }

        .flexown-record-group {
          break-inside: avoid;
          margin-top: 0.625rem !important;
          padding-top: 0.625rem !important;
        }

        .flexown-record-group h3 {
          margin-bottom: 0.5rem !important;
          print-color-adjust: exact;
        }

        .flexown-record-group dl {
          display: grid;
          grid-template-columns: minmax(0, 42%) minmax(0, 1fr);
          gap: 0.25rem 1.5rem;
          margin: 0;
        }

        .flexown-record-group dt,
        .flexown-record-group dd {
          width: auto;
          margin: 0;
          padding: 0;
        }

        .flexown-record a {
          color: inherit;
          text-decoration: none;
        }
      </style>
    </head>
    <?php
}

function admin_render_header(string $currentPage): void
{
    $links = [
        'index.php' => ['Dashboard', 'Home', 'house-door'],
        'messages.php' => ['Contact Inquiries', 'Inquiries', 'envelope'],
        'realtors.php' => ['Realtor Applications', 'Realtors', 'briefcase'],
        'flexown-eligibility.php' => ['Flexown Eligibility', 'Flexown', 'clipboard-check'],
        'joint-ventures.php' => ['Joint Ventures', 'Ventures', 'people'],
    ];
    ?>
    <header class="body-bg border-bottom">
      <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2 gap-md-3 pt-3 pb-md-3">
        <a href="index.php">
          <img src="../assets/images/logo/halibz_logo.PNG" alt="Halibiz admin dashboard" width="60">
        </a>
        <nav class="admin-navigation col-12 col-lg order-last order-lg-0 d-flex flex-md-wrap justify-content-lg-end gap-md-2" aria-label="Admin navigation">
          <?php foreach ($links as $href => [$label, $mobileLabel, $icon]): ?>
            <?php
            $active = $href === $currentPage;
            $accessibleLabel = stripos($label, $mobileLabel) === false ? "$mobileLabel – $label" : $label;
            ?>
            <a class="admin-navigation-link" href="<?= admin_escape($href) ?>" aria-label="<?= admin_escape($accessibleLabel) ?>"<?= $active ? ' aria-current="true"' : '' ?>>
              <i class="bi bi-<?= admin_escape($icon) ?>" aria-hidden="true"></i>
              <span class="d-md-none"><?= admin_escape($mobileLabel) ?></span>
              <span class="d-none d-md-inline"><?= admin_escape($label) ?></span>
            </a>
          <?php endforeach; ?>
        </nav>
        <a class="btn btn-sm btn-outline-danger" href="logout.php" aria-label="Logout">
          <i class="bi bi-box-arrow-right d-md-none" aria-hidden="true"></i><span class="d-none d-md-inline">Logout</span>
        </a>
      </div>
    </header>
    <?php
}

function admin_render_date(?string $value, bool $includeTime = false): void
{
    if ($value === null || $value === '') {
        echo '—';
        return;
    }

    $hasTime = strlen($value) > 10;
    $sourceFormat = $hasTime ? 'Y-m-d H:i:s' : 'Y-m-d';
    $date = DateTimeImmutable::createFromFormat('!' . $sourceFormat, $value);
    if (!$date || $date->format($sourceFormat) !== $value) {
        echo '—';
        return;
    }

    $datetime = $date->format($hasTime ? 'Y-m-d\TH:i:s' : 'Y-m-d');
    $label = $date->format($includeTime && $hasTime ? 'jS F, Y H:i:s' : 'jS F, Y');
    echo '<time datetime="' . admin_escape($datetime) . '">' . admin_escape($label) . '</time>';
}

function admin_render_contact_value(string $field, ?string $value): void
{
    $label = trim($value ?? '');
    $href = null;
    if ($field === 'email' && filter_var($label, FILTER_VALIDATE_EMAIL)) {
        $at = strrpos($label, '@');
        $href = 'mailto:' . rawurlencode(substr($label, 0, $at)) . '@' . substr($label, $at + 1);
    } elseif ($field === 'phone' && preg_match('/^\+?[0-9 ().-]+$/D', $label)) {
        $digits = preg_replace('/[^0-9]/', '', $label);
        if (strlen($digits) >= 7 && strlen($digits) <= 15) {
            $href = 'tel:' . ($label[0] === '+' ? '+' : '') . $digits;
        }
    }

    if ($href === null) {
        echo admin_escape($label === '' ? '—' : $label);
        return;
    }

    echo '<a class="text-break" href="' . admin_escape($href) . '">' . admin_escape($label) . '</a>';
}
