<?php
require "/var/www/config/config.php";
function h($t) { return htmlspecialchars($t, ENT_QUOTES, 'UTF-8'); }
$retour = " <a href='liste.php'>Retour à la liste</a>";

// 2. En POST : contrôler puis UPDATE préparé
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id   = (int) ($_POST['id'] ?? 0);
    $nom  = trim($_POST['nom'] ?? '');
    $type = trim($_POST['type'] ?? '');
    $ip   = trim($_POST['adresse_ip'] ?? '');
    $site = trim($_POST['site'] ?? '');
    if ($nom === '' || $type === '' || $site === '') {
        exit("Tous les champs sont obligatoires." . $retour);
    }
    if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
        exit("Adresse IPv4 invalide." . $retour);
    }
    try {
        $req = mysqli_prepare($conn,
            "UPDATE equipements SET nom = ?, type = ?, adresse_ip = ?, site = ? WHERE id = ?");
        mysqli_stmt_bind_param($req, "ssssi", $nom, $type, $ip, $site, $id);
        mysqli_stmt_execute($req);
        header('Location: liste.php');   // 3. redirection après succès
        exit;
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() === 1062) {    // 4. IP déjà utilisée
            exit("Cette adresse IP appartient déjà à un autre équipement." . $retour);
        }
        error_log("NetInventaire : " . $e->getMessage());
        exit("Modification impossible pour le moment." . $retour);
    }
}

// 1. En GET : charger l'équipement et afficher le formulaire prérempli
$id = (int) ($_GET['id'] ?? 0);
$req = mysqli_prepare($conn,
    "SELECT id, nom, type, adresse_ip, site FROM equipements WHERE id = ?");
mysqli_stmt_bind_param($req, "i", $id);
mysqli_stmt_execute($req);
$eq = mysqli_fetch_assoc(mysqli_stmt_get_result($req));
if (!$eq) {
    header('Location: liste.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><title>Modifier un équipement</title></head>
<body>
<h2>Modifier un équipement</h2>
<form method="POST" action="modifier.php">
  <input type="hidden" name="id" value="<?= (int) $eq['id'] ?>">
  Nom : <input type="text" name="nom" value="<?= h($eq['nom']) ?>"><br>
  Type : <input type="text" name="type" value="<?= h($eq['type']) ?>"><br>
  Adresse IP : <input type="text" name="adresse_ip" value="<?= h($eq['adresse_ip']) ?>"><br>
  Site : <input type="text" name="site" value="<?= h($eq['site']) ?>"><br>
  <input type="submit" value="Enregistrer">
</form>
<p><a href="liste.php">Retour à la liste</a></p>
</body>
</html>
