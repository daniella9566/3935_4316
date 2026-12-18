# Notes du binôme

**Binôme :** Prénom NOM (A) et Prénom NOM (B)
**Groupe / classe :**

## Répartition du travail

| Niveau | Personne A | Personne B |
|---|---|---|
| 1 | | |
| 2 | | |
| 3 | | |

## Architecture choisie

Classes créées dans `src/` et rôle de chacune (une ligne par classe).

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | | | | |

## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Haute saison |
|---|---|---|
| | | |

## Réponses aux questions

1. Il y a chevauchement si et seulement si le début de la période 1 est strictement avant la fin de la période 2 et le début de la période 2 est strictement avant la fin de la période 1.
2. La disponibilité doit accepter une arrivée le jour du départ parce que çà n'entraine aucun chevauchement. Par exemple, si un depart est prévu pour le 10 janvier celà signifie que le bungalow sera libre pour la nuit du 10 janvier et une arrivée le 10 janvier ne commence à occuper le bungalow qu'après le depart c'est à dire pour la nuit du 10 janvier.

## Bogue le plus instructif

Cinq lignes : le symptôme, la cause, la correction.
