---
title: Bilis braqué sur lui-même : quatre bugs en un après-midi
description: Instrumenter Bilis avec OpenTelemetry pour qu'il stocke ses propres traces, et les bugs visibles seulement quand un backend de traçage est lui-même tracé.
date: 2026-08-31
author: Samuel Vrablik
updated: 2026-12-21
answer: Bilis est une application Laravel qui stocke des traces OpenTelemetry, et il s'envoie désormais ses propres spans. Cela a révélé quatre problèmes en un après-midi : un en-tête d'autorisation dont le SDK PHP ne décode jamais l'encodage URL, des exports protobuf auxquels il répondait en JSON, un pool de workers bloqué par des exports synchrones et une même application apparaissant comme deux services.
faq:
  - q: Comment ajouter le traçage OpenTelemetry à Laravel sans extension PECL ?
    a: Utilisez keepsuit/laravel-opentelemetry. Il instrumente à travers les événements et le conteneur de Laravel : il n'a donc pas besoin d'ext-opentelemetry, et il reconnaît Octane, Horizon et les workers de files d'attente. Le paquet officiel open-telemetry/opentelemetry-auto-laravel, lui, exige l'extension.
  - q: Pourquoi mon exportateur OpenTelemetry PHP reçoit-il un 401 avec une clé correcte ?
    a: Probablement à cause de l'encodage de l'en-tête. OTEL_EXPORTER_OTLP_HEADERS est censé être encodé en URL, mais le SDK PHP ne décodait pas %20 lors de nos tests : le serveur recevait donc Bearer%20 et le rejetait. Avec Bilis, envoyez plutôt la clé dans x-bilis-key, dont la valeur ne contient pas d'espace.
  - q: Comment empêcher un backend de traçage de tracer ses propres requêtes d'ingestion ?
    a: Excluez de l'instrumentation du serveur HTTP le chemin vers lequel l'exportateur écrit. Sinon, chaque export crée des spans, qui sont exportés, ce qui crée d'autres spans. Bilis exclut api/v1/traces pour cette raison, et ses autres routes d'ingestion ainsi que le contrôle de santé pour éviter le bruit.
---

> **Mise à jour du 21 décembre 2026 :** cet article dit que les métriques sont hors
> du périmètre de Bilis et n'y entreront jamais. C'était une erreur : depuis
> septembre 2026, Bilis stocke aussi les
> [métriques OTLP](/docs/ingestion/metrics). Par défaut, il ne s'exporte toujours
> pas ses propres métriques, ce qui est désormais un choix et non une limitation.

Bilis stocke des [traces](/glossary/distributed-tracing). Bilis est une application Laravel. La chose
évidente à faire est qu'il s'envoie ses propres spans, et jusqu'à cette semaine
il ne le faisait pas.

La mise en place a pris une vingtaine de minutes. Le reste de l'après-midi est
passé sur quatre problèmes qu'une application Laravel normale ne rencontrerait
jamais, parce qu'une application Laravel normale n'est pas aussi celle qui reçoit
les spans. Deux d'entre eux se sont révélés être des bugs de Bilis livrés depuis
des semaines, et l'un d'eux a brièvement mis le site local hors service.

## Quelle bibliothèque

Il existe deux vraies options pour Laravel, et la question décisive est de savoir
si vous pouvez installer une extension PECL.

Le paquet officiel `open-telemetry/opentelemetry-auto-laravel` exige
`ext-opentelemetry`. C'est acceptable sur une machine que vous maîtrisez et
désagréable dans un conteneur : cela ajoute une étape de compilation au
Dockerfile et transforme une mise à jour de PHP en reconstruction. C'est la même
objection qui a
[tenu une bibliothèque protobuf hors du chemin d'ingestion](/blog/no-protobuf-library).

`keepsuit/laravel-opentelemetry` n'a besoin d'aucune extension. Il instrumente à
travers les événements et le conteneur de Laravel, couvre plus de terrain
(Livewire, vues, commandes de console, une vraie API de spans manuels) et — c'est
ce qui tranche vraiment — détecte Octane, Horizon et les workers de files
d'attente, ce qui détermine si les spans d'un processus de longue durée sont un
jour envoyés. Bilis se déploie sur Octane/FrankenPHP. Ce sera donc celui-là.

## Actif par défaut dans le paquet, sur demande dans Bilis

La première chose qu'a faite le paquet après `composer require` a été d'afficher
une stack trace.

Puis une autre. Il est livré activé, avec un exportateur qui pointe par défaut
vers `localhost:4318` et un exportateur de **métriques** réglé par défaut sur
`otlp`. Rien n'écoutait sur 4318 : le meter provider réessayait donc trois fois à
chaque requête, puis s'arrêtait bruyamment. Les métriques sont explicitement hors
du périmètre de Bilis ; elles n'ont nulle part où aller et n'en auront jamais.

Pour une application que les gens auto-hébergent, « activé par défaut, pointé
vers un collector que vous n'avez sans doute pas » est la mauvaise approche. Elle
est donc inversée :

```php
'disabled' => filter_var(
    env(Variables::OTEL_SDK_DISABLED, env(Variables::OTEL_EXPORTER_OTLP_ENDPOINT) === null),
    FILTER_VALIDATE_BOOLEAN
),
```

Pas d'endpoint, pas de SDK. C'est le même contrat que celui du canal de logs
`bilis` — configuré ou inerte, jamais à moitié actif et en train de se plaindre.
Les métriques et les logs OTLP utilisent tous deux par défaut l'exportateur
`null` : les logs partent déjà par le canal Monolog, et les exporter deux fois
stockerait chaque ligne sous deux noms de service.

## La boucle qu'il faut exclure

Voici le problème propre à l'instrumentation d'un backend de traçage.

L'exportateur envoie les spans par un POST vers `/api/v1/traces`. Ce POST est une
requête HTTP entrante comme une autre, et l'instrumentation du serveur HTTP la
trace. Cela produit des spans. Ces spans sont exportés, par un POST vers
`/api/v1/traces`.

Cela ne converge pas, et il n'y a pas besoin de trafic pour démarrer — une seule
requête suffit à l'amorcer. Le chemin vers lequel l'exportateur écrit est donc
exclu de l'instrumentation qui le tracerait :

```php
'excluded_paths' => [
    'api/v1/traces',   // recursion
    'api/v1/logs',     // volume
    'api/v1/ingest',
    '*/envelope',
    '*/store',
    'up',              // the healthcheck, forever, whether anyone is using this or not
],
```

Seule la première ligne relève de l'exactitude. Pour les autres, c'est que les
routes d'ingestion sont le chemin critique du produit et noieraient la liste des
traces sous des copies d'elles-mêmes.

Bon à savoir : exclure le chemin suffit, mais uniquement parce que les autres
instrumentations vérifient `Tracer::traceStarted()` avant d'enregistrer. Celles
des requêtes SQL et du cache se rattachent à une trace existante au lieu d'en
commencer une. Si elles créaient leurs propres spans racines, exclure le chemin
HTTP n'aurait pas suffi, car authentifier la clé d'API de cette requête exécute
une requête SQL.

## Bug n° 1 : l'en-tête encodé en URL, sauf quand il ne l'est pas

Tout était configuré et pointé vers l'instance locale, et chaque export revenait
avec un `401`.

`OTEL_EXPORTER_OTLP_HEADERS` est spécifié comme encodé en URL, et c'est pourquoi
tous les documents du monde écrivent le jeton bearer sous la forme
`Authorization=Bearer%20token`. Le Collector le décode. Le SDK Go le décode. Le
`MapParser` du SDK PHP découpe sur `,` et `=`, retire les espaces autour et
renvoie le résultat — sans le moindre `urldecode`. Il envoie donc la chaîne
littérale `Bearer%20bilis_...`, qui n'est pas un jeton bearer, et la panne se
présente comme une mauvaise clé.

La documentation de Bilis elle-même disait aux gens de l'écrire ainsi.

La correction n'est pas de documenter l'exception. C'est de ne plus avoir besoin
d'un caractère encodé : Bilis accepte la clé dans `X-Bilis-Key` aussi bien que
dans `Authorization`, et cette valeur ne contient pas d'espace.

```bash
OTEL_EXPORTER_OTLP_HEADERS=x-bilis-key=bilis_your_key_here
```

Correct dans tous les SDK, avec ou sans décodage d'URL, entre guillemets ou non.

## Bug n° 2 : répondre à du protobuf par du JSON

Les exports étaient autorisés, et chacun journalisait désormais `Error occurred during parsing:
Unexpected wire type.`

Les spans étaient dans ClickHouse. L'insertion était bonne. Ce qui clochait,
c'était la _réponse_ : OTLP/HTTP est symétrique, et un export protobuf doit
recevoir en réponse un `ExportTraceServiceResponse` en protobuf. Bilis répondait
en JSON à tous les exports, quel que soit le format reçu. Les clients analysaient `{}` comme
un message protobuf et signalaient une erreur de format binaire après chaque lot
réussi.

C'était livré depuis des semaines et rien ne l'avait repéré, parce que c'est
invisible du côté du serveur. Bilis stockait les données, renvoyait 200 et
n'inscrivait rien dans ses logs. La plainte n'existe que dans le log du client —
vous ne la trouvez donc que si vous êtes aussi le client.

Le corriger demandait un encodeur, ce qui semble pire que ça ne l'est. Le schéma
de la réponse tient en deux champs, et les _numéros_ de champ sont les mêmes pour
les deux signaux :

```
ExportTraceServiceResponse { partial_success = 1 }
ExportTracePartialSuccess  { rejected_spans = 1 (int64), error_message = 2 (string) }
```

Une centaine de lignes, écrites à la main, assorties au décodeur déjà en place.
Le détail à retenir : un succès complet fait **zéro octet**. Proto3 omet les
champs qui ont leur valeur par défaut, et une réponse sans succès partiel est
donc le message vide. C'est la forme transmise sur le réseau, pas un raccourci —
c'est ce qu'envoie le Collector.

## Bug n° 3, en quelque sorte : le 502 que j'ai provoqué

Puis le site local s'est mis à renvoyer des 502, et le log de nginx était plein de
connexions refusées au socket PHP.

Rien n'avait planté. Le pool de workers était en interblocage (deadlock), et la
raison mérite d'être dite clairement, car elle concerne quiconque exporte de la
télémétrie depuis PHP vers quelque chose sur le même hôte :

> L'export s'exécute de façon synchrone à la fin d'une requête, et il envoie un
> POST à un endpoint servi par le même pool de workers. Une requête ne peut donc
> pas libérer son worker tant qu'un _second_ worker n'a pas répondu à l'export.
> Chaque requête tracée en occupe deux.

Ajoutez une liste de traces rafraîchie toutes les cinq secondes, un petit pool
FPM et un export lent, et les workers passent leur temps à s'attendre les uns les
autres. Les valeurs par défaut du paquet — 10 secondes de délai, 3 nouvelles
tentatives — font qu'une seule destination défaillante peut retenir un worker
pendant trente secondes. Le symptôme est un 502 sur une application qui ne
contient aucun bug.

Les valeurs par défaut sont maintenant de trois secondes et une nouvelle
tentative. C'est le même arbitrage que `BilisHandler` fait déjà pour les logs, où
le délai est de deux secondes et où un lot qui ne peut pas être livré est
abandonné plutôt que mis en attente derrière la requête. La télémétrie ne vaut
jamais la latence d'un utilisateur. Si vous pouvez placer un Collector devant,
faites-le — le saut qui doit être rapide est alors un saut local.

## Bug n° 4 : une application, deux services

Tout fonctionnait. L'interface montrait deux services : `Bilis` avec les logs et
`bilis` avec les spans, filtrés séparément, sans rien pour les relier.

Le canal de logs se rabattait sur `APP_NAME` ; le SDK utilisait
`OTEL_SERVICE_NAME`. Une ligne dans `config/logging.php` —
`'service' => env('OTEL_SERVICE_NAME')` — et les deux signaux nomment la même
chose, avec le repli sur le nom de l'application intact pour une installation qui
envoie des logs et aucune trace.

## La partie qui était déjà juste

Relier une ligne de log à son span n'a rien demandé de nouveau, car le shipper
était déjà conçu pour cela : `BilisHandler` remonte `trace_id` et `span_id` depuis
le `extra` de Monolog vers les champs de premier niveau que lit l'endpoint
d'ingestion.

Le paquet peut injecter un trace id dans le contexte des logs, mais il ne partage
que le trace id, et par `Log::shareContext()`, qui est global et survit au span.
La documentation de Bilis décrivait déjà la meilleure version — un processor
Monolog qui appose les deux ids du span actif au moment où la ligne est écrite,
protégé par `isValid()` pour que les lignes écrites hors d'un span ne reçoivent
rien, plutôt qu'un id composé de zéros qui les relierait à toutes les autres
lignes du même genre.

Cette classe n'existait que dans la documentation. C'est maintenant
`App\Logging\AddTraceContext`, branchée sur le canal `bilis`, et la documentation
et l'application partagent une même implémentation.

## Un dernier piège

`ConsoleInstrumentation` est activé par défaut et sa liste `commands` est vide.
Cette liste est une **liste d'autorisation**. Activé avec une liste vide, il ne
trace rien, ce qui ressemble exactement à une instrumentation cassée. Bilis nomme
les commandes où une régression se manifeste par une planification qui prend
discrètement du retard plutôt que par une erreur : `autofix:scan`,
`autofix:verify` et les deux commandes ClickHouse.

## Ce que cela a vraiment apporté

Le choix de la bibliothèque a pris dix minutes et n'a jamais vraiment fait de
doute. Tout ce qui a suivi venait du même endroit : Bilis recevait correctement la
télémétrie et y répondait incorrectement, et aucune quantité de tests du côté
réception ne l'aurait montré, puisque le côté réception allait bien.

Deux bugs dans le chemin de réponse, une valeur par défaut dangereuse et une
erreur de documentation qui aurait coûté à chaque utilisateur de PHP une heure
sur un `401` — tous trouvés en étant le premier utilisateur de la chose.
