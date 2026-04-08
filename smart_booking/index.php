<?php
session_start();

// AUTO REDIRECT IF LOGGED IN
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] == 'student') {
        header("Location: /smart_booking/student/dashboard.php");
        exit;
    } elseif ($_SESSION['role'] == 'teacher') {
        header("Location: /smart_booking/teacher/dashboard.php");
        exit;
    } elseif ($_SESSION['role'] == 'admin') {
        header("Location: /smart_booking/admin/dashboard.php");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Smart Teacher–Student Consultation Booking System</title>

<script src="https://cdn.tailwindcss.com"></script>

<style>
html {
    scroll-behavior: smooth;
}

body {
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
    background: #f5f5f7;
    overflow-x: hidden;
}

/* BACKGROUND */
.hero-bg {
    background: linear-gradient(135deg, #e5e5e5, #f5f5f7);
    position: fixed;
    inset: 0;
    z-index: -1;
}

/* GLASS EFFECT */
.glass {
    background: rgba(255,255,255,0.85);
    backdrop-filter: blur(15px);
    border-radius: 24px;
    border: 1px solid rgba(255,255,255,0.3);
    transition: all 0.3s ease;
}

/* CARD */
.card {
    transition: all 0.3s ease;
    display: block;
    text-decoration: none;
    color: inherit;
}
.card:hover {
    transform: translateY(-6px) scale(1.02);
    box-shadow: 0 15px 35px rgba(0,0,0,0.1);
}

/* BUTTONS */
.btn-main {
    background: #000;
    color: #fff;
    border-radius: 999px;
    padding: 0.7rem 1.6rem;
    font-weight: 500;
    transition: 0.3s;
    display: inline-block;
}
.btn-main:hover {
    background: #333;
}

.btn-secondary {
    background: #f2f2f7;
    color: #000;
    border-radius: 999px;
    padding: 0.7rem 1.6rem;
    font-weight: 500;
    transition: 0.3s;
    display: inline-block;
}
.btn-secondary:hover {
    background: #e5e5e5;
}

/* ANIMATION */
.fade-in {
    opacity: 0;
    transform: translateY(20px);
    animation: fadeIn 1s ease forwards;
}
@keyframes fadeIn {
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.section-card {
    background: rgba(255,255,255,0.78);
    backdrop-filter: blur(16px);
    border: 1px solid rgba(255,255,255,0.35);
    border-radius: 28px;
}
</style>
</head>

<body id="top">

<div class="hero-bg"></div>

<!-- NAVBAR -->
<nav class="flex justify-between items-center px-6 py-5 md:px-10">
    <div>
        <h1 class="text-xl md:text-2xl font-semibold text-black">Smart Booking</h1>
        <p class="text-xs md:text-sm text-gray-500">Consultation made simple</p>
    </div>

    <div class="space-x-4 md:space-x-8 text-sm md:text-base text-gray-600">
        <a href="#top" class="hover:text-black transition">Home</a>
        <a href="#portals" class="hover:text-black transition">Portals</a>
        <a href="#learnmore" class="hover:text-black transition">Learn More</a>
        <a href="#how" class="hover:text-black transition">How it Works</a>
    </div>
</nav>

<!-- HERO -->
<section class="text-center mt-20 md:mt-28 px-5 fade-in">
    <h2 class="text-3xl md:text-6xl font-semibold tracking-tight text-black max-w-5xl mx-auto leading-tight">
        Smart Teacher–Student Consultation Booking System
    </h2>

    <p class="mt-6 text-gray-700 text-base md:text-lg max-w-2xl mx-auto">
        A clean and organized way for students, teachers, and administrators to manage consultation bookings.
    </p>

    <div class="flex justify-center gap-4 mt-8">
        <a href="#portals" class="btn-main">Get Started</a>
        <a href="#learnmore" class="btn-secondary">Learn More</a>
    </div>
</section>

<!-- PORTALS -->
<section id="portals" class="mt-24 px-6 md:px-10 max-w-6xl mx-auto fade-in">
    <div class="text-center mb-10">
        <h3 class="text-2xl md:text-3xl font-semibold text-black">Choose Your Portal</h3>
        <p class="text-gray-600 mt-2">Select the role that matches your account</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
        <a href="/smart_booking/auth/login.php?role=student" class="card glass text-center p-10">
            <div class="text-5xl mb-4">🎓</div>
            <h4 class="text-xl font-semibold text-black">Student Portal</h4>
            <p class="text-gray-600 text-sm mt-3">
                Book appointments<br>
                View consultation schedules
            </p>
        </a>

        <a href="/smart_booking/auth/login.php?role=teacher" class="card glass text-center p-10">
            <div class="text-5xl mb-4">👨‍🏫</div>
            <h4 class="text-xl font-semibold text-black">Teacher Portal</h4>
            <p class="text-gray-600 text-sm mt-3">
                Manage bookings<br>
                Approve requests
            </p>
        </a>

        <a href="/smart_booking/auth/login.php?role=admin" class="card glass text-center p-10">
            <div class="text-5xl mb-4">⚙️</div>
            <h4 class="text-xl font-semibold text-black">Admin Portal</h4>
            <p class="text-gray-600 text-sm mt-3">
                Manage users<br>
                Control the system
            </p>
        </a>
    </div>
</section>

<!-- LEARN MORE -->
<section id="learnmore" class="mt-24 px-6 md:px-10 max-w-6xl mx-auto fade-in">
    <div class="section-card p-8 md:p-12">
        <div class="text-center mb-10">
            <h3 class="text-2xl md:text-3xl font-semibold text-black">Learn More</h3>
            <p class="text-gray-600 mt-2">How the system works and how to use it</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-8 text-gray-700">
            <div>
                <h4 class="text-xl font-semibold text-black mb-3">How the System Works</h4>
                <p class="leading-relaxed mb-4">
                    The Smart Teacher–Student Consultation Booking System helps students book consultation time with teachers in a simple and organized way. 
                    It removes confusion, saves time, and makes communication easier for everyone.
                </p>
                <p class="leading-relaxed mb-4">
                    A user first selects the correct portal from the landing page. The system then takes them to the proper login page based on their role. 
                    After logging in, each user sees a dashboard designed for their responsibilities.
                </p>
                <p class="leading-relaxed">
                    Students book consultations, teachers review and manage requests, and administrators monitor the whole system.
                </p>
            </div>

            <div>
                <h4 class="text-xl font-semibold text-black mb-3">How to Use the System</h4>
                <div class="space-y-4">
                    <div class="p-4 rounded-2xl bg-white/70 border border-white/60">
                        <span class="font-semibold text-black">For Students:</span>
                        <p class="text-sm mt-1">Click Student Portal, log in, book a consultation, and track your booking status.</p>
                    </div>

                    <div class="p-4 rounded-2xl bg-white/70 border border-white/60">
                        <span class="font-semibold text-black">For Teachers:</span>
                        <p class="text-sm mt-1">Click Teacher Portal, log in, view student requests, and approve or reject bookings.</p>
                    </div>

                    <div class="p-4 rounded-2xl bg-white/70 border border-white/60">
                        <span class="font-semibold text-black">For Admins:</span>
                        <p class="text-sm mt-1">Click Admin Portal, log in, manage users, and oversee system activity.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- HOW IT WORKS -->
<section id="how" class="mt-24 px-6 md:px-10 max-w-6xl mx-auto fade-in">
    <div class="text-center mb-10">
        <h3 class="text-2xl md:text-3xl font-semibold text-black">How It Works</h3>
        <p class="text-gray-600 mt-2">A simple 3-step process</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 text-center">
        <div class="section-card p-8">
            <div class="text-4xl mb-4">1️⃣</div>
            <h4 class="text-lg font-semibold text-black">Login</h4>
            <p class="text-gray-600 mt-2">Open your portal and sign in to your account.</p>
        </div>

        <div class="section-card p-8">
            <div class="text-4xl mb-4">2️⃣</div>
            <h4 class="text-lg font-semibold text-black">Book or Manage</h4>
            <p class="text-gray-600 mt-2">Students book consultations while teachers and admins manage them.</p>
        </div>

        <div class="section-card p-8">
            <div class="text-4xl mb-4">3️⃣</div>
            <h4 class="text-lg font-semibold text-black">Attend Consultation</h4>
            <p class="text-gray-600 mt-2">Meet at the scheduled time with clear booking details.</p>
        </div>
    </div>
</section>

<!-- FEATURES -->
<section class="mt-24 px-6 md:px-10 max-w-6xl mx-auto fade-in">
    <div class="section-card p-8 md:p-12 text-center">
        <h3 class="text-2xl md:text-3xl font-semibold text-black mb-8">Why Use This System</h3>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 text-gray-700">
            <div class="p-5 rounded-2xl bg-white/70 border border-white/60">
                <div class="text-3xl mb-3">📅</div>
                <p class="font-medium text-black">Easy Booking</p>
            </div>

            <div class="p-5 rounded-2xl bg-white/70 border border-white/60">
                <div class="text-3xl mb-3">🔔</div>
                <p class="font-medium text-black">Notifications</p>
            </div>

            <div class="p-5 rounded-2xl bg-white/70 border border-white/60">
                <div class="text-3xl mb-3">👥</div>
                <p class="font-medium text-black">Role-Based Access</p>
            </div>

            <div class="p-5 rounded-2xl bg-white/70 border border-white/60">
                <div class="text-3xl mb-3">📊</div>
                <p class="font-medium text-black">Admin Control</p>
            </div>
        </div>
    </div>
</section>

<!-- FOOTER -->
<footer class="mt-24 text-center px-6 py-8 text-gray-500 text-sm">
    <p>Smart Teacher–Student Consultation Booking System</p>
    <p>© <?php echo date('Y'); ?></p>
</footer>

</body>
</html>