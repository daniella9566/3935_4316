<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Tarification;

function verifier(bool $condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, "ÉCHEC : $message\n");
        exit(1);
    }
}

$fevrier = Tarification::calculer(180000, '2027-02-04', '2027-02-07');
verifier($fevrier['nombre_nuits'] === 3, 'le séjour du 4 au 7 février compte trois nuits');
verifier($fevrier['detail'] === [
    ['2027-02-04', 180000],
    ['2027-02-05', 216000],
    ['2027-02-06', 216000],
], 'les nuits de vendredi et samedi sont majorées');
verifier($fevrier['sous_total'] === 612000, 'le sous-total de février vaut 612 000 Ar');

$vendrediHauteSaison = Tarification::calculer(180000, '2027-07-16', '2027-07-17');
verifier($vendrediHauteSaison['detail'] === [['2027-07-16', 324000]], 'vendredi en haute saison vaut 324 000 Ar');

$arrondiDemiAriary = Tarification::calculer(1, '2027-07-15', '2027-07-16');
verifier($arrondiDemiAriary['detail'] === [['2027-07-15', 2]], 'un prix de 1,5 Ar est arrondi à 2 sans float');

$changementSaison = Tarification::calculer(180000, '2027-07-14', '2027-07-17');
verifier(array_column($changementSaison['nuits'], 'coefficient_saison') === [120, 150, 150], 'le coefficient change à la nuit du 15 juillet');
verifier(array_column($changementSaison['nuits'], 'coefficient_weekend') === [100, 100, 120], 'le week-end se combine avec la saison');
verifier($changementSaison['sous_total'] === 810000, 'le sous-total applique les deux coefficients par nuit');

verifier(Tarification::coefficientSaison('2027-01-05') === 150, 'le 5 janvier est en haute saison');
verifier(Tarification::coefficientSaison('2027-01-06') === 100, 'le 6 janvier est en basse saison');
verifier(Tarification::coefficientSaison('2027-05-01') === 120, 'le 1er mai est en moyenne saison');
verifier(Tarification::coefficientSaison('2027-07-14') === 120, 'le 14 juillet est en moyenne saison');
verifier(Tarification::coefficientSaison('2027-07-15') === 150, 'le 15 juillet est en haute saison');
verifier(Tarification::coefficientSaison('2027-09-15') === 150, 'le 15 septembre est encore en haute saison');
verifier(Tarification::coefficientSaison('2027-09-16') === 120, 'le 16 septembre est en moyenne saison');
verifier(Tarification::coefficientSaison('2027-11-30') === 120, 'le 30 novembre est en moyenne saison');
verifier(Tarification::coefficientSaison('2027-12-01') === 100, 'le 1er décembre est en basse saison');
verifier(Tarification::coefficientSaison('2027-12-14') === 100, 'le 14 décembre est en basse saison');
verifier(Tarification::coefficientSaison('2027-12-15') === 150, 'le 15 décembre est en haute saison');

verifier(Tarification::minimumNuits('2027-12-24', '2027-12-27') === 5, 'Noël exige cinq nuits');
verifier(Tarification::minimumNuits('2028-01-01', '2028-01-02') === 5, 'la nuit du 1er janvier exige cinq nuits');
verifier(Tarification::minimumNuits('2028-01-02', '2028-01-03') === 3, 'la nuit du 2 janvier est haute saison, hors minimum de Noël');
verifier(Tarification::minimumNuits('2027-12-28', '2028-01-03') === 5, 'le séjour traversant le Nouvel An exige cinq nuits');
verifier(
    Tarification::verifierSejourMinimal('2027-12-24', '2027-12-27')
        === ['Séjour trop court : un minimum de 5 nuits est requis.'],
    'un séjour de trois nuits couvrant Noël est refusé avec un message clair'
);
verifier(Tarification::minimumNuits('2027-07-14', '2027-07-16') === 3, 'une nuit haute saison exige trois nuits');
verifier(Tarification::verifierSejourMinimal('2027-07-14', '2027-07-16') !== [], 'deux nuits en juillet sont refusées');
verifier(Tarification::verifierSejourMinimal('2027-12-20', '2027-12-23') === [], 'trois nuits en haute saison hors période Noël sont acceptées');
verifier(Tarification::minimumNuits('2027-02-04', '2027-02-05') === 1, 'une nuit en basse saison est autorisée');

echo "Tous les tests R5-R7 sont réussis.\n";
