<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Utils\Graphe;
use App\Utils\Periode;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class GrapheTest extends TestCase
{
    public function testEchelleArrondieAUnMaximumRond(): void
    {
        $echelle = Graphe::echelle(83500.0);

        $this->assertSame(100000.0, $echelle['max']);
        $this->assertSame([0.0, 25000.0, 50000.0, 75000.0, 100000.0], $echelle['graduations']);
    }

    public function testEchelleTombeJusteQuandLeMaximumEstDejaRond(): void
    {
        $echelle = Graphe::echelle(80000.0);

        $this->assertSame(80000.0, $echelle['max']);
        $this->assertSame([0.0, 20000.0, 40000.0, 60000.0, 80000.0], $echelle['graduations']);
    }

    public function testEchelleSansDonneesNeDivisePasParZero(): void
    {
        $echelle = Graphe::echelle(0.0);

        $this->assertSame(1.0, $echelle['max']);
        $this->assertSame([0.0], $echelle['graduations']);
    }

    public function testFormatsFrancais(): void
    {
        $this->assertSame('1 234 567,50', Graphe::montant(1234567.5));
        $this->assertSame('950', Graphe::compact(950.0));
        $this->assertSame('9 999', Graphe::compact(9999.0));
        $this->assertSame('80 k', Graphe::compact(80000.0));
        $this->assertSame('62,5 k', Graphe::compact(62500.0));
        $this->assertSame('5,5 M', Graphe::compact(5513501.0));
        $this->assertSame('2 M', Graphe::compact(2000000.0));
    }

    public function testPourcentageBorneEtSansDivisionParZero(): void
    {
        $this->assertSame(25.0, Graphe::pourcentage(25.0, 100.0));
        $this->assertSame(0.0, Graphe::pourcentage(10.0, 0.0));
        $this->assertSame(100.0, Graphe::pourcentage(150.0, 100.0));
    }

    public function testSerieCompleteLesCreneauxSansDepenseAvecZero(): void
    {
        $creneaux = [
            ['cle' => '2026-12-01', 'court' => '1', 'libelle' => '1 décembre 2026'],
            ['cle' => '2026-12-02', 'court' => '2', 'libelle' => '2 décembre 2026'],
        ];

        $serie = Graphe::serie($creneaux, ['2026-12-02' => 80000.0]);

        $this->assertSame(0.0, $serie[0]['total']);
        $this->assertSame(80000.0, $serie[1]['total']);
        $this->assertSame('2 décembre 2026', $serie[1]['libelle']);
    }

    public function testCreneauxParJourPourUnMois(): void
    {
        $periode = Periode::depuis('mois', new DateTimeImmutable('2026-02-14'));
        $creneaux = $periode->creneaux();

        $this->assertSame('jour', $periode->granularite);
        $this->assertCount(28, $creneaux);
        $this->assertSame('2026-02-01', $creneaux[0]['cle']);
        $this->assertSame('1', $creneaux[0]['court']);
        $this->assertSame('28 février 2026', $creneaux[27]['libelle']);
    }

    public function testCreneauxParMoisPourUneAnnee(): void
    {
        $periode = Periode::depuis('annee', new DateTimeImmutable('2026-12-07'));
        $creneaux = $periode->creneaux();

        $this->assertSame('mois', $periode->granularite);
        $this->assertCount(12, $creneaux);
        $this->assertSame('2026-01', $creneaux[0]['cle']);
        $this->assertSame('janv.', $creneaux[0]['court']);
        $this->assertSame('décembre 2026', $creneaux[11]['libelle']);
    }
}
