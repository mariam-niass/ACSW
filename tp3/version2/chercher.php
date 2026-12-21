<?php
require "/var/www/config/config.php";
$site = trim($_GET['site'] ?? '');
$req = mysqli_prepare($conn,
    "SELECT nom, type, adresse_ip, site FROM equipements WHERE site = ?");
mysqli_stmt_bind_param($req, "s", $site);
mysqli_stmt_execute($req);
$result = mysqli_stmt_get_result($req);
function h($texte) {
    return htmlspecialchars($texte, ENT_QUOTES, 'UTF-8');
}
echo "<h2>Équipements du site : " . h($site) . "</h2>";
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>Nom</th><th>Type</th><th>Adresse IP</th><th>Site</th></tr>";
while ($row = mysqli_fetch_assoc($result)) {
    echo "<tr><td>" . h($row['nom']) . "</td><td>" . h($row['type']) . "</td><td>"
       . h($row['adresse_ip']) . "</td><td>" . h($row['site']) . "</td></tr>";
}
echo "</table>";
