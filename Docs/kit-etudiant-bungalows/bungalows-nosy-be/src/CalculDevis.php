<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class CalculDevis
{
    /**
     * @return array{
     *   type_remise: string,
     *   pourcentage_remise: int,
     *   montant_remise: int,
     *   net: int,
     *   taxe: int,
     *   total: int,
     *   acompte: int
     * }
     */
    public static function calculer(
        PDO $db,
        int $sousTotal,
        int $nombreNuits,
        bool $hauteSaison,
        string $email,
        int $adultes,
        string $arrivee,
        string $jour
    ): array {
        $remiseDuree = match (true) {
            $nombreNuits >= 14 => 15,
            $nombreNuits >= 7 => 10,
            default => 0,
        };
        $remiseFidelite = $hauteSaison ? 0 : self::remiseFidelite($db, $email, $jour);

        if ($remiseDuree >= $remiseFidelite) {
            $typeRemise = $remiseDuree > 0 ? 'Longue durée' : 'Aucune';
            $pourcentageRemise = $remiseDuree;
        } else {
            $typeRemise = 'Fidélité';
            $pourcentageRemise = $remiseFidelite;
        }

        $montantRemise = intdiv($sousTotal * $pourcentageRemise + 50, 100);
        $net = $sousTotal - $montantRemise;
        $taxe = $adultes * min($nombreNuits, 7) * 2000;
        $total = $net + $taxe;
        $joursAvantArrivee = Dates::ecartJours($jour, $arrivee);
        $acompte = $joursAvantArrivee < 7
            ? $net
            : min($net, intdiv($net * 3 + 9999, 10000) * 1000);

        return [
            'type_remise' => $typeRemise,
            'pourcentage_remise' => $pourcentageRemise,
            'montant_remise' => $montantRemise,
            'net' => $net,
            'taxe' => $taxe,
            'total' => $total,
            'acompte' => $acompte,
        ];
    }

    private static function remiseFidelite(PDO $db, string $email, string $jour): int
    {
        $requete = $db->prepare(
            "SELECT COUNT(*)
             FROM reservation
             WHERE statut = 'CONFIRMEE'
               AND depart <= :jour
               AND lower(trim(email)) = :email"
        );
        $requete->bindValue(':jour', $jour);
        $requete->bindValue(':email', strtolower(trim($email)));
        $requete->execute();
        $sejoursTermines = (int) $requete->fetchColumn();

        return match (true) {
            $sejoursTermines >= 5 => 8,
            $sejoursTermines >= 2 => 5,
            default => 0,
        };
    }
}
