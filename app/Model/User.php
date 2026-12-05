<?php

namespace app\models;

use PDO;
use PDOException;

class User
{
    private $pdo;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }

    

}
