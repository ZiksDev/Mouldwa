<?php
require_once __DIR__ . '/../models/Demande.php';
require_once __DIR__ . '/../models/Utilisateur.php';

// Demandes "Devenir partenaire". Deux cas :
//  - visiteur : la demande contient l'email et le mot de passe du futur compte ;
//  - pharmacien connecté sans pharmacie : on garde son compte, il sera lié à l'acceptation.
class DemandeController extends Controller
{
    // Compte connecté (ligne complète de la table utilisateur), ou null pour un visiteur
    private function compte()
    {
        $u = Auth::utilisateur();
        return $u === null ? null : (new Utilisateur())->trouverParId($u['user_id']);
    }

    // GET : dernière demande du compte connecté -> {demande: null | {nom_pharmacie, ville, statut, date_demande}}
    public function maDemande()
    {
        $compte = $this->compte();
        $this->json(['demande' => $compte ? (new Demande())->dernierePourEmail($compte['email']) : null]);
    }

    // POST : nom_pharmacie, nom_responsable, telephone, ville, quartier (facultatif), adresse
    //        + email, mot_de_passe, confirmation (visiteur seulement)
    public function creer()
    {
        $this->exigerPost();
        $compte = $this->compte();
        if ($compte && ($compte['role'] === 'admin' || $compte['id_pharmacie'] !== null)) {
            $this->erreur('Votre compte est déjà partenaire.', 409);
        }

        $nom       = trim($_POST['nom_pharmacie'] ?? '');
        $resp      = trim($_POST['nom_responsable'] ?? '');
        $tel       = trim($_POST['telephone'] ?? '');
        $ville     = trim($_POST['ville'] ?? '');
        $quartier  = trim($_POST['quartier'] ?? '');
        $adresse   = trim($_POST['adresse'] ?? '');
        $email     = $compte ? $compte['email'] : trim($_POST['email'] ?? '');

        if ($nom === '' || $resp === '' || $tel === '' || $ville === '' || $email === '' || $adresse === '') {
            $this->erreur('Veuillez remplir tous les champs obligatoires.');
        }
        // La table demande n'a pas de colonne "quartier" : on l'ajoute à l'adresse
        if ($quartier !== '') {
            $adresse = $adresse . ', ' . $quartier;
        }
        // Limites des colonnes de la table demande
        if (mb_strlen($nom) > 100 || mb_strlen($resp) > 100 || mb_strlen($email) > 150
            || mb_strlen($ville) > 60 || mb_strlen($adresse) > 255) {
            $this->erreur('Un des champs est trop long.');
        }
        if (mb_strlen($tel) > 20 || !preg_match('/^\+?[0-9 .\-]{9,}$/', $tel)) {
            $this->erreur("Le numéro de téléphone n'est pas valide.");
        }

        $modele = new Demande();
        if ($compte) {
            $hash = $compte['mot_de_passe'];
        } else {
            $hash = $this->verifierNouveauCompte($email);
        }

        $derniere = $modele->dernierePourEmail($email);
        if ($derniere && $derniere['statut'] === 'en_attente') {
            $this->erreur('Une demande est déjà en attente pour cet email.', 409);
        }

        $modele->creer($nom, $ville, $adresse, $tel, $resp, $email, $hash);
        $this->json(['ok' => true, 'message' => "Votre demande a été envoyée. Elle sera étudiée par l'administrateur."], 201);
    }

    // Visiteur : contrôle l'email et le mot de passe, renvoie le mot de passe haché
    private function verifierNouveauCompte($email)
    {
        $mdp  = $_POST['mot_de_passe'] ?? '';
        $conf = $_POST['confirmation'] ?? '';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->erreur("L'adresse email n'est pas valide.");
        }
        if (strlen($mdp) < 6) {
            $this->erreur('Le mot de passe doit contenir au moins 6 caractères.');
        }
        if ($mdp !== $conf) {
            $this->erreur('Les mots de passe ne correspondent pas.');
        }
        if ((new Utilisateur())->trouverParEmail($email)) {
            $this->erreur('Un compte existe déjà avec cet email : connectez-vous pour envoyer votre demande.', 409);
        }
        return password_hash($mdp, PASSWORD_DEFAULT);
    }
}
