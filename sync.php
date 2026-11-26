<?php
// Update room status based on confirmed reservations active today.
function sync_room_statuses($db)
{
    mysqli_query(
        $db,
        "UPDATE rooms
        SET status = 'Available'
        WHERE room_id NOT IN (
            SELECT room_id
            FROM reservation
            WHERE reservation_status = 'Confirmed'
              AND check_in_date <= CURDATE()
              AND check_out_date > CURDATE()
        )"
    );

    mysqli_query(
        $db,
        "UPDATE rooms
        SET status = 'Occupied'
        WHERE room_id IN (
            SELECT room_id
            FROM reservation
            WHERE reservation_status = 'Confirmed'
              AND check_in_date <= CURDATE()
              AND check_out_date > CURDATE()
        )"
    );
}

// Confirm a reservation only when completed payment transactions cover its total.
// Cancelled reservations are never changed automatically.
function sync_reservation_payment_status($db, $reservation_id)
{
    $reservation_id = intval($reservation_id);

    $query = mysqli_query(
        $db,
        "SELECT total_amount, reservation_status
        FROM reservation
        WHERE reservation_id = $reservation_id"
    );

    $reservation = mysqli_fetch_assoc($query);

    if (!$reservation || $reservation['reservation_status'] === 'Cancelled') {
        return;
    }

    $payment_query = mysqli_query(
        $db,
        "SELECT COALESCE(SUM(payment_amount), 0) AS paid
        FROM payments
        WHERE reservation_id = $reservation_id
          AND payment_status = 'Completed'"
    );

    $payment = mysqli_fetch_assoc($payment_query);
    $paid_total = floatval($payment['paid'] ?? 0);
    $reservation_total = floatval($reservation['total_amount']);

    $new_status = ($paid_total >= $reservation_total) ? 'Confirmed' : 'Pending';
    mysqli_query(
        $db,
        "UPDATE reservation
        SET reservation_status = '$new_status'
        WHERE reservation_id = $reservation_id
          AND reservation_status != 'Cancelled'"
    );

    sync_room_statuses($db);
}
?>
