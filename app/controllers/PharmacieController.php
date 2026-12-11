<?php
require_once __DIR__ . '/../models/Pharmacie.php';
require_once __DIR__ . '/../models/Utilisateur.php';

// Gestion des pharmacies et des demandes partenaires : réservé à l'administrateur.
class PharmacieController extends Controller
{
    // GET : q (facultatif), statut (facultatif: active|inactive)
    public function liste()
    {
        $this->requireRole('admin');
        $q = trim($_GET['q'] ?? '');
        $statut = $_GET['statut'] ?? '';
        $modele = new Pharmacie();
        $this->json([
            'data' => $modele->lister($q, $statut),
            'demandes_en_attente' => $modele->compterDemandes(),
        ]);
    }

    // POST : id_pharmacie (vide = création), nom, ville, adresse, telephone, horaires, garde, statut
    public function enregistrer()
    {
        $this->requireRole('admin');
        $this->exigerPost();

        $id       = (int) ($_POST['id_pharmacie'] ?? 0);
        $nom      = trim($_POST['nom'] ?? '');
        $ville    = trim($_POST['ville'] ?? '');
        $adresse  = trim($_POST['adresse'] ?? '');
        $tel      = trim($_POST['telephone'] ?? '');
        $horaires = trim($_POST['horaires'] ?? '');
        $garde    = !empty($_POST['garde']) && $_POST['garde'] !== '0' ? 1 : 0;
        $statut   = ($_POST['statut'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

        if ($nom === '' || $ville === '' || $adresse === '') {
            $this->erreur('Le nom, la ville et l\'adresse sont obligatoires.');
        }
        if (mb_strlen($nom) > 100 || mb_strlen($ville) > 60 || mb_strlen($adresse) > 255
            || mb_strlen($tel) > 20 || mb_strlen($horaires) > 100) {
            $this->erreur('Un des champs est trop long.');
        }
        $tel = $tel === '' ? null : $tel;
        $horaires = $horaires === '' ? null : $horaires;

        $modele = new Pharmacie();
        if ($id > 0) {
            if (!$modele->trouver($id)) {
                $this->erreur('Pharmacie introuvable.', 404);
            }
            $modele->modifier($id, $nom, $ville, $adresse, $tel, $horaires, $garde, $statut);
            $this->json(['ok' => true, 'message' => 'Pharmacie modifiée.']);
        }
        $nouveau = $modele->creer($nom, $ville, $adresse, $tel, $horaires, $garde, $statut);
        $this->json(['ok' => true, 'id_pharmacie' => $nouveau, 'message' => 'Pharmacie ajoutée.'], 201);
    }

    // POST : id_pharmacie, statut (active|inactive)
    public function statut()
    {
        $this->requireRole('admin');
        $this->exigerPost();
        $id = (int) ($_POST['id_pharmacie'] ?? 0);
        $statut = $_POST['statut'] ?? '';
        if ($statut !== 'active' && $statut !== 'inactive') {
            $this->erreur('Statut invalide.');
        }
        $modele = new Pharmacie();
        if (!$modele->trouver($id)) {
            $this->erreur('Pharmacie introuvable.', 404);
        }
        $modele->changerStatut($id, $statut);
        $this->json(['ok' => true]);
    }

    // POST : id_pharmacie
    public function supprimer()
    {
        $this->requireRole('admin');
        $this->exigerPost();
        $id = (int) ($_POST['id_pharmacie'] ?? 0);
        $modele = new Pharmacie();
        if (!$modele->trouver($id)) {
            $this->erreur('Pharmacie introuvable.', 404);
        }
        $modele->supprimer($id);
        $this->json(['ok' => true, 'message' => 'Pharmacie supprimée.']);
    }

    // GET : demandes en attente
    public function demandes()
    {
        $this->requireRole('admin');
        $modele = new Pharmacie();
        $this->json(['data' => $modele->demandes('en_attente')]);
    }

    // POST : id_demande -> crée la pharmacie et le compte pharmacien
    public function accepter()
    {
        $this->requireRole('admin');
        $this->exigerPost();
        $modele = new Pharmacie();
        $d = $modele->trouverDemande((int) ($_POST['id_demande'] ?? 0));
        if (!$d) {
            $this->erreur('Demande introuvable.', 404);
        }
        if ($d['statut'] !== 'en_attente') {
            $this->erreur('Cette demande a déjà été traitée.', 409);
        }
        $utilisateurs = new Utilisateur();
        if ($utilisateurs->trouverParEmail($d['email'])) {
            $this->erreur('Un compte existe déjà avec cet email : refusez la demande ou changez l\'email.', 409);
        }
        $id = $modele->accepterDemande($d);
        $this->json(['ok' => true, 'id_pharmacie' => $id, 'message' => 'Demande acceptée : pharmacie et compte créés.']);
    }

    // POST : id_demande
    public function refuser()
    {
        $this->requireRole('admin');
        $this->exigerPost();
        $modele = new Pharmacie();
        $d = $modele->trouverDemande((int) ($_POST['id_demande'] ?? 0));
        if (!$d) {
            $this->erreur('Demande introuvable.', 404);
        }
        if ($d['statut'] !== 'en_attente') {
            $this->erreur('Cette demande a déjà été traitée.', 409);
        }
        $modele->refuserDemande((int) $d['id_demande']);
        $this->json(['ok' => true, 'message' => 'Demande refusée.']);
    }
}
