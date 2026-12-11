<?php
// En ligne (Railway) : les valeurs viennent des variables MYSQL... du service.
// En local (Laragon) : ces variables n'existent pas, on utilise les valeurs de droite.
return [
    'host'     => getenv('MYSQLHOST')     ?: 'localhost',
    'port'     => (int) (getenv('MYSQLPORT') ?: 3306),
    'user'     => getenv('MYSQLUSER')     ?: 'root',
    'password' => getenv('MYSQLPASSWORD') ?: '',
    'database' => getenv('MYSQLDATABASE') ?: 'mouldwavpro',
    'debug'    => getenv('MYSQLHOST') === false,   // détail des erreurs : en local seulement
];
