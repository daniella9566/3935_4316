<?php
declare(strict_types=1);

namespace Bungalows;

use DateTimeImmutable;

final class Tarification
{
    public static function coefficientSaison(string $nuit): int
    {
        $jour = substr($nuit, 5);
        if (($jour >= '07-15' && $jour <= '09-15')
            || $jour >= '12-15'
            || $jour <= '01-05') {
            return 150;
        }
        if (($jour >= '05-01' && $jour <= '07-14')
            || ($jour >= '09-16' && $jour <= '11-30')) {
            return 120;
        }

        return 100;
    }

    public static function minimumNuits(string $arrivee, string $depart): int
    {
        $nuits = Dates::nuits($arrivee, $depart);
        foreach ($nuits as $nuit) {
            $jour = substr($nuit, 5);
            if ($jour >= '12-24' || $jour <= '01-01') {
                return 5;
            }
        }

        foreach ($nuits as $nuit) {
            if (self::coefficientSaison($nuit) === 150) {
                return 3;
            }
        }

        return 1;
    }

    /** @return list<string> */
    public static function verifierSejourMinimal(string $arrivee, string $depart): array
    {
        $nombreNuits = Dates::ecartJours($arrivee, $depart);
        $minimum = self::minimumNuits($arrivee, $depart);
        if ($nombreNuits < $minimum) {
            return ["Séjour trop court : un minimum de $minimum nuits est requis."];
        }

        return [];
    }

    /**
     * @return array{
     *   nuits: list<array{date: string, coefficient_saison: int, coefficient_weekend: int, prix: int}>,
     *   detail: list<array{0: string, 1: int}>,
     *   nombre_nuits: int,
     *   sous_total: int,
     *   haute_saison: bool
     * }
     */
    public static function calculer(int $prixBase, string $arrivee, string $depart): array
    {
        $nuits = [];
        $detail = [];
        $sousTotal = 0;
        $hauteSaison = false;

        foreach (Dates::nuits($arrivee, $depart) as $nuit) {
            $coefficientSaison = self::coefficientSaison($nuit);
            $jourSemaine = (int) DateTimeImmutable::createFromFormat('!Y-m-d', $nuit)->format('N');
            $coefficientWeekend = $jourSemaine === 5 || $jourSemaine === 6 ? 120 : 100;
            $prix = intdiv(
                $prixBase * $coefficientSaison * $coefficientWeekend + 5000,
                10000
            );

            $nuits[] = [
                'date' => $nuit,
                'coefficient_saison' => $coefficientSaison,
                'coefficient_weekend' => $coefficientWeekend,
                'prix' => $prix,
            ];
            $detail[] = [$nuit, $prix];
            $sousTotal += $prix;
            $hauteSaison = $hauteSaison || $coefficientSaison === 150;
        }

        return [
            'nuits' => $nuits,
            'detail' => $detail,
            'nombre_nuits' => count($nuits),
            'sous_total' => $sousTotal,
            'haute_saison' => $hauteSaison,
        ];
    }
}
