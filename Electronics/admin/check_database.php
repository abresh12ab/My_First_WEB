<?php
// check_database.php
session_start();
include_once '../config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    echo "<h3>Database Connection Test</h3>";
    echo "Database connected successfully!<br><br>";
    
    // Check if admins table exists
    $tables = $db->query("SHOW TABLES LIKE 'admins'")->fetchAll();
    
    if (count($tables) > 0) {
        echo "✓ Admins table exists<br>";
        
        // Check table structure
        $stmt = $db->query("DESCRIBE admins");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<h4>Admins Table Structure:</h4>";
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
        foreach ($columns as $col) {
            echo "<tr>";
            echo "<td>{$col['Field']}</td>";
            echo "<td>{$col['Type']}</td>";
            echo "<td>{$col['Null']}</td>";
            echo "<td>{$col['Key']}</td>";
            echo "<td>{$col['Default']}</td>";
            echo "</tr>";
        }
        echo "</table><br>";
        
        // Check if any admin users exist
        $stmt = $db->query("SELECT COUNT(*) as count FROM admins");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        echo "Total admin users: " . $result['count'] . "<br>";
        
        if ($result['count'] > 0) {
            $stmt = $db->query("SELECT id, username, email, role FROM admins");
            $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo "<h4>Existing Admin Users:</h4>";
            echo "<table border='1' cellpadding='5'>";
            echo "<tr><th>ID</th><th>Username</th><th>Email</th><th>Role</th></tr>";
            foreach ($admins as $admin) {
                echo "<tr>";
                echo "<td>{$admin['id']}</td>";
                echo "<td>{$admin['username']}</td>";
                echo "<td>{$admin['email']}</td>";
                echo "<td>{$admin['role']}</td>";
                echo "</tr>";
            }
            echo "</table>";
        } else {
            echo "❌ No admin users found in the database!<br>";
        }
        
    } else {
        echo "❌ Admins table does not exist!<br>";
    }
    
} catch (PDOException $e) {
    echo "Database Error: " . $e->getMessage() . "<br>";
}
?>

<h3>Create Admin User</h3>
<form method="POST" action="create_admin_fix.php">
    <div>
        <label>Username:</label>
        <input type="text" name="username" value="kebe" required>
    </div>
    <div>
        <label>Password:</label>
        <input type="password" name="password" value="password" required>
    </div>
    <div>
        <label>Email:</label>
        <input type="email" name="email" value="kebe@abyssinia.com" required>
    </div>
    <div>
        <label>First Name:</label>
        <input type="text" name="first_name" value="Kebe" required>
    </div>
    <div>
        <label>Last Name:</label>
        <input type="text" name="last_name" value="Admin" required>
    </div>
    <button type="submit">Create Admin Account</button>
</form>