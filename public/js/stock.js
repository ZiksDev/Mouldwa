// Gestion du stock. Pharmacien : sa pharmacie. Admin : la pharmacie choisie dans la liste.
// Utilise api.js : appel(), esc(), $(), nomProduit(), formaterJour(), notifier().
(function () {
  const corps = $("tbody");
  const formulaire = $("formulaire");
  const champs = formulaire.elements;
  const PILULES = { "Disponible": "on", "Stock faible": "garde", "Rupture": "off", "Expiré": "off" };

  // Les 4 formulaires possibles : textes, champs affichés et action envoyée à l'API
  const FORMULAIRES = {
    nouveau:  { action: "ajouter",  titre: "Ajouter au stock", quantite: "Quantité à ajouter *", bouton: "Ajouter",     champs: ["medicament", "quantite", "seuil", "date"] },
    ajouter:  { action: "ajouter",  titre: "Ajouter : ",       quantite: "Quantité à ajouter *", bouton: "Ajouter",     champs: ["quantite", "date"] },
    retirer:  { action: "retirer",  titre: "Retirer : ",       quantite: "Quantité à retirer *", bouton: "Retirer",     champs: ["quantite"] },
    modifier: { action: "modifier", titre: "Modifier : ",      quantite: "Quantité en stock *",  bouton: "Enregistrer", champs: ["quantite", "seuil", "date"] }
  };

  let stock = [];
  let action = "";          // action envoyée par le formulaire ouvert
  let ligne = null;         // ligne de stock concernée (null = nouveau médicament)
  let idPharmacie = "";     // rempli seulement pour l'admin
  let minuteur = null;
  let numeroRequete = 0;

  // "Doliprane 1000 mg (Comprimé)"
  function nomComplet(m) {
    return m.forme ? nomProduit(m) + " (" + m.forme + ")" : nomProduit(m);
  }

  // Appel à l'API stock pour la pharmacie choisie (le serveur l'ignore pour un pharmacien)
  function api(nomAction, donnees = null, params = {}) {
    return appel("stock", nomAction, donnees, { ...params, id_pharmacie: idPharmacie });
  }

  function ligneMessage(texte) {
    corps.innerHTML = `<tr><td colspan="6" class="pm-empty">${esc(texte)}</td></tr>`;
  }

  // ---------- Liste ----------
  async function charger() {
    const numero = ++numeroRequete;
    const r = await api("liste", null, { q: $("recherche").value.trim(), statut: $("fStatut").value });
    if (numero !== numeroRequete) return;   // une recherche plus récente est en cours
    if (r.status === 401) { window.location.href = "login.html?suite=stock.html"; return; }
    if (!r.ok) return ligneMessage(r.data.erreur || "Erreur de chargement.");

    stock = r.data.stock;
    $("sDispo").textContent = r.data.stats["Disponible"];
    $("sFaible").textContent = r.data.stats["Stock faible"];
    $("sRupture").textContent = r.data.stats["Rupture"];
    $("sExpire").textContent = r.data.stats["Expiré"];

    if (!stock.length) {
      const filtre = $("recherche").value || $("fStatut").value;
      ligneMessage(filtre
        ? "Aucun médicament ne correspond à cette recherche."
        : "Le stock est vide. Cliquez sur « Ajouter au stock » pour commencer.");
      return;
    }
    corps.innerHTML = stock.map(l => `
      <tr>
        <td class="nom">${esc(nomProduit(l))}<small>${esc(l.forme || "")}</small></td>
        <td><b>${l.quantite}</b></td>
        <td>${l.seuil_alerte}</td>
        <td>${formaterJour(l.date_expiration)}</td>
        <td><span class="pill ${PILULES[l.statut]}">${esc(l.statut)}</span></td>
        <td>
          <button type="button" class="act ok" data-a="ajouter" data-id="${l.id_stock}">Ajouter</button>
          <button type="button" class="act" data-a="retirer" data-id="${l.id_stock}" ${l.quantite > 0 ? "" : "disabled"}>Retirer</button>
          <button type="button" class="act" data-a="modifier" data-id="${l.id_stock}">Modifier</button>
          <button type="button" class="act danger" data-a="supprimer" data-id="${l.id_stock}">Supprimer</button>
        </td>
      </tr>`).join("");
  }

  // ---------- Formulaire ----------
  // type : une clé de FORMULAIRES ; l : la ligne de stock (null pour "nouveau")
  function ouvrir(type, l) {
    const f = FORMULAIRES[type];
    action = f.action;
    ligne = l;

    formulaire.reset();
    $("formErreur").hidden = true;
    $("aide").hidden = true;
    $("modalTitre").textContent = l ? f.titre + nomComplet(l) : f.titre;
    $("labelQuantite").textContent = f.quantite;
    $("btnValider").textContent = f.bouton;
    formulaire.querySelectorAll("[data-champ]").forEach(champ => {
      champ.hidden = !f.champs.includes(champ.dataset.champ);
    });

    if (type === "nouveau") {
      champs.seuil_alerte.value = 5;
    }
    if (type === "modifier") {
      champs.quantite.value = l.quantite;
      champs.seuil_alerte.value = l.seuil_alerte;
      champs.date_expiration.value = l.date_expiration || "";
    }
    if (type === "retirer") {
      afficherAide(l.quantite + " unité(s) en stock actuellement.");
    }
    if (type === "ajouter") {
      afficherAide(l.quantite + " unité(s) en stock actuellement. Laissez la date vide pour garder celle enregistrée.");
    }

    $("overlay").hidden = false;
    if (type === "nouveau") champs.id_medicament.focus();
    else champs.quantite.focus();
  }

  function afficherAide(texte) {
    $("aide").textContent = texte;
    $("aide").hidden = false;
  }

  function fermer() { $("overlay").hidden = true; }

  function erreur(texte) {
    $("formErreur").textContent = texte;
    $("formErreur").hidden = false;
  }

  formulaire.addEventListener("submit", async (e) => {
    e.preventDefault();
    if (!ligne && !champs.id_medicament.value) return erreur("Choisissez un médicament.");

    $("btnValider").disabled = true;
    const r = await api(action, {
      id_stock: ligne ? ligne.id_stock : "",
      id_medicament: ligne ? ligne.id_medicament : champs.id_medicament.value,
      quantite: champs.quantite.value,
      seuil_alerte: champs.seuil_alerte.value,
      date_expiration: champs.date_expiration.value
    });
    $("btnValider").disabled = false;
    if (!r.ok) return erreur(r.data.erreur || "Échec de l'enregistrement.");
    fermer();
    notifier(r.data.message);
    charger();
  });

  async function supprimer(l) {
    let question = "Supprimer " + nomComplet(l) + " du stock ?";
    if (l.quantite > 0) question += " Les " + l.quantite + " unité(s) restantes seront retirées.";
    if (!window.confirm(question)) return;
    const r = await api("supprimer", { id_stock: l.id_stock, forcer: "1" });
    if (!r.ok) return notifier(r.data.erreur || "Échec.", true);
    notifier(r.data.message);
    charger();
  }

  // ---------- Événements ----------
  corps.addEventListener("click", (e) => {
    const b = e.target.closest("button[data-a]");
    if (!b) return;
    const l = stock.find(x => String(x.id_stock) === b.dataset.id);
    if (b.dataset.a === "supprimer") supprimer(l);
    else ouvrir(b.dataset.a, l);
  });
  $("btnAjouter").addEventListener("click", () => ouvrir("nouveau", null));
  $("btnAnnuler").addEventListener("click", fermer);
  $("overlay").addEventListener("click", (e) => { if (e.target === $("overlay")) fermer(); });
  document.addEventListener("keydown", (e) => { if (e.key === "Escape") fermer(); });
  $("recherche").addEventListener("input", () => { clearTimeout(minuteur); minuteur = setTimeout(charger, 250); });
  $("fStatut").addEventListener("change", charger);
  $("fPharmacie").addEventListener("change", () => { idPharmacie = $("fPharmacie").value; charger(); });

  // ---------- Démarrage ----------
  (async function () {
    const moi = await appel("auth", "utilisateurConnecte");
    if (!moi.ok) return ligneMessage(moi.data.erreur || "Erreur de chargement.");
    if (!moi.data.connecte) { window.location.href = "login.html?suite=stock.html"; return; }

    if (moi.data.role === "admin") {
      const r = await appel("pharmacie", "liste");
      if (!r.ok) return ligneMessage(r.data.erreur || "Erreur de chargement.");
      if (!r.data.data.length) return ligneMessage("Aucune pharmacie enregistrée.");
      $("fPharmacie").innerHTML = r.data.data.map(p =>
        `<option value="${p.id_pharmacie}">${esc(p.nom + " – " + p.ville)}</option>`).join("");
      $("choixPharmacie").hidden = false;
      idPharmacie = $("fPharmacie").value;
    } else if (!moi.data.id_pharmacie) {
      window.location.href = "devenir-partenaire.html";
      return;
    }

    const r = await api("medicaments");
    if (r.ok) {
      champs.id_medicament.innerHTML = '<option value="">Choisir dans le catalogue…</option>'
        + r.data.medicaments.map(m => `<option value="${m.id_medicament}">${esc(nomComplet(m))}</option>`).join("");
      $("btnAjouter").disabled = false;
    }
    charger();
  })();
})();
