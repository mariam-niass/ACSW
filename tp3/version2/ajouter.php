<?php
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: formulaire.html');
    exit;
}
require "/var/www/config/config.php";
$nom  = trim($_POST['nom'] ?? '');
$type = trim($_POST['type'] ?? '');
$ip   = trim($_POST['adresse_ip'] ?? '');
$site = trim($_POST['site'] ?? '');
$retour = " <a href='formulaire.html'>Retour au formulaire</a>";
if ($nom === '' || $type === '' || $site === '') {
    exit("Tous les champs sont obligatoires." . $retour);
}
if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
    exit("Adresse IPv4 invalide." . $retour);
}
try {
    $req = mysqli_prepare($conn,
        "INSERT INTO equipements (nom, type, adresse_ip, site) VALUES (?, ?, ?, ?)");
    mysqli_stmt_bind_param($req, "ssss", $nom, $type, $ip, $site);
    mysqli_stmt_execute($req);
    header('Location: liste.php');
} catch (mysqli_sql_exception $e) {
    if ($e->getCode() === 1062) {
        echo "Cette adresse IP est déjà enregistrée." . $retour;
    } else {
        error_log("NetInventaire : " . $e->getMessage());
        echo "Enregistrement impossible pour le moment." . $retour;
    }
}
