<?php
require "/var/www/config/config.php";
$result = mysqli_query($conn,
    "SELECT id, nom, type, adresse_ip, site FROM equipements ORDER BY site, nom");
function h($texte) {
    return htmlspecialchars($texte, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><title>NetInventaire</title></head>
<body>
<h2>Liste des équipements</h2>
<table border="1" cellpadding="5">
  <tr><th>Nom</th><th>Type</th><th>Adresse IP</th><th>Site</th><th>Actions</th></tr>
  <?php while ($row = mysqli_fetch_assoc($result)): ?>
  <tr>
    <td><?= h($row['nom']) ?></td>
    <td><?= h($row['type']) ?></td>
    <td><?= h($row['adresse_ip']) ?></td>
    <td><?= h($row['site']) ?></td>
    <td>
      <a href="modifier.php?id=<?= (int) $row['id'] ?>">Modifier</a>
      <form method="POST" action="supprimer.php" style="display:inline">
        <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
        <input type="submit" value="Supprimer">
      </form>
    </td>
  </tr>
  <?php endwhile; ?>
</table>
<p><a href="formulaire.html">Ajouter un équipement</a></p>
</body>
</html>
