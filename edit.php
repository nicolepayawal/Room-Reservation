<?php

$db = mysqli_connect('localhost', 'root', '', 'room_reservation');

$id = intval($_GET['customer_id'] ?? 0);

$q = mysqli_query(
    $db,
    "SELECT * FROM customer
    WHERE customer_id = $id"
);

$r = mysqli_fetch_assoc($q);

if (!$r) {
    die('Customer not found.');
}

$error = '';

if (isset($_POST['update'])) {

    $n = mysqli_real_escape_string($db, $_POST['customer_name']);
    $c = mysqli_real_escape_string($db, $_POST['contact_number']);
    $e = mysqli_real_escape_string($db, $_POST['email']);

    $u = mysqli_query(
        $db,
        "UPDATE customer
        SET
            customer_name = '$n',
            contact_number = '$c',
            email = '$e'
        WHERE customer_id = $id"
    );

    if ($u) {
        header('Location: index.php');
        exit;
    } else {
        $error = mysqli_error($db);
    }
}

?>

<!DOCTYPE html>
<html>

<head>
    <title>Edit Customer</title>

    <link href="https://fonts.googleapis.com/css2?family=VT323&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../style.css">
</head>

<body>

    <?php include '../includes/sidebar.php'; ?>

    <div class="main">

        <div class="header">
            <h1>Edit Customer</h1>
        </div>

        <?php if ($error) { ?>
            <div class="message">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php } ?>

        <div class="panel">

            <form method="post">

                <div class="form-group">
                    <label>Customer Name</label>

                    <input
                        type="text"
                        name="customer_name"
                        value="<?= htmlspecialchars($r['customer_name']) ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Contact Number</label>

                    <input
                        type="text"
                        name="contact_number"
                        value="<?= htmlspecialchars($r['contact_number']) ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Email</label>

                    <input
                        type="email"
                        name="email"
                        value="<?= htmlspecialchars($r['email']) ?>"
                        required
                    >
                </div>

                <div class="actions">
                    <button type="submit" name="update">Update Customer</button>

                    <a class="home-btn" href="../index.php">Home</a>

                    <a class="btn btn-dark" href="index.php">Cancel</a>
                </div>

            </form>

        </div>

    </div>

</body>

</html>