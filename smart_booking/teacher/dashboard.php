<?php
session_start();
require_once '../config/db.php';

// SHOW ERRORS
error_reporting(E_ALL);
ini_set('display_errors', 1);

if(!isset($_SESSION['user_id']) || $_SESSION['role']!='teacher'){
    header("Location: ../auth/login.php");
    exit;
}

$teacher_id = $_SESSION['user_id'];

// ------------------ NOTIFICATION COUNT ------------------
$notif_count = 0;
$res_notif = $conn->query("SELECT COUNT(*) as total FROM notifications WHERE user_id=$teacher_id AND is_read=0");
if($res_notif){
    $notif_count = $res_notif->fetch_assoc()['total'];
}

// FILTER
$filter = $_GET['filter'] ?? 'all';

// ------------------ TEACHER INFO ------------------
$teacher = $conn->query("SELECT * FROM users WHERE id=$teacher_id")->fetch_assoc();

// ------------------ PROFILE UPDATE ------------------
$success_msg = $error_msg = '';
if(isset($_POST['update_profile'])){
    $stmt = $conn->prepare("UPDATE users SET full_name=?, email=?, subject_name=? WHERE id=?");
    $stmt->bind_param("sssi", $_POST['full_name'], $_POST['email'], $_POST['subject_name'], $teacher_id);

    if($stmt->execute()){
        $success_msg = "Profile updated successfully!";
        $teacher = $conn->query("SELECT * FROM users WHERE id=$teacher_id")->fetch_assoc();
    } else {
        $error_msg = "Failed to update profile.";
    }
}

// ------------------ DELETE SLOT ------------------
if(isset($_POST['delete_slot'])){
    $slot_id = $_POST['slot_id'];
    $check = $conn->query("SELECT * FROM bookings WHERE slot_id=$slot_id AND status='approved'");
    if($check->num_rows == 0){
        $conn->query("DELETE FROM teacher_slots WHERE id=$slot_id");
    } else {
        $error_msg = "Cannot delete slot. Already booked!";
    }
}

// ------------------ CREATE SLOT ------------------
if(isset($_POST['create_slot'])){
    $time = $_POST['slot_time'];
    $check = $conn->query("SELECT * FROM teacher_slots WHERE teacher_id=$teacher_id AND slot_time='$time'");
    if($check->num_rows == 0){
        $conn->query("INSERT INTO teacher_slots (teacher_id, slot_time, status) VALUES ($teacher_id, '$time', 'available')");
    }
}

// ------------------ HANDLE BOOKING UPDATE ------------------
if(isset($_POST['update'])){
    $id = $_POST['booking_id'];
    $status = $_POST['status'];
    $feedback = $_POST['feedback'];

    $data = $conn->query("SELECT student_id, slot_id FROM bookings WHERE id=$id")->fetch_assoc();
    $student_id = $data['student_id'];
    $slot_id = $data['slot_id'];

    $stmt = $conn->prepare("UPDATE bookings SET status=?, feedback=? WHERE id=?");
    $stmt->bind_param("ssi",$status,$feedback,$id);
    $stmt->execute();

    if($status == 'approved'){
        $conn->query("UPDATE teacher_slots SET status='booked' WHERE id=$slot_id");
    } elseif($status=='denied') {
        $conn->query("UPDATE teacher_slots SET status='available' WHERE id=$slot_id");
    }

    $message = "Your booking has been $status.";
    if(!empty($feedback)){
        $message .= " Feedback: $feedback";
    }

    $stmt_notif = $conn->prepare("INSERT INTO notifications (user_id, message, is_read, created_at) VALUES (?, ?, 0, NOW())");
    $stmt_notif->bind_param("is", $student_id, $message);
    $stmt_notif->execute();

    header("Location: dashboard.php");
    exit;
}

// ------------------ FETCH BOOKINGS ------------------
$query = "
SELECT b.id as booking_id, b.status, b.feedback, ts.slot_time, u.full_name as student_name, u.grade as student_grade
FROM bookings b
JOIN users u ON b.student_id = u.id
JOIN teacher_slots ts ON b.slot_id = ts.id
WHERE b.teacher_id = $teacher_id
";

if($filter != 'all'){
    $query .= " AND b.status='$filter'";
}

$query .= " ORDER BY b.created_at DESC";
$bookings = $conn->query($query);

// ------------------ STATS ------------------
$stats = ['pending'=>0,'approved'=>0,'denied'=>0];
$res = $conn->query("SELECT status, COUNT(*) c FROM bookings WHERE teacher_id=$teacher_id GROUP BY status");
while($r=$res->fetch_assoc()){
    $stats[$r['status']] = $r['c'];
}

// ------------------ SLOTS ------------------
$all_slots = $conn->query("
SELECT ts.id, ts.slot_time,
       CASE WHEN EXISTS (
           SELECT 1 FROM bookings b WHERE b.slot_id = ts.id AND b.status='approved'
       ) THEN 'booked' ELSE 'available' END as status_display
FROM teacher_slots ts
WHERE ts.teacher_id=$teacher_id
ORDER BY ts.slot_time DESC
");
?>

<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">

<!-- HEADER -->
<div class="bg-green-600 text-white p-4 flex justify-between items-center">
<h2 class="font-bold text-lg">Teacher Dashboard</h2>
<div class="flex gap-4 items-center">
<a href="notifications.php" class="relative">
<span class="text-2xl">🔔</span>
<?php if($notif_count > 0): ?>
<span class="absolute -top-2 -right-2 bg-red-600 text-white text-xs px-2 py-0.5 rounded-full"><?php echo $notif_count; ?></span>
<?php endif; ?>
</a>
<button onclick="toggleDark()" class="bg-black px-2 py-1 rounded">🌙</button>
<a href="../auth/logout.php" class="bg-red-500 px-3 py-1 rounded">Logout</a>
</div>
</div>

<div class="p-4">

<!-- PROFILE -->
<div class="bg-white p-4 rounded shadow mb-4">
<h3 class="font-bold mb-2">Edit Profile</h3>
<?php if($success_msg): ?><p class="text-green-600"><?php echo $success_msg;?></p><?php endif; ?>
<?php if($error_msg): ?><p class="text-red-600"><?php echo $error_msg;?></p><?php endif; ?>
<form method="POST" class="flex flex-col gap-2">
<label>Full Name</label>
<input name="full_name" value="<?php echo $teacher['full_name'];?>" class="border p-2">
<label>Email</label>
<input name="email" value="<?php echo $teacher['email'];?>" class="border p-2">
<label>Subject</label>
<select name="subject_name" class="border p-2">
<option value="Mathematics" <?php if($teacher['subject_name']=='Mathematics') echo 'selected'; ?>>Mathematics</option>
<option value="Physics" <?php if($teacher['subject_name']=='Physics') echo 'selected'; ?>>Physics</option>
<option value="Computer" <?php if($teacher['subject_name']=='Computer') echo 'selected'; ?>>Computer</option>
</select>
<button name="update_profile" class="bg-blue-500 text-white p-2">Update</button>
</form>
</div>

<!-- CREATE + MANAGE SLOTS -->
<div class="flex flex-col md:flex-row gap-4 mb-4">
<!-- CREATE SLOT -->
<div class="bg-white p-4 rounded shadow flex-1">
<h3 class="font-bold mb-2">Create Slot</h3>
<form method="POST" class="flex gap-2">
<input type="datetime-local" name="slot_time" class="border p-2 flex-1">
<button name="create_slot" class="bg-green-500 text-white px-4">Add</button>
</form>
</div>
<!-- MANAGE SLOTS -->
<div class="bg-white p-4 rounded shadow flex-1">
<h3 class="font-bold mb-2 text-red-600">Manage Slots</h3>
<table class="w-full border">
<tr class="bg-gray-200">
<th class="border p-2">Time</th>
<th class="border p-2">Status</th>
<th class="border p-2">Action</th>
</tr>
<?php while($s=$all_slots->fetch_assoc()): ?>
<tr class="border">
<td class="border p-2"><?php echo $s['slot_time']; ?></td>
<td class="border p-2 <?php echo $s['status_display']=='booked'?'text-green-600 font-bold':'text-gray-700'; ?>">
<?php echo ucfirst($s['status_display']); ?></td>
<td class="border p-2">
<?php if($s['status_display']=='available'): ?>
<form method="POST">
<input type="hidden" name="slot_id" value="<?php echo $s['id']; ?>">
<button name="delete_slot" class="bg-red-500 text-white px-2 py-1 rounded">Delete</button>
</form>
<?php else: ?>
<span class="text-green-600 font-bold">Booked</span>
<?php endif; ?>
</td>
</tr>
<?php endwhile; ?>
</table>
</div>
</div>

<!-- STATS -->
<div class="grid grid-cols-3 gap-4 mb-4">
<a href="?filter=pending" class="bg-white p-4 text-center shadow hover:shadow-lg transition <?php echo $filter=='pending'?'ring-2 ring-yellow-400':''; ?>">
Pending<br><b class="text-yellow-500"><?php echo $stats['pending'];?></b></a>
<a href="?filter=approved" class="bg-white p-4 text-center shadow hover:shadow-lg transition <?php echo $filter=='approved'?'ring-2 ring-green-400':''; ?>">
Approved<br><b class="text-green-500"><?php echo $stats['approved'];?></b></a>
<a href="?filter=denied" class="bg-white p-4 text-center shadow hover:shadow-lg transition <?php echo $filter=='denied'?'ring-2 ring-red-400':''; ?>">
Denied<br><b class="text-red-500"><?php echo $stats['denied'];?></b></a>
</div>

<!-- BOOKINGS -->
<div class="bg-white p-4 rounded shadow">
<h3 class="font-bold mb-2">Booking Requests</h3>
<table class="w-full border">
<tr class="bg-gray-200">
<th class="border p-2">Student</th>
<th class="border p-2">Time</th>
<th class="border p-2">Status</th>
<th class="border p-2">Action</th>
</tr>
<?php while($b=$bookings->fetch_assoc()): ?>
<tr class="border">
<td class="border p-2"><?php echo $b['student_name']; ?> (<?php echo $b['student_grade']; ?>)</td>
<td class="border p-2"><?php echo $b['slot_time']; ?></td>
<td class="border p-2 font-bold
<?php
if($b['status']=='approved') echo 'text-green-600';
elseif($b['status']=='denied') echo 'text-red-600';
else echo 'text-yellow-600';
?>">
<?php echo ucfirst($b['status']); ?></td>
<td class="border p-2">
<?php if($b['status']=='pending'): ?>
<form method="POST" class="flex gap-2">
<input type="hidden" name="booking_id" value="<?php echo $b['booking_id']; ?>">
<select name="status" class="border p-1">
<option value="approved">Approve</option>
<option value="denied">Deny</option>
</select>
<input name="feedback" class="border p-1" placeholder="Feedback">
<button name="update" class="bg-blue-500 text-white px-2">Submit</button>
</form>
<?php else: ?>
<?php echo $b['feedback']; ?>
<?php endif; ?>
</td>
</tr>
<?php endwhile; ?>
</table>
</div>

</div>

<script>
function toggleDark(){
document.body.classList.toggle("bg-gray-900");
document.body.classList.toggle("text-white");
}
</script>

</body>
</html>