<?php
declare(strict_types=1);

namespace Bungalows;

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

}
