<?php
/**
 * templates/pan_forms/form49a_html.php
 * Pixel-perfect NSDL Form 49A — matches official layout.
 * Included from public/view_pan_form.php — $app array provided by caller.
 */

// ── Helpers ───────────────────────────────────────────────────────────────
function hx(string $v): string { return htmlspecialchars($v, ENT_QUOTES); }
function fv(string $k, array $a): string { return hx((string)($a[$k] ?? '')); }

/**
 * Split a full name string into [last, first, middle].
 */
function splitName(string $fullName): array {
    $parts  = array_values(array_filter(explode(' ', trim($fullName))));
    $count  = count($parts);
    if ($count === 0) return ['', '', ''];
    if ($count === 1) return ['', $parts[0], ''];
    if ($count === 2) return [$parts[1], $parts[0], ''];
    $first  = $parts[0];
    $last   = $parts[$count - 1];
    $middle = implode(' ', array_slice($parts, 1, $count - 2));
    return [$last, $first, $middle];
}

/**
 * Render N individual character boxes (one char per box).
 */
function charBoxes(string $val, int $max, string $extra = ''): string {
    $chars = mb_str_split(mb_strtoupper($val));
    $out   = '<span class="cbox-row' . ($extra ? " $extra" : '') . '">';
    for ($i = 0; $i < $max; $i++) {
        $c   = $chars[$i] ?? '';
        $out .= '<span class="cb">' . hx($c) . '</span>';
    }
    return $out . '</span>';
}

/**
 * Render date as DD / MM / YYYY character boxes.
 */
function dateBoxes(string $date): string {
    $ts = $date ? @strtotime($date) : false;
    $d  = $ts ? date('d', $ts) : '  ';
    $m  = $ts ? date('m', $ts) : '  ';
    $y  = $ts ? date('Y', $ts) : '    ';
    $out = '<span class="cbox-row">';
    foreach (str_split(str_pad($d, 2, '0', STR_PAD_LEFT)) as $c)
        $out .= '<span class="cb cb-date">' . $c . '</span>';
    foreach (str_split(str_pad($m, 2, '0', STR_PAD_LEFT)) as $c)
        $out .= '<span class="cb cb-date">' . $c . '</span>';
    foreach (str_split(str_pad($y, 4, '0', STR_PAD_LEFT)) as $c)
        $out .= '<span class="cb cb-date">' . $c . '</span>';
    return $out . '</span>';
}

/**
 * Render AADHAAR with a space every 4 digits.
 */
function aadhaarBoxes(string $v): string {
    $d   = preg_replace('/\D/', '', $v ?? '');
    $out = '<span class="cbox-row">';
    for ($i = 0; $i < 12; $i++) {
        if ($i > 0 && $i % 4 === 0) $out .= '<span class="cb-gap"></span>';
        $out .= '<span class="cb">' . ($d[$i] ?? '') . '</span>';
    }
    return $out . '</span>';
}

/**
 * Render a checkbox — ticked or empty.
 */
function chk(bool $on, string $size = ''): string {
    $cls = $size === 'sm' ? 'chk-sm' : 'chk';
    return '<span class="' . $cls . '">' . ($on ? '&#10003;' : '') . '</span>';
}

/**
 * Load an image file and return a base64 data URI.
 * Falls back to null if file not found/readable.
 */
function imgDataUri(string $filename): ?string {
    if (empty($filename)) return null;
    // Try absolute path from project root
    $base = dirname(__DIR__, 2); // templates/pan_forms -> pancard-project
    $path = $base . '/storage/uploads/' . $filename;
    if (!is_file($path) || !is_readable($path)) return null;
    $mime = mime_content_type($path);
    if (!$mime || !str_starts_with($mime, 'image/')) {
        // Try common fallbacks
        $ext  = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $mmap = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg',
                 'png' => 'image/png',  'gif'  => 'image/gif',
                 'webp' => 'image/webp'];
        $mime = $mmap[$ext] ?? 'image/jpeg';
    }
    $data = base64_encode(file_get_contents($path));
    return 'data:' . $mime . ';base64,' . $data;
}

// ── Application data ───────────────────────────────────────────────────────
$svc       = $app['service_type'] ?? 'New PAN Card';
$ackNo     = $app['ack_no']       ?? '—';
$appliedAt = isset($app['created_at']) ? date('d/m/Y', strtotime($app['created_at'])) : date('d/m/Y');
$gender    = strtolower($app['gender'] ?? '');
$existPan  = strtoupper(preg_replace('/\s+/', '', $app['existing_pan'] ?? ''));

// Name splits
[$lastName,   $firstName,   $middleName]   = splitName($app['full_name']   ?? '');
[$fLastName,  $fFirstName,  $fMiddleName]  = splitName($app['father_name'] ?? '');
[$mLastName,  $mFirstName,  $mMiddleName]  = splitName($app['mother_name'] ?? '');

// PAN name (what to print on card)
$panName = mb_strtoupper($app['full_name'] ?? '');

// Photo / Signature — embedded as base64 data URIs
$photoUri = imgDataUri($app['photo']           ?? '');
$sigUri   = imgDataUri($app['signature_file']  ?? '');

// Title — auto-detect from gender
$title = $app['title'] ?? '';
if (!$title) {
    if ($gender === 'female') $title = 'Smt';
    else $title = 'Shri';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Form 49A – <?= hx($ackNo) ?></title>
<style>
/* ── Reset ── */
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
html { font-size: 10pt; }
body {
    font-family: Arial, Helvetica, sans-serif;
    background: #c8c8c8;
    color: #000;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
}

/* ── Toolbar ── */
.toolbar {
    background: #1a3a7a;
    color: #fff;
    padding: 9px 20px;
    display: flex;
    align-items: center;
    gap: 12px;
    position: sticky;
    top: 0;
    z-index: 100;
    box-shadow: 0 2px 8px rgba(0,0,0,.4);
}
.toolbar h3 { font-size: 12pt; font-weight: bold; flex: 1; }
.btn-print {
    background: #fff; color: #1a3a7a;
    border: none; padding: 7px 20px;
    border-radius: 5px; cursor: pointer;
    font-size: 10pt; font-weight: bold;
}
.btn-print:hover { background: #e8eeff; }
.btn-close-pg {
    background: rgba(255,255,255,.15); color: #fff;
    border: 1px solid rgba(255,255,255,.3);
    padding: 7px 14px; border-radius: 5px;
    cursor: pointer; font-size: 9pt;
}

/* ── Page wrapper ── */
.page-wrap {
    max-width: 218mm;
    margin: 18px auto;
    background: #fff;
    box-shadow: 0 4px 30px rgba(0,0,0,.3);
}
.form-page {
    padding: 5mm 6mm;
    background: #fff;
    font-size: 7.5pt;
    line-height: 1.4;
}

/* ── Main outer border ── */
.form-outer {
    border: 1.5px solid #000;
}

/* ── Form Title Header ── */
.form-title-bar {
    border-bottom: 1px solid #000;
    text-align: center;
    padding: 4px 6px 3px;
    font-size: 10.5pt;
    font-weight: bold;
    letter-spacing: 0.2px;
}

/* ── PAN Header Row (photo + PAN number + right photo) ── */
.pan-row {
    display: flex;
    align-items: stretch;
    border-bottom: 1px solid #000;
    min-height: 42mm;
}

/* Left photo cell */
.pan-photo-left {
    width: 42mm;
    flex-shrink: 0;
    border-right: 1px solid #000;
    display: flex;
    flex-direction: column;
    align-items: center;
    padding: 4px 5px 4px;
    font-size: 5.5pt;
    text-align: center;
    line-height: 1.35;
}
.pan-photo-left .photo-box {
    width: 28mm; height: 35mm;
    border: 1px solid #555;
    background: #f5f5f5;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    margin-top: 3px;
    position: relative;
}
.pan-photo-left .photo-box img {
    width: 100%; height: 100%; object-fit: cover;
}
.pan-photo-left .photo-box .photo-placeholder {
    font-size: 5.5pt; color: #888; text-align: center;
}

/* Center PAN area */
.pan-center {
    flex: 1;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 6px 8px;
    border-right: 1px solid #000;
    gap: 4px;
}
.pan-label {
    font-size: 8pt;
    font-weight: bold;
}
.pan-note {
    font-size: 6pt;
    text-align: center;
    color: #333;
}

/* Right photo + signature cell */
.pan-photo-right {
    width: 42mm;
    flex-shrink: 0;
    display: flex;
    flex-direction: column;
    align-items: center;
    padding: 4px 5px 4px;
    font-size: 5.5pt;
    text-align: center;
    line-height: 1.35;
}
.pan-photo-right .photo-box {
    width: 28mm; height: 26mm;
    border: 1px solid #555;
    background: #f5f5f5;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    margin-top: 3px;
}
.pan-photo-right .photo-box img {
    width: 100%; height: 100%; object-fit: cover;
}
.pan-photo-right .sig-box {
    width: 28mm; height: 13mm;
    border: 1px solid #555;
    background: #f5f5f5;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    margin-top: 4px;
    font-size: 5.5pt;
    color: #888;
}
.pan-photo-right .sig-box img {
    width: 100%; height: 100%; object-fit: contain;
}

/* ── Section rows ── */
.sec-row {
    border-bottom: 1px solid #000;
    display: flex;
    align-items: stretch;
}

/* Left margin checkbox column */
.sec-chk-col {
    width: 14px;
    flex-shrink: 0;
    display: flex;
    align-items: flex-start;
    justify-content: center;
    padding-top: 4px;
    border-right: 1px solid #000;
}

/* Section number column */
.sec-num-col {
    width: 18px;
    flex-shrink: 0;
    display: flex;
    align-items: flex-start;
    justify-content: center;
    padding-top: 3px;
    border-right: 1px solid #000;
    font-size: 6.5pt;
    font-weight: bold;
}

.sec-body {
    flex: 1;
    padding: 3px 5px;
}
.sec-title {
    font-size: 7pt;
    font-weight: bold;
    margin-bottom: 2px;
}
.sec-note {
    font-size: 6pt;
    color: #444;
}

/* ── Title checkboxes row (Section 1) ── */
.title-chk-row {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 7pt;
    margin-bottom: 3px;
    flex-wrap: wrap;
}

/* ── Name field rows ── */
.name-field-row {
    display: flex;
    align-items: center;
    margin-bottom: 2px;
    font-size: 7pt;
}
.name-field-lbl {
    min-width: 108px;
    font-size: 6.5pt;
    color: #333;
    flex-shrink: 0;
}

/* ── PAN Name label ── */
.pan-name-row {
    margin-top: 3px;
    font-size: 6.5pt;
    font-weight: bold;
    margin-bottom: 2px;
}

/* Character boxes */
.cbox-row {
    display: inline-flex;
    align-items: center;
    gap: 1.3px;
    flex-wrap: nowrap;
}
.cb {
    display: inline-flex;
    width: 13px; height: 13px;
    border: 1px solid #333;
    align-items: center;
    justify-content: center;
    font-size: 8.5px;
    font-weight: bold;
    text-transform: uppercase;
    background: #fff;
    flex-shrink: 0;
}
.cb-date { width: 14px; height: 14px; }
.cb-gap  { display: inline-block; width: 3px; }

/* Checkboxes */
.chk {
    display: inline-flex;
    width: 10px; height: 10px;
    border: 1.5px solid #333;
    font-size: 8px;
    align-items: center;
    justify-content: center;
    vertical-align: middle;
    flex-shrink: 0;
}
.chk-sm {
    display: inline-flex;
    width: 9px; height: 9px;
    border: 1px solid #333;
    font-size: 7px;
    align-items: center;
    justify-content: center;
    vertical-align: middle;
    flex-shrink: 0;
}

/* Parent selection row */
.parent-sel-row {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 6.5pt;
    margin-top: 3px;
    flex-wrap: wrap;
}

/* ── Date label + boxes row (Section 3) ── */
.dob-row {
    display: flex;
    flex-direction: column;
    gap: 1px;
    margin-top: 2px;
}
.dob-labels {
    display: flex;
    align-items: center;
    gap: 1.3px;
    font-size: 5.5pt;
    color: #555;
    padding-left: 1px;
}
.dob-lbl-day   { width: 28px; }
.dob-lbl-month { width: 28px; }
.dob-lbl-year  { width: 56px; }

/* ── Address table ── */
.addr-tbl { width: 100%; border-collapse: collapse; font-size: 7pt; }
.addr-tbl td { border: 1px solid #aaa; padding: 2px 3px; vertical-align: top; }
.addr-th  { background: #eee; width: 108px; font-size: 6.5pt; font-weight: normal; }
.addr-val { font-size: 7pt; }

/* ── Phone/email rows ── */
.phone-row {
    display: flex;
    align-items: center;
    gap: 6px;
    margin-bottom: 2px;
    font-size: 6.5pt;
}
.phone-lbl { min-width: 82px; flex-shrink: 0; }

/* ── Inline row ── */
.inline-row {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 7pt;
    flex-wrap: wrap;
}

/* ── PAN fields row (section 11) ── */
.pan-fields-row {
    display: flex;
    gap: 8px;
    align-items: center;
    font-size: 6.5pt;
    flex-wrap: wrap;
}
.pan-field-item {
    display: flex;
    align-items: center;
    gap: 2px;
    font-size: 6.5pt;
}

/* ── Verification section ── */
.verif-text {
    font-size: 6.5pt;
    color: #333;
    margin-bottom: 3px;
    line-height: 1.5;
}
.verif-bottom {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    margin-top: 6px;
}
.place-date-col {
    display: flex;
    flex-direction: column;
    gap: 4px;
}
.place-date-row {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 7pt;
}
.place-date-val {
    border-bottom: 1px solid #333;
    min-width: 110px;
    font-size: 7pt;
    padding-bottom: 1px;
}
.sig-col {
    width: 95px;
    display: flex;
    flex-direction: column;
    align-items: center;
    font-size: 5.5pt;
    color: #1a4fa8;
    gap: 3px;
    text-align: center;
}
.sig-dbox {
    width: 88px; height: 38px;
    border: 1px solid #333;
    background: #f9f9f9;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 6pt;
    color: #888;
    overflow: hidden;
}
.sig-dbox img { width: 100%; height: 100%; object-fit: contain; }

/* ── Print ── */
@media print {
    body { background: #fff; }
    .toolbar { display: none !important; }
    .page-wrap { box-shadow: none; margin: 0; max-width: none; }
    .form-page { padding: 5mm 5mm; }
    @page { size: A4 portrait; margin: 0; }
}
</style>
</head>
<body>

<!-- ══ TOOLBAR ══════════════════════════════════════════════════════════ -->
<div class="toolbar">
    <h3>📄 NSDL Form 49A — <?= hx($ackNo) ?></h3>
    <span style="font-size:7.5pt;opacity:.75;">A4 · Margins: None · Background graphics: ON</span>
    <button class="btn-close-pg" onclick="window.close()">✕ Close</button>
    <button class="btn-print" onclick="window.print()">🖨️ Print / Save PDF</button>
</div>

<!-- ══ PAGE ════════════════════════════════════════════════════════════ -->
<div class="page-wrap">
<div class="form-page">
<div class="form-outer">

    <!-- ── TITLE ─────────────────────────────────────────────────────── -->
    <div class="form-title-bar">
        Request For New PAN Card Or/ And Changes Or Correction in PAN Data
    </div>

    <!-- ── PAN NUMBER + PHOTOS ROW ───────────────────────────────────── -->
    <div class="pan-row">

        <!-- Left photo box -->
        <div class="pan-photo-left">
            <div style="font-size:5.5pt;line-height:1.35;text-align:center;">
                Only 'Individuals' to affix<br>recent photograph<br>(3.5 cm × 2.5 cm)
            </div>
            <div class="photo-box">
                <?php if ($photoUri): ?>
                    <img src="<?= $photoUri ?>" alt="Photograph">
                <?php else: ?>
                    <span class="photo-placeholder">Paste<br>Photograph</span>
                <?php endif; ?>
            </div>
            <div style="font-size:5pt;color:#555;margin-top:3px;text-align:center;">
                Signature / Left thumb<br>impression across this photo
            </div>
        </div>

        <!-- Center: PAN number area -->
        <div class="pan-center">
            <div class="pan-label">Permanent Account Number (PAN)</div>
            <div><?= charBoxes($existPan, 10) ?></div>
            <div class="pan-note">Please read Instructions 'h' &amp; 'i' for selecting boxes on left margin of this form.</div>
        </div>

        <!-- Right photo + signature box -->
        <div class="pan-photo-right">
            <div style="font-size:5.5pt;line-height:1.35;text-align:center;">
                Only 'Individuals' to affix<br>recent photograph<br>(3.5 cm × 2.5 cm)
            </div>
            <div class="photo-box">
                <?php if ($photoUri): ?>
                    <img src="<?= $photoUri ?>" alt="Photograph">
                <?php else: ?>
                    <span style="font-size:5.5pt;color:#888;text-align:center;">Paste<br>Photograph</span>
                <?php endif; ?>
            </div>
            <div style="font-size:5pt;color:#555;margin-top:3px;text-align:center;">
                Signature / Left thumb<br>impression
            </div>
            <div class="sig-box">
                <?php if ($sigUri): ?>
                    <img src="<?= $sigUri ?>" alt="Signature">
                <?php else: ?>
                    Signature / Left Thumb
                <?php endif; ?>
            </div>
        </div>

    </div><!-- /pan-row -->

    <!-- ── SECTION 1: FULL NAME ──────────────────────────────────────── -->
    <div class="sec-row">
        <div class="sec-chk-col"><?= chk(true) ?></div>
        <div class="sec-num-col">1</div>
        <div class="sec-body">
            <div class="sec-title">Full Name (Full expanded name to be mentioned as appearing in proof of identity/address documents: initials are not permitted)</div>
            <!-- Title checkboxes -->
            <div class="title-chk-row">
                <span style="font-size:6.5pt;">Please select title,</span>
                <span style="font-size:6.5pt;"><?= chk(true) ?> as applicable</span>
                <?= chk($title === 'Shri' || $gender === 'male') ?> <span>Shri</span>&nbsp;&nbsp;
                <?= chk($title === 'Smt'  || ($gender === 'female' && $title !== 'Kumari')) ?> <span>Smt</span>&nbsp;&nbsp;
                <?= chk($title === 'Kumari') ?> <span>Kumari</span>&nbsp;&nbsp;
                <?= chk($title === 'M/s') ?> <span>M/s</span>
            </div>
            <!-- Name rows -->
            <div class="name-field-row">
                <span class="name-field-lbl">Last Name / Surname</span>
                <?= charBoxes($lastName, 25) ?>
            </div>
            <div class="name-field-row">
                <span class="name-field-lbl">First Name</span>
                <?= charBoxes($firstName, 20) ?>
            </div>
            <div class="name-field-row">
                <span class="name-field-lbl">Middle Name</span>
                <?= charBoxes($middleName, 20) ?>
            </div>
            <!-- Name on PAN card -->
            <div class="pan-name-row">Name you would like it printed on the PAN card</div>
            <div><?= charBoxes($panName, 30) ?></div>
        </div>
    </div>

    <!-- ── SECTION 2: PARENTS ────────────────────────────────────────── -->
    <div class="sec-row">
        <div class="sec-chk-col"><?= chk(false) ?></div>
        <div class="sec-num-col">2</div>
        <div class="sec-body">
            <div class="sec-title">Details of Parents (applicable only for Individual applicants)</div>
            <div style="font-size:6.5pt;font-weight:bold;margin-bottom:2px;">Father's Name (Mandatory. Even married women should fill in father's name only)</div>
            <div class="name-field-row">
                <span class="name-field-lbl">Last Name / Surname</span>
                <?= charBoxes($fLastName, 25) ?>
            </div>
            <div class="name-field-row">
                <span class="name-field-lbl">First Name</span>
                <?= charBoxes($fFirstName, 20) ?>
            </div>
            <div class="name-field-row">
                <span class="name-field-lbl">Middle Name</span>
                <?= charBoxes($fMiddleName, 20) ?>
            </div>
            <div style="font-size:6.5pt;font-weight:bold;margin: 3px 0 2px;">Mother's Name (optional)</div>
            <div class="name-field-row">
                <span class="name-field-lbl">Last Name / Surname</span>
                <?= charBoxes($mLastName, 25) ?>
            </div>
            <div class="name-field-row">
                <span class="name-field-lbl">First Name</span>
                <?= charBoxes($mFirstName, 20) ?>
            </div>
            <div class="name-field-row">
                <span class="name-field-lbl">Middle Name</span>
                <?= charBoxes($mMiddleName, 20) ?>
            </div>
            <div class="parent-sel-row">
                <span style="font-size:6pt;">Select the name of either father or mother which you may like to be printed on PAN card (Select one only)</span>
                <?= chk(true) ?>&nbsp;<span>Father's Name</span>
                &nbsp;&nbsp;
                <?= chk(false) ?>&nbsp;<span>Mother's Name</span>
                <span style="font-size:6pt;color:#555;">(Please tick as applicable)</span>
            </div>
        </div>
    </div>

    <!-- ── SECTION 3: DATE OF BIRTH ──────────────────────────────────── -->
    <div class="sec-row">
        <div class="sec-chk-col"><?= chk(true) ?></div>
        <div class="sec-num-col">3</div>
        <div class="sec-body">
            <div class="sec-title">Date of Birth/Incorporation/Agreement/Partnership/Trust Deed/ Formation of Body of individuals or Association of Persons</div>
            <?php
            $ts = !empty($app['dob']) ? @strtotime($app['dob']) : false;
            $dd = $ts ? date('d', $ts) : '  ';
            $mm = $ts ? date('m', $ts) : '  ';
            $yy = $ts ? date('Y', $ts) : '    ';
            ?>
            <div style="display:flex;align-items:flex-start;gap:2px;margin-top:3px;">
                <div style="display:flex;flex-direction:column;align-items:flex-start;gap:1px;">
                    <span style="font-size:5.5pt;color:#555;margin-left:1px;">Day</span>
                    <span class="cbox-row">
                        <?php foreach (str_split(str_pad($dd,2,'0',STR_PAD_LEFT)) as $c): ?>
                            <span class="cb cb-date"><?= $c ?></span>
                        <?php endforeach; ?>
                    </span>
                </div>
                <div style="display:flex;flex-direction:column;align-items:flex-start;gap:1px;margin-left:4px;">
                    <span style="font-size:5.5pt;color:#555;margin-left:1px;">Month</span>
                    <span class="cbox-row">
                        <?php foreach (str_split(str_pad($mm,2,'0',STR_PAD_LEFT)) as $c): ?>
                            <span class="cb cb-date"><?= $c ?></span>
                        <?php endforeach; ?>
                    </span>
                </div>
                <div style="display:flex;flex-direction:column;align-items:flex-start;gap:1px;margin-left:4px;">
                    <span style="font-size:5.5pt;color:#555;margin-left:1px;">Year</span>
                    <span class="cbox-row">
                        <?php foreach (str_split(str_pad($yy,4,'0',STR_PAD_LEFT)) as $c): ?>
                            <span class="cb cb-date"><?= $c ?></span>
                        <?php endforeach; ?>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- ── SECTION 4: GENDER ─────────────────────────────────────────── -->
    <div class="sec-row">
        <div class="sec-chk-col"><?= chk(true) ?></div>
        <div class="sec-num-col">4</div>
        <div class="sec-body">
            <div class="inline-row" style="margin-top:1px;">
                <span style="font-size:6.5pt;font-weight:bold;">Gender (for 'Individual' applicant only)</span>
                <?= chk($gender === 'male') ?> <b>Male</b>&nbsp;&nbsp;
                <?= chk($gender === 'female') ?> <b>Female</b>&nbsp;&nbsp;
                <?= chk(!in_array($gender, ['male','female']) && !empty($app['gender'])) ?> <b>Transgender</b>
                <span style="font-size:6pt;color:#555;">(Please tick as applicable)</span>
            </div>
        </div>
    </div>

    <!-- ── SECTION 5: PHOTO MISMATCH ─────────────────────────────────── -->
    <div class="sec-row">
        <div class="sec-chk-col"><?= chk(false) ?></div>
        <div class="sec-num-col">5</div>
        <div class="sec-body">
            <span style="font-size:6.5pt;">Photo Mismatch</span>
        </div>
    </div>

    <!-- ── SECTION 6: SIGNATURE MISMATCH ─────────────────────────────── -->
    <div class="sec-row">
        <div class="sec-chk-col"><?= chk(false) ?></div>
        <div class="sec-num-col">6</div>
        <div class="sec-body">
            <span style="font-size:6.5pt;">Signature Mismatch</span>
        </div>
    </div>

    <!-- ── SECTION 7: ADDRESS FOR COMMUNICATION ──────────────────────── -->
    <div class="sec-row">
        <div class="sec-chk-col"><?= chk(true) ?></div>
        <div class="sec-num-col">7</div>
        <div class="sec-body">
            <div style="display:flex;align-items:center;gap:8px;margin-bottom:3px;">
                <span style="font-size:6.5pt;font-weight:bold;">Address for Communication</span>
                <?= chk(true) ?> <b style="font-size:6.5pt;">Residence</b>&nbsp;&nbsp;
                <?= chk(false) ?> <b style="font-size:6.5pt;">Office</b>
                <span style="font-size:6pt;color:#555;">(Please tick as applicable)</span>
            </div>
            <table class="addr-tbl">
                <tr>
                    <td class="addr-th">Name of Office (to be filled only in case of office address)</td>
                    <td class="addr-val" colspan="3">&nbsp;</td>
                </tr>
                <tr>
                    <td class="addr-th">Flat/Room/ Door / Block No.</td>
                    <td class="addr-val">&nbsp;</td>
                    <td class="addr-th">Name of Premises/ Building/Village</td>
                    <td class="addr-val">&nbsp;</td>
                </tr>
                <tr>
                    <td class="addr-th">Road/Street/ Lane/Post Office</td>
                    <td class="addr-val" colspan="3"><?= fv('address_line1', $app) ?></td>
                </tr>
                <tr>
                    <td class="addr-th">Area / Locality / Taluka / Sub- Division</td>
                    <td class="addr-val" colspan="3"><?= fv('address_line2', $app) ?></td>
                </tr>
                <tr>
                    <td class="addr-th">Town / City / District</td>
                    <td class="addr-val"><?= fv('city', $app) ?></td>
                    <td class="addr-th">State / Union Territory</td>
                    <td class="addr-val"><?= fv('state', $app) ?></td>
                </tr>
                <tr>
                    <td class="addr-th">State / Union Territory</td>
                    <td class="addr-val"><?= fv('state', $app) ?></td>
                    <td class="addr-th">Pincode / Zip code</td>
                    <td class="addr-val"><?= charBoxes($app['pincode'] ?? '', 6) ?></td>
                </tr>
                <tr>
                    <td class="addr-th">Country Name</td>
                    <td class="addr-val" colspan="3"><?= fv('country', $app) ?: 'India' ?></td>
                </tr>
            </table>
        </div>
    </div>

    <!-- ── SECTION 8: OTHER ADDRESS ──────────────────────────────────── -->
    <div class="sec-row">
        <div class="sec-chk-col"><?= chk(false) ?></div>
        <div class="sec-num-col">8</div>
        <div class="sec-body">
            <span style="font-size:6.5pt;">If you desire to update your other address also, give required details in additional sheet.</span>
        </div>
    </div>

    <!-- ── SECTION 9: TELEPHONE & EMAIL ──────────────────────────────── -->
    <div class="sec-row">
        <div class="sec-chk-col"><?= chk(false) ?></div>
        <div class="sec-num-col">9</div>
        <div class="sec-body">
            <div style="font-size:6.5pt;font-weight:bold;margin-bottom:2px;">Telephone Number &amp; Email ID details</div>
            <?php
            $mobile = preg_replace('/\D/', '', $app['mobile'] ?? '');
            ?>
            <div class="phone-row">
                <span class="phone-lbl">Country code</span>
                <?= charBoxes('91', 3) ?>
                &nbsp;&nbsp;
                <span class="phone-lbl">Area/STD Code</span>
                <?= charBoxes('', 4) ?>
                &nbsp;&nbsp;
                <span class="phone-lbl">Telephone / Mobile number</span>
                <?= charBoxes($mobile, 10) ?>
            </div>
            <div class="phone-row">
                <span class="phone-lbl">Email ID</span>
                <?= charBoxes($app['email'] ?? '', 35) ?>
            </div>
        </div>
    </div>

    <!-- ── SECTION 10: AADHAAR ───────────────────────────────────────── -->
    <div class="sec-row">
        <div class="sec-chk-col"><?= chk(false) ?></div>
        <div class="sec-num-col">10</div>
        <div class="sec-body">
            <div style="font-size:6.5pt;font-weight:bold;margin-bottom:2px;">AADHAAR number (if allotted)</div>
            <?= aadhaarBoxes($app['aadhaar'] ?? '') ?>
            <div style="margin-top:2px;font-size:6pt;font-weight:bold;">Name as per AADHAAR letter/card</div>
            <div><?= charBoxes(mb_strtoupper($app['full_name'] ?? ''), 30) ?></div>
        </div>
    </div>

    <!-- ── SECTION 11: OTHER PAN NUMBERS ─────────────────────────────── -->
    <div class="sec-row">
        <div class="sec-chk-col"><?= chk(false) ?></div>
        <div class="sec-num-col">11</div>
        <div class="sec-body">
            <div style="font-size:6.5pt;font-weight:bold;margin-bottom:2px;">Mention other Permanent Account Numbers (PANs) inadvertently allotted to you</div>
            <div class="pan-fields-row">
                <div class="pan-field-item"><span>PAN 1</span>&nbsp;<?= charBoxes('', 10) ?></div>
                <div class="pan-field-item"><span>PAN 2</span>&nbsp;<?= charBoxes('', 10) ?></div>
                <div class="pan-field-item"><span>PAN 3</span>&nbsp;<?= charBoxes('', 10) ?></div>
                <div class="pan-field-item"><span>PAN 4</span>&nbsp;<?= charBoxes('', 10) ?></div>
            </div>
        </div>
    </div>

    <!-- ── SECTION 12: VERIFICATION ─────────────────────────────────── -->
    <div class="sec-row" style="border-bottom:none;">
        <div class="sec-chk-col"></div>
        <div class="sec-num-col">12</div>
        <div class="sec-body">
            <div style="font-size:6.5pt;font-weight:bold;margin-bottom:3px;">Verification</div>
            <div class="verif-text">
                I/We&nbsp;<u><b><?= fv('full_name', $app) ?></b></u>&nbsp;, the applicant, in the capacity of&nbsp;
                <u><b>SELF</b></u>&nbsp;
                do hereby
            </div>
            <div class="verif-text">
                declare that what is stated above is true to the best of my/our information and belief.
            </div>
            <div class="verif-text">
                I/We have enclosed&nbsp;
                <u><b>1</b></u>
                &nbsp;(number of documents) in support of proposed changes / corrections.
            </div>

            <div class="verif-bottom">
                <div class="place-date-col">
                    <div class="place-date-row">
                        <span style="font-size:7pt;min-width:30px;">Place</span>
                        <span class="place-date-val"><?= fv('city', $app) ?></span>
                    </div>
                    <div class="place-date-row">
                        <span style="font-size:5.5pt;color:#555;">D D &nbsp;&nbsp; M M &nbsp;&nbsp; Y Y Y Y</span>
                    </div>
                    <div class="place-date-row">
                        <span style="font-size:7pt;min-width:30px;">Date</span>
                        <span><?= dateBoxes($app['created_at'] ?? date('Y-m-d')) ?></span>
                    </div>
                </div>
                <div class="sig-col">
                    <span style="font-size:6pt;color:#555;">Sign here</span>
                    <div class="sig-dbox">
                        <?php if ($sigUri): ?>
                            <img src="<?= $sigUri ?>" alt="Signature">
                        <?php else: ?>
                            Sign here
                        <?php endif; ?>
                    </div>
                    <div>Signature / Left Thumb Impression of<br>Applicant (inside the box)</div>
                </div>
            </div>
        </div>
    </div>

</div><!-- /form-outer -->
</div><!-- /form-page -->
</div><!-- /page-wrap -->

<script>
// Auto-print if ?print=1 is passed in URL
if (new URLSearchParams(window.location.search).get('print') === '1') {
    window.addEventListener('load', () => setTimeout(() => window.print(), 500));
}
</script>
</body>
</html>
