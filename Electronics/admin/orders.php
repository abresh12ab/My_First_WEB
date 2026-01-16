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

// Handle status update
if ($_POST && $_POST['action'] == 'update_status') {
    $order_id = $_POST['order_id'];
    $status = $_POST['status'];
    
    $query = "UPDATE orders SET status = ? WHERE id = ?";
    $stmt = $db->prepare($query);
    
    if ($stmt->execute([$status, $order_id])) {
        $message = '<div class="alert alert-success">Order status updated successfully.</div>';
    } else {
        $message = '<div class="alert alert-error">Failed to update order status.</div>';
    }
}

// Get order for viewing
$view_order = null;
if ($action == 'view' && isset($_GET['id'])) {
    $id = $_GET['id'];
    
    try {
        // Get order details
        $query = "SELECT o.*, u.first_name, u.last_name, u.email, u.phone 
                  FROM orders o 
                  JOIN users u ON o.user_id = u.id 
                  WHERE o.id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$id]);
        $view_order = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($view_order) {
            // Get order items
            $query = "SELECT oi.*, p.name, p.image_url 
                      FROM order_items oi 
                      JOIN products p ON oi.product_id = p.id 
                      WHERE oi.order_id = ?";
            $stmt = $db->prepare($query);
            $stmt->execute([$id]);
            $view_order['items'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (PDOException $e) {
        $message = '<div class="alert alert-error">Error loading order details: ' . $e->getMessage() . '</div>';
    }
}

// Get all orders with user information
$orders = [];
$order_stats = [
    'pending' => 0,
    'processing' => 0,
    'completed' => 0,
    'cancelled' => 0,
    'total' => 0
];

try {
    $query = "SELECT o.*, u.first_name, u.last_name 
              FROM orders o 
              JOIN users u ON o.user_id = u.id 
              ORDER BY o.created_at DESC";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calculate order statistics
    $order_stats['total'] = count($orders);
    foreach ($orders as $order) {
        if (isset($order_stats[$order['status']])) {
            $order_stats[$order['status']]++;
        }
    }
} catch (PDOException $e) {
    $message = '<div class="alert alert-error">Error loading orders: ' . $e->getMessage() . '</div>';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Management - Abyssinia Electronics</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* CSS Variables */
        :root {
            --primary: #3a86ff;
            --secondary: #8338ec;
            --success: #06d6a0;
            --warning: #ffd166;
            --danger: #ff6b6b;
            --dark: #2d3748;
            --gray: #718096;
            --light: #f7fafc;
            --border: #e2e8f0;
            --card-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --hover-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }

        /* Base Styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f7fa;
            color: var(--dark);
            line-height: 1.6;
        }

        /* Button Styles */
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 0.9rem;
        }

        .btn-primary {
            background: var(--primary);
            color: white;
        }

        .btn-primary:hover {
            background: #2563eb;
            transform: translateY(-2px);
        }

        .btn-secondary {
            background: var(--gray);
            color: white;
        }

        .btn-secondary:hover {
            background: #4a5568;
        }

        .btn-danger {
            background: var(--danger);
            color: white;
        }

        .btn-sm {
            padding: 8px 16px;
            font-size: 0.85rem;
        }

        /* Alert Styles */
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
        }

        .alert-success {
            background: rgba(6, 214, 160, 0.1);
            color: var(--success);
            border-left: 4px solid var(--success);
        }

        .alert-error {
            background: rgba(255, 107, 107, 0.1);
            color: var(--danger);
            border-left: 4px solid var(--danger);
        }

        .admin-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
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
            background: linear-gradient(135deg, var(--dark) 0%, var(--primary) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .order-stats {
            display: flex;
            gap: 15px;
            font-size: 0.9rem;
        }

        .order-stats span {
            padding: 6px 12px;
            border-radius: 8px;
            font-weight: 600;
        }

        .stat-pending {
            background: rgba(255, 209, 102, 0.1);
            color: #856404;
        }

        .stat-processing {
            background: rgba(58, 134, 255, 0.1);
            color: var(--primary);
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 16px;
            box-shadow: var(--card-shadow);
            display: flex;
            align-items: center;
            gap: 15px;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--hover-shadow);
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            color: white;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
        }

        .stat-info h3 {
            font-size: 1.8rem;
            margin-bottom: 5px;
            color: var(--dark);
            font-weight: 700;
        }

        .stat-info p {
            color: var(--gray);
            font-size: 0.9rem;
        }

        /* Card Styles */
        .card {
            background: white;
            border-radius: 20px;
            box-shadow: var(--card-shadow);
            overflow: hidden;
            margin-bottom: 30px;
        }

        .card-header {
            padding: 25px 30px;
            border-bottom: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
        }

        .card-header h3 {
            font-size: 1.3rem;
            color: var(--dark);
            margin: 0;
            font-weight: 600;
        }

        .card-actions {
            display: flex;
            gap: 15px;
            align-items: center;
        }

        .card-body {
            padding: 30px;
        }

        /* Search Box */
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
            border-radius: 12px;
            font-size: 0.95rem;
            min-width: 300px;
            transition: all 0.3s ease;
        }

        .search-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(58, 134, 255, 0.1);
        }

        .filter-buttons {
            display: flex;
            gap: 8px;
        }

        /* Table Styles */
        .orders-table-container {
            overflow-x: auto;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 800px;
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

        .customer-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .customer-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .amount {
            font-weight: 600;
            color: var(--primary);
            font-size: 1.1rem;
        }

        .status-badge {
            padding: 8px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .status-pending {
            background: rgba(255, 209, 102, 0.1);
            color: #856404;
            border: 1px solid rgba(255, 209, 102, 0.3);
        }

        .status-processing {
            background: rgba(58, 134, 255, 0.1);
            color: var(--primary);
            border: 1px solid rgba(58, 134, 255, 0.3);
        }

        .status-completed {
            background: rgba(6, 214, 160, 0.1);
            color: var(--success);
            border: 1px solid rgba(6, 214, 160, 0.3);
        }

        .status-cancelled {
            background: rgba(255, 107, 107, 0.1);
            color: var(--danger);
            border: 1px solid rgba(255, 107, 107, 0.3);
        }

        .order-date {
            display: flex;
            flex-direction: column;
        }

        .order-date small {
            color: var(--gray);
            font-size: 0.8rem;
        }

        .action-buttons {
            display: flex;
            gap: 8px;
        }

        /* Empty State */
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

        /* Modal Styles */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.6);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 2000;
            padding: 20px;
            backdrop-filter: blur(5px);
        }

        .modal-overlay.active {
            display: flex;
        }

        .modal {
            background: white;
            border-radius: 20px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            max-width: 900px;
            width: 100%;
            max-height: 90vh;
            overflow-y: auto;
            animation: modalSlideIn 0.3s ease;
        }

        @keyframes modalSlideIn {
            from {
                opacity: 0;
                transform: translateY(-30px) scale(0.9);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .modal-header {
            padding: 25px 30px;
            border-bottom: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
        }

        .modal-header h3 {
            font-size: 1.4rem;
            color: var(--dark);
            margin: 0;
        }

        .close-btn {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--gray);
            transition: color 0.3s;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .close-btn:hover {
            background: var(--border);
            color: var(--danger);
        }

        .modal-body {
            padding: 30px;
        }

        .modal-footer {
            padding: 25px 30px;
            border-top: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
        }

        /* Order Details Grid */
        .order-details-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
        }

        .detail-card {
            background: white;
            padding: 25px;
            border-radius: 16px;
            box-shadow: var(--card-shadow);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .detail-card.full-width {
            grid-column: 1 / -1;
        }

        .detail-card h4 {
            font-size: 1.1rem;
            margin-bottom: 20px;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .detail-card h4 i {
            color: var(--primary);
        }

        .detail-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 15px;
        }

        .detail-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid var(--border);
        }

        .detail-item:last-child {
            border-bottom: none;
        }

        .detail-item label {
            font-weight: 600;
            color: var(--dark);
        }

        .amount-large {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--primary);
        }

        .address p {
            margin-bottom: 8px;
        }

        .text-muted {
            color: var(--gray);
            font-style: italic;
        }

        /* Order Items */
        .order-items {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .order-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px;
            border-radius: 12px;
            background: rgba(58, 134, 255, 0.05);
            transition: background-color 0.3s ease;
        }

        .order-item:hover {
            background: rgba(58, 134, 255, 0.1);
        }

        .item-image {
            width: 60px;
            height: 60px;
            border-radius: 10px;
            overflow: hidden;
            flex-shrink: 0;
        }

        .item-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .no-image-small {
            width: 100%;
            height: 100%;
            background: var(--border);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--gray);
        }

        .item-details {
            flex: 1;
        }

        .item-details h5 {
            margin-bottom: 8px;
            color: var(--dark);
            font-size: 1rem;
        }

        .item-meta {
            display: flex;
            gap: 15px;
            font-size: 0.9rem;
            color: var(--gray);
        }

        .item-total {
            font-weight: 600;
            color: var(--primary);
        }

        .status-form {
            display: flex;
            gap: 15px;
            align-items: center;
        }

        .status-select {
            padding: 10px 15px;
            border: 2px solid var(--border);
            border-radius: 10px;
            font-size: 0.95rem;
            background: white;
            transition: all 0.3s ease;
        }

        .status-select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(58, 134, 255, 0.1);
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .order-details-grid {
                grid-template-columns: 1fr;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .page-header {
                flex-direction: column;
                gap: 20px;
                align-items: flex-start;
            }
            
            .header-actions {
                width: 100%;
                justify-content: space-between;
            }
            
            .order-stats {
                flex-wrap: wrap;
            }
            
            .card-actions {
                flex-direction: column;
                gap: 15px;
                align-items: stretch;
            }
            
            .search-input {
                min-width: auto;
                width: 100%;
            }
            
            .filter-buttons {
                justify-content: center;
            }
            
            .modal {
                margin: 20px;
                max-height: calc(100vh - 40px);
            }
            
            .modal-footer {
                flex-direction: column;
                gap: 15px;
            }
            
            .status-form {
                width: 100%;
                justify-content: space-between;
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

        .fade-in {
            animation: fadeIn 0.5s ease forwards;
        }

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
    </style>
</head>
<body>
    <!-- Simple Header -->
    <div style="background: white; padding: 15px 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 20px;">
        <div style="display: flex; justify-content: space-between; align-items: center; max-width: 1400px; margin: 0 auto;">
            <div style="display: flex; align-items: center; gap: 15px;">
                <h2 style="color: var(--primary); margin: 0;">Abyssinia Electronics</h2>
                <span style="color: var(--gray);">Order Management</span>
            </div>
            <div style="display: flex; align-items: center; gap: 15px;">
                <span>Welcome, <?php echo $_SESSION['admin_name'] ?? 'Admin'; ?></span>
                <a href="dashboard.php" style="color: var(--primary); text-decoration: none; margin-right: 15px;">Dashboard</a>
                <a href="logout.php" style="color: var(--danger); text-decoration: none;">Logout</a>
            </div>
        </div>
    </div>
    
    <div class="admin-container">
        <div class="page-header">
            <h1 class="admin-title">Order Management</h1>
            <div class="header-actions">
                <div class="order-stats">
                    <span>Total: <?php echo $order_stats['total']; ?></span>
                    <span class="stat-pending">Pending: <?php echo $order_stats['pending']; ?></span>
                    <span class="stat-processing">Processing: <?php echo $order_stats['processing']; ?></span>
                </div>
            </div>
        </div>
        
        <?php echo $message; ?>
        
        <!-- Order Stats Overview -->
        <div class="stats-grid">
            <div class="stat-card" onclick="filterOrders('pending')">
                <div class="stat-icon" style="background: linear-gradient(135deg, #ffd166 0%, #ffb400 100%);">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $order_stats['pending']; ?></h3>
                    <p>Pending Orders</p>
                </div>
            </div>
            
            <div class="stat-card" onclick="filterOrders('processing')">
                <div class="stat-icon" style="background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);">
                    <i class="fas fa-cog"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $order_stats['processing']; ?></h3>
                    <p>Processing</p>
                </div>
            </div>
            
            <div class="stat-card" onclick="filterOrders('completed')">
                <div class="stat-icon" style="background: linear-gradient(135deg, var(--success) 0%, #04b48c 100%);">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $order_stats['completed']; ?></h3>
                    <p>Completed</p>
                </div>
            </div>
            
            <div class="stat-card" onclick="filterOrders('cancelled')">
                <div class="stat-icon" style="background: linear-gradient(135deg, var(--danger) 0%, #e63946 100%);">
                    <i class="fas fa-times-circle"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $order_stats['cancelled']; ?></h3>
                    <p>Cancelled</p>
                </div>
            </div>
        </div>

        <!-- Orders Table -->
        <div class="card">
            <div class="card-header">
                <h3>All Orders</h3>
                <div class="card-actions">
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" id="searchOrders" placeholder="Search orders..." class="search-input">
                    </div>
                    <div class="filter-buttons">
                        <button class="btn btn-sm btn-secondary active" onclick="filterOrders('all')">All</button>
                        <button class="btn btn-sm btn-secondary" onclick="filterOrders('pending')">Pending</button>
                        <button class="btn btn-sm btn-secondary" onclick="filterOrders('processing')">Processing</button>
                        <button class="btn btn-sm btn-secondary" onclick="filterOrders('completed')">Completed</button>
                        <button class="btn btn-sm btn-secondary" onclick="filterOrders('cancelled')">Cancelled</button>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <?php if (empty($orders)): ?>
                    <div class="empty-state">
                        <i class="fas fa-shopping-cart"></i>
                        <h3>No Orders Found</h3>
                        <p>There are no orders in the system yet.</p>
                    </div>
                <?php else: ?>
                    <div class="orders-table-container">
                        <table class="data-table" id="ordersTable">
                            <thead>
                                <tr>
                                    <th>Order ID</th>
                                    <th>Customer</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($orders as $order): ?>
                                <tr data-status="<?php echo $order['status']; ?>">
                                    <td>
                                        <div class="order-id">
                                            <strong>#<?php echo $order['id']; ?></strong>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="customer-info">
                                            <div class="customer-avatar">
                                                <?php echo strtoupper(substr($order['first_name'] ?? 'U', 0, 1)); ?>
                                            </div>
                                            <div class="customer-details">
                                                <strong><?php echo htmlspecialchars(($order['first_name'] ?? 'Unknown') . ' ' . ($order['last_name'] ?? 'User')); ?></strong>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="amount">ETB <?php echo number_format($order['total_amount'] ?? 0, 0); ?></div>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?php echo $order['status']; ?>">
                                            <i class="fas fa-<?php 
                                                switch($order['status']) {
                                                    case 'pending': echo 'clock'; break;
                                                    case 'processing': echo 'cog'; break;
                                                    case 'completed': echo 'check'; break;
                                                    case 'cancelled': echo 'times'; break;
                                                    default: echo 'circle';
                                                }
                                            ?>"></i>
                                            <?php echo ucfirst($order['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="order-date">
                                            <?php echo date('M j, Y', strtotime($order['created_at'] ?? 'now')); ?>
                                            <small><?php echo date('g:i A', strtotime($order['created_at'] ?? 'now')); ?></small>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="orders.php?action=view&id=<?php echo $order['id']; ?>" class="btn btn-sm btn-primary" title="View Details">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <button class="btn btn-sm btn-secondary" onclick="quickUpdateStatus(<?php echo $order['id']; ?>)" title="Quick Update">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Order Details Modal -->
    <?php if ($action == 'view' && $view_order): ?>
    <div class="modal-overlay active" id="orderModal">
        <div class="modal">
            <div class="modal-header">
                <h3>Order #<?php echo $view_order['id']; ?></h3>
                <button class="close-btn" onclick="closeModal()">&times;</button>
            </div>
            <div class="modal-body">
                <div class="order-details-grid">
                    <!-- Customer Information -->
                    <div class="detail-card">
                        <h4><i class="fas fa-user"></i> Customer Information</h4>
                        <div class="detail-grid">
                            <div class="detail-item">
                                <label>Name:</label>
                                <span><?php echo htmlspecialchars($view_order['first_name'] . ' ' . $view_order['last_name']); ?></span>
                            </div>
                            <div class="detail-item">
                                <label>Email:</label>
                                <span><?php echo htmlspecialchars($view_order['email']); ?></span>
                            </div>
                            <div class="detail-item">
                                <label>Phone:</label>
                                <span><?php echo htmlspecialchars($view_order['phone'] ?? 'N/A'); ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Order Information -->
                    <div class="detail-card">
                        <h4><i class="fas fa-receipt"></i> Order Information</h4>
                        <div class="detail-grid">
                            <div class="detail-item">
                                <label>Order Date:</label>
                                <span><?php echo date('M j, Y g:i A', strtotime($view_order['created_at'])); ?></span>
                            </div>
                            <div class="detail-item">
                                <label>Status:</label>
                                <span class="status-badge status-<?php echo $view_order['status']; ?>">
                                    <?php echo ucfirst($view_order['status']); ?>
                                </span>
                            </div>
                            <div class="detail-item">
                                <label>Total Amount:</label>
                                <span class="amount-large">ETB <?php echo number_format($view_order['total_amount'], 0); ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Shipping Address -->
                    <div class="detail-card">
                        <h4><i class="fas fa-truck"></i> Shipping Address</h4>
                        <div class="address">
                            <?php 
                            $shipping = null;
                            if (!empty($view_order['shipping_address'])) {
                                $shipping = json_decode($view_order['shipping_address'], true);
                            }
                            if ($shipping): 
                            ?>
                                <p><strong><?php echo htmlspecialchars($shipping['street'] ?? 'N/A'); ?></strong></p>
                                <p><?php echo htmlspecialchars(($shipping['city'] ?? '') . ', ' . ($shipping['state'] ?? '')); ?></p>
                                <p><?php echo htmlspecialchars($shipping['zip_code'] ?? ''); ?></p>
                                <p><?php echo htmlspecialchars($shipping['country'] ?? ''); ?></p>
                            <?php else: ?>
                                <p class="text-muted">No shipping address provided.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Order Items -->
                    <div class="detail-card full-width">
                        <h4><i class="fas fa-boxes"></i> Order Items</h4>
                        <div class="order-items">
                            <?php if (!empty($view_order['items'])): ?>
                                <?php foreach ($view_order['items'] as $item): ?>
                                <div class="order-item">
                                    <div class="item-image">
                                        <?php if (!empty($item['image_url'])): ?>
                                            <img src="../<?php echo $item['image_url']; ?>" alt="<?php echo htmlspecialchars($item['name']); ?>">
                                        <?php else: ?>
                                            <div class="no-image-small">
                                                <i class="fas fa-image"></i>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="item-details">
                                        <h5><?php echo htmlspecialchars($item['name']); ?></h5>
                                        <div class="item-meta">
                                            <span>ETB <?php echo number_format($item['price'], 0); ?></span>
                                            <span>Qty: <?php echo $item['quantity']; ?></span>
                                            <span class="item-total">ETB <?php echo number_format($item['price'] * $item['quantity'], 0); ?></span>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p class="text-muted">No items found for this order.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <form method="POST" action="orders.php" class="status-form">
                    <input type="hidden" name="action" value="update_status">
                    <input type="hidden" name="order_id" value="<?php echo $view_order['id']; ?>">
                    <select name="status" class="status-select">
                        <option value="pending" <?php echo $view_order['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="processing" <?php echo $view_order['status'] == 'processing' ? 'selected' : ''; ?>>Processing</option>
                        <option value="completed" <?php echo $view_order['status'] == 'completed' ? 'selected' : ''; ?>>Completed</option>
                        <option value="cancelled" <?php echo $view_order['status'] == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    </select>
                    <button type="submit" class="btn btn-primary">Update Status</button>
                </form>
                <button class="btn btn-secondary" onclick="closeModal()">Close</button>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <script>
        function closeModal() {
            window.location.href = 'orders.php';
        }

        // Search functionality
        document.getElementById('searchOrders').addEventListener('input', function(e) {
            const searchTerm = e.target.value.toLowerCase();
            const rows = document.querySelectorAll('#ordersTable tbody tr');
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchTerm) ? '' : 'none';
            });
        });

        // Filter orders by status
        function filterOrders(status) {
            const rows = document.querySelectorAll('#ordersTable tbody tr');
            const filterButtons = document.querySelectorAll('.filter-buttons .btn');
            
            // Update active button
            filterButtons.forEach(btn => {
                btn.classList.remove('active');
                if (status === 'all' && btn.textContent.toLowerCase().includes('all')) {
                    btn.classList.add('active');
                } else if (btn.textContent.toLowerCase().includes(status)) {
                    btn.classList.add('active');
                }
            });
            
            rows.forEach(row => {
                if (status === 'all') {
                    row.style.display = '';
                } else {
                    row.style.display = row.dataset.status === status ? '' : 'none';
                }
            });
        }

        // Quick status update
        function quickUpdateStatus(orderId) {
            const newStatus = prompt('Enter new status (pending, processing, completed, cancelled):');
            if (newStatus && ['pending', 'processing', 'completed', 'cancelled'].includes(newStatus.toLowerCase())) {
                // Create a form and submit it to update the status
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = 'orders.php';
                
                const actionInput = document.createElement('input');
                actionInput.type = 'hidden';
                actionInput.name = 'action';
                actionInput.value = 'update_status';
                form.appendChild(actionInput);
                
                const orderInput = document.createElement('input');
                orderInput.type = 'hidden';
                orderInput.name = 'order_id';
                orderInput.value = orderId;
                form.appendChild(orderInput);
                
                const statusInput = document.createElement('input');
                statusInput.type = 'hidden';
                statusInput.name = 'status';
                statusInput.value = newStatus.toLowerCase();
                form.appendChild(statusInput);
                
                document.body.appendChild(form);
                form.submit();
            } else if (newStatus) {
                alert('Invalid status. Please use: pending, processing, completed, or cancelled.');
            }
        }

        // Add animation to table rows
        document.addEventListener('DOMContentLoaded', function() {
            const tableRows = document.querySelectorAll('#ordersTable tbody tr');
            tableRows.forEach((row, index) => {
                row.style.animationDelay = `${index * 0.05}s`;
                row.classList.add('fade-in');
            });

            // Add click effects to stat cards
            const statCards = document.querySelectorAll('.stat-card');
            statCards.forEach(card => {
                card.addEventListener('click', function() {
                    this.style.transform = 'scale(0.95)';
                    setTimeout(() => {
                        this.style.transform = '';
                    }, 150);
                });
            });

            // Form submission loading state
            const statusForm = document.querySelector('.status-form');
            if (statusForm) {
                statusForm.addEventListener('submit', function() {
                    const submitBtn = this.querySelector('button[type="submit"]');
                    if (submitBtn) {
                        submitBtn.innerHTML = '<div class="loading"></div> Updating...';
                        submitBtn.disabled = true;
                    }
                });
            }
        });

        // Close modal when clicking outside
        document.addEventListener('click', function(event) {
            const modal = document.getElementById('orderModal');
            if (modal && event.target === modal) {
                closeModal();
            }
        });

        // Escape key to close modal
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closeModal();
            }
        });
    </script>
</body>
</html>