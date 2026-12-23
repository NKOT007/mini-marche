<?php require 'inc/app.php';
$err = '';
function contenu(): array {
    $l = [];
    foreach ($_SESSION['panier'] ?? [] as $id => $n) {
        $p = q('SELECT * FROM produits WHERE id = ? AND actif = 1', [$id])->fetch();
        if ($p) $l[] = $p + ['qte' => $n]; else unset($_SESSION['panier'][$id]);
    }
    return $l;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'maj') {
    foreach ((array)($_POST['qte'] ?? []) as $id => $n) {
        $n = (int)$n;
        if ($n > 0) $_SESSION['panier'][(int)$id] = min(999, $n); else unset($_SESSION['panier'][(int)$id]);
    }
    go('panier.php');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'commander') {
    $client = post('client'); $tel = preg_replace('/\D/', '', post('telephone')); $lignes = contenu();
    if ($client === '' || mb_strlen($client) > 80 || strlen($tel) < 9 || strlen($tel) > 15 || !$lignes) $err = 'Vérifiez votre nom, votre numéro et votre panier.';
    else {
        db()->beginTransaction();
        $total = 0;
        foreach ($lignes as $p) {
            // le stock ne baisse que s'il est suffisant
            if (!q('UPDATE produits SET stock = stock - ? WHERE id = ? AND stock >= ?', [$p['qte'], $p['id'], $p['qte']])->rowCount()) { $err = 'Stock insuffisant pour ' . $p['nom'] . '.'; break; }
            $total += $p['prix'] * $p['qte'];
        }
        if ($err) db()->rollBack();
        else {
            q('INSERT INTO commandes (client, telephone, total) VALUES (?,?,?)', [$client, $tel, $total]);
            $num = db()->lastInsertId();
            foreach ($lignes as $p) q('INSERT INTO lignes (commande_id, produit_id, nom, prix, quantite) VALUES (?,?,?,?,?)', [$num, $p['id'], $p['nom'], $p['prix'], $p['qte']]);
            db()->commit(); unset($_SESSION['panier']); $_SESSION['merci'] = $num; go('panier.php');
        }
    }
}
$lignes = contenu(); $total = 0; entete('Panier'); ?>
<h1>Mon panier</h1>
<?php if (!empty($_SESSION['merci'])): ?><p class="info">Merci. Votre commande n° <?= (int)$_SESSION['merci'] ?> est enregistrée.</p><?php unset($_SESSION['merci']); endif ?>
<?php if ($err) echo '<p class="erreur">' . e($err) . '</p>'; ?>
<?php if (!$lignes): ?><p class="info">Votre panier est vide. <a href="index.php">Voir les produits</a></p><?php else: ?>
<form method="post"><?= champ_jeton() ?><table><tr><th>Produit</th><th>Prix</th><th>Quantité (0 = retirer)</th><th>Sous-total</th></tr>
<?php foreach ($lignes as $p): $st = $p['prix'] * $p['qte']; $total += $st; ?><tr><td><?= e($p['nom']) ?></td><td><?= fcfa((int)$p['prix']) ?></td>
<td><input class="qte" type="number" min="0" name="qte[<?= (int)$p['id'] ?>]" value="<?= (int)$p['qte'] ?>"></td><td><?= fcfa($st) ?></td></tr><?php endforeach ?></table>
<p><button name="action" value="maj">Mettre à jour</button></p></form><p class="total">Total : <?= fcfa($total) ?></p>
<form method="post" class="boite"><h2>Commander</h2><?= champ_jeton() ?><label>Nom<input name="client" required maxlength="80"></label>
<label>Téléphone<input name="telephone" required></label><button class="btn" name="action" value="commander">Valider la commande</button></form>
<?php endif; pied();
