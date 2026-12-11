// Barre de navigation (index.php et resultats.php) :
//  1. connecté     -> le bouton "Connexion" devient une icône de profil
//  2. pas encore pharmacien partenaire -> "Devenir pharmacien" (connexion d'abord si besoin)
//     pharmacien partenaire (lié à une pharmacie) ou admin -> "Espace pharmacien" / "Espace admin"

const PAGE_PROFIL  = "public/profil.html";               // à remplacer par la vraie page de profil
const PAGE_DEVENIR = "public/devenir-partenaire.html";   // formulaire de demande de partenariat
const PAGE_ESPACE  = "public/dashboard.html";            // espace du pharmacien (tableau de bord)
const PAGE_ADMIN   = "public/dashboard.html";            // espace de l'admin (à adapter)

async function initialiserNav() {
    let utilisateur = { connecte: false };
    try {
        const reponse = await fetch("public/api.php?page=auth&action=utilisateurConnecte");
        utilisateur = await reponse.json();
    } catch (err) {
        // serveur injoignable : on considère que personne n'est connecté
    }

    // 1. Icône de profil
    const lienConnexion = document.getElementById("lien-connexion");
    if (utilisateur.connecte && lienConnexion) {
        const icone = document.createElement("a");
        icone.href = PAGE_PROFIL;
        icone.className = "profil-icone";
        icone.title = utilisateur.nom;
        icone.innerHTML =
            '<svg viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="2" ' +
            'stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
            '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2" />' +
            '<circle cx="12" cy="7" r="4" /></svg>';
        lienConnexion.closest(".connexion-wrapper").replaceChildren(icone);
    }

    // 2. "Espace pharmacien" / "Espace admin" : mène au tableau de bord si connecté, sinon à la connexion
    const lienEspace = document.getElementById("lien-espace");
    if (lienEspace) {
        const texte = lienEspace.querySelector(".div");
        if (utilisateur.connecte && utilisateur.role === "admin") {
            texte.textContent = "Espace admin";
            lienEspace.href = PAGE_ADMIN;
        } else if (utilisateur.connecte && utilisateur.id_pharmacie) {
            lienEspace.href = PAGE_ESPACE;
        } else if (utilisateur.connecte) {
            lienEspace.href = PAGE_DEVENIR;     // compte sans pharmacie : doit d'abord devenir partenaire
        } else {
            lienEspace.href = "public/login.html?suite=dashboard.html";
        }
    }

    // 3. "Devenir partenaire" : masqué si on est déjà partenaire ou admin
    const lienDevenir = document.getElementById("lien-devenir");
    if (lienDevenir && utilisateur.connecte && (utilisateur.role === "admin" || utilisateur.id_pharmacie)) {
        lienDevenir.style.display = "none";
    }
}

initialiserNav();
