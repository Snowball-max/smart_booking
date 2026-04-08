<?php
session_start();
require_once '../config/db.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role']!='teacher'){
    header("Location: ../auth/login.php");
    exit;
}

$teacher_id = $_SESSION['user_id'];

// Handle slot creation
$success_msg = '';
$error_msg = '';
if(isset($_POST['create_slot'])){
    $slot_time = $_POST['slot_time'];

    // prevent duplicate slots
    $check = $conn->query("SELECT * FROM teacher_slots WHERE teacher_id=$teacher_id AND slot_time='$slot_time'");
    if($check->num_rows == 0){
        $conn->query("INSERT INTO teacher_slots (teacher_id, slot_time, status) VALUES ($teacher_id, '$slot_time', 'available')");
        $success_msg = "Slot added successfully!";
    } else {
        $error_msg = "This slot already exists!";
    }
}

// Fetch all slots for this teacher
$slots = $conn->query("SELECT * FROM teacher_slots WHERE teacher_id=$teacher_id ORDER BY slot_time DESC");
?>

<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 p-4">

<h2 class="text-2xl font-bold mb-4">Your Slots</h2>

<?php if($success_msg): ?>
<p class="text-green-600 mb-2"><?php echo $success_msg; ?></p>
<?php elseif($error_msg): ?>
<p class="text-red-600 mb-2"><?php echo $error_msg; ?></p>
<?php endif; ?>

<!-- Create Slot -->
<div class="bg-white p-4 rounded shadow mb-6">
    <form method="POST" class="flex gap-2">
        <input type="datetime-local" name="slot_time" required class="border p-2 rounded flex-1">
        <button type="submit" name="create_slot" class="bg-green-500 text-white px-4 py-2 rounded">Add Slot</button>
    </form>
</div>

<!-- List Slots -->
<div class="bg-white p-4 rounded shadow overflow-x-auto">
    <table class="min-w-full">
        <tr class="bg-gray-200">
            <th class="p-2">Slot Time</th>
            <th class="p-2">Status</th>
            <th class="p-2">Action</th>
        </tr>

        <?php while($slot = $slots->fetch_assoc()): ?>
        <tr class="border-b">
            <td class="p-2"><?php echo $slot['slot_time']; ?></td>
            <td class="p-2"><?php echo ucfirst($slot['status']); ?></td>
            <td class="p-2">
                <?php if($slot['status']=='available'): ?>
                    <form method="POST" action="delete_slot.php" class="inline">
                        <input type="hidden" name="slot_id" value="<?php echo $slot['id']; ?>">
                        <button type="submit" class="bg-red-500 text-white px-2 py-1 rounded">Delete</button>
                    </form>
                <?php else: ?>
                    N/A
                <?php endif; ?>
            </td>
        </tr>
        <?php endwhile; ?>
    </table>
</div>

</body>
</html>