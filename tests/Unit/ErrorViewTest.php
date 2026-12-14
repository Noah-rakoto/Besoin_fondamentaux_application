<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Utils\Flash;
use App\Utils\Traduction;
use flight\template\View;
use PHPUnit\Framework\TestCase;

class ErrorViewTest extends TestCase
{
    private View $view;

    protected function setUp(): void
    {
        $_SESSION = [];
        $this->view = new View(__DIR__ . '/../../app/views');
        $this->view->set('base_url', '/');
        $this->view->set('csp_nonce', 'nonce');
        $this->view->set('flash', new Flash());
        $this->view->set('trad', new Traduction('fr'));
    }

    public function testKnownCodeShowsItsTitleAndMessage(): void
    {
        $html = $this->view->fetch('error', ['code' => 404]);

        $this->assertStringContainsString('404 — Page introuvable', $html);
        $this->assertStringContainsString("La page demandée n&#039;existe pas.", $html);
    }

    public function testCustomMessageReplacesDefaultAndIsEscaped(): void
    {
        $html = $this->view->fetch('error', ['code' => 403, 'message' => '<b>Réservé</b>']);

        $this->assertStringContainsString('403 — Accès refusé', $html);
        $this->assertStringContainsString('&lt;b&gt;Réservé&lt;/b&gt;', $html);
        $this->assertStringNotContainsString('<b>Réservé</b>', $html);
    }

    public function testMissingOrUnknownCodeFallsBackToGeneric500Text(): void
    {
        $this->assertStringContainsString('500 — Erreur interne', $this->view->fetch('error'));

        $html = $this->view->fetch('error', ['code' => 418]);
        $this->assertStringContainsString('418 — Erreur interne', $html);
        $this->assertStringContainsString('Veuillez réessayer plus tard', $html);
    }
}
