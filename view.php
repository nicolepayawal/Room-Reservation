<?php
$db = mysqli_connect('localhost', 'root', '', 'room_reservation');

if (!$db) {
    die('Database connection failed: ' . mysqli_connect_error());
}

include '../includes/sync.php';

$reservation_id = intval($_GET['reservation_id'] ?? 0);
sync_reservation_payment_status($db, $reservation_id);

$reservation_query = mysqli_query(
    $db,
    "SELECT reservation.reservation_id,
            reservation.total_amount,
            reservation.reservation_status,
            customer.customer_name
    FROM reservation
    INNER JOIN customer
        ON reservation.customer_id = customer.customer_id
    WHERE reservation.reservation_id = $reservation_id"
);
$reservation = mysqli_fetch_assoc($reservation_query);

if (!$reservation) {
    http_response_code(404);
    die('Reservation not found.');
}

$payments = mysqli_query(
    $db,
    "SELECT * FROM payments
    WHERE reservation_id = $reservation_id
    ORDER BY payment_date DESC, payment_id DESC"
);

$totals = mysqli_query(
    $db,
    "SELECT COALESCE(SUM(CASE WHEN payment_status = 'Completed'
        THEN payment_amount ELSE 0 END), 0) AS amount_paid
    FROM payments
    WHERE reservation_id = $reservation_id"
);
$amount_paid = floatval(mysqli_fetch_assoc($totals)['amount_paid']);
$balance = max(0, floatval($reservation['total_amount']) - $amount_paid);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Reservation Payments</title>
    <link href="https://fonts.googleapis.com/css2?family=VT323&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <?php
    $base_path = '../';
    $current_section = 'payments';
    include '../includes/sidebar.php';
    ?>

    <div class="main">
        <div class="header">
            <h1>Payments for Reservation #<?= $reservation_id ?></h1>
            <p><?= htmlspecialchars($reservation['customer_name']) ?></p>
        </div>

        <div class="cards">
            <div class="card">
                <p>Total Amount</p>
                <h2>₱<?= number_format($reservation['total_amount'], 2) ?></h2>
            </div>
            <div class="card">
                <p>Completed Payments</p>
                <h2>₱<?= number_format($amount_paid, 2) ?></h2>
            </div>
            <div class="card">
                <p>Remaining Balance</p>
                <h2>₱<?= number_format($balance, 2) ?></h2>
            </div>
        </div>

        <div class="actions">
            <a class="home-btn" href="../index.php">Home</a>
            <a class="btn" href="add.php?reservation_id=<?= $reservation_id ?>">Add Payment</a>
            <a class="btn btn-dark" href="index.php">Back to Payments</a>
        </div>

        <div class="panel">
            <div class="table-wrap">
                <table>
                    <tr>
                        <th>Payment ID</th>
                        <th>Amount</th>
                        <th>Method</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                    <?php if ($payments && mysqli_num_rows($payments) > 0) { ?>
                        <?php while ($payment = mysqli_fetch_assoc($payments)) { ?>
                            <tr>
                                <td><?= $payment['payment_id'] ?></td>
                                <td>₱<?= number_format($payment['payment_amount'], 2) ?></td>
                                <td><?= htmlspecialchars($payment['payment_method']) ?></td>
                                <td><?= htmlspecialchars($payment['payment_date']) ?></td>
                                <td><span class="status"><?= htmlspecialchars($payment['payment_status']) ?></span></td>
                                <td class="actions-cell">
                                    <div class="table-actions">
                                        <a class="action-btn" href="edit.php?payment_id=<?= $payment['payment_id'] ?>">Edit</a>
                                        <a class="action-btn" href="delete.php?payment_id=<?= $payment['payment_id'] ?>" onclick="return confirm('Delete this payment record?')">Delete</a>
                                    </div>
                                </td>
                            </tr>
                        <?php } ?>
                    <?php } else { ?>
                        <tr>
                            <td colspan="6" class="empty">No payment records yet. Add a payment when the customer pays.</td>
                        </tr>
                    <?php } ?>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
