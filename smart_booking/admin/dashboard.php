<?php
session_start();
require_once '../config/db.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin'){
    header("Location: ../auth/login.php");
    exit;
}

$search = $_GET['search'] ?? '';

// ----- ADD USER -----
if(isset($_POST['add_user'])){
    $stmt = $conn->prepare("INSERT INTO users (full_name, email, role, password) VALUES (?,?,?,?)");
    $stmt->bind_param("ssss", $_POST['full_name'], $_POST['email'], $_POST['role'], password_hash($_POST['password'], PASSWORD_DEFAULT));
    $stmt->execute() ? $success="User added!" : $error="Failed!";
}

// ----- EDIT USER -----
if(isset($_POST['edit_user'])){
    $id=$_POST['user_id'];
    if(!empty($_POST['password'])){
        $stmt=$conn->prepare("UPDATE users SET full_name=?, email=?, role=?, password=? WHERE id=?");
        $stmt->bind_param("ssssi",$_POST['full_name'],$_POST['email'],$_POST['role'],password_hash($_POST['password'],PASSWORD_DEFAULT),$id);
    } else {
        $stmt=$conn->prepare("UPDATE users SET full_name=?, email=?, role=? WHERE id=?");
        $stmt->bind_param("sssi",$_POST['full_name'],$_POST['email'],$_POST['role'],$id);
    }
    $stmt->execute() ? $success="Updated!" : $error="Failed!";
}

// ----- DELETE USER -----
if(isset($_GET['delete_user'])){
    $conn->query("DELETE FROM users WHERE id=".$_GET['delete_user']);
    $success="Deleted!";
}

// ----- FETCH USERS WITH SEARCH -----
if($search!=''){
    $stmt=$conn->prepare("SELECT * FROM users WHERE full_name LIKE ? OR email LIKE ? OR reg_no LIKE ? ORDER BY role ASC, full_name ASC");
    $like="%$search%";
    $stmt->bind_param("sss",$like,$like,$like);
    $stmt->execute();
    $users=$stmt->get_result();
}else{
    $users=$conn->query("SELECT * FROM users ORDER BY role ASC, full_name ASC");
}

// ----- FETCH BOOKINGS -----
$bookings=$conn->query("
SELECT b.*, s.full_name student_name, t.full_name teacher_name, ts.slot_time
FROM bookings b
JOIN users s ON b.student_id=s.id
JOIN users t ON b.teacher_id=t.id
JOIN teacher_slots ts ON b.slot_id=ts.id
ORDER BY ts.slot_time DESC
");

// ----- STATS -----
$total_students=$conn->query("SELECT COUNT(*) c FROM users WHERE role='student'")->fetch_assoc()['c'];
$total_teachers=$conn->query("SELECT COUNT(*) c FROM users WHERE role='teacher'")->fetch_assoc()['c'];
$total_bookings=$conn->query("SELECT COUNT(*) c FROM bookings")->fetch_assoc()['c'];
$approved=$conn->query("SELECT COUNT(*) c FROM bookings WHERE status='approved'")->fetch_assoc()['c'];
$pending=$conn->query("SELECT COUNT(*) c FROM bookings WHERE status='pending'")->fetch_assoc()['c'];
$denied=$conn->query("SELECT COUNT(*) c FROM bookings WHERE status='denied'")->fetch_assoc()['c'];
?>

<!DOCTYPE html>
<html>
<head>
<title>Admin Dashboard</title>
<script src="https://cdn.tailwindcss.com"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body class="bg-gray-100 flex">

<!-- Sidebar -->
<aside class="w-64 bg-white shadow p-4 flex flex-col">
<h2 class="text-xl font-bold mb-4">Admin Dashboard</h2>
<a href="../auth/logout.php" class="bg-red-500 text-white px-3 py-1 rounded mb-2">Logout</a>
</aside>

<!-- Main Content -->
<main class="flex-1 p-6">

<!-- Messages -->
<?php if(isset($success)) echo "<p class='bg-green-100 text-green-700 p-2 rounded mb-2'>$success</p>"; ?>
<?php if(isset($error)) echo "<p class='bg-red-100 text-red-700 p-2 rounded mb-2'>$error</p>"; ?>

<!-- Stats -->
<div class="grid grid-cols-4 gap-4 mb-6">
<div class="bg-white p-4 text-center rounded shadow">Students<br><b><?php echo $total_students;?></b></div>
<div class="bg-white p-4 text-center rounded shadow">Teachers<br><b><?php echo $total_teachers;?></b></div>
<div class="bg-white p-4 text-center rounded shadow">Bookings<br><b><?php echo $total_bookings;?></b></div>
<div class="bg-white p-4 text-center rounded shadow">Approved<br><b><?php echo $approved;?></b></div>
</div>

<!-- Chart -->
<div class="bg-white p-4 rounded shadow mb-6">
<canvas id="chart"></canvas>
</div>
<script>
new Chart(document.getElementById('chart'),{
type:'doughnut',
data:{
    labels:['Approved','Pending','Denied'],
    datasets:[{
        data:[<?php echo $approved;?>,<?php echo $pending;?>,<?php echo $denied;?>],
        backgroundColor:['#16a34a','#facc15','#dc2626']
    }]
}
});
</script>

<!-- Add User -->
<div class="bg-white p-4 mb-6 rounded shadow">
<h3 class="font-bold mb-2">Add User</h3>
<form method="POST" class="flex flex-col gap-2">
<input name="full_name" placeholder="Full Name" class="border p-2" required>
<input name="email" placeholder="Email" class="border p-2" required>
<input name="password" placeholder="Password" class="border p-2" required>
<select name="role" class="border p-2" required>
<option value="">Select Role</option>
<option value="student">Student</option>
<option value="teacher">Teacher</option>
<option value="admin">Admin</option>
</select>
<button name="add_user" class="bg-green-500 text-white p-2 rounded hover:bg-green-600">Add</button>
</form>
</div>

<!-- Search Users -->
<form method="GET" class="flex gap-2 mb-4">
<input name="search" value="<?php echo htmlspecialchars($search);?>" placeholder="Search name/email/reg no" class="border p-2 w-full">
<button class="bg-blue-500 text-white px-4 rounded hover:bg-blue-600">Search</button>
</form>

<!-- Users Table -->
<div class="bg-white p-4 rounded shadow mb-6 overflow-x-auto">
<h3 class="font-bold mb-2">All Users</h3>
<table class="w-full border-collapse">
<tr class="bg-gray-200">
<th class="border px-4 py-2">Name</th>
<th class="border px-4 py-2">Email / Reg No</th>
<th class="border px-4 py-2">Grade</th>
<th class="border px-4 py-2">Role</th>
<th class="border px-4 py-2">Action</th>
</tr>

<?php while($u=$users->fetch_assoc()): ?>
<tr>
<td class="border px-4 py-2"><?php echo $u['full_name'];?></td>
<td class="border px-4 py-2"><?php echo $u['role']=='student' ? ($u['reg_no'] ?? '-') : $u['email'];?></td>
<td class="border px-4 py-2"><?php echo $u['role']=='student' ? ($u['grade'] ?? '-') : '-';?></td>
<td class="border px-4 py-2"><?php echo ucfirst($u['role']);?></td>
<td class="border px-4 py-2 flex gap-2">
    <!-- Edit -->
    <button onclick="document.getElementById('edit<?php echo $u['id'];?>').classList.toggle('hidden')" class="bg-green-500 text-white px-2 py-1 rounded hover:bg-green-600">Edit</button>
    <!-- Delete -->
    <a href="?delete_user=<?php echo $u['id'];?>" class="bg-red-500 text-white px-2 py-1 rounded hover:bg-red-600" onclick="return confirm('Delete this user?')">Delete</a>
    <!-- Report -->
    <a href="generate_report.php?user_id=<?php echo $u['id'];?>" class="bg-purple-500 text-white px-2 py-1 rounded hover:bg-purple-600">Report</a>
</td>
</tr>

<!-- Edit Form -->
<tr id="edit<?php echo $u['id'];?>" class="hidden bg-gray-50">
<td colspan="5">
<form method="POST" class="flex gap-2 p-2 flex-wrap">
<input type="hidden" name="user_id" value="<?php echo $u['id'];?>">
<input name="full_name" value="<?php echo $u['full_name'];?>" class="border p-1" placeholder="Full Name">
<input name="email" value="<?php echo $u['email'];?>" class="border p-1" placeholder="Email">
<input name="password" placeholder="New Password" class="border p-1">
<select name="role" class="border p-1">
<option value="student" <?php if($u['role']=='student') echo 'selected';?>>Student</option>
<option value="teacher" <?php if($u['role']=='teacher') echo 'selected';?>>Teacher</option>
<option value="admin" <?php if($u['role']=='admin') echo 'selected';?>>Admin</option>
</select>
<button name="edit_user" class="bg-blue-500 text-white px-2 py-1 rounded hover:bg-blue-600">Save</button>
</form>
</td>
</tr>

<?php endwhile; ?>
</table>
</div>

<!-- Bookings Table -->
<div class="bg-white p-4 rounded shadow overflow-x-auto">
<h3 class="font-bold mb-2">All Bookings</h3>
<a href="?export_csv=1" class="bg-yellow-500 text-white px-2 py-1 rounded hover:bg-yellow-600 mb-2 inline-block">Export CSV</a>
<table class="w-full border-collapse">
<tr class="bg-gray-200">
<th class="border px-4 py-2">Student</th>
<th class="border px-4 py-2">Teacher</th>
<th class="border px-4 py-2">Slot Time</th>
<th class="border px-4 py-2">Status</th>
<th class="border px-4 py-2">Feedback</th>
</tr>
<?php while($b=$bookings->fetch_assoc()): ?>
<tr>
<td class="border px-4 py-2"><?php echo $b['student_name'];?></td>
<td class="border px-4 py-2"><?php echo $b['teacher_name'];?></td>
<td class="border px-4 py-2"><?php echo date('d M Y, h:i A', strtotime($b['slot_time']));?></td>
<td class="border px-4 py-2">
<?php
$status=$b['status'];
$color=$status=='approved'?'text-green-700':($status=='denied'?'text-red-700':'text-yellow-600');
echo "<span class='$color font-semibold'>".ucfirst($status)."</span>";
?>
</td>
<td class="border px-4 py-2"><?php echo $b['feedback'] ?? '-';?></td>
</tr>
<?php endwhile; ?>
</table>
</div>

</main>
</body>
</html>