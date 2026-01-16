<?php
// create_admin_fix.php
session_start();
include_once '../config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    if ($_POST) {
        $username = $_POST['username'];
        $password = $_POST['password'];
        $email = $_POST['email'];
        $first_name = $_POST['first_name'];
        $last_name = $_POST['last_name'];
        
        // Check if admins table exists, if not create it
        $table_exists = $db->query("SHOW TABLES LIKE 'admins'")->fetch();
        
        if (!$table_exists) {
            // Create admins table
            $create_table_sql = "
            CREATE TABLE admins (
                id INT AUTO_INCREMENT PRIMARY KEY,
                username VARCHAR(50) UNIQUE NOT NULL,
                password VARCHAR(255) NOT NULL,
                email VARCHAR(100) NOT NULL,
                first_name VARCHAR(50) NOT NULL,
                last_name VARCHAR(50) NOT NULL,
                role ENUM('admin', 'super_admin') DEFAULT 'admin',
                is_active TINYINT(1) DEFAULT 1,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            )";
            
            $db->exec($create_table_sql);
            echo "✓ Admins table created successfully!<br>";
        }
        
        // Check if username already exists
        $check_query = "SELECT id FROM admins WHERE username = ?";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->execute([$username]);
        
        if ($check_stmt->rowCount() > 0) {
            echo "❌ Username '$username' already exists!<br>";
        } else {
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert new admin
            $query = "INSERT INTO admins (username, password, email, first_name, last_name, role, is_active) 
                      VALUES (?, ?, ?, ?, ?, 'super_admin', 1)";
            $stmt = $db->prepare($query);
            
            if ($stmt->execute([$username, $hashed_password, $email, $first_name, $last_name])) {
                echo "✓ Admin account created successfully!<br>";
                echo "Username: $username<br>";
                echo "Password: $password<br>";
                echo "You can now <a href='login.php'>login here</a><br>";
            } else {
                echo "❌ Failed to create admin account!<br>";
                print_r($stmt->errorInfo());
            }
        }
    }
    
} catch (PDOException $e) {
    echo "Database Error: " . $e->getMessage() . "<br>";
}
?>

<br>
<a href="check_database.php">← Back to Database Check</a>