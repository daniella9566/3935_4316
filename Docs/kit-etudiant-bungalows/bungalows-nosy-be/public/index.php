<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Annulation;
use Bungalows\CalculDevis;
use Bungalows\Disponibilite;
use Bungalows\Reservation;
use Bungalows\Tarification;
use Bungalows\ValidateurDemande;

Flight::set('flight.views.path', __DIR__ . '/../app/views');

/**
 * Affiche la page. Variables transmises à la vue (toutes facultatives) :
 *   saisie    : tableau des champs du formulaire, pour les réafficher
 *   resultat  : ['erreurs' => [textes], 'lignes' => [[libellé, valeur], ...],
 *                'detail' => [[nuit, prix], ...], 'reservable' => true|false]
 *   message   : ['type' => 'ok' | 'erreur', 'texte' => '...']
 */
function page(array $extra = []): void
{
    $db = Base::ouvrir();
    Flight::render('accueil', $extra + [
        'bungalows' => $db->query('SELECT * FROM bungalow ORDER BY id')->fetchAll(),
        'reservations' => $db->query('SELECT r.*, b.nom AS bungalow FROM reservation r JOIN bungalow b ON b.id = r.id_bungalow ORDER BY r.arrivee, r.id')->fetchAll(),
        'jour' => jourDuFormulaire(),
        'saisie' => [],
        'resultat' => null,
        'message' => null,
    ]);
}

/** Lit les champs du formulaire de demande de séjour. */
function demande(): array
{
    $d = Flight::request()->data;
    return [
        'id_bungalow' => (int) $d->id_bungalow,
        'nom_client' => trim((string) $d->nom_client),
        'email' => trim((string) $d->email),
        'arrivee' => (string) $d->arrivee,
        'depart' => (string) $d->depart,
        'adultes' => (int) $d->adultes,
        'enfants' => (int) $d->enfants,
    ];
}

/** Date du jour du formulaire (simulation). Par défaut : la vraie date du jour. */
function jourDuFormulaire(): string
{
    $jour = (string) (Flight::request()->data->jour ?: Flight::request()->query->jour);
    return $jour !== '' ? $jour : date('Y-m-d');
}

Flight::route('GET /', fn () => page());

// À AJOUTER PAR VOUS (voir tp-etudiant.md) :
//   POST /devis          calcule et affiche le devis, ou les refus

Flight::route('POST /devis', function () {
    $saisie = demande();
    $jour = jourDuFormulaire();

    $erreurs = ValidateurDemande::verifierR1($saisie['arrivee'], $saisie['depart'], $jour);
    if ($erreurs !== []) {
        page(['saisie' => $saisie, 'resultat' => ['erreurs' => $erreurs]]);
        return;
    }

    $db = Base::ouvrir();
    $erreurs = ValidateurDemande::verifierR3R4(
        $db,
        $saisie['id_bungalow'],
        $saisie['arrivee'],
        $saisie['depart'],
        $saisie['adultes'],
        $saisie['enfants']
    );
    if ($erreurs !== []) {
        page(['saisie' => $saisie, 'resultat' => ['erreurs' => $erreurs]]);
        return;
    }

    $erreurs = Tarification::verifierSejourMinimal($saisie['arrivee'], $saisie['depart']);
    if (!Disponibilite::estDisponible($db, $saisie['id_bungalow'], $saisie['arrivee'], $saisie['depart'])) {
        $erreurs[] = 'Le bungalow est indisponible pour ces dates.';
    }
    if ($erreurs !== []) {
        page([
            'saisie' => $saisie,
            'resultat' => ['erreurs' => $erreurs],
        ]);
        return;
    }

    $requete = $db->prepare('SELECT prix_base FROM bungalow WHERE id = :id');
    $requete->bindValue(':id', $saisie['id_bungalow'], PDO::PARAM_INT);
    $requete->execute();
    $devis = Tarification::calculer(
        (int) $requete->fetchColumn(),
        $saisie['arrivee'],
        $saisie['depart']
    );
    $montants = CalculDevis::calculer(
        $db,
        $devis['sous_total'],
        $devis['nombre_nuits'],
        $devis['haute_saison'],
        $saisie['email'],
        $saisie['adultes'],
        $saisie['arrivee'],
        $jour
    );

    page([
        'saisie' => $saisie,
        'message' => ['type' => 'ok', 'texte' => 'Demande acceptable'],
        'resultat' => [
            'lignes' => [
                ['Nombre de nuits', $devis['nombre_nuits']],
                ['Sous-total', $devis['sous_total']],
                [
                    'Remise (' . $montants['type_remise'] . ')',
                    $montants['pourcentage_remise'] > 0
                        ? $montants['pourcentage_remise'] . ' % — ' . number_format($montants['montant_remise'], 0, ',', ' ') . ' Ar'
                        : 'Aucune',
                ],
                ['Net', $montants['net']],
                ['Taxe de séjour (sur place)', $montants['taxe']],
                ['Total', $montants['total']],
                ['Acompte à verser', $montants['acompte']],
            ],
            'detail' => $devis['detail'],
            'reservable' => true,
        ],
    ]);
});

Flight::route('POST /reserver', function () {
    $saisie = demande();
    $jour = jourDuFormulaire();
    $reservation = Reservation::reserver(Base::ouvrir(), $saisie, $jour);
    if (isset($reservation['erreurs'])) {
        page([
            'saisie' => $saisie,
            'resultat' => ['erreurs' => $reservation['erreurs']],
        ]);
        return;
    }

    page([
        'saisie' => $saisie,
        'message' => ['type' => 'ok', 'texte' => 'Réservation confirmée (n° ' . $reservation['id'] . ').'],
        'resultat' => [
            'lignes' => [
                ['Net enregistré', $reservation['net']],
                ['Taxe de séjour à payer sur place', $reservation['taxe']],
                ['Acompte versé', $reservation['acompte']],
            ],
        ],
    ]);
});

Flight::route('POST /annuler/@id', function (string $id) {
    $annulation = Annulation::annuler(Base::ouvrir(), (int) $id, jourDuFormulaire());
    if (isset($annulation['erreurs'])) {
        page(['resultat' => ['erreurs' => $annulation['erreurs']]]);
        return;
    }

    page([
        'message' => ['type' => 'ok', 'texte' => 'Annulation enregistrée.'],
        'resultat' => [
            'lignes' => [
                ['Pénalité (' . $annulation['pourcentage_penalite'] . ' %)', $annulation['penalite']],
                ['Remboursement', $annulation['remboursement']],
                ['Reste dû', $annulation['reste_du']],
            ],
        ],
    ]);
});

Flight::start();
