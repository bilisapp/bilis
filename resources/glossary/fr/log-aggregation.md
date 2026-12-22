---
term: Agrégation de logs
title: Qu'est-ce que l'agrégation de logs ?
description: L'agrégation de logs réunit les logs de tous vos serveurs et services en un seul endroit consultable. Les étapes, un exemple et le coût de s'en passer.
answer: L'agrégation de logs (log aggregation), ou centralisation des logs, consiste à collecter les logs de chaque serveur, conteneur et service dans un stockage central, où ils partagent un même format et se consultent ensemble. Elle comporte en général quatre étapes : la collecte, le transport, la normalisation et le stockage. Elle évite de se connecter à chaque machine pour lire ses fichiers.
updated: 2026-12-21
related: structured-logging, log-retention, opentelemetry-logs
resources: /tools/otel-collector-config, /tools/log-cost-calculator, /docs/ingestion/server-agent, /docs/ingestion/shippers
faq:
  - q: Quelle est la différence entre agrégation et gestion des logs ?
    a: L'agrégation est la partie qui amène les logs de nombreuses sources en un même endroit et dans un même format. La gestion des logs (log management) est plus large et couvre aussi leur durée de conservation, qui peut les lire, comment ils sont analysés et comment ils sont éliminés. L'agrégation en est en général la première étape.
  - q: L'agrégation de logs est-elle utile avec un seul serveur ?
    a: Souvent non pour la recherche, car journalctl ou grep sont rapides sur une seule machine. Elle reste utile dans deux cas, à savoir quand le serveur lui-même tombe en panne et emporte ses fichiers de log, et quand les conteneurs sont remplacés à chaque déploiement et que leur sortie disparaît avec eux.
  - q: Une application doit-elle envoyer ses logs directement ou les écrire sur stdout ?
    a: Les deux fonctionnent. Écrire sur stdout garde l'application simple et laisse la plateforme acheminer le flux, comme le recommande la méthode twelve-factor. L'envoi direct depuis la bibliothèque de logs préserve la structure et les trace ids sans analyse de texte. Si vous envoyez directement, gardez une copie locale pour qu'une panne réseau ne fasse pas perdre de lignes.
---

Une requête qui touche trois services laisse des indices à trois endroits. L'agrégation de logs les place côte à côte, dans l'ordre chronologique, pour qu'une seule recherche les trouve.

## À quoi cela ressemble en pratique

Un client signale que la commande 41902 a échoué. Ces lignes se trouvent sur trois hôtes différents :

```text
web-1      10:00:00.118 INFO  gateway   POST /checkout order=41902
app-3      10:00:00.131 WARN  payments  provider timeout, retry 1 order=41902
app-3      10:00:02.140 ERROR payments  provider timeout, giving up order=41902
worker-2   10:00:02.155 INFO  mailer    queued "payment failed" order=41902
```

Sans agrégation, vous devez savoir quels hôtes étaient concernés, avoir accès à tous et fusionner leurs sorties à l'œil. Avec elle, une recherche de `41902` renvoie les quatre lignes dans cet ordre. Il s'écoule 2,037 secondes de la première à la dernière, et l'écart entre les deux lignes `payments` montre où est passé l'essentiel de ce temps.

## Les quatre étapes

| Étape                 | Ce qui se passe                                                               | Ce qui peut mal tourner                                     |
| --------------------- | ----------------------------------------------------------------------------- | ----------------------------------------------------------- |
| Collecte              | Un agent suit les fichiers ou le journal, ou l'application envoie directement | Des conteneurs s'arrêtent avant que leur sortie soit lue    |
| Transport             | Des lots voyagent sur le réseau, avec de nouvelles tentatives                 | Pas de tampon sur disque : une panne fait perdre des lignes |
| Normalisation         | Horodatages, niveaux et champs sont ramenés à une même forme                  | Les heures locales sans fuseau se trient mal                |
| Stockage et recherche | Les logs sont indexés, interrogés et expirés                                  | Le volume grossit jusqu'à remplir le disque                 |

La normalisation est l'étape que les équipes sautent volontiers, puis regrettent. Si un service écrit `WARNING`, un autre `warn` et un troisième `4`, aucun filtre ne trouve les trois. Les [logs structurés](/glossary/structured-logging) à la source suppriment l'essentiel de ce travail, et le [tableau des niveaux de log](/tools/log-levels) couvre le reste.

## Par rapport à la lecture des fichiers sur l'hôte

|                          | Fichiers sur chaque hôte        | Logs agrégés                                     |
| ------------------------ | ------------------------------- | ------------------------------------------------ |
| Recherche entre services | Un hôte à la fois               | Une seule requête                                |
| Après la perte d'un hôte | Les logs disparaissent avec lui | Les lignes déjà envoyées subsistent              |
| Contrôle d'accès         | Accès shell à la production     | Accès à l'outil de logs                          |
| Délai                    | Aucun                           | En général l'intervalle d'envoi des lots         |
| Coût supplémentaire      | Aucun                           | Du stockage, du réseau et un système à exploiter |

La colonne de droite n'est pas gratuite. Un stockage central est un système de plus qui peut tomber en panne : gardez donc une courte copie locale des logs importants.

## Un mot à double sens

Dans les documents de sécurité, _agrégation_ peut désigner autre chose. Le guide de gestion des logs du NIST définit l'**agrégation d'événements** (event aggregation) comme le regroupement d'entrées similaires en une seule entrée assortie d'un nombre, par exemple en ramenant mille lignes issues d'un même balayage de ports à une seule. Cela réduit le volume en écartant du détail. L'agrégation de logs au sens de cette page garde chaque ligne et ne change que l'endroit où elle se trouve.

## Dans Bilis

Bilis est un stockage central de ce type. Il reçoit des logs en [OTLP](/glossary/otlp), par un endpoint JSON simple, par un canal de logs Laravel ou par un [agent Linux](/docs/ingestion/server-agent) qui lit le journal systemd. Il fonctionne sur un seul nœud, sans réplication ni sauvegardes intégrées : son volume doit donc être sauvegardé comme n'importe quelle autre base de données. Pour estimer le disque nécessaire, utilisez le [calculateur de volume de logs](/tools/log-cost-calculator).

## Sources

- [Guide to Computer Security Log Management, SP 800-92](https://nvlpubs.nist.gov/nistpubs/Legacy/SP/nistspecialpublication800-92.pdf), NIST (en anglais) : l'infrastructure de gestion des logs et la définition de l'agrégation d'événements.
- [The Twelve-Factor App: Logs](https://12factor.net/logs) : les logs comme flux d'événements acheminés par l'environnement.
- [OpenTelemetry logging](https://opentelemetry.io/docs/specs/otel/logs/), spécification d'OpenTelemetry (en anglais) : la collecte depuis des fichiers et l'envoi direct.
