<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class ValidateurDemande
{
    /** @return list<string> */
    public static function verifierR1(string $arrivee, string $depart, string $jour): array
    {
        $dateArrivee = Dates::lire($arrivee);
        $dateDepart = Dates::lire($depart);
        if ($dateArrivee === null || $dateDepart === null) {
            return ['Les dates doivent être de vraies dates au format AAAA-MM-JJ.'];
        }

        $dateDuJour = Dates::lire($jour);
        if ($dateDuJour === null) {
            return ['La date du jour doit être une vraie date au format AAAA-MM-JJ.'];
        }

        $erreurs = [];
        if ($dateArrivee < $dateDuJour) {
            $erreurs[] = "L'arrivée ne peut pas être dans le passé.";
        }
        if ($dateDepart <= $dateArrivee) {
            $erreurs[] = "Le départ doit être strictement après l'arrivée.";
        }

        return $erreurs;
    }

    /** @return list<string> */
    public static function verifierR3R4(
        PDO $db,
        int $idBungalow,
        string $arrivee,
        string $depart,
        int $adultes,
        int $enfants
    ): array {
        $erreurs = [];
        if (Dates::ecartJours($arrivee, $depart) > 30) {
            $erreurs[] = 'Le séjour ne peut pas dépasser 30 nuits.';
        }
        if ($adultes < 1) {
            $erreurs[] = 'Le séjour doit comprendre au moins un adulte.';
        }
        if ($enfants < 0) {
            $erreurs[] = 'Le nombre d’enfants ne peut pas être négatif.';
        }

        $requete = $db->prepare('SELECT capacite FROM bungalow WHERE id = :id');
        $requete->bindValue(':id', $idBungalow, PDO::PARAM_INT);
        $requete->execute();
        $capacite = $requete->fetchColumn();
        if ($capacite === false) {
            $erreurs[] = 'Le bungalow demandé n’existe pas.';
        } else {
            $placesOccupees = $adultes + intdiv(max(0, $enfants), 2) + ($enfants > 0 && $enfants % 2 !== 0 ? 1 : 0);
            if ($placesOccupees > (int) $capacite) {
                $erreurs[] = 'La capacité du bungalow est dépassée.';
            }
        }

        return $erreurs;
    }

}
