<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;
use PDOException;
use Throwable;

final class Reservation
{
    /**
     * @param array{
     *   id_bungalow: int,
     *   nom_client: string,
     *   email: string,
     *   arrivee: string,
     *   depart: string,
     *   adultes: int,
     *   enfants: int
     * } $saisie
     * @return array{erreurs: list<string>}|array{id: int, net: int, taxe: int, acompte: int}
     */
    public static function reserver(PDO $db, array $saisie, string $jour): array
    {
        try {
            $db->exec('BEGIN IMMEDIATE');
        } catch (PDOException $exception) {
            $codeSqlite = $exception->errorInfo[1] ?? null;
            if ($codeSqlite === 5 || $codeSqlite === 6) {
                return ['erreurs' => ['Une réservation est en cours. Veuillez réessayer.']];
            }
            throw $exception;
        }

        $transactionOuverte = true;
        try {
            $erreurs = ValidateurDemande::verifierR1($saisie['arrivee'], $saisie['depart'], $jour);
            if ($erreurs !== []) {
                $db->exec('ROLLBACK');
                $transactionOuverte = false;
                return ['erreurs' => $erreurs];
            }

            $erreurs = ValidateurDemande::verifierR3R4(
                $db,
                $saisie['id_bungalow'],
                $saisie['arrivee'],
                $saisie['depart'],
                $saisie['adultes'],
                $saisie['enfants']
            );
            if ($erreurs !== []) {
                $db->exec('ROLLBACK');
                $transactionOuverte = false;
                return ['erreurs' => $erreurs];
            }

            $erreurs = Tarification::verifierSejourMinimal($saisie['arrivee'], $saisie['depart']);
            if (!Disponibilite::estDisponible(
                $db,
                $saisie['id_bungalow'],
                $saisie['arrivee'],
                $saisie['depart']
            )) {
                $erreurs[] = 'Le bungalow est indisponible pour ces dates.';
            }
            if ($erreurs !== []) {
                $db->exec('ROLLBACK');
                $transactionOuverte = false;
                return ['erreurs' => $erreurs];
            }

            $requete = $db->prepare('SELECT prix_base FROM bungalow WHERE id = :id');
            $requete->bindValue(':id', $saisie['id_bungalow'], PDO::PARAM_INT);
            $requete->execute();
            $tarification = Tarification::calculer(
                (int) $requete->fetchColumn(),
                $saisie['arrivee'],
                $saisie['depart']
            );
            $montants = CalculDevis::calculer(
                $db,
                $tarification['sous_total'],
                $tarification['nombre_nuits'],
                $tarification['haute_saison'],
                $saisie['email'],
                $saisie['adultes'],
                $saisie['arrivee'],
                $jour
            );

            $insertion = $db->prepare(
                "INSERT INTO reservation
                    (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut,
                     net, taxe, verse, cree_le)
                 VALUES
                    (:id_bungalow, :nom_client, :email, :arrivee, :depart, :adultes, :enfants,
                     'CONFIRMEE', :net, :taxe, :verse, :cree_le)"
            );
            $insertion->execute([
                'id_bungalow' => $saisie['id_bungalow'],
                'nom_client' => $saisie['nom_client'],
                'email' => $saisie['email'],
                'arrivee' => $saisie['arrivee'],
                'depart' => $saisie['depart'],
                'adultes' => $saisie['adultes'],
                'enfants' => $saisie['enfants'],
                'net' => $montants['net'],
                'taxe' => $montants['taxe'],
                'verse' => $montants['acompte'],
                'cree_le' => $jour,
            ]);
            $id = (int) $db->lastInsertId();

            $db->exec('COMMIT');
            $transactionOuverte = false;

            return [
                'id' => $id,
                'net' => $montants['net'],
                'taxe' => $montants['taxe'],
                'acompte' => $montants['acompte'],
            ];
        } catch (Throwable $exception) {
            if ($transactionOuverte) {
                $db->exec('ROLLBACK');
            }
            throw $exception;
        }
    }
}
