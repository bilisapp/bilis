---
term: Traçage distribué
title: Qu'est-ce que le traçage distribué ?
description: Le traçage distribué suit une requête à travers tous les services qu'elle touche. Propagation du contexte, échantillonnage et exemple de cascade commenté.
answer: Le traçage distribué (distributed tracing) est une méthode qui consiste à suivre une même requête à travers plusieurs services. Chaque service enregistre des opérations chronométrées et transmet au suivant un trace ID commun. Un backend de traçage réunit ces enregistrements en une seule chronologie, qui montre quel service a été lent, lequel a échoué et pourquoi.
updated: 2026-12-21
related: span, opentelemetry-logs, percentile-latency
resources: /tools/traceparent, /docs/ingestion/traces
faq:
    - q: Quelle est la différence entre le traçage distribué et les logs ?
      a: Les logs enregistrent des événements individuels, écrits chacun de leur côté. Le traçage distribué enregistre des opérations avec un début, une fin et un parent, toutes rattachées à une requête par un trace ID. Le traçage montre la structure et la durée d'une requête, tandis que les logs expliquent ce qui s'est passé à un moment donné. Inscrire le trace ID dans chaque ligne de log relie les deux.
    - q: Faut-il des microservices pour tirer parti du traçage distribué ?
      a: Non. Une seule application qui appelle une base de données, un cache et une API externe a déjà assez de pièces mobiles. Une trace montre la part de chaque appel dans une requête lente et rend faciles à voir des schémas comme une requête SQL répétée dans une boucle. Chaque service supplémentaire rend le traçage plus utile.
    - q: Pourquoi manque-t-il des services dans certaines de mes traces ?
      a: La cause habituelle est une propagation du contexte rompue. Si un service, un proxy ou une file d'attente ne transmet pas l'en-tête traceparent, le service suivant commence une nouvelle trace. Les autres causes sont un service non instrumenté, des services qui prennent des décisions d'échantillonnage différentes et un exportateur qui échoue avant la fin du processus.
---

Une stack trace montre comment un processus est arrivé à une erreur. Le traçage distribué fait de même pour une requête qui traverse des processus, des machines et des files d'attente, là où aucun processus ne connaît à lui seul toute l'histoire.

L'unité qu'il enregistre est le [span](/glossary/span), une opération chronométrée. Cette autre page décrit ce que contient un span. Celle-ci explique comment des services distincts en viennent à décrire la même requête, et ce que vous pouvez lire dans le résultat.

## Lire une trace

Voici une requête de checkout qui a duré 840 ms, dessinée en cascade :

```text
gateway    POST /checkout          |████████████████████████████| 840 ms
checkout     create order           |███████████████████████████| 810 ms
postgres       INSERT orders        |█|                            22 ms
payments       charge card            |████████████████████████|  730 ms
bank API         POST /authorize      |███████████████████████|   702 ms
```

L'appelant a attendu 840 ms, dont 702 ms, soit environ 84 %, à attendre l'API de la banque. Aucun travail sur la requête SQL n'aurait aidé : la supprimer entièrement fait gagner 22 ms. La latence moyenne par service ne vous l'aurait pas dit, car tous les services au-dessus de l'appel à la banque paraissent lents eux aussi.

## Comment les services partagent une même trace

Le lien se fait par la **propagation du contexte**. Quand la passerelle appelle checkout, elle envoie son trace ID et son propre span ID avec la requête. Checkout réutilise le trace ID et enregistre le span de la passerelle comme parent du sien.

Sur HTTP, le support standard est l'en-tête W3C `traceparent`. Le [décodeur traceparent](/tools/traceparent) l'explique champ par champ. Les mêmes valeurs doivent traverser les files de messages et les tâches en arrière-plan, en général sous forme de métadonnées du message. Tout ce qui les perd coupe la trace en deux.

## L'échantillonnage

Enregistrer chaque requête peut coûter plus que cela ne rapporte : beaucoup de systèmes n'en gardent donc qu'une partie. L'article Dapper de Google rapporte que garder une trace sur 1 024 fournissait encore des données suffisantes pour les services à fort volume, et que les services à faible trafic pouvaient manquer des événements importants à ce taux.

|                                 | Head sampling (en tête)                          | Tail sampling (en queue)                                                   |
| ------------------------------- | ------------------------------------------------ | -------------------------------------------------------------------------- |
| Moment de la décision           | Le plus tôt possible, en général au premier span | Une fois arrivés tous les spans ou presque                                 |
| Peut garder toutes les erreurs  | Non, l'issue n'est pas encore connue             | Oui                                                                        |
| Peut garder les requêtes lentes | Non                                              | Oui                                                                        |
| État requis                     | Aucun                                            | Doit conserver les spans jusqu'à la décision                               |
| Bon choix par défaut pour       | Un coût simple et prévisible                     | Des taux d'erreur faibles que vous ne pouvez pas vous permettre de manquer |

Avec le head sampling, la décision voyage elle aussi dans l'en-tête, afin que les services en aval gardent ou écartent les mêmes traces. Si chaque service décidait de son côté, la plupart des traces conservées seraient incomplètes.

## Ce que le traçage ne fait pas

Une trace explique une requête. Elle ne vous dit pas combien d'utilisateurs ont été touchés, question qui relève de métriques comme la [latence en percentiles](/glossary/percentile-latency). Elle ne contient aussi que ce qui a été instrumenté : le temps passé dans du code non instrumenté apparaît comme un vide à l'intérieur du parent.

## Dans Bilis

Bilis dessine chaque trace en cascade et relie, dans les deux sens, un span et les lignes de log qui portent son trace ID. Il n'échantillonne pas côté serveur : tout échantillonnage a lieu dans votre SDK ou votre Collector. Par défaut, les spans sont conservés 30 jours, et un résumé d'une ligne par trace 90 jours. La configuration par langage se trouve dans le [guide des traces](/docs/ingestion/traces).

## Sources

- [Trace Context](https://www.w3.org/TR/trace-context/), recommandation du W3C (en anglais) : l'en-tête `traceparent` et la définition d'une trace distribuée.
- [Context propagation](https://opentelemetry.io/docs/concepts/context-propagation/) et [Sampling](https://opentelemetry.io/docs/concepts/sampling/), documentation d'OpenTelemetry (en anglais).
- [Dapper, a Large-Scale Distributed Systems Tracing Infrastructure](https://research.google.com/archive/papers/dapper-2010-1.pdf), Google, 2010 (en anglais).
