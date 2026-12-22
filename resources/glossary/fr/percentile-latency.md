---
term: Latence en percentiles
title: Que signifient les latences p50, p95 et p99 ?
description: Une latence en percentile est le temps de réponse que ne dépasse pas une part donnée des requêtes. Calculer p50, p95 et p99, et pourquoi ne pas les moyenner.
answer: Une latence en percentile, ou centile (percentile latency), est le temps de réponse qu'une part donnée des requêtes n'a pas dépassé. Un p95 de 300 ms signifie que 95 % des requêtes se sont terminées en 300 ms ou moins, et que 5 % ont pris plus longtemps. Le p50 décrit une requête typique, tandis que p95 et p99 décrivent la traîne lente que cache une moyenne.
updated: 2026-12-21
related: distributed-tracing, metric-cardinality, metric-temporality
resources: /tools/percentile-calculator, /tools/uptime-calculator, /docs/ingestion/metrics
faq:
  - q: Quelle est la différence entre une latence p95 et p99 ?
    a: Le p95 est le temps que 95 % des requêtes ne dépassent pas : 1 sur 20 est donc plus lente. Le p99 n'en laisse de côté que 1 sur 100. Le p99 montre des problèmes plus rares mais demande plus de trafic pour avoir un sens, car avec 100 requêtes il dépend d'une ou deux d'entre elles. Beaucoup d'équipes surveillent les deux.
  - q: Peut-on faire la moyenne des p99 de plusieurs serveurs ?
    a: Non. Une moyenne de percentiles n'est pas le percentile de l'ensemble des requêtes, car elle ignore combien chaque serveur en a traité et comment elles étaient réparties. Réunissez plutôt les données sous-jacentes, soit les durées brutes, soit des buckets d'histogramme aux mêmes bornes, et calculez le percentile sur le résultat.
  - q: Pourquoi ma latence moyenne est-elle plus élevée que ma médiane ?
    a: La distribution des latences est en général asymétrique. Aucune requête ne peut durer moins de zéro, mais quelques-unes peuvent durer très longtemps, et celles-ci tirent la moyenne vers le haut sans déplacer la médiane. Une moyenne nettement supérieure au p50 est le signe d'une traîne lente : regardez ensuite le p95 et le p99.
---

Dix requêtes, triées par durée en millisecondes :

```text
42  45  47  48  50  52  55  60  95  1900
```

La moyenne est de 239,4 ms. Aucune requête n'a duré un temps approchant : neuf se sont terminées en moins de 100 ms, et une a pris près de deux secondes. Les percentiles décrivent les mêmes données sans inventer de valeur.

## Comment en calculer un

La méthode du rang le plus proche est la plus simple. Triez les valeurs, multipliez leur nombre par le percentile, arrondissez au supérieur et prenez la valeur à cette position.

| Percentile    | Position parmi 10 valeurs | Résultat | Signification                                                |
| ------------- | ------------------------- | -------- | ------------------------------------------------------------ |
| p50 (médiane) | 5e                        | 50 ms    | La moitié des requêtes ont été aussi rapides ou plus rapides |
| p90           | 9e                        | 95 ms    | 1 sur 10 a été plus lente                                    |
| p95           | 9,5, arrondi au 10e       | 1 900 ms | La traîne est visible                                        |
| p99           | 9,9, arrondi au 10e       | 1 900 ms | Encore la même requête                                       |

Les deux dernières lignes montrent une limite. Avec dix échantillons, p95 et p99 sont tout simplement le maximum. Un p99 a besoin de bien plus de cent requêtes dans la fenêtre avant de dire autre chose que le maximum. D'autres méthodes interpolent entre des valeurs voisines : deux outils peuvent donc donner des chiffres légèrement différents pour les mêmes données. Vous pouvez essayer vos propres valeurs dans le [calculateur de percentiles](/tools/percentile-calculator).

## Pourquoi on ne peut pas moyenner des percentiles

Deux serveurs, l'un avec un p99 de 20 ms, l'autre avec un p99 de 2 000 ms. La moyenne est de 1 010 ms. Voici ce que peut être le vrai p99 de l'ensemble, en supposant que toutes les requêtes d'un même serveur ont pris le même temps :

| Requêtes sur le serveur rapide | Requêtes sur le serveur lent | Moyenne des deux p99 | Vrai p99 |
| ------------------------------ | ---------------------------- | -------------------- | -------- |
| 9 950                          | 50                           | 1 010 ms             | 20 ms    |
| 9 800                          | 200                          | 1 010 ms             | 2 000 ms |

Le chiffre moyenné est identique sur les deux lignes, et faux sur les deux. Il en va de même si vous moyennez dans le temps le p99 d'un seul serveur.

## Les percentiles tirés d'histogrammes

Stocker chaque durée coûte cher : les systèmes de métriques comptent donc les requêtes par buckets (intervalles), et les buckets peuvent s'additionner. Prenons 1 000 requêtes :

| Bucket            | Requêtes | Total cumulé |
| ----------------- | -------- | ------------ |
| jusqu'à 100 ms    | 900      | 900          |
| de 100 à 250 ms   | 80       | 980          |
| de 250 à 500 ms   | 15       | 995          |
| de 500 à 1 000 ms | 5        | 1 000        |

Le p95 est la requête numéro 950, soit la 50e sur 80 du deuxième bucket. En supposant une répartition uniforme à l'intérieur, l'estimation est 100 + 150 × 50/80 = 193,75 ms. La vraie valeur peut se trouver n'importe où entre 100 et 250 ms. Les bornes des buckets déterminent la précision : placez-en une sur le seuil qui vous importe.

## De petits pourcentages, beaucoup d'utilisateurs

La traîne touche plus de monde que son nom ne le suggère. _The Tail at Scale_, de Google, donne l'exemple d'une page qui attend 100 serveurs en parallèle, chacun lent 1 % du temps. La probabilité qu'au moins un soit lent est 1 − 0,99¹⁰⁰, soit 63 %. Le cas rare pour un serveur est le cas normal pour l'utilisateur.

Pour savoir _pourquoi_ la traîne est lente, ouvrez une requête lente avec le [traçage distribué](/glossary/distributed-tracing). Séparez aussi les requêtes en échec, car des erreurs rapides font paraître la latence meilleure qu'elle ne l'est.

## Dans Bilis

Bilis affiche p50, p95 et p99 pour les métriques de type histogramme, en fusionnant d'abord les buckets puis en interpolant comme ci-dessus. Les quantiles calculés par le client, comme dans une métrique de type summary, ne peuvent pas être fusionnés exactement et sont signalés comme approximatifs. Pour les traces, il calcule les percentiles à partir des durées des spans avec un algorithme approximatif. Le [guide des métriques](/docs/ingestion/metrics) indique comment chaque type de métrique est représenté.

## Sources

- [Service Level Objectives](https://sre.google/sre-book/service-level-objectives/) et [Monitoring Distributed Systems](https://sre.google/sre-book/monitoring-distributed-systems/), livre SRE de Google (en anglais) : des percentiles plutôt que des moyennes, et la séparation des requêtes en échec.
- [The Tail at Scale](https://cacm.acm.org/research/the-tail-at-scale/), Communications of the ACM, 2013 (en anglais) : l'exemple des 100 serveurs.
- [Histograms and summaries](https://prometheus.io/docs/practices/histograms/), documentation de Prometheus (en anglais) : agrégation et erreurs d'estimation.
