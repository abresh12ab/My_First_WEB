<!-- In the sidebar menu section, update the Management section like this: -->
<div class="menu-section">Management</div>
<a href="products.php" class="menu-item <?php echo basename($_SERVER['PHP_SELF']) == 'products.php' ? 'active' : ''; ?>">
    <i class="fas fa-box"></i>
    <span>Products</span>
</a>
<a href="categories.php" class="menu-item <?php echo basename($_SERVER['PHP_SELF']) == 'categories.php' ? 'active' : ''; ?>">
    <i class="fas fa-tags"></i>
    <span>Categories</span>
</a>
<a href="brands.php" class="menu-item <?php echo basename($_SERVER['PHP_SELF']) == 'brands.php' ? 'active' : ''; ?>">
    <i class="fas fa-copyright"></i>
    <span>Brands</span>
</a>
<a href="orders.php" class="menu-item <?php echo basename($_SERVER['PHP_SELF']) == 'orders.php' ? 'active' : ''; ?>">
    <i class="fas fa-shopping-cart"></i>
    <span>Orders</span>
</a>
<a href="users.php" class="menu-item <?php echo basename($_SERVER['PHP_SELF']) == 'users.php' ? 'active' : ''; ?>">
    <i class="fas fa-users"></i>
    <span>Users</span>
</a>