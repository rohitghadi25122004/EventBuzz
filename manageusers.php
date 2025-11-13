<?php
session_start();
include('db.php');
include('header2.php');

$error_message = "";

// Handle user addition
if (isset($_POST['add_user'])) {
    $user_type = $_POST['user_type'];
    $full_name = $_POST['full_name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $password = $_POST['password'];

    // Check if email already exists
    $checkStmt = $conn->prepare("SELECT COUNT(*) FROM users WHERE email = :email");
    $checkStmt->execute(['email' => $email]);
    if ($checkStmt->fetchColumn() > 0) {
        $error_message = "Error: This email is already registered!";
    } else {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (user_type, full_name, email, phone, password) VALUES (:user_type, :full_name, :email, :phone, :password)");
        $stmt->execute([
            'user_type' => $user_type,
            'full_name' => $full_name,
            'email' => $email,
            'phone' => $phone,
            'password' => $hashed_password
        ]);
    }
}

// Handle user update
if (isset($_POST['update_user'])) {
    $user_id = $_POST['user_id'];
    $user_type = $_POST['user_type'];
    $full_name = $_POST['full_name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];

    $stmt = $conn->prepare("UPDATE users SET user_type = :user_type, full_name = :full_name, email = :email, phone = :phone WHERE id = :user_id");
    $stmt->execute([
        'user_type' => $user_type,
        'full_name' => $full_name,
        'email' => $email,
        'phone' => $phone,
        'user_id' => $user_id
    ]);
}

// Handle user deletion
if (isset($_GET['delete_user'])) {
    $user_id = $_GET['delete_user'];
    $stmt = $conn->prepare("DELETE FROM users WHERE id = :user_id");
    $stmt->execute(['user_id' => $user_id]);
}

// Fetch all users
$stmt = $conn->prepare("SELECT * FROM users");
$stmt->execute();
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="style.css">
    
    <style>
        body { background: linear-gradient(135deg, #ff6f61, #ffcc00, #0071fb); }
        .container { max-width: 800px; margin: 20px auto; padding: 20px; background: rgba(255, 255, 255, 0.9); border-radius: 10px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        th { background: #0071fb; color: white; }
        .btn { padding: 8px 12px; border: none; color: white; border-radius: 5px; cursor: pointer; text-decoration: none; }
        .btn-edit { background: #ffcc00; }
        .btn-delete { background: #ff6f61; }
        .btn-add { background: #0071fb; }
        .btn-logout { background: #ff3b30; padding: 10px 15px; font-size: 16px; font-weight: bold; border-radius: 5px; margin-top: 10px; }
        .modal { display: none; position: fixed; left: 50%; top: 50%; transform: translate(-50%, -50%); width: 50%; background: white; padding: 20px; border-radius: 10px; }
        .error-message { color: red; font-weight: bold; margin-top: 10px; }
    </style>
</head>
<body>

<div class="flex">
    <!-- Sidebar -->
    <div class="w-64 bg-gray-200 min-h-screen fixed">
        <div class="p-4 text-gray-700 text-lg font-semibold">Event Management System | Admin Panel</div>
        <ul class="mt-4">
            <li class="px-4 py-2 hover:bg-gray-300"><a href="dashboard.php" class="flex items-center"><i class="fas fa-tachometer-alt mr-2"></i> Dashboard</a></li>
            <li class="px-4 py-2 hover:bg-gray-300"><a href="events.php" class="flex items-center"><i class="fas fa-calendar-alt mr-2"></i> Events</a></li>
            <li class="px-4 py-2 hover:bg-gray-300"><a href="manageusers.php" class="flex items-center"><i class="fas fa-users mr-2"></i> Manage Users</a></li>
            <li class="px-4 py-2 hover:bg-gray-300"><a href="managebookings.php" class="flex items-center"><i class="fas fa-book mr-2"></i> Manage Bookings</a></li>
        </ul>
    </div>

    <div class="container ml-64">
        <h1>Manage Users</h1>
        <button class="btn btn-add" onclick="openModal()">Add New User</button>
        
        <?php if (!empty($error_message)): ?>
            <p class="error-message"><?= $error_message; ?></p>
        <?php endif; ?>

        <table>
            <tr><th>ID</th><th>User Type</th><th>Full Name</th><th>Email</th><th>Phone</th><th>Actions</th></tr>
            <?php foreach ($users as $user): ?>
            <tr>
                <td><?= $user['id']; ?></td>
                <td><?= ucfirst($user['user_type']); ?></td>
                <td><?= $user['full_name']; ?></td>
                <td><?= $user['email']; ?></td>
                <td><?= $user['phone']; ?></td>
                <td>
                    <button class="btn btn-edit" onclick="editUser(<?= $user['id']; ?>, '<?= $user['user_type']; ?>', '<?= $user['full_name']; ?>', '<?= $user['email']; ?>', '<?= $user['phone']; ?>')">Edit</button>
                    <a href="?delete_user=<?= $user['id']; ?>" class="btn btn-delete" onclick="return confirm('Are you sure?')">Delete</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>

        <!-- Logout Button -->
        <form action="logout.php" method="POST">
            <button type="submit" class="btn btn-logout">Logout</button>
        </form>
    </div>
</div>

<div id="userModal" class="modal">
    <h2 id="modalTitle">Add User</h2>
    <form method="POST">
        <input type="hidden" id="user_id" name="user_id">
        <label>User Type:</label>
        <select id="user_type" name="user_type">
            <option value="admin">Admin</option>
            <option value="user">User</option>
        </select>
        <label>Full Name:</label>
        <input type="text" id="full_name" name="full_name" required>
        <label>Email:</label>
        <input type="email" id="email" name="email" required>
        <label>Phone:</label>
        <input type="tel" id="phone" name="phone" required pattern="[0-9]{10}">
        <label>Password:</label>
        <input type="password" id="password" name="password">
        <button type="submit" class="btn btn-add" name="add_user" id="saveBtn">Save</button>
    </form>
</div>

<script>
function openModal() {
    document.getElementById("userModal").style.display = "block";
}

function editUser(id, type, name, email, phone) {
    openModal();
    document.getElementById("user_id").value = id;
    document.getElementById("user_type").value = type;
    document.getElementById("full_name").value = name;
    document.getElementById("email").value = email;
    document.getElementById("phone").value = phone;
    document.getElementById("saveBtn").name = "update_user";
}
</script>

<?php include('footer.php'); ?>
</body>
</html>
