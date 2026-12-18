# Notes du binôme

**Binôme :** Prénom NOM (A) et Prénom NOM (B)
**Groupe / classe :**

## Répartition du travail

| Niveau | Personne A | Personne B |
|---|---|---|
| 1 | R1, R3 et R4 : dates, capacité et durée | R2 : disponibilité et chevauchements |
| 2 | R5 à R7 : saisons, week-end et séjour minimal | R8 à R12 : remises, taxe et acompte |
| 3 | | |

## Architecture choisie

Classes créées dans `src/` et rôle de chacune :

- `Dates` : validation, écart, ajout et génération des nuits.
- `ValidateurDemande` : contrôles des dates, de capacité et de durée maximale (R1, R3, R4).
- `Disponibilite` : recherche SQL des réservations et fermetures qui chevauchent la demande (R2).
- `Tarification` : coefficients saisonniers et week-end par nuit, sous-total entier et durée minimale (R5 à R7).

Interface commune pour la suite du niveau 2 : `Tarification::calculer($prixBase, $arrivee, $depart)` renvoie les entrées `nuits` (avec coefficients et prix de chaque nuit), `detail` (paires date/prix pour l'affichage), `nombre_nuits`, `sous_total` et `haute_saison`. Cette signature permet à la Personne B d'appliquer R8 à R12 au même sous-total et de savoir si le séjour contient une nuit de haute saison.

Tests R5 à R7 : `php tests/tarification_test.php`.

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | R5 | Séjour à cheval sur le 15 juillet | Le coefficient est déterminé séparément pour chaque nuit : 120 % le 14, 150 % à partir du 15. | Test unitaire de tarification sur juillet. |
| 2 | R5 | Nuit du 5 janvier puis nuit du 6 janvier | Le 5 janvier est haute saison, le 6 janvier basse saison. | Test des bornes de janvier. |
| 3 | R6 | Nuit du vendredi/samedi en haute saison | Les coefficients se multiplient ; le prix est arrondi par calcul entier. | Test d'une nuit de vendredi en juillet. |
| 4 | R7 | Séjour de 2 nuits contenant le 15 juillet | Refus : minimum de 3 nuits, car une nuit est en haute saison. | Test du séjour du 14 au 16 juillet. |
| 5 | R7 | Séjour couvrant le 24 décembre mais trop court | Refus : minimum de 5 nuits, priorité à la période de Noël. | Test du 24 au 27 décembre. |
| 6 | R7 | Séjour du 20 au 23 décembre | Accepté : 3 nuits de haute saison, sans nuit entre le 24 décembre et le 1er janvier. | Test unitaire R7. |

## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Haute saison |
|---|---|---|
| | | |

## Réponses aux questions

1. Il y a chevauchement si et seulement si le début de la période 1 est strictement avant la fin de la période 2 et le début de la période 2 est strictement avant la fin de la période 1.
2. La disponibilité doit accepter une arrivée le jour du départ parce que çà n'entraine aucun chevauchement. Par exemple, si un depart est prévu pour le 10 janvier celà signifie que le bungalow sera libre pour la nuit du 10 janvier et une arrivée le 10 janvier ne commence à occuper le bungalow qu'après le depart c'est à dire pour la nuit du 10 janvier.
3. Différence entre non cumulable et non applicable: non cumulable signifie que si un séjour est éligible à plusieurs remises, on ne les additionne pas et on n'en retient qu'une seule. Non applicable signifie que le séjour ne remplit pas toutes les conditions nécessaires pour bénéficier d'une remise.
4. Dans l'exemple F, la taxe de séjour est de 28 000 Ar pour les 14 nuits. Elle est calculée uniquement sur les 7 premières nuits du séjour, à raison de 2 000 Ar par adulte et par nuit. Comme aucune remise ne s'applique à cette taxe, le montant de 28 000 Ar permet de déduire que le bungalow est occupé par 2 adultes : 2 000 × 7 × 2 = 28 000 Ar.
## Bogue le plus instructif

Cinq lignes : le symptôme, la cause, la correction.
