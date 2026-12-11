<?php
// Modèle Pharmacien : comptes `utilisateur` de rôle "pharmacien" (gestion par l'admin).
class Pharmacien extends Model
{
    public function lister($q = '', $lien = '')
    {
        $sql = "SELECT u.id_utilisateur, u.nom, u.email, u.id_pharmacie, u.date_creation,
                       p.nom AS pharmacie, p.ville
                FROM utilisateur u
                LEFT JOIN pharmacie p ON p.id_pharmacie = u.id_pharmacie
                WHERE u.role = 'pharmacien' AND (u.nom LIKE ? OR u.email LIKE ? OR p.nom LIKE ?)";
        if ($lien === 'lie') {
            $sql .= ' AND u.id_pharmacie IS NOT NULL';
        } elseif ($lien === 'libre') {
            $sql .= ' AND u.id_pharmacie IS NULL';
        }
        $like = '%' . $q . '%';
        $st = $this->db->prepare($sql . ' ORDER BY u.nom ASC');
        $st->bind_param('sss', $like, $like, $like);
        $st->execute();
        return $st->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function trouver($id)
    {
        $st = $this->db->prepare(
            "SELECT id_utilisateur, nom, email, id_pharmacie FROM utilisateur
             WHERE id_utilisateur = ? AND role = 'pharmacien'"
        );
        $st->bind_param('i', $id);
        $st->execute();
        return $st->get_result()->fetch_assoc();
    }

    // $motDePasse vide = mot de passe inchangé
    public function modifier($id, $nom, $email, $idPharmacie, $motDePasse = '')
    {
        $hash = $motDePasse === '' ? null : password_hash($motDePasse, PASSWORD_DEFAULT);
        $st = $this->db->prepare(
            "UPDATE utilisateur SET nom = ?, email = ?, id_pharmacie = ?,
                    mot_de_passe = COALESCE(?, mot_de_passe)
             WHERE id_utilisateur = ? AND role = 'pharmacien'"
        );
        $st->bind_param('ssisi', $nom, $email, $idPharmacie, $hash, $id);
        $st->execute();
    }

    public function supprimer($id)
    {
        $st = $this->db->prepare("DELETE FROM utilisateur WHERE id_utilisateur = ? AND role = 'pharmacien'");
        $st->bind_param('i', $id);
        $st->execute();
    }
}
