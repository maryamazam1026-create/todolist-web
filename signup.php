<?php
session_start();
require 'db.php';

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name  = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';

    if (!$name || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 6) {
        $error = "Please enter valid name, email, and password (min 6 characters).";
    } else {

        // Check if email exists
        $stmt = $pdo->prepare("SELECT user_id FROM users WHERE user_email = ?");
        $stmt->execute([$email]);

        if ($stmt->fetch()) {
            $error = "Email already registered!";
        } else {

            // Hash password
            $hash = password_hash($pass, PASSWORD_DEFAULT);

            // Insert new user
            $stmt = $pdo->prepare("
                INSERT INTO users (user_name, user_email, password, created_at)
                VALUES (?, ?, ?, NOW())
            ");
            $stmt->execute([$name, $email, $hash]);

            // Start session
            $user_id = $pdo->lastInsertId();

            $_SESSION['user_id']   = $user_id;
            $_SESSION['user_name'] = $name;
            $_SESSION['user_email'] = $email;

            header("Location: AddTask.php");
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Sign Up - SmartTask Manager</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header>
    <nav>
        <a href="index.php">Login</a>
        <a href="Dashboard.php">Home</a>
        <a href="AddTask.php">Add Task</a>
        <a href="logout.php">Logout</a>
    </nav>
</header>

<h1 class="head">SmartTask Manager</h1> 
<h2>Create New Account</h2>

<?php if ($error): ?>
    <p style="color:red;"><?= $error ?></p>
<?php endif; ?>

<p id="jsError" style="color:red; font-weight:bold;"></p>

<form action="" method="POST" id="signupForm">

    <label>Full Name:</label>
    <input type="text" id="name" name="name" placeholder="Enter your name"><br><br>

    <label>Email:</label>
    <input type="email" id="email" name="email" placeholder="Enter email"><br><br>

    <label>Password:</label>
    <input type="password" id="password" name="password" placeholder="Enter password"><br><br>

    <button type="submit">Sign Up</button>
</form>

<p class="para">Already have an account? <a href="index.php">Login</a></p>

<!-- ======================= -->
<!--  JAVASCRIPT VALIDATION -->
<!-- ======================= -->
<script>
document.getElementById("signupForm").addEventListener("submit", function(event) {
    
    let name = document.getElementById("name").value.trim();
    let email = document.getElementById("email").value.trim();
    let pass = document.getElementById("password").value.trim();
    let msg = document.getElementById("jsError");

    msg.innerHTML = "";

    if (name === "") {
        msg.innerHTML = "Full name is required.";
        event.preventDefault();
        return;
    }

    if (email === "") {
        msg.innerHTML = "Email is required.";
        event.preventDefault();
        return;
    }

    let pattern = /^[^ ]+@[^ ]+\.[a-z]{2,4}$/;
    if (!pattern.test(email)) {
        msg.innerHTML = "Invalid email format.";
        event.preventDefault();
        return;
    }

    if (pass.length < 6) {
        msg.innerHTML = "Password must be at least 6 characters.";
        event.preventDefault();
        return;
    }
});
</script>

</body>
</html>
