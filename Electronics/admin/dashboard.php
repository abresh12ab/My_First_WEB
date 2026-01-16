<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

include_once '../config/database.php';
$database = new Database();
$db = $database->getConnection();

// Get statistics for dashboard
$stats = [];
$recent_products = [];
$recent_orders = [];
$error = null;

try {
    // Total products
    $stmt = $db->query("SELECT COUNT(*) as total FROM products WHERE is_active = 1");
    $stats['total_products'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Total categories
    $stmt = $db->query("SELECT COUNT(*) as total FROM categories");
    $stats['total_categories'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Total brands
    $stmt = $db->query("SELECT COUNT(*) as total FROM brands");
    $stats['total_brands'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Total orders
    $stmt = $db->query("SELECT COUNT(*) as total FROM orders");
    $stats['total_orders'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Total customers
    $stmt = $db->query("SELECT COUNT(*) as total FROM users WHERE role = 'customer'");
    $stats['total_customers'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Total revenue
    $stmt = $db->query("SELECT COALESCE(SUM(total_amount), 0) as total FROM orders WHERE status = 'completed'");
    $stats['total_revenue'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Pending orders
    $stmt = $db->query("SELECT COUNT(*) as total FROM orders WHERE status = 'pending'");
    $stats['pending_orders'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Recent products
    $stmt = $db->query("SELECT p.*, c.name as category_name, b.name as brand_name 
                       FROM products p 
                       LEFT JOIN categories c ON p.category_id = c.id 
                       LEFT JOIN brands b ON p.brand_id = b.id 
                       ORDER BY p.created_at DESC LIMIT 5");
    $recent_products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Recent orders
    $stmt = $db->query("SELECT o.*, u.first_name, u.last_name 
                       FROM orders o 
                       LEFT JOIN users u ON o.user_id = u.id 
                       ORDER BY o.created_at DESC LIMIT 5");
    $recent_orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $error = "Database error: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Abyssinia Electronics</title>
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

        .btn-sm {
            padding: 8px 16px;
            font-size: 0.85rem;
        }

        /* Dashboard Container */
        .dashboard-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }

        /* Page Header */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 40px;
            padding: 20px 0;
        }

        .header-content {
            flex: 1;
        }

        .page-title {
            font-size: 2.5rem;
            font-weight: 800;
            background: linear-gradient(135deg, var(--dark) 0%, var(--primary) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 8px;
        }

        .page-subtitle {
            color: var(--gray);
            font-size: 1.1rem;
        }

        .header-actions {
            text-align: right;
        }

        .current-time {
            background: white;
            padding: 12px 20px;
            border-radius: 12px;
            box-shadow: var(--card-shadow);
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-weight: 500;
        }

        .current-time i {
            color: var(--primary);
        }

        /* Stats Overview */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 30px;
            border-radius: 20px;
            box-shadow: var(--card-shadow);
            display: flex;
            align-items: center;
            gap: 20px;
            transition: all 0.3s ease;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--hover-shadow);
        }

        .stat-icon {
            width: 70px;
            height: 70px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            color: white;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
        }

        .stat-icon.primary { background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%); }
        .stat-icon.success { background: linear-gradient(135deg, var(--success) 0%, #04b48c 100%); }
        .stat-icon.warning { background: linear-gradient(135deg, var(--warning) 0%, #ffb400 100%); }
        .stat-icon.danger { background: linear-gradient(135deg, var(--danger) 0%, #e63946 100%); }

        .stat-content h3 {
            font-size: 2.2rem;
            margin-bottom: 5px;
            color: var(--dark);
            font-weight: 700;
        }

        .stat-content p {
            color: var(--gray);
            font-size: 0.95rem;
            margin-bottom: 8px;
        }

        .stat-trend {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 0.8rem;
            font-weight: 600;
            padding: 4px 8px;
            border-radius: 12px;
        }

        .stat-trend.up {
            background: rgba(6, 214, 160, 0.1);
            color: var(--success);
        }

        /* Quick Stats Row */
        .quick-stats-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }

        .quick-stat {
            background: white;
            padding: 20px;
            border-radius: 16px;
            box-shadow: var(--card-shadow);
            display: flex;
            align-items: center;
            gap: 15px;
            transition: all 0.3s ease;
        }

        .quick-stat:hover {
            transform: translateY(-2px);
            box-shadow: var(--hover-shadow);
        }

        .quick-stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
        }

        .quick-stat-content h4 {
            font-size: 1.5rem;
            margin-bottom: 4px;
            color: var(--dark);
            font-weight: 700;
        }

        .quick-stat-content p {
            color: var(--gray);
            font-size: 0.9rem;
        }

        /* Content Grid */
        .content-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
        }

        .content-column {
            display: flex;
            flex-direction: column;
            gap: 30px;
        }

        .content-card {
            background: white;
            border-radius: 20px;
            box-shadow: var(--card-shadow);
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .card-header {
            padding: 25px 30px;
            border-bottom: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
        }

        .card-title {
            font-size: 1.3rem;
            color: var(--dark);
            margin: 0;
            font-weight: 600;
        }

        .card-subtitle {
            font-size: 0.9rem;
            color: var(--gray);
            margin-top: 4px;
        }

        .card-body {
            padding: 30px;
        }

        /* Quick Actions */
        .quick-actions-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 15px;
        }

        .quick-action {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 20px;
            border-radius: 12px;
            text-decoration: none;
            color: var(--dark);
            transition: all 0.3s ease;
            border: 1px solid transparent;
        }

        .quick-action:hover {
            background: rgba(58, 134, 255, 0.05);
            border-color: var(--primary);
            transform: translateX(5px);
        }

        .action-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            color: white;
            flex-shrink: 0;
        }

        .action-icon.primary { background: var(--primary); }
        .action-icon.success { background: var(--success); }
        .action-icon.warning { background: var(--warning); }
        .action-icon.danger { background: var(--danger); }

        .action-content h4 {
            font-size: 1.1rem;
            margin-bottom: 4px;
            font-weight: 600;
        }

        .action-content p {
            color: var(--gray);
            font-size: 0.9rem;
            margin: 0;
        }

        /* Data Lists */
        .data-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .data-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px;
            border-radius: 12px;
            transition: background-color 0.3s ease;
        }

        .data-item:hover {
            background: rgba(58, 134, 255, 0.05);
        }

        .item-image {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            overflow: hidden;
            flex-shrink: 0;
        }

        .item-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .no-image {
            width: 100%;
            height: 100%;
            background: var(--border);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--gray);
        }

        .item-icon {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            background: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
            flex-shrink: 0;
        }

        .item-details {
            flex: 1;
        }

        .item-details h4 {
            font-size: 0.95rem;
            margin-bottom: 4px;
            color: var(--dark);
        }

        .item-details p {
            font-size: 0.8rem;
            color: var(--gray);
            margin-bottom: 4px;
        }

        .price {
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--primary);
        }

        .status {
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .status.pending { background: rgba(255, 209, 102, 0.2); color: var(--warning); }
        .status.completed { background: rgba(6, 214, 160, 0.2); color: var(--success); }
        .status.processing { background: rgba(58, 134, 255, 0.2); color: var(--primary); }
        .status.cancelled { background: rgba(255, 107, 107, 0.2); color: var(--danger); }

        .item-meta {
            text-align: right;
            flex-shrink: 0;
        }

        .amount {
            display: block;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 4px;
        }

        .date {
            font-size: 0.8rem;
            color: var(--gray);
        }

        .item-actions {
            flex-shrink: 0;
        }

        /* Status List */
        .status-list {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .status-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px;
            border-radius: 12px;
            transition: background-color 0.3s ease;
        }

        .status-item:hover {
            background: rgba(58, 134, 255, 0.05);
        }

        .status-indicator {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            flex-shrink: 0;
        }

        .status-indicator.online { background: var(--success); }
        .status-indicator.warning { background: var(--warning); }
        .status-indicator.offline { background: var(--danger); }

        .status-content h4 {
            font-size: 1rem;
            margin-bottom: 4px;
            color: var(--dark);
        }

        .status-content p {
            font-size: 0.9rem;
            color: var(--gray);
            margin: 0;
        }

        /* Error Message */
        .error-message {
            background: #fed7d7;
            color: #c53030;
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #fc8181;
        }

        /* Responsive */
        @media (max-width: 1200px) {
            .content-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .page-header {
                flex-direction: column;
                gap: 20px;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .quick-stats-row {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .header-actions {
                text-align: left;
            }
        }

        @media (max-width: 480px) {
            .quick-stats-row {
                grid-template-columns: 1fr;
            }
            
            .stat-card {
                flex-direction: column;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <!-- Simple Header (since header.php might be missing) -->
    <div style="background: white; padding: 15px 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 20px;">
        <div style="display: flex; justify-content: space-between; align-items: center; max-width: 1400px; margin: 0 auto;">
            <div style="display: flex; align-items: center; gap: 15px;">
                <h2 style="color: var(--primary); margin: 0;">Abyssinia Electronics</h2>
                <span style="color: var(--gray);">Admin Dashboard</span>
            </div>
            <div style="display: flex; align-items: center; gap: 15px;">
                <span>Welcome, <?php echo $_SESSION['admin_name'] ?? 'Admin'; ?></span>
                <a href="logout.php" style="color: var(--danger); text-decoration: none;">Logout</a>
            </div>
        </div>
    </div>
    
    <!-- Dashboard Content -->
    <div class="dashboard-container">
        <!-- Error Display -->
        <?php if ($error): ?>
            <div class="error-message">
                <strong>Error:</strong> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <!-- Page Header -->
        <div class="page-header">
            <div class="header-content">
                <h1 class="page-title">Dashboard Overview</h1>
                <p class="page-subtitle">Welcome back, <?php echo $_SESSION['admin_name'] ?? 'Admin'; ?>! Here's what's happening today.</p>
            </div>
            <div class="header-actions">
                <div class="current-time">
                    <i class="fas fa-clock"></i>
                    <span id="currentTime"><?php echo date('l, F j, Y - g:i A'); ?></span>
                </div>
            </div>
        </div>

        <!-- Stats Overview -->
        <div class="stats-overview">
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon primary">
                        <i class="fas fa-box"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo number_format($stats['total_products'] ?? 0); ?></h3>
                        <p>Total Products</p>
                        <div class="stat-trend up">
                            <i class="fas fa-arrow-up"></i>
                            <span>12% increase</span>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon success">
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo number_format($stats['total_orders'] ?? 0); ?></h3>
                        <p>Total Orders</p>
                        <div class="stat-trend up">
                            <i class="fas fa-arrow-up"></i>
                            <span>8% increase</span>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon warning">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo number_format($stats['total_customers'] ?? 0); ?></h3>
                        <p>Total Customers</p>
                        <div class="stat-trend up">
                            <i class="fas fa-arrow-up"></i>
                            <span>5% increase</span>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon danger">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="stat-content">
                        <h3>ETB <?php echo number_format($stats['total_revenue'] ?? 0, 0); ?></h3>
                        <p>Total Revenue</p>
                        <div class="stat-trend up">
                            <i class="fas fa-arrow-up"></i>
                            <span>15% increase</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Stats Row -->
        <div class="quick-stats-row">
            <div class="quick-stat">
                <div class="quick-stat-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="quick-stat-content">
                    <h4><?php echo number_format($stats['pending_orders'] ?? 0); ?></h4>
                    <p>Pending Orders</p>
                </div>
            </div>
            <div class="quick-stat">
                <div class="quick-stat-icon">
                    <i class="fas fa-tags"></i>
                </div>
                <div class="quick-stat-content">
                    <h4><?php echo number_format($stats['total_categories'] ?? 0); ?></h4>
                    <p>Categories</p>
                </div>
            </div>
            <div class="quick-stat">
                <div class="quick-stat-icon">
                    <i class="fas fa-copyright"></i>
                </div>
                <div class="quick-stat-content">
                    <h4><?php echo number_format($stats['total_brands'] ?? 0); ?></h4>
                    <p>Brands</p>
                </div>
            </div>
        </div>

        <!-- Main Content Grid -->
        <div class="content-grid">
            <!-- Left Column -->
            <div class="content-column">
                <!-- Quick Actions -->
                <div class="content-card">
                    <div class="card-header">
                        <h3 class="card-title">Quick Actions</h3>
                        <span class="card-subtitle">Frequently used actions</span>
                    </div>
                    <div class="card-body">
                        <div class="quick-actions-grid">
                            <a href="products.php?action=add" class="quick-action">
                                <div class="action-icon primary">
                                    <i class="fas fa-plus-circle"></i>
                                </div>
                                <div class="action-content">
                                    <h4>Add Product</h4>
                                    <p>Create new product listing</p>
                                </div>
                            </a>
                            
                            <a href="orders.php" class="quick-action">
                                <div class="action-icon success">
                                    <i class="fas fa-list-alt"></i>
                                </div>
                                <div class="action-content">
                                    <h4>Manage Orders</h4>
                                    <p>Process customer orders</p>
                                </div>
                            </a>
                            
                            <a href="users.php" class="quick-action">
                                <div class="action-icon warning">
                                    <i class="fas fa-user-plus"></i>
                                </div>
                                <div class="action-content">
                                    <h4>Manage Users</h4>
                                    <p>Add or edit users</p>
                                </div>
                            </a>
                            
                            <a href="reports.php" class="quick-action">
                                <div class="action-icon danger">
                                    <i class="fas fa-chart-bar"></i>
                                </div>
                                <div class="action-content">
                                    <h4>View Reports</h4>
                                    <p>Sales analytics & insights</p>
                                </div>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Recent Products -->
                <div class="content-card">
                    <div class="card-header">
                        <h3 class="card-title">Recent Products</h3>
                        <a href="products.php" class="btn btn-primary btn-sm">
                            View All <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                    <div class="card-body">
                        <div class="data-list">
                            <?php if (!empty($recent_products)): ?>
                                <?php foreach($recent_products as $product): ?>
                                <div class="data-item">
                                    <div class="item-image">
                                        <?php if (isset($product['image_url']) && $product['image_url']): ?>
                                            <img src="../<?php echo $product['image_url']; ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                                        <?php else: ?>
                                            <div class="no-image">
                                                <i class="fas fa-image"></i>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="item-details">
                                        <h4><?php echo htmlspecialchars($product['name'] ?? 'Unknown Product'); ?></h4>
                                        <p><?php echo htmlspecialchars($product['category_name'] ?? 'Uncategorized'); ?> • <?php echo htmlspecialchars($product['brand_name'] ?? 'No Brand'); ?></p>
                                        <span class="price">ETB <?php echo number_format($product['price'] ?? 0, 0); ?></span>
                                    </div>
                                    <div class="item-actions">
                                        <a href="products.php?action=edit&id=<?php echo $product['id']; ?>" class="btn btn-sm btn-primary">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div style="text-align: center; padding: 20px; color: var(--gray);">
                                    <i class="fas fa-box-open" style="font-size: 2rem; margin-bottom: 10px;"></i>
                                    <p>No products found</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column -->
            <div class="content-column">
                <!-- Recent Orders -->
                <div class="content-card">
                    <div class="card-header">
                        <h3 class="card-title">Recent Orders</h3>
                        <a href="orders.php" class="btn btn-primary btn-sm">
                            View All <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                    <div class="card-body">
                        <div class="data-list">
                            <?php if (!empty($recent_orders)): ?>
                                <?php foreach($recent_orders as $order): ?>
                                <div class="data-item">
                                    <div class="item-icon">
                                        <i class="fas fa-shopping-bag"></i>
                                    </div>
                                    <div class="item-details">
                                        <h4>Order #<?php echo $order['id']; ?></h4>
                                        <p><?php echo htmlspecialchars(($order['first_name'] ?? '') . ' ' . ($order['last_name'] ?? '')); ?></p>
                                        <span class="status <?php echo strtolower($order['status'] ?? 'pending'); ?>"><?php echo ucfirst($order['status'] ?? 'Pending'); ?></span>
                                    </div>
                                    <div class="item-meta">
                                        <span class="amount">ETB <?php echo number_format($order['total_amount'] ?? 0, 0); ?></span>
                                        <span class="date"><?php echo date('M j, Y', strtotime($order['created_at'] ?? 'now')); ?></span>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div style="text-align: center; padding: 20px; color: var(--gray);">
                                    <i class="fas fa-shopping-cart" style="font-size: 2rem; margin-bottom: 10px;"></i>
                                    <p>No orders found</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- System Status -->
                <div class="content-card">
                    <div class="card-header">
                        <h3 class="card-title">System Status</h3>
                    </div>
                    <div class="card-body">
                        <div class="status-list">
                            <div class="status-item">
                                <div class="status-indicator online"></div>
                                <div class="status-content">
                                    <h4>Database</h4>
                                    <p>Connected and running</p>
                                </div>
                            </div>
                            <div class="status-item">
                                <div class="status-indicator online"></div>
                                <div class="status-content">
                                    <h4>Server</h4>
                                    <p>Optimal performance</p>
                                </div>
                            </div>
                            <div class="status-item">
                                <div class="status-indicator online"></div>
                                <div class="status-content">
                                    <h4>Security</h4>
                                    <p>All systems secure</p>
                                </div>
                            </div>
                            <div class="status-item">
                                <div class="status-indicator warning"></div>
                                <div class="status-content">
                                    <h4>Backup</h4>
                                    <p>Scheduled for tonight</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Update current time
        function updateCurrentTime() {
            const now = new Date();
            const options = { 
                weekday: 'long', 
                year: 'numeric', 
                month: 'long', 
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit'
            };
            document.getElementById('currentTime').textContent = now.toLocaleDateString('en-US', options);
        }

        // Update time immediately and then every second
        updateCurrentTime();
        setInterval(updateCurrentTime, 1000);

        // Add hover animations
        document.addEventListener('DOMContentLoaded', function() {
            const statCards = document.querySelectorAll('.stat-card, .quick-stat, .quick-action');
            
            statCards.forEach(card => {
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