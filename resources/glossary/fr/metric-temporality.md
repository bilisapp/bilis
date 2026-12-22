---
term: Temporalité des métriques
title: Qu'est-ce que la temporalité d'une métrique ?
description: La temporalité indique si un compteur transmet un total cumulé ou seulement la variation depuis le dernier export. Cumulative et delta comparées par l'exemple.
answer: La temporalité d'une métrique (metric temporality) décrit comment un compteur ou un histogramme transmet ses valeurs au fil du temps. La temporalité cumulative envoie le total depuis un départ fixe, chaque point incluant tout ce qui précède. La temporalité delta n'envoie que ce qui s'est ajouté depuis l'export précédent. Lire l'une comme l'autre produit des débits faux.
updated: 2026-12-21
related: metric-cardinality, otlp, percentile-latency
resources: /docs/ingestion/metrics, /tools/otel-collector-config
faq:
  - q: Faut-il choisir la temporalité cumulative ou delta ?
    a: Choisissez celle qu'attend votre backend, et la cumulative s'il accepte les deux. C'est la valeur par défaut de l'exportateur OTLP d'OpenTelemetry, elle correspond à Prometheus et elle se remet d'un export perdu sans perdre le total. Choisissez delta quand le backend l'exige ou quand garder l'état de nombreuses séries consomme trop de mémoire dans l'application.
  - q: Comment changer la temporalité des métriques dans OpenTelemetry ?
    a: Définissez la variable d'environnement OTEL_EXPORTER_OTLP_METRICS_TEMPORALITY_PREFERENCE à cumulative, delta ou lowmemory avant le démarrage de l'application. La valeur par défaut est cumulative. Avec delta, les compteurs bidirectionnels (up-down counters) restent en cumulative, car c'est en général leur niveau actuel qui vous intéresse. La plupart des SDK permettent aussi de définir cette préférence dans le code, sur l'exportateur.
  - q: Les gauges ont-elles une temporalité ?
    a: Non. Une gauge transmet une valeur actuelle, comme une température ou la longueur d'une file d'attente, et n'additionne rien : il n'y a donc ni total cumulé ni variation entre lesquels choisir. Dans OpenTelemetry, la temporalité s'applique aux sommes, aux histogrammes et aux histogrammes exponentiels.
---

Supposons qu'un service traite 5 requêtes la première minute, puis 3, puis aucune, puis 7. Il redémarre et en traite 2 de plus. Les deux colonnes de droite décrivent exactement cela :

| Minute                   | Requêtes traitées | Valeur cumulative | Valeur delta |
| ------------------------ | ----------------- | ----------------- | ------------ |
| 1                        | 5                 | 5                 | 5            |
| 2                        | 3                 | 8                 | 3            |
| 3                        | 0                 | 8                 | 0            |
| 4                        | 7                 | 15                | 7            |
| 5 (après un redémarrage) | 2                 | 2                 | 2            |

Pour tirer un débit de données cumulatives, vous soustrayez des points voisins : 15 − 8 = 7 requêtes à la minute 4, soit environ 0,117 par seconde. Avec des données delta, la soustraction est déjà faite, et vous divisez par l'intervalle.

## Se tromper de lecture

Si un outil prend la colonne cumulative pour des deltas et l'additionne sur les quatre premières minutes, il annonce 5 + 8 + 8 + 15 = 36 requêtes au lieu de 15. Dans l'autre sens, soustraire des points delta voisins donne des absurdités, y compris des débits négatifs. Un graphique qui monte sans fin, ou des valeurs démesurément trop hautes, trahissent souvent une erreur de temporalité.

## Les redémarrages

La minute 5 montre la difficulté des données cumulatives. Le total est passé de 15 à 2, et une simple soustraction donne −13. La bonne lecture est que le compteur a été remis à zéro et que 2 requêtes sont arrivées depuis.

OpenTelemetry rend cela explicite avec deux horodatages sur chaque point :

```json
{
    "name": "http.server.requests",
    "sum": {
        "aggregationTemporality": 2,
        "isMonotonic": true,
        "dataPoints": [
            {
                "startTimeUnixNano": "1797847200000000000",
                "timeUnixNano": "1797847440000000000",
                "asInt": "15"
            }
        ]
    }
}
```

`aggregationTemporality` vaut `1` pour delta et `2` pour cumulative. Dans une série cumulative, l'heure de début reste la même sur chaque point jusqu'à une remise à zéro. Dans une série delta, elle avance, et chaque point commence là où le précédent s'est arrêté.

## Cumulative et delta comparées

|                            | Cumulative                                       | Delta                                         |
| -------------------------- | ------------------------------------------------ | --------------------------------------------- |
| Chaque point contient      | Le total depuis le début                         | La variation depuis le dernier export         |
| Un export est perdu        | Le point suivant porte toujours le total complet | Le compte de cet intervalle a disparu         |
| Redémarrage du processus   | Doit être détecté comme une remise à zéro        | Rien à détecter                               |
| Mémoire dans l'application | Retient chaque série déjà vue                    | Peut oublier une série après l'avoir exportée |
| Additionner dans le temps  | Soustraire d'abord                               | Additionner les points                        |
| Exemple connu              | Prometheus                                       | StatsD                                        |

La deuxième ligne mérite un exemple. Perdez l'export de la minute 2, et les données cumulatives donnent 5, puis 8, puis 15 : le total est toujours 15, et seul le détail à l'intérieur du trou manque. Les données delta donnent 5, 0, 7, soit 12 en tout. Trois requêtes ont disparu sans laisser de trace.

La ligne sur la mémoire est l'argument en faveur de delta. Une application avec de nombreuses combinaisons de labels doit toutes les retenir pour transmettre des totaux : le coût suit donc la [cardinalité des métriques](/glossary/metric-cardinality).

## Convertir de l'une à l'autre

Passer de cumulative à delta exige le point précédent de chaque série. Passer de delta à cumulative exige un total courant, et tous les points d'une série doivent atteindre le même processus, dans l'ordre. C'est malcommode derrière un répartiteur de charge avec plusieurs collectors. Choisir le bon réglage dans le SDK est plus simple que de convertir ensuite.

## Dans Bilis

Bilis accepte les deux et stocke les points tels qu'ils arrivent. Quand il trace un compteur, il convertit les données cumulatives en un débit par série, interprète une valeur plus basse ou une heure de début modifiée comme une remise à zéro et lit directement les données delta. Vous pouvez laisser le réglage par défaut du SDK. Le [guide des métriques](/docs/ingestion/metrics) montre la configuration pour chaque langage.

## Sources

- [Metrics data model](https://opentelemetry.io/docs/specs/otel/metrics/data-model/), spécification d'OpenTelemetry (en anglais) : temporalité, remises à zéro et trous, conversion de delta en cumulative.
- [OTLP metrics exporter](https://opentelemetry.io/docs/specs/otel/metrics/sdk_exporters/otlp/), spécification d'OpenTelemetry (en anglais) : la valeur par défaut et la variable d'environnement.
- [metrics.proto](https://raw.githubusercontent.com/open-telemetry/opentelemetry-proto/main/opentelemetry/proto/metrics/v1/metrics.proto), dépôt opentelemetry-proto : les valeurs de l'énumération.
