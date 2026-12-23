<?php require 'inc/app.php';
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = post('action');
    if ($a === 'login') {
        if (ADMIN_PASS !== '' && hash_equals(ADMIN_PASS, (string)($_POST['mdp'] ?? ''))) { session_regenerate_id(true); $_SESSION['admin'] = true; go('admin.php'); }
        sleep(1); $err = 'Mot de passe incorrect.';
    } elseif (!empty($_SESSION['admin'])) {
        if ($a === 'sortir') unset($_SESSION['admin']);
        if ($a === 'livree') q("UPDATE commandes SET statut = 'livrée' WHERE id = ?", [(int)post('id')]);
        if ($a === 'retirer') q('UPDATE produits SET actif = 0 WHERE id = ?', [(int)post('id')]);
        if ($a === 'ajouter' || $a === 'modifier') {
            $nom = post('nom'); $prix = max(0, (int)post('prix')); $stock = max(0, (int)post('stock'));
            if ($nom !== '' && mb_strlen($nom) <= 100) {
                if ($a === 'modifier') q('UPDATE produits SET nom = ?, prix = ?, stock = ? WHERE id = ?', [$nom, $prix, $stock, (int)post('id')]);
                else {
                    $photo = null; $f = $_FILES['photo'] ?? null;
                    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                    if ($f && $f['error'] === UPLOAD_ERR_OK && $f['size'] <= 2097152 && isset($types[$t = mime_content_type($f['tmp_name'])])) {
                        $photo = bin2hex(random_bytes(16)) . '.' . $types[$t];
                        if (!move_uploaded_file($f['tmp_name'], __DIR__ . '/uploads/' . $photo)) $photo = null;
                    }
                    q('INSERT INTO produits (nom, prix, stock, photo) VALUES (?,?,?,?)', [$nom, $prix, $stock, $photo]);
                }
            }
        }
        go('admin.php');
    }
}
entete('Gestion');
if (empty($_SESSION['admin'])): ?>
<form method="post" class="boite"><h1>Gestion</h1><?php if ($err) echo '<p class="erreur">' . e($err) . '</p>'; ?>
<?php if (ADMIN_PASS === '') echo '<p class="info">Administration désactivée : définissez ADMIN_PASS dans config.local.php.</p>'; ?>
<?= champ_jeton() ?><label>Mot de passe<input type="password" name="mdp" required></label><button class="btn" name="action" value="login">Entrer</button></form>
<?php pied(); exit; endif; ?>
<h1>Gestion du magasin</h1><form method="post"><?= champ_jeton() ?><button name="action" value="sortir">Se déconnecter</button></form>
<h2>Stocks</h2><?php foreach (q('SELECT * FROM produits WHERE actif = 1 ORDER BY stock') as $p): ?>
<form method="post" class="info ligne" style="flex-wrap:wrap;margin-bottom:8px"><?= champ_jeton() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
<input name="nom" value="<?= e($p['nom']) ?>" required aria-label="Nom"><input class="qte" type="number" name="prix" value="<?= (int)$p['prix'] ?>" min="0" aria-label="Prix">
<input class="qte" type="number" name="stock" value="<?= (int)$p['stock'] ?>" min="0" aria-label="Stock"><button name="action" value="modifier">Enregistrer</button>
<button name="action" value="retirer">Retirer</button><?php if ($p['stock'] < 5) echo '<span class="badge">Stock faible</span>'; ?></form><?php endforeach ?>
<form method="post" enctype="multipart/form-data" class="boite"><h2>Nouveau produit</h2><?= champ_jeton() ?><label>Nom<input name="nom" required maxlength="100"></label>
<label>Prix (FCFA)<input type="number" name="prix" min="0" required></label><label>Stock<input type="number" name="stock" min="0" required></label>
<label>Photo (2 Mo max)<input type="file" name="photo" accept="image/*"></label><button class="btn" name="action" value="ajouter">Ajouter</button></form>
<h2>Commandes</h2><table><tr><th>N°</th><th>Client</th><th>Articles</th><th>Total</th><th>Statut</th></tr>
<?php foreach (q('SELECT * FROM commandes ORDER BY id DESC') as $c): ?><tr><td><?= (int)$c['id'] ?></td><td><?= e($c['client']) ?><br><?= e($c['telephone']) ?></td>
<td><?php foreach (q('SELECT * FROM lignes WHERE commande_id = ?', [$c['id']]) as $l) echo (int)$l['quantite'] . ' × ' . e($l['nom']) . '<br>'; ?></td><td><?= fcfa((int)$c['total']) ?></td>
<td><?= e($c['statut']) ?><?php if ($c['statut'] === 'nouvelle'): ?><form method="post"><?= champ_jeton() ?><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><button name="action" value="livree">Marquer livrée</button></form><?php endif ?></td></tr><?php endforeach ?></table>
<?php pied();
