<?php
$db = mysqli_connect('localhost', 'root', '', 'room_reservation');

if (!$db) {
    die('Database connection failed: ' . mysqli_connect_error());
}

include '../includes/sync.php';
sync_room_statuses($db);

$reservations = mysqli_query(
    $db,
    "SELECT reservation.reservation_id,
            reservation.check_in_date,
            reservation.check_out_date,
            reservation.total_amount,
            reservation.reservation_status,
            customer.customer_name,
            rooms.room_number,
            rooms.room_type
    FROM reservation
    INNER JOIN customer
        ON reservation.customer_id = customer.customer_id
    INNER JOIN rooms
        ON reservation.room_id = rooms.room_id
    ORDER BY reservation.reservation_id DESC"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Reservations</title>
    <link href="https://fonts.googleapis.com/css2?family=VT323&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../style.css">
</head>
<body class="public-page">
    <main class="public-main">
        <header class="public-header">
            <p class="public-eyebrow">ROOM RESERVATION SYSTEM</p>
            <h1>All Reservations</h1>
            <p>View reservation details and their current status.</p>
        </header>

        <section class="panel public-panel">
            <div class="table-wrap">
                <table>
                    <tr>
                        <th>Reservation #</th>
                        <th>Customer</th>
                        <th>Room</th>
                        <th>Check-in</th>
                        <th>Check-out</th>
                        <th>Total</th>
                        <th>Status</th>
                    </tr>
                    <?php if ($reservations && mysqli_num_rows($reservations) > 0) { ?>
                        <?php while ($r = mysqli_fetch_assoc($reservations)) { ?>
                            <tr>
                                <td>#<?= $r['reservation_id'] ?></td>
                                <td><?= htmlspecialchars($r['customer_name']) ?></td>
                                <td><?= htmlspecialchars($r['room_number']) ?> - <?= htmlspecialchars($r['room_type']) ?></td>
                                <td><?= htmlspecialchars($r['check_in_date']) ?></td>
                                <td><?= htmlspecialchars($r['check_out_date']) ?></td>
                                <td>₱<?= number_format($r['total_amount'], 2) ?></td>
                                <td><span class="status"><?= htmlspecialchars($r['reservation_status']) ?></span></td>
                            </tr>
                        <?php } ?>
                    <?php } else { ?>
                        <tr><td colspan="7" class="empty">No reservations found.</td></tr>
                    <?php } ?>
                </table>
            </div>

            <div class="actions">
                <a class="home-btn" href="../booking.php">Home</a>
                <a class="btn" href="../booking.php">Make a Reservation</a>
            </div>
        </section>
    </main>
</body>
</html>
