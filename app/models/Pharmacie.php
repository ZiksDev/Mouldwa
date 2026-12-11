<?php
// Modèle Pharmacie : gestion des pharmacies et des demandes "Devenir partenaire" (admin).
class Pharmacie extends Model
{
    public function lister($q = '', $statut = '')
    {
        $like = '%' . $q . '%';
        $sql = "SELECT p.*,
                       (SELECT u.nom FROM utilisateur u WHERE u.id_pharmacie = p.id_pharmacie AND u.role = 'pharmacien' LIMIT 1) AS pharmacien,
                       (SELECT COUNT(*) FROM stock s WHERE s.id_pharmacie = p.id_pharmacie) AS nb_produits
                FROM pharmacie p
                WHERE (p.nom LIKE ? OR p.ville LIKE ? OR p.adresse LIKE ?)";
        $types = 'sss';
        $params = [$like, $like, $like];
        if ($statut === 'active' || $statut === 'inactive') {
            $sql .= ' AND p.statut = ?';
            $types .= 's';
            $params[] = $statut;
        }
        $sql .= ' ORDER BY p.nom ASC';
        $st = $this->db->prepare($sql);
        $st->bind_param($types, ...$params);
        $st->execute();
        return $st->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function trouver($id)
    {
        $st = $this->db->prepare('SELECT * FROM pharmacie WHERE id_pharmacie = ?');
        $st->bind_param('i', $id);
        $st->execute();
        return $st->get_result()->fetch_assoc();
    }

    public function creer($nom, $ville, $adresse, $tel, $horaires, $garde, $statut)
    {
        $st = $this->db->prepare(
            'INSERT INTO pharmacie (nom, ville, adresse, telephone, horaires, garde, statut) VALUES (?,?,?,?,?,?,?)'
        );
        $st->bind_param('sssssis', $nom, $ville, $adresse, $tel, $horaires, $garde, $statut);
        $st->execute();
        return $this->db->insert_id;
    }

    public function modifier($id, $nom, $ville, $adresse, $tel, $horaires, $garde, $statut)
    {
        $st = $this->db->prepare(
            'UPDATE pharmacie SET nom = ?, ville = ?, adresse = ?, telephone = ?, horaires = ?, garde = ?, statut = ?
             WHERE id_pharmacie = ?'
        );
        $st->bind_param('sssssisi', $nom, $ville, $adresse, $tel, $horaires, $garde, $statut, $id);
        $st->execute();
    }

    public function changerStatut($id, $statut)
    {
        $st = $this->db->prepare('UPDATE pharmacie SET statut = ? WHERE id_pharmacie = ?');
        $st->bind_param('si', $statut, $id);
        $st->execute();
    }

    // Le stock est supprimé en cascade ; les comptes pharmaciens perdent seulement leur lien.
    public function supprimer($id)
    {
        $st = $this->db->prepare('DELETE FROM pharmacie WHERE id_pharmacie = ?');
        $st->bind_param('i', $id);
        $st->execute();
    }

    // ----- Demandes "Devenir partenaire" -----

    public function demandes($statut = 'en_attente')
    {
        $st = $this->db->prepare(
            'SELECT id_demande, nom_pharmacie, ville, adresse, telephone, nom_responsable, email, statut, date_demande
             FROM demande WHERE statut = ? ORDER BY date_demande DESC'
        );
        $st->bind_param('s', $statut);
        $st->execute();
        return $st->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function compterDemandes()
    {
        $r = $this->db->query("SELECT COUNT(*) AS n FROM demande WHERE statut = 'en_attente'")->fetch_assoc();
        return (int) $r['n'];
    }

    public function trouverDemande($id)
    {
        $st = $this->db->prepare('SELECT * FROM demande WHERE id_demande = ?');
        $st->bind_param('i', $id);
        $st->execute();
        return $st->get_result()->fetch_assoc();
    }

    // Accepte : crée la pharmacie, puis lie le compte existant ($idUtilisateur) ou crée
    // le compte pharmacien (mot de passe déjà haché dans la demande).
    public function accepterDemande($d, $idUtilisateur = null)
    {
        $this->db->begin_transaction();
        try {
            $statut = 'active';
            $garde = 0;
            $horaires = null;
            $st = $this->db->prepare(
                'INSERT INTO pharmacie (nom, ville, adresse, telephone, horaires, garde, statut) VALUES (?,?,?,?,?,?,?)'
            );
            $st->bind_param('sssssis', $d['nom_pharmacie'], $d['ville'], $d['adresse'], $d['telephone'], $horaires, $garde, $statut);
            $st->execute();
            $idPharmacie = $this->db->insert_id;

            if ($idUtilisateur !== null) {
                $st = $this->db->prepare('UPDATE utilisateur SET id_pharmacie = ? WHERE id_utilisateur = ?');
                $st->bind_param('ii', $idPharmacie, $idUtilisateur);
            } else {
                $role = 'pharmacien';
                $st = $this->db->prepare(
                    'INSERT INTO utilisateur (nom, email, mot_de_passe, role, id_pharmacie) VALUES (?,?,?,?,?)'
                );
                $st->bind_param('ssssi', $d['nom_responsable'], $d['email'], $d['mot_de_passe'], $role, $idPharmacie);
            }
            $st->execute();

            $acceptee = 'acceptee';
            $st = $this->db->prepare(
                'UPDATE demande SET statut = ?, date_traitement = NOW(), id_pharmacie_creee = ? WHERE id_demande = ?'
            );
            $st->bind_param('sii', $acceptee, $idPharmacie, $d['id_demande']);
            $st->execute();

            $this->db->commit();
            return $idPharmacie;
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    public function refuserDemande($id)
    {
        $refusee = 'refusee';
        $st = $this->db->prepare('UPDATE demande SET statut = ?, date_traitement = NOW() WHERE id_demande = ?');
        $st->bind_param('si', $refusee, $id);
        $st->execute();
    }
}
