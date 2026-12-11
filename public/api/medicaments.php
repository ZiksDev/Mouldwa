<?php
/**
 * Point d'entrée de l'API Médicaments.
 *   GET  medicaments.php?action=liste[&q=&categorie=&ordonnance=]
 *   GET  medicaments.php?action=get&id=1
 *   POST medicaments.php?action=ajouter
 *   POST medicaments.php?action=modifier&id=1
 *   POST medicaments.php?action=supprimer&id=1
 * La lecture est publique ; toute modification (POST) est réservée à l'administrateur.
 */
require_once __DIR__ . '/../../config/db.php';   // définit $pdo
require_once __DIR__ . '/../../app/core/Model.php';
require_once __DIR__ . '/../../app/core/Auth.php';
require_once __DIR__ . '/../../app/controllers/MedicamentController.php';

$controller = new MedicamentController($pdo);
$action = $_GET['action'] ?? 'liste';
$id     = (int) ($_GET['id'] ?? 0);
$post   = $_SERVER['REQUEST_METHOD'] === 'POST';

if ($post) {
    session_start();
    $u = Auth::utilisateur();
    if ($u === null || $u['role'] !== 'admin') {
        http_response_code($u === null ? 401 : 403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'succes'  => false,
            'message' => $u === null ? 'Vous devez être connecté.' : "Accès réservé à l'administrateur.",
            'data'    => null,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

switch (true) {
    case $action === 'liste' && !$post:      $controller->liste();          break;
    case $action === 'get' && !$post:        $controller->get($id);         break;
    case $action === 'ajouter' && $post:     $controller->ajouter();        break;
    case $action === 'modifier' && $post:    $controller->modifier($id);    break;
    case $action === 'supprimer' && $post:   $controller->supprimer($id);   break;
    default:
        http_response_code(405);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['succes' => false, 'message' => 'Action ou méthode non autorisée', 'data' => null]);
}