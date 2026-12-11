const ICONES = {
  accueil: '<rect x="3" y="3" width="7" height="9" rx="2"/><rect x="14" y="3" width="7" height="5" rx="2"/><rect x="14" y="12" width="7" height="9" rx="2"/><rect x="3" y="16" width="7" height="5" rx="2"/>',

  medicaments: '<rect x="2" y="9" width="20" height="7" rx="3.5" transform="rotate(-40 12 12.5)"/><path d="M9 7l8 8"/>',

  pharmacies: '<path d="M4 9l1.5-5h13L20 9M4 9h16v11H4zM4 9a3 3 0 0 0 5.3 1.9A3 3 0 0 0 14.7 11 3 3 0 0 0 20 9M10 20v-5h4v5"/>',

  stock: '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',

  utilisateurs: '<circle cx="9" cy="8" r="4"/><path d="M2 21c0-4 3-6 7-6s7 2 7 6M16 4a4 4 0 0 1 0 8M19 15c2 .8 3 2.6 3 6"/>',

  profil: '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-6 8-6s8 2 8 6"/>'
};

const MENUS = {
  admin: [
    ["dashboard", "dashboard.html", "Dashboard", "accueil"],
    ["medicaments", "medicaments.html", "Gestion des médicaments", "medicaments"],
    ["pharmacies", "pharmacies.html", "Gestion des pharmacies", "pharmacies"],
    ["pharmaciens", "pharmaciens.html", "Gestion des pharmaciens", "utilisateurs"],
    ["stock", "stock.html", "Gestion de stock", "stock"],
    ["profil", "profil.html", "Mon profil", "profil"]
  ],

  pharmacien: [
    ["dashboard", "dashboard.html", "Dashboard", "accueil"],
    ["stock", "stock.html", "Mon stock", "stock"],
    ["profil", "profil.html", "Mon profil", "profil"]
  ]
};

// Construction du menu selon le rôle et la page active.
function construireMenu(role, pageActive) {
  const items = MENUS[role] || MENUS.pharmacien;

  $("menu").innerHTML = items.map(([cle, href, libelle, ico]) => {
    const actif = cle === pageActive
      ? ' class="active" aria-current="page"'
      : "";

    return `
      <a href="${href}"${actif}>
        <svg viewBox="0 0 24 24" aria-hidden="true">
          ${ICONES[ico]}
        </svg>
        ${libelle}
      </a>
    `;
  }).join("");
}

// Initialisation de la barre latérale et de la déconnexion.
function initialiserBarre() {
  const app = $("app");
  const boutonMenu = $("toggleMenu");
  const boutonLogout = $("logout");

  if (window.innerWidth <= 900) {
    app.classList.add("collapsed");
  }

  boutonMenu.addEventListener("click", () => {
    app.classList.toggle("collapsed");
  });

  boutonLogout.addEventListener("click", async () => {
    const confirmation = window.confirm(
      "Voulez-vous vraiment vous déconnecter ?"
    );

    if (!confirmation) return;

    const resultat = await appel("auth", "logout", {});

    if (resultat.ok) {
      window.location.href = "login.html";
    } else {
      notifier(
        resultat.data.erreur || "La déconnexion a échoué.",
        true
      );
    }
  });
}
