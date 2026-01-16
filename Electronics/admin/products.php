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

// Get categories and brands for dropdowns
$categories = [];
$brands = [];
try {
    $categories = $db->query("SELECT * FROM categories")->fetchAll(PDO::FETCH_ASSOC);
    $brands = $db->query("SELECT * FROM brands")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $message = '<div class="alert alert-error">Error loading categories/brands: ' . $e->getMessage() . '</div>';
}

// Handle product actions
if ($_POST) {
    if ($_POST['action'] == 'add_product') {
        $name = trim($_POST['name']);
        $description = trim($_POST['description']);
        $price = $_POST['price'];
        $original_price = $_POST['original_price'] ?: null;
        $category_id = $_POST['category_id'];
        $brand_id = $_POST['brand_id'];
        $stock_quantity = $_POST['stock_quantity'];
        $badge = $_POST['badge'] ?: null;
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        // Handle image upload
        $image_url = null;
        if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $upload_dir = '../uploads/products/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $filename = uniqid() . '.' . $file_extension;
            $filepath = $upload_dir . $filename;
            
            if (move_uploaded_file($_FILES['image']['tmp_name'], $filepath)) {
                $image_url = 'uploads/products/' . $filename;
            }
        }
        
        $query = "INSERT INTO products (name, description, price, original_price, category_id, brand_id, stock_quantity, badge, image_url, is_active) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $db->prepare($query);
        
        if ($stmt->execute([$name, $description, $price, $original_price, $category_id, $brand_id, $stock_quantity, $badge, $image_url, $is_active])) {
            $message = '<div class="alert alert-success">Product added successfully.</div>';
        } else {
            $message = '<div class="alert alert-error">Failed to add product.</div>';
        }
    } elseif ($_POST['action'] == 'edit_product') {
        $id = $_POST['product_id'];
        $name = trim($_POST['name']);
        $description = trim($_POST['description']);
        $price = $_POST['price'];
        $original_price = $_POST['original_price'] ?: null;
        $category_id = $_POST['category_id'];
        $brand_id = $_POST['brand_id'];
        $stock_quantity = $_POST['stock_quantity'];
        $badge = $_POST['badge'] ?: null;
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        // Handle image upload
        $image_url = $_POST['current_image'];
        if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $upload_dir = '../uploads/products/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $filename = uniqid() . '.' . $file_extension;
            $filepath = $upload_dir . $filename;
            
            if (move_uploaded_file($_FILES['image']['tmp_name'], $filepath)) {
                // Delete old image if exists
                if ($_POST['current_image'] && file_exists('../' . $_POST['current_image'])) {
                    unlink('../' . $_POST['current_image']);
                }
                $image_url = 'uploads/products/' . $filename;
            }
        }
        
        $query = "UPDATE products SET name = ?, description = ?, price = ?, original_price = ?, 
                  category_id = ?, brand_id = ?, stock_quantity = ?, badge = ?, image_url = ?, is_active = ? 
                  WHERE id = ?";
        $stmt = $db->prepare($query);
        
        if ($stmt->execute([$name, $description, $price, $original_price, $category_id, $brand_id, $stock_quantity, $badge, $image_url, $is_active, $id])) {
            $message = '<div class="alert alert-success">Product updated successfully.</div>';
        } else {
            $message = '<div class="alert alert-error">Failed to update product.</div>';
        }
    }
}

// Handle delete
if ($action == 'delete' && isset($_GET['id'])) {
    $id = $_GET['id'];
    
    try {
        // Get product image to delete it
        $stmt = $db->prepare("SELECT image_url FROM products WHERE id = ?");
        $stmt->execute([$id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($product && $product['image_url'] && file_exists('../' . $product['image_url'])) {
            unlink('../' . $product['image_url']);
        }
        
        $query = "DELETE FROM products WHERE id = ?";
        $stmt = $db->prepare($query);
        
        if ($stmt->execute([$id])) {
            $message = '<div class="alert alert-success">Product deleted successfully.</div>';
        } else {
            $message = '<div class="alert alert-error">Failed to delete product.</div>';
        }
    } catch (PDOException $e) {
        $message = '<div class="alert alert-error">Error deleting product: ' . $e->getMessage() . '</div>';
    }
}

// Get product for editing
$edit_product = null;
if ($action == 'edit' && isset($_GET['id'])) {
    try {
        $id = $_GET['id'];
        $query = "SELECT * FROM products WHERE id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$id]);
        $edit_product = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $message = '<div class="alert alert-error">Error loading product: ' . $e->getMessage() . '</div>';
    }
}

// Get all products with category and brand names
$products = [];
try {
    $query = "SELECT p.*, c.name as category_name, b.name as brand_name 
              FROM products p 
              LEFT JOIN categories c ON p.category_id = c.id 
              LEFT JOIN brands b ON p.brand_id = b.id 
              ORDER BY p.id DESC";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $message = '<div class="alert alert-error">Error loading products: ' . $e->getMessage() . '</div>';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Management - Abyssinia Electronics</title>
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

        /* Button Styles */
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 24px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 0.95rem;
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

        .btn-danger:hover {
            background: #e53e3e;
        }

        .btn-sm {
            padding: 8px 16px;
            font-size: 0.85rem;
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

        /* Form Card */
        .form-card {
            background: white;
            border-radius: 20px;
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
            padding: 25px 30px;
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

        .form-group.full-width {
            grid-column: 1 / -1;
        }

        .form-group label {
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 8px;
            font-size: 0.95rem;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            padding: 14px 16px;
            border: 2px solid var(--border);
            border-radius: 12px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: white;
            font-family: inherit;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(58, 134, 255, 0.1);
            transform: translateY(-1px);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }

        /* File Upload */
        .file-upload {
            position: relative;
        }

        .file-upload input[type="file"] {
            display: none;
        }

        .file-upload-label {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 16px;
            border: 2px dashed var(--border);
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-align: center;
            justify-content: center;
        }

        .file-upload-label:hover {
            border-color: var(--primary);
            background: rgba(58, 134, 255, 0.05);
        }

        .current-image {
            margin-top: 15px;
            text-align: center;
        }

        .current-image img {
            max-width: 200px;
            max-height: 200px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        .current-image span {
            display: block;
            margin-top: 8px;
            color: var(--gray);
            font-size: 0.9rem;
        }

        /* Checkbox */
        .checkbox-label {
            display: flex;
            align-items: center;
            cursor: pointer;
            gap: 10px;
        }

        .checkbox-label input {
            display: none;
        }

        .checkmark {
            width: 20px;
            height: 20px;
            border: 2px solid var(--border);
            border-radius: 4px;
            position: relative;
            transition: all 0.3s ease;
        }

        .checkbox-label input:checked + .checkmark {
            background: var(--primary);
            border-color: var(--primary);
        }

        .checkbox-label input:checked + .checkmark:after {
            content: '✓';
            position: absolute;
            color: white;
            font-size: 12px;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
        }

        .form-actions {
            display: flex;
            gap: 15px;
            justify-content: flex-end;
            padding-top: 25px;
            border-top: 1px solid var(--border);
        }

        /* Products Grid */
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 25px;
        }

        .product-card {
            background: white;
            border-radius: 16px;
            box-shadow: var(--card-shadow);
            overflow: hidden;
            transition: all 0.3s ease;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--hover-shadow);
        }

        .product-image {
            position: relative;
            height: 200px;
            overflow: hidden;
        }

        .product-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s ease;
        }

        .product-card:hover .product-image img {
            transform: scale(1.05);
        }

        .no-image {
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--gray);
            font-size: 3rem;
        }

        .product-badge {
            position: absolute;
            top: 12px;
            left: 12px;
            background: var(--primary);
            color: white;
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 0.7rem;
            font-weight: 600;
        }

        .product-actions {
            position: absolute;
            top: 12px;
            right: 12px;
            display: flex;
            gap: 5px;
            opacity: 0;
            transform: translateY(-10px);
            transition: all 0.3s ease;
        }

        .product-card:hover .product-actions {
            opacity: 1;
            transform: translateY(0);
        }

        .product-info {
            padding: 20px;
        }

        .product-info h4 {
            font-size: 1.1rem;
            margin-bottom: 8px;
            color: var(--dark);
            font-weight: 600;
        }

        .product-category, .product-brand {
            font-size: 0.85rem;
            color: var(--gray);
            margin-bottom: 4px;
        }

        .product-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 15px 0 10px;
        }

        .price {
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--primary);
        }

        .stock {
            font-size: 0.8rem;
            padding: 4px 8px;
            border-radius: 8px;
            font-weight: 600;
        }

        .stock.normal {
            background: rgba(6, 214, 160, 0.1);
            color: var(--success);
        }

        .stock.low {
            background: rgba(255, 107, 107, 0.1);
            color: var(--danger);
        }

        .product-status {
            margin-top: 10px;
        }

        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .status-active {
            background: rgba(6, 214, 160, 0.1);
            color: var(--success);
        }

        .status-inactive {
            background: rgba(255, 107, 107, 0.1);
            color: var(--danger);
        }

        /* Card Actions */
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

        /* Responsive */
        @media (max-width: 1024px) {
            .products-grid {
                grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            }
            
            .form-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .products-grid {
                grid-template-columns: 1fr;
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
            
            .page-header {
                flex-direction: column;
                gap: 20px;
                align-items: flex-start;
            }
            
            .admin-title {
                font-size: 1.8rem;
            }
        }

        /* Loading Animation */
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

        .fade-in {
            animation: fadeIn 0.5s ease-in;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>
    <!-- Simple Header (since header.php might be missing) -->
    <div style="background: white; padding: 15px 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 20px;">
        <div style="display: flex; justify-content: space-between; align-items: center; max-width: 1400px; margin: 0 auto;">
            <div style="display: flex; align-items: center; gap: 15px;">
                <h2 style="color: var(--primary); margin: 0;">Abyssinia Electronics</h2>
                <span style="color: var(--gray);">Product Management</span>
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
            <h1 class="admin-title">Product Management</h1>
            <button class="btn btn-primary" onclick="toggleProductForm()">
                <i class="fas fa-plus"></i> Add New Product
            </button>
        </div>
        
        <?php echo $message; ?>
        
        <!-- Add/Edit Product Form -->
        <div class="form-card <?php echo ($action == 'edit' || isset($_POST['action'])) ? 'active' : ''; ?>" id="productForm">
            <div class="card-header">
                <h3><?php echo $edit_product ? 'Edit Product' : 'Add New Product'; ?></h3>
                <button class="close-btn" onclick="toggleProductForm()">&times;</button>
            </div>
            <div class="card-body">
                <form method="POST" action="products.php" enctype="multipart/form-data" id="productFormElement">
                    <?php if ($edit_product): ?>
                        <input type="hidden" name="action" value="edit_product">
                        <input type="hidden" name="product_id" value="<?php echo $edit_product['id']; ?>">
                        <input type="hidden" name="current_image" value="<?php echo $edit_product['image_url'] ?? ''; ?>">
                    <?php else: ?>
                        <input type="hidden" name="action" value="add_product">
                    <?php endif; ?>
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Product Name *</label>
                            <input type="text" name="name" value="<?php echo $edit_product ? htmlspecialchars($edit_product['name']) : ''; ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Price (ETB) *</label>
                            <input type="number" name="price" step="0.01" value="<?php echo $edit_product ? $edit_product['price'] : ''; ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Original Price (ETB)</label>
                            <input type="number" name="original_price" step="0.01" value="<?php echo $edit_product ? $edit_product['original_price'] : ''; ?>">
                        </div>
                        <div class="form-group">
                            <label>Stock Quantity *</label>
                            <input type="number" name="stock_quantity" value="<?php echo $edit_product ? $edit_product['stock_quantity'] : '0'; ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Category *</label>
                            <select name="category_id" required>
                                <option value="">Select Category</option>
                                <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['id']; ?>" 
                                    <?php echo ($edit_product && $edit_product['category_id'] == $category['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($category['name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Brand *</label>
                            <select name="brand_id" required>
                                <option value="">Select Brand</option>
                                <?php foreach ($brands as $brand): ?>
                                <option value="<?php echo $brand['id']; ?>" 
                                    <?php echo ($edit_product && $edit_product['brand_id'] == $brand['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($brand['name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group full-width">
                            <label>Description</label>
                            <textarea name="description" rows="4"><?php echo $edit_product ? htmlspecialchars($edit_product['description']) : ''; ?></textarea>
                        </div>
                        <div class="form-group">
                            <label>Badge</label>
                            <input type="text" name="badge" value="<?php echo $edit_product ? htmlspecialchars($edit_product['badge']) : ''; ?>" 
                                   placeholder="e.g., New, Sale, Hot">
                        </div>
                        <div class="form-group">
                            <label>Product Image</label>
                            <div class="file-upload">
                                <input type="file" name="image" accept="image/*" id="imageUpload">
                                <label for="imageUpload" class="file-upload-label">
                                    <i class="fas fa-cloud-upload-alt"></i>
                                    <span>Choose product image</span>
                                </label>
                            </div>
                            <?php if ($edit_product && !empty($edit_product['image_url'])): ?>
                                <div class="current-image">
                                    <img src="../<?php echo $edit_product['image_url']; ?>" alt="Current Image">
                                    <span>Current Image</span>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="form-group">
                            <label class="checkbox-label">
                                <input type="checkbox" name="is_active" <?php echo ($edit_product && $edit_product['is_active']) || !$edit_product ? 'checked' : ''; ?>>
                                <span class="checkmark"></span>
                                Active Product
                            </label>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="button" class="btn btn-secondary" onclick="toggleProductForm()">Cancel</button>
                        <button type="submit" class="btn btn-primary" id="submitBtn">
                            <?php echo $edit_product ? 'Update Product' : 'Add Product'; ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Products Grid -->
        <div class="card">
            <div class="card-header">
                <h3>All Products</h3>
                <div class="card-actions">
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" id="searchProducts" placeholder="Search products..." class="search-input">
                    </div>
                    <div class="filter-buttons">
                        <button class="btn btn-sm btn-secondary" onclick="filterProducts('all')">All</button>
                        <button class="btn btn-sm btn-secondary" onclick="filterProducts('active')">Active</button>
                        <button class="btn btn-sm btn-secondary" onclick="filterProducts('inactive')">Inactive</button>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <?php if (empty($products)): ?>
                    <div class="empty-state">
                        <i class="fas fa-box-open"></i>
                        <h3>No Products Found</h3>
                        <p>Get started by adding your first product.</p>
                        <button class="btn btn-primary" onclick="toggleProductForm()">
                            <i class="fas fa-plus"></i> Add Product
                        </button>
                    </div>
                <?php else: ?>
                    <div class="products-grid" id="productsGrid">
                        <?php foreach ($products as $product): ?>
                        <div class="product-card" data-status="<?php echo $product['is_active'] ? 'active' : 'inactive'; ?>">
                            <div class="product-image">
                                <?php if (!empty($product['image_url'])): ?>
                                    <img src="../<?php echo $product['image_url']; ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                                <?php else: ?>
                                    <div class="no-image">
                                        <i class="fas fa-image"></i>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($product['badge'])): ?>
                                    <span class="product-badge"><?php echo htmlspecialchars($product['badge']); ?></span>
                                <?php endif; ?>
                                <div class="product-actions">
                                    <a href="products.php?action=edit&id=<?php echo $product['id']; ?>" class="btn btn-sm btn-primary" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="products.php?action=delete&id=<?php echo $product['id']; ?>" class="btn btn-sm btn-danger" 
                                       onclick="return confirm('Are you sure you want to delete this product?')" title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </div>
                            </div>
                            <div class="product-info">
                                <h4><?php echo htmlspecialchars($product['name']); ?></h4>
                                <p class="product-category"><?php echo htmlspecialchars($product['category_name'] ?? 'Uncategorized'); ?></p>
                                <p class="product-brand"><?php echo htmlspecialchars($product['brand_name'] ?? 'No Brand'); ?></p>
                                <div class="product-meta">
                                    <span class="price">ETB <?php echo number_format($product['price'], 0); ?></span>
                                    <span class="stock <?php echo $product['stock_quantity'] <= 10 ? 'low' : 'normal'; ?>">
                                        Stock: <?php echo $product['stock_quantity']; ?>
                                    </span>
                                </div>
                                <div class="product-status">
                                    <span class="status-badge status-<?php echo $product['is_active'] ? 'active' : 'inactive'; ?>">
                                        <?php echo $product['is_active'] ? 'Active' : 'Inactive'; ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        function toggleProductForm() {
            const form = document.getElementById('productForm');
            form.classList.toggle('active');
            
            if (!form.classList.contains('active')) {
                setTimeout(() => {
                    window.location.href = 'products.php';
                }, 400);
            }
        }
        
        // Search functionality
        document.getElementById('searchProducts').addEventListener('input', function(e) {
            const searchTerm = e.target.value.toLowerCase();
            const productCards = document.querySelectorAll('.product-card');
            
            productCards.forEach(card => {
                const text = card.textContent.toLowerCase();
                card.style.display = text.includes(searchTerm) ? 'block' : 'none';
            });
        });

        // Filter products by status
        function filterProducts(status) {
            const productCards = document.querySelectorAll('.product-card');
            
            productCards.forEach(card => {
                if (status === 'all') {
                    card.style.display = 'block';
                } else {
                    card.style.display = card.dataset.status === status ? 'block' : 'none';
                }
            });
        }

        // Form submission loading state
        document.getElementById('productFormElement')?.addEventListener('submit', function() {
            const submitBtn = document.getElementById('submitBtn');
            if (submitBtn) {
                submitBtn.innerHTML = '<div class="loading"></div> Processing...';
                submitBtn.disabled = true;
            }
        });

        // Auto-show form if editing or there are validation errors
        document.addEventListener('DOMContentLoaded', function() {
            <?php if ($action == 'edit' || isset($_POST['action'])): ?>
                document.getElementById('productForm').classList.add('active');
            <?php endif; ?>

            // File upload preview
            const imageUpload = document.getElementById('imageUpload');
            if (imageUpload) {
                imageUpload.addEventListener('change', function(e) {
                    const file = e.target.files[0];
                    if (file) {
                        const reader = new FileReader();
                        reader.onload = function(e) {
                            const currentImage = document.querySelector('.current-image');
                            if (currentImage) {
                                currentImage.innerHTML = `
                                    <img src="${e.target.result}" alt="Preview">
                                    <span>New Image Preview</span>
                                `;
                            } else {
                                const formGroup = imageUpload.closest('.form-group');
                                const previewDiv = document.createElement('div');
                                previewDiv.className = 'current-image';
                                previewDiv.innerHTML = `
                                    <img src="${e.target.result}" alt="Preview">
                                    <span>New Image Preview</span>
                                `;
                                formGroup.appendChild(previewDiv);
                            }
                        }
                        reader.readAsDataURL(file);
                    }
                });
            }
        });

        // Add animation to product cards
        document.addEventListener('DOMContentLoaded', function() {
            const productCards = document.querySelectorAll('.product-card');
            productCards.forEach((card, index) => {
                card.style.animationDelay = `${index * 0.1}s`;
                card.classList.add('fade-in');
            });
        });
    </script>
</body>
</html>