<?php
session_start();

// ✅ Optional: Only allow logged-in admins to access this page
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    // Uncomment this if you want only existing admins to add new admins
    // header("Location: admin_login.php");
    // exit();
}

// ✅ Connect to database
$conn = new mysqli("localhost", "root", "", "hospital_db");
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

$message = "";

if (isset($_POST['create'])) {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $confirm = trim($_POST['confirm_password'] ?? '');

    if ($username === '' || $email === '' || $password === '' || $confirm === '') {
        $message = "⚠️ All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "❌ Invalid email format.";
    } elseif ($password !== $confirm) {
        $message = "❌ Passwords do not match.";
    } else {
        // ✅ Check if email already exists
        $check = $conn->prepare("SELECT id FROM users WHERE email=? LIMIT 1");
        $check->bind_param("s", $email);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $message = "⚠️ Email already exists!";
        } else {
            // ✅ Hash password
            $hashed = password_hash($password, PASSWORD_DEFAULT);

            // ✅ Insert admin record
            $stmt = $conn->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, 'admin')");
            $stmt->bind_param("sss", $username, $email, $hashed);

            if ($stmt->execute()) {
                $message = "✅ Admin account created successfully!";
            } else {
                $message = "❌ Error: " . $conn->error;
            }

            $stmt->close();
        }
        $check->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Create Admin | Hospital Management System</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<style>
* {
  margin: 0; padding: 0; box-sizing: border-box;
  font-family: 'Poppins', sans-serif;
}
body {
  background: linear-gradient(120deg, #d4fc79 0%, #96e6a1 100%);
  display: flex; align-items: center; justify-content: center;
  height: 100vh;
}
.container {
  background: #fff;
  padding: 40px 35px;
  border-radius: 16px;
  box-shadow: 0 8px 24px rgba(0,0,0,0.1);
  width: 400px;
  text-align: center;
}
h2 {
  color: #0a8754;
  margin-bottom: 20px;
  font-size: 1.8rem;
  font-weight: 700;
}
.input-group {
  margin-bottom: 18px;
  text-align: left;
}
label {
  font-weight: 600;
  color: #333;
  font-size: 0.95rem;
}
input {
  width: 100%;
  padding: 10px 12px;
  margin-top: 6px;
  border: 1px solid #ccc;
  border-radius: 8px;
  outline: none;
  font-size: 1rem;
  transition: 0.2s;
}
input:focus {
  border-color: #0a8754;
  box-shadow: 0 0 6px rgba(10,135,84,0.3);
}
button {
  width: 100%;
  background: linear-gradient(90deg, #0a8754 0%, #007f5f 100%);
  color: white;
  border: none;
  padding: 12px;
  border-radius: 8px;
  cursor: pointer;
  font-size: 1.05rem;
  font-weight: bold;
  transition: 0.3s;
}
button:hover {
  background: #066c44;
}
.message {
  background: #f2f2f2;
  color: #333;
  padding: 10px;
  border-radius: 8px;
  margin-bottom: 18px;
  font-size: 0.95rem;
}
.success { background: #d4edda; color: #155724; }
.error { background: #f8d7da; color: #721c24; }
.footer {
  margin-top: 15px;
  font-size: 0.9rem;
  color: #555;
}
</style>
</head>
<body>
  <div class="container">
    <h2><i class="fas fa-user-plus"></i> Create Admin</h2>

    <?php if ($message): ?>
      <div class="message <?= (strpos($message, '✅') !== false) ? 'success' : 'error'; ?>">
        <?= htmlspecialchars($message) ?>
      </div>
    <?php endif; ?>

    <form method="POST" action="">
      <div class="input-group">
        <label for="username"><i class="fas fa-user"></i> Username</label>
        <input type="text" name="username" id="username" placeholder="Enter username" required>
      </div>
      <div class="input-group">
        <label for="email"><i class="fas fa-envelope"></i> Email</label>
        <input type="email" name="email" id="email" placeholder="Enter email" required>
      </div>
      <div class="input-group">
        <label for="password"><i class="fas fa-lock"></i> Password</label>
        <input type="password" name="password" id="password" placeholder="Enter password" required>
      </div>
      <div class="input-group">
        <label for="confirm_password"><i class="fas fa-lock"></i> Confirm Password</label>
        <input type="password" name="confirm_password" id="confirm_password" placeholder="Confirm password" required>
      </div>
      <button type="submit" name="create"><i class="fas fa-save"></i> Create Admin</button>
    </form>

    <div class="footer">
      <p>© <?= date('Y') ?> Hospital Management System</p>
    </div>
  </div>
</body>
</html>
