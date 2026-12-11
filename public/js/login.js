// Page de connexion : envoie le formulaire à api.php?page=auth&action=login
const formulaire = document.querySelector("form");

function afficher(texte) {
    const zone = document.getElementById("message");
    if (zone) zone.textContent = texte;
    else alert(texte);
}

formulaire.addEventListener("submit", async (e) => {
    e.preventDefault();
    try {
        const reponse = await fetch("api.php?page=auth&action=login", {
            method: "POST",
            body: new FormData(formulaire),
        });
        const data = await reponse.json();
        if (reponse.ok) {
            // ?suite=page.html : retour là où la personne voulait aller (seulement une page du dossier public)
            const suite = new URLSearchParams(window.location.search).get("suite");
            const ok = suite && /^[a-zA-Z0-9_-]+\.html$/.test(suite);
            window.location.href = ok ? suite : "../index.php";
        } else {
            afficher(data.erreur);
        }
    } catch (err) {
        afficher("Impossible de contacter le serveur.");
    }
});
