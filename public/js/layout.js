// Sidebar commune (même design que le dashboard) pour medicaments / formulaire / stock.
// Remplace <div id="mw-sidebar" data-page="medicaments"></div>. Aucune variable globale.
(function () {
  const ICONES = {
    accueil: '<rect x="3" y="3" width="7" height="9" rx="2"/><rect x="14" y="3" width="7" height="5" rx="2"/><rect x="14" y="12" width="7" height="9" rx="2"/><rect x="3" y="16" width="7" height="5" rx="2"/>',
    medicaments: '<rect x="2" y="9" width="20" height="7" rx="3.5" transform="rotate(-40 12 12.5)"/><path d="M9 7l8 8"/>',
    pharmacies: '<path d="M4 9l1.5-5h13L20 9M4 9h16v11H4zM4 9a3 3 0 0 0 5.3 1.9A3 3 0 0 0 14.7 11 3 3 0 0 0 20 9M10 20v-5h4v5"/>',
    stock: '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
    utilisateurs: '<circle cx="9" cy="8" r="4"/><path d="M2 21c0-4 3-6 7-6s7 2 7 6M16 4a4 4 0 0 1 0 8M19 15c2 .8 3 2.6 3 6"/>',
    profil: '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-6 8-6s8 2 8 6"/>'
  };
  const MENUS = {
    admin: [["dashboard","dashboard.html","Dashboard","accueil"],["medicaments","medicaments.html","Gestion des médicaments","medicaments"],["pharmacies","pharmacies.html","Gestion des pharmacies","pharmacies"],["pharmaciens","pharmaciens.html","Gestion des pharmaciens","utilisateurs"],["stock","stock.html","Gestion de stock","stock"],["profil","profil.html","Mon profil","profil"]],
    pharmacien: [["dashboard","dashboard.html","Dashboard","accueil"],["stock","stock.html","Mon stock","stock"],["profil","profil.html","Mon profil","profil"]]
  };

  const hote0 = document.getElementById("mw-sidebar");
  const active = hote0 ? hote0.dataset.page : "";
  let aside = null, bouton = null;

  function dessiner(role) {
    const items = MENUS[role] || MENUS.pharmacien;
    const html =
      '<a class="mw-brand" href="dashboard.html" aria-label="MOULDWA – Espace de gestion">' +
        '<img src="images/logo.png" alt="Logo MOULDWA">' +
        '<span class="mw-brand-text"><span class="mw-brand-name">MOULDWA</span><span class="mw-brand-tag">Espace de gestion</span></span></a>' +
      '<nav class="mw-menu" aria-label="Navigation principale">' +
      items.map(([cle, href, lib, ico]) =>
        '<a href="' + href + '"' + (cle === active ? ' class="active" aria-current="page"' : '') + '>' +
        '<svg viewBox="0 0 24 24" aria-hidden="true">' + ICONES[ico] + '</svg>' + lib + '</a>').join("") +
      '</nav>' +
      '<button type="button" class="mw-logout"><svg viewBox="0 0 24 24"><path d="M15 17l5-5-5-5M20 12H9M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/></svg>Déconnexion</button>';

    if (!aside) {
      aside = document.createElement("aside");
      aside.className = "mw-sidebar";
      hote0.replaceWith(aside);

      const app = aside.closest(".app") || document.body;
      bouton = document.createElement("button");
      bouton.type = "button";
      bouton.className = "mw-toggle";
      bouton.setAttribute("aria-label", "Afficher / masquer le menu");
      bouton.innerHTML = '<svg viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></svg>';
      document.body.appendChild(bouton);
      if (window.innerWidth <= 900) app.classList.add("mw-collapsed");
      bouton.addEventListener("click", () => app.classList.toggle("mw-collapsed"));

      aside.addEventListener("click", async (e) => {
        if (!e.target.closest(".mw-logout")) return;
        if (!window.confirm("Voulez-vous vraiment vous déconnecter ?")) return;
        try { await fetch("api.php?page=auth&action=logout", { method: "POST", credentials: "same-origin" }); } catch (err) {}
        window.location.href = "login.html";
      });
    }
    aside.innerHTML = html;
  }

  if (!hote0) return;
  dessiner("pharmacien");
  fetch("api.php?page=auth&action=utilisateurConnecte", { credentials: "same-origin" })
    .then(r => r.json())
    .then(u => {
      if (!u || !u.connecte) return;
      if (u.role === "admin") dessiner("admin");
      const nom = document.getElementById("mwNom"), ini = document.getElementById("mwIni");
      if (nom) nom.textContent = u.nom;
      if (ini) ini.textContent = (u.nom || "?").trim().charAt(0).toUpperCase();
    })
    .catch(() => {});
})();
