<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Annulation
{
    /**
     * @return array{erreurs: list<string>}|array{
     *   pourcentage_penalite: int,
     *   penalite: int,
     *   remboursement: int,
     *   reste_du: int
     * }
     */
    public static function annuler(PDO $db, int $id, string $jour): array
    {
        if (Dates::lire($jour) === null) {
            return ['erreurs' => ['La date d’annulation doit être une vraie date au format AAAA-MM-JJ.']];
        }

        $requete = $db->prepare('SELECT * FROM reservation WHERE id = :id');
        $requete->bindValue(':id', $id, PDO::PARAM_INT);
        $requete->execute();
        $reservation = $requete->fetch();
        if ($reservation === false) {
            return ['erreurs' => ['Réservation inconnue.']];
        }
        if ($reservation['statut'] !== 'CONFIRMEE') {
            return ['erreurs' => ['Cette réservation est déjà annulée.']];
        }
        if ($jour >= $reservation['depart']) {
            return ['erreurs' => ['Un séjour terminé ne peut pas être annulé.']];
        }

        $joursAvantArrivee = Dates::ecartJours($jour, $reservation['arrivee']);
        $hauteSaison = Tarification::coefficientSaison($reservation['arrivee']) === 150;
        $pourcentagePenalite = match (true) {
            $joursAvantArrivee >= ($hauteSaison ? 28 : 14) => 0,
            $joursAvantArrivee >= ($hauteSaison ? 14 : 7) => 30,
            $joursAvantArrivee >= ($hauteSaison ? 4 : 2) => 70,
            default => 100,
        };
        $penalite = intdiv((int) $reservation['net'] * $pourcentagePenalite + 50, 100);
        $remboursement = max(0, (int) $reservation['verse'] - $penalite);
        $resteDu = max(0, $penalite - (int) $reservation['verse']);

        $miseAJour = $db->prepare(
            "UPDATE reservation
             SET statut = 'ANNULEE',
                 penalite = :penalite,
                 remboursement = :remboursement,
                 annulee_le = :annulee_le
             WHERE id = :id AND statut = 'CONFIRMEE'"
        );
        $miseAJour->execute([
            'penalite' => $penalite,
            'remboursement' => $remboursement,
            'annulee_le' => $jour,
            'id' => $id,
        ]);
        if ($miseAJour->rowCount() !== 1) {
            return ['erreurs' => ['Cette réservation a déjà été annulée.']];
        }

        return [
            'pourcentage_penalite' => $pourcentagePenalite,
            'penalite' => $penalite,
            'remboursement' => $remboursement,
            'reste_du' => $resteDu,
        ];
    }
}
