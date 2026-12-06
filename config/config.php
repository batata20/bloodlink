<?php

class config
{
    private static $pdo = null;
    private static $params = null;

    /** Paramètres par défaut, surchargés par config.local.php (ignoré par Git). */
    public static function param($cle, $defaut = null)
    {
        if (self::$params === null) {
            self::$params = [
                'host' => 'localhost',
                'port' => '3306',
                'name' => 'adresse_et_centre11',
                'user' => 'root',
                'pass' => '',
                // Réinitialisation du mot de passe
                'app_url' => '',            // ex. https://bloodlink.example.tn (recommandé en production)
                'send_mail' => false,       // true : envoie réellement le lien avec mail()
                'show_reset_link' => true,  // démo : affiche le lien à l'écran. METTRE false EN PRODUCTION.
            ];
            if (is_file(__DIR__ . '/config.local.php')) {
                self::$params = array_merge(self::$params, require __DIR__ . '/config.local.php');
            }
        }
        return self::$params[$cle] ?? $defaut;
    }

    public static function getConnexion()
    {
        if (self::$pdo === null) {
            $p = [
                'host' => self::param('host'),
                'port' => self::param('port'),
                'name' => self::param('name'),
                'user' => self::param('user'),
                'pass' => self::param('pass'),
            ];

            try {
                self::$pdo = new PDO(
                    'mysql:host=' . $p['host'] . ';port=' . $p['port'] . ';dbname=' . $p['name'] . ';charset=utf8mb4',
                    $p['user'],
                    $p['pass'],
                    [
                        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES   => false,
                    ]
                );
            } catch (Exception $e) {
                error_log('Connexion BD impossible : ' . $e->getMessage());
                http_response_code(500);
                die('Base de données indisponible. Importez database/adresse et centre11.sql dans MySQL '
                    . 'et vérifiez les paramètres de config/config.php.');
            }
        }
        return self::$pdo;
    }
}
