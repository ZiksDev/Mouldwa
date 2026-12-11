<?php
require_once __DIR__ . '/../models/Pharmacien.php';
require_once __DIR__ . '/../models/Pharmacie.php';
require_once __DIR__ . '/../models/Utilisateur.php';

// Gestion des comptes pharmaciens : réservé à l'administrateur.
// Le modèle ne touche que les comptes de rôle "pharmacien" : un admin ne peut pas être modifié ici.
class PharmacienController extends Controller
{
    // GET : q (facultatif), lien (facultatif : lie|libre)
    public function liste()
    {
        $this->requireRole('admin');
        $modele = new Pharmacien();
        $this->json(['data' => $modele->lister(trim($_GET['q'] ?? ''), $_GET['lien'] ?? '')]);
    }

    // POST : id_utilisateur (vide = création), nom, email, id_pharmacie (vide = aucune),
    //        mot_de_passe (obligatoire à la création, vide = inchangé en modification)
    public function enregistrer()
    {
        $this->requireRole('admin');
        $this->exigerPost();

        $id          = (int) ($_POST['id_utilisateur'] ?? 0);
        $nom         = trim($_POST['nom'] ?? '');
        $email       = trim($_POST['email'] ?? '');
        $mdp         = $_POST['mot_de_passe'] ?? '';
        $idPharmacie = (int) ($_POST['id_pharmacie'] ?? 0) ?: null;

        if ($nom === '' || $email === '') {
            $this->erreur("Le nom et l'email sont obligatoires.");
        }
        if (mb_strlen($nom) > 100 || mb_strlen($email) > 150) {
            $this->erreur('Nom ou email trop long.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->erreur("L'adresse email n'est pas valide.");
        }
        if ($id === 0 && $mdp === '') {
            $this->erreur('Le mot de passe est obligatoire pour un nouveau compte.');
        }
        if ($mdp !== '' && strlen($mdp) < 6) {
            $this->erreur('Le mot de passe doit contenir au moins 6 caractères.');
        }
        if ($idPharmacie !== null && !(new Pharmacie())->trouver($idPharmacie)) {
            $this->erreur('Pharmacie introuvable.', 404);
        }

        $modele = new Pharmacien();
        $utilisateurs = new Utilisateur();
        if ($id > 0 && !$modele->trouver($id)) {
            $this->erreur('Pharmacien introuvable.', 404);
        }
        $memeEmail = $utilisateurs->trouverParEmail($email);
        if ($memeEmail && (int) $memeEmail['id_utilisateur'] !== $id) {
            $this->erreur('Cet email est déjà utilisé.', 409);
        }

        if ($id > 0) {
            $modele->modifier($id, $nom, $email, $idPharmacie, $mdp);
            $this->json(['ok' => true, 'message' => 'Pharmacien modifié.']);
        }
        $nouveau = $utilisateurs->creer($nom, $email, $mdp, 'pharmacien', $idPharmacie);
        $this->json(['ok' => true, 'id_utilisateur' => $nouveau, 'message' => 'Pharmacien ajouté.'], 201);
    }

    // POST : id_utilisateur
    public function supprimer()
    {
        $this->requireRole('admin');
        $this->exigerPost();
        $id = (int) ($_POST['id_utilisateur'] ?? 0);
        $modele = new Pharmacien();
        if (!$modele->trouver($id)) {
            $this->erreur('Pharmacien introuvable.', 404);
        }
        $modele->supprimer($id);
        $this->json(['ok' => true, 'message' => 'Compte supprimé.']);
    }
}
