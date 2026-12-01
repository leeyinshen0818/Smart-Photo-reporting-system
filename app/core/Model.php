<?php
namespace App\Core;

use PDO;
use PDOException;

class Model
{
    protected $db;

    public function __construct()
    {
        // Defaults work on the shop PC and the dev laptop (root, no password).
        $config = [
            'host'    => 'localhost',
            'port'    => 3306,
            'dbname'  => 'SmartPhoto',
            'user'    => 'root',
            'pass'    => '',
            'charset' => 'utf8mb4',
        ];

        // Optional per-machine overrides; never shipped in update zips.
        $localFile = dirname(__DIR__, 2) . '/config.local.php';
        if (is_file($localFile)) {
            $local = require $localFile;
            if (is_array($local)) {
                $config = array_merge($config, array_intersect_key($local, $config));
            }
        }

        try {
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                $config['host'],
                (int) $config['port'],
                $config['dbname'],
                $config['charset']
            );
            $this->db = new PDO($dsn, (string) $config['user'], (string) $config['pass'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } catch (PDOException $e) {
            error_log('Database connection failed: ' . $e->getMessage());
            if (!headers_sent()) {
                http_response_code(500);
                header('Content-Type: text/html; charset=utf-8');
            }
            echo 'Database unavailable. Please try again later.';
            exit;
        }
    }

    public function getConnection()
    {
        return $this->db;
    }
}
