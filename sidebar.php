<?php
$base_path = isset($base_path) ? $base_path : '../';
$current_section = isset($current_section) ? $current_section : '';
?>
<div class="sidebar">
    <div class="system-name">ROOM<br>RESERVATION<br>SYSTEM</div>
    <div class="menu-title">Main Menu</div>
    <a href="<?= $base_path ?>index.php" class="<?= $current_section === 'home' ? 'active' : '' ?>">Home</a>
    <div class="menu-title">Manage</div>
    <a href="<?= $base_path ?>rooms/index.php" class="<?= $current_section === 'rooms' ? 'active' : '' ?>">Rooms</a>
    <a href="<?= $base_path ?>customers/index.php" class="<?= $current_section === 'customers' ? 'active' : '' ?>">Customers</a>
    <a href="<?= $base_path ?>reservations/index.php" class="<?= $current_section === 'reservations' ? 'active' : '' ?>">Reservations</a>
    <a href="<?= $base_path ?>payments/index.php" class="<?= $current_section === 'payments' ? 'active' : '' ?>">Payments</a>
</div>
