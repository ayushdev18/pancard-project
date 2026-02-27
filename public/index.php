<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PAN Card Services Portal | Apply, Update & Reprint Securely</title>
    <meta name="description" content="Professional PAN Card Services Portal. Apply for a new PAN card, update existing details, or reprint easily and securely.">
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- FontAwesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

    <!-- Header / Navbar -->
    <nav class="navbar navbar-expand-lg sticky-top">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2" href="index.php">
                <i class="fa-solid fa-id-card text-primary-blue"></i>
                PAN Services
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-lg-center gap-2">
                    <li class="nav-item">
                        <a class="nav-link active" href="index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#services">Services</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#how-it-works">How It Works</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="track.php">Track Status</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#contact">Contact</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="login.php"><i class="fa-solid fa-user-lock me-1"></i>Login</a>
                    </li>
                    <li class="nav-item ms-lg-2 mt-3 mt-lg-0">
                        <a class="btn btn-accent px-4 fw-bold shadow-sm" style="border-radius: 8px;" href="apply.php">Apply Now</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6 mb-5 mb-lg-0 text-center text-lg-start">
                    <span class="badge bg-light text-primary-blue mb-3 px-3 py-2 rounded-pill fw-bold">Fast & Secure Processing</span>
                    <h1 class="hero-title">Online PAN Card Services Portal</h1>
                    <p class="hero-subtitle">Apply, Update or Reprint your PAN Card Easily & Securely from the comfort of your home.</p>
                    <div class="d-flex flex-column flex-sm-row gap-3 justify-content-center justify-content-lg-start mt-4">
                        <a href="apply.php" class="btn btn-accent text-white hero-btn shadow fw-bold shadow-lg" style="border-radius: 8px; font-size: 1.1rem; padding: 14px 35px;">Apply Now</a>
                        <a href="track.php" class="btn btn-light-outline hero-btn shadow-sm fw-bold" style="border-radius: 8px; font-size: 1.1rem; padding: 14px 35px;">Track Application</a>
                    </div>
                </div>
                <div class="col-lg-6 text-center">
                    <!-- Placeholder Illustration using high quality SVG shape or placeholder -->
                    <div class="position-relative d-inline-block">
                        <div class="bg-white rounded-circle position-absolute" style="width: 400px; height: 400px; top: 50%; left: 50%; transform: translate(-50%, -50%); opacity: 0.1;"></div>
                        <img src="https://cdni.iconscout.com/illustration/premium/thumb/online-registration-4489363-3723270.png" alt="PAN Card Services" class="img-fluid position-relative z-1" style="max-height: 400px; filter: drop-shadow(0 15px 25px rgba(0,0,0,0.2));">
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Services Section -->
    <section id="services" class="services-section">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="section-title fw-bold">Select Service Type</h2>
                <p class="section-subtitle fs-5">Choose the PAN card service you need</p>
            </div>
            
            <div class="row g-4 justify-content-center">
                <!-- Apply New PAN Card -->
                <div class="col-12 col-md-6 col-lg-4">
                    <div class="service-card">
                        <i class="fa-solid fa-file-circle-plus service-icon"></i>
                        <h4>Apply New PAN Card</h4>
                        <p>First-time application for Indian citizens who do not have a PAN card.</p>
                        <a href="apply.php?service=new" class="btn btn-outline-primary">Apply Now</a>
                    </div>
                </div>

                <!-- PAN Card Correction -->
                <div class="col-12 col-md-6 col-lg-4">
                    <div class="service-card">
                        <i class="fa-solid fa-pen-to-square service-icon"></i>
                        <h4>PAN Card Correction</h4>
                        <p>Update existing details like Name, Date of Birth, Address or Father's Name.</p>
                        <a href="apply.php?service=correction" class="btn btn-outline-primary">Apply Now</a>
                    </div>
                </div>

                <!-- Duplicate PAN Card -->
                <div class="col-12 col-md-6 col-lg-4">
                    <div class="service-card">
                        <i class="fa-solid fa-copy service-icon"></i>
                        <h4>Duplicate PAN Card</h4>
                        <p>Reprint your existing PAN card exactly as it was without any data changes.</p>
                        <a href="apply.php?service=duplicate" class="btn btn-outline-primary">Apply Now</a>
                    </div>
                </div>

                <!-- Lost / Damaged PAN -->
                <div class="col-12 col-md-6 col-lg-4">
                    <div class="service-card">
                        <i class="fa-solid fa-id-card-clip service-icon"></i>
                        <h4>Lost / Damaged PAN</h4>
                        <p>Replace a lost, stolen, or damaged card with a fresh physical copy.</p>
                        <a href="apply.php?service=lost" class="btn btn-outline-primary">Apply Now</a>
                    </div>
                </div>

                <!-- Minor to Major PAN -->
                <div class="col-12 col-md-6 col-lg-4">
                    <div class="service-card">
                        <i class="fa-solid fa-user-graduate service-icon"></i>
                        <h4>Minor to Major PAN</h4>
                        <p>Update your minor PAN card to a major one upon turning 18 years old.</p>
                        <a href="apply.php?service=minor_major" class="btn btn-outline-primary">Apply Now</a>
                    </div>
                </div>

                <!-- PAN After Marriage -->
                <div class="col-12 col-md-6 col-lg-4">
                    <div class="service-card">
                        <i class="fa-solid fa-ring service-icon"></i>
                        <h4>PAN After Marriage</h4>
                        <p>Update surname, address, or other details in PAN card after marriage.</p>
                        <a href="apply.php?service=marriage" class="btn btn-outline-primary">Apply Now</a>
                    </div>
                </div>

                <!-- PAN 2.0 with QR Code -->
                <div class="col-12 col-md-6 col-lg-4">
                    <div class="service-card">
                        <i class="fa-solid fa-qrcode service-icon"></i>
                        <h4>PAN 2.0 with QR</h4>
                        <p>Upgrade to the latest PAN 2.0 card featuring an enhanced security QR code.</p>
                        <a href="apply.php?service=pan20" class="btn btn-outline-primary">Apply Now</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- How It Works Section -->
    <section id="how-it-works" class="how-it-works">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="section-title fw-bold">How It Works</h2>
                <p class="section-subtitle fs-5">Simple 3-step process to get your PAN card</p>
            </div>
            
            <div class="row g-4 position-relative">
                <div class="col-md-4">
                    <div class="step-card">
                        <div class="step-icon-wrapper">
                            <i class="fa-solid fa-hand-pointer"></i>
                            <div class="step-number">1</div>
                        </div>
                        <h4 class="fw-bold fs-5">Select Service Type</h4>
                        <p class="text-muted">Choose the type of PAN service you require from our wide selection.</p>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="step-card">
                        <div class="step-icon-wrapper">
                            <i class="fa-solid fa-file-pen"></i>
                            <div class="step-number">2</div>
                        </div>
                        <h4 class="fw-bold fs-5">Fill Application Form</h4>
                        <p class="text-muted">Fill out the simple online form and safely upload your required documents.</p>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="step-card">
                        <div class="step-icon-wrapper">
                            <i class="fa-solid fa-clipboard-check"></i>
                            <div class="step-number">3</div>
                        </div>
                        <h4 class="fw-bold fs-5">Submit & Track</h4>
                        <p class="text-muted">Get your Acknowledgment Number instantly and track your application status.</p>
                    </div>
                </div>
            </div>
            
            <div class="text-center mt-5 pt-3">
                <a href="apply.php" class="btn btn-accent btn-lg text-white px-5 shadow-lg fw-bold" style="border-radius: 8px; font-size: 1.2rem; padding: 15px 40px;">Start Application <i class="fa-solid fa-arrow-right ms-2"></i></a>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer id="contact" class="footer">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-4 mb-4">
                    <h5 class="custom-brand"><i class="fa-solid fa-id-card text-white me-2"></i> PAN Services</h5>
                    <p class="mt-3 text-light opacity-75 pe-lg-4">We provide a seamless, secure, and fast online process to help you handle your PAN card applications reliably from anywhere.</p>
                </div>
                
                <div class="col-lg-2 col-md-6 mb-4">
                    <h5>Quick Links</h5>
                    <ul class="footer-links">
                        <li><a href="index.php">Home</a></li>
                        <li><a href="#services">Services</a></li>
                        <li><a href="#how-it-works">How It Works</a></li>
                        <li><a href="track.php">Track Status</a></li>
                        <li><a href="login.php">Operator Login</a></li>
                    </ul>
                </div>
                
                <div class="col-lg-3 col-md-6 mb-4">
                    <h5>Contact Information</h5>
                    <ul class="footer-links pe-auto">
                        <li class="d-flex align-items-start gap-2 text-light opacity-75">
                            <i class="fa-solid fa-location-dot mt-1"></i>
                            <span>123 Business Avenue, Tech Hub, New Delhi 110001</span>
                        </li>
                        <li class="d-flex align-items-center gap-2 text-light opacity-75 mt-3">
                            <i class="fa-solid fa-envelope"></i>
                            <span>support@pancardservices.local</span>
                        </li>
                        <li class="d-flex align-items-center gap-2 text-light opacity-75 mt-3">
                            <i class="fa-solid fa-phone"></i>
                            <span>+91 1800 123 4567</span>
                        </li>
                    </ul>
                </div>
                
                <div class="col-lg-3 mb-4">
                    <h5>Disclaimer</h5>
                    <div class="alert alert-warning py-2 px-3 fs-6 rounded border-0 bg-opacity-10 text-white" style="background-color: rgba(255,193,7,0.15);">
                        <i class="fa-solid fa-circle-info me-2 text-warning"></i>
                        This is a private service portal and is not affiliated with the official government portal. We act as a paid consultant.
                    </div>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p class="mb-0">&copy; 2023 PAN Card Services. All Rights Reserved.</p>
            </div>
        </div>
    </footer>

    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.css"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
