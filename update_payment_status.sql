USE room_reservation;

ALTER TABLE payments
MODIFY payment_status ENUM('Fully Paid', 'Completed', 'Pending', 'Failed')
NOT NULL DEFAULT 'Pending';

UPDATE payments
SET payment_status = 'Completed'
WHERE payment_status = 'Fully Paid';

ALTER TABLE payments
MODIFY payment_status ENUM('Completed', 'Pending', 'Failed')
NOT NULL DEFAULT 'Pending';

UPDATE reservation
SET reservation_status = CASE
    WHEN reservation_status = 'Cancelled' THEN 'Cancelled'
    WHEN (
        SELECT COALESCE(SUM(payment_amount), 0)
        FROM payments
        WHERE payments.reservation_id = reservation.reservation_id
          AND payments.payment_status = 'Completed'
    ) >= reservation.total_amount THEN 'Confirmed'
    ELSE 'Pending'
END;
