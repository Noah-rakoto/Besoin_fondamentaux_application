<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Utils\Traduction;
use PHPUnit\Framework\TestCase;

class TraductionTest extends TestCase
{
    public function testEveryLanguageHasTheSameKeysAsFrench(): void
    {
        $fr = array_keys(require __DIR__ . '/../../app/lang/fr.php');

        foreach (array_keys(Traduction::LANGUES) as $langue) {
            $this->assertSame($fr, array_keys(require __DIR__ . "/../../app/lang/$langue.php"), $langue);
        }
    }

    public function testTranslatesAndReplacesParams(): void
    {
        $this->assertSame('Mes dépenses', (new Traduction('fr'))->t('menu.depenses'));
        $this->assertSame('My expenses', (new Traduction('en'))->t('menu.depenses'));
        $this->assertSame('Edit “Loyer”', (new Traduction('en'))->t('formulaire.modifier_nom', [':label' => 'Loyer']));
    }

    public function testUnknownLanguageFallsBackToFrenchAndUnknownKeyToItself(): void
    {
        $trad = new Traduction('../config/config');

        $this->assertSame('fr', $trad->langue());
        $this->assertSame('Mes dépenses', $trad->t('menu.depenses'));
        $this->assertSame('cle.inconnue', $trad->t('cle.inconnue'));
    }
}
