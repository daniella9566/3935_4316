<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Disponibilite
{
    public static function estDisponible(
        PDO $db,
        int $idBungalow,
        string $arrivee,
        string $depart,
        ?int $reservationAIgnorer = null
    ): bool {
        $requete = $db->prepare(
            "SELECT COUNT(*) AS conflits
             FROM (
                 SELECT id
                 FROM reservation
                 WHERE id_bungalow = :bungalow_reservation
                   AND statut = 'CONFIRMEE'
                   AND arrivee < :depart_demande_reservation
                   AND depart > :arrivee_demande_reservation
                   AND (:reservation_a_ignorer IS NULL OR id <> :reservation_a_ignorer)
                 UNION ALL
                 SELECT id
                 FROM fermeture
                 WHERE id_bungalow = :bungalow_fermeture
                   AND debut < :depart_demande_fermeture
                   AND fin > :arrivee_demande_fermeture
             )"
        );
        $requete->bindValue(':bungalow_reservation', $idBungalow, PDO::PARAM_INT);
        $requete->bindValue(':depart_demande_reservation', $depart);
        $requete->bindValue(':arrivee_demande_reservation', $arrivee);
        $requete->bindValue(
            ':reservation_a_ignorer',
            $reservationAIgnorer,
            $reservationAIgnorer === null ? PDO::PARAM_NULL : PDO::PARAM_INT
        );
        $requete->bindValue(':bungalow_fermeture', $idBungalow, PDO::PARAM_INT);
        $requete->bindValue(':depart_demande_fermeture', $depart);
        $requete->bindValue(':arrivee_demande_fermeture', $arrivee);
        $requete->execute();

        return (int) $requete->fetchColumn() === 0;
    }
}
