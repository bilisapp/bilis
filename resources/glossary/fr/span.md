---
term: Span
title: Qu'est-ce qu'un span dans une trace ?
description: Un span est une opération chronométrée au sein d'une trace. Ses champs, les cinq types de span, le statut, les événements et les liens, avec un vrai span OTLP.
answer: Un span est l'enregistrement d'une opération au sein d'une trace, comme une requête HTTP, une requête à la base de données ou un appel de fonction. Il possède un nom, une heure de début et de fin, son propre ID, le trace ID de la trace à laquelle il appartient et, sauf s'il est la racine, l'ID de son span parent.
updated: 2026-12-21
related: distributed-tracing, otlp, percentile-latency
resources: /tools/traceparent, /tools/timestamp-converter, /docs/ingestion/traces
faq:
    - q: Quelle est la différence entre un span et une trace ?
      a: Un span est une opération, et une trace est l'ensemble des spans qui partagent un même trace ID. Dans OpenTelemetry, la trace n'a pas d'enregistrement propre. Elle existe parce que ses spans portent le même trace ID de 16 octets, et sa forme vient de ce que chaque span désigne son parent.
    - q: Qu'est-ce qu'un span racine ?
      a: Un span racine (root span) est un span sans parent, qui marque donc le début de la trace. C'est typiquement la requête entrante au premier service instrumenté, ou le démarrage d'une tâche en arrière-plan. Sa durée est souvent proche du temps total de la trace, même si un travail asynchrone peut se poursuivre après sa fin.
    - q: Combien d'attributs un span devrait-il avoir ?
      a: Ajoutez les faits sur lesquels vous filtreriez ou regrouperiez pendant une enquête, comme la route, le code de statut, la catégorie de client ou le nom de la file d'attente. Les valeurs à forte cardinalité, comme les numéros de commande, conviennent aux spans, contrairement aux métriques. Évitez les secrets, les données personnelles et les corps de requête entiers. Les SDK peuvent aussi limiter le nombre d'attributs et écarter l'excédent.
---

Si le [traçage distribué](/glossary/distributed-tracing) est la méthode, le span est la donnée dont elle est faite. Cette page porte sur l'enregistrement lui-même : ce qu'il contient, et les champs sur lesquels on se trompe.

## Un span tel qu'il est envoyé

Voici une requête à la base de données dans l'encodage JSON d'[OTLP](/glossary/otlp) :

```json
{
    "traceId": "4bf92f3577b34da6a3ce929d0e0e4736",
    "spanId": "00f067aa0ba902b7",
    "parentSpanId": "b9c7c989f97918e1",
    "name": "INSERT orders",
    "kind": 3,
    "startTimeUnixNano": "1797847200120000000",
    "endTimeUnixNano": "1797847200142000000",
    "attributes": [
        { "key": "db.system.name", "value": { "stringValue": "postgresql" } }
    ],
    "status": { "code": 0 }
}
```

Un span n'enregistre aucune durée. Vous l'obtenez par soustraction : ici, 142 − 120 = 22 ms. Le trace ID compte 16 octets, écrits en 32 caractères hexadécimaux, et le span ID 8 octets, écrits en 16. Aucun des deux ne peut être composé uniquement de zéros.

## Le type de span (span kind)

Le type indique quel côté d'un appel le span décrit. Il permet à un backend de distinguer le temps d'attente de l'appelant du temps de travail du serveur.

| Type     | Valeur OTLP | Direction | Style              | Exemple                                |
| -------- | ----------- | --------- | ------------------ | -------------------------------------- |
| Internal | 1           | Aucune    | Dans le processus  | Rendre un template                     |
| Server   | 2           | Entrante  | Requête et réponse | Traiter `POST /checkout`               |
| Client   | 3           | Sortante  | Requête et réponse | Appeler une base de données ou une API |
| Producer | 4           | Sortante  | Différé            | Publier un job                         |
| Consumer | 5           | Entrante  | Différé            | Traiter ce job                         |

Un appel HTTP entre deux services instrumentés produit donc deux spans : un span client chez l'appelant et un span serveur, son enfant, chez l'appelé. Si le span client a duré 120 ms et le span serveur 90 ms, les 30 ms restantes se sont écoulées en dehors du handler du serveur, par exemple sur le réseau ou dans une file d'attente.

## Le statut

Le statut a trois valeurs, et celle par défaut est en général celle que vous voulez.

- **Unset** est la valeur par défaut et signifie qu'aucune erreur n'a été enregistrée.
- **Error** signifie que l'opération a échoué. Il peut porter une courte description.
- **Ok** est la déclaration explicite, par un développeur, que l'opération a réussi, et il l'emporte sur un statut d'erreur.

Une erreur courante consiste à mettre `Ok` sur chaque span qui n'a pas levé d'exception. Cela n'apporte rien et empêche tout ce qui suit de marquer le span comme en échec.

## Attributs, événements et liens

- **Les attributs** sont des paires clé-valeur qui décrivent l'opération entière, comme la route ou le nom de la table.
- **Les événements** (events) sont des instants à l'intérieur du span. Les exceptions enregistrées en sont l'exemple le plus connu.
- **Les liens** (links) relient un span à des spans qui ne sont pas son parent, souvent dans d'autres traces. Un traitement par lots de 50 messages a au plus un parent, mais il peut être lié aux 50 émetteurs.

## Ce qui mérite un span

Créez un span pour un travail qui peut être lent ou échouer indépendamment : appels réseau, requêtes, jobs et calculs coûteux. Un span autour de chaque fonction rend la trace plus difficile à lire et plus chère à stocker. L'instrumentation automatique couvre en général les appels réseau, ce qui laisse quelques opérations métier à ajouter à la main.

## Dans Bilis

Bilis stocke une ligne par span, événements et liens compris. Un span dont le trace ID ou le span ID est invalide est refusé et compté dans la réponse, car il serait impossible de le retrouver. Un span sans parent est traité comme la racine et donne son nom à la trace dans la liste. Le [guide des traces](/docs/ingestion/traces) contient une commande `curl` qui en envoie un à la main.

## Sources

- [Tracing API](https://opentelemetry.io/docs/specs/otel/trace/api/), spécification d'OpenTelemetry (en anglais) : champs d'un span, taille des ID, types de span, règles de statut et liens.
- [Traces](https://opentelemetry.io/docs/concepts/signals/traces/), documentation d'OpenTelemetry (en anglais) : spans racines, événements et liens.
- [OTLP specification](https://opentelemetry.io/docs/specs/otlp/), OpenTelemetry (en anglais) : encodage JSON des ID et des énumérations.
- [trace.proto](https://github.com/open-telemetry/opentelemetry-proto/blob/main/opentelemetry/proto/trace/v1/trace.proto), dépôt opentelemetry-proto : valeurs numériques des types de span.
