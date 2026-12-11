<?php
require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../models/Dashboard.php';
require_once __DIR__ . '/../models/Pharmacie.php';

class DashboardController extends Controller
{
    private function obtenirIdPharmacie()
    {
        $u = $this->requireLogin();

        if ($u['role'] === 'admin') {
            return null;
        }

        // Le pharmacien est limité à sa pharmacie.
        if ($u['role'] === 'pharmacien') {
            if (empty($u['id_pharmacie'])) {
                $this->erreur(
                    "Votre compte n'est lié à aucune pharmacie.",
                    403
                );
            }

            return (int) $u['id_pharmacie'];
        }

        $this->erreur('Accès refusé.', 403);
    }

    public function statistiques()
    {
        $idPharmacie = $this->obtenirIdPharmacie();

        $modele = new Dashboard();
        $data = $modele->statistiques($idPharmacie);

        $this->json([
            'ok' => true,
            'data' => $data
        ]);
    }

    public function repartition()
    {
        $idPharmacie = $this->obtenirIdPharmacie();

        $modele = new Dashboard();
        $data = $modele->repartitionCategories($idPharmacie);

        $this->json([
            'ok' => true,
            'data' => $data
        ]);
    }

    public function alertes()
    {
        $idPharmacie = $this->obtenirIdPharmacie();

        $modele = new Dashboard();
        $data = $modele->alertes($idPharmacie);

        $this->json([
            'ok' => true,
            'data' => $data
        ]);
    }

    // Pharmacie du pharmacien connecté (null pour l'admin)
    public function pharmacie()
    {
        $idPharmacie = $this->obtenirIdPharmacie();

        $this->json([
            'ok' => true,
            'data' => $idPharmacie === null ? null : (new Pharmacie())->trouver($idPharmacie)
        ]);
    }

    public function expirations()
    {
        $idPharmacie = $this->obtenirIdPharmacie();

        $modele = new Dashboard();
        $data = $modele->expirations($idPharmacie);

        $this->json([
            'ok' => true,
            'data' => $data
        ]);
    }

    public function dernieresMisesAJour()
    {
        $idPharmacie = $this->obtenirIdPharmacie();

        $modele = new Dashboard();
        $data = $modele->dernieresMisesAJour($idPharmacie);

        $this->json([
            'ok' => true,
            'data' => $data
        ]);
    }

    public function rechercheRapide()
    {
        $this->exigerPost();
        $idPharmacie = $this->obtenirIdPharmacie();
        $terme = trim($_POST['q'] ?? '');

        if ($terme === '') {
            $this->erreur('Saisissez le nom ou la substance du médicament.');
        }

        if (mb_strlen($terme) > 100) {
            $this->erreur('La recherche ne peut pas dépasser 100 caractères.');
        }

        $modele = new Dashboard();
        $resultats = $modele->rechercheRapide($terme, $idPharmacie);

        $this->json([
            'ok' => true,
            'data' => $resultats,
        ]);
    }
}