<?php
session_start();
include_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();

if ($_POST) {
    $username = $_POST['username'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $email = $_POST['email'];
    $first_name = $_POST['first_name'];
    $last_name = $_POST['last_name'];
    
    // Check if username exists
    $check_query = "SELECT id FROM admins WHERE username = ?";
    $check_stmt = $db->prepare($check_query);
    $check_stmt->execute([$username]);
    
    if ($check_stmt->rowCount() > 0) {
        $error = "Username already exists!";
    } else {
        // Insert new admin
        $query = "INSERT INTO admins (username, password, email, first_name, last_name, role, is_active, created_at) 
                  VALUES (?, ?, ?, ?, ?, 'admin', 1, NOW())";
        $stmt = $db->prepare($query);
        
        if ($stmt->execute([$username, $password, $email, $first_name, $last_name])) {
            $success = "Admin account created successfully! You can now login.";
        } else {
            $error = "Failed to create admin account!";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Admin Account</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 400px; margin: 100px auto; padding: 20px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; }
        input[type="text"], input[type="password"], input[type="email"] { 
            width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; 
        }
        button { 
            background: #007bff; color: white; padding: 10px 20px; 
            border: none; border-radius: 4px; cursor: pointer; 
        }
        .error { color: red; margin-bottom: 15px; }
        .success { color: green; margin-bottom: 15px; }
    </style>
</head>
<body>
    <h2>Create Admin Account</h2>
    
    <?php if (isset($error)): ?>
        <div class="error"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <?php if (isset($success)): ?>
        <div class="success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <form method="POST">
        <div class="form-group">
            <label>Username:</label>
            <input type="text" name="username" value="kebe" required>
        </div>
        
        <div class="form-group">
            <label>Password:</label>
            <input type="password" name="password" required>
        </div>
        
        <div class="form-group">
            <label>Email:</label>
            <input type="email" name="email" required>
        </div>
        
        <div class="form-group">
            <label>First Name:</label>
            <input type="text" name="first_name" required>
        </div>
        
        <div class="form-group">
            <label>Last Name:</label>
            <input type="text" name="last_name" required>
        </div>
        
        <button type="submit">Create Admin Account</button>
    </form>
</body>
</html>