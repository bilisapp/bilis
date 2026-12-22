---
term: OTLP
title: Qu'est-ce qu'OTLP ?
description: OTLP est le protocole d'OpenTelemetry, le format qui transporte logs, traces et métriques. Ports, chemins, encodages et règles de retry, avec une vraie requête.
answer: OTLP, le protocole d'OpenTelemetry (OpenTelemetry Protocol), est la façon standard d'envoyer des logs, des traces et des métriques d'une application ou d'un collector vers un backend. Il définit le schéma des messages en Protocol Buffers, deux transports (gRPC et HTTP) et les règles pour accuser réception d'un lot de télémétrie, le rejeter en partie ou le renvoyer.
updated: 2026-12-21
related: opentelemetry-logs, span, metric-temporality
resources: /tools/otel-collector-config, /docs/ingestion/endpoints, /docs/ingestion/traces
faq:
    - q: Quelle est la différence entre les ports OTLP 4317 et 4318 ?
      a: Le port 4317 est le port par défaut d'OTLP sur gRPC, et le port 4318 celui d'OTLP sur HTTP. Le schéma des données est le même sur les deux. Un client qui parle gRPC à 4318, ou HTTP à 4317, ne parvient pas à se connecter correctement, sauf si le serveur accepte les deux transports sur un même port, ce que la spécification autorise sans l'exiger.
    - q: OTLP et OpenTelemetry, est-ce la même chose ?
      a: Non. OpenTelemetry est le projet entier, avec ses API, ses SDK, ses conventions sémantiques et le Collector. OTLP n'est que le protocole que ces composants utilisent pour déplacer la télémétrie. Un programme peut envoyer de l'OTLP sans SDK OpenTelemetry, et un SDK OpenTelemetry peut exporter dans d'autres formats qu'OTLP.
    - q: Peut-on envoyer de l'OTLP avec curl ?
      a: Oui, sur HTTP avec l'encodage JSON. Envoyez une requête POST au chemin du signal, par exemple /v1/logs, avec l'en-tête Content-Type à application/json et une requête d'export comme corps. Les trace ids et span ids doivent être des chaînes hexadécimales, et les entiers de 64 bits comme les horodatages s'écrivent sous forme de chaînes décimales.
---

OTLP répond à une question : comment la télémétrie va-t-elle d'ici à là ? Il ne dit pas ce que _signifie_ un log ou un span. C'est le rôle des modèles de données, comme celui décrit sous [logs OpenTelemetry](/glossary/opentelemetry-logs). OTLP, c'est l'enveloppe et les règles de livraison.

## Comment fonctionne un export

Le protocole n'a qu'une seule opération, `Export`. Un client envoie un lot pour un signal, et le serveur y répond. Les clients peuvent être des SDK au sein d'une application ou un OpenTelemetry Collector qui transmet des données.

Chaque lot est regroupé deux fois, pour n'envoyer qu'une fois les informations communes : d'abord par **ressource** (quel service ou hôte l'a produit), puis par **scope** (quelle bibliothèque l'a enregistré). Voici un export de logs complet et valide :

```http
POST /v1/logs HTTP/1.1
Host: collector.example.com:4318
Content-Type: application/json

{
  "resourceLogs": [{
    "resource": {"attributes": [
      {"key": "service.name", "value": {"stringValue": "checkout"}}
    ]},
    "scopeLogs": [{
      "scope": {"name": "checkout.payments"},
      "logRecords": [{
        "timeUnixNano": "1797847200123456789",
        "severityNumber": 17,
        "severityText": "ERROR",
        "body": {"stringValue": "Card declined for order 41902"}
      }]
    }]
  }]
}
```

L'horodatage est en nanosecondes, et il est entre guillemets parce que les entiers de 64 bits sont des chaînes dans cet encodage. Vous pouvez en vérifier un avec le [convertisseur de timestamp](/tools/timestamp-converter).

## gRPC ou HTTP

Les deux transports véhiculent le même schéma Protobuf. Ils diffèrent par ce que votre réseau doit prendre en charge.

|                         | OTLP/gRPC            | OTLP/HTTP                                        |
| ----------------------- | -------------------- | ------------------------------------------------ |
| Port par défaut         | 4317                 | 4318                                             |
| Encodage                | Protobuf binaire     | Protobuf binaire ou JSON                         |
| Type de contenu         | Celui de gRPC        | `application/x-protobuf` ou `application/json`   |
| Adressé par             | Service gRPC         | Chemin : `/v1/logs`, `/v1/traces`, `/v1/metrics` |
| Version de HTTP         | HTTP/2               | HTTP/1.1 ou HTTP/2                               |
| « Réessayez plus tard » | Statut `UNAVAILABLE` | Statut 408, 429, 502, 503 ou 504                 |

HTTP est en général le choix le plus simple derrière un reverse proxy ou un répartiteur de charge ordinaire, et il se teste avec `curl`. gRPC convient aux liaisons internes entre des services qui l'utilisent déjà.

## Ce que le code de statut dit au client

Les codes de réponse décident si les données survivent : ils comptent donc davantage ici que dans la plupart des API :

- **200** signifie que le lot a été accepté. Si certains enregistrements ont été refusés, le corps porte `partialSuccess` avec un nombre, et le client ne doit pas renvoyer le lot.
- **408, 429, 502, 503 et 504** autorisent une nouvelle tentative. Le client devrait respecter `Retry-After`, ou espacer ses tentatives de façon exponentielle quand cet en-tête est absent.
- **Tout autre 4xx ou 5xx** est définitif. Le client ne doit pas réessayer, et le lot est donc abandonné.

La dernière règle provoque des pertes de données silencieuses : un serveur qui répond 400 parce qu'un enregistrement est mal formé vient de dire au client de jeter aussi les bons. Un `500` ne figure pas non plus dans la liste des codes à réessayer.

## Deux détails d'encodage qui cassent des clients

Le JSON d'OTLP est la représentation JSON standard de Protobuf, avec des exceptions. `traceId` et `spanId` sont en hexadécimal, pas en base64. Les valeurs d'énumération sont des entiers : un span serveur porte donc `"kind": 2` et non `"kind": "SPAN_KIND_SERVER"`. Un convertisseur générique de Protobuf vers JSON, laissé à ses réglages par défaut, se trompe sur les deux.

## Dans Bilis

Bilis accepte OTLP uniquement sur HTTP, en JSON ou en Protobuf binaire. Il n'y a pas d'endpoint gRPC : un client gRPC a donc besoin d'un Collector intermédiaire. Les chemins se trouvent sous `/api`, par exemple `/api/v1/logs`. Les enregistrements mal formés sont ignorés et comptés dans `partialSuccess`, et une panne de stockage répond 503 avec `Retry-After`. La [référence des endpoints](/docs/ingestion/endpoints) donne les détails, et le [générateur de configuration du Collector](/tools/otel-collector-config) écrit le bloc de l'exportateur.

## Sources

- [OTLP specification](https://opentelemetry.io/docs/specs/otlp/), OpenTelemetry (en anglais) : transports, ports, chemins, encodage JSON, succès partiel et codes à réessayer.
- [OTLP JSON log example](https://raw.githubusercontent.com/open-telemetry/opentelemetry-proto/main/examples/logs.json), dépôt opentelemetry-proto.
