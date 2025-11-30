<?php
// Start session
session_start();
require 'db.php'; // contains $pdo connection

$error = "";

// If login form submitted
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$email || !$password) {
        $error = "Please fill all fields.";
    } else {

        // Fetch user by EMAIL
        $stmt = $pdo->prepare("SELECT * FROM users WHERE user_email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // Verify password
        if ($user && password_verify($password, $user['password'])) {

            // Save user session
            $_SESSION['user_id']   = $user['user_id'];
            $_SESSION['user_name'] = $user['user_name'];
            $_SESSION['user_email'] = $user['user_email'];

            $_SESSION['is_admin'] = ($user['is_admin'] == 1);


            // Redirect
            header("Location: AddTask.php");
            exit;

        } else {
            $error = "Invalid email or password.";
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Login - SmartTask Manager</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

<header>
    <nav>
        <a href="index.php">Login</a>
        <a href="Dashboard.php">Home</a>
        <a href="AddTask.php">Add Task</a>
        <a href="logout.php">Logout</a>
        <?php if (!empty($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1): ?>
    <a href="admin.php">Admin</a>
<?php endif; ?>

    </nav>
</header>

<h1 class="head">SmartTask Manager</h1>
<h2>Login</h2>

<!-- PHP error -->
<?php if ($error): ?>
    <p style="color:red;"><?= $error ?></p>
<?php endif; ?>

<!-- JavaScript error -->
<p id="jsError" style="color:red; font-weight:bold;"></p>

<form action="" method="POST" id="loginForm">

    <label>Email:</label>
    <input type="email" id="email" name="email" placeholder="Enter Your Email">

    <label>Password:</label>
    <input type="password" id="password" name="password" placeholder="Enter Password">

    <button type="submit">Login</button>

</form>

<p class="para">Don't have an account? <a href="Signup.php">Sign Up</a></p>

<!-- ===================== -->
<!--  JAVASCRIPT SECTION   -->
<!-- ===================== -->
<script>
document.getElementById("loginForm").addEventListener("submit", function(event) {
    
    let email = document.getElementById("email").value.trim();
    let pass  = document.getElementById("password").value.trim();
    let errorBox = document.getElementById("jsError");

    errorBox.innerHTML = ""; // Reset message

    // Validate email
    if (email === "") {
        errorBox.innerHTML = "Email is required!";
        event.preventDefault();
        return;
    }

    // Validate email format
    let emailPattern = /^[^ ]+@[^ ]+\.[a-z]{2,3}$/;
    if (!emailPattern.test(email)) {
        errorBox.innerHTML = "Invalid email format!";
        event.preventDefault();
        return;
    }

    // Validate password
    if (pass === "") {
        errorBox.innerHTML = "Password is required!";
        event.preventDefault();
        return;
    }

});
</script>

</body>
</html>
