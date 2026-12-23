<?php
require __DIR__ . '/../config.php';
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']);
function db(): PDO {
    static $pdo;
    if ($pdo) return $pdo;
    $opt = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC];
    if (DB_DRIVER === 'sqlite') {
        $pdo = new PDO('sqlite:' . __DIR__ . '/base.sqlite', null, null, $opt);
        $id = 'INTEGER PRIMARY KEY AUTOINCREMENT';
    } else {
        $srv = new PDO('mysql:host=' . DB_HOST, DB_USER, DB_PASS, $opt);
        $srv->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4');
        $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, $opt);
        $id = 'INT AUTO_INCREMENT PRIMARY KEY';
    }
    $pdo->exec("CREATE TABLE IF NOT EXISTS produits (id $id, nom VARCHAR(100) NOT NULL, prix INT NOT NULL, stock INT NOT NULL, photo VARCHAR(80), actif INT NOT NULL DEFAULT 1)");
    $pdo->exec("CREATE TABLE IF NOT EXISTS commandes (id $id, client VARCHAR(80) NOT NULL, telephone VARCHAR(20) NOT NULL, total INT NOT NULL,
        statut VARCHAR(20) NOT NULL DEFAULT 'nouvelle', cree_le TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");
    $pdo->exec("CREATE TABLE IF NOT EXISTS lignes (id $id, commande_id INT NOT NULL, produit_id INT NOT NULL, nom VARCHAR(100) NOT NULL, prix INT NOT NULL, quantite INT NOT NULL)");
    if (!$pdo->query('SELECT COUNT(*) FROM produits')->fetchColumn()) {
        $s = $pdo->prepare('INSERT INTO produits (nom, prix, stock) VALUES (?,?,?)');
        foreach ([['Riz 5 kg', 4500, 20], ['Huile 1 L', 1800, 30], ['Sucre 1 kg', 900, 40], ['Savon', 400, 50], ['Eau minérale 1,5 L', 400, 60], ['Pain', 150, 25]] as $p) $s->execute($p);
    }
    return $pdo;
}
function q(string $sql, array $p = []): PDOStatement { $s = db()->prepare($sql); $s->execute($p); return $s; }
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function post(string $k): string { return is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : ''; }
function go(string $u): never { header("Location: $u"); exit; }
function fcfa(int $p): string { return number_format($p, 0, ',', ' ') . ' FCFA'; }
function jeton(): string { return $_SESSION['jeton'] ??= bin2hex(random_bytes(32)); }
function champ_jeton(): string { return '<input type="hidden" name="jeton" value="' . jeton() . '">'; }
function photo(array $p): string { return $p['photo'] ? '<img src="uploads/' . e($p['photo']) . '" alt="' . e($p['nom']) . '">' : '<div class="vide">' . e($p['nom']) . '</div>'; }
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals(jeton(), post('jeton'))) { http_response_code(400); exit('Formulaire expiré. Rechargez la page.'); }
function entete(string $titre): void { $n = array_sum($_SESSION['panier'] ?? []); ?>
<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($titre) ?> · Mini-marché</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css"></head><body>
<header><nav><a class="logo" href="index.php">Mini<span>-marché</span></a><div><a href="index.php">Produits</a><a href="admin.php">Gestion</a>
<a class="btn" href="panier.php">Panier (<?= (int)$n ?>)</a></div></nav></header><main>
<?php }
function pied(): void { ?></main><footer><div><b>Mini-marché</b><p>Commandez en ligne, payez au retrait.</p></div></footer></body></html><?php }
