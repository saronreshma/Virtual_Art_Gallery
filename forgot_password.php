<?php
require_once 'config.php';
require_once 'functions.php';

if (is_logged_in()) {
    redirect('index.php'); // Redirect logged-in users
}

$username = $email = $new_password = $confirm_new_password = '';
$username_err = $email_err = $new_password_err = $confirm_new_password_err = '';
$reset_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate username
    if (empty(trim($_POST['username']))) {
        $username_err = "Please enter your username.";
    } else {
        $username = trim($_POST['username']);
    }

    // Validate email
    if (empty(trim($_POST['email']))) {
        $email_err = "Please enter your email.";
    } elseif (!filter_var(trim($_POST['email']), FILTER_VALIDATE_EMAIL)) {
        $email_err = "Invalid email format.";
    } else {
        $email = trim($_POST['email']);
    }

    // Validate new password
    if (empty(trim($_POST['new_password']))) {
        $new_password_err = "Please enter a new password.";
    } elseif (strlen(trim($_POST['new_password'])) < 8) {
        $new_password_err = "Password must have at least 8 characters.";
    } else {
        $new_password = trim($_POST['new_password']);
    }

    // Validate confirm new password
    if (empty(trim($_POST['confirm_new_password']))) {
        $confirm_new_password_err = "Please confirm your new password.";
    } else {
        $confirm_new_password = trim($_POST['confirm_new_password']);
        if (empty($new_password_err) && ($new_password != $confirm_new_password)) {
            $confirm_new_password_err = "Passwords do not match.";
        }
    }

    // If no input errors, proceed with verification and reset
    if (empty($username_err) && empty($email_err) && empty($new_password_err) && empty($confirm_new_password_err)) {
        // Verify username and email match a user in the database
        $sql_verify = "SELECT id FROM users WHERE username = ? AND email = ?";
        if ($stmt_verify = $conn->prepare($sql_verify)) {
            $stmt_verify->bind_param("ss", $param_username, $param_email);
            $param_username = $username;
            $param_email = $email;

            if ($stmt_verify->execute()) {
                $stmt_verify->store_result();
                if ($stmt_verify->num_rows == 1) {
                    $stmt_verify->bind_result($user_id);
                    $stmt_verify->fetch();

                    // Update the password
                    $sql_update = "UPDATE users SET password = ? WHERE id = ?";
                    if ($stmt_update = $conn->prepare($sql_update)) {
                        $hashed_new_password = password_hash($new_password, PASSWORD_DEFAULT);
                        $stmt_update->bind_param("si", $hashed_new_password, $user_id);

                        if ($stmt_update->execute()) {
                            redirect('login.php?password_reset=true');
                        } else {
                            $reset_message = "<p class='message error-message-box'>Error resetting password: " . $stmt_update->error . "</p>";
                        }
                        $stmt_update->close();
                    } else {
                        $reset_message = "<p class='message error-message-box'>Database error preparing update statement.</p>";
                    }
                } else {
                    $reset_message = "<p class='message error-message-box'>Username and Email combination not found.</p>";
                }
            } else {
                $reset_message = "<p class='message error-message-box'>Oops! Something went wrong. Please try again later.</p>";
            }
            $stmt_verify->close();
        } else {
            $reset_message = "<p class='message error-message-box'>Database error preparing verification statement.</p>";
        }
    } else {
        $reset_message = "<p class='message error-message-box'>Please correct the form errors.</p>";
    }
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - The Art Cart 23</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="form-container">
        <h2>Reset Your Password</h2>
        <p>Enter your username and email to reset your password.</p>
        <?php echo $reset_message; ?>
        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($username); ?>" required>
                <span class="error-message"><?php echo $username_err; ?></span>
            </div>
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>" required>
                <span class="error-message"><?php echo $email_err; ?></span>
            </div>
            <div class="form-group">
                <label for="new_password">New Password</label>
                <input type="password" id="new_password" name="new_password" required>
                <span class="error-message"><?php echo $new_password_err; ?></span>
            </div>
            <div class="form-group">
                <label for="confirm_new_password">Confirm New Password</label>
                <input type="password" id="confirm_new_password" name="confirm_new_password" required>
                <span class="error-message"><?php echo $confirm_new_password_err; ?></span>
            </div>
            <div class="form-group">
                <input type="submit" class="btn-primary" value="Reset Password">
            </div>
            <p>Remember your password? <a href="login.php">Login here</a>.</p>
        </form>
    </div>
</body>
</html>