<?php
declare(strict_types=1);
require_once __DIR__ . '/config/db.php';

function h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

// ----- Paramètres de recherche -----
$q      = trim((string)($_GET['q'] ?? ''));
$ville  = trim((string)($_GET['ville'] ?? ''));
$dispo  = (string)($_GET['dispo'] ?? '');        // '', dispo, faible
$ordo   = (string)($_GET['ordo'] ?? '');         // '', 1, 0
$garde  = isset($_GET['garde']) && $_GET['garde'] === '1' ? 1 : 0;
$page   = max(1, (int)($_GET['page'] ?? 1));
$parPage = 6;

$villes = $pdo->query("SELECT DISTINCT ville FROM pharmacie WHERE statut = 'active' ORDER BY ville")->fetchAll(PDO::FETCH_COLUMN);

$where  = ["p.statut = 'active'"];
$params = [];
if ($ville !== '') { $where[] = 'p.ville = ?'; $params[] = $ville; }
if ($garde)        { $where[] = 'p.garde = 1'; }

$total = 0;
$lignes = [];
$modeMedicament = ($q !== '');

if ($modeMedicament) {
    // Recherche d'un médicament : une carte par (pharmacie, médicament) en stock
    $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
    $where[] = '(m.nom LIKE ? OR m.substance_active LIKE ?)';
    $params[] = $like; $params[] = $like;
    $where[] = 's.quantite > 0';
    if ($dispo === 'dispo')  { $where[] = 's.quantite > s.seuil_alerte'; }
    if ($dispo === 'faible') { $where[] = 's.quantite <= s.seuil_alerte'; }
    if ($ordo === '1' || $ordo === '0') { $where[] = 'm.ordonnance = ?'; $params[] = (int)$ordo; }

    $from = "FROM stock s
             JOIN pharmacie p  ON p.id_pharmacie = s.id_pharmacie
             JOIN medicament m ON m.id_medicament = s.id_medicament
             WHERE " . implode(' AND ', $where);

    $st = $pdo->prepare("SELECT COUNT(*) $from");
    $st->execute($params);
    $total = (int)$st->fetchColumn();

    $offset = ($page - 1) * $parPage;
    $st = $pdo->prepare(
        "SELECT p.id_pharmacie, p.nom AS pharmacie, p.ville, p.adresse, p.telephone, p.horaires, p.garde,
                m.nom AS medicament, m.dosage, m.forme, m.laboratoire, m.prix, m.ordonnance, m.description,
                s.quantite, s.seuil_alerte,
                (SELECT u.nom FROM utilisateur u WHERE u.id_pharmacie = p.id_pharmacie AND u.role = 'pharmacien' LIMIT 1) AS pharmacien
         $from
         ORDER BY p.garde DESC, p.nom ASC, m.nom ASC
         LIMIT $parPage OFFSET $offset"
    );
    $st->execute($params);
    $lignes = $st->fetchAll();
} else {
    // Pas de médicament saisi : on liste les pharmacies
    $from = "FROM pharmacie p WHERE " . implode(' AND ', $where);
    $st = $pdo->prepare("SELECT COUNT(*) $from");
    $st->execute($params);
    $total = (int)$st->fetchColumn();

    $offset = ($page - 1) * $parPage;
    $st = $pdo->prepare(
        "SELECT p.id_pharmacie, p.nom AS pharmacie, p.ville, p.adresse, p.telephone, p.horaires, p.garde,
                (SELECT u.nom FROM utilisateur u WHERE u.id_pharmacie = p.id_pharmacie AND u.role = 'pharmacien' LIMIT 1) AS pharmacien
         $from ORDER BY p.garde DESC, p.nom ASC LIMIT $parPage OFFSET $offset"
    );
    $st->execute($params);
    $lignes = $st->fetchAll();
}

$nbPages = max(1, (int)ceil($total / $parPage));
function lien(array $extra): string {
    $base = $_GET; unset($base['page']);
    return 'resultats.php?' . http_build_query(array_merge($base, $extra));
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Résultats - MOULDWA</title>
  <link rel="icon" type="image/png" href="public/images/logo.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="public/acceuil.css">
</head>
<body>
<div class="MOULDWA-accueil">
  <div class="group">
    <div class="navigation">
      <a href="index.php" class="marque" style="text-decoration:none;">
        <img src="public/images/logo.png" alt="Logo MOULDWA" style="width:34px;height:34px;border-radius:9px;display:block">
        <div class="text-wrapper">MOULDWA</div>
      </a>
      <div class="frame-wrapper">
        <div class="frame">
          <a href="index.php" class="nav" style="text-decoration:none;"><div class="div">Accueil</div></a>
          <a href="public/login.html?suite=dashboard.html" id="lien-espace" class="accueil-wrapper" style="text-decoration:none;"><div class="div">Espace pharmacien</div></a>
          <a href="public/devenir-partenaire.html" id="lien-devenir" class="accueil-wrapper" style="text-decoration:none;"><div class="div">Devenir partenaire</div></a>
        </div>
      </div>
      <div class="authentification">
        <div class="connexion-wrapper">
          <div class="connexion">
            <a href="public/login.html" id="lien-connexion" class="boutton" style="text-decoration:none;">
              <div class="div-wrapper"><div class="text-wrapper-2">Connexion</div></div>
            </a>
          </div>
        </div>
      </div>
    </div>

    <main class="search-page-main">
      <nav class="breadcrumb-nav"><a href="index.php">Accueil</a><span>›</span><span class="current">Résultats</span></nav>

      <header class="search-page-header">
        <h1><?= $modeMedicament ? 'Disponibilité de « ' . h($q) . ' »' : 'Pharmacies' ?><?= $ville !== '' ? ' à ' . h($ville) : '' ?></h1>
        <p><?= $total ?> résultat<?= $total > 1 ? 's' : '' ?> trouvé<?= $total > 1 ? 's' : '' ?></p>
      </header>

      <form method="GET" action="resultats.php" class="filter-panel">
        <div class="filter-row-top">
          <div class="filter-input-box">
            <svg viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            <input type="text" name="q" value="<?= h($q) ?>" placeholder="Trouver un médicament" autocomplete="off">
          </div>
          <div class="filter-city-box">
            <select name="ville" aria-label="Ville">
              <option value="">Toutes les villes</option>
              <?php foreach ($villes as $v): ?>
                <option value="<?= h($v) ?>"<?= $v === $ville ? ' selected' : '' ?>><?= h($v) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <button type="submit" class="btn-rechercher">Rechercher</button>
          <a href="resultats.php" class="btn-reinitialiser">Réinitialiser</a>
        </div>
        <div class="filter-row-bottom">
          <div class="filter-select-group">
            <label for="f-dispo">Disponibilité</label>
            <select id="f-dispo" name="dispo">
              <option value="">Toutes</option>
              <option value="dispo"<?= $dispo === 'dispo' ? ' selected' : '' ?>>Disponible</option>
              <option value="faible"<?= $dispo === 'faible' ? ' selected' : '' ?>>Stock faible</option>
            </select>
          </div>
          <div class="filter-select-group">
            <label for="f-ordo">Ordonnance</label>
            <select id="f-ordo" name="ordo">
              <option value="">Peu importe</option>
              <option value="0"<?= $ordo === '0' ? ' selected' : '' ?>>Sans ordonnance</option>
              <option value="1"<?= $ordo === '1' ? ' selected' : '' ?>>Sur ordonnance</option>
            </select>
          </div>
          <div class="filter-select-group">
            <label for="f-garde">Pharmacie de garde</label>
            <select id="f-garde" name="garde">
              <option value="">Toutes</option>
              <option value="1"<?= $garde ? ' selected' : '' ?>>De garde uniquement</option>
            </select>
          </div>
        </div>
      </form>

      <?php if (!$lignes): ?>
        <div class="empty-results-box">
          <strong>Aucun résultat</strong>
          <p>Essayez un autre nom de médicament, une autre ville ou retirez des filtres.</p>
        </div>
      <?php else: ?>
        <div class="pharmacy-cards-grid">
          <?php foreach ($lignes as $i => $r): ?>
            <article class="pharmacy-card">
              <div class="pcard-header">
                <div class="pcard-title-wrap">
                  <div class="pcard-icon-box">
                    <svg viewBox="0 0 24 24" fill="none" stroke="#16805c" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8"/><path d="M3 10a2 2 0 0 1 .709-1.528l7-5.999a2 2 0 0 1 2.582 0l7 5.999A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg>
                  </div>
                  <div>
                    <div class="pcard-pharm-name"><?= h($r['pharmacie']) ?></div>
                    <div class="pcard-pharm-city"><?= h($r['adresse']) ?>, <?= h($r['ville']) ?></div>
                  </div>
                </div>
                <span class="pill-status <?= $r['garde'] ? 'pill-garde' : 'pill-ouverte' ?>"><?= $r['garde'] ? 'De garde' : 'Ouverte' ?></span>
              </div>

              <?php if ($modeMedicament):
                $faible = (int)$r['quantite'] <= (int)$r['seuil_alerte'];
                $nomMed = $r['medicament'] . ($r['dosage'] ? ' ' . $r['dosage'] : '') . ($r['forme'] ? ' (' . $r['forme'] . ')' : '');
              ?>
              <div class="pcard-med-box">
                <div class="pcard-med-top">
                  <span class="pcard-med-name"><?= h($nomMed) ?></span>
                  <span class="med-avail <?= $faible ? 'status-faible' : 'status-dispo' ?>"><?= $faible ? 'Stock faible' : 'Disponible' ?></span>
                </div>
                <div class="pcard-med-meta">
                  <?php if ($r['laboratoire']): ?><span>Laboratoire : <?= h($r['laboratoire']) ?></span><?php endif; ?>
                </div>
                <div class="pcard-price-strip">Prix : <strong><?= number_format((float)$r['prix'], 2, ',', ' ') ?> MAD</strong></div>
                <?php if ($r['ordonnance']): ?><span class="rx-warning">Ordonnance obligatoire</span><?php endif; ?>
                <?php if ($r['description']): ?>
                  <button type="button" class="btn-med-desc" data-cible="desc-<?= $i ?>">Voir la description</button>
                  <div class="pcard-desc-drawer" id="desc-<?= $i ?>" hidden><?= h($r['description']) ?></div>
                <?php endif; ?>
              </div>
              <?php endif; ?>

              <div class="pcard-contact">
                <span class="contact-pharmacien">Pharmacien : <?= h($r['pharmacien'] ?: 'Non renseigné') ?></span>
                <span class="contact-tel">Téléphone : <?= h($r['telephone'] ?: 'Non renseigné') ?></span>
                <?php if ($r['horaires']): ?><span class="contact-pharmacien">Horaires : <?= h($r['horaires']) ?></span><?php endif; ?>
              </div>
              <a class="btn-voir-fiche" href="public/fiche-pharmacie.html?id=<?= (int)$r['id_pharmacie'] ?>" style="text-decoration:none;">Voir la fiche</a>
            </article>
          <?php endforeach; ?>
        </div>

        <?php if ($nbPages > 1): ?>
        <div class="pagination-bar">
          <span>Page <?= $page ?> sur <?= $nbPages ?></span>
          <div class="pagination-controls">
            <?php if ($page > 1): ?><a class="page-btn" href="<?= h(lien(['page' => $page - 1])) ?>" style="text-decoration:none;">‹</a><?php else: ?><span class="page-btn disabled">‹</span><?php endif; ?>
            <?php for ($n = 1; $n <= $nbPages; $n++): ?>
              <a class="page-num<?= $n === $page ? ' active' : '' ?>" href="<?= h(lien(['page' => $n])) ?>" style="text-decoration:none;"><?= $n ?></a>
            <?php endfor; ?>
            <?php if ($page < $nbPages): ?><a class="page-btn" href="<?= h(lien(['page' => $page + 1])) ?>" style="text-decoration:none;">›</a><?php else: ?><span class="page-btn disabled">›</span><?php endif; ?>
          </div>
        </div>
        <?php endif; ?>
      <?php endif; ?>

      <div class="advisory-banner">
        <div>
          <strong>Information importante</strong>
          <p>Les stocks sont indicatifs. Appelez la pharmacie pour confirmer la disponibilité avant de vous déplacer.</p>
        </div>
      </div>
    </main>

    <div class="pied-de-page">
      <p class="element-mouldwa-les">© 2026 Mouldwa. Les informations disponibles ne remplacent pas l’avis d’un professionnel de santé.</p>
    </div>
  </div>
</div>
<script>
  document.querySelectorAll('.btn-med-desc').forEach(function (b) {
    b.addEventListener('click', function () {
      var d = document.getElementById(b.dataset.cible);
      d.hidden = !d.hidden;
      b.textContent = d.hidden ? 'Voir la description' : 'Masquer la description';
    });
  });
</script>
<script src="public/js/nav.js"></script>
</body>
</html>
