<?php
declare(strict_types=1);
require_once __DIR__ . '/config/db.php';

// Fetch distinct active cities for the location dropdown
$stmtVilles = $pdo->query("SELECT DISTINCT ville FROM pharmacie WHERE statut = 'active' ORDER BY ville ASC");
$villes = $stmtVilles->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <meta charset="utf-8" />
  <link rel="icon" type="image/png" href="public/images/logo.png">
  <title>MOULDWA - Accueil</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="public/acceuil.css">
</head>

<body>
  <div class="MOULDWA-accueil">
    <div class="group">
      <!-- Navigation -->
      <div class="navigation">
        <a href="index.php" class="marque" style="text-decoration: none;">
          <img src="public/images/logo.png" alt="Logo MOULDWA" style="width:34px;height:34px;border-radius:9px;display:block">
          <div class="text-wrapper">MOULDWA</div>
        </a>

        <div class="frame-wrapper">
          <div class="frame">
            <a href="index.php" class="nav" style="text-decoration: none;">
              <div class="div">Accueil</div>
            </a>
            <a href="public/login.html?suite=dashboard.html" id="lien-espace" class="accueil-wrapper" style="text-decoration: none;">
              <div class="div">Espace pharmacien</div>
            </a>
            <a href="public/devenir-partenaire.html" id="lien-devenir" class="accueil-wrapper" style="text-decoration: none;">
              <div class="div">Devenir partenaire</div>
            </a>
          </div>
        </div>

        <div class="authentification">
          <div class="connexion-wrapper">
            <div class="connexion">
              <a href="public/login.html" id="lien-connexion" class="boutton" style="text-decoration: none;">
                <div class="div-wrapper">
                  <div class="text-wrapper-2">Connexion</div>
                </div>
              </a>
            </div>
          </div>
        </div>
      </div>

      <!-- Hero Section -->
      <div class="bienvenue">
        <div class="trouver-ses-soins">
          <div class="repre-client">
            <div class="icne">
              <svg viewBox="0 0 24 24" fill="none" stroke="#16805c" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 5v14M5 12h14" />
              </svg>
            </div>
            <p class="p">VOTRE SANTÉ, PLUS PROCHE DE VOUS</p>
          </div>

          <div class="frame-2">
            <div class="frame-3">
              <div class="img-wrapper">
                <img class="images" src="public/images/img_acceuil/pharma.png" alt="Enseigne de pharmacie" />
              </div>
              <div class="votre-pharmacie-vos">Trouver vos<br/>médicaments.<br/>en toute simplicité.</div>
              <div class="img-wrapper">
                <img class="medicament" src="public/images/img_acceuil/Medicament.png" alt="Boîtes de médicaments" />
              </div>
            </div>
          </div>

          <p class="trouvez-une">Trouvez des médicaments, consultez les pharmacies et leurs informations, où que vous soyez.</p>

          <!-- Search Form -> sends GET params to resultats.php -->
          <form action="resultats.php" method="GET" class="recherche-principale">
            <div class="mdicament-ou">
              <label for="search-q" class="text-wrapper-3">Que recherchez-vous ?</label>
              <div class="saisie-recherche">
                <div class="icne-2">
                  <svg viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="8" />
                    <path d="m21 21-4.3-4.3" />
                  </svg>
                </div>
                <input
                  type="text"
                  id="search-q"
                  name="q"
                  class="search-input"
                  placeholder="Trouver un médicament"
                  pattern="^(\s*|.*\S.*\S.*)$"
                  title="Veuillez saisir au moins 2 caractères ou laisser vide pour voir toute la ville"
                  autocomplete="off"
                />
              </div>
            </div>

            <div class="ville">
              <label for="search-ville" class="text-wrapper-4">Où ?</label>
              <select id="search-ville" name="ville" class="ville-select">
                <option value="">Toutes les villes</option>
                <?php foreach ($villes as $v): ?>
                  <option value="<?= htmlspecialchars($v) ?>"><?= htmlspecialchars($v) ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <button type="submit" class="boutton" style="border: 1px solid #0b2b3c;">
              <div class="div-wrapper">
                <span class="connexion-2">Rechercher</span>
              </div>
            </button>
          </form>
        </div>
      </div>

      <!-- Services -->
      <div class="services">
        <div class="services-client">
          <div class="div-2">
            <div class="icne-3">
              <svg viewBox="0 0 24 24" fill="none" stroke="#0f172a" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8" />
                <path d="M3 10a2 2 0 0 1 .709-1.528l7-5.999a2 2 0 0 1 2.582 0l7 5.999A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z" />
              </svg>
            </div>
            <div class="text-wrapper-5">Trouvez une pharmacie</div>
            <p class="text-wrapper-6">Un annuaire pour trouver les coordonnées des pharmacies du réseau.</p>
          </div>

          <div class="div-2">
            <div class="icne-3">
              <svg viewBox="0 0 24 24" fill="none" stroke="#0f172a" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="m10.5 20.5 10-10a4.95 4.95 0 1 0-7-7l-10 10a4.95 4.95 0 1 0 7 7Z" />
                <path d="m8.5 8.5 7 7" />
              </svg>
            </div>
            <div class="text-wrapper-5">Recherchez un médicament</div>
            <p class="text-wrapper-6">Retrouvez les informations utiles avant de vous déplacer.</p>
          </div>

          <div class="div-2">
            <div class="icne-3">
              <svg viewBox="0 0 24 24" fill="none" stroke="#0f172a" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2" />
                <circle cx="12" cy="7" r="4" />
              </svg>
            </div>
            <div class="text-wrapper-5">Gardez vos repères</div>
            <p class="text-wrapper-6">Accédez à votre profil et à votre tableau de bord personnel.</p>
          </div>
        </div>
      </div>

      <!-- Espace Personnel -->
      <div class="espace-personnel">
        <div class="invitation-espace">
          <p class="text-wrapper-7">Un espace rien que pour vous.</p>
          <p class="retrouvez-votre">Retrouvez votre profil et votre tableau de bord dans votre espace personnel.</p>
        </div>
      </div>

      <!-- How it works -->
      <div class="comment-a-marche">
        <p class="votre-parcours-sant">Votre parcours santé en 3 étapes</p>
        <div class="les-tapes">
          <div class="div-3">
            <div class="text-wrapper-8">01</div>
            <div class="text-wrapper-5">Recherchez</div>
            <p class="text-wrapper-9">Saisissez le nom d’une pharmacie ou d’un médicament et sélectionnez votre ville.</p>
          </div>

          <div class="div-3">
            <div class="text-wrapper-8">02</div>
            <div class="text-wrapper-5">Consultez</div>
            <p class="text-wrapper-9">Découvrez les coordonnées, les horaires et les informations de la pharmacie.</p>
          </div>

          <div class="div-3">
            <div class="text-wrapper-8">03</div>
            <div class="text-wrapper-5">Prenez contact</div>
            <p class="text-wrapper-9">Appelez la pharmacie pour confirmer la disponibilité avant votre déplacement.</p>
          </div>
        </div>
      </div>

      <!-- Footer -->
      <div class="pied-de-page">
        <p class="element-mouldwa-les">© 2026 Mouldwa. Les informations disponibles ne remplacent pas l’avis d’un professionnel de santé.</p>
      </div>
    </div>
  </div>
  <script src="public/js/nav.js"></script>
</body>
</html>