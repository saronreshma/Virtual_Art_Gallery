<?php
require_once 'config.php';
require_once 'functions.php';

if (is_logged_in()) {
    redirect('index.php'); // Redirect logged-in users
}

$username = $password = '';
$username_err = $password_err = '';
$login_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty(trim($_POST['username']))) {
        $username_err = "Please enter username.";
    } else {
        $username = trim($_POST['username']);
    }

    if (empty(trim($_POST['password']))) {
        $password_err = "Please enter your password.";
    } else {
        $password = trim($_POST['password']);
    }

    if (empty($username_err) && empty($password_err)) {
        $sql = "SELECT id, username, password, role FROM users WHERE username = ?";
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("s", $param_username);
            $param_username = $username;

            if ($stmt->execute()) {
                $stmt->store_result();
                if ($stmt->num_rows == 1) {
                    $stmt->bind_result($id, $username, $hashed_password, $role);
                    if ($stmt->fetch()) {
                        if (password_verify($password, $hashed_password)) {
                            // Password is correct, start a new session
                            $_SESSION['user_id'] = $id;
                            $_SESSION['username'] = $username;
                            $_SESSION['role'] = $role;
                            redirect('index.php');
                        } else {
                            $password_err = "The password you entered was not valid.";
                        }
                    }
                } else {
                    $username_err = "No account found with that username.";
                }
            } else {
                $login_message = "<p class='message error-message-box'>Oops! Something went wrong. Please try again later.</p>";
            }
            $stmt->close();
        }
    }
}

// Check for messages from other pages (e.g., registration, password reset)
if (isset($_GET['registered']) && $_GET['registered'] == 'true') {
    $login_message = "<p class='message success-message'>Registration successful! Please log in.</p>";
} elseif (isset($_GET['password_reset']) && $_GET['password_reset'] == 'true') {
    $login_message = "<p class='message success-message'>Your password has been reset successfully! Please log in with your new password.</p>";
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - The Art Cart 23</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="form-container">
        <h2>Login</h2>
        <?php echo $login_message; ?>
        <?php if (!empty($username_err) || !empty($password_err)): ?>
            <p class="message error-message-box">
                <?php echo $username_err; ?> <?php echo $password_err; ?>
            </p>
        <?php endif; ?>
        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($username); ?>" required>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>
            <div class="form-group">
                <input type="submit" class="btn-primary" value="Login">
            </div>
            <p>Don't have an account? <a href="register.php">Sign up now</a>.</p>
            <p><a href="forgot_password.php">Forgot password?</a></p>
        </form>
    </div>
</body>
</html>