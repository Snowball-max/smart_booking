<?php
session_start();
require_once '../config/db.php';

// Only admin can access
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin'){
    header("Location: ../auth/login.php");
    exit;
}

// Get user ID from URL
$user_id = $_GET['user_id'] ?? null;

if(!$user_id){
    die("No user specified.");
}

// Fetch user
$stmt = $conn->prepare("SELECT * FROM users WHERE id=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_result = $stmt->get_result();

if($user_result->num_rows == 0){
    die("User not found.");
}

$user = $user_result->fetch_assoc();

// Fetch user's bookings
$stmt2 = $conn->prepare("
    SELECT b.*, t.full_name as teacher_name, ts.slot_time
    FROM bookings b
    JOIN users t ON b.teacher_id = t.id
    JOIN teacher_slots ts ON b.slot_id = ts.id
    WHERE b.student_id = ?
    ORDER BY ts.slot_time DESC
");
$stmt2->bind_param("i", $user_id);
$stmt2->execute();
$bookings = $stmt2->get_result();
?>

<!DOCTYPE html>
<html>
<head>
<title>Report for <?php echo htmlspecialchars($user['full_name']); ?></title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 p-6">

<a href="dashboard.php" class="bg-blue-500 text-white px-3 py-1 rounded mb-4 inline-block">Back to Dashboard</a>

<h2 class="text-2xl font-bold mb-4">Report for <?php echo htmlspecialchars($user['full_name']); ?></h2>
<p><b>Email:</b> <?php echo htmlspecialchars($user['email']); ?></p>
<p><b>Role:</b> <?php echo ucfirst($user['role']); ?></p>
<?php if($user['role'] == 'student'): ?>
<p><b>Reg No:</b> <?php echo htmlspecialchars($user['reg_no'] ?? '-'); ?></p>
<p><b>Grade:</b> <?php echo htmlspecialchars($user['grade'] ?? '-'); ?></p>
<?php endif; ?>

<h3 class="text-xl font-bold mt-6 mb-2">Bookings</h3>
<?php if($bookings->num_rows == 0): ?>
<p>No bookings found for this user.</p>
<?php else: ?>
<table class="w-full border-collapse bg-white rounded shadow overflow-x-auto">
<tr class="bg-gray-200">
<th class="border px-4 py-2">Teacher</th>
<th class="border px-4 py-2">Slot Time</th>
<th class="border px-4 py-2">Status</th>
<th class="border px-4 py-2">Feedback</th>
</tr>
<?php while($b=$bookings->fetch_assoc()): ?>
<tr>
<td class="border px-4 py-2"><?php echo htmlspecialchars($b['teacher_name']); ?></td>
<td class="border px-4 py-2"><?php echo date('d M Y, h:i A', strtotime($b['slot_time'])); ?></td>
<td class="border px-4 py-2">
<?php
$status = $b['status'];
$color = $status=='approved'?'text-green-700':($status=='denied'?'text-red-700':'text-yellow-600');
echo "<span class='$color font-semibold'>".ucfirst($status)."</span>";
?>
</td>
<td class="border px-4 py-2"><?php echo htmlspecialchars($b['feedback'] ?? '-'); ?></td>
</tr>
<?php endwhile; ?>
</table>
<?php endif; ?>

<!-- Export as CSV -->
<div class="mt-4">
<a href="generate_report.php?user_id=<?php echo $user_id; ?>&export_csv=1" class="bg-yellow-500 text-white px-3 py-1 rounded">Export as CSV</a>
</div>

<?php
// CSV export
if(isset($_GET['export_csv'])){
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment;filename=report_'.$user['full_name'].'.csv');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Teacher','Slot Time','Status','Feedback']);
    
    $bookings->data_seek(0); // rewind
    while($b=$bookings->fetch_assoc()){
        fputcsv($output, [$b['teacher_name'], $b['slot_time'], $b['status'], $b['feedback']]);
    }
    fclose($output);
    exit;
}
?>
</body>
</html>