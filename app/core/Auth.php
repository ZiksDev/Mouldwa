<?php
require_once __DIR__ . '/../models/Utilisateur.php';

class Auth
{
    public static function connecter($u)
    {
        session_regenerate_id(true);
        $_SESSION['user_id']      = (int) $u['id_utilisateur'];
        $_SESSION['nom']          = $u['nom'];
        $_SESSION['role']         = $u['role'];
        $_SESSION['id_pharmacie'] = $u['id_pharmacie'] === null ? null : (int) $u['id_pharmacie'];
    }

    public static function deconnecter()
    {
        $_SESSION = [];
        session_destroy();
    }

    public static function utilisateur()
    {
        if (empty($_SESSION['user_id'])) {
            return null;
        }
        // Relu en base à chaque requête : si l'admin lie, délie ou supprime le compte,
        // c'est pris en compte tout de suite (sans se reconnecter).
        $u = (new Utilisateur())->trouverParId((int) $_SESSION['user_id']);
        if (!$u) {
            self::deconnecter();
            return null;
        }
        return [
            'user_id'      => (int) $u['id_utilisateur'],
            'nom'          => $u['nom'],
            'role'         => $u['role'],
            'id_pharmacie' => $u['id_pharmacie'] === null ? null : (int) $u['id_pharmacie'],
        ];
    }
}
