<?php
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['register'])) {

    $conn = new mysqli("localhost", "root", "", "hospital_db");
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    // Collect and sanitize inputs
    $username = trim($_POST['username'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($email) || empty($password)) {
        $error = "⚠️ All fields are required.";
    } else {
        // Check if email or username already exists
        $check = $conn->prepare("SELECT id FROM users WHERE email=? OR username=? LIMIT 1");
        $check->bind_param("ss", $email, $username);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $error = "🚫 Email or Username already exists.";
        } else {
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // Insert new patient
            $stmt = $conn->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, 'patient')");
            $stmt->bind_param("sss", $username, $email, $hashed_password);

            if ($stmt->execute()) {
                header("Location: login.php?registered=1");
                exit();
            } else {
                $error = "❌ Database error: " . $stmt->error;
            }
            $stmt->close();
        }
        $check->close();
    }

    $conn->close();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Patient Registration | Hospital System</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            margin: 0;
            padding: 0;
            min-height: 100vh;
            font-family: 'Poppins', sans-serif;
            background: url('https://cdn.pixabay.com/photo/2017/08/30/07/56/hospital-2691559_1280.jpg') no-repeat center center/cover;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .register-container {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 22px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.2);
            padding: 40px 32px 32px 32px;
            text-align: center;
            max-width: 370px;
            width: 100%;
            backdrop-filter: blur(6px);
        }
        h2 {
            font-size: 2rem;
            color: #0546a0;
            margin-bottom: 18px;
            font-weight: 700;
        }
        form {
            display: flex;
            flex-direction: column;
            gap: 18px;
        }
        label {
            font-size: 1rem;
            color: #0546a0;
            font-weight: 500;
            text-align: left;
        }
        input {
            padding: 12px 14px;
            border-radius: 10px;
            border: 1px solid #b3d1ff;
            background: #f7fbff;
            font-size: 1rem;
            color: #222;
            outline: none;
        }
        input:focus {
            box-shadow: 0 0 8px #70b7ff;
        }
        button {
            padding: 13px;
            background: linear-gradient(90deg, #0546a0 0%, #70b7ff 100%);
            color: #fff;
            font-weight: 600;
            border-radius: 10px;
            border: none;
            font-size: 1.08rem;
            box-shadow: 0 2px 8px rgba(112,183,255,0.10);
            cursor: pointer;
            transition: transform 0.2s;
        }
        button:hover {
            transform: scale(1.04);
        }
        .alert {
            margin-bottom: 18px;
            padding: 10px 12px;
            border-radius: 8px;
            font-size: 1rem;
        }
        .error { background: #ffd2d2; color: #d8000c; border-left: 4px solid #d8000c; }
        .success { background: #eaffea; color: #28a745; border-left: 4px solid #28a745; }
    </style>
</head>
<body>
    <div class="register-container">
        <h2>Patient Registration</h2>

        <?php if (!empty($error)): ?>
            <div class="alert error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form action="" method="POST" autocomplete="on">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" placeholder="e.g. john_doe" required autocomplete="username">

            <label for="email">Email</label>
            <input type="email" id="email" name="email" placeholder="e.g. patient@email.com" required>

            <label for="password">Password</label>
            <input type="password" id="password" name="password" placeholder="Enter password" required>

            <button type="submit" name="register">Register</button>
        </form>

        <div style="margin-top:18px;">
            <a href="login.php" style="color:#0546a0; text-decoration:underline; font-size:0.95rem;">Already have an account? Login</a>
        </div>
    </div>
</body>
</html>
