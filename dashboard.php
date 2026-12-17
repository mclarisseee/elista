<?php
session_start();
require_once __DIR__ . '/db.php';
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header('Location: login.php');
    exit;
}

$totalPatients = count(array_filter(records_all('patients'), fn($p)=>empty($p['archived'])));
$totalAppointments = count(records_all('appointments'));
$totalDentists = count(array_filter(records_all('dentists'), fn($d)=>($d['status']??'active')!=='archived'));
$totalServices = count(array_filter(records_all('services'), fn($s)=>empty($s['archived'])));
$todayAppointments = array_values(array_filter(records_all('appointments'), fn($a)=>substr((string)$a['datetime'],0,10)===date('Y-m-d')));
$dashboardDentists = array_values(array_filter(records_all('dentists'), fn($d)=>($d['status']??'active')!=='archived'));

$displayName = $_SESSION['name'] ?? $_SESSION['username'] ?? 'Admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dr. Joy F. Bernabe Dental Clinic Admin Dashboard</title>
<link rel="icon" type="image/png" href="elista-logo.png">
<link rel="stylesheet" href="dashboard-style.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
<div class="sidebar">
    <img src="user-icon.png" alt="Icon" class="icon">
    <p>Welcome, <?= htmlspecialchars($displayName) ?>!</p>
    <ul>
        <li class="active"><a href="#dashboard"><i class="fas fa-chart-line"></i> Dashboard</a></li>
        <li><a href="patients.php"><i class="fas fa-user-injured"></i> Patients</a></li>
        <li><a href="appointments.php"><i class="fas fa-calendar-check"></i> Appointments</a></li>
        <li><a href="dentists.php"><i class="fas fa-user-md"></i> Dentists</a></li>
        <li><a href="services.php"><i class="fas fa-tooth"></i> Services</a></li>
    </ul>
    <div class="bottom-icons">
        <form action="logout.php" method="post">
            <button type="submit" class="logout-btn"><i class="fas fa-sign-out-alt"></i></button>
        </form>
    </div>
</div>

<div class="main-content">
    <div class="header">
        <h1>Dr. Joy F. Bernabe Dental Clinic</h1>
        <p><i>Providing quality dental care with a smile!</i> | <b>Open: Mon-Sat, 9:00 AM - 5:00 PM</b></p>
    </div>

   <!-- Cards Section -->
<div class="stats-container">
    <div class="cards">
        <a href="patients.php" class="card blue">
            <i class="fas fa-user"></i>
            <div>
                <h3><?= $totalPatients ?></h3>
                <p>Patients</p>
            </div>
        </a>
        <a href="appointments.php" class="card yellow">
            <i class="fas fa-calendar-alt"></i>
            <div>
                <h3><?= $totalAppointments ?></h3>
                <p>Appointments</p>
            </div>
        </a>
        <a href="dentists.php" class="card green">
            <i class="fas fa-user-md"></i>
            <div>
                <h3><?= $totalDentists ?></h3>
                <p>Dentists</p>
            </div>
        </a>
        <a href="services.php" class="card gray">
            <i class="fas fa-tooth"></i>
            <div>
                <h3><?= $totalServices ?></h3>
                <p>Services</p>
            </div>
        </a>
    </div>
</div>

<!-- Two Containers -->
<div class="charts">
    <div class="chart-box">
        <h3>Appointments</h3>
        <?php foreach ($todayAppointments as $a): ?><p><?= htmlspecialchars($a['patient']) ?> — <?= htmlspecialchars($a['datetime']) ?> (<?= htmlspecialchars($a['status']) ?>)</p><?php endforeach; ?>
    </div>

    <div class="chart-box">
        <h3>Dentists</h3>
        <?php foreach ($dashboardDentists as $d): ?><p><?= htmlspecialchars($d['name']) ?> — <?= htmlspecialchars($d['specialization']) ?></p><?php endforeach; ?>
    </div>
</div>
</div>
</body>
</html>
