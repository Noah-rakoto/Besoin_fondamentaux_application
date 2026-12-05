<?php
namespace App\Controller;

use App\Model\Categories;
use App\Model\User;
use flight\Engine;
use flight\database\SimplePdo;
use PDOException;

class AdminController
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
        $this->app->render('admin/index', [
            'user' => $_SESSION['user'],
            'role' => $_SESSION['user']['role'],
        ]);
    }
    public function listUsers(): void
    {

        $users = (new User($this->db))->findAll();
        $this->app->render('admin/users', [
            'user' => $_SESSION['user'],
            'role' => $_SESSION['user']['role'],
            'users' => $users,
        ]);
    }
    public function pageCategories(): void
    {
        $this->app->render('admin/categories', [
            'user' => $_SESSION['user'],
            'role' => $_SESSION['user']['role'],
        ]);
    }
    public function Categories(): void
    {
        $this->app->redirect('/admin/categories');
    }
    public function listeCategories(): void
    {
        $categories = (new Categories($this->db))->findAll();
        $this->app->render('admin/categories_list', [
            'user' => $_SESSION['user'],
            'role' => $_SESSION['user']['role'],
            'categories' => $categories,
        ]);
    }
    public function modifierCategories(string $id): void
    {
        $id = (int) $id;
        $categoriesModel = new Categories($this->db);

        try {
            // Catégorie utilisée : on refuse avec un message clair (ON DELETE RESTRICT)
            $countDepenses = $categoriesModel->countDepenses($id);
            if ($countDepenses > 0) {
                $this->app->response()->status(409);
                $this->app->render('admin/categories_list', [
                    'user' => $_SESSION['user'],
                    'role' => $_SESSION['user']['role'],
                    'errors' => ['global' => "Impossible de supprimer : $countDepenses dépense(s) utilisent cette catégorie."],
                    'categories' => $categoriesModel->findAll(),
                ]);
                return;
            }

            $categoriesModel->delete($id);
        } catch (PDOException $e) {
            // Vraie erreur imprévue (base de données en panne...)
            $this->app->response()->status(500);
            $this->app->render('admin/categories_list', [
                'user' => $_SESSION['user'],
                'role' => $_SESSION['user']['role'],
                'errors' => ['global' => 'Une erreur est survenue, veuillez réessayer plus tard.'],
                'categories' => [],
            ]);
            return;
        }

        $this->app->redirect('/admin/categories/list');
    }

}