<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Management System - Installation</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="installer-container">
        <h1>Student Management System Installer</h1>
        <p>Welcome! Please provide your database details below to set up the application.</p>

        <?php if (isset($_GET['step']) && $_GET['step'] == '2'): ?>
            <form action="install.php?step=3" method="post">
                <h2>Step 2: Database Details</h2>
                <div class="form-group">
                    <label for="db_host">Database Host</label>
                    <input type="text" id="db_host" name="db_host" required value="localhost">
                </div>
                <div class="form-group">
                    <label for="db_name">Database Name</label>
                    <input type="text" id="db_name" name="db_name" required>
                </div>
                <div class="form-group">
                    <label for="db_user">Database Username</label>
                    <input type="text" id="db_user" name="db_user" required>
                </div>
                <div class="form-group">
                    <label for="db_pass">Database Password</label>
                    <input type="password" id="db_pass" name="db_pass">
                </div>
                <button type="submit">Create Config & Install</button>
            </form>
        <?php elseif (isset($_GET['step']) && $_GET['step'] == '3'): ?>
            <div class="installation-log">
                <h2>Step 3: Installation Progress</h2>
                <div class="installation-log">
                <?php
                if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                    $db_host = $_POST['db_host'];
                    $db_name = $_POST['db_name'];
                    $db_user = $_POST['db_user'];
                    $db_pass = $_POST['db_pass'];

                    // 1. Create config.php
                    $config_content = "<?php
define('DB_HOST', '{$db_host}');
define('DB_NAME', '{$db_name}');
define('DB_USER', '{$db_user}');
define('DB_PASS', '{$db_pass}');
?>";
                    if (file_put_contents('config.php', $config_content)) {
                        echo "<p>Configuration file created successfully.</p>";

                        // 2. Connect to the database and create tables
                        try {
                            $dbh = new PDO("mysql:host=$db_host", $db_user, $db_pass);
                            $dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

                            $dbh->exec("CREATE DATABASE IF NOT EXISTS `$db_name`;");
                            $dbh->exec("USE `$db_name`;");
                            echo "<p>Database '{$db_name}' selected/created.</p>";

                            // Table creation logic
                            $sql = file_get_contents('includes/schema.sql');
                            $dbh->exec($sql);
                            echo "<p>Database tables created successfully.</p>";

                            // Seeding data
                            $admin_user = 'admin';
                            $admin_pass = password_hash('admin123', PASSWORD_DEFAULT);

                            $stmt = $dbh->prepare("INSERT INTO admins (username, password_hash) VALUES (:user, :pass)");
                            $stmt->bindParam(':user', $admin_user);
                            $stmt->bindParam(':pass', $admin_pass);
                            $stmt->execute();
                            echo "<p>Admin user created (user: admin, pass: admin123).</p>";


                            echo "<h3>Installation Complete!</h3>";
                            echo "<p><strong>IMPORTANT:</strong> Please delete the install.php file now for security reasons.</p>";
                            echo '<a href="login_teacher.php"><button style="margin-top: 1rem;">Go to Login</button></a>';


                        } catch (PDOException $e) {
                            echo "<p style='color: #e74c3c;'>Error: " . $e->getMessage() . "</p>";
                            echo "<p>Please check your database credentials and try again. You may need to delete config.php to restart.</p>";
                        }

                    } else {
                        echo "<p style='color: #e74c3c;'>Error: Could not write to config.php. Please check file permissions.</p>";
                    }
                }
                ?>
                </div>
            </div>
        <?php else: ?>
            <div class="requirements">
                <h2>Step 1: Pre-installation Check</h2>
                <ul>
                    <li>PHP 7.4+</li>
                    <li>MySQL/MariaDB</li>
                    <li>PDO Extension</li>
                    <li>Write permissions in the root directory</li>
                </ul>
                <a href="install.php?step=2"><button>Start Installation</button></a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>