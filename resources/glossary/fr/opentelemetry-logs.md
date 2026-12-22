---
term: Logs OpenTelemetry
title: Que sont les logs OpenTelemetry ?
description: Les logs OpenTelemetry suivent un modèle de données commun. Ses champs, la place des loggers existants et ce qui change face à une ligne de log classique.
answer: Les logs OpenTelemetry sont des enregistrements de log conformes au modèle de données de logs d'OpenTelemetry, un ensemble fixe de champs comprenant horodatage, numéro de sévérité, corps, attributs, ressource et contexte de trace. Les bibliothèques de logs existantes continuent de fonctionner. Un pont (bridge) ou un collector traduit ce qu'elles écrivent vers ce modèle, et les logs de tous les services ont ainsi la même forme.
updated: 2026-12-21
related: structured-logging, otlp, distributed-tracing
resources: /tools/log-levels, /docs/ingestion/severity, /docs/ingestion/shippers
faq:
    - q: Dois-je remplacer ma bibliothèque de logs pour utiliser les logs OpenTelemetry ?
      a: Non. OpenTelemetry a été conçu pour fonctionner avec les bibliothèques de logs existantes. Vous ajoutez un log appender, aussi appelé bridge, qui transforme chaque appel à votre logger actuel en enregistrement de log OpenTelemetry, ou vous continuez à écrire des fichiers et laissez OpenTelemetry Collector les lire, les analyser et les traduire.
    - q: Quelle est la différence entre Timestamp et ObservedTimestamp ?
      a: Timestamp est le moment où l'événement s'est produit, mesuré par l'horloge de la source, et il est facultatif. ObservedTimestamp est le moment où le système de collecte a vu l'événement pour la première fois. Pour un log lu dans un fichier avec une heure de retard, les deux diffèrent d'une heure. Un logiciel qui n'en prend en charge qu'un devrait utiliser Timestamp et se rabattre sur ObservedTimestamp.
    - q: Comment les logs OpenTelemetry sont-ils reliés aux traces ?
      a: Chaque enregistrement de log possède des champs facultatifs TraceId, SpanId et TraceFlags. Quand une ligne est écrite pendant qu'un span est actif, le SDK ou le bridge de logs peut les remplir. Un backend peut alors montrer toutes les lignes de log d'une requête, ou passer d'une ligne d'erreur à la trace à laquelle elle appartient.
---

OpenTelemetry a suivi pour les logs une autre voie que pour les traces et les métriques. Pour ces dernières, il a conçu de nouvelles API. Pour les logs, il a admis que chaque langage dispose déjà de loggers que les gens utilisent, et a standardisé **l'enregistrement** plutôt que le logger.

Cette page porte sur cet enregistrement. La façon dont les enregistrements voyagent sur le réseau est un autre sujet, traité sous [OTLP](/glossary/otlp).

## Les champs d'un enregistrement de log

| Champ                             | Ce qu'il contient                                        | Exemple                        |
| --------------------------------- | -------------------------------------------------------- | ------------------------------ |
| `Timestamp`                       | Quand l'événement s'est produit, à la source             | `2026-12-21T10:00:00.123Z`     |
| `ObservedTimestamp`               | Quand le système de collecte l'a vu                      | `2026-12-21T10:00:02.480Z`     |
| `SeverityNumber`                  | La sévérité sous forme de nombre, de 1 à 24              | `17`                           |
| `SeverityText`                    | Le niveau tel que la source l'a écrit                    | `ERROR`                        |
| `Body`                            | Le message, en texte ou en données structurées           | `Card declined`                |
| `Attributes`                      | Des faits sur cet événement précis                       | `order.id = 41902`             |
| `Resource`                        | Ce qui l'a produit, identique pour chaque enregistrement | `service.name = checkout`      |
| `InstrumentationScope`            | Le logger ou la bibliothèque qui l'a émis                | `checkout.payments`            |
| `TraceId`, `SpanId`, `TraceFlags` | La requête au sein de laquelle il s'est produit          | `4bf92f35…`, `00f067aa…`, `01` |
| `EventName`                       | La classe d'événement, s'il en a une                     | `payment.declined`             |

Deux distinctions font l'essentiel du travail. **Ressource et attributs** séparent qui parle de ce qui s'est passé : le nom d'hôte relève de la ressource, le numéro de commande des attributs. **Numéro et texte de sévérité** séparent la comparaison de l'affichage. Le `CRITICAL` de Python et le `FATAL` de Log4j sont des mots différents, et un nombre permet à un même filtre de les traiter de façon cohérente. Le [tableau des niveaux de log](/tools/log-levels) énumère les correspondances.

## D'un appel de logger à un enregistrement

Prenons un appel Python ordinaire :

```python
logger.error("Card declined", extra={"order.id": "41902"})
```

Avec un handler de logs OpenTelemetry installé et un span actif, ce même appel produit un enregistrement comme celui-ci, présenté dans la forme JSON utilisée pour l'export :

```json
{
    "timeUnixNano": "1797847200123000000",
    "observedTimeUnixNano": "1797847200123000000",
    "severityNumber": 17,
    "severityText": "ERROR",
    "body": { "stringValue": "Card declined" },
    "attributes": [{ "key": "order.id", "value": { "stringValue": "41902" } }],
    "traceId": "4bf92f3577b34da6a3ce929d0e0e4736",
    "spanId": "00f067aa0ba902b7",
    "flags": 1
}
```

Personne n'a transmis le trace id. Il vient du contexte actif, et c'est le principal gain pratique par rapport à une ligne de log classique : l'enregistrement sait déjà à quelle requête il appartient.

## Trois façons d'y arriver

1. **Relier le logger par un bridge.** Un log appender dans l'application émet directement les enregistrements. Pas de fichiers, pas d'analyse de texte, et le contexte de trace est inclus.
2. **Lire des fichiers ou stdout.** Le récepteur filelog du Collector les suit et les analyse. L'application change à peine, mais l'analyse suppose un format bien défini.
3. **Appeler l'API Logs.** Utile pour émettre des événements nommés quand la bibliothèque de logs ne sait pas transporter de données structurées.

La première voie donne les meilleurs enregistrements. La deuxième est le choix réaliste pour un logiciel que vous ne maîtrisez pas, comme une base de données ou un proxy.

## Dans Bilis

Bilis stocke les logs dans une table dont les colonnes suivent l'exportateur ClickHouse d'OpenTelemetry Collector : numéro et texte de sévérité, corps, attributs, ressource, scope et contexte de trace. Il garde un seul horodatage par enregistrement, `Timestamp` d'abord, et `ObservedTimestamp` uniquement quand le premier est absent. Les logs qui ne viennent pas d'OpenTelemetry sont traduits vers les mêmes colonnes, comme décrit dans [sévérité](/docs/ingestion/severity) et [shippers](/docs/ingestion/shippers).

## Sources

- [Logs data model](https://opentelemetry.io/docs/specs/otel/logs/data-model/), spécification d'OpenTelemetry (en anglais) : champs, plages de sévérité, repli entre horodatages.
- [OpenTelemetry logging](https://opentelemetry.io/docs/specs/otel/logs/), spécification d'OpenTelemetry (en anglais) : démarche de conception, bridges et collecte de fichiers.
- [Logs API](https://opentelemetry.io/docs/specs/otel/logs/api/), spécification d'OpenTelemetry (en anglais).
