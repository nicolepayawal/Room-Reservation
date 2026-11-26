<?php

$base_path = "../";
$current_section = "customers";

$db = mysqli_connect('localhost', 'root', '', 'room_reservation');

$q = mysqli_query(
    $db,
    "SELECT * FROM customer
    ORDER BY customer_id DESC"
);

?>

<!DOCTYPE html>
<html>

<head>
    <title>Customers</title>

    <link href="https://fonts.googleapis.com/css2?family=VT323&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../style.css">
</head>

<body>

    <?php include '../includes/sidebar.php'; ?>

    <div class="main">

        <div class="header">
            <h1>Customers</h1>
        </div>

        <div class="actions">
            <a class="home-btn" href="../index.php">Home</a>
            <a class="btn" href="add.php">Add Customer</a>
        </div>

        <div class="panel">

            <div class="table-wrap">

                <table>

                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Contact</th>
                        <th>Email</th>
                        <th>Actions</th>
                    </tr>

                    <?php while ($r = mysqli_fetch_assoc($q)) { ?>

                        <tr>

                            <td>
                                <?= $r['customer_id'] ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($r['customer_name']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($r['contact_number']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($r['email']) ?>
                            </td>

                            <td class="actions-cell">

                                <div class="table-actions">

                                    <a
                                        class="action-btn"
                                        href="edit.php?customer_id=<?= $r['customer_id'] ?>"
                                    >
                                        Edit
                                    </a>

                                    <a
                                        class="action-btn"
                                        href="delete.php?customer_id=<?= $r['customer_id'] ?>"
                                        onclick="return confirm('Delete customer?')"
                                    >
                                        Delete
                                    </a>

                                </div>

                            </td>

                        </tr>

                    <?php } ?>

                </table>

            </div>

        </div>

    </div>

</body>

</html>