// Gestion des pharmacies (admin) : liste, ajout/modification, statut, suppression, demandes partenaires.
// Utilise api.js : appel(), esc(), $(), notifier(), formaterDate().
(function () {
  let minuteur = null;
  let pharmacies = [];

  const corps = $("tbodyPharmacies");
  const corpsDemandes = $("tbodyDemandes");

  // GET avec paramètres (appel() de api.js n'accepte que page + action)
  async function lire(url) {
    try {
      const res = await fetch(url, { credentials: "same-origin" });
      let data;
      try { data = await res.json(); } catch (_) { data = { erreur: "Réponse invalide du serveur." }; }
      return { ok: res.ok, status: res.status, data };
    } catch (e) {
      return { ok: false, status: 0, data: { erreur: "Impossible de contacter le serveur." } };
    }
  }

  // ---------- Onglets ----------
  document.querySelectorAll(".pm-tab").forEach(b => b.addEventListener("click", () => {
    document.querySelectorAll(".pm-tab").forEach(t => t.classList.toggle("active", t === b));
    const demandes = b.dataset.onglet === "demandes";
    $("ongletPharmacies").hidden = demandes;
    $("ongletDemandes").hidden = !demandes;
  }));

  // ---------- Pharmacies ----------
  async function chargerPharmacies() {
    const q = encodeURIComponent($("recherche").value.trim());
    const s = encodeURIComponent($("fStatut").value);
    const r = await lire("api.php?page=pharmacie&action=liste&q=" + q + "&statut=" + s);
    if (r.status === 401 || r.status === 403) { window.location.href = "login.html"; return; }
    if (!r.ok) { notifier(r.data.erreur || "Erreur de chargement.", true); return; }
    pharmacies = r.data.data || [];
    afficherPharmacies();
    $("sDemandes").textContent = r.data.demandes_en_attente;
    const c = $("tabCount");
    c.textContent = r.data.demandes_en_attente;
    c.hidden = !r.data.demandes_en_attente;
  }

  function afficherPharmacies() {
    if (!pharmacies.length) {
      corps.innerHTML = '<tr><td colspan="7" class="pm-empty">Aucune pharmacie trouvée.</td></tr>';
    } else {
      corps.innerHTML = pharmacies.map(p => `
        <tr>
          <td class="nom">${esc(p.nom)}<small>${esc(p.adresse)}</small></td>
          <td>${esc(p.ville)}</td>
          <td>${esc(p.telephone || "—")}</td>
          <td>${esc(p.pharmacien || "—")}</td>
          <td>${esc(p.nb_produits)}</td>
          <td><span class="pill ${p.statut === "active" ? "on" : "off"}">${p.statut === "active" ? "Active" : "Inactive"}</span>${Number(p.garde) === 1 ? '<span class="pill garde">De garde</span>' : ""}</td>
          <td>
            <button class="act" data-a="modifier" data-id="${p.id_pharmacie}">Modifier</button>
            <button class="act" data-a="statut" data-id="${p.id_pharmacie}">${p.statut === "active" ? "Désactiver" : "Activer"}</button>
            <button class="act danger" data-a="supprimer" data-id="${p.id_pharmacie}">Supprimer</button>
          </td>
        </tr>`).join("");
    }
  }

  // Les statistiques portent sur toutes les pharmacies (sans filtre)
  async function chargerStats() {
    const r = await appel("pharmacie", "liste");
    if (!r.ok) return;
    const tout = r.data.data || [];
    $("sTotal").textContent = tout.length;
    $("sActives").textContent = tout.filter(p => p.statut === "active").length;
    $("sGarde").textContent = tout.filter(p => Number(p.garde) === 1).length;
  }

  corps.addEventListener("click", async (e) => {
    const b = e.target.closest("button[data-a]");
    if (!b) return;
    const id = b.dataset.id;
    const p = pharmacies.find(x => String(x.id_pharmacie) === id);
    if (!p) return;

    if (b.dataset.a === "modifier") ouvrirFormulaire(p);

    if (b.dataset.a === "statut") {
      const nouveau = p.statut === "active" ? "inactive" : "active";
      const r = await appel("pharmacie", "statut", { id_pharmacie: id, statut: nouveau });
      if (!r.ok) return notifier(r.data.erreur || "Échec.", true);
      notifier(nouveau === "active" ? "Pharmacie activée." : "Pharmacie désactivée.");
      rafraichir();
    }

    if (b.dataset.a === "supprimer") {
      if (!window.confirm("Supprimer « " + p.nom + " » ? Son stock sera aussi supprimé.")) return;
      const r = await appel("pharmacie", "supprimer", { id_pharmacie: id });
      if (!r.ok) return notifier(r.data.erreur || "Échec.", true);
      notifier("Pharmacie supprimée.");
      rafraichir();
    }
  });

  // ---------- Formulaire ----------
  function ouvrirFormulaire(p) {
    $("modalTitre").textContent = p ? "Modifier la pharmacie" : "Ajouter une pharmacie";
    $("idPharmacie").value = p ? p.id_pharmacie : "";
    $("fNom").value = p ? p.nom : "";
    $("fVille").value = p ? p.ville : "";
    $("fAdresse").value = p ? p.adresse : "";
    $("fTel").value = p ? (p.telephone || "") : "";
    $("fHoraires").value = p ? (p.horaires || "") : "";
    $("fStatutForm").value = p ? p.statut : "active";
    $("fGarde").checked = p ? Number(p.garde) === 1 : false;
    $("formErreur").hidden = true;
    $("overlay").hidden = false;
    $("fNom").focus();
  }
  function fermerFormulaire() { $("overlay").hidden = true; }

  $("btnAjouter").addEventListener("click", () => ouvrirFormulaire(null));
  $("btnAnnuler").addEventListener("click", fermerFormulaire);
  $("overlay").addEventListener("click", (e) => { if (e.target === $("overlay")) fermerFormulaire(); });
  document.addEventListener("keydown", (e) => { if (e.key === "Escape") fermerFormulaire(); });

  $("formPharmacie").addEventListener("submit", async (e) => {
    e.preventDefault();
    const d = {
      id_pharmacie: $("idPharmacie").value,
      nom: $("fNom").value.trim(),
      ville: $("fVille").value.trim(),
      adresse: $("fAdresse").value.trim(),
      telephone: $("fTel").value.trim(),
      horaires: $("fHoraires").value.trim(),
      statut: $("fStatutForm").value,
      garde: $("fGarde").checked ? "1" : "0"
    };
    if (!d.nom || !d.ville || !d.adresse) {
      $("formErreur").textContent = "Le nom, la ville et l'adresse sont obligatoires.";
      $("formErreur").hidden = false;
      return;
    }
    const r = await appel("pharmacie", "enregistrer", d);
    if (!r.ok) {
      $("formErreur").textContent = r.data.erreur || "Échec de l'enregistrement.";
      $("formErreur").hidden = false;
      return;
    }
    fermerFormulaire();
    notifier(r.data.message || "Enregistré.");
    rafraichir();
  });

  // ---------- Demandes ----------
  async function chargerDemandes() {
    const r = await appel("pharmacie", "demandes");
    if (!r.ok) return;
    const liste = r.data.data || [];
    if (!liste.length) {
      corpsDemandes.innerHTML = '<tr><td colspan="7" class="pm-empty">Aucune demande en attente.</td></tr>';
      return;
    }
    corpsDemandes.innerHTML = liste.map(d => `
      <tr>
        <td class="nom">${esc(d.nom_pharmacie)}<small>${esc(d.adresse)}</small></td>
        <td>${esc(d.ville)}</td>
        <td>${esc(d.nom_responsable)}</td>
        <td>${esc(d.email)}</td>
        <td>${esc(d.telephone || "—")}</td>
        <td>${esc(formaterDate(d.date_demande))}</td>
        <td>
          <button class="act ok" data-a="accepter" data-id="${d.id_demande}">Accepter</button>
          <button class="act danger" data-a="refuser" data-id="${d.id_demande}">Refuser</button>
        </td>
      </tr>`).join("");
  }

  corpsDemandes.addEventListener("click", async (e) => {
    const b = e.target.closest("button[data-a]");
    if (!b) return;
    const accepter = b.dataset.a === "accepter";
    const question = accepter
      ? "Accepter cette demande ? La pharmacie et le compte du pharmacien seront créés."
      : "Refuser cette demande ?";
    if (!window.confirm(question)) return;
    const r = await appel("pharmacie", accepter ? "accepter" : "refuser", { id_demande: b.dataset.id });
    if (!r.ok) return notifier(r.data.erreur || "Échec.", true);
    notifier(r.data.message || "Fait.");
    rafraichir();
  });

  // ---------- Recherche / filtre ----------
  $("recherche").addEventListener("input", () => { clearTimeout(minuteur); minuteur = setTimeout(chargerPharmacies, 250); });
  $("fStatut").addEventListener("change", chargerPharmacies);

  function rafraichir() { chargerPharmacies(); chargerStats(); chargerDemandes(); }
  rafraichir();
})();
