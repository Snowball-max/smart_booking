<?php
session_start();
require_once '../config/db.php';

$error = "";
$success = "";

if (isset($_POST['register'])) {
    $role = trim($_POST['role'] ?? '');
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $reg_no = trim($_POST['reg_no'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if ($full_name === '' || $role === '' || $password === '' || $confirm_password === '') {
        $error = "Please fill in all required fields.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } elseif ($role === 'teacher' && $email === '') {
        $error = "Email is required for teachers.";
    } elseif ($role === 'student' && $reg_no === '') {
        $error = "Registration number is required for students.";
    } elseif (!in_array($role, ['student', 'teacher'], true)) {
        $error = "Invalid role selected.";
    } else {
        if ($role === 'teacher') {
            $check = $conn->prepare("SELECT id FROM users WHERE email=? LIMIT 1");
            $check->bind_param("s", $email);
        } else {
            $check = $conn->prepare("SELECT id FROM users WHERE reg_no=? LIMIT 1");
            $check->bind_param("s", $reg_no);
        }

        $check->execute();
        $existing = $check->get_result();

        if ($existing && $existing->num_rows > 0) {
            $error = ($role === 'teacher')
                ? "This email is already registered."
                : "This registration number is already registered.";
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);

            if ($role === 'teacher') {
                $stmt = $conn->prepare("INSERT INTO users (full_name, email, role, password) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("ssss", $full_name, $email, $role, $hashed);
            } else {
                $stmt = $conn->prepare("INSERT INTO users (full_name, reg_no, role, password) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("ssss", $full_name, $reg_no, $role, $hashed);
            }

            if ($stmt->execute()) {
                $success = "Account created successfully. You can now sign in.";
            } else {
                $error = "Registration failed.";
            }
        }

        $check->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Smart Booking - Create account</title>
<script src="https://cdn.tailwindcss.com"></script>
<style>
    body {
        background: #f5f5f7;
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
    }
    .glass {
        backdrop-filter: blur(18px);
        -webkit-backdrop-filter: blur(18px);
        background: rgba(255,255,255,0.82);
    }
</style>
</head>
<body class="min-h-screen flex items-center justify-center px-4 py-8 text-gray-800">

<div class="w-full max-w-sm">
    <div class="glass shadow-2xl rounded-[1.75rem] border border-white/60 p-7 sm:p-8">
        <div class="text-center">
            <div class="mx-auto w-12 h-12 rounded-2xl bg-gray-900 text-white flex items-center justify-center text-lg font-bold shadow-lg">
                SB
            </div>
            <h1 class="mt-4 text-2xl font-semibold tracking-tight">Create account</h1>
            <p class="mt-2 text-sm text-gray-500">Join the Smart Booking system</p>
        </div>

        <?php if ($error !== ""): ?>
            <div class="mt-5 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-600">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <?php if ($success !== ""): ?>
            <div class="mt-5 rounded-2xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
                <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="mt-5 space-y-4" id="registerForm">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Account Type</label>
                <select
                    name="role"
                    id="role"
                    required
                    class="w-full rounded-2xl border border-gray-200 bg-white px-4 py-3 outline-none transition focus:border-gray-400 focus:ring-4 focus:ring-gray-200"
                >
                    <option value="student" <?php echo (($_POST['role'] ?? 'student') === 'student') ? 'selected' : ''; ?>>Student</option>
                    <option value="teacher" <?php echo (($_POST['role'] ?? '') === 'teacher') ? 'selected' : ''; ?>>Teacher</option>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Full Name</label>
                <input
                    type="text"
                    name="full_name"
                    value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>"
                    placeholder="Enter full name"
                    required
                    class="w-full rounded-2xl border border-gray-200 bg-white px-4 py-3 outline-none transition focus:border-gray-400 focus:ring-4 focus:ring-gray-200"
                >
            </div>

            <div id="teacherEmailWrap">
                <label class="block text-sm font-medium text-gray-700 mb-2">Email</label>
                <input
                    type="email"
                    name="email"
                    value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                    placeholder="Enter email"
                    class="w-full rounded-2xl border border-gray-200 bg-white px-4 py-3 outline-none transition focus:border-gray-400 focus:ring-4 focus:ring-gray-200"
                >
            </div>

            <div id="studentRegWrap">
                <label class="block text-sm font-medium text-gray-700 mb-2">Registration Number</label>
                <input
                    type="text"
                    name="reg_no"
                    value="<?php echo htmlspecialchars($_POST['reg_no'] ?? ''); ?>"
                    placeholder="Enter registration number"
                    class="w-full rounded-2xl border border-gray-200 bg-white px-4 py-3 outline-none transition focus:border-gray-400 focus:ring-4 focus:ring-gray-200"
                >
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Password</label>
                <input
                    type="password"
                    name="password"
                    placeholder="Create password"
                    required
                    class="w-full rounded-2xl border border-gray-200 bg-white px-4 py-3 outline-none transition focus:border-gray-400 focus:ring-4 focus:ring-gray-200"
                >
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Confirm Password</label>
                <input
                    type="password"
                    name="confirm_password"
                    placeholder="Confirm password"
                    required
                    class="w-full rounded-2xl border border-gray-200 bg-white px-4 py-3 outline-none transition focus:border-gray-400 focus:ring-4 focus:ring-gray-200"
                >
            </div>

            <button
                type="submit"
                name="register"
                class="w-full rounded-2xl bg-gray-900 px-4 py-3.5 font-medium text-white shadow-lg shadow-gray-900/20 transition hover:bg-black"
            >
                Create account
            </button>
        </form>

        <div class="mt-5 text-center text-sm text-gray-500">
            Already have an account?
            <a href="login.php" class="font-semibold text-gray-900 hover:underline">Sign in</a>
        </div>
    </div>
</div>

<script>
const roleSelect = document.getElementById('role');
const teacherEmailWrap = document.getElementById('teacherEmailWrap');
const studentRegWrap = document.getElementById('studentRegWrap');
const emailInput = teacherEmailWrap.querySelector('input');
const regInput = studentRegWrap.querySelector('input');

function updateFields() {
    const role = roleSelect.value;

    if (role === 'teacher') {
        teacherEmailWrap.style.display = 'block';
        studentRegWrap.style.display = 'none';
        emailInput.required = true;
        regInput.required = false;
    } else {
        teacherEmailWrap.style.display = 'none';
        studentRegWrap.style.display = 'block';
        emailInput.required = false;
        regInput.required = true;
    }
}
roleSelect.addEventListener('change', updateFields);
updateFields();
</script>

</body>
</html>