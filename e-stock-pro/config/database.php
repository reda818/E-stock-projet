<?php
class ConnexionBDD {
    protected static ?PDO $instance =null;
    protected const DSN = 'mysql:host=localhost;dbname=gestion_stock_db;charset=utf8mb4';
    protected const OPTION = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    private function __construct() {}
    public static function getInstance(): PDO {
        if (self::$instance === null){
            self::$instance = new PDO(self::DSN,'root','',self::OPTION);
        }
        return self::$instance; 
        }     
}
try {
    $pdo_test = ConnexionBDD::getInstance();
} catch (PDOException $e) {
    die('Erreur de connexion à la base de données : ' . $e->getMessage());
}
