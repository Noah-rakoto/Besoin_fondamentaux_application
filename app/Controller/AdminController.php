<?php
namespace App\Controller;

use App\Model\AuditLog;
use App\Model\Categories;
use App\Model\User;
use App\Utils\Flash;
use flight\Engine;
use flight\database\SimplePdo;
use PDOException;

class AdminController
{
    protected Engine $app;
    protected SimplePdo $db;
    protected Flash $flash;

    public function __construct(Engine $app, SimplePdo $db, Flash $flash)
    {
        $this->app = $app;
        $this->db = $db;
        $this->flash = $flash;
    }

    /**
     * GET /admin : pas de page dédiée, l'accueil de l'admin est le tableau de bord.
     */
    public function index(): void
    {
        $this->app->redirect('/dashboard');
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
        $categoriesModel = new Categories($this->db);
        $auditLog = new AuditLog($this->db);
        $user_id = (int) $_SESSION['user']['id_user'];
        $ip = (string) $this->app->request()->ip;

        // 1. Lire les données POST
        $name = trim($this->app->request()->data->name ?? '');
        $description = trim($this->app->request()->data->description ?? '');
        $old = ['name' => $name, 'description' => $description];

        // 2. Validation
        $errors = [];

        try {
            if ($name === '') {
                $errors['name'] = 'Le nom est obligatoire.';
            } elseif (mb_strlen($name) > 100) {
                $errors['name'] = 'Le nom ne doit pas dépasser 100 caractères.';
            } elseif ($categoriesModel->nameExists($name)) {
                $errors['name'] = 'Cette catégorie existe déjà.';
            }

            if (mb_strlen($description) > 255) {
                $errors['description'] = 'La description ne doit pas dépasser 255 caractères.';
            }

            // 3. Si erreurs : réafficher le formulaire
            if ($errors !== []) {
                $this->app->response()->status(422);
                $this->app->render('admin/categories', [
                    'user' => $_SESSION['user'],
                    'role' => $_SESSION['user']['role'],
                    'old' => $old,
                    'errors' => $errors,
                ]);
                return;
            }

            // 4. Créer la catégorie
            $categoriesModel->create($name, $description === '' ? null : $description);
            
            // Journal : création de catégorie
            $id_created = (int) $this->db->lastInsertId();
            $auditLog->log($user_id, AuditLog::CATEGORY_CREATE, "category:$id_created", $ip);

        } catch (PDOException $e) {
            $this->app->response()->status(500);
            $this->app->render('admin/categories', [
                'user' => $_SESSION['user'],
                'role' => $_SESSION['user']['role'],
                'old' => $old,
                'errors' => ['global' => 'Une erreur est survenue, veuillez réessayer plus tard.'],
            ]);
            return;
        }

        $this->flash->success('Catégorie créée.');
        $this->app->redirect('/admin/categories/list');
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
        $auditLog = new AuditLog($this->db);
        $user_id = (int) $_SESSION['user']['id_user'];
        $ip = (string) $this->app->request()->ip;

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
            
            // Journal : suppression de catégorie
            $auditLog->log($user_id, AuditLog::CATEGORY_DELETE, "category:$id", $ip);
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

        $this->flash->success('Catégorie supprimée.');
        $this->app->redirect('/admin/categories/list');
    }
    public function editCategories(string $id): void
    {
        try {
            $category = (new Categories($this->db))->findById((int) $id);
        } catch (PDOException $e) {
            $this->flash->error('Impossible de charger la catégorie, veuillez réessayer plus tard.');
            $this->app->redirect('/admin/categories/list');
            return;
        }

        // Unknown id: 404
        if ($category === null) {
            $this->app->notFound();
            return;
        }

        $this->app->render('admin/categories_edit', [
            'user' => $_SESSION['user'],
            'role' => $_SESSION['user']['role'],
            'category' => $category,
            'old' => $category,
        ]);
    }
    public function updateCategories(string $id): void
    {
        $id = (int) $id;
        $categoriesModel = new Categories($this->db);
        $auditLog = new AuditLog($this->db);
        $user_id = (int) $_SESSION['user']['id_user'];
        $ip = (string) $this->app->request()->ip;

        try {
            $category = $categoriesModel->findById($id);
        } catch (PDOException $e) {
            $this->flash->error('Impossible de charger la catégorie, veuillez réessayer plus tard.');
            $this->app->redirect('/admin/categories/list');
            return;
        }

        // Unknown id: 404
        if ($category === null) {
            $this->app->notFound();
            return;
        }

        // 1. Read the POST data
        $name = trim($this->app->request()->data->name ?? '');
        $description = trim($this->app->request()->data->description ?? '');
        $old = ['name' => $name, 'description' => $description];

        // 2. Validate
        $errors = [];

        try {
            if ($name === '') {
                $errors['name'] = 'Le nom est obligatoire.';
            } elseif (mb_strlen($name) > 100) {
                $errors['name'] = 'Le nom ne doit pas dépasser 100 caractères.';
            } elseif ($categoriesModel->nameExists($name, $id)) {
                $errors['name'] = 'Cette catégorie existe déjà.';
            }

            if (mb_strlen($description) > 255) {
                $errors['description'] = 'La description ne doit pas dépasser 255 caractères.';
            }

            // 3. Errors: show the form again with what the admin typed
            if ($errors !== []) {
                $this->app->response()->status(422);
                $this->app->render('admin/categories_edit', [
                    'user' => $_SESSION['user'],
                    'role' => $_SESSION['user']['role'],
                    'category' => $category,
                    'old' => $old,
                    'errors' => $errors,
                ]);
                return;
            }

            // 4. Save (empty description is stored as NULL)
            $categoriesModel->update($id, $name, $description === '' ? null : $description);
            
            // Journal : modification de catégorie
            $auditLog->log($user_id, AuditLog::CATEGORY_UPDATE, "category:$id", $ip);
        } catch (PDOException $e) {
            $this->app->response()->status(500);
            $this->app->render('admin/categories_edit', [
                'user' => $_SESSION['user'],
                'role' => $_SESSION['user']['role'],
                'category' => $category,
                'old' => $old,
                'errors' => ['global' => 'Une erreur est survenue, veuillez réessayer plus tard.'],
            ]);
            return;
        }

        $this->flash->success('Catégorie modifiée.');
        $this->app->redirect('/admin/categories/list');
    }

}