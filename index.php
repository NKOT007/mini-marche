<?php require 'inc/app.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $p = q('SELECT id, stock FROM produits WHERE id = ? AND actif = 1', [(int)post('id')])->fetch();
    if ($p && $p['stock'] > 0) $_SESSION['panier'][$p['id']] = min($p['stock'], ($_SESSION['panier'][$p['id']] ?? 0) + 1);
    go('index.php');
}
$mot = trim((string)($_GET['q'] ?? ''));
$liste = q('SELECT * FROM produits WHERE actif = 1 AND nom LIKE ? ORDER BY nom', ["%$mot%"])->fetchAll();
entete('Produits'); ?>
<section class="hero"><h1>Vos courses <span>en ligne</span></h1><p>Choisissez, commandez, puis payez au retrait.</p>
<form class="recherche"><input name="q" placeholder="Rechercher un produit" value="<?= e($mot) ?>"><button class="btn">Rechercher</button></form></section>
<h2>Produits</h2><?php if (!$liste): ?><p class="info">Aucun produit trouvé.</p><?php endif ?>
<div class="grille"><?php foreach ($liste as $p): ?><div class="carte"><?= photo($p) ?><div><h3><?= e($p['nom']) ?></h3><strong><?= fcfa((int)$p['prix']) ?></strong>
<p><?= $p['stock'] > 0 ? (int)$p['stock'] . ' en stock' : 'Rupture de stock' ?></p></div>
<?php if ($p['stock'] > 0): ?><form method="post"><?= champ_jeton() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="btn">Ajouter au panier</button></form><?php endif ?></div><?php endforeach ?></div>
<?php pied();
