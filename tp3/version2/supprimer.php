<?php
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: liste.php');
    exit;
}
require "/var/www/config/config.php";
$id = (int) ($_POST['id'] ?? 0);
$req = mysqli_prepare($conn, "DELETE FROM equipements WHERE id = ?");
mysqli_stmt_bind_param($req, "i", $id);
mysqli_stmt_execute($req);
header('Location: liste.php');
