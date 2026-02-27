<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Track Status | PAN Card Services</title>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-light">

    <!-- Header / Navbar -->
    <nav class="navbar navbar-expand-lg bg-white shadow-sm mb-4">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2" href="index.php">
                <i class="fa-solid fa-id-card text-primary-blue"></i>
                PAN Services
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-lg-center gap-2">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="track.php">Track Status</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mb-5" style="min-height: 60vh;">
        <div class="row justify-content-center">
            <div class="col-lg-6 col-md-8">
                <div class="card shadow border-0 rounded-4">
                    <div class="card-body p-4 p-md-5">
                        <div class="text-center mb-4">
                            <div class="d-inline-block bg-light-blue p-3 rounded-circle mb-3">
                                <i class="fa-solid fa-satellite-dish text-primary-blue fs-1"></i>
                            </div>
                            <h3 class="fw-bold">Track Application</h3>
                            <p class="text-muted">Enter your details to check the live status</p>
                        </div>

                        <form id="trackForm">
                            <div class="mb-3">
                                <label for="ack_no" class="form-label fw-semibold">Acknowledgment Number</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-white"><i class="fa-solid fa-hashtag text-muted"></i></span>
                                    <input type="text" class="form-control border-start-0 ps-0" id="ack_no" name="ack_no" placeholder="PAN-YYYYMMDD-XXXXXX" required>
                                </div>
                            </div>

                            <div class="mb-4">
                                <label for="mobile" class="form-label fw-semibold">Registered Mobile Number</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-white"><i class="fa-solid fa-phone text-muted"></i></span>
                                    <input type="tel" class="form-control border-start-0 ps-0" id="mobile" name="mobile" placeholder="10-digit mobile number" required>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary w-100 py-2 rounded-pill fw-bold shadow-sm" id="trackBtn">
                                Check Status
                            </button>
                        </form>

                        <!-- Tracking Result Container -->
                        <div id="trackResult" class="d-none"></div>

                    </div>
                    <div class="card-footer bg-white text-center py-3 border-top-0 rounded-bottom-4">
                        <small class="text-muted"><i class="fa-solid fa-shield-halved me-1 text-success"></i> Information is securely handled.</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom JS -->
    <script src="assets/js/main.js"></script>
</body>
</html>
