<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PAN Card Services</title>
    <meta name="description" content="India's trusted platform for PAN card services. Apply for a new PAN card, make corrections, request reprints, and track your application online.">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">

    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body { margin: 0; font-family: 'Inter', sans-serif; background: #f8fafc; color: #1e293b; }

        /* ── Variables ── */
        :root {
            --navy:   #0b1f40;
            --navy2:  #102952;
            --orange: #f97316;
            --blue:   #1a56db;
            --blue-hover: #1e40af;
            --text:   #1e293b;
            --muted:  #64748b;
            --border: #dde5f0;
        }

        /* ══════════════════════════════════════
           TOP HELPLINE BAR
        ══════════════════════════════════════ */
        .top-bar {
            background: #0a1830;
            padding: 7px 0;
            font-size: .78rem;
            color: rgba(255,255,255,.55);
        }
        .top-bar a { color: rgba(255,255,255,.55); text-decoration: none; transition: color .2s; }
        .top-bar a:hover { color: #fff; }
        .top-bar strong { color: rgba(255,255,255,.85); }

        /* ══════════════════════════════════════
           STICKY HEADER WRAPPER
        ══════════════════════════════════════ */
        .sticky-header { position: sticky; top: 0; z-index: 1050; }

        /* ══════════════════════════════════════
           NAVBAR
        ══════════════════════════════════════ */
        .main-nav {
            background: #fff;
            padding: 10px 0;
            box-shadow: 0 1px 0 #e2e8f0, 0 2px 12px rgba(0,0,0,.06);
        }
        .nav-logo-icon {
            width: 38px; height: 38px;
            background: linear-gradient(135deg, var(--orange) 0%, #f59e0b 100%);
            border-radius: 9px;
            display: flex; align-items: center; justify-content: center; flex-shrink: 0;
        }
        .nav-logo-icon i { color: #fff; font-size: 1rem; }
        .nav-logo-text strong { font-size: .92rem; color: var(--navy); font-weight: 700; display: block; line-height: 1.2; }
        .nav-logo-text span { font-size: .58rem; letter-spacing: .09em; color: #94a3b8; font-weight: 500; }
        .main-nav .nav-link { color: #475569; font-weight: 500; font-size: .875rem; padding: 7px 13px; border-radius: 7px; transition: background .15s, color .15s; }
        .main-nav .nav-link:hover { background: #eff6ff; color: var(--blue); }
        .nav-link-active { background: var(--blue) !important; color: #fff !important; }
        .btn-get-started {
            background: var(--blue); color: #fff !important;
            padding: 8px 18px; border-radius: 8px; font-weight: 600;
            font-size: .875rem; text-decoration: none;
            display: inline-flex; align-items: center; gap: 5px;
            transition: background .2s; white-space: nowrap;
        }
        .btn-get-started:hover { background: var(--blue-hover); }

        /* ══════════════════════════════════════
           HERO
        ══════════════════════════════════════ */
        .hero {
            background: linear-gradient(140deg, #071630 0%, #0d2347 45%, #112e60 100%);
            padding: 64px 0 0;
            position: relative; overflow: hidden;
        }
        .hero::after {
            content: '';
            position: absolute; top: -120px; right: -100px;
            width: 500px; height: 500px;
            background: radial-gradient(circle, rgba(26,86,219,.15) 0%, transparent 65%);
            pointer-events: none;
        }
        .hero-badge {
            display: inline-flex; align-items: center; gap: 8px;
            background: rgba(255,255,255,.07);
            border: 1px solid rgba(255,255,255,.13);
            border-radius: 50px; padding: 5px 14px;
            font-size: .78rem; font-weight: 500; color: rgba(255,255,255,.8);
            margin-bottom: 20px;
        }
        .hero-badge .dot { width: 7px; height: 7px; background: #22c55e; border-radius: 50%; flex-shrink: 0; }
        .hero h1 {
            font-size: clamp(2rem, 5.5vw, 3.1rem);
            font-weight: 800; color: #fff; line-height: 1.12; margin-bottom: 18px;
        }
        .hero h1 .accent { color: var(--orange); }
        .hero .sub {
            color: rgba(255,255,255,.68); font-size: .95rem;
            line-height: 1.75; max-width: 500px; margin-bottom: 22px;
        }
        .trust-chips { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 30px; }
        .trust-chip {
            display: inline-flex; align-items: center; gap: 6px;
            background: rgba(255,255,255,.06); border: 1px solid rgba(255,255,255,.11);
            border-radius: 50px; padding: 4px 12px;
            font-size: .72rem; font-weight: 500; color: rgba(255,255,255,.7);
        }
        .trust-chip .dot { width: 6px; height: 6px; background: #22c55e; border-radius: 50%; }
        .btn-primary-hero {
            display: inline-flex; align-items: center; gap: 8px;
            background: var(--blue); color: #fff !important; text-decoration: none;
            padding: 13px 26px; border-radius: 9px;
            font-weight: 700; font-size: .92rem;
            transition: background .2s, transform .15s;
        }
        .btn-primary-hero:hover { background: var(--blue-hover); transform: translateX(2px); }
        .btn-outline-hero {
            display: inline-flex; align-items: center; gap: 8px;
            background: transparent; color: #fff !important; text-decoration: none;
            padding: 12px 24px; border-radius: 9px;
            border: 1.5px solid rgba(255,255,255,.3);
            font-weight: 700; font-size: .92rem;
            transition: border-color .2s, background .2s;
        }
        .btn-outline-hero:hover { border-color: rgba(255,255,255,.7); background: rgba(255,255,255,.05); }

        /* Stats bar */
        .stats-bar { background: rgba(255,255,255,.05); border-top: 1px solid rgba(255,255,255,.09); margin-top: 56px; padding: 20px 0; }
        .stat-item { text-align: center; }
        .stat-icon { width: 32px; height: 32px; background: rgba(255,255,255,.07); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 5px; }
        .stat-icon i { color: rgba(255,255,255,.55); font-size: .78rem; }
        .stat-num { font-size: 1.35rem; font-weight: 800; color: #fff; line-height: 1; }
        .stat-lbl { font-size: .7rem; color: rgba(255,255,255,.45); margin-top: 3px; }
        .stat-div { width: 1px; background: rgba(255,255,255,.09); }

        /* ══════════════════════════════════════
           TRUST BADGES STRIP
        ══════════════════════════════════════ */
        .trust-strip { background: #fff; border-bottom: 1px solid #e9eff8; padding: 14px 0; }
        .trust-strip-item { display: flex; align-items: center; gap: 8px; color: #475569; font-size: .8rem; font-weight: 500; }
        .trust-strip-item i { color: var(--blue); font-size: .9rem; }

        /* ══════════════════════════════════════
           SERVICES SECTION
        ══════════════════════════════════════ */
        .services-section { padding: 64px 0; background: #f1f5fa; }

        /* Featured Primary Cards */
        .svc-featured-card {
            background: #fff;
            border-radius: 16px;
            border: 2px solid #dde5f0;
            padding: 2rem 1.6rem 1.6rem;
            height: 100%;
            text-align: center;
            transition: box-shadow .25s, transform .25s, border-color .25s;
            position: relative;
            overflow: hidden;
        }
        .svc-featured-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 4px;
            background: var(--gradient);
        }
        .svc-featured-card:hover { box-shadow: 0 12px 36px rgba(26,86,219,.15); transform: translateY(-4px); border-color: #93c5fd; }
        .svc-featured-emoji { font-size: 3.5rem; line-height: 1; margin-bottom: 14px; display: block; filter: drop-shadow(0 3px 8px rgba(0,0,0,.12)); }
        .svc-featured-card h4 { font-size: 1rem; font-weight: 800; color: var(--navy); margin-bottom: 6px; }
        .svc-featured-card p { font-size: .8rem; color: var(--muted); line-height: 1.6; margin-bottom: 16px; }
        .btn-svc-featured {
            display: inline-flex; align-items: center; gap: 7px;
            background: var(--blue); color: #fff !important;
            text-decoration: none; padding: 10px 28px;
            border-radius: 9px; font-size: .83rem; font-weight: 700;
            letter-spacing: .02em; transition: background .2s, transform .15s;
        }
        .btn-svc-featured:hover { background: var(--blue-hover); transform: translateY(-1px); }
        .svc-badge {
            position: absolute; top: 14px; right: 14px;
            background: #eff6ff; color: #1a56db;
            font-size: .62rem; font-weight: 800;
            padding: 3px 9px; border-radius: 20px;
            letter-spacing: .04em; text-transform: uppercase;
        }

        /* Section divider label */
        .svc-divider-label {
            display: flex; align-items: center; gap: 14px;
            margin: 36px 0 22px;
        }
        .svc-divider-label::before, .svc-divider-label::after {
            content: ''; flex: 1;
            border-top: 1.5px dashed #c7d5ea;
        }
        .svc-divider-label span {
            font-size: .72rem; font-weight: 700;
            color: #94a3b8; letter-spacing: .08em;
            text-transform: uppercase; white-space: nowrap;
        }

        /* Other Services small cards */
        .service-card {
            background: #fff; border-radius: 14px;
            padding: 1.4rem 1rem 1.1rem;
            border: 1px solid #dde5f0;
            height: 100%;
            text-align: center;
            transition: box-shadow .22s, transform .22s;
        }
        .service-card:hover { box-shadow: 0 8px 28px rgba(26,86,219,.10); transform: translateY(-3px); }
        .svc-emoji { font-size: 2.5rem; line-height: 1; margin-bottom: 8px; display: block; filter: drop-shadow(0 2px 5px rgba(0,0,0,.08)); }
        .svc-icon-wrap { width: 42px; height: 42px; background: #eff6ff; border-radius: 10px; display: flex; align-items: center; justify-content: center; margin: 0 auto 10px; }
        .svc-icon-wrap i { color: var(--blue); font-size: 1.1rem; }
        .service-card h5 { font-size: .84rem; font-weight: 700; color: var(--navy); margin-bottom: 4px; }
        .service-card p { font-size: .73rem; color: var(--muted); line-height: 1.55; margin-bottom: 10px; }
        .btn-svc-wrap { display: block; background: #22c55e; color: #fff !important; text-decoration: none; padding: 7px 0; border-radius: 8px; font-size: .75rem; font-weight: 700; letter-spacing: .02em; transition: background .2s; }
        .btn-svc-wrap:hover { background: #16a34a; }
        .btn-svc { font-size: .76rem; font-weight: 600; color: var(--blue); text-decoration: none; display: inline-flex; align-items: center; gap: 4px; }
        .btn-svc:hover { color: var(--blue-hover); }

        /* ══════════════════════════════════════
           HOW IT WORKS — 5 STEPS
        ══════════════════════════════════════ */
        .how-section { padding: 64px 0; background: #fff; }
        .step-box {
            background: #fff; border-radius: 14px;
            border: 1.5px solid #dde5f0;
            padding: 1.4rem 1rem;
            text-align: center; height: 100%;
            box-shadow: 0 2px 10px rgba(0,0,0,.04);
            position: relative;
            transition: box-shadow .2s, transform .2s;
        }
        .step-box:hover { box-shadow: 0 6px 22px rgba(26,86,219,.1); transform: translateY(-2px); }
        .step-num-badge {
            position: absolute; top: -10px; left: 50%; transform: translateX(-50%);
            background: var(--blue); color: #fff;
            width: 24px; height: 24px; border-radius: 50%;
            font-size: .62rem; font-weight: 800;
            display: flex; align-items: center; justify-content: center;
            box-shadow: 0 2px 8px rgba(26,86,219,.35);
        }
        .step-icon-sq {
            width: 60px; height: 60px;
            background: #eff6ff; border-radius: 14px;
            display: flex; align-items: center; justify-content: center;
            margin: 10px auto 12px;
        }
        .step-icon-sq i { color: var(--blue); font-size: 1.4rem; }
        .step-connector {
            position: absolute; top: 35%; right: -18px;
            border-top: 2px dashed #c7d5ea; width: 36px; z-index: 2;
        }
        .step-box h6 { font-size: .85rem; font-weight: 700; color: var(--navy); margin-bottom: 5px; }
        .step-box p { font-size: .75rem; color: var(--muted); line-height: 1.55; margin: 0; }

        /* ══════════════════════════════════════
           WHY CHOOSE US
        ══════════════════════════════════════ */
        .why-section { padding: 64px 0; background: #f1f5fa; }
        .why-card {
            background: #fff; border-radius: 14px;
            border: 1px solid #dde5f0;
            padding: 1.5rem 1.2rem; height: 100%;
            transition: box-shadow .2s, transform .2s;
        }
        .why-card:hover { box-shadow: 0 6px 22px rgba(26,86,219,.1); transform: translateY(-2px); }
        .why-icon {
            width: 46px; height: 46px;
            background: #eff6ff; border-radius: 12px;
            display: flex; align-items: center; justify-content: center; margin-bottom: 12px;
        }
        .why-icon i { color: var(--blue); font-size: 1.2rem; }
        .why-card h5 { font-size: .9rem; font-weight: 700; color: var(--navy); margin-bottom: 6px; }
        .why-card p { font-size: .78rem; color: var(--muted); line-height: 1.6; margin: 0; }

        /* ══════════════════════════════════════
           TESTIMONIALS
        ══════════════════════════════════════ */
        .testimonials-section { padding: 64px 0; background: var(--navy); }
        .testi-card {
            background: rgba(255,255,255,.05);
            border: 1px solid rgba(255,255,255,.1);
            border-radius: 14px; padding: 1.4rem;
        }
        .testi-stars { color: #f59e0b; font-size: .8rem; margin-bottom: 8px; }
        .testi-text { color: rgba(255,255,255,.78); font-size: .82rem; line-height: 1.65; margin-bottom: 14px; font-style: italic; }
        .testi-author { display: flex; align-items: center; gap: 10px; }
        .testi-avatar {
            width: 36px; height: 36px; border-radius: 50%;
            background: var(--blue); display: flex; align-items: center;
            justify-content: center; font-weight: 700; font-size: .85rem; color: #fff;
            flex-shrink: 0;
        }
        .testi-name { font-size: .82rem; font-weight: 600; color: #fff; }
        .testi-loc  { font-size: .7rem; color: rgba(255,255,255,.45); }

        /* ══════════════════════════════════════
           FAQ
        ══════════════════════════════════════ */
        .faq-section { padding: 64px 0; background: #f1f5fa; }
        .faq-item {
            background: #fff; border: 1px solid #dde5f0;
            border-radius: 12px; margin-bottom: 10px; overflow: hidden;
        }
        .faq-q {
            display: flex; justify-content: space-between; align-items: center;
            padding: 14px 18px; cursor: pointer;
            font-size: .88rem; font-weight: 600; color: var(--navy);
            user-select: none;
        }
        .faq-q .faq-icon { color: var(--blue); font-size: .8rem; transition: transform .25s; }
        .faq-a { padding: 0 18px 14px; font-size: .82rem; color: var(--muted); line-height: 1.65; display: none; }

        /* ══════════════════════════════════════
           SECTION LABELS
        ══════════════════════════════════════ */
        .sec-pill {
            display: inline-block;
            background: #eff6ff; border: 1px solid #bfdbfe;
            border-radius: 50px; padding: 4px 14px;
            font-size: .7rem; font-weight: 700; color: var(--blue);
            letter-spacing: .05em; text-transform: uppercase; margin-bottom: 10px;
        }
        .sec-title { font-size: 1.6rem; font-weight: 800; color: var(--navy); margin-bottom: 6px; }
        .sec-sub { font-size: .88rem; color: var(--muted); }

        /* ══════════════════════════════════════
           PRICING / FEES SECTION
        ══════════════════════════════════════ */
        .fees-section { padding: 64px 0; background: #fff; }
        .fees-table-wrap {
            background: #fff;
            border-radius: 14px;
            border: 1px solid #dde5f0;
            overflow: hidden;
            box-shadow: 0 2px 16px rgba(26,86,219,.07);
            max-width: 680px;
            margin: 0 auto;
        }
        .fees-table-head {
            display: flex;
            background: #1a56db;
            color: #fff;
            font-size: .75rem;
            font-weight: 700;
            letter-spacing: .06em;
            text-transform: uppercase;
            padding: 12px 20px;
        }
        .fees-table-head .col-app { flex: 1; }
        .fees-table-head .col-price { width: 140px; text-align: right; }
        .fees-row {
            display: flex;
            align-items: center;
            padding: 15px 20px;
            border-bottom: 1px solid #edf2fb;
            transition: background .15s;
        }
        .fees-row:last-child { border-bottom: none; }
        .fees-row:hover { background: #f5f8ff; }
        .fees-row .col-app {
            flex: 1;
            font-size: .85rem;
            color: #1a56db;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .fees-row .col-app i { font-size: .78rem; color: #94a3b8; }
        .fees-row .col-price {
            width: 140px;
            text-align: right;
            font-size: .88rem;
            font-weight: 700;
            color: #0b1f40;
        }
        .fees-note {
            max-width: 680px;
            margin: 14px auto 0;
            background: #fffbeb;
            border: 1px solid #fde68a;
            border-radius: 9px;
            padding: 10px 16px;
            font-size: .78rem;
            color: #92400e;
            display: flex;
            align-items: flex-start;
            gap: 8px;
        }
        .fees-note i { color: #f59e0b; flex-shrink: 0; margin-top: 2px; }

        /* ══════════════════════════════════════
           FOOTER
        ══════════════════════════════════════ */
        .footer-main { background: #0d1f3c; padding: 52px 0 0; }
        .footer-hl { letter-spacing: .09em; font-size: .68rem; font-weight: 700; color: rgba(255,255,255,.4); text-transform: uppercase; margin-bottom: 14px; display: block; }
        .footer-link { color: rgba(255,255,255,.62); font-size: .8rem; text-decoration: none; display: block; margin-bottom: 7px; transition: color .2s; }
        .footer-link:hover { color: #fff; }
        .footer-contact-row { display: flex; align-items: flex-start; gap: 10px; margin-bottom: 12px; }
        .footer-contact-icon { width: 28px; height: 28px; background: rgba(26,86,219,.25); border-radius: 7px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; margin-top: 1px; }
        .footer-contact-icon i { color: #60a5fa; font-size: .7rem; }
        .footer-contact-text { font-size: .8rem; color: rgba(255,255,255,.7); line-height: 1.5; }
        .footer-bottom { border-top: 1px solid rgba(255,255,255,.07); margin-top: 36px; padding: 14px 0; }
    </style>
</head>
<body>

<!-- ══════════════════════════════════════
     STICKY HEADER (Top bar + Navbar)
══════════════════════════════════════ -->
<div class="sticky-header">

    <!-- Top Helpline Bar -->
    <div class="top-bar">
        <div class="container d-flex justify-content-between align-items-center">
            <span><i class="fa-solid fa-phone me-2" style="color:var(--orange);font-size:.7rem;"></i>Helpline: <strong>7400408812</strong></span>
            <a href="login.php"><i class="fa-solid fa-user-lock me-1"></i>Login</a>
        </div>
    </div>

    <!-- Main Navbar -->
    <nav class="main-nav navbar navbar-expand-lg">
        <div class="container d-flex align-items-center justify-content-between gap-3">
            <a href="index.php" class="d-flex align-items-center gap-2 text-decoration-none flex-shrink-0">
                <div class="nav-logo-icon"><i class="fa-solid fa-id-card"></i></div>
                <div class="nav-logo-text">
                    <strong>INSTANT E PAN</strong>
                    <span>QUICK &bull; SECURE &bull; RELIABLE</span>
                </div>
            </a>
            <button class="navbar-toggler border-0 d-lg-none" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
                <i class="fa-solid fa-bars" style="color:#475569;"></i>
            </button>
            <div class="collapse navbar-collapse d-lg-flex justify-content-end align-items-center gap-1" id="mainNav">
                <a href="index.php"    class="nav-link nav-link-active">Home</a>
                <a href="apply.php"    class="nav-link">Apply Now</a>
                <a href="track.php"    class="nav-link">Track Application</a>
                <a href="#fees"        class="nav-link">Fees</a>
                <a href="#contact"     class="nav-link">Contact</a>
                <a href="apply.php" class="btn-get-started ms-lg-2 mt-2 mt-lg-0">
                    Get Started <i class="fa-solid fa-chevron-right" style="font-size:.65rem;"></i>
                </a>
            </div>
        </div>
    </nav>

</div><!-- /sticky-header -->


<!-- ══════════════════════════════════════
     HERO SECTION
══════════════════════════════════════ -->
<section class="hero">
    <div class="container">
        <div class="row align-items-end">
            <div class="col-lg-7 col-xl-6">
                <div class="hero-badge">
                    <span class="dot"></span> Trusted by 15,000+ users across India
                </div>
                <h1>Your PAN Card,<br><span class="accent">Made Simple</span></h1>
                <p class="sub">Apply for a new PAN card, correct details, get reprints, or check your application status — all online with government-compliant processing and expert support.</p>
                <div class="trust-chips">
                    <span class="trust-chip"><span class="dot"></span> Government Compliant</span>
                    <span class="trust-chip"><span class="dot"></span> NSDL / UTIITSL Channel</span>
                </div>
                <div class="d-flex flex-wrap gap-3 mb-2">
                    <a href="apply.php" class="btn-primary-hero">
                        Apply for PAN Card <i class="fa-solid fa-arrow-right"></i>
                    </a>
                    <a href="track.php" class="btn-outline-hero">
                        Check Application Status
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Stats Bar -->
    <div class="stats-bar">
        <div class="container">
            <div class="d-flex justify-content-around flex-wrap gap-3">
                <div class="stat-item">
                    <div class="stat-icon"><i class="fa-solid fa-chart-line"></i></div>
                    <div class="stat-num">15,000+</div>
                    <div class="stat-lbl">Applications Processed</div>
                </div>
                <div class="stat-div d-none d-md-block"></div>
                <div class="stat-item">
                    <div class="stat-icon"><i class="fa-regular fa-clock"></i></div>
                    <div class="stat-num">24 hrs</div>
                    <div class="stat-lbl">Avg. Processing Time</div>
                </div>
                <div class="stat-div d-none d-md-block"></div>
                <div class="stat-item">
                    <div class="stat-icon"><i class="fa-regular fa-star"></i></div>
                    <div class="stat-num">4.8/5</div>
                    <div class="stat-lbl">Customer Satisfaction</div>
                </div>
                <div class="stat-div d-none d-md-block"></div>
                <div class="stat-item">
                    <div class="stat-icon"><i class="fa-solid fa-shield-halved"></i></div>
                    <div class="stat-num">99.9%</div>
                    <div class="stat-lbl">Success Rate</div>
                </div>
            </div>
        </div>
    </div>
</section>


<!-- ══════════════════════════════════════
     TRUST BADGE STRIP
══════════════════════════════════════ -->
<div class="trust-strip">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-center justify-content-md-between gap-3">
            <div class="trust-strip-item"><i class="fa-solid fa-lock"></i> SSL Secured & AES-256 Encrypted</div>
            <div class="trust-strip-item"><i class="fa-solid fa-building-columns"></i> Government Authorised</div>
            <div class="trust-strip-item"><i class="fa-solid fa-headset"></i> Expert Support Available</div>
            <div class="trust-strip-item"><i class="fa-solid fa-clock-rotate-left"></i> Real-time Application Tracking</div>
            <div class="trust-strip-item"><i class="fa-solid fa-file-shield"></i> 100% Data Privacy</div>
        </div>
    </div>
</div>


<!-- ══════════════════════════════════════
     SERVICES SECTION
══════════════════════════════════════ -->
<section id="services" class="services-section">
    <div class="container">
        <div class="text-center mb-5">
            <span class="sec-pill">What We Offer</span>
            <h2 class="sec-title">Our PAN Card Services</h2>
            <p class="sec-sub">Choose the PAN card service that best fits your needs</p>
        </div>

        <!-- ── FEATURED: Apply New + PAN Correction ── -->
        <div class="row g-4 justify-content-center mb-2">

            <!-- Apply New PAN Card -->
            <div class="col-sm-10 col-md-6 col-lg-5">
                <div class="svc-featured-card">
                    <span class="svc-badge">Most Popular</span>
                    <span class="svc-featured-emoji">🪪</span>
                    <h4>Apply New PAN Card</h4>
                    <p>First-time PAN card application for Indian citizens, HUF, companies, and NRIs who don't have one yet.</p>
                    <a href="new-pan-application.php" class="btn-svc-featured">
                        <i class="fa-solid fa-file-circle-plus"></i> Apply Now
                    </a>
                </div>
            </div>

            <!-- PAN Correction -->
            <div class="col-sm-10 col-md-6 col-lg-5">
                <div class="svc-featured-card">
                    <span class="svc-badge" style="background:#f5f3ff;color:#7c3aed;">Update / Correct</span>
                    <span class="svc-featured-emoji">✏️</span>
                    <h4>PAN Correction</h4>
                    <p>Update your Name, Date of Birth, Address, Father's Name or any other detail on your existing PAN card.</p>
                    <a href="pan-correction.php" class="btn-svc-featured" style="background:#7c3aed;">
                        <i class="fa-solid fa-pen-to-square"></i> Update Now
                    </a>
                </div>
            </div>
        </div>

        <!-- ── DIVIDER ── -->
        <div class="svc-divider-label">
            <span>Other PAN Services</span>
        </div>

        <!-- ── OTHER SERVICES ── -->
        <div class="row g-3 justify-content-center">
            <?php
            $svcs = [
                ['🪪', 'Apply New PAN',         'First-time PAN card application for Indian citizens.',       'new-pan-application.php'],
                ['✏️', 'PAN Correction',        'Update Name, DOB, Address, or other details on PAN.',        'pan-correction.php'],
                ['📋', 'Duplicate PAN Card',    'Reprint your existing PAN card without any data changes.',   'apply.php?service=duplicate'],
                ['🔍', 'Lost / Damaged PAN',    'Replace a lost, stolen or damaged PAN card quickly.',        'apply.php?service=lost'],
                ['🧑‍🎓','Minor to Major PAN',   'Upgrade your minor PAN card upon turning 18 years old.',     'apply.php?service=minor_major'],
                ['💍', 'PAN After Marriage',    'Update surname or address details after getting married.',   'apply.php?service=marriage'],
                ['📲', 'PAN 2.0 with QR Code',  'Upgrade to the new PAN 2.0 with enhanced security QR code.','apply.php?service=pan20'],
            ];
            foreach ($svcs as [$emoji, $name, $desc, $href]):
            ?>
            <div class="col-6 col-md-4 col-lg-2" style="min-width:170px;">
                <div class="service-card">
                    <span class="svc-emoji"><?= $emoji ?></span>
                    <h5><?= $name ?></h5>
                    <p><?= $desc ?></p>
                    <a href="<?= $href ?>" class="btn-svc-wrap">Apply Now</a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

    </div>
</section>


<!-- ══════════════════════════════════════
     APPLY FOR NEW PAN CARD — 3 TYPE CARDS
══════════════════════════════════════ -->
<section style="padding:60px 0;background:#f8fbff;">
    <div class="container">
        <div class="text-center mb-5">
            <span class="sec-pill">New Applications</span>
            <h2 class="sec-title mt-2">Apply for New PAN Card</h2>
            <p class="sec-sub">Don't have a PAN card yet? Apply online in minutes with our guided process.</p>
        </div>
        <div class="row g-4 justify-content-center">

            <!-- Individual -->
            <div class="col-md-4">
                <div style="background:#fff;border-radius:16px;border:1px solid #dde5f0;padding:2rem 1.5rem;text-align:center;height:100%;transition:box-shadow .2s,transform .2s;"
                     onmouseover="this.style.boxShadow='0 8px 28px rgba(26,86,219,.12)';this.style.transform='translateY(-3px)'"
                     onmouseout="this.style.boxShadow='';this.style.transform=''">
                    <div style="width:56px;height:56px;background:#eff6ff;border-radius:14px;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;">
                        <i class="fa-regular fa-user" style="color:#1a56db;font-size:1.3rem;"></i>
                    </div>
                    <h5 style="font-size:.98rem;font-weight:700;color:#0b1f40;margin-bottom:8px;">Individual PAN Card</h5>
                    <p style="font-size:.8rem;color:#64748b;line-height:1.6;margin-bottom:16px;">First-time PAN card application for salaried, self-employed, or freelance individuals.</p>
                    <a href="apply.php?service=new&type=individual" class="btn-svc">Apply Now <i class="fa-solid fa-arrow-right" style="font-size:.65rem;"></i></a>
                </div>
            </div>

            <!-- Minor -->
            <div class="col-md-4">
                <div style="background:#fff;border-radius:16px;border:1px solid #dde5f0;padding:2rem 1.5rem;text-align:center;height:100%;transition:box-shadow .2s,transform .2s;"
                     onmouseover="this.style.boxShadow='0 8px 28px rgba(26,86,219,.12)';this.style.transform='translateY(-3px)'"
                     onmouseout="this.style.boxShadow='';this.style.transform=''">
                    <div style="width:56px;height:56px;background:#eff6ff;border-radius:14px;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;">
                        <i class="fa-regular fa-file-lines" style="color:#1a56db;font-size:1.3rem;"></i>
                    </div>
                    <h5 style="font-size:.98rem;font-weight:700;color:#0b1f40;margin-bottom:8px;">Minor PAN Card</h5>
                    <p style="font-size:.8rem;color:#64748b;line-height:1.6;margin-bottom:16px;">Apply for a PAN card for children below 18 years of age with guardian details.</p>
                    <a href="apply.php?service=new&type=minor" class="btn-svc">Apply Now <i class="fa-solid fa-arrow-right" style="font-size:.65rem;"></i></a>
                </div>
            </div>

            <!-- Trust / Firm / Company -->
            <div class="col-md-4">
                <div style="background:#fff;border-radius:16px;border:1px solid #dde5f0;padding:2rem 1.5rem;text-align:center;height:100%;transition:box-shadow .2s,transform .2s;"
                     onmouseover="this.style.boxShadow='0 8px 28px rgba(26,86,219,.12)';this.style.transform='translateY(-3px)'"
                     onmouseout="this.style.boxShadow='';this.style.transform=''">
                    <div style="width:56px;height:56px;background:#eff6ff;border-radius:14px;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;">
                        <i class="fa-regular fa-building" style="color:#1a56db;font-size:1.3rem;"></i>
                    </div>
                    <h5 style="font-size:.98rem;font-weight:700;color:#0b1f40;margin-bottom:8px;">Trust / Firm / Company</h5>
                    <p style="font-size:.8rem;color:#64748b;line-height:1.6;margin-bottom:16px;">PAN card for businesses, partnerships, trusts, HUFs, and other non-individual entities.</p>
                    <a href="apply.php?service=new&type=entity" class="btn-svc">Apply Now <i class="fa-solid fa-arrow-right" style="font-size:.65rem;"></i></a>
                </div>
            </div>

        </div>
    </div>
</section>


<!-- ══════════════════════════════════════
     SPECIAL PAN CARD SERVICES — 4 CARDS
══════════════════════════════════════ -->
<section style="padding:60px 0;background:#f1f5fa;">
    <div class="container">
        <div class="text-center mb-5">
            <span class="sec-pill">Specialized Services</span>
            <h2 class="sec-title mt-2">Special PAN Card Services</h2>
            <p class="sec-sub">Life changes? We've got your PAN card needs covered for every situation.</p>
        </div>
        <div class="row g-4">

            <!-- Minor to Major -->
            <div class="col-sm-6 col-lg-3">
                <div style="background:#fff;border-radius:16px;border:1px solid #dde5f0;padding:1.6rem 1.3rem;height:100%;transition:box-shadow .2s,transform .2s;"
                     onmouseover="this.style.boxShadow='0 8px 28px rgba(26,86,219,.12)';this.style.transform='translateY(-3px)'"
                     onmouseout="this.style.boxShadow='';this.style.transform=''">
                    <div style="width:42px;height:42px;background:#eff6ff;border-radius:10px;display:flex;align-items:center;justify-content:center;margin-bottom:14px;">
                        <i class="fa-solid fa-user-group" style="color:#1a56db;font-size:.95rem;"></i>
                    </div>
                    <h6 style="font-size:.88rem;font-weight:700;color:#0b1f40;margin-bottom:6px;">Minor to Major PAN</h6>
                    <p style="font-size:.78rem;color:#64748b;line-height:1.6;margin-bottom:12px;">Update your PAN card details when turning 18 — add photo, signature, and updated information.</p>
                    <a href="apply.php?service=minor_major" class="btn-svc" style="font-size:.75rem;">Apply Now <i class="fa-solid fa-arrow-right" style="font-size:.6rem;"></i></a>
                </div>
            </div>

            <!-- PAN After Marriage -->
            <div class="col-sm-6 col-lg-3">
                <div style="background:#fff;border-radius:16px;border:1px solid #dde5f0;padding:1.6rem 1.3rem;height:100%;transition:box-shadow .2s,transform .2s;"
                     onmouseover="this.style.boxShadow='0 8px 28px rgba(26,86,219,.12)';this.style.transform='translateY(-3px)'"
                     onmouseout="this.style.boxShadow='';this.style.transform=''">
                    <div style="width:42px;height:42px;background:#eff6ff;border-radius:10px;display:flex;align-items:center;justify-content:center;margin-bottom:14px;">
                        <i class="fa-regular fa-heart" style="color:#1a56db;font-size:.95rem;"></i>
                    </div>
                    <h6 style="font-size:.88rem;font-weight:700;color:#0b1f40;margin-bottom:6px;">PAN After Marriage</h6>
                    <p style="font-size:.78rem;color:#64748b;line-height:1.6;margin-bottom:12px;">Update your PAN card with your new name, surname, or other details after marriage.</p>
                    <a href="apply.php?service=marriage" class="btn-svc" style="font-size:.75rem;">Apply Now <i class="fa-solid fa-arrow-right" style="font-size:.6rem;"></i></a>
                </div>
            </div>

            <!-- PAN 2.0 with QR Code -->
            <div class="col-sm-6 col-lg-3">
                <div style="background:#fff;border-radius:16px;border:1px solid #dde5f0;padding:1.6rem 1.3rem;height:100%;transition:box-shadow .2s,transform .2s;"
                     onmouseover="this.style.boxShadow='0 8px 28px rgba(26,86,219,.12)';this.style.transform='translateY(-3px)'"
                     onmouseout="this.style.boxShadow='';this.style.transform=''">
                    <div style="width:42px;height:42px;background:#eff6ff;border-radius:10px;display:flex;align-items:center;justify-content:center;margin-bottom:14px;">
                        <i class="fa-solid fa-qrcode" style="color:#1a56db;font-size:.95rem;"></i>
                    </div>
                    <h6 style="font-size:.88rem;font-weight:700;color:#0b1f40;margin-bottom:6px;">PAN 2.0 with QR Code</h6>
                    <p style="font-size:.78rem;color:#64748b;line-height:1.6;margin-bottom:12px;">Upgrade to the new PAN 2.0 card featuring an embedded QR code for easy verification.</p>
                    <a href="apply.php?service=pan20" class="btn-svc" style="font-size:.75rem;">Apply Now <i class="fa-solid fa-arrow-right" style="font-size:.6rem;"></i></a>
                </div>
            </div>

            <!-- ePAN to Physical PAN -->
            <div class="col-sm-6 col-lg-3">
                <div style="background:#fff;border-radius:16px;border:1px solid #dde5f0;padding:1.6rem 1.3rem;height:100%;transition:box-shadow .2s,transform .2s;"
                     onmouseover="this.style.boxShadow='0 8px 28px rgba(26,86,219,.12)';this.style.transform='translateY(-3px)'"
                     onmouseout="this.style.boxShadow='';this.style.transform=''">
                    <div style="width:42px;height:42px;background:#eff6ff;border-radius:10px;display:flex;align-items:center;justify-content:center;margin-bottom:14px;">
                        <i class="fa-regular fa-credit-card" style="color:#1a56db;font-size:.95rem;"></i>
                    </div>
                    <h6 style="font-size:.88rem;font-weight:700;color:#0b1f40;margin-bottom:6px;">ePAN to Physical PAN</h6>
                    <p style="font-size:.78rem;color:#64748b;line-height:1.6;margin-bottom:12px;">Convert your electronic ePAN into a physical laminated PAN card delivered to your door.</p>
                    <a href="apply.php?service=epan" class="btn-svc" style="font-size:.75rem;">Apply Now <i class="fa-solid fa-arrow-right" style="font-size:.6rem;"></i></a>
                </div>
            </div>

        </div>
    </div>
</section>


<!-- ══════════════════════════════════════
     CANCEL / SURRENDER PAN CARD
══════════════════════════════════════ -->
<section style="padding:40px 0;background:#f8fafc;">
    <div class="container">
        <div style="background:#fff;border-radius:14px;border:1px solid #dde5f0;padding:2rem 2rem 1.8rem;max-width:900px;margin:0 auto;">
            <div class="row align-items-start g-3">

                <!-- Red X Icon -->
                <div class="col-auto">
                    <div style="width:40px;height:40px;border:2px solid #ef4444;border-radius:50%;display:flex;align-items:center;justify-content:center;flex-shrink:0;margin-top:3px;">
                        <i class="fa-solid fa-xmark" style="color:#ef4444;font-size:1rem;"></i>
                    </div>
                </div>

                <!-- Content -->
                <div class="col">
                    <h4 style="font-size:1.15rem;font-weight:800;color:#0b1f40;margin-bottom:10px;">Cancel or Surrender PAN Card</h4>
                    <p style="font-size:.84rem;color:#475569;line-height:1.7;margin-bottom:14px;">
                        If you hold multiple PAN cards, you are required by law to surrender the additional ones.
                        Having more than one PAN is illegal under the <span style="color:#1a56db;text-decoration:underline;">Income Tax Act</span> and can attract a penalty of
                        <strong>&#8377;10,000</strong>. We help you surrender the extra PAN cards smoothly.
                    </p>

                    <!-- Warning box -->
                    <div style="background:#fff7ed;border:1px solid #fed7aa;border-radius:9px;padding:10px 14px;display:flex;align-items:flex-start;gap:8px;margin-bottom:18px;">
                        <i class="fa-solid fa-circle-info" style="color:#f97316;font-size:.82rem;margin-top:2px;flex-shrink:0;"></i>
                        <span style="font-size:.78rem;color:#9a3412;line-height:1.6;">As per Section 272B of the Income Tax Act, possessing more than one PAN is punishable. Surrender unnecessary PAN cards to avoid legal consequences.</span>
                    </div>

                    <!-- Button -->
                    <a href="#contact-section"
                       style="display:inline-flex;align-items:center;gap:8px;border:1.5px solid #1a56db;border-radius:8px;padding:9px 20px;font-size:.84rem;font-weight:700;color:#1a56db;text-decoration:none;transition:background .2s,color .2s;"
                       onmouseover="this.style.background='#1a56db';this.style.color='#fff'"
                       onmouseout="this.style.background='transparent';this.style.color='#1a56db'">
                        Contact Us to Surrender PAN <i class="fa-solid fa-arrow-right" style="font-size:.7rem;"></i>
                    </a>
                </div>

            </div>
        </div>
    </div>
</section>



<section id="how-it-works" class="how-section">
    <div class="container">
        <div class="text-center mb-5">
            <span class="sec-pill">Simple Process</span>
            <h2 class="sec-title">How It Works &mdash; 5 Easy Steps</h2>
            <p class="sec-sub">Get your PAN card processed quickly with our streamlined online process</p>
        </div>
        <div class="row g-4 position-relative">
            <?php
            $steps = [
                ['01','fa-clipboard-list',  'Choose Your Service',      'Select the PAN card service you need — new application, correction, reprint, or upgrade'],
                ['02','fa-file-lines',      'Fill Application Details', 'Enter your personal information, address, and other required details in the online form'],
                ['03','fa-cloud-arrow-up',  'Upload Documents',         'Upload Aadhaar, photograph, signature, and supporting documents as specified'],
                ['04','fa-credit-card',     'Make Secure Payment',      'Pay via UPI, debit/credit card, net banking, or wallets securely'],
                ['05','fa-truck-fast',      'PAN Card Delivered',       'Your PAN card is processed and delivered to your doorstep with real-time tracking'],
            ];
            $last = count($steps) - 1;
            foreach ($steps as $i => [$num, $icon, $title, $desc]):
            ?>
            <div class="col-md <?= $i < $last ? 'position-relative' : '' ?>">
                <?php if ($i < $last): ?>
                <div class="step-connector d-none d-md-block"></div>
                <?php endif; ?>
                <div class="step-box">
                    <div class="step-num-badge"><?= $num ?></div>
                    <div class="step-icon-sq"><i class="fa-solid <?= $icon ?>"></i></div>
                    <h6><?= $title ?></h6>
                    <p><?= $desc ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="text-center mt-5">
            <a href="apply.php" class="btn-primary-hero d-inline-flex">
                Get Started Now <i class="fa-solid fa-arrow-right"></i>
            </a>
        </div>
    </div>
</section>


<!-- ══════════════════════════════════════
     WHY CHOOSE US
══════════════════════════════════════ -->
<section class="why-section">
    <div class="container">
        <div class="text-center mb-4">
            <span class="sec-pill">Our Advantages</span>
            <h2 class="sec-title">Why Choose Us?</h2>
            <p class="sec-sub">We make PAN card services fast, reliable and worry-free</p>
        </div>
        <div class="row g-3">
            <?php
            $whys = [
                ['fa-bolt',           'Fast Processing',          'Most applications processed within 24–48 hours of submission.'],
                ['fa-shield-halved',  'Secure & Confidential',    'Bank-level AES-256 encryption protects all your documents and personal data.'],
                ['fa-headset',        'Dedicated Support',        'Our PAN card experts are available Mon–Sat, 9 AM – 7 PM for assistance.'],
                ['fa-globe',          'Apply From Anywhere',      'Fully online process — apply from the comfort of your home, anytime.'],
                ['fa-building-columns','Government Compliant',    'All applications processed through official NSDL / UTIITSL channels.'],
                ['fa-magnifying-glass','Real-time Tracking',      'Get your acknowledgment number instantly and track your application live.'],
            ];
            foreach ($whys as [$ico, $title, $desc]):
            ?>
            <div class="col-md-6 col-lg-4">
                <div class="why-card">
                    <div class="why-icon"><i class="fa-solid <?= $ico ?>"></i></div>
                    <h5><?= $title ?></h5>
                    <p><?= $desc ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>


<!-- ══════════════════════════════════════
     DOCUMENTS REQUIRED SECTION
══════════════════════════════════════ -->
<section id="documents" style="padding:64px 0;background:#f1f5fa;">
    <div class="container">

        <!-- Header -->
        <div class="text-center mb-5">
            <span class="sec-pill">Documentation Guide</span>
            <h2 class="sec-title mt-2">Documents Required for PAN Card</h2>
            <p class="sec-sub" style="max-width:520px;margin:0 auto;">Keep these documents ready before starting your PAN card application. All documents must be clear, valid, and self-attested.</p>
        </div>

        <!-- 2×2 Doc Cards -->
        <div class="row g-4 mb-4">

            <!-- Identity Proof -->
            <div class="col-md-6">
                <div style="background:#fff;border-radius:14px;border:1px solid #dde5f0;padding:1.6rem 1.4rem;height:100%;">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <div style="width:36px;height:36px;background:#eff6ff;border-radius:9px;display:flex;align-items:center;justify-content:center;">
                            <i class="fa-solid fa-id-card" style="color:#1a56db;font-size:.9rem;"></i>
                        </div>
                        <h5 style="font-size:.95rem;font-weight:700;color:#0b1f40;margin:0;">Identity Proof</h5>
                    </div>
                    <?php foreach ([
                        'Aadhaar Card (mandatory for Indian citizens)',
                        'Voter ID Card',
                        'Passport (for NRIs / foreign nationals)',
                        'Driving Licence',
                        'Ration Card with photograph',
                    ] as $item): ?>
                    <div style="display:flex;align-items:flex-start;gap:8px;margin-bottom:7px;">
                        <i class="fa-solid fa-circle-check" style="color:#22c55e;font-size:.8rem;margin-top:2px;flex-shrink:0;"></i>
                        <span style="font-size:.8rem;color:#475569;"><?= $item ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Address Proof -->
            <div class="col-md-6">
                <div style="background:#fff;border-radius:14px;border:1px solid #dde5f0;padding:1.6rem 1.4rem;height:100%;">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <div style="width:36px;height:36px;background:#eff6ff;border-radius:9px;display:flex;align-items:center;justify-content:center;">
                            <i class="fa-solid fa-house" style="color:#1a56db;font-size:.9rem;"></i>
                        </div>
                        <h5 style="font-size:.95rem;font-weight:700;color:#0b1f40;margin:0;">Address Proof</h5>
                    </div>
                    <?php foreach ([
                        'Aadhaar Card with current address',
                        'Electricity / Water / Gas bill (recent)',
                        'Bank account statement (last 3 months)',
                        'Post office passbook with address',
                        'Registered rent agreement',
                    ] as $item): ?>
                    <div style="display:flex;align-items:flex-start;gap:8px;margin-bottom:7px;">
                        <i class="fa-solid fa-circle-check" style="color:#22c55e;font-size:.8rem;margin-top:2px;flex-shrink:0;"></i>
                        <span style="font-size:.8rem;color:#475569;"><?= $item ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Date of Birth Proof -->
            <div class="col-md-6">
                <div style="background:#fff;border-radius:14px;border:1px solid #dde5f0;padding:1.6rem 1.4rem;height:100%;">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <div style="width:36px;height:36px;background:#eff6ff;border-radius:9px;display:flex;align-items:center;justify-content:center;">
                            <i class="fa-solid fa-file-lines" style="color:#1a56db;font-size:.9rem;"></i>
                        </div>
                        <h5 style="font-size:.95rem;font-weight:700;color:#0b1f40;margin:0;">Date of Birth Proof</h5>
                    </div>
                    <?php foreach ([
                        'Birth Certificate issued by municipal authority',
                        'Aadhaar Card showing date of birth',
                        'Matriculation / 10th class certificate',
                        'Passport',
                        'Driving Licence',
                    ] as $item): ?>
                    <div style="display:flex;align-items:flex-start;gap:8px;margin-bottom:7px;">
                        <i class="fa-solid fa-circle-check" style="color:#22c55e;font-size:.8rem;margin-top:2px;flex-shrink:0;"></i>
                        <span style="font-size:.8rem;color:#475569;"><?= $item ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Photo & Signature -->
            <div class="col-md-6">
                <div style="background:#fff;border-radius:14px;border:1px solid #dde5f0;padding:1.6rem 1.4rem;height:100%;">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <div style="width:36px;height:36px;background:#eff6ff;border-radius:9px;display:flex;align-items:center;justify-content:center;">
                            <i class="fa-solid fa-camera" style="color:#1a56db;font-size:.9rem;"></i>
                        </div>
                        <h5 style="font-size:.95rem;font-weight:700;color:#0b1f40;margin:0;">Photo &amp; Signature</h5>
                    </div>
                    <?php foreach ([
                        'Recent passport-size colour photograph',
                        'JPEG format, max 200 KB',
                        'Signature on white paper scanned',
                        'JPEG format, max 100 KB',
                        'Clear and legible without background noise',
                    ] as $item): ?>
                    <div style="display:flex;align-items:flex-start;gap:8px;margin-bottom:7px;">
                        <i class="fa-solid fa-circle-check" style="color:#22c55e;font-size:.8rem;margin-top:2px;flex-shrink:0;"></i>
                        <span style="font-size:.8rem;color:#475569;"><?= $item ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

        </div><!-- /2x2 grid -->

        <!-- Additional Documents — full width card -->
        <div style="background:#fff;border-radius:14px;border:1px solid #dde5f0;padding:1.6rem 1.4rem;">
            <h5 style="font-size:.95rem;font-weight:700;color:#0b1f40;margin-bottom:14px;">
                <i class="fa-solid fa-circle-info me-2" style="color:#1a56db;"></i>Additional Documents for Corrections &amp; Updates
            </h5>
            <div class="row g-0">
                <?php foreach ([
                    'Marriage certificate (for name change after marriage)',
                    'Court order (if applicable for corrections)',
                    'Gazette notification (for legal name change)',
                    'Updated Aadhaar card reflecting new details',
                ] as $item): ?>
                <div class="col-md-6">
                    <div style="display:flex;align-items:flex-start;gap:8px;margin-bottom:8px;padding-right:16px;">
                        <i class="fa-solid fa-circle-check" style="color:#22c55e;font-size:.8rem;margin-top:2px;flex-shrink:0;"></i>
                        <span style="font-size:.8rem;color:#475569;"><?= $item ?></span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

    </div>
</section>


<!-- ══════════════════════════════════════
     TESTIMONIALS
══════════════════════════════════════ -->
<section class="testimonials-section">
    <div class="container">
        <div class="text-center mb-4">
            <span style="display:inline-block;background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.15);border-radius:50px;padding:4px 14px;font-size:.7rem;font-weight:700;color:rgba(255,255,255,.7);letter-spacing:.05em;text-transform:uppercase;margin-bottom:10px;">Customer Stories</span>
            <h2 class="sec-title" style="color:#fff;">What Our Customers Say</h2>
            <p class="sec-sub" style="color:rgba(255,255,255,.5);">Trusted by thousands of satisfied applicants across India</p>
        </div>
        <div class="row g-3">
            <?php
            $testi = [
                ['R', 'Rahul Sharma',   'Mumbai, Maharashtra',  'Got my new PAN card applied within 10 minutes! The process was seamless and the team helped me with the document upload. Highly recommended!', 5],
                ['P', 'Priya Mehta',    'Delhi, NCR',           'Needed to update my name after marriage. The correction was processed in just 2 days. Excellent service with proper follow-up!', 5],
                ['A', 'Amit Patel',     'Ahmedabad, Gujarat',   'Lost my PAN card and was worried, but this portal made the duplicate application super easy. Got my card in a week!', 4],
                ['S', 'Sneha Kapoor',   'Bangalore',            'Updated from Minor to Major PAN smoothly. The support team guided me at every step. 5 stars!', 5],
            ];
            foreach ($testi as [$init, $name, $loc, $text, $stars]):
            ?>
            <div class="col-md-6 col-lg-3">
                <div class="testi-card">
                    <div class="testi-stars"><?= str_repeat('★', $stars) ?><?= str_repeat('☆', 5-$stars) ?></div>
                    <p class="testi-text">"<?= $text ?>"</p>
                    <div class="testi-author">
                        <div class="testi-avatar"><?= $init ?></div>
                        <div>
                            <div class="testi-name"><?= $name ?></div>
                            <div class="testi-loc"><?= $loc ?></div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>


<!-- ══════════════════════════════════════
     FAQ
══════════════════════════════════════ -->
<section class="faq-section">
    <div class="container">
        <div class="row">
            <div class="col-lg-5 mb-4 mb-lg-0">
                <span class="sec-pill">Got Questions?</span>
                <h2 class="sec-title mt-1">Frequently Asked Questions</h2>
                <p class="sec-sub mt-2">Everything you need to know about PAN card services. Can't find what you're looking for? Contact our support team.</p>
                <a href="#contact" class="btn-primary-hero d-inline-flex mt-3" style="font-size:.85rem;padding:10px 20px;">
                    Contact Support <i class="fa-solid fa-arrow-right"></i>
                </a>
            </div>
            <div class="col-lg-7">
                <?php
                $faqs = [
                    ['How long does a new PAN card application take?', 'A new PAN card application typically takes 7–15 business days from submission. Expedited processing may be available for select services.'],
                    ['What documents are required for a PAN correction?', 'You need: your existing PAN card copy, proof of the corrected detail (Aadhaar/passport/utilities), passport photo, and signature.'],
                    ['Can I apply for a PAN card if I lost it?', 'Yes! Use our "Lost/Damaged PAN" service. You may need an FIR copy if lost. Your PAN number remains the same — we just issue a physical reprint.'],
                    ['How do I track my PAN card application?', 'Use the "Track Application" page with your acknowledgment number to check real-time status of your application.'],
                    ['Is my data safe on your portal?', 'Absolutely. We use AES-256 encryption for all data transmission and storage. Your documents are stored securely and never shared with third parties.'],
                ];
                foreach ($faqs as $j => [$q, $a]):
                ?>
                <div class="faq-item">
                    <div class="faq-q" onclick="toggleFaq(<?= $j ?>)">
                        <span><?= $q ?></span>
                        <i class="fa-solid fa-chevron-down faq-icon" id="faq-icon-<?= $j ?>"></i>
                    </div>
                    <div class="faq-a" id="faq-a-<?= $j ?>"><?= $a ?></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>


<!-- ══════════════════════════════════════
     APPLICATION FEES
══════════════════════════════════════ -->
<section id="fees" class="fees-section">
    <div class="container">
        <div class="text-center mb-4">
            <span class="sec-pill">Simple Pricing</span>
            <h2 class="sec-title">Application Fees</h2>
            <p class="sec-sub">We believe in transparent, simple pricing with no hidden charges.</p>
        </div>

        <!-- Fees Table -->
        <div class="fees-table-wrap">
            <div class="fees-table-head">
                <span class="col-app">Application</span>
                <span class="col-price">Price (INR)</span>
            </div>
            <?php
            $fees = [
                ['fa-file-circle-plus', 'New PAN Card Application',  '&#8377; 107'],
                ['fa-pen-to-square',   'PAN Correction Application', '&#8377; 107'],
            ];
            foreach ($fees as [$ico, $label, $amt]):
            ?>
            <div class="fees-row">
                <div class="col-app">
                    <i class="fa-solid <?= $ico ?>"></i>
                    <?= $label ?>
                </div>
                <div class="col-price"><?= $amt ?></div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Note -->
        <div class="fees-note">
            <i class="fa-solid fa-circle-info"></i>
            <span>The above fees include government charges &amp; processing fees. GST may be applicable as per government norms. Payment can be made via UPI, Debit/Credit Card, or Net Banking.</span>
        </div>
    </div>
</section>


<!-- ══════════════════════════════════════
     CONTACT & SUPPORT
══════════════════════════════════════ -->
<section id="contact-section" style="padding:64px 0;background:#f1f5fa;">
    <div class="container">

        <!-- Header -->
        <div class="text-center mb-5">
            <span class="sec-pill">Get in Touch</span>
            <h2 class="sec-title mt-2">Contact &amp; Support</h2>
            <p class="sec-sub">Have questions or need help? Our support team is ready to assist you.</p>
        </div>

        <div class="row g-4">

            <!-- LEFT: Info cards + address -->
            <div class="col-lg-5">

                <!-- 2x2 Info Cards -->
                <div class="row g-3 mb-3">

                    <!-- Phone Support -->
                    <div class="col-6">
                        <div style="background:#fff;border-radius:12px;border:1px solid #dde5f0;padding:1.2rem;text-align:center;">
                            <i class="fa-solid fa-phone" style="color:#1a56db;font-size:1.2rem;margin-bottom:8px;display:block;"></i>
                            <div style="font-size:.82rem;font-weight:700;color:#0b1f40;margin-bottom:3px;">Phone Support</div>
                            <div style="font-size:.78rem;color:#1a56db;font-weight:600;">7400408812</div>
                            <div style="font-size:.7rem;color:#64748b;margin-top:3px;">Mon-Sat, 9 AM – 7 PM IST</div>
                        </div>
                    </div>

                    <!-- Email Support -->
                    <div class="col-6">
                        <div style="background:#fff;border-radius:12px;border:1px solid #dde5f0;padding:1.2rem;text-align:center;">
                            <i class="fa-regular fa-envelope" style="color:#1a56db;font-size:1.2rem;margin-bottom:8px;display:block;"></i>
                            <div style="font-size:.82rem;font-weight:700;color:#0b1f40;margin-bottom:3px;">Email Support</div>
                            <div style="font-size:.75rem;color:#1a56db;font-weight:600;">info@instantepan.com</div>
                            <div style="font-size:.7rem;color:#64748b;margin-top:3px;">Response within 24 hours</div>
                        </div>
                    </div>

                    <!-- Live Chat -->
                    <div class="col-6">
                        <div style="background:#fff;border-radius:12px;border:1px solid #dde5f0;padding:1.2rem;text-align:center;">
                            <i class="fa-regular fa-comment-dots" style="color:#1a56db;font-size:1.2rem;margin-bottom:8px;display:block;"></i>
                            <div style="font-size:.82rem;font-weight:700;color:#0b1f40;margin-bottom:3px;">Live Chat</div>
                            <div style="font-size:.75rem;color:#1a56db;font-weight:600;">Chat with our team</div>
                            <div style="font-size:.7rem;color:#64748b;margin-top:3px;">Available during business hours</div>
                        </div>
                    </div>

                    <!-- Working Hours -->
                    <div class="col-6">
                        <div style="background:#fff;border-radius:12px;border:1px solid #dde5f0;padding:1.2rem;text-align:center;">
                            <i class="fa-regular fa-clock" style="color:#1a56db;font-size:1.2rem;margin-bottom:8px;display:block;"></i>
                            <div style="font-size:.82rem;font-weight:700;color:#0b1f40;margin-bottom:3px;">Working Hours</div>
                            <div style="font-size:.75rem;color:#1a56db;font-weight:600;">Mon – Sat: 9 AM – 7 PM</div>
                            <div style="font-size:.7rem;color:#64748b;margin-top:3px;">Sunday &amp; Holidays: Closed</div>
                        </div>
                    </div>

                </div><!-- /2x2 -->

                <!-- Registered Office -->
                <div style="background:#fff;border-radius:12px;border:1px solid #dde5f0;padding:1.3rem 1.2rem;">
                    <div style="font-size:.82rem;font-weight:700;color:#0b1f40;margin-bottom:8px;">
                        <i class="fa-solid fa-location-dot me-2" style="color:#1a56db;"></i>Registered Office
                    </div>
                    <div style="font-size:.8rem;color:#64748b;line-height:1.65;">
                        <span style="color:#1a56db;font-weight:600;">PAN Card Services Pvt. Ltd.</span><br>
                        ROYAL Mobile Gallery, Shop No 143,<br>
                        Opp Shibbu Bar, Kherwadi Road,<br>
                        Bandra East, Mumbai – 400051<br>
                        India
                    </div>
                </div>

            </div><!-- /left -->

            <!-- RIGHT: Contact Form -->
            <div class="col-lg-7">
                <div style="background:#fff;border-radius:14px;border:1px solid #dde5f0;padding:1.8rem 1.6rem;">
                    <h5 style="font-size:1rem;font-weight:700;color:#0b1f40;margin-bottom:4px;">Send Us a Message</h5>
                    <p style="font-size:.78rem;color:#64748b;margin-bottom:1.4rem;">Fill out the form below and we'll respond within 24 hours.</p>

                    <form action="#" method="POST">
                        <div class="row g-3">

                            <div class="col-md-6">
                                <label style="font-size:.78rem;font-weight:600;color:#374151;margin-bottom:5px;display:block;">Full Name</label>
                                <input type="text" name="contact_name" placeholder="Your full name"
                                       style="width:100%;padding:9px 12px;border:1px solid #dde5f0;border-radius:8px;font-size:.82rem;color:#0b1f40;outline:none;transition:border-color .2s;"
                                       onfocus="this.style.borderColor='#1a56db'" onblur="this.style.borderColor='#dde5f0'">
                            </div>

                            <div class="col-md-6">
                                <label style="font-size:.78rem;font-weight:600;color:#374151;margin-bottom:5px;display:block;">Email Address</label>
                                <input type="email" name="contact_email" placeholder="you@example.com"
                                       style="width:100%;padding:9px 12px;border:1px solid #dde5f0;border-radius:8px;font-size:.82rem;color:#0b1f40;outline:none;transition:border-color .2s;"
                                       onfocus="this.style.borderColor='#1a56db'" onblur="this.style.borderColor='#dde5f0'">
                            </div>

                            <div class="col-md-6">
                                <label style="font-size:.78rem;font-weight:600;color:#374151;margin-bottom:5px;display:block;">Phone Number</label>
                                <input type="tel" name="contact_phone" placeholder="+91 XXXXX XXXXX"
                                       style="width:100%;padding:9px 12px;border:1px solid #dde5f0;border-radius:8px;font-size:.82rem;color:#0b1f40;outline:none;transition:border-color .2s;"
                                       onfocus="this.style.borderColor='#1a56db'" onblur="this.style.borderColor='#dde5f0'">
                            </div>

                            <div class="col-md-6">
                                <label style="font-size:.78rem;font-weight:600;color:#374151;margin-bottom:5px;display:block;">Subject</label>
                                <input type="text" name="contact_subject" placeholder="e.g., Application Query"
                                       style="width:100%;padding:9px 12px;border:1px solid #dde5f0;border-radius:8px;font-size:.82rem;color:#0b1f40;outline:none;transition:border-color .2s;"
                                       onfocus="this.style.borderColor='#1a56db'" onblur="this.style.borderColor='#dde5f0'">
                            </div>

                            <div class="col-12">
                                <label style="font-size:.78rem;font-weight:600;color:#374151;margin-bottom:5px;display:block;">Message</label>
                                <textarea name="contact_message" rows="4" placeholder="Describe your query in detail..."
                                          style="width:100%;padding:9px 12px;border:1px solid #dde5f0;border-radius:8px;font-size:.82rem;color:#0b1f40;outline:none;resize:vertical;transition:border-color .2s;font-family:inherit;"
                                          onfocus="this.style.borderColor='#1a56db'" onblur="this.style.borderColor='#dde5f0'"></textarea>
                            </div>

                            <div class="col-12">
                                <button type="submit"
                                        style="width:100%;padding:12px;background:#1a56db;color:#fff;border:none;border-radius:9px;font-size:.88rem;font-weight:700;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:8px;transition:background .2s;"
                                        onmouseover="this.style.background='#1e40af'" onmouseout="this.style.background='#1a56db'">
                                    Submit Message <i class="fa-solid fa-paper-plane" style="font-size:.8rem;"></i>
                                </button>
                            </div>

                        </div>
                    </form>
                </div>
            </div><!-- /right -->

        </div><!-- /row -->
    </div>
</section>



<!-- ══════════════════════════════════════
     FOOTER
══════════════════════════════════════ -->
<footer id="contact" class="footer-main">
    <div class="container">
        <div class="row g-4">

            <!-- Brand -->
            <div class="col-lg-3 mb-3 pe-lg-4">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <div style="width:38px;height:38px;background:#1a56db;border-radius:9px;display:flex;align-items:center;justify-content:center;">
                        <span style="color:#fff;font-weight:800;font-size:1.1rem;">P</span>
                    </div>
                    <span style="font-size:.6rem;letter-spacing:.08em;color:rgba(255,255,255,.45);font-weight:600;">QUICK &bull; SECURE &bull; RELIABLE</span>
                </div>
                <p style="color:rgba(255,255,255,.65);font-size:.8rem;line-height:1.65;">India's trusted platform for PAN card services. Apply for a new PAN card, make corrections, request reprints, and track your application — all online with government-compliant processing.</p>
                <div style="color:rgba(255,255,255,.4);font-size:.73rem;margin-bottom:.35rem;"><i class="fa-regular fa-circle-check me-2"></i>SSL Secured &amp; AES-256 Data Encrypted</div>
                <div style="color:rgba(255,255,255,.4);font-size:.73rem;"><i class="fa-regular fa-clock me-2"></i>Mon – Sat: 9 AM – 7 PM IST</div>
            </div>

            <!-- Our Services -->
            <div class="col-lg-2 col-6 mb-3">
                <span class="footer-hl">Our Services</span>
                <?php foreach ([['New PAN Card','apply.php?service=new'],['PAN Correction','apply.php?service=correction'],['Duplicate PAN','apply.php?service=duplicate'],['Minor to Major','apply.php?service=minor_major'],['PAN After Marriage','apply.php?service=marriage'],['PAN 2.0 Upgrade','apply.php?service=pan20'],['ePAN Download','track.php']] as [$l,$h]): ?>
                <a href="<?=$h?>" class="footer-link"><?=$l?></a>
                <?php endforeach; ?>
            </div>

            <!-- Quick Links + Govt -->
            <div class="col-lg-3 col-6 mb-3">
                <span class="footer-hl">Quick Links</span>
                <?php foreach ([['Track Application','track.php'],['Contact Us','#contact'],['About Us','#'],['Privacy Policy','#'],['Terms & Conditions','#'],['Refund Policy','#'],['FAQ','#faq']] as [$l,$h]): ?>
                <a href="<?=$h?>" class="footer-link"><?=$l?></a>
                <?php endforeach; ?>
                <span class="footer-hl mt-3">Government Resources</span>
                <a href="https://www.incometax.gov.in" target="_blank" class="footer-link">Income Tax Dept. <i class="fa-solid fa-arrow-up-right-from-square" style="font-size:.6rem;"></i></a>
                <a href="https://www.onlineservices.nsdl.com" target="_blank" class="footer-link">NSDL PAN Portal <i class="fa-solid fa-arrow-up-right-from-square" style="font-size:.6rem;"></i></a>
                <a href="https://www.utiitsl.com" target="_blank" class="footer-link">UTIITSL PAN <i class="fa-solid fa-arrow-up-right-from-square" style="font-size:.6rem;"></i></a>
            </div>

            <!-- Contact -->
            <div class="col-lg-3 mb-3">
                <span class="footer-hl">Contact Us</span>
                <div class="footer-contact-row">
                    <div class="footer-contact-icon"><i class="fa-solid fa-phone"></i></div>
                    <div class="footer-contact-text">7400408812</div>
                </div>
                <div class="footer-contact-row">
                    <div class="footer-contact-icon"><i class="fa-solid fa-envelope"></i></div>
                    <div class="footer-contact-text">info@instantepan.com</div>
                </div>
                <div class="footer-contact-row">
                    <div class="footer-contact-icon"><i class="fa-solid fa-envelope"></i></div>
                    <div class="footer-contact-text"> mojssam.digital.point@gmail.com</div>
                </div>
                <div class="footer-contact-row">
                    <div class="footer-contact-icon"><i class="fa-solid fa-location-dot"></i></div>
                    <div class="footer-contact-text">ROYAL Mobile Gallery, Shop No 143, Opp Shibbu Bar, Kherwadi Road, Bandra East, Mumbai</div>
                </div>
            </div>

        </div>
    </div>

    <div class="footer-bottom">
        <div class="container d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
            <p style="margin:0;color:rgba(255,255,255,.35);font-size:.76rem;">&copy; 2025 PAN Card Services. All Rights Reserved.</p>
            <a href="login.php" style="color:rgba(255,255,255,.35);font-size:.76rem;text-decoration:none;">Admin Login</a>
        </div>
    </div>
</footer>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
/* FAQ accordion */
function toggleFaq(idx) {
    const ans  = document.getElementById('faq-a-'    + idx);
    const icon = document.getElementById('faq-icon-' + idx);
    const open = ans.style.display === 'block';
    // close all
    document.querySelectorAll('.faq-a').forEach(el => el.style.display = 'none');
    document.querySelectorAll('.faq-icon').forEach(el => el.style.transform = '');
    if (!open) {
        ans.style.display  = 'block';
        icon.style.transform = 'rotate(180deg)';
    }
}
</script>
</body>
</html>
