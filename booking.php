<?php
session_start();

$db = mysqli_connect('localhost', 'root', '', 'room_reservation');

if (!$db) {
    die('Database connection failed: ' . mysqli_connect_error());
}

include 'includes/sync.php';
sync_room_statuses($db);

$error = '';
$today = date('Y-m-d');

$name = trim($_POST['customer_name'] ?? '');
$contact = trim($_POST['contact_number'] ?? '');
$email = trim($_POST['email'] ?? '');
$room_id = intval($_POST['room_id'] ?? 0);
$check_in = $_POST['check_in_date'] ?? '';
$check_out = $_POST['check_out_date'] ?? '';

if (isset($_POST['submit'])) {
    if ($name === '' || $contact === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please provide a valid name, contact number, and email address.';
    } elseif ($check_in === '' || $check_out === '') {
        $error = 'Please select both check-in and check-out dates.';
    } elseif ($check_in < $today) {
        $error = 'Check-in date cannot be in the past.';
    } elseif ($check_out <= $check_in) {
        $error = 'Check-out date must be after check-in date.';
    } elseif ($room_id <= 0) {
        $error = 'Please select a room.';
    } else {
        $check_in_date = DateTime::createFromFormat('Y-m-d', $check_in);
        $check_out_date = DateTime::createFromFormat('Y-m-d', $check_out);

        if (
            !$check_in_date ||
            !$check_out_date ||
            $check_in_date->format('Y-m-d') !== $check_in ||
            $check_out_date->format('Y-m-d') !== $check_out
        ) {
            $error = 'Please enter valid reservation dates.';
        } else {
            mysqli_begin_transaction($db);

            try {
                // Lock the selected room while checking its reservation dates.
                $room_stmt = mysqli_prepare(
                    $db,
                    "SELECT room_id, room_number, room_type, price
                    FROM rooms
                    WHERE room_id = ?
                    FOR UPDATE"
                );
                mysqli_stmt_bind_param($room_stmt, 'i', $room_id);
                mysqli_stmt_execute($room_stmt);
                $room_result = mysqli_stmt_get_result($room_stmt);
                $room = mysqli_fetch_assoc($room_result);
                mysqli_stmt_close($room_stmt);

                if (!$room) {
                    throw new Exception('The selected room does not exist.');
                }

                $overlap_stmt = mysqli_prepare(
                    $db,
                    "SELECT reservation_id
                    FROM reservation
                    WHERE room_id = ?
                      AND reservation_status != 'Cancelled'
                      AND check_in_date < ?
                      AND check_out_date > ?
                    LIMIT 1"
                );
                mysqli_stmt_bind_param($overlap_stmt, 'iss', $room_id, $check_out, $check_in);
                mysqli_stmt_execute($overlap_stmt);
                $overlap_result = mysqli_stmt_get_result($overlap_stmt);
                $has_overlap = mysqli_num_rows($overlap_result) > 0;
                mysqli_stmt_close($overlap_stmt);

                if ($has_overlap) {
                    throw new Exception('This room is already reserved for the selected dates. Please choose another room or dates.');
                }

                $nights = (int) $check_in_date->diff($check_out_date)->days;
                $total_amount = $nights * floatval($room['price']);

                // Reuse an existing customer record with the same email.
                $customer_stmt = mysqli_prepare(
                    $db,
                    "SELECT customer_id
                    FROM customer
                    WHERE email = ?
                    ORDER BY customer_id ASC
                    LIMIT 1"
                );
                mysqli_stmt_bind_param($customer_stmt, 's', $email);
                mysqli_stmt_execute($customer_stmt);
                $customer_result = mysqli_stmt_get_result($customer_stmt);
                $customer = mysqli_fetch_assoc($customer_result);
                mysqli_stmt_close($customer_stmt);

                if ($customer) {
                    $customer_id = intval($customer['customer_id']);

                    $update_customer = mysqli_prepare(
                        $db,
                        "UPDATE customer
                        SET customer_name = ?, contact_number = ?
                        WHERE customer_id = ?"
                    );
                    mysqli_stmt_bind_param($update_customer, 'ssi', $name, $contact, $customer_id);
                    if (!mysqli_stmt_execute($update_customer)) {
                        throw new Exception(mysqli_stmt_error($update_customer));
                    }
                    mysqli_stmt_close($update_customer);
                } else {
                    $insert_customer = mysqli_prepare(
                        $db,
                        "INSERT INTO customer(customer_name, contact_number, email)
                        VALUES(?, ?, ?)"
                    );
                    mysqli_stmt_bind_param($insert_customer, 'sss', $name, $contact, $email);
                    if (!mysqli_stmt_execute($insert_customer)) {
                        throw new Exception(mysqli_stmt_error($insert_customer));
                    }
                    $customer_id = mysqli_insert_id($db);
                    mysqli_stmt_close($insert_customer);
                }

                $insert_reservation = mysqli_prepare(
                    $db,
                    "INSERT INTO reservation(
                        customer_id,
                        room_id,
                        check_in_date,
                        check_out_date,
                        total_amount,
                        reservation_date,
                        reservation_status
                    ) VALUES (?, ?, ?, ?, ?, NOW(), 'Pending')"
                );
                mysqli_stmt_bind_param(
                    $insert_reservation,
                    'iissd',
                    $customer_id,
                    $room_id,
                    $check_in,
                    $check_out,
                    $total_amount
                );

                if (!mysqli_stmt_execute($insert_reservation)) {
                    throw new Exception(mysqli_stmt_error($insert_reservation));
                }

                $reservation_id = mysqli_insert_id($db);
                mysqli_stmt_close($insert_reservation);

                mysqli_commit($db);

                $_SESSION['last_reservation_id'] = $reservation_id;
                header('Location: confirmation.php');
                exit;
            } catch (Throwable $e) {
                mysqli_rollback($db);
                $error = $e->getMessage();
            }
        }
    }
}

$rooms = mysqli_query(
    $db,
    "SELECT room_id, room_number, room_type, price
    FROM rooms
    ORDER BY room_number ASC"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Make a Reservation</title>
    <link href="https://fonts.googleapis.com/css2?family=VT323&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body class="public-page">
    <main class="public-main">
        <header class="public-header">
            <p class="public-eyebrow">ROOM RESERVATION SYSTEM</p>
            <h1>Book Your Stay</h1>
            <p>Complete the form below to submit your room reservation.</p>
        </header>

        <?php if ($error) { ?>
            <div class="message public-message">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php } ?>

        <section class="panel public-panel">
            <form method="post" action="booking.php">
                <h2>Customer Information</h2>

                <div class="form-group">
                    <label for="customer_name">Full Name</label>
                    <input
                        type="text"
                        id="customer_name"
                        name="customer_name"
                        maxlength="100"
                        value="<?= htmlspecialchars($name) ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="contact_number">Contact Number</label>
                    <input
                        type="tel"
                        id="contact_number"
                        name="contact_number"
                        maxlength="20"
                        value="<?= htmlspecialchars($contact) ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        maxlength="100"
                        value="<?= htmlspecialchars($email) ?>"
                        required
                    >
                </div>

                <h2 class="form-section-title">Reservation Details</h2>

                <div class="form-group">
                    <label for="room_id">Select Room</label>
                    <p class="small">Room availability will be checked for your selected dates when you submit the form.</p>
                    <select id="room_id" name="room_id" required>
                        <option value="">Choose a room</option>
                        <?php while ($room = mysqli_fetch_assoc($rooms)) { ?>
                            <option
                                value="<?= $room['room_id'] ?>"
                                data-price="<?= htmlspecialchars($room['price']) ?>"
                                <?= $room_id === intval($room['room_id']) ? 'selected' : '' ?>
                            >
                                Room <?= htmlspecialchars($room['room_number']) ?> -
                                <?= htmlspecialchars($room['room_type']) ?>
                                (₱<?= number_format($room['price'], 2) ?> per night)
                            </option>
                        <?php } ?>
                    </select>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="check_in_date">Check-in Date</label>
                        <input
                            type="date"
                            id="check_in_date"
                            name="check_in_date"
                            min="<?= $today ?>"
                            value="<?= htmlspecialchars($check_in) ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="check_out_date">Check-out Date</label>
                        <input
                            type="date"
                            id="check_out_date"
                            name="check_out_date"
                            min="<?= $today ?>"
                            value="<?= htmlspecialchars($check_out) ?>"
                            required
                        >
                    </div>
                </div>

                <div class="booking-estimate">
                    <span>Estimated Total</span>
                    <strong id="estimated_total">₱0.00</strong>
                    <small id="estimated_nights">Select a room and dates to calculate your stay.</small>
                </div>

                <p class="booking-note">
                    Your reservation will be submitted as <strong>Pending</strong>.
                    Staff will record and verify your payment. Your reservation becomes
                    Confirmed when successful recorded payments cover the total amount.
                </p>

                <div class="actions">
                    <button type="submit" name="submit">Submit Reservation</button>
                </div>
            </form>
        </section>

        <p class="public-footer">Please make sure your contact information is correct.</p>
    </main>

    <script>
        const roomSelect = document.getElementById('room_id');
        const checkIn = document.getElementById('check_in_date');
        const checkOut = document.getElementById('check_out_date');
        const totalDisplay = document.getElementById('estimated_total');
        const nightsDisplay = document.getElementById('estimated_nights');

        function updateEstimate() {
            const selectedRoom = roomSelect.options[roomSelect.selectedIndex];
            const price = parseFloat(selectedRoom?.dataset.price || '0');
            const start = checkIn.value ? new Date(checkIn.value + 'T00:00:00') : null;
            const end = checkOut.value ? new Date(checkOut.value + 'T00:00:00') : null;

            if (start && end && end > start && price > 0) {
                const nights = Math.round((end - start) / 86400000);
                totalDisplay.textContent = '₱' + (nights * price).toLocaleString('en-PH', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });
                nightsDisplay.textContent = nights + (nights === 1 ? ' night' : ' nights') + ' × ₱' + price.toFixed(2) + ' per night';
            } else {
                totalDisplay.textContent = '₱0.00';
                nightsDisplay.textContent = 'Select a room and valid dates to calculate your stay.';
            }
        }

        checkIn.addEventListener('change', function () {
            if (checkIn.value) {
                const nextDay = new Date(checkIn.value + 'T00:00:00');
                nextDay.setDate(nextDay.getDate() + 1);
                const minimumCheckout = nextDay.getFullYear() + '-' + String(nextDay.getMonth() + 1).padStart(2, '0') + '-' + String(nextDay.getDate()).padStart(2, '0');
                checkOut.min = minimumCheckout;
                if (checkOut.value && checkOut.value < minimumCheckout) {
                    checkOut.value = minimumCheckout;
                }
            }
            updateEstimate();
        });

        roomSelect.addEventListener('change', updateEstimate);
        checkOut.addEventListener('change', updateEstimate);
        updateEstimate();
    </script>
</body>
</html>
