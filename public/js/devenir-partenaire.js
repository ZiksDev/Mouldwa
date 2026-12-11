// Devenir partenaire. Utilise api.js : appel(), $(), formaterDate().
//  - visiteur                 -> formulaire complet (son compte sera créé à l'acceptation)
//  - connecté sans pharmacie  -> formulaire sans la partie compte, ou état de sa demande
//  - déjà partenaire ou admin -> lien vers l'espace de gestion
(function () {
    const formulaire = $("formulaire");
    const bouton = $("envoyer");

    function afficherEtat(titre, texte, lien, libelle) {
        $("etatTitre").textContent = titre;
        $("etatTexte").textContent = texte;
        $("etatLien").href = lien;
        $("etatLien").textContent = libelle;
        formulaire.hidden = true;
        $("etat").hidden = false;
    }

    function afficherErreur(texte) {
        $("message").textContent = texte;
        $("message").hidden = !texte;
    }

    async function initialiser() {
        const moi = await appel("auth", "utilisateurConnecte");
        const u = moi.data;
        if (!moi.ok || !u.connecte) {
            formulaire.hidden = false;
            return;
        }

        $("lienCompte").textContent = u.nom;
        $("lienCompte").href = "profil.html";

        if (u.role === "admin" || u.id_pharmacie) {
            afficherEtat("Vous êtes déjà partenaire", "Votre compte donne déjà accès à l'espace de gestion.",
                "dashboard.html", "Ouvrir mon espace");
            return;
        }

        $("blocCompte").disabled = true;
        $("blocCompte").hidden = true;
        formulaire.elements.nom_responsable.value = u.nom;

        const r = await appel("demande", "maDemande");
        const d = r.ok ? r.data.demande : null;
        if (d && d.statut === "en_attente") {
            afficherEtat("Votre demande est en attente",
                "La demande pour « " + d.nom_pharmacie + " », envoyée le " + formaterDate(d.date_demande)
                + ", n'a pas encore été traitée. Vous aurez accès à votre espace dès qu'elle sera acceptée.",
                "../index.php", "Retour à l'accueil");
            return;
        }

        $("info").textContent = d && d.statut === "refusee"
            ? "Votre demande pour « " + d.nom_pharmacie + " » a été refusée. Vérifiez les informations avant d'en envoyer une nouvelle."
            : "Votre compte n'est lié à aucune pharmacie. Envoyez cette demande : il y sera lié dès qu'elle sera acceptée.";
        $("info").hidden = false;
        formulaire.hidden = false;
    }

    // Premier champ invalide -> message clair + focus. Renvoie true si tout est bon.
    function verifier() {
        const champs = formulaire.elements;
        for (const c of champs) {
            if (!c.willValidate || c.checkValidity()) continue;
            c.focus();
            afficherErreur(c.validity.valueMissing
                ? "Le champ « " + c.closest("label").firstChild.textContent.trim() + " » est obligatoire."
                : c.dataset.aide || c.validationMessage);
            return false;
        }
        if (!$("blocCompte").disabled && champs.mot_de_passe.value !== champs.confirmation.value) {
            champs.confirmation.focus();
            afficherErreur("Les mots de passe ne correspondent pas.");
            return false;
        }
        return true;
    }

    formulaire.addEventListener("submit", async (e) => {
        e.preventDefault();
        afficherErreur("");
        if (!verifier()) return;

        bouton.disabled = true;
        const r = await appel("demande", "creer", new FormData(formulaire));
        bouton.disabled = false;

        if (!r.ok) {
            afficherErreur(r.data.erreur || "L'envoi a échoué.");
            return;
        }
        afficherEtat("Demande envoyée",
            "L'administrateur va l'étudier. Une fois acceptée, connectez-vous à l'espace pharmacien avec votre email et votre mot de passe.",
            "../index.php", "Retour à l'accueil");
        $("etat").scrollIntoView({ block: "center" });
    });

    initialiser();
})();
