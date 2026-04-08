<?php
session_start();
require_once '../config/db.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role']!='teacher'){
    header("Location: ../auth/login.php");
    exit;
}

$teacher_id = $_SESSION['user_id'];

// MARK ALL AS READ
$conn->query("UPDATE notifications SET is_read=1 WHERE user_id=$teacher_id");

// DELETE SINGLE
if(isset($_GET['delete'])){
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM notifications WHERE id=$id AND user_id=$teacher_id");
    header("Location: notifications.php");
    exit;
}

// CLEAR ALL
if(isset($_GET['clear'])){
    $conn->query("DELETE FROM notifications WHERE user_id=$teacher_id");
    header("Location: notifications.php");
    exit;
}

// FETCH
$notifications = $conn->query("
SELECT * FROM notifications 
WHERE user_id=$teacher_id 
ORDER BY created_at DESC
");
?>

<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gray-100">

<div class="container mx-auto p-4">

<div class="flex justify-between items-center mb-4">
    <h2 class="text-xl font-bold">Notifications</h2>

    <div class="flex gap-2">
        <a href="dashboard.php" class="bg-blue-500 text-white px-3 py-1 rounded">Back</a>
        <a href="?clear=1" onclick="return confirm('Clear all notifications?')" 
        class="bg-red-500 text-white px-3 py-1 rounded">Clear All</a>
    </div>
</div>

<div class="bg-white rounded shadow">

<?php if($notifications->num_rows > 0): ?>
<?php while($n = $notifications->fetch_assoc()): ?>

<div class="p-3 border-b flex justify-between items-start hover:bg-gray-50">

    <div>
        <p><?php echo $n['message']; ?></p>
        <p class="text-xs text-gray-400">
            <?php echo date('d M Y, h:i A', strtotime($n['created_at'])); ?>
        </p>
    </div>

    <a href="?delete=<?php echo $n['id']; ?>" 
    onclick="return confirm('Delete this notification?')"
    class="text-red-500 text-sm">Delete</a>

</div>

<?php endwhile; ?>

<?php else: ?>
<p class="p-4 text-center text-gray-500">No notifications</p>
<?php endif; ?>

</div>

</div>

</body>
</html>