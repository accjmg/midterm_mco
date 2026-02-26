<?php
session_start();

// If user is already logged in, redirect to dashboard
if (isset($_SESSION['user_role'])) {
    header("Location: index.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Ambros Cornick Business</title>
    <link rel="stylesheet" href="styles.css">
</head>

<body>
    <div class="login-container">
        <div class="login-box">
            <div class="login-header">
                <h1>🌽 Ambros Cornick Business</h1>
                <p>Cornick Management System</p>
            </div>

            <?php
            if (isset($_GET['logout'])) {
                echo "<div class='alert success'>You have been logged out successfully!</div>";
            }
            if (isset($_GET['error'])) {
                if ($_GET['error'] === 'invalid_password') {
                    echo "<div class='alert error'>❌ Incorrect owner password. Please try again.</div>";
                } else {
                    echo "<div class='alert error'>❌ Invalid selection. Please try again.</div>";
                }
            }
            ?>

            <form action="includes/processes.php" method="POST">
                <div class="form-group">
                    <label for="role">Who are you?</label>
                    <select name="user_role" id="role" required onchange="togglePasswordField()">
                        <option value="">-- Select Your Role --</option>
                        <option value="owner">👨‍💼 Owner / Manager</option>
                        <option value="customer">👤 Customer</option>
                    </select>
                </div>

                <div class="form-group" id="password-field" style="display: none;">
                    <label for="password">Owner Password:</label>
                    <input type="password" name="owner_password" id="password" placeholder="Enter owner password" required>
                </div>

                <button type="submit" name="user_login" class="login-btn">Login</button>
            </form>

            <div class="login-footer">
                <p>🔒 Secure Access • Role-Based Dashboard</p>
            </div>
        </div>
    </div>

    <script>
        function togglePasswordField() {
            const role = document.getElementById('role').value;
            const passwordField = document.getElementById('password-field');
            const passwordInput = document.getElementById('password');
            
            if (role === 'owner') {
                passwordField.style.display = 'flex';
                passwordInput.required = true;
            } else {
                passwordField.style.display = 'none';
                passwordInput.required = false;
                passwordInput.value = '';
            }
        }
    </script>
</body>

</html>
