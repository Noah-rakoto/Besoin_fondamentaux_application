<?php
namespace App\Controller;

use App\Model\User;
use flight\Engine;
use flight\database\SimplePdo;
use PDOException;

class DashboardController
{

    protected Engine $app;
    protected SimplePdo $db;

    public function __construct(Engine $app, SimplePdo $db)
    {
        $this->app = $app;
        $this->db = $db;
    }
    public function index(): void
    {
        $this->app->render('dashboard', [
            'user' => $_SESSION['user'],
            'role' => $_SESSION['user']['role'],
        ]);
    }
}

