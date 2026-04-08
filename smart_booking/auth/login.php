<?php
session_start();
require_once '../config/db.php';

$error = "";
$remembered = "";

if (isset($_COOKIE['remembered_identifier'])) {
    $remembered = $_COOKIE['remembered_identifier'];
}

if (isset($_POST['login'])) {
    $identifier = trim($_POST['identifier']);
    $password   = $_POST['password'];

    $stmt = $conn->prepare("SELECT id, full_name, role, password FROM users WHERE email=? OR reg_no=? LIMIT 1");
    if (!$stmt) {
        $error = "Database error.";
    } else {
        $stmt->bind_param("ss", $identifier, $identifier);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && $result->num_rows === 1) {
            $user = $result->fetch_assoc();
            $stored = $user['password'];

            $valid = false;

            if (password_get_info($stored)['algo'] !== 0) {
                $valid = password_verify($password, $stored);
            } else {
                $valid = hash_equals((string)$stored, (string)$password) || md5($password) === $stored;
            }

            if ($valid) {
                if (password_get_info($stored)['algo'] === 0) {
                    $newHash = password_hash($password, PASSWORD_DEFAULT);
                    $upd = $conn->prepare("UPDATE users SET password=? WHERE id=?");
                    if ($upd) {
                        $upd->bind_param("si", $newHash, $user['id']);
                        $upd->execute();
                        $upd->close();
                    }
                }

                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['full_name'] = $user['full_name'];

                if (isset($_POST['remember'])) {
                    setcookie("remembered_identifier", $identifier, time() + (30 * 24 * 60 * 60), "/");
                } else {
                    setcookie("remembered_identifier", "", time() - 3600, "/");
                }

                if ($user['role'] === 'student') {
                    header("Location: ../student/dashboard.php");
                } elseif ($user['role'] === 'teacher') {
                    header("Location: ../teacher/dashboard.php");
                } elseif ($user['role'] === 'admin') {
                    header("Location: ../admin/dashboard.php");
                } else {
                    header("Location: ../index.php");
                }
                exit;
            } else {
                $error = "Incorrect password.";
            }
        } else {
            $error = "User not found.";
        }

        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Smart Booking - Sign in</title>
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
<body class="min-h-screen flex items-center justify-center px-4 text-gray-800">

<div class="w-full max-w-sm">
    <div class="glass shadow-2xl rounded-[1.75rem] border border-white/60 p-7 sm:p-8">
        <div class="text-center">
            <div class="mx-auto w-12 h-12 rounded-2xl bg-gray-900 text-white flex items-center justify-center text-lg font-bold shadow-lg">
                SB
            </div>
            <h1 class="mt-4 text-2xl font-semibold tracking-tight">Sign in</h1>
            <p class="mt-2 text-sm text-gray-500">Access your Smart Booking account</p>
        </div>

        <?php if ($error !== ""): ?>
            <div class="mt-5 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-600">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="mt-5 space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Email or Registration Number</label>
                <input
                    type="text"
                    name="identifier"
                    value="<?php echo htmlspecialchars($remembered); ?>"
                    placeholder="Enter email or reg no"
                    required
                    class="w-full rounded-2xl border border-gray-200 bg-white px-4 py-3 outline-none transition focus:border-gray-400 focus:ring-4 focus:ring-gray-200"
                >
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Password</label>
                <input
                    type="password"
                    name="password"
                    placeholder="Enter password"
                    required
                    class="w-full rounded-2xl border border-gray-200 bg-white px-4 py-3 outline-none transition focus:border-gray-400 focus:ring-4 focus:ring-gray-200"
                >
            </div>

            <label class="flex items-center gap-2 text-sm text-gray-600">
                <input type="checkbox" name="remember" class="rounded border-gray-300">
                Remember me
            </label>

            <button
                type="submit"
                name="login"
                class="w-full rounded-2xl bg-gray-900 px-4 py-3.5 font-medium text-white shadow-lg shadow-gray-900/20 transition hover:bg-black"
            >
                Continue
            </button>
        </form>

        <div class="mt-5 text-center text-sm text-gray-500">
            Not registered?
            <a href="register.php" class="font-semibold text-gray-900 hover:underline">Create an account</a>
        </div>
    </div>
</div>

</body>
</html>