<?php
// Classe de base de tous les modèles : fournit la connexion MySQL ($this->db).
class Model
{
    protected $db;
    private static $connexion = null;

    public function __construct()
    {
        if (self::$connexion === null) {
            $c = require __DIR__ . '/../../config/config.php';
            self::$connexion = new mysqli($c['host'], $c['user'], $c['password'], $c['database'], $c['port']);
            self::$connexion->set_charset('utf8mb4');
        }
        $this->db = self::$connexion;
    }
}
