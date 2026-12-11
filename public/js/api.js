
const API_BASE = "api.php";

// À adapter si ta page de connexion porte un autre nom.
//const PAGE_LOGIN = null;



/**
 * Appel générique aux contrôleurs PHP.
 *
 * Exemple GET :
 * appel("dashboard", "statistiques")
 *
 * Exemple POST :
 * appel("profil", "modifier", { nom: "...", email: "..." })
 *
 * Exemple GET avec paramètres :
 * appel("stock", "liste", null, { q: "doli" })
 */
async function appel(controleur, action, donnees = null, params = {}) {
    const options = {
        method: donnees === null ? "GET" : "POST",
        credentials: "same-origin",
        headers: {}
    };

    if (donnees !== null) {
        options.headers["Content-Type"] =
            "application/x-www-form-urlencoded;charset=UTF-8";

        options.body = new URLSearchParams(donnees);
    }

    try {
        const res = await fetch(
            `${API_BASE}?${new URLSearchParams({ page: controleur, action, ...params })}`,
            options
        );

        let data;

        try {
            data = await res.json();
        } catch (_) {
            data = { erreur: "Réponse invalide du serveur." };
        }

        return {
            ok: res.ok,
            status: res.status,
            data
        };

    } catch (error) {
        return {
            ok: false,
            status: 0,
            data: { erreur: "Impossible de contacter le serveur." }
        };
    }
}

/* Échapper les textes avant insertion dans innerHTML */
const esc = (s) => String(s ?? "").replace(/[&<>"']/g, (c) => ({
    "&": "&amp;",
    "<": "&lt;",
    ">": "&gt;",
    '"': "&quot;",
    "'": "&#39;"
}[c]));

/* Raccourci pour récupérer un élément HTML */
const $ = (id) => document.getElementById(id);

/* Générer les initiales d'un utilisateur */
const initiales = (nom) => {
    return String(nom ?? "")
        .trim()
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map(m => m[0])
        .join("")
        .toUpperCase();
};

/* Nom du médicament avec dosage */
const nomProduit = (p) => {
    const nom = p.medicament || p.produit || p.nom || "Médicament";
    return p.dosage ? `${nom} ${p.dosage}` : nom;
};

/* Formatage d'une date */
function formaterDate(date) {
    if (!date) return "—";

    const d = new Date(String(date).replace(" ", "T"));

    if (Number.isNaN(d.getTime())) return String(date);

    return d.toLocaleString("fr-FR", {
        dateStyle: "short",
        timeStyle: "short"
    });
}

/* "2028-06-30" -> "30/06/2028" */
function formaterJour(date) {
    if (!date) return "—";
    return date.split("-").reverse().join("/");
}

/* Notification temporaire */
function notifier(msg, erreur = false) {
    const t = $("toast");

    if (!t) {
        console.log(msg);
        return;
    }

    t.textContent = msg;
    t.classList.toggle("error", erreur);
    t.classList.add("show");

    clearTimeout(notifier.timer);

    notifier.timer = setTimeout(() => {
        t.classList.remove("show");
    }, 2800);
}
