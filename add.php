<?php

$db = mysqli_connect('localhost', 'root', '', 'room_reservation');

$error = '';

if (isset($_POST['save'])) {

    $n = mysqli_real_escape_string($db, $_POST['customer_name']);
    $c = mysqli_real_escape_string($db, $_POST['contact_number']);
    $e = mysqli_real_escape_string($db, $_POST['email']);

    $q = mysqli_query(
        $db,
        "INSERT INTO customer(
            customer_name,
            contact_number,
            email
        )
        VALUES(
            '$n',
            '$c',
            '$e'
        )"
    );

    if ($q) {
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
    <title>Add Customer</title>

    <link href="https://fonts.googleapis.com/css2?family=VT323&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../style.css">
</head>

<body>

    <?php include '../includes/sidebar.php'; ?>

    <div class="main">

        <div class="header">
            <h1>Add Customer</h1>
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
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Contact Number</label>

                    <input
                        type="text"
                        name="contact_number"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Email</label>

                    <input
                        type="email"
                        name="email"
                        required
                    >
                </div>

                <div class="actions">
                    <button type="submit" name="save">Save Customer</button>

                    <a class="home-btn" href="../index.php">Home</a>

                    <a class="btn btn-dark" href="index.php">Cancel</a>
                </div>

            </form>

        </div>

    </div>

</body>

</html>