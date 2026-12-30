<?php

require_once dirname(__DIR__, 2) . '/config/d1_pdo.php';

class Database
{
    public $db;
    public static $instance;

    public function __construct()
    {
        $this->db = new D1PDO();
    }

    public static function getInstance()
    {
        if (!isset(self::$instance)) {
            $object = __CLASS__;
            self::$instance = new $object;
        }
        return self::$instance;
    }

    public function getDb()
    {
        if ($this->db instanceof D1PDO || $this->db instanceof PDO) {
            return $this->db;
        }
        return null;
    }
}
?>
