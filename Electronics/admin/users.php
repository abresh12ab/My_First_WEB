<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

include_once '../config/database.php';
$database = new Database();
$db = $database->getConnection();

$action = $_GET['action'] ?? '';
$message = '';

// Handle actions
if ($_POST) {
    if ($_POST['action'] == 'add_user') {
        $username = trim($_POST['username']);
        $email = trim($_POST['email']);
        $password = $_POST['password'];
        $first_name = trim($_POST['first_name']);
        $last_name = trim($_POST['last_name']);
        $phone = trim($_POST['phone']);
        $role = $_POST['role'] ?? 'user';
        
        // Check if user exists
        $check_query = "SELECT id FROM users WHERE username = ? OR email = ?";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->execute([$username, $email]);
        
        if ($check_stmt->rowCount() > 0) {
            $message = '<div class="alert alert-error">Username or email already exists.</div>';
        } else {
            $query = "INSERT INTO users (username, email, password, first_name, last_name, phone, role) 
                      VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt = $db->prepare($query);
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            
            if ($stmt->execute([$username, $email, $password_hash, $first_name, $last_name, $phone, $role])) {
                $message = '<div class="alert alert-success">User added successfully.</div>';
            } else {
                $message = '<div class="alert alert-error">Failed to add user.</div>';
            }
        }
    } elseif ($_POST['action'] == 'edit_user') {
        $id = $_POST['user_id'];
        $username = trim($_POST['username']);
        $email = trim($_POST['email']);
        $first_name = trim($_POST['first_name']);
        $last_name = trim($_POST['last_name']);
        $phone = trim($_POST['phone']);
        $role = $_POST['role'];
        
        $query = "UPDATE users SET username = ?, email = ?, first_name = ?, last_name = ?, phone = ?, role = ? WHERE id = ?";
        $stmt = $db->prepare($query);
        
        if ($stmt->execute([$username, $email, $first_name, $last_name, $phone, $role, $id])) {
            $message = '<div class="alert alert-success">User updated successfully.</div>';
        } else {
            $message = '<div class="alert alert-error">Failed to update user.</div>';
        }
    }
}

// Handle delete
if ($action == 'delete' && isset($_GET['id'])) {
    $id = $_GET['id'];
    
    // Prevent admin from deleting themselves
    if ($id == $_SESSION['admin_id']) {
        $message = '<div class="alert alert-error">You cannot delete your own account.</div>';
    } else {
        $query = "DELETE FROM users WHERE id = ?";
        $stmt = $db->prepare($query);
        
        if ($stmt->execute([$id])) {
            $message = '<div class="alert alert-success">User deleted successfully.</div>';
        } else {
            $message = '<div class="alert alert-error">Failed to delete user.</div>';
        }
    }
}

// Get user for editing
$edit_user = null;
if ($action == 'edit' && isset($_GET['id'])) {
    $id = $_GET['id'];
    $query = "SELECT * FROM users WHERE id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$id]);
    $edit_user = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Get all users
$users = [];
try {
    $query = "SELECT * FROM users ORDER BY id DESC";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $message = '<div class="alert alert-error">Error loading users: ' . $e->getMessage() . '</div>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - Abyssinia Electronics</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        :root {
            --primary: #3a86ff;
            --primary-dark: #2a75f0;
            --secondary: #8338ec;
            --success: #06d6a0;
            --danger: #ff6b6b;
            --warning: #ffd166;
            --dark: #1a1f36;
            --light: #f8f9fa;
            --gray: #6c757d;
            --border: #e1e5e9;
            --text-light: #6c757d;
            --card-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            --hover-shadow: 0 15px 40px rgba(0, 0, 0, 0.12);
        }

        body {
            background: linear-gradient(135deg, #f5f7fb 0%, #e4edf5 100%);
            color: var(--dark);
            min-height: 100vh;
        }

        .admin-main {
            padding: 30px;
        }

        .admin-container {
            max-width: 1400px;
            margin: 0 auto;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding: 20px 0;
        }

        .admin-title {
            font-size: 2.2rem;
            font-weight: 700;
            color: var(--dark);
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-size: 0.95rem;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(58, 134, 255, 0.4);
        }

        .btn-secondary {
            background: var(--gray);
            color: white;
        }

        .btn-secondary:hover {
            background: #5a6268;
            transform: translateY(-2px);
        }

        .btn-danger {
            background: linear-gradient(135deg, var(--danger) 0%, #e63946 100%);
            color: white;
        }

        .btn-danger:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(255, 107, 107, 0.4);
        }

        .btn-sm {
            padding: 8px 16px;
            font-size: 0.85rem;
            border-radius: 8px;
        }

        .alert {
            padding: 16px 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            font-weight: 500;
            box-shadow: var(--card-shadow);
            border-left: 4px solid transparent;
        }

        .alert-success {
            background: white;
            color: var(--success);
            border-left-color: var(--success);
            box-shadow: 0 5px 20px rgba(6, 214, 160, 0.15);
        }

        .alert-error {
            background: white;
            color: var(--danger);
            border-left-color: var(--danger);
            box-shadow: 0 5px 20px rgba(255, 107, 107, 0.15);
        }

        /* Form Card */
        .form-card {
            background: white;
            border-radius: 16px;
            box-shadow: var(--card-shadow);
            margin-bottom: 30px;
            overflow: hidden;
            transform: translateY(20px);
            opacity: 0;
            height: 0;
            transition: all 0.4s ease;
        }

        .form-card.active {
            transform: translateY(0);
            opacity: 1;
            height: auto;
        }

        .card-header {
            padding: 24px 30px;
            border-bottom: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
        }

        .card-header h3 {
            font-size: 1.4rem;
            font-weight: 600;
            color: var(--dark);
        }

        .close-btn {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--gray);
            transition: color 0.3s;
            width: 35px;
            height: 35px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .close-btn:hover {
            background: var(--border);
            color: var(--danger);
        }

        .card-body {
            padding: 30px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 8px;
            font-size: 0.95rem;
        }

        .form-group input,
        .form-group select {
            padding: 14px 16px;
            border: 2px solid var(--border);
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: white;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(58, 134, 255, 0.1);
            transform: translateY(-1px);
        }

        .form-actions {
            display: flex;
            gap: 15px;
            justify-content: flex-end;
            padding-top: 20px;
            border-top: 1px solid var(--border);
        }

        /* Data Card */
        .data-card {
            background: white;
            border-radius: 16px;
            box-shadow: var(--card-shadow);
            overflow: hidden;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .data-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--hover-shadow);
        }

        .card-actions {
            display: flex;
            gap: 15px;
            align-items: center;
        }

        .search-box {
            position: relative;
        }

        .search-box i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gray);
        }

        .search-input {
            padding: 12px 16px 12px 45px;
            border: 2px solid var(--border);
            border-radius: 10px;
            font-size: 0.95rem;
            min-width: 250px;
            transition: all 0.3s ease;
        }

        .search-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(58, 134, 255, 0.1);
        }

        /* Table Styles */
        .data-table {
            width: 100%;
            border-collapse: collapse;
        }

        .data-table th {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            color: var(--dark);
            font-weight: 600;
            font-size: 0.9rem;
            padding: 18px 16px;
            text-align: left;
            border-bottom: 2px solid var(--border);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .data-table td {
            padding: 16px;
            border-bottom: 1px solid var(--border);
            color: var(--dark);
        }

        .data-table tr {
            transition: background-color 0.3s ease;
        }

        .data-table tr:hover {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
        }

        .role-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .role-admin {
            background: linear-gradient(135deg, #ffd166 0%, #ffb400 100%);
            color: #856404;
        }

        .role-user {
            background: linear-gradient(135deg, #e7f7ef 0%, #b8f5d8 100%);
            color: #155724;
        }

        .action-buttons {
            display: flex;
            gap: 8px;
        }

        /* Responsive Design */
        @media (max-width: 1024px) {
            .admin-main {
                padding: 20px;
            }
            
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .page-header {
                flex-direction: column;
                gap: 20px;
                align-items: flex-start;
            }
        }

        @media (max-width: 768px) {
            .card-body {
                padding: 20px;
            }
            
            .data-table {
                display: block;
                overflow-x: auto;
                white-space: nowrap;
            }
            
            .search-input {
                min-width: 200px;
            }
            
            .admin-title {
                font-size: 1.8rem;
            }
            
            .card-actions {
                flex-direction: column;
                gap: 15px;
                align-items: stretch;
            }
            
            .search-input {
                width: 100%;
            }
        }

        @media (max-width: 480px) {
            .admin-main {
                padding: 15px;
            }
            
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .action-buttons {
                flex-direction: column;
            }
        }

        /* Animation for table rows */
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .data-table tbody tr {
            animation: fadeIn 0.5s ease forwards;
        }

        .data-table tbody tr:nth-child(1) { animation-delay: 0.1s; }
        .data-table tbody tr:nth-child(2) { animation-delay: 0.2s; }
        .data-table tbody tr:nth-child(3) { animation-delay: 0.3s; }
        .data-table tbody tr:nth-child(4) { animation-delay: 0.4s; }
        .data-table tbody tr:nth-child(5) { animation-delay: 0.5s; }
        .data-table tbody tr:nth-child(6) { animation-delay: 0.6s; }

        /* Loading animation */
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255,255,255,.3);
            border-radius: 50%;
            border-top-color: #fff;
            animation: spin 1s ease-in-out infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* Empty state */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: var(--gray);
        }

        .empty-state i {
            font-size: 4rem;
            margin-bottom: 20px;
            color: var(--border);
        }

        .empty-state h3 {
            font-size: 1.5rem;
            margin-bottom: 10px;
            color: var(--dark);
        }

        .empty-state p {
            margin-bottom: 25px;
        }
    </style>
</head>
<body>
    <!-- Simple Header -->
    <div style="background: white; padding: 15px 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 20px;">
        <div style="display: flex; justify-content: space-between; align-items: center; max-width: 1400px; margin: 0 auto;">
            <div style="display: flex; align-items: center; gap: 15px;">
                <h2 style="color: var(--primary); margin: 0;">Abyssinia Electronics</h2>
                <span style="color: var(--gray);">User Management</span>
            </div>
            <div style="display: flex; align-items: center; gap: 15px;">
                <span>Welcome, <?php echo $_SESSION['admin_name'] ?? 'Admin'; ?></span>
                <a href="dashboard.php" style="color: var(--primary); text-decoration: none; margin-right: 15px;">Dashboard</a>
                <a href="logout.php" style="color: var(--danger); text-decoration: none;">Logout</a>
            </div>
        </div>
    </div>
    
    <main class="admin-main">
        <div class="admin-container">
            <div class="page-header">
                <h1 class="admin-title">User Management</h1>
                <button class="btn btn-primary" onclick="toggleUserForm()">
                    <i class="fas fa-plus"></i> Add New User
                </button>
            </div>
            
            <?php echo $message; ?>
            
            <!-- Add/Edit User Form -->
            <div class="form-card <?php echo ($action == 'edit' || isset($_POST['action'])) ? 'active' : ''; ?>" id="userForm">
                <div class="card-header">
                    <h3><?php echo $edit_user ? 'Edit User' : 'Add New User'; ?></h3>
                    <button class="close-btn" onclick="toggleUserForm()">&times;</button>
                </div>
                <div class="card-body">
                    <form method="POST" action="users.php" id="userFormElement">
                        <?php if ($edit_user): ?>
                            <input type="hidden" name="action" value="edit_user">
                            <input type="hidden" name="user_id" value="<?php echo $edit_user['id']; ?>">
                        <?php else: ?>
                            <input type="hidden" name="action" value="add_user">
                        <?php endif; ?>
                        
                        <div class="form-grid">
                            <div class="form-group">
                                <label>Username *</label>
                                <input type="text" name="username" value="<?php echo $edit_user ? htmlspecialchars($edit_user['username']) : ''; ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Email *</label>
                                <input type="email" name="email" value="<?php echo $edit_user ? htmlspecialchars($edit_user['email']) : ''; ?>" required>
                            </div>
                            <div class="form-group">
                                <label>First Name *</label>
                                <input type="text" name="first_name" value="<?php echo $edit_user ? htmlspecialchars($edit_user['first_name']) : ''; ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Last Name *</label>
                                <input type="text" name="last_name" value="<?php echo $edit_user ? htmlspecialchars($edit_user['last_name']) : ''; ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Phone</label>
                                <input type="tel" name="phone" value="<?php echo $edit_user ? htmlspecialchars($edit_user['phone']) : ''; ?>">
                            </div>
                            <div class="form-group">
                                <label>Role</label>
                                <select name="role">
                                    <option value="user" <?php echo ($edit_user && $edit_user['role'] == 'user') ? 'selected' : ''; ?>>User</option>
                                    <option value="admin" <?php echo ($edit_user && $edit_user['role'] == 'admin') ? 'selected' : ''; ?>>Admin</option>
                                </select>
                            </div>
                            <?php if (!$edit_user): ?>
                            <div class="form-group">
                                <label>Password *</label>
                                <input type="password" name="password" required id="password" minlength="8">
                                <div style="margin-top: 5px; font-size: 0.8rem; color: var(--gray);">
                                    <i class="fas fa-info-circle"></i> Minimum 8 characters
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="form-actions">
                            <button type="button" class="btn btn-secondary" onclick="toggleUserForm()">Cancel</button>
                            <button type="submit" class="btn btn-primary" id="submitBtn">
                                <?php echo $edit_user ? 'Update User' : 'Add User'; ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Users Table -->
            <div class="data-card">
                <div class="card-header">
                    <h3>All Users</h3>
                    <div class="card-actions">
                        <div class="search-box">
                            <i class="fas fa-search"></i>
                            <input type="text" id="searchUsers" placeholder="Search users..." class="search-input">
                        </div>
                        <span class="btn btn-sm btn-secondary">
                            <i class="fas fa-users"></i> Total: <?php echo count($users); ?>
                        </span>
                    </div>
                </div>
                <div class="card-body">
                    <?php if (empty($users)): ?>
                        <div class="empty-state">
                            <i class="fas fa-users"></i>
                            <h3>No Users Found</h3>
                            <p>Get started by adding your first user.</p>
                            <button class="btn btn-primary" onclick="toggleUserForm()">
                                <i class="fas fa-plus"></i> Add User
                            </button>
                        </div>
                    <?php else: ?>
                        <table class="data-table" id="usersTable">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Username</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Phone</th>
                                    <th>Role</th>
                                    <th>Registered</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $user): ?>
                                <tr>
                                    <td><strong>#<?php echo $user['id']; ?></strong></td>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 10px;">
                                            <div class="user-avatar" style="width: 35px; height: 35px; background: <?php echo $user['role'] == 'admin' ? 'var(--warning)' : 'var(--primary)'; ?>; color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 600; font-size: 0.8rem;">
                                                <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
                                            </div>
                                            <?php echo htmlspecialchars($user['username']); ?>
                                            <?php if ($user['id'] == $_SESSION['admin_id']): ?>
                                                <span style="color: var(--primary); font-size: 0.7rem;">(You)</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></td>
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td><?php echo $user['phone'] ? htmlspecialchars($user['phone']) : '<span style="color: var(--gray);">N/A</span>'; ?></td>
                                    <td>
                                        <span class="role-badge role-<?php echo $user['role']; ?>">
                                            <i class="fas fa-<?php echo $user['role'] == 'admin' ? 'crown' : 'user'; ?>"></i>
                                            <?php echo ucfirst($user['role']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M j, Y', strtotime($user['created_at'] ?? 'now')); ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="users.php?action=edit&id=<?php echo $user['id']; ?>" class="btn btn-sm btn-primary" title="Edit User">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <?php if ($user['id'] != $_SESSION['admin_id']): ?>
                                                <a href="users.php?action=delete&id=<?php echo $user['id']; ?>" class="btn btn-sm btn-danger" 
                                                   onclick="return confirm('Are you sure you want to delete this user?')" title="Delete User">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            <?php else: ?>
                                                <button class="btn btn-sm btn-secondary" disabled title="Cannot delete your own account">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>
    
    <script>
        function toggleUserForm() {
            const form = document.getElementById('userForm');
            form.classList.toggle('active');
            
            if (!form.classList.contains('active')) {
                // Reset form when closing
                setTimeout(() => {
                    window.location.href = 'users.php';
                }, 400);
            }
        }
        
        // Search functionality
        document.getElementById('searchUsers').addEventListener('input', function(e) {
            const searchTerm = e.target.value.toLowerCase();
            const rows = document.querySelectorAll('#usersTable tbody tr');
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchTerm) ? '' : 'none';
            });
        });

        // Form submission loading state
        document.getElementById('userFormElement')?.addEventListener('submit', function() {
            const submitBtn = document.getElementById('submitBtn');
            if (submitBtn) {
                submitBtn.innerHTML = '<div class="loading"></div> Processing...';
                submitBtn.disabled = true;
            }
        });

        // Auto-show form if there are validation errors
        document.addEventListener('DOMContentLoaded', function() {
            <?php if ($action == 'edit' || isset($_POST['action'])): ?>
                document.getElementById('userForm').classList.add('active');
            <?php endif; ?>

            // Add animations to table rows
            const tableRows = document.querySelectorAll('#usersTable tbody tr');
            tableRows.forEach((row, index) => {
                row.style.animationDelay = `${index * 0.1}s`;
            });

            // Password strength indicator for new users
            const passwordInput = document.getElementById('password');
            if (passwordInput) {
                passwordInput.addEventListener('input', function() {
                    const password = this.value;
                    const strengthIndicator = document.getElementById('password-strength') || createStrengthIndicator();
                    
                    let strength = 'Weak';
                    let color = 'var(--danger)';
                    
                    if (password.length >= 12) {
                        strength = 'Very Strong';
                        color = 'var(--success)';
                    } else if (password.length >= 8) {
                        strength = 'Strong';
                        color = 'var(--success)';
                    } else if (password.length >= 6) {
                        strength = 'Medium';
                        color = 'var(--warning)';
                    }
                    
                    strengthIndicator.textContent = `Strength: ${strength}`;
                    strengthIndicator.style.color = color;
                });
                
                function createStrengthIndicator() {
                    const indicator = document.createElement('div');
                    indicator.id = 'password-strength';
                    indicator.style.marginTop = '5px';
                    indicator.style.fontSize = '0.8rem';
                    indicator.style.fontWeight = '600';
                    passwordInput.parentNode.appendChild(indicator);
                    return indicator;
                }
            }
        });

        // Add hover effects to cards
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.data-card');
            cards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-5px)';
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });
        });
    </script>
</body>
</html>