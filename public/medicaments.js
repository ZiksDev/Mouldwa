/* ===== Configuration ===== */
const API_URL = "api/medicaments.php";
const IMG_URL = "uploads/medicaments/";

/* ===== Outils ===== */
const $ = id => document.getElementById(id);
const esc = s => String(s ?? "").replace(/[&<>"']/g, c => ({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c]));
function toast(msg, erreur = false) {
  const t = $("toast"); t.textContent = msg;
  t.style.borderLeftColor = erreur ? "#A93D3D" : "";
  t.classList.add("show"); setTimeout(() => t.classList.remove("show"), 3000);
}
/** Appel API : retourne {succes, message, data}. GET si pas de body, sinon POST. */
async function api(action, { params = {}, body = null } = {}) {
  const qs = new URLSearchParams({ action, ...params }).toString();
  try {
    const r = await fetch(`${API_URL}?${qs}`, body ? { method: "POST", body } : {});
    return await r.json();
  } catch (e) {
    return { succes: false, message: "Serveur injoignable. Vérifiez qu'Apache/MySQL (XAMPP) sont démarrés.", data: null };
  }
}

/* Pages réservées à l'admin (le serveur refuse aussi toute modification par un autre compte) */
fetch("api.php?page=auth&action=utilisateurConnecte")
  .then(r => r.json())
  .then(u => {
    if (u.connecte === false) location.href = "login.html?suite=medicaments.html";
    else if (u.connecte && u.role !== "admin") location.href = "dashboard.html";
  })
  .catch(() => {});

/* ===== PAGE LISTE ===== */
if ($("tbody")) {
  let delId = null, timer;
  const modal = new bootstrap.Modal($("delModal"));

  async function loadStats() {
    const r = await api("liste");
    if (!r.succes) return;
    const all = r.data;
    $("sTotal").textContent = all.length;
    $("sOrd").textContent = all.filter(m => Number(m.ordonnance) === 1).length;
    $("sCat").textContent = new Set(all.map(m => m.categorie)).size;
  }

  async function render() {
    const r = await api("liste", { params: { q: $("search").value.trim(), categorie: $("fCat").value, ordonnance: $("fOrd").value } });
    if (!r.succes) { toast(r.message, true); return; }
    const list = r.data;
    $("tbody").innerHTML = list.map(m => `
      <tr>
        <td><div class="med"><div class="med-img">${m.image ? `<img src="${IMG_URL}${esc(m.image)}" alt="">` : '<i class="bi bi-capsule"></i>'}</div>
          <div><b>${esc(m.nom)}</b><small>${esc(m.substance_active || "—")}</small></div></div></td>
        <td><span class="badge-m b-cat">${esc(m.categorie)}</span></td>
        <td>${esc(m.dosage || "—")}</td><td>${esc(m.forme || "—")}</td><td>${esc(m.laboratoire || "—")}</td>
        <td><b>${Number(m.prix).toFixed(2)} DH</b></td>
        <td><span class="badge-m ${Number(m.ordonnance) === 1 ? "b-oui" : "b-non"}">${Number(m.ordonnance) === 1 ? "Sur ordonnance" : "Libre"}</span></td>
        <td class="text-end text-nowrap">
          <a class="act edit" title="Modifier" href="medicament_form.html?id=${m.id_medicament}"><i class="bi bi-pencil"></i></a>
          <button class="act del" title="Supprimer" onclick="askDel(${m.id_medicament}, '${esc(m.nom).replace(/'/g, "\\'")}')"><i class="bi bi-trash"></i></button></td>
      </tr>`).join("");
    $("empty").classList.toggle("d-none", list.length > 0);
    $("count").textContent = `${list.length} médicament(s) affiché(s)`;
  }

  window.askDel = (id, nom) => { delId = id; $("delName").textContent = nom; modal.show(); };
  $("confirmDel").onclick = async () => {
    const r = await api("supprimer", { params: { id: delId }, body: new FormData() });
    modal.hide();
    toast(r.message, !r.succes);
    if (r.succes) { render(); loadStats(); }
  };
  $("search").addEventListener("input", () => { clearTimeout(timer); timer = setTimeout(render, 300); });
  ["fCat", "fOrd"].forEach(i => $(i).addEventListener("change", render));
  $("reset").onclick = () => { $("search").value = ""; $("fCat").value = ""; $("fOrd").value = ""; render(); };
  render(); loadStats();
}

/* ===== PAGE FORMULAIRE (ajout + modification) ===== */
const form = $("medicineForm");
if (form) {
  const id = Number(new URLSearchParams(location.search).get("id")) || null;
  const fields = ["nom", "substance_active", "categorie", "dosage", "forme", "laboratoire", "prix", "ordonnance", "description"];
  let fichier = null, imageActuelle = "";

  function showImg(src) {
    $("preview").innerHTML = src
      ? `<img src="${src}" alt=""><br><small>Cliquez pour changer l'image</small>`
      : `<i class="bi bi-cloud-arrow-up"></i><br><strong>Glissez-déposez ou cliquez pour télécharger</strong><br><small class="text-muted">Formats acceptés : JPG, PNG, GIF (2 Mo max)</small>`;
  }
  function choisir(f) {
    if (!f || !f.type.startsWith("image/")) return;
    if (f.size > 2 * 1024 * 1024) { toast("Image trop lourde (2 Mo maximum)", true); return; }
    fichier = f; const r = new FileReader(); r.onload = e => showImg(e.target.result); r.readAsDataURL(f);
  }
  function erreursChamps(err) {      // affiche les erreurs de validation renvoyées par le PHP
    Object.entries(err || {}).forEach(([k, msg]) => {
      const el = $(k); if (!el) return;
      el.classList.add("is-invalid");
      const fb = el.parentElement.querySelector(".invalid-feedback"); if (fb) fb.textContent = msg;
    });
  }

  (async () => {
    if (!id) { showImg(""); return; }
    const r = await api("get", { params: { id } });
    if (!r.succes) { toast(r.message, true); showImg(""); return; }
    const m = r.data;
    fields.forEach(f => $(f).value = m[f] ?? "");
    $("ordonnance").value = String(Number(m.ordonnance));
    imageActuelle = m.image || "";
    showImg(imageActuelle ? IMG_URL + imageActuelle : "");
    $("pageTitle").textContent = "Modifier un médicament";
    $("pageDesc").textContent = "Mettez à jour les informations du médicament.";
    $("crumb").textContent = "Modifier un médicament";
    $("saveLabel").textContent = "Enregistrer les modifications";
  })();

  const up = $("uploadArea");
  up.onclick = () => $("fileInput").click();
  $("fileInput").onchange = e => choisir(e.target.files[0]);
  up.ondragover = e => { e.preventDefault(); up.classList.add("drag"); };
  up.ondragleave = () => up.classList.remove("drag");
  up.ondrop = e => { e.preventDefault(); up.classList.remove("drag"); choisir(e.dataTransfer.files[0]); };
  form.addEventListener("reset", () => setTimeout(() => { fichier = null; showImg(imageActuelle ? IMG_URL + imageActuelle : ""); form.classList.remove("was-validated"); }, 0));

  form.addEventListener("submit", async e => {
    e.preventDefault();
    form.querySelectorAll(".is-invalid").forEach(el => el.classList.remove("is-invalid"));
    if (!form.checkValidity()) { form.classList.add("was-validated"); return; }

    const fd = new FormData();
    fields.forEach(f => fd.append(f, $(f).value.trim()));
    if (fichier) fd.append("image", fichier);

    const btn = form.querySelector('button[type="submit"]'); btn.disabled = true;
    const r = await api(id ? "modifier" : "ajouter", { params: id ? { id } : {}, body: fd });
    btn.disabled = false;

    if (!r.succes) { erreursChamps(r.data); toast(r.message, true); return; }
    toast(r.message);
    setTimeout(() => location.href = "medicaments.html", 1200);
  });
}