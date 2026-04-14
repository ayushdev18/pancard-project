<?php
require_once '../config/database.php';

$result      = null;
$error       = '';
$searched    = false;
$ack_no      = trim($_POST['ack_no'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $ack_no !== '') {
    $searched = true;
    $conn = getDBConnection();
    $stmt = $conn->prepare("SELECT * FROM applications WHERE ack_no = ? LIMIT 1");
    $stmt->execute([$ack_no]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        $result = $row;
    } else {
        $error = 'No application found with this acknowledgment number.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Track Application | INSTANT E PAN</title>
    <meta name="description" content="Track your PAN card application status online by entering your acknowledgment number.">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">

    <style>
        *, *::before, *::after { box-sizing: border-box; }
        html {
            scrollbar-gutter: stable;
        }
        @supports not (scrollbar-gutter: stable) {
            html { overflow-y: auto; }
        }
        body { margin: 0; font-family: 'Inter', sans-serif; background: #f5fbfd; color: #1e293b; overflow-x: hidden; }

        /* ── Sticky Header ── */
        .sticky-header { position: sticky; top: 0; z-index: 1050; left: 0; right: 0; }
        .top-bar .container, .main-nav .container { max-width: 1080px; }

        .top-bar {
            background: linear-gradient(90deg, #0d223d 0%, #183556 100%); padding: 5px 0;
            font-size: .78rem; color: rgba(255,255,255,.55);
        }
        .top-bar a { color: rgba(255,255,255,.55); text-decoration: none; }
        .top-bar a:hover { color: #fff; }
        .top-bar strong { color: rgba(255,255,255,.85); }

        .main-nav {
            background: rgba(255,255,255,.93); padding: 6px 0;
            backdrop-filter: blur(8px);
            box-shadow: 0 1px 0 #e2e8f0, 0 8px 18px rgba(16,36,61,.07);
        }
        .site-logo {
            width: 60px; height: 60px;
            object-fit: contain; flex-shrink: 0;
            filter: drop-shadow(0 6px 14px rgba(15,118,110,.15));
        }
        .nav-logo-text strong { font-size: .92rem; color: #0b1f40; font-weight: 800; display: block; line-height: 1.2; }
        .nav-logo-text span { font-size: .58rem; letter-spacing: .09em; color: #7f91a8; font-weight: 600; text-transform: uppercase; }
        .main-nav .nav-link { color: #405169; font-weight: 600; font-size: .875rem; padding: 7px 13px; border-radius: 7px; transition: background .15s, color .15s; }
        .main-nav .nav-link:hover { background: #e8f8f6; color: #0f766e; }
        .nav-link-active { background: #0f766e !important; color: #fff !important; }
        .btn-get-started {
            background: #0f766e; color: #fff !important; padding: 8px 18px; border-radius: 8px;
            font-weight: 600; font-size: .875rem; text-decoration: none;
            display: inline-flex; align-items: center; gap: 5px; transition: background .2s, transform .2s;
            box-shadow: 0 8px 20px rgba(15,118,110,.28);
        }
        .btn-get-started:hover { background: #0b5f59; transform: translateY(-1px); }
        @media (max-width: 576px) {
            .site-logo { width: 46px; height: 46px; }
            .nav-logo-text strong { font-size: .85rem; }
            .nav-logo-text span { display: none; }
        }

        /* ── Hero ── */
        .track-hero {
            background: linear-gradient(132deg, #0d223d 0%, #123659 45%, #0f766e 100%);
            padding: 72px 0 80px;
            text-align: center;
            min-height: 280px;
            display: flex; align-items: center;
        }
        .track-hero h1 {
            font-size: clamp(1.8rem, 4vw, 2.6rem);
            font-weight: 800; color: #fff; margin-bottom: 10px;
        }
        .track-hero p { color: rgba(255,255,255,.65); font-size: .9rem; margin-bottom: 32px; }

        /* Search bar */
        .search-wrap {
            display: flex; gap: 0;
            max-width: 560px; margin: 0 auto;
            background: rgba(255,255,255,.14);
            border: 1.5px solid rgba(255,255,255,.24);
            border-radius: 10px; overflow: hidden;
            box-shadow: 0 12px 30px rgba(0,0,0,.18);
        }
        .search-input {
            flex: 1; background: transparent; border: none; outline: none;
            padding: 13px 18px; font-size: .88rem; color: #fff;
            font-family: 'Inter', sans-serif;
        }
        .search-input::placeholder { color: rgba(255,255,255,.45); }
        .search-btn {
            background: #0f766e; border: none; padding: 13px 24px;
            color: #fff; font-weight: 700; font-size: .88rem;
            cursor: pointer; display: flex; align-items: center; gap: 8px;
            transition: background .2s;
        }
        .search-btn:hover { background: #0b5f59; }

        /* ── Result section ── */
        .result-section { padding: 48px 0 64px; }

        /* Status badge */
        .status-badge {
            display: inline-flex; align-items: center; gap: 7px;
            border-radius: 50px; padding: 6px 16px;
            font-size: .78rem; font-weight: 700; letter-spacing: .04em; text-transform: uppercase;
        }
        .status-pending   { background: #fef3c7; color: #92400e; }
        .status-approved  { background: #dcfce7; color: #166534; }
        .status-rejected  { background: #fee2e2; color: #991b1b; }
        .status-processing{ background: #dbeafe; color: #1e40af; }
        .status-submitted { background: #f0f9ff; color: #0369a1; }

        /* Timeline steps */
        .timeline { list-style: none; padding: 0; margin: 0; position: relative; }
        .timeline::before {
            content: ''; position: absolute;
            left: 16px; top: 0; bottom: 0;
            width: 2px; background: #e2e8f0;
        }
        .tl-item { display: flex; gap: 16px; margin-bottom: 22px; position: relative; }
        .tl-dot {
            width: 32px; height: 32px; border-radius: 50%; flex-shrink: 0;
            display: flex; align-items: center; justify-content: center;
            background: #e2e8f0; z-index: 1;
            font-size: .72rem; font-weight: 700;
        }
        .tl-dot.active   { background: #1a56db; color: #fff; }
        .tl-dot.done     { background: #22c55e; color: #fff; }
        .tl-dot.rejected { background: #ef4444; color: #fff; }
        .tl-content p    { font-size: .78rem; color: #64748b; margin: 2px 0 0; }
        .tl-content h6   { font-size: .85rem; font-weight: 700; color: #0b1f40; margin: 0; line-height: 1.6; }

        /* Detail rows */
        .detail-row { display: flex; gap: 10px; padding: 10px 0; border-bottom: 1px solid #f1f5f9; font-size: .82rem; }
        .detail-label { color: #64748b; min-width: 160px; }
        .detail-val   { color: #0b1f40; font-weight: 600; }

        /* Info card */
        .info-card {
            background: #fff; border-radius: 14px;
            border: 1px solid #dde5f0; padding: 1.5rem;
        }
        .info-card h5 { font-size: .95rem; font-weight: 700; color: #0b1f40; margin-bottom: 1rem; }

        /* Empty state */
        .empty-state { text-align: center; padding: 48px 24px; }
        .empty-icon  {
            width: 70px; height: 70px; border-radius: 50%;
            background: #eff6ff; display: flex; align-items: center; justify-content: center;
            margin: 0 auto 16px;
        }
        .empty-icon i { color: #1a56db; font-size: 1.8rem; }

        /* ── Mini footer ── */
        .mini-footer {
            background: #0d1f3c; padding: 16px 0;
            text-align: center; font-size: .76rem; color: rgba(255,255,255,.35);
        }
    </style>
</head>
<body>

<!-- ══ STICKY HEADER ══ -->
<div class="sticky-header">
    <div class="top-bar">
        <div class="container d-flex justify-content-between">
            <span><i class="fa-solid fa-phone me-2" style="color:#f97316;font-size:.7rem;"></i>Helpline: <strong>7400408812</strong></span>
            <a href="login.php"><i class="fa-solid fa-user-lock me-1"></i>Login</a>
        </div>
    </div>
    <nav class="main-nav navbar navbar-expand-lg">
        <div class="container d-flex align-items-center justify-content-between gap-3">
            <a href="index.php" class="d-flex align-items-center gap-2 text-decoration-none">
                <img src="assets/img/mojssam-logo.svg" alt="INSTANT E PAN" class="site-logo">
                <div class="nav-logo-text">
                    <strong>INSTANT E PAN</strong>
                    <span>PAN Card Services</span>
                </div>
            </a>
            <button class="navbar-toggler border-0 d-lg-none" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
                <i class="fa-solid fa-bars" style="color:#475569;"></i>
            </button>
            <div class="collapse navbar-collapse d-lg-flex justify-content-end align-items-center gap-1" id="mainNav">
                <a href="index.php"     class="nav-link">Home</a>
                <a href="apply.php"     class="nav-link">Apply Now</a>
                <a href="track.php"     class="nav-link nav-link-active">Track Application</a>
                <a href="index.php#contact" class="nav-link">Contact</a>
                <a href="apply.php" class="btn-get-started ms-lg-2 mt-2 mt-lg-0">
                    Get Started <i class="fa-solid fa-chevron-right" style="font-size:.65rem;"></i>
                </a>
            </div>
        </div>
    </nav>
</div>


<!-- ══ HERO ══ -->
<section class="track-hero">
    <div class="container w-100">
        <h1>Track Your Application</h1>
        <p>Enter your application number to check the current status</p>
        <form method="POST" action="track.php">
            <div class="search-wrap">
                <input class="search-input" type="text" name="ack_no"
                       placeholder="Enter Application Number (e.g., PAN12345678)"
                       value="<?= htmlspecialchars($ack_no) ?>" required>
                <button class="search-btn" type="submit">
                    <i class="fa-solid fa-magnifying-glass"></i> Track
                </button>
            </div>
        </form>
    </div>
</section>


<!-- ══ RESULT / EMPTY STATE ══ -->
<section class="result-section">
    <div class="container">
        <?php if (!$searched): ?>
        <!-- Initial empty state with helpful tips -->
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="info-card text-center py-5">
                    <div class="empty-icon mx-auto"><i class="fa-solid fa-satellite-dish"></i></div>
                    <h5 style="font-size:1.1rem;color:#0b1f40;margin-bottom:8px;">Enter Your Acknowledgment Number</h5>
                    <p style="font-size:.84rem;color:#64748b;max-width:400px;margin:0 auto 28px;">Your acknowledgment number was sent to your registered mobile/email when you applied. It looks like <strong>PAN-YYYYMMDD-XXXXXX</strong>.</p>
                    <div class="row g-3 text-start mt-1">
                        <?php foreach ([
                            ['fa-clock',         'Real-time Updates',  'Status is updated as soon as your application progresses.'],
                            ['fa-bell',          'Instant Alerts',     'You receive SMS/email alerts at each stage automatically.'],
                            ['fa-headset',       'Need Help?',         'Call 7400408812 (Mon–Sat, 9 AM–7 PM) for assistance.'],
                        ] as [$ico, $t, $d]): ?>
                        <div class="col-md-4">
                            <div style="display:flex;gap:10px;">
                                <div style="width:38px;height:38px;background:#eff6ff;border-radius:9px;flex-shrink:0;display:flex;align-items:center;justify-content:center;margin-top:2px;">
                                    <i class="fa-solid <?= $ico ?>" style="color:#1a56db;font-size:.85rem;"></i>
                                </div>
                                <div>
                                    <div style="font-size:.82rem;font-weight:700;color:#0b1f40;margin-bottom:2px;"><?= $t ?></div>
                                    <div style="font-size:.76rem;color:#64748b;line-height:1.5;"><?= $d ?></div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <?php elseif ($error): ?>
        <!-- Not found -->
        <div class="row justify-content-center">
            <div class="col-lg-7">
                <div class="info-card text-center py-5">
                    <div class="empty-icon mx-auto" style="background:#fee2e2;">
                        <i class="fa-solid fa-circle-xmark" style="color:#ef4444;font-size:1.8rem;"></i>
                    </div>
                    <h5 style="color:#0b1f40;margin-bottom:8px;">Application Not Found</h5>
                    <p style="font-size:.84rem;color:#64748b;max-width:400px;margin:0 auto 20px;">
                        No record found for <strong><?= htmlspecialchars($ack_no) ?></strong>.<br>
                        Please check the number and try again.
                    </p>
                    <div style="background:#fef3c7;border:1px solid #fcd34d;border-radius:9px;padding:10px 16px;font-size:.78rem;color:#92400e;display:inline-block;">
                        <i class="fa-solid fa-circle-info me-2"></i>
                        If you just applied, your record may take a few minutes to appear.
                    </div>
                </div>
            </div>
        </div>

        <?php else: ?>
        <!-- Application found -->
        <?php
            $statusMap = [
                'pending'    => ['label' => 'Pending Review',  'class' => 'status-pending',    'icon' => 'fa-clock'],
                'submitted'  => ['label' => 'Submitted',       'class' => 'status-submitted',   'icon' => 'fa-paper-plane'],
                'processing' => ['label' => 'Under Processing','class' => 'status-processing',  'icon' => 'fa-spinner'],
                'approved'   => ['label' => 'Approved',        'class' => 'status-approved',    'icon' => 'fa-circle-check'],
                'rejected'   => ['label' => 'Rejected',        'class' => 'status-rejected',    'icon' => 'fa-circle-xmark'],
            ];
            $st = strtolower($result['status'] ?? 'pending');
            $sm = $statusMap[$st] ?? $statusMap['pending'];

            $steps = [
                ['submitted',  'Application Submitted',   'Your application has been received.'],
                ['processing', 'Under Review',            'Our team is verifying your documents.'],
                ['approved',   'Approved',                'Your PAN card has been approved.'],
            ];
            $order = ['submitted'=>0,'processing'=>1,'approved'=>2,'rejected'=>1];
            $curOrder = $order[$st] ?? 0;
        ?>
        <div class="row g-4">

            <!-- Left: Application Details -->
            <div class="col-lg-7">
                <div class="info-card mb-4">
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-3">
                        <div>
                            <h5 style="margin-bottom:3px;">Application Details</h5>
                            <span style="font-size:.76rem;color:#64748b;">Ack No: <strong><?= htmlspecialchars($result['ack_no']) ?></strong></span>
                        </div>
                        <span class="status-badge <?= $sm['class'] ?>">
                            <i class="fa-solid <?= $sm['icon'] ?>"></i> <?= $sm['label'] ?>
                        </span>
                    </div>

                    <?php
                    $fields = [
                        ['Applicant Name', $result['full_name'] ?? '—'],
                        ['Service Type',   ucwords(str_replace('_',' ', $result['service_type'] ?? '—'))],
                        ['Date of Birth',  $result['dob'] ?? '—'],
                        ['Mobile Number',  $result['mobile'] ?? '—'],
                        ['Applied On',     date('d M Y', strtotime($result['created_at'] ?? 'now'))],
                        ['Last Updated',   date('d M Y, h:i A', strtotime($result['updated_at'] ?? $result['created_at'] ?? 'now'))],
                    ];
                    foreach ($fields as [$lbl, $val]): ?>
                    <div class="detail-row">
                        <span class="detail-label"><?= $lbl ?></span>
                        <span class="detail-val"><?= htmlspecialchars($val) ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>

                <?php if (!empty($result['admin_remarks'])): ?>
                <div style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:10px;padding:12px 16px;font-size:.82rem;color:#1e40af;">
                    <i class="fa-solid fa-circle-info me-2"></i>
                    <strong>Admin Note:</strong> <?= htmlspecialchars($result['admin_remarks']) ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- Right: Timeline -->
            <div class="col-lg-5">
                <div class="info-card">
                    <h5>Application Progress</h5>
                    <ul class="timeline">
                        <?php if ($st === 'rejected'): ?>
                        <li class="tl-item">
                            <div class="tl-dot done"><i class="fa-solid fa-check" style="font-size:.6rem;"></i></div>
                            <div class="tl-content"><h6>Application Submitted</h6><p>Received successfully</p></div>
                        </li>
                        <li class="tl-item">
                            <div class="tl-dot rejected"><i class="fa-solid fa-xmark" style="font-size:.6rem;"></i></div>
                            <div class="tl-content"><h6>Application Rejected</h6><p>Please contact support</p></div>
                        </li>
                        <?php else: foreach ($steps as $i => [$key, $title, $desc]):
                            $isDone   = $order[$st] > $i;
                            $isActive = $order[$st] === $i;
                        ?>
                        <li class="tl-item">
                            <div class="tl-dot <?= $isDone ? 'done' : ($isActive ? 'active' : '') ?>">
                                <?php if ($isDone): ?><i class="fa-solid fa-check" style="font-size:.6rem;"></i>
                                <?php elseif ($isActive): ?><i class="fa-solid fa-circle" style="font-size:.4rem;"></i>
                                <?php else: ?><span style="font-size:.65rem;color:#94a3b8;"><?= $i+1 ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="tl-content">
                                <h6><?= $title ?></h6>
                                <p><?= $isDone || $isActive ? $desc : 'Waiting...' ?></p>
                            </div>
                        </li>
                        <?php endforeach; endif; ?>
                    </ul>

                    <div class="mt-3 pt-3" style="border-top:1px solid #f1f5f9;font-size:.76rem;color:#64748b;">
                        <i class="fa-solid fa-shield-halved me-1" style="color:#22c55e;"></i>
                        Information is securely handled.
                    </div>
                </div>

                <div class="mt-3 p-3" style="background:#fff;border-radius:12px;border:1px solid #dde5f0;">
                    <div style="font-size:.8rem;font-weight:700;color:#0b1f40;margin-bottom:6px;">Need Help?</div>
                    <div style="font-size:.76rem;color:#64748b;">Call <a href="tel:7400408812" style="color:#1a56db;font-weight:600;">7400408812</a> · Mon–Sat, 9 AM–7 PM IST</div>
                </div>
            </div>

        </div>
        <?php endif; ?>
    </div>
</section>


<!-- ══ MINI FOOTER ══ -->
<div class="mini-footer">
    &copy; 2025 PAN Card Services &bull;
    <a href="index.php" style="color:rgba(255,255,255,.4);text-decoration:none;margin:0 8px;">Home</a>
    <a href="apply.php" style="color:rgba(255,255,255,.4);text-decoration:none;margin:0 8px;">Apply Now</a>
    <a href="login.php" style="color:rgba(255,255,255,.4);text-decoration:none;margin:0 8px;">Admin</a>
</div>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
