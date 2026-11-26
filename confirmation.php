<?php
session_start();

$db = mysqli_connect('localhost', 'root', '', 'room_reservation');

if (!$db) {
    die('Database connection failed: ' . mysqli_connect_error());
}

include 'includes/sync.php';
sync_room_statuses($db);

$reservation_id = intval($_SESSION['last_reservation_id'] ?? 0);

if ($reservation_id <= 0) {
    http_response_code(403);
    die('No recent reservation was found in this browser session. Please submit the reservation form first.');
}

$stmt = mysqli_prepare(
    $db,
    "SELECT reservation.reservation_id,
            reservation.check_in_date,
            reservation.check_out_date,
            reservation.total_amount,
            reservation.reservation_date,
            reservation.reservation_status,
            customer.customer_name,
            rooms.room_number,
            rooms.room_type,
            rooms.price
    FROM reservation
    INNER JOIN customer
        ON reservation.customer_id = customer.customer_id
    INNER JOIN rooms
        ON reservation.room_id = rooms.room_id
    WHERE reservation.reservation_id = ?"
);
mysqli_stmt_bind_param($stmt, 'i', $reservation_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$reservation = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$reservation) {
    http_response_code(404);
    die('Reservation not found.');
}

$check_in = new DateTime($reservation['check_in_date']);
$check_out = new DateTime($reservation['check_out_date']);
$nights = $check_in->diff($check_out)->days;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reservation Submitted</title>
    <link href="https://fonts.googleapis.com/css2?family=VT323&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body class="public-page">
    <main class="public-main">
        <header class="public-header">
            <p class="public-eyebrow">ROOM RESERVATION SYSTEM</p>
            <h1>Reservation Submitted!</h1>
            <p>Your reservation request has been saved successfully.</p>
        </header>

        <section class="panel public-panel confirmation-panel">
            <div class="confirmation-number">
                <span>Reservation Number</span>
                <strong>#<?= $reservation['reservation_id'] ?></strong>
            </div>

            <p class="confirmation-status">
                Status: <span class="status"><?= htmlspecialchars($reservation['reservation_status']) ?></span>
            </p>

            <h2>Customer</h2>
            <p><?= htmlspecialchars($reservation['customer_name']) ?></p>

            <h2>Room Details</h2>
            <p>Room <?= htmlspecialchars($reservation['room_number']) ?> - <?= htmlspecialchars($reservation['room_type']) ?></p>
            <p>Rate: ₱<?= number_format($reservation['price'], 2) ?> per night</p>

            <h2>Stay Details</h2>
            <p>Check-in: <?= htmlspecialchars($reservation['check_in_date']) ?></p>
            <p>Check-out: <?= htmlspecialchars($reservation['check_out_date']) ?></p>
            <p>Number of nights: <?= $nights ?></p>

            <div class="booking-estimate confirmation-total">
                <span>Total Amount</span>
                <strong>₱<?= number_format($reservation['total_amount'], 2) ?></strong>
            </div>

            <div class="booking-note">
                <strong>What happens next?</strong><br>
                Your reservation is pending. Please contact the staff to pay.
                Once your payment is verified, your reservation will be confirmed.
                Keep your reservation number for reference.
            </div>

            <div class="actions">
                <a class="home-btn" href="booking.php">Home</a>
                <a class="btn btn-dark" href="reservations/public.php">View Reservations</a>
                <a class="btn" href="booking.php">Make Another Reservation</a>
            </div>
        </section>
    </main>
</body>
</html>
