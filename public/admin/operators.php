<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

require_once '../config/database.php';

$success = '';
$error   = '';

// ── Add operator ─────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_operator') {
    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role     = $_POST['role'] ?? 'operator';

    if ($name && $email && $password) {
        $conn = getDBConnection();
        try {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt   = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $email, $hashed, $role])
                ? $success = "Operator '$name' added successfully."
                : $error   = "Email might already exist or database error.";
        } catch (Exception $e) {
            $error = "Database Error: " . $e->getMessage();
        }
    } else {
        $error = "All fields are required.";
    }
}

// ── Edit operator ─────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'edit_operator') {
    $editId   = (int)($_POST['edit_id'] ?? 0);
    $editName = trim($_POST['edit_name'] ?? '');
    $editRole = in_array($_POST['edit_role'] ?? '', ['operator','admin']) ? $_POST['edit_role'] : 'operator';
    $editPwd  = $_POST['edit_password'] ?? '';

    if ($editId && $editName) {
        $conn = getDBConnection();
        try {
            if ($editPwd !== '') {
                $stmt = $conn->prepare("UPDATE users SET name=?, role=?, password=? WHERE id=?");
                $stmt->execute([$editName, $editRole, password_hash($editPwd, PASSWORD_DEFAULT), $editId]);
            } else {
                $stmt = $conn->prepare("UPDATE users SET name=?, role=? WHERE id=?");
                $stmt->execute([$editName, $editRole, $editId]);
            }
            $success = "Operator updated successfully.";
        } catch (Exception $e) {
            $error = "Update Error: " . $e->getMessage();
        }
    } else {
        $error = "Name is required.";
    }
}

// ── Delete operator ───────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_operator') {
    $delId = (int)($_POST['del_id'] ?? 0);
    if ($delId && $delId !== (int)$_SESSION['user_id']) {
        $conn = getDBConnection();
        try {
            $stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND role != 'admin'");
            $stmt->execute([$delId]);
            $stmt->rowCount() > 0
                ? $success = "Operator deleted successfully."
                : $error   = "Cannot delete: operator not found or admin accounts cannot be deleted.";
        } catch (Exception $e) {
            $error = "Delete Error: " . $e->getMessage();
        }
    } else {
        $error = "Cannot delete your own account.";
    }
}


// Fetch existing operators (mock data or real if table exists)
$operators = [];
$conn = getDBConnection();
try {
    $stmt = $conn->query("SELECT id, name, email, role, created_at FROM users WHERE role IN ('admin', 'operator') ORDER BY id DESC");
    if ($stmt) {
        $operators = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Exception $e) {
    // If users table is not there, we'll just show an empty list
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Operators | Admin</title>

    <!-- Bootstrap 5 & FontAwesome & Fonts -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        body { font-family: 'Inter', sans-serif; background: #F8F9FA; }

        .admin-navbar { background: #0056D2; min-height: 60px; position: sticky; top: 0; z-index: 1030; box-shadow: 0 2px 10px rgba(0,86,210,0.25); }
        .admin-navbar .navbar-brand { font-weight: 800; font-size: 1.15rem; color: #fff !important; }

        .sidebar-offcanvas { width: 260px; background: #fff; }
        .sidebar-offcanvas .offcanvas-header { background: #0056D2; padding: 16px 20px; }
        .sidebar-offcanvas .offcanvas-title { color: #fff; font-weight: 700; font-size: 1rem; }
        .sidebar-offcanvas .btn-close { filter: invert(1); }

        @media (min-width: 992px) {
            .admin-layout { display: flex; }
            .sidebar-static {
                width: 240px; min-height: calc(100vh - 60px); background: #fff;
                box-shadow: 2px 0 10px rgba(0,0,0,0.06); flex-shrink: 0;
                position: sticky; top: 60px; height: calc(100vh - 60px); overflow-y: auto;
            }
            .main-content { flex: 1; min-width: 0; }
        }
        @media (max-width: 991.98px) { .sidebar-static { display: none; } }

        .sidebar-nav { padding: 12px 10px; }
        .sidebar-nav-item {
            display: flex; align-items: center; gap: 12px;
            padding: 11px 16px; border-radius: 10px;
            color: #4B5563; text-decoration: none;
            font-weight: 500; font-size: 0.9rem;
            margin-bottom: 3px; transition: all 0.2s ease;
        }
        .sidebar-nav-item i { font-size: 0.95rem; width: 18px; text-align: center; }
        .sidebar-nav-item:hover { background: #EBF3FF; color: #0056D2; }
        .sidebar-nav-item.active { background: #0056D2; color: #fff; box-shadow: 0 4px 12px rgba(0,86,210,0.3); }
        .sidebar-divider { border-top: 1px solid #F3F4F6; margin: 8px 16px; }

        .table-card { border: none; border-radius: 14px; box-shadow: 0 4px 15px rgba(0,0,0,0.07); overflow: hidden; }
        .table-card .card-header { background: #fff; border-bottom: 1px solid #F3F4F6; padding: 16px 20px; }
        .table thead th {
            background: #F8F9FA; font-size: 0.78rem; font-weight: 700;
            text-transform: uppercase; letter-spacing: 0.5px; color: #6B7280;
            border-bottom: 2px solid #E5E7EB; white-space: nowrap; padding: 12px 14px;
        }
        .table tbody td { padding: 12px 14px; vertical-align: middle; font-size: 0.875rem; }
    </style>
</head>
<body>

<!-- TOP NAVBAR -->
<nav class="navbar admin-navbar px-3">
    <div class="container-fluid px-0">
        <div class="d-flex align-items-center gap-2">
            <button class="btn btn-sm btn-outline-light d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarOffcanvas">
                <i class="fa-solid fa-bars"></i>
            </button>
            <a class="navbar-brand" href="dashboard.php">
                <i class="fa-solid fa-id-card-clip me-2"></i>PAN Admin
            </a>
        </div>
        <div class="d-flex align-items-center gap-3">
            <span class="text-white opacity-75 small d-none d-sm-inline">
                <i class="fa-solid fa-circle-user me-1"></i><?= htmlspecialchars($_SESSION['name'] ?? 'Admin') ?>
            </span>
            <a href="../logout.php" class="btn btn-sm btn-outline-light">
                <span class="d-none d-sm-inline"><i class="fa-solid fa-right-from-bracket me-1"></i> Logout</span>
                <i class="fa-solid fa-power-off d-sm-none"></i>
            </a>
        </div>
    </div>
</nav>

<!-- OFFCANVAS SIDEBAR -->
<div class="offcanvas offcanvas-start sidebar-offcanvas" tabindex="-1" id="sidebarOffcanvas">
    <div class="offcanvas-header">
        <span class="offcanvas-title"><i class="fa-solid fa-id-card-clip me-2"></i>PAN Admin</span>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body p-0">
        <?php include __DIR__ . '/partials/sidebar_nav.php'; ?>
    </div>
</div>

<!-- LAYOUT -->
<div class="admin-layout">
    <!-- Static Sidebar -->
    <div class="sidebar-static d-none d-lg-block">
        <?php include __DIR__ . '/partials/sidebar_nav.php'; ?>
    </div>

    <!-- Main Content -->
    <div class="main-content p-3 p-md-4">
        
        <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
            <div>
                <h4 class="fw-bold mb-0 text-dark">Manage Operators</h4>
                <p class="text-muted small mb-0">Add and manage staff access</p>
            </div>
            <button class="btn btn-primary btn-sm px-3 py-2 fw-semibold shadow-sm" data-bs-toggle="modal" data-bs-target="#addOperatorModal">
                <i class="fa-solid fa-plus me-1"></i> Add Operator
            </button>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success border-0 shadow-sm"><i class="fa-solid fa-check-circle me-2"></i><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger border-0 shadow-sm"><i class="fa-solid fa-triangle-exclamation me-2"></i><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <!-- Operators Table -->
        <div class="card table-card">
            <div class="card-header">
                <h6 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-users me-2 text-primary"></i>System Users</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Added On</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($operators)): ?>
                                <?php foreach ($operators as $op): ?>
                                <tr>
                                    <td><div class="fw-semibold text-dark"><?= htmlspecialchars($op['name']) ?></div></td>
                                    <td><?= htmlspecialchars($op['email']) ?></td>
                                    <td>
                                        <?php if ($op['role'] === 'admin'): ?>
                                            <span class="badge bg-primary px-2 py-1">Admin</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary px-2 py-1">Operator</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><small class="text-muted"><?= date('d M Y', strtotime($op['created_at'] ?? 'now')) ?></small></td>
                                    <td><span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1">Active</span></td>
                                    <td>
                                        <?php if ($op['role'] !== 'admin'): ?>
                                        <button class="btn btn-sm btn-outline-secondary me-1"
                                                onclick="openEditModal(<?= $op['id'] ?>, '<?= htmlspecialchars(addslashes($op['name'])) ?>', '<?= htmlspecialchars($op['email']) ?>', '<?= $op['role'] ?>')">
                                            <i class="fa-solid fa-pen"></i> Edit
                                        </button>
                                        <button class="btn btn-sm btn-outline-danger"
                                                onclick="confirmDelete(<?= $op['id'] ?>, '<?= htmlspecialchars(addslashes($op['name'])) ?>')">
                                            <i class="fa-solid fa-trash"></i> Delete
                                        </button>
                                        <?php else: ?>
                                        <span class="text-muted small"><i class="fa-solid fa-lock me-1"></i>Protected</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <!-- Fallback if table doesn't exist yet -->
                                <tr>
                                    <td><div class="fw-semibold text-dark">System Admin</div></td>
                                    <td>admin@instantepan.com</td>
                                    <td><span class="badge bg-primary px-2 py-1">Admin</span></td>
                                    <td><small class="text-muted">System Default</small></td>
                                    <td><span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1">Active</span></td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-secondary" disabled><i class="fa-solid fa-pen"></i></button>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
</div>

<!-- Add Operator Modal -->
<div class="modal fade" id="addOperatorModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="operators.php" class="modal-content border-0 shadow">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold">Add New Operator</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="action" value="add_operator">
                
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Full Name</label>
                    <input type="text" name="name" class="form-control" required placeholder="John Doe">
                </div>
                
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Email Address</label>
                    <input type="email" name="email" class="form-control" required placeholder="john@example.com">
                </div>
                
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Temporary Password</label>
                    <input type="password" name="password" class="form-control" required placeholder="Enter default password">
                </div>
                
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Role</label>
                    <select name="role" class="form-select">
                        <option value="operator">Operator (Read-only / Update Status)</option>
                        <option value="admin">Admin (Full Access)</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer border-top-0 pt-0">
                <button type="button" class="btn btn-light shadow-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary shadow-sm px-4">Add Operator</button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<!-- Edit Operator Modal -->
<div class="modal fade" id="editOperatorModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="operators.php" class="modal-content border-0 shadow">
            <input type="hidden" name="action" value="edit_operator">
            <input type="hidden" name="edit_id" id="editId">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-pen me-2 text-primary"></i>Edit Operator</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Full Name</label>
                    <input type="text" name="edit_name" id="editName" class="form-control" required placeholder="Full Name">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Email Address</label>
                    <input type="email" id="editEmail" class="form-control" readonly disabled>
                    <div class="form-text text-muted">Email cannot be changed.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Role</label>
                    <select name="edit_role" id="editRole" class="form-select">
                        <option value="operator">Operator</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">New Password <span class="text-muted">(leave blank to keep current)</span></label>
                    <input type="password" name="edit_password" class="form-control" placeholder="Enter new password or leave blank">
                </div>
            </div>
            <div class="modal-footer border-top-0 pt-0">
                <button type="button" class="btn btn-light shadow-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary shadow-sm px-4"><i class="fa-solid fa-save me-1"></i>Save Changes</button>
            </div>
        </form>
    </div>
</div>

<!-- Delete Confirm Modal -->
<div class="modal fade" id="deleteOperatorModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <form method="POST" action="operators.php" class="modal-content border-0 shadow">
            <input type="hidden" name="action" value="delete_operator">
            <input type="hidden" name="del_id" id="delId">
            <div class="modal-header border-bottom-0">
                <h5 class="modal-title fw-bold text-danger"><i class="fa-solid fa-triangle-exclamation me-2"></i>Delete Operator</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center">
                <p class="mb-1">Are you sure you want to delete</p>
                <p class="fw-bold fs-6" id="delName"></p>
                <small class="text-muted">This action cannot be undone.</small>
            </div>
            <div class="modal-footer border-top-0 justify-content-center gap-2">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-danger px-4"><i class="fa-solid fa-trash me-1"></i>Delete</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditModal(id, name, email, role) {
    document.getElementById('editId').value   = id;
    document.getElementById('editName').value = name;
    document.getElementById('editEmail').value = email;
    const sel = document.getElementById('editRole');
    for (let opt of sel.options) opt.selected = (opt.value === role);
    new bootstrap.Modal(document.getElementById('editOperatorModal')).show();
}
function confirmDelete(id, name) {
    document.getElementById('delId').value    = id;
    document.getElementById('delName').textContent = name;
    new bootstrap.Modal(document.getElementById('deleteOperatorModal')).show();
}
</script>
</body>
</html>
