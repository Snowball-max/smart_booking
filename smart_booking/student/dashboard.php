<?php
session_start();
require_once '../config/db.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'student'){
    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// ------------------ PROFILE UPDATE ------------------
$success_msg = '';
$error_msg = '';

if(isset($_POST['update_profile'])){
    $full_name = trim($_POST['full_name']);
    $reg_no = trim($_POST['reg_no']);
    $grade = $_POST['grade'];

    if($full_name == '' || $reg_no == '' || $grade == ''){
        $error_msg = "All fields required!";
    } else {
        $stmt = $conn->prepare("UPDATE users SET full_name=?, reg_no=?, grade=? WHERE id=?");
        $stmt->bind_param("sssi",$full_name,$reg_no,$grade,$user_id);

        if($stmt->execute()){
            $success_msg = "Profile updated!";
        } else {
            $error_msg = "Update failed!";
        }
    }
}

// ------------------ FETCH USER ------------------
$student = $conn->query("SELECT * FROM users WHERE id=$user_id")->fetch_assoc();

// ------------------ NOTIFICATIONS ------------------
$notif_query = $conn->query("SELECT * FROM notifications WHERE user_id=$user_id ORDER BY created_at DESC");
$unread_count = $conn->query("SELECT COUNT(*) c FROM notifications WHERE user_id=$user_id AND is_read=0")->fetch_assoc()['c'];

// ------------------ SUBJECTS ------------------
$subjects = [];
$res = $conn->query("
SELECT DISTINCT u.subject_name 
FROM teacher_slots ts
JOIN users u ON ts.teacher_id=u.id
WHERE ts.status='available'
");
while($r=$res->fetch_assoc()){
    $subjects[] = $r['subject_name'];
}

// ------------------ SLOTS ------------------
$selected_subject = $_GET['subject'] ?? '';
$available_slots = [];

if($selected_subject){
    $stmt = $conn->prepare("
    SELECT ts.id as slot_id, ts.slot_time, u.full_name as teacher_name, u.id as teacher_id
    FROM teacher_slots ts
    JOIN users u ON ts.teacher_id=u.id
    WHERE ts.status='available' AND u.subject_name=?
    ");
    $stmt->bind_param("s",$selected_subject);
    $stmt->execute();
    $result = $stmt->get_result();

    while($row=$result->fetch_assoc()){
        // Check if student already booked this subject with this teacher
        $check = $conn->prepare("SELECT * FROM bookings WHERE student_id=? AND teacher_id=? AND subject=?");
        $check->bind_param("iis",$user_id,$row['teacher_id'],$selected_subject);
        $check->execute();
        $res_check = $check->get_result();
        if($res_check->num_rows == 0){
            $available_slots[] = $row;
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<script src="https://cdn.tailwindcss.com"></script>
<script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
</head>

<body class="bg-gray-100">

<div class="container mx-auto p-4 md:p-6">

<!-- HEADER -->
<div class="flex justify-between items-center mb-6">
    <h1 class="text-xl md:text-3xl font-bold">Welcome, <?php echo $student['full_name']; ?></h1>

    <div class="flex items-center gap-3">
        <button onclick="toggleDark()" class="bg-black text-white px-2 py-1 rounded">🌙</button>
        <a href="../auth/logout.php" class="bg-red-500 text-white px-3 py-1 rounded hover:bg-red-600">
            Logout
        </a>

        <!-- NOTIFICATIONS -->
        <div class="relative">
            <button id="notifBtn" class="bg-white p-2 rounded-full shadow text-xl">🔔</button>
            <span id="notifCount" class="absolute -top-1 -right-1 bg-red-500 text-white text-xs px-1 rounded-full" <?php echo $unread_count==0?'style="display:none"':''; ?>>
                <?php echo $unread_count;?>
            </span>

            <div id="notifBox" class="hidden absolute right-0 mt-2 w-80 bg-white shadow rounded z-50 max-h-64 overflow-y-auto">
                <?php if($notif_query->num_rows > 0): ?>
                    <?php while($n = $notif_query->fetch_assoc()): ?>
                    <div class="p-2 border-b <?php echo $n['is_read']==0?'font-bold bg-gray-100':''; ?>">
                        <?php echo $n['message']; ?>
                        <div class="text-xs text-gray-400"><?php echo $n['created_at']; ?></div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p class="p-2">No notifications</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- PROFILE -->
<div class="bg-white p-4 rounded shadow mb-6 flex flex-col md:flex-row gap-6 items-center">
    <div class="w-24 h-24 bg-blue-400 rounded-full flex items-center justify-center text-3xl text-white font-bold">
        <?php echo strtoupper($student['full_name'][0]); ?>
    </div>

    <form method="POST" class="flex-1 space-y-3 w-full">
        <h2 class="font-bold text-lg">Edit Profile</h2>

        <?php if($success_msg): ?>
        <p class="text-green-600"><?php echo $success_msg; ?></p>
        <?php elseif($error_msg): ?>
        <p class="text-red-600"><?php echo $error_msg; ?></p>
        <?php endif; ?>

        <label>Full Name</label>
        <input type="text" name="full_name" value="<?php echo $student['full_name']; ?>" class="w-full border p-2 rounded">
        <label>Reg No</label>
        <input type="text" name="reg_no" value="<?php echo $student['reg_no']; ?>" class="w-full border p-2 rounded">
        <label>Grade</label>
        <select name="grade" class="w-full border p-2 rounded">
            <?php for($g=7;$g<=10;$g++): ?>
            <option value="<?php echo $g;?>" <?php echo $student['grade']==$g?'selected':'';?>>Grade <?php echo $g;?></option>
            <?php endfor; ?>
        </select>

        <button name="update_profile" class="bg-blue-500 text-white px-4 py-2 rounded">
            Update Profile
        </button>
    </form>
</div>

<!-- STATS (CLICKABLE) -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
<?php
$statuses = ['pending'=>'yellow','approved'=>'green','denied'=>'red'];
foreach($statuses as $status=>$color):
$count = $conn->query("SELECT COUNT(*) c FROM bookings WHERE student_id=$user_id AND status='$status'")->fetch_assoc()['c'];
?>
<div class="bg-white p-4 rounded shadow text-center cursor-pointer statusCard" data-status="<?php echo $status; ?>">
    <h3 class="capitalize"><?php echo $status; ?></h3>
    <p class="text-2xl font-bold text-<?php echo $color; ?>-500"><?php echo $count; ?></p>
</div>
<?php endforeach; ?>
</div>

<!-- BOOKINGS BY STATUS -->
<div id="bookingStatusList" class="mb-6 hidden bg-white p-4 rounded shadow">
    <h2 class="font-bold text-lg mb-2">Bookings</h2>
    <div id="bookingTableContainer"></div>
</div>

<!-- BOOKING -->
<div class="bg-white p-4 rounded shadow mb-6">
    <h2 class="font-bold text-lg mb-2">Book Consultation</h2>

    <select onchange="window.location='?subject='+this.value" class="border p-2 w-full rounded">
        <option value="">-- Select Subject --</option>
        <?php foreach($subjects as $subject): ?>
        <option value="<?php echo $subject;?>" <?php echo $selected_subject==$subject?'selected':'';?>><?php echo $subject;?></option>
        <?php endforeach; ?>
    </select>

    <?php if($selected_subject): ?>
        <?php if(count($available_slots) > 0): ?>
        <div class="overflow-x-auto mt-4">
        <table class="min-w-full">
            <tr class="bg-gray-200">
                <th class="p-2">Teacher</th>
                <th class="p-2">Time</th>
                <th class="p-2">Action</th>
            </tr>
            <?php foreach($available_slots as $slot): ?>
            <tr class="border-b">
                <td class="p-2"><?php echo $slot['teacher_name']; ?></td>
                <td class="p-2"><?php echo $slot['slot_time']; ?></td>
                <td class="p-2">
                    <button data-slot-id="<?php echo $slot['slot_id']; ?>" data-subject="<?php echo $selected_subject; ?>" class="bookBtn bg-green-500 text-white px-3 py-1 rounded">
                        Book
                    </button>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
        </div>
        <?php else: ?>
        <p class="text-red-500 mt-2">No slots available for this subject. Please select another.</p>
        <?php endif; ?>
    <?php endif; ?>
</div>

</div>

<script>
// Notifications toggle + mark as read
document.getElementById("notifBtn").onclick = () => {
    let box = document.getElementById("notifBox");
    box.classList.toggle("hidden");

    if(!box.classList.contains("hidden")){
        fetch('../mark_read.php')
        .then(()=> document.getElementById("notifCount").style.display='none');
    }
};

// Booking AJAX
document.querySelectorAll('.bookBtn').forEach(btn=>{
btn.onclick=()=>{
let slotId = btn.dataset.slotId;
let subjectName = btn.dataset.subject;
if(confirm("Book this slot?")){
axios.post('book_slot.php', new URLSearchParams({slot_id: slotId, subject: subjectName}))
.then(res=>{
alert(res.data.msg);
location.reload();
});
}
};
});

// Status cards click
document.querySelectorAll('.statusCard').forEach(card=>{
card.onclick=()=>{
let status = card.dataset.status;
let container = document.getElementById("bookingStatusList");
let tableContainer = document.getElementById("bookingTableContainer");

axios.post('fetch_bookings_by_status.php', new URLSearchParams({status: status}))
.then(res=>{
let html = '<table class="min-w-full"><tr class="bg-gray-200"><th>Subject</th><th>Teacher</th><th>Time</th><th>Status</th><th>Feedback</th></tr>';
res.data.forEach(b=>{
html += `<tr class="border-b">
<td>${b.subject}</td>
<td>${b.teacher_name}</td>
<td>${b.slot_time}</td>
<td>${b.status}</td>
<td>${b.feedback || ''}</td>
</tr>`;
});
html += '</table>';
tableContainer.innerHTML = html;
container.classList.remove('hidden');
});
};
});

// Dark mode
function toggleDark(){
document.body.classList.toggle("bg-gray-900");
document.body.classList.toggle("text-white");
}
</script>

</body>
</html>