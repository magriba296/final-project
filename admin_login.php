<?php
session_start();

// ✅ Redirect if admin already logged in
if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'admin') {
    header("Location: admin_dashboard.php");
    exit();
}

// ✅ Database connection
$conn = new mysqli("localhost", "root", "", "hospital_db");
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

$error = "";

if (isset($_POST['login'])) {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $error = "⚠️ Please fill in all fields.";
    } else {
        // ✅ Securely fetch admin record
        $stmt = $conn->prepare("SELECT id, username, email, password, role FROM users WHERE email = ? AND role = 'admin' LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && $result->num_rows === 1) {
            $user = $result->fetch_assoc();

            // ✅ Verify hashed password
            if (password_verify($password, $user['password'])) {
                // ✅ Set secure session variables
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];

                header("Location: admin_dashboard.php");
                exit();
            } else {
                $error = "❌ Invalid password. Please try again.";
            }
        } else {
            $error = "❌ No admin account found for that email.";
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Login | Hospital Management System</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<style>
* {
  margin: 0; padding: 0; box-sizing: border-box;
  font-family: 'Poppins', sans-serif;
}
body {
  background: linear-gradient(135deg, #74b9ff 0%, #0984e3 100%);
  display: flex;
  align-items: center;
  justify-content: center;
  height: 100vh;
  overflow: hidden;
}
.login-container {
  background: #ffffff;
  padding: 40px 35px;
  border-radius: 18px;
  box-shadow: 0 10px 25px rgba(0,0,0,0.15);
  width: 360px;
  text-align: center;
  transition: 0.3s;
}
.login-container:hover {
  transform: translateY(-3px);
  box-shadow: 0 12px 28px rgba(0,0,0,0.18);
}
.login-container h2 {
  color: #0056b3;
  margin-bottom: 20px;
  font-size: 1.9rem;
  font-weight: 700;
}
.input-group {
  margin-bottom: 18px;
  text-align: left;
}
.input-group label {
  font-weight: 600;
  color: #333;
  font-size: 0.95rem;
}
.input-group input {
  width: 100%;
  padding: 10px 12px;
  margin-top: 6px;
  border: 1px solid #ccc;
  border-radius: 8px;
  outline: none;
  font-size: 1rem;
  transition: all 0.25s ease-in-out;
}
.input-group input:focus {
  border-color: #4f8cff;
  box-shadow: 0 0 6px rgba(79,140,255,0.3);
}
button {
  width: 100%;
  background: linear-gradient(90deg, #4f8cff 0%, #0056b3 100%);
  color: white;
  border: none;
  padding: 12px;
  border-radius: 8px;
  cursor: pointer;
  font-size: 1.05rem;
  font-weight: bold;
  transition: 0.3s ease;
}
button:hover {
  background: linear-gradient(90deg, #0056b3 0%, #003d80 100%);
}
.error {
  background: #ffe6e6;
  color: #b30000;
  padding: 10px;
  border-radius: 8px;
  margin-bottom: 18px;
  font-size: 0.95rem;
  text-align: left;
}
.footer {
  margin-top: 15px;
  font-size: 0.9rem;
  color: #555;
}
@media (max-width: 400px) {
  .login-container {
    width: 90%;
    padding: 30px 20px;
  }
}
</style>
</head>
<body>
  <div class="login-container">
    <h2><i class="fas fa-user-shield"></i> Admin Login</h2>

    <?php if ($error): ?>
      <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="">
      <div class="input-group">
        <label for="email"><i class="fas fa-envelope"></i> Email</label>
        <input type="email" name="email" id="email" placeholder="Enter your email" required>
      </div>

      <div class="input-group">
        <label for="password"><i class="fas fa-lock"></i> Password</label>
        <input type="password" name="password" id="password" placeholder="Enter your password" required>
      </div>

      <button type="submit" name="login"><i class="fas fa-sign-in-alt"></i> Login</button>
    </form>

    <div class="footer">
      <p>© <?= date('Y') ?> Hospital Management System</p>
    </div>
  </div>
</body>
</html>
