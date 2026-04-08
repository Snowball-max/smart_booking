<?php
session_start();
require_once '../config/db.php';

// Ensure teacher is logged in
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'teacher'){
    header("Location: ../auth/login.php");
    exit;
}

$teacher_id = $_SESSION['user_id'];

// FILTER
$filter = $_GET['filter'] ?? 'all';

// ------------------ FETCH BOOKINGS ------------------
// Fetch unique bookings per student per slot
$sql = "
SELECT b.id AS booking_id, b.status, b.feedback, ts.slot_time, u.full_name AS student_name, u.grade AS student_grade
FROM bookings b
JOIN users u ON b.student_id = u.id
JOIN teacher_slots ts ON b.slot_id = ts.id
WHERE b.teacher_id = ?
";

$params = [$teacher_id];
$types = "i";

if($filter != 'all'){
    $sql .= " AND b.status = ?";
    $params[] = $filter;
    $types .= "s";
}

$sql .= " ORDER BY ts.slot_time DESC, b.created_at ASC";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$bookings = $stmt->get_result();

// ------------------ STATS ------------------
$stats = ['pending'=>0, 'approved'=>0, 'denied'=>0];
$res = $conn->query("SELECT status, COUNT(*) AS c FROM bookings WHERE teacher_id=$teacher_id GROUP BY status");
while($r = $res->fetch_assoc()){
    $stats[$r['status']] = $r['c'];
}
?>

<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<script src="https://cdn.tailwindcss.com"></script>
<script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
<title>Booking Requests</title>
</head>

<body class="bg-gray-100">

<div class="container mx-auto p-4">

<!-- HEADER -->
<div class="flex justify-between items-center mb-4">
    <h2 class="text-xl font-bold">Booking Management</h2>

    <div class="flex gap-2">
        <select onchange="location='?filter='+this.value" class="border p-2 rounded">
            <option value="all" <?php if($filter=='all') echo 'selected'; ?>>All</option>
            <option value="pending" <?php if($filter=='pending') echo 'selected'; ?>>Pending</option>
            <option value="approved" <?php if($filter=='approved') echo 'selected'; ?>>Approved</option>
            <option value="denied" <?php if($filter=='denied') echo 'selected'; ?>>Denied</option>
        </select>

        <a href="dashboard.php" class="bg-blue-500 text-white px-3 py-1 rounded hover:bg-blue-600">Back</a>
    </div>
</div>

<!-- STATS -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
    <div class="bg-white p-4 rounded shadow text-center border">
        <h3 class="font-semibold">Pending</h3>
        <p class="text-yellow-500 text-xl font-bold"><?php echo $stats['pending']; ?></p>
    </div>

    <div class="bg-white p-4 rounded shadow text-center border">
        <h3 class="font-semibold">Approved</h3>
        <p class="text-green-500 text-xl font-bold"><?php echo $stats['approved']; ?></p>
    </div>

    <div class="bg-white p-4 rounded shadow text-center border">
        <h3 class="font-semibold">Denied</h3>
        <p class="text-red-500 text-xl font-bold"><?php echo $stats['denied']; ?></p>
    </div>
</div>

<!-- BOOKINGS TABLE -->
<div class="bg-white p-4 rounded shadow overflow-x-auto border">

<table class="min-w-full border border-gray-300">
<thead>
<tr class="bg-gray-200 text-left">
    <th class="p-2 border">Student</th>
    <th class="p-2 border">Time</th>
    <th class="p-2 border">Status</th>
    <th class="p-2 border">Feedback</th>
    <th class="p-2 border">Action</th>
</tr>
</thead>

<tbody>
<?php if($bookings->num_rows > 0): ?>
    <?php while($b = $bookings->fetch_assoc()): ?>
    <tr class="border-b hover:bg-gray-50">
        <td class="p-2 border"><?php echo $b['student_name'] . ' (' . $b['student_grade'] . ')'; ?></td>
        <td class="p-2 border"><?php echo date('d M Y, h:i A', strtotime($b['slot_time'])); ?></td>

        <!-- STATUS -->
        <td class="p-2 border font-bold">
            <?php if($b['status']=='approved'): ?>
                <span class="text-green-600">Approved</span>
            <?php elseif($b['status']=='denied'): ?>
                <span class="text-red-600">Denied</span>
            <?php else: ?>
                <span class="text-yellow-600">Pending</span>
            <?php endif; ?>
        </td>

        <!-- FEEDBACK -->
        <td class="p-2 border"><?php echo $b['feedback'] ?: '<span class="text-gray-400">-</span>'; ?></td>

        <!-- ACTION -->
        <td class="p-2 border">
            <?php if($b['status']=='pending'): ?>
            <div class="flex flex-col gap-2">
                <input type="text" id="fb_<?php echo $b['id']; ?>" placeholder="Enter feedback" class="border p-1 rounded">
                <div class="flex gap-2">
                    <button onclick="updateBooking(<?php echo $b['id']; ?>,'approved')" 
                        class="bg-green-500 hover:bg-green-600 text-white px-2 py-1 rounded">
                        Approve
                    </button>
                    <button onclick="updateBooking(<?php echo $b['id']; ?>,'denied')" 
                        class="bg-red-500 hover:bg-red-600 text-white px-2 py-1 rounded">
                        Deny
                    </button>
                </div>
            </div>
            <?php else: ?>
                <span class="text-gray-500 italic">Processed</span>
            <?php endif; ?>
        </td>
    </tr>
    <?php endwhile; ?>
<?php else: ?>
<tr>
    <td colspan="5" class="text-center p-4 text-gray-500">No bookings found</td>
</tr>
<?php endif; ?>
</tbody>
</table>

</div>

</div>

<!-- TOAST -->
<div id="toast" class="hidden fixed bottom-4 right-4 bg-black text-white px-4 py-2 rounded shadow"></div>

<script>
// SHOW TOAST
function showToast(msg){
    const t = document.getElementById("toast");
    t.innerText = msg;
    t.classList.remove("hidden");
    setTimeout(()=>t.classList.add("hidden"),3000);
}

// UPDATE BOOKING VIA AJAX
function updateBooking(id,status){
    const feedback = document.getElementById("fb_"+id).value;

    axios.post('booking_action.php', new URLSearchParams({
        id: id,
        status: status,
        feedback: feedback
    }))
    .then(res => {
        showToast(res.data.msg);
        setTimeout(()=>location.reload(),1000);
    })
    .catch(err=>{
        showToast('Error updating booking');
        console.error(err);
    });
}

// OPTIONAL: auto-refresh every 30 seconds
// setInterval(()=>location.reload(),30000);
</script>

</body>
</html>