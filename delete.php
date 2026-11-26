<?php

$db = mysqli_connect('localhost', 'root', '', 'room_reservation');

$id = intval($_GET['customer_id'] ?? 0);

$q = mysqli_query(
    $db,
    "DELETE FROM customer
    WHERE customer_id = $id"
);

if (!$q) {
    die('Delete failed: ' . mysqli_error($db));
}

header('Location: index.php');
exit;

?>