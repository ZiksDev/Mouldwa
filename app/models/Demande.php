<?php
// Modèle Demande : table `demande` (demande "Devenir partenaire").
class Demande extends Model
{
    // Enregistre une demande (statut = en_attente par défaut). Renvoie le nouvel id.
    // $hash : mot de passe déjà haché (nouveau mot de passe, ou celui du compte connecté).
    public function creer($nomPharmacie, $ville, $adresse, $telephone, $nomResponsable, $email, $hash)
    {
        $st = $this->db->prepare(
            'INSERT INTO demande (nom_pharmacie, ville, adresse, telephone, nom_responsable, email, mot_de_passe)
             VALUES (?,?,?,?,?,?,?)'
        );
        $st->bind_param('sssssss', $nomPharmacie, $ville, $adresse, $telephone, $nomResponsable, $email, $hash);
        $st->execute();
        return $this->db->insert_id;
    }

    // Dernière demande envoyée avec cet email (null s'il n'y en a pas)
    public function dernierePourEmail($email)
    {
        $st = $this->db->prepare(
            'SELECT nom_pharmacie, ville, statut, date_demande
             FROM demande WHERE email = ? ORDER BY id_demande DESC LIMIT 1'
        );
        $st->bind_param('s', $email);
        $st->execute();
        return $st->get_result()->fetch_assoc();
    }
}
