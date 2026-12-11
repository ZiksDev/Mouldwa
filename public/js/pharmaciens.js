// Gestion des pharmaciens (admin) : comptes, lien avec une pharmacie, mot de passe, suppression.
// Utilise api.js : appel(), esc(), $(), notifier(), formaterDate().
(function () {
  const corps = $("tbody");
  const formulaire = $("formulaire");
  const champs = formulaire.elements;
  let pharmaciens = [];
  let minuteur = null;
  let numeroRequete = 0;

  async function charger() {
    const numero = ++numeroRequete;
    const r = await appel("pharmacien", "liste", null, { q: $("recherche").value.trim(), lien: $("fLien").value });
    if (numero !== numeroRequete) return;   // une recherche plus récente est en cours
    if (r.status === 401) { window.location.href = "login.html?suite=pharmaciens.html"; return; }
    if (r.status === 403) { window.location.href = "dashboard.html"; return; }
    if (!r.ok) { notifier(r.data.erreur || "Erreur de chargement.", true); return; }
    pharmaciens = r.data.data;
    corps.innerHTML = pharmaciens.length ? pharmaciens.map(p => `
      <tr>
        <td class="nom">${esc(p.nom)}<small>${esc(p.email)}</small></td>
        <td>${p.pharmacie ? esc(p.pharmacie + " – " + p.ville) : '<span class="pill off">Sans pharmacie</span>'}</td>
        <td>${esc(formaterDate(p.date_creation))}</td>
        <td>
          <button type="button" class="act" data-a="modifier" data-id="${p.id_utilisateur}">Modifier</button>
          <button type="button" class="act danger" data-a="supprimer" data-id="${p.id_utilisateur}">Supprimer</button>
        </td>
      </tr>`).join("") : '<tr><td colspan="4" class="pm-empty">Aucun pharmacien trouvé.</td></tr>';
  }

  // Les statistiques portent sur tous les comptes (sans filtre)
  async function chargerStats() {
    const r = await appel("pharmacien", "liste");
    if (!r.ok) return;
    const lies = r.data.data.filter(p => p.id_pharmacie !== null).length;
    $("sTotal").textContent = r.data.data.length;
    $("sLies").textContent = lies;
    $("sLibres").textContent = r.data.data.length - lies;
  }

  // La liste des pharmacies est relue à chaque ouverture : elle a pu changer
  async function ouvrir(p) {
    const r = await appel("pharmacie", "liste");
    if (!r.ok) return notifier(r.data.erreur || "Erreur de chargement.", true);
    champs.id_pharmacie.innerHTML = '<option value="">Aucune pharmacie</option>' + r.data.data.map(x =>
      `<option value="${x.id_pharmacie}">${esc(x.nom + " – " + x.ville)}${x.pharmacien ? " (" + esc(x.pharmacien) + ")" : ""}</option>`).join("");

    formulaire.reset();
    $("modalTitre").textContent = p ? "Modifier le pharmacien" : "Ajouter un pharmacien";
    $("labelMdp").textContent = p ? "Nouveau mot de passe (vide = inchangé)" : "Mot de passe *";
    champs.id_utilisateur.value = p ? p.id_utilisateur : "";
    champs.nom.value = p ? p.nom : "";
    champs.email.value = p ? p.email : "";
    champs.id_pharmacie.value = p && p.id_pharmacie ? p.id_pharmacie : "";
    $("formErreur").hidden = true;
    $("overlay").hidden = false;
    champs.nom.focus();
  }
  function fermer() { $("overlay").hidden = true; }

  corps.addEventListener("click", async (e) => {
    const b = e.target.closest("button[data-a]");
    if (!b) return;
    const p = pharmaciens.find(x => String(x.id_utilisateur) === b.dataset.id);
    if (b.dataset.a === "modifier") return ouvrir(p);
    if (!window.confirm("Supprimer définitivement le compte de " + p.nom + " ? Sa pharmacie et son stock sont conservés.")) return;
    const r = await appel("pharmacien", "supprimer", { id_utilisateur: p.id_utilisateur });
    if (!r.ok) return notifier(r.data.erreur || "Échec.", true);
    notifier(r.data.message);
    rafraichir();
  });

  formulaire.addEventListener("submit", async (e) => {
    e.preventDefault();
    const r = await appel("pharmacien", "enregistrer", new FormData(formulaire));
    if (!r.ok) {
      $("formErreur").textContent = r.data.erreur || "Échec de l'enregistrement.";
      $("formErreur").hidden = false;
      return;
    }
    fermer();
    notifier(r.data.message);
    rafraichir();
  });

  $("btnAjouter").addEventListener("click", () => ouvrir(null));
  $("btnAnnuler").addEventListener("click", fermer);
  $("overlay").addEventListener("click", (e) => { if (e.target === $("overlay")) fermer(); });
  document.addEventListener("keydown", (e) => { if (e.key === "Escape") fermer(); });
  $("recherche").addEventListener("input", () => { clearTimeout(minuteur); minuteur = setTimeout(charger, 250); });
  $("fLien").addEventListener("change", charger);

  function rafraichir() { charger(); chargerStats(); }
  rafraichir();
})();
