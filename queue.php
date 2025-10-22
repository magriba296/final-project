<?php
session_start();

// ✅ Restrict access to admins or receptionists only
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'receptionist'])) {
    header("Location: admin_login.php");
    exit();
}

// ✅ Database connection
$conn = new mysqli("localhost", "root", "", "hospital_db");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// ✅ Handle actions safely
if (isset($_GET['action'], $_GET['id'])) {
    $id = (int) $_GET['id'];
    $action = $_GET['action'];

    // --- FIXED SERVE LOGIC ---
    if ($action === 'serve') {
        // Reset any currently serving patient to completed before serving a new one
        $conn->query("UPDATE queue SET status='completed' WHERE status='serving'");
        // Now mark the selected patient as serving
        $stmt = $conn->prepare("UPDATE queue SET status='serving' WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();

    } elseif ($action === 'call') {
        $stmt = $conn->prepare("UPDATE queue SET status='called' WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();

    } elseif ($action === 'done') {
        $stmt = $conn->prepare("UPDATE queue SET status='completed' WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();

    } elseif ($action === 'remove') {
        $stmt = $conn->prepare("DELETE FROM queue WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
    }

    header("Location: queue.php");
    exit();
}

// ✅ Add new patient to queue
if (isset($_POST['add_queue'])) {
    $patient_name = trim($_POST['patient_name']);
    if ($patient_name !== "") {
        $last = $conn->query("SELECT ticket_no FROM queue ORDER BY ticket_no DESC LIMIT 1");
        $nextNo = ($last->num_rows > 0) ? ($last->fetch_assoc()['ticket_no'] + 1) : 1;
        $ticket_code = 'Q' . str_pad($nextNo, 4, '0', STR_PAD_LEFT);

        $stmt = $conn->prepare("INSERT INTO queue (patient_name, ticket_no, ticket_number, status) VALUES (?, ?, ?, 'waiting')");
        $stmt->bind_param("sis", $patient_name, $nextNo, $ticket_code);
        $stmt->execute();
    }

    header("Location: queue.php");
    exit();
}

// ✅ Fetch queues
$current = $conn->query("SELECT * FROM queue WHERE status='serving' ORDER BY created_at DESC LIMIT 1")->fetch_assoc();
$waiting = $conn->query("SELECT * FROM queue WHERE status='waiting' ORDER BY created_at ASC");
$merged = $conn->query("SELECT * FROM queue WHERE status IN ('called','completed') ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta http-equiv="refresh" content="30"> <!-- auto refresh -->
<title>Queue Management | Hospital System</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
<style>
body {
  font-family: 'Poppins', sans-serif;
  background: url('https://images.unsplash.com/photo-1584467735815-f778f274e296?auto=format&fit=crop&w=1400&q=80') no-repeat center/cover;
  margin: 0; padding: 0; color: #333; backdrop-filter: blur(5px);
}
header {
  background: rgba(37,117,252,0.95); color: white;
  padding: 18px 40px; display: flex; justify-content: space-between; align-items: center;
}
header h2 { margin: 0; font-size: 22px; }
header a {
  color: white; background: rgba(255,255,255,0.2); padding: 10px 18px;
  border-radius: 6px; text-decoration: none; font-weight: 500;
}
.container {
  width: 85%; margin: 40px auto; background: rgba(255,255,255,0.95);
  padding: 30px; border-radius: 12px; box-shadow: 0 8px 20px rgba(0,0,0,0.2);
}
h3 { text-align: center; margin: 20px 0; color: #0f172a; }

.add-form { text-align: center; margin-bottom: 25px; }
input[type="text"] {
  padding: 10px 14px; border: 1px solid #ccc; border-radius: 8px; width: 300px;
}
button {
  background: #2575fc; color: white; border: none; padding: 10px 16px; border-radius: 8px;
  cursor: pointer; font-weight: 600;
}
button:hover { background: #1a5dd1; }

.now-serving {
  background: #e8f0ff; padding: 20px; border-radius: 10px; text-align: center;
  font-size: 20px; font-weight: 600; color: #003366; margin-bottom: 25px;
}

table {
  width: 100%; border-collapse: collapse; background: white; border-radius: 10px; overflow: hidden;
}
th, td {
  padding: 12px 14px; border-bottom: 1px solid #ddd; text-align: left;
}
th { background: #2575fc; color: white; }
tr:hover { background: #f1f5ff; }

.status {
  padding: 4px 8px; border-radius: 5px; color: white; font-size: 13px;
}
.status.waiting { background: #ffc107; }
.status.called { background: #17a2b8; }
.status.serving { background: #28a745; }
.status.completed { background: #6c757d; }

.btn {
  padding: 6px 12px; border-radius: 6px; text-decoration: none; color: white;
  font-size: 13px; transition: 0.2s; margin-right: 4px;
}
.serve { background: #28a745; }
.call { background: #17a2b8; }
.done { background: #6f42c1; }
.remove { background: #dc3545; }
.serve:hover { background: #218838; }
.call:hover { background: #138496; }
.done:hover { background: #5936a2; }
.remove:hover { background: #c82333; }

footer {
  text-align: center; color: #555; margin-top: 30px; font-size: 14px;
}
</style>
</head>
<body>

<header>
  <h2><i class="fa-solid fa-people-group"></i> Queue Management</h2>
  <a href="admin_dashboard.php"><i class="fa-solid fa-arrow-left"></i> Back to Dashboard</a>
</header>

<div class="container">
  <h3><i class="fa-solid fa-list"></i> Live Queue Management System</h3>

  <div class="now-serving">
    <?php if ($current): ?>
      Now Serving: <strong><?= htmlspecialchars($current['patient_name']) ?></strong><br>
      Ticket No: <span style="color:#2575fc;"><?= htmlspecialchars($current['ticket_number']) ?></span>
    <?php else: ?>
      <strong>No patient is being served currently.</strong>
    <?php endif; ?>
  </div>

  <div class="add-form">
    <form method="POST">
      <input type="text" name="patient_name" placeholder="Enter patient name..." required>
      <button type="submit" name="add_queue"><i class="fa-solid fa-plus"></i> Add to Queue</button>
    </form>
  </div>

  <h3>Waiting Patients</h3>
  <table>
    <tr>
      <th>#</th>
      <th>Patient Name</th>
      <th>Ticket</th>
      <th>Status</th>
      <th>Created</th>
      <th>Actions</th>
    </tr>
    <?php if ($waiting->num_rows > 0): $i = 1; ?>
      <?php while ($row = $waiting->fetch_assoc()): ?>
      <tr>
        <td><?= $i++ ?></td>
        <td><?= htmlspecialchars($row['patient_name']) ?></td>
        <td><?= htmlspecialchars($row['ticket_number']) ?></td>
        <td><span class="status <?= $row['status'] ?>"><?= ucfirst($row['status']) ?></span></td>
        <td><?= $row['created_at'] ?></td>
        <td>
          <a href="?action=serve&id=<?= $row['id'] ?>" class="btn serve">Serve</a>
          <a href="?action=call&id=<?= $row['id'] ?>" class="btn call">Call</a>
          <a href="?action=remove&id=<?= $row['id'] ?>" class="btn remove">Remove</a>
        </td>
      </tr>
      <?php endwhile; ?>
    <?php else: ?>
      <tr><td colspan="6" style="text-align:center;">No patients waiting.</td></tr>
    <?php endif; ?>
  </table>

  <h3 style="margin-top:40px;">Called / Completed Patients</h3>
  <table>
    <tr>
      <th>#</th>
      <th>Patient Name</th>
      <th>Ticket</th>
      <th>Status</th>
      <th>Created</th>
      <th>Action</th>
    </tr>
    <?php if ($merged->num_rows > 0): $j = 1; ?>
      <?php while ($row = $merged->fetch_assoc()): ?>
      <tr>
        <td><?= $j++ ?></td>
        <td><?= htmlspecialchars($row['patient_name']) ?></td>
        <td><?= htmlspecialchars($row['ticket_number']) ?></td>
        <td><span class="status <?= $row['status'] ?>"><?= ucfirst($row['status']) ?></span></td>
        <td><?= $row['created_at'] ?></td>
        <td>
          <?php if ($row['status'] === 'called'): ?>
            <a href="?action=done&id=<?= $row['id'] ?>" class="btn done">Mark Done</a>
          <?php endif; ?>
        </td>
      </tr>
      <?php endwhile; ?>
    <?php else: ?>
      <tr><td colspan="6" style="text-align:center;">No called or completed patients.</td></tr>
    <?php endif; ?>
  </table>
</div>

<footer>
  &copy; <?= date('Y') ?> Hospital Queue Management System. All rights reserved.
</footer>

</body>
</html>
