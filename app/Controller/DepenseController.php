<?php
namespace App\Controller;

use flight\Engine;
use flight\database\SimplePdo;
use App\Model\Depense;

class DepenseController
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
        $user = $_SESSION['user'];
        $depenses = (new Depense($this->db))->findAllByUser((int) $user['id_user']);

        $this->app->render('depense', [
            'user' => $user,
            'depenses' => $depenses,
        ]);
    }

}