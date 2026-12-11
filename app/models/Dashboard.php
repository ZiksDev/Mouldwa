<?php

require_once __DIR__ . '/../core/Model.php';

class Dashboard extends Model
{
   
    public function statistiques($idPharmacie = null)
    {
        $sql = "
            SELECT
                COUNT(DISTINCT s.id_medicament) AS nb_medicaments,
                COUNT(*) AS nb_stocks,
                COALESCE(SUM(s.quantite), 0) AS total_quantites,

                COALESCE(SUM(
                    CASE
                        WHEN s.quantite > 0
                         AND s.quantite <= s.seuil_alerte
                        THEN 1 ELSE 0
                    END
                ), 0) AS stock_faible,

                COALESCE(SUM(
                    CASE
                        WHEN s.quantite = 0
                        THEN 1 ELSE 0
                    END
                ), 0) AS stock_epuise,

                COALESCE(SUM(s.quantite * m.prix), 0) AS valeur_stock
            FROM stock s
            INNER JOIN medicament m
                ON m.id_medicament = s.id_medicament
        ";

        if ($idPharmacie !== null) {
            $sql .= " WHERE s.id_pharmacie = ?";
            $st = $this->db->prepare($sql);
            $st->bind_param('i', $idPharmacie);
        } else {
            $st = $this->db->prepare($sql);
        }

        $st->execute();
        return $st->get_result()->fetch_assoc();
    }

  
    public function repartitionCategories($idPharmacie = null)
    {
        $sql = "
            SELECT
                COALESCE(m.categorie, 'Non classé') AS categorie,
                COUNT(DISTINCT m.id_medicament) AS nb_medicaments,
                COALESCE(SUM(s.quantite), 0) AS quantite_totale
            FROM stock s
            INNER JOIN medicament m
                ON m.id_medicament = s.id_medicament
        ";

        if ($idPharmacie !== null) {
            $sql .= " WHERE s.id_pharmacie = ?";
        }

        $sql .= "
            GROUP BY m.categorie
            ORDER BY quantite_totale DESC
        ";

        $st = $this->db->prepare($sql);

        if ($idPharmacie !== null) {
            $st->bind_param('i', $idPharmacie);
        }

        $st->execute();
        return $st->get_result()->fetch_all(MYSQLI_ASSOC);
    }

   
    public function alertes($idPharmacie = null)
    {
        $sql = "
            SELECT
                s.id_stock,
                m.id_medicament,
                m.nom AS medicament,
                m.categorie,
                m.dosage,
                s.quantite,
                s.seuil_alerte,
                p.nom AS pharmacie
            FROM stock s
            INNER JOIN medicament m
                ON m.id_medicament = s.id_medicament
            INNER JOIN pharmacie p
                ON p.id_pharmacie = s.id_pharmacie
            WHERE s.quantite <= s.seuil_alerte
        ";

        if ($idPharmacie !== null) {
            $sql .= " AND s.id_pharmacie = ?";
        }

        $sql .= " ORDER BY s.quantite ASC";

        $st = $this->db->prepare($sql);

        if ($idPharmacie !== null) {
            $st->bind_param('i', $idPharmacie);
        }

        $st->execute();
        return $st->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Médicaments en stock déjà expirés ou qui expirent dans les 90 jours.
     */
    public function expirations($idPharmacie = null)
    {
        $sql = "
            SELECT
                m.nom AS medicament,
                m.dosage,
                s.quantite,
                s.date_expiration,
                DATEDIFF(s.date_expiration, CURDATE()) AS jours,
                p.nom AS pharmacie
            FROM stock s
            INNER JOIN medicament m
                ON m.id_medicament = s.id_medicament
            INNER JOIN pharmacie p
                ON p.id_pharmacie = s.id_pharmacie
            WHERE s.quantite > 0
              AND s.date_expiration <= CURDATE() + INTERVAL 90 DAY
        ";

        if ($idPharmacie !== null) {
            $sql .= " AND s.id_pharmacie = ?";
        }

        $sql .= " ORDER BY s.date_expiration ASC";

        $st = $this->db->prepare($sql);

        if ($idPharmacie !== null) {
            $st->bind_param('i', $idPharmacie);
        }

        $st->execute();
        return $st->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Les cinq dernières mises à jour du stock.
     */
    public function dernieresMisesAJour($idPharmacie = null)
    {
        $sql = "
            SELECT
                s.id_stock,
                m.nom AS medicament,
                m.dosage,
                s.quantite,
                s.seuil_alerte,
                s.date_maj,
                p.nom AS pharmacie
            FROM stock s
            INNER JOIN medicament m
                ON m.id_medicament = s.id_medicament
            INNER JOIN pharmacie p
                ON p.id_pharmacie = s.id_pharmacie
        ";

        if ($idPharmacie !== null) {
            $sql .= " WHERE s.id_pharmacie = ?";
        }

        $sql .= " ORDER BY s.date_maj DESC LIMIT 5";

        $st = $this->db->prepare($sql);

        if ($idPharmacie !== null) {
            $st->bind_param('i', $idPharmacie);
        }

        $st->execute();
        return $st->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function rechercheRapide($terme, $idPharmacie = null)
    {
        $sql = "
            SELECT
                m.id_medicament,
                m.nom AS medicament,
                m.dosage,
                s.quantite,
                s.seuil_alerte,
                p.nom AS pharmacie
            FROM medicament m
            INNER JOIN stock s
                ON s.id_medicament = m.id_medicament
            INNER JOIN pharmacie p
                ON p.id_pharmacie = s.id_pharmacie
            WHERE (
                m.nom LIKE ?
                OR COALESCE(m.substance_active, '') LIKE ?
            )
        ";

        if ($idPharmacie !== null) {
            $sql .= " AND s.id_pharmacie = ?";
        }

        $sql .= " ORDER BY m.nom, p.nom LIMIT 20";

        $st = $this->db->prepare($sql);
        $motif = '%' . $terme . '%';

        if ($idPharmacie !== null) {
            $st->bind_param('ssi', $motif, $motif, $idPharmacie);
        } else {
            $st->bind_param('ss', $motif, $motif);
        }

        $st->execute(); 
        return $st->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}