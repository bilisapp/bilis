---
term: Logs structurés
title: Que sont les logs structurés ?
description: Les logs structurés écrivent chaque événement en champs nommés plutôt qu'en phrase. Le même événement en texte, logfmt et JSON, et des règles de nommage.
answer: Les logs structurés (structured logging) consistent à écrire chaque événement comme un ensemble de champs nommés, en général en JSON, plutôt que comme une phrase libre. Un programme peut alors filtrer, regrouper et compter selon n'importe quel champ sans analyser de texte. Le message reste court et constant, et les valeurs qui changent vont dans leurs propres champs.
updated: 2026-12-21
related: opentelemetry-logs, log-aggregation, metric-cardinality
resources: /tools/log-levels, /docs/reference/log-search, /docs/ingestion/shippers
faq:
  - q: Logs structurés et logs JSON, est-ce la même chose ?
    a: Non. JSON est l'encodage le plus courant des logs structurés, mais l'idée tient aux champs nommés et non à la syntaxe. Les paires clé-valeur au style logfmt, les données structurées de syslog et les enregistrements de log OpenTelemetry sont structurés aussi. Un objet JSON qui contient une longue phrase dans un unique champ de message est bien du JSON, mais guère structuré.
  - q: Quels champs chaque ligne de log devrait-elle contenir ?
    a: Un horodatage avec fuseau horaire, un niveau de sévérité, le nom du service et un court message sont le minimum. Ajoutez le trace ID et le span ID quand une requête est tracée, ainsi que les identifiants que vous chercheriez, comme un numéro de commande ou de job. Pour les erreurs, incluez le type d'exception et la stack trace.
  - q: Les logs structurés prennent-ils plus de place ?
    a: Sans compression, en général oui, car les noms de champs se répètent à chaque ligne. Cette répétition se compresse aussi très bien, surtout dans les stockages qui gardent chaque champ dans sa propre colonne. Le plus grand risque est d'ajouter beaucoup de champs que personne n'utilise : mesurez donc votre propre volume avant et après, au lieu de vous fier à un chiffre général.
---

La différence se voit le mieux sur un même événement écrit de trois façons.

**Texte brut :**

```text
2026-12-21 10:00:02 ERROR Card declined for order 41902 after 3 attempts (2009ms)
```

**logfmt**, une ligne de paires clé-valeur :

```text
ts=2026-12-21T10:00:02.140Z level=error msg="Card declined" order_id=41902 attempts=3 duration_ms=2009
```

**JSON**, un objet par ligne :

```json
{
    "timestamp": "2026-12-21T10:00:02.140Z",
    "level": "error",
    "message": "Card declined",
    "service": "checkout",
    "order_id": "41902",
    "attempts": 3,
    "duration_ms": 2009,
    "trace_id": "4bf92f3577b34da6a3ce929d0e0e4736",
    "span_id": "00f067aa0ba902b7"
}
```

Une personne peut lire les trois. Posez maintenant une question : _combien de refus ont pris plus de deux secondes ?_ Pour la première ligne, vous écrivez une expression régulière qui casse dès que quelqu'un reformule le message. Pour les deux autres, vous comparez un nombre.

## Ce qui change en pratique

|                                  | Non structuré                                       | Structuré                                    |
| -------------------------------- | --------------------------------------------------- | -------------------------------------------- |
| Trouver une commande             | Recherche de texte, qui trouve aussi 41902 ailleurs | `order_id` égal à 41902                      |
| Compter par cause                | Une expression régulière par message                | Regrouper selon un champ                     |
| Reformuler un message            | Peut casser des recherches et des alertes           | Les champs ne sont pas touchés               |
| Stack trace sur plusieurs lignes | Souvent découpée en événements séparés              | Un champ dans un événement                   |
| Lire dans un terminal            | Confortable                                         | Demande un outil de mise en forme comme `jq` |

La dernière ligne est un coût réel. Beaucoup d'équipes affichent du texte lisible en développement et du JSON en production, à partir des mêmes appels de logger.

## Gardez un message constant

C'est l'habitude qui fait la plus grande différence. Comparez deux appels :

```python
logger.error(f"Card declined for order {order_id}")              # a new message every time
logger.error("Card declined", extra={"order_id": order_id})      # one message, one field
```

Le premier produit autant de messages différents qu'il y a de commandes. Le second n'en produit qu'un : le compter, le regrouper ou déclencher une alerte dessus ne demande aucune analyse de texte.

## Nommer les champs

- **Choisissez un seul nom par information.** `user_id`, `userId` et `uid` dans trois services font trois champs distincts.
- **Mettez l'unité dans le nom** quand le type ne l'indique pas : `duration_ms`, pas `duration`.
- **Gardez des types stables.** Si `status` est un nombre dans un service et une chaîne dans un autre, les comparaisons échouent dans l'un des deux.
- **Reprenez les noms qui existent.** Les conventions sémantiques d'OpenTelemetry en définissent beaucoup, comme `http.route`. Pour le contexte de trace dans des logs JSON, sa spécification recommande `trace_id` et `span_id` au premier niveau.
- **Laissez les secrets dehors.** Inscrire un objet requête entier dans les logs est la façon habituelle dont mots de passe et jetons s'y retrouvent.

Les valeurs à forte cardinalité sont ici les bienvenues. Un numéro de commande a sa place sur une ligne de log alors qu'il serait une erreur comme label de métrique, pour les raisons données sous [cardinalité des métriques](/glossary/metric-cardinality).

## Une idée plus ancienne qu'OpenTelemetry

Syslog dispose de cela depuis 2009. La RFC 5424 définit une partie `STRUCTURED-DATA`, qui permet à un message de porter `[exampleSDID@32473 iut="3" eventID="1011"]` à côté de son texte. Les [logs OpenTelemetry](/glossary/opentelemetry-logs) sont le modèle commun actuel, avec des attributs typés et des numéros de sévérité.

## Dans Bilis

Les champs envoyés comme attributs OTLP, ou dans `context` sur l'endpoint JSON simple, sont stockés comme attributs et se filtrent avec `@order_id:41902` ou `@duration_ms:>2000`. Les valeurs d'attributs sont stockées comme du texte et comparées comme des nombres quand vous utilisez `>` ou `<`. Du JSON envoyé comme chaîne dans le message reste du texte et n'est pas décomposé : répartissez donc les champs avant l'envoi. La [référence de la recherche](/docs/reference/log-search) énumère les opérateurs.

## Sources

- [RFC 8259](https://www.rfc-editor.org/rfc/rfc8259), IETF (en anglais) : le format d'échange de données JSON.
- [RFC 5424](https://www.rfc-editor.org/rfc/rfc5424), IETF (en anglais) : le protocole syslog et `STRUCTURED-DATA`.
- [Trace context in non-OTLP log formats](https://opentelemetry.io/docs/specs/otel/compatibility/logging_trace_context/), spécification d'OpenTelemetry (en anglais) : les noms de champs `trace_id` et `span_id`.
- [logfmt](https://brandur.org/logfmt), brandur.org (en anglais) : le format clé-valeur et son origine chez Heroku.
