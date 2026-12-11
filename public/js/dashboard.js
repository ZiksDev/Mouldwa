
/* =====================================================
   MOULDWA - Dashboard
   Compatible avec DashboardController.php
===================================================== */

const COULEURS = ["blue", "green", "orange", "purple"];

const ICONES_CARTES = {
    medicaments: ICONES.medicaments,
    quantites: ICONES.stock,
    alertes: '<path d="M12 3L2 20h20zM12 10v5M12 18h.01"/>',
    expirations: '<rect x="3" y="5" width="18" height="16" rx="3"/><path d="M8 3v4M16 3v4M3 10h18"/>'
};

function afficherBandeau(message, erreur = false) {
    const b = $("banner");
    b.textContent = message;
    b.hidden = false;
    b.classList.toggle("error", erreur);
}

function dessinerCartes(cartes) {
    $("stats").innerHTML = cartes.map((c, i) => `
        <div class="stat ${COULEURS[i % 4]}">
            <div class="ico">
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    ${ICONES_CARTES[c.cle] || ""}
                </svg>
            </div>
            <div class="txt">
                <div class="num" data-cible="${Number(c.valeur) || 0}">0</div>
                <div class="lbl">${esc(c.libelle)}</div>
            </div>
        </div>
    `).join("");

    document.querySelectorAll(".num").forEach(el => {
        const cible = Number(el.dataset.cible);
        const debut = performance.now();

        function animation(now) {
            const progression = Math.min((now - debut) / 900, 1);
            el.textContent = Math.round(cible * progression);

            if (progression < 1) {
                requestAnimationFrame(animation);
            }
        }

        requestAnimationFrame(animation);
    });
}

/* Donut : état général des médicaments */
function dessinerAnneau(stats) {
    const total = Number(stats.nb_stocks ?? stats.nb_medicaments) || 0;
    const faible = Number(stats.stock_faible) || 0;
    const rupture = Number(stats.stock_epuise) || 0;

    const disponibles = Math.max(0, total - faible - rupture);

    const pctDisponibles = total ? disponibles / total * 100 : 0;
    const pctFaible = total ? faible / total * 100 : 0;
    const pctRupture = total ? rupture / total * 100 : 0;

    const donut = $("donut");

    donut.style.background = `
        conic-gradient(
            var(--green) 0% ${pctDisponibles}%,
            var(--blue) ${pctDisponibles}% ${pctDisponibles + pctFaible}%,
            var(--orange) ${pctDisponibles + pctFaible}% ${pctDisponibles + pctFaible + pctRupture}%,
            #dde7ee 0%
        )
    `;

    $("donutValue").textContent = Math.round(pctDisponibles) + "%";

    $("legend").innerHTML = `
        <li>
            <i style="background:var(--green)"></i>
            Disponibles (${disponibles})
        </li>
        <li>
            <i style="background:var(--blue)"></i>
            Stock faible (${faible})
        </li>
        <li>
            <i style="background:var(--orange)"></i>
            En rupture (${rupture})
        </li>
    `;
}

/* Remplit un tableau : produit, pharmacie, quantité + une dernière colonne.
   derniereColonne est une fonction qui reçoit la ligne et renvoie le contenu de la cellule. */
function remplirTableau(id, reponse, derniereColonne, messageVide) {
    if (!reponse.ok) messageVide = "Chargement impossible.";
    const lignes = reponse.ok ? reponse.data.data : [];

    if (lignes.length === 0) {
        $(id).innerHTML = `<tr><td colspan="4">${esc(messageVide)}</td></tr>`;
        return;
    }
    $(id).innerHTML = lignes.map(l => `
        <tr>
            <td>${esc(nomProduit(l))}</td>
            <td class="col-ph">${esc(l.pharmacie)}</td>
            <td class="qty ${Number(l.quantite) === 0 ? "zero" : ""}">${Number(l.quantite)}</td>
            <td>${derniereColonne(l)}</td>
        </tr>
    `).join("");
}

function afficherExpiration(l) {
    const date = esc(formaterJour(l.date_expiration));
    if (Number(l.jours) < 0) return `<span class="expire">Expiré le ${date}</span>`;
    return date;
}

/* Informations de la pharmacie du pharmacien */
function afficherPharmacie(p) {
    $("phNom").textContent = p.nom;
    $("phAdresse").textContent = p.adresse + ", " + p.ville;
    $("phTel").textContent = p.telephone || "Non renseigné";
    $("phHoraires").textContent = p.horaires || "Non renseignés";
    $("phGarde").textContent = Number(p.garde) === 1 ? "Oui" : "Non";
    $("pharmacie").hidden = false;
    if (p.statut !== "active") {
        afficherBandeau("Votre pharmacie est désactivée : les patients ne la voient pas. Contactez l'administrateur.", true);
    }
}

/* Chargement du Dashboard */
(async function initialiserDashboard() {
    initialiserBarre();

    const moi = await appel("auth", "utilisateurConnecte");
    if (!moi.ok) {
        $("sous").textContent = "";
        afficherBandeau(moi.data.erreur || "Impossible de vérifier votre session.", true);
        return;
    }
    if (!moi.data.connecte) {
        window.location.href = "login.html?suite=dashboard.html";
        return;
    }
    const admin = moi.data.role === "admin";
    if (!admin && !moi.data.id_pharmacie) {
        window.location.href = "devenir-partenaire.html";
        return;
    }

    construireMenu(moi.data.role, "dashboard");
    document.body.classList.toggle("une-pharmacie", !admin);   // masque la colonne "Pharmacie"
    $("salut").textContent = "Bonjour, " + moi.data.nom;
    $("topNom").textContent = moi.data.nom;
    $("sous").textContent = admin
        ? "L'état du stock de toutes les pharmacies."
        : "L'état du stock de votre pharmacie.";

    const [rStats, rAlertes, rExpirations, rDernieres, rPharmacie] = await Promise.all([
        appel("dashboard", "statistiques"),
        appel("dashboard", "alertes"),
        appel("dashboard", "expirations"),
        appel("dashboard", "dernieresMisesAJour"),
        appel("dashboard", "pharmacie")
    ]);

    if (!rStats.ok) {
        afficherBandeau(rStats.data.erreur || "Impossible de charger les statistiques.", true);
        return;
    }
    if (rPharmacie.ok && rPharmacie.data.data) afficherPharmacie(rPharmacie.data.data);

    const stats = rStats.data.data;
    const nbAlertes = rAlertes.ok ? rAlertes.data.data.length : 0;
    const nbExpirations = rExpirations.ok ? rExpirations.data.data.length : 0;
    dessinerCartes([
        { cle: "medicaments", libelle: "Médicaments référencés", valeur: stats.nb_medicaments },
        { cle: "quantites", libelle: "Unités en stock", valeur: stats.total_quantites },
        { cle: "alertes", libelle: "Stocks en alerte", valeur: nbAlertes },
        { cle: "expirations", libelle: "Expirés ou bientôt", valeur: nbExpirations }
    ]);
    dessinerAnneau(stats);

    remplirTableau("tbodyAlertes", rAlertes, l => Number(l.seuil_alerte), "Aucun médicament sous son seuil d'alerte.");
    remplirTableau("tbodyExpirations", rExpirations, afficherExpiration, "Aucune expiration dans les 90 jours.");
    remplirTableau("tbody", rDernieres, l => esc(formaterDate(l.date_maj)), "Aucune mise à jour pour le moment.");

    $("notifCount").textContent = nbAlertes;
    $("notifCount").hidden = nbAlertes === 0;
})();

/* Recherche rapide des médicaments en stock */
$("searchForm").addEventListener("submit", async (e) => {
    e.preventDefault();

    const q = $("q").value.trim();

    if (!q) {
        $("result").textContent = "Saisissez le nom d'un médicament.";
        return;
    }

    $("result").textContent = "Recherche en cours…";

    const reponse = await appel("dashboard", "rechercheRapide", { q });

    if (!reponse.ok) {
        $("result").textContent =
            reponse.data.erreur || "La recherche a échoué.";
        return;
    }

    const resultats = reponse.data.data || [];

    if (resultats.length === 0) {
        $("result").textContent = "Aucun médicament correspondant.";
        return;
    }

    $("result").innerHTML = resultats.map(m => {
        const statut = Number(m.quantite) === 0
            ? "En rupture"
            : Number(m.quantite) <= Number(m.seuil_alerte)
                ? "Stock faible"
                : "Disponible";

        return `${esc(nomProduit(m))} — ${esc(m.pharmacie)} : `
            + `${Number(m.quantite)} en stock · ${statut}`;
    }).join("<br>");
});

/* La cloche mène aux médicaments à réapprovisionner */
$("cloche").addEventListener("click", () => $("alertes").scrollIntoView({ behavior: "smooth" }));
