---
term: Cardinalité des métriques
title: Qu'est-ce que la cardinalité d'une métrique ?
description: La cardinalité d'une métrique est le nombre de séries temporelles qu'elle crée. La calculer, la réduire, et pourquoi un label peut la multiplier par 10 000.
answer: La cardinalité d'une métrique (metric cardinality) est le nombre de séries temporelles uniques qu'elle produit, une pour chaque combinaison distincte des valeurs de ses labels ou attributs. Sa limite supérieure est le produit du nombre de valeurs que peut prendre chaque label. Une cardinalité élevée augmente le coût en mémoire, en stockage et en requêtes, quel que soit le trafic.
updated: 2026-12-21
related: metric-temporality, percentile-latency, structured-logging
resources: /docs/ingestion/metrics
faq:
    - q: À partir de quand la cardinalité d'une métrique est-elle élevée ?
      a: Cela dépend du système, mais Prometheus publie une recommandation. Elle conseille de garder la cardinalité d'une métrique sous 10 si possible, de limiter à une poignée les métriques qui dépassent ce chiffre et de chercher une autre solution quand l'une dépasse 100 ou pourrait atteindre cette taille. Le signe d'alerte le plus clair est un label dont les valeurs n'ont pas de limite.
    - q: Pourquoi ne pas utiliser les identifiants d'utilisateur comme labels de métriques ?
      a: Chaque utilisateur créerait une nouvelle série temporelle pour chaque combinaison des autres labels, et le nombre augmenterait tant que vous gagnez des utilisateurs. Dix mille utilisateurs multiplient par dix mille le pire cas d'une métrique. Inscrivez l'identifiant sur une ligne de log ou un span, où une valeur distincte de plus ne coûte presque rien.
    - q: La cardinalité augmente-t-elle avec le trafic ?
      a: Pas directement. Un compteur incrémenté un million de fois par minute reste une seule série temporelle et exporte un point de données par intervalle. La cardinalité augmente quand de nouvelles valeurs de labels apparaissent, par exemple de nouvelles routes, de nouveaux hôtes ou de nouveaux clients. Le trafic ne compte que lorsqu'il apporte des valeurs jamais vues.
---

Sur un graphique, une métrique semble être une seule chose, mais elle est stockée comme plusieurs. `http.server.requests` avec un label `method`, c'est une série pour `GET`, une autre pour `POST`, et ainsi de suite. La cardinalité est le nombre de ces séries.

## La calculer

Multipliez le nombre de valeurs que peut prendre chaque label :

| Label         | Valeurs distinctes | Produit cumulé |
| ------------- | ------------------ | -------------- |
| `method`      | 4                  | 4              |
| `route`       | 30                 | 120            |
| `status_code` | 6                  | 720            |
| `instance`    | 10                 | 7 200          |
| `user_id`     | 10 000             | 72 000 000     |

Les quatre premiers labels donnent au plus 7 200 séries. À raison d'un export par minute, cela fait 7 200 × 1 440 = 10 368 000 points de données par jour, ce qui reste gérable. Ajouter `user_id` porte la limite à 72 millions de séries.

C'est le pire cas. Les chiffres réels sont plus bas, car tous les utilisateurs n'appellent pas toutes les routes sur toutes les instances. La croissance reste dictée par le produit, et c'est pourquoi un seul label peut mettre à terre un stockage de métriques encore sain la veille.

Les histogrammes coûtent encore plus cher. Dans le format classique de Prometheus, chaque bucket est une série à part entière, plus une pour la somme et une pour le nombre d'observations : un histogramme de 12 buckets, `+Inf` compris, représente donc 14 séries par combinaison de labels.

## Quels labels sont sans risque

| Généralement sans risque         | Généralement risqué                                  |
| -------------------------------- | ---------------------------------------------------- |
| Méthode HTTP                     | Identifiant d'utilisateur, de commande ou de requête |
| Modèle de route : `/orders/{id}` | Chemin brut : `/orders/41902`                        |
| Code ou classe de statut         | Texte du message d'erreur                            |
| Région ou zone de disponibilité  | Adresse IP du client                                 |
| Nom de la file d'attente         | Instruction SQL complète                             |

Le test est de savoir si vous pouvez écrire aujourd'hui toutes les valeurs possibles. Si des utilisateurs, des clients ou des attaquants peuvent en inventer de nouvelles, le label n'a pas de limite. Le chemin brut est le piège le plus fréquent, parce qu'il paraît borné jusqu'à ce qu'un crawler demande des milliers d'URL qui n'existent pas.

## Ce qui se passe à la limite

Les SDK OpenTelemetry ont une soupape de sécurité. La spécification fixe une limite par défaut de 2 000 combinaisons d'attributs par métrique. Les mesures au-delà ne sont pas perdues, mais elles sont toutes réunies dans une seule série portant `otel.metric.overflow = true`. Le total reste juste, la répartition ne l'est plus. Si vous voyez cet attribut dans vos données, un label est hors de contrôle.

La limite s'applique à chaque instance de SDK. Cent processus de 2 000 séries chacun en envoient tout de même 200 000 au backend.

## La réduire

1. **Supprimez le label à la source.** Une vue (view) OpenTelemetry peut ne garder que les attributs que vous énumérez.
2. **Remplacez les valeurs par des groupes.** Utilisez le modèle de route au lieu du chemin, ou `5xx` au lieu de chaque code.
3. **Déplacez le détail vers un autre signal.** Placez l'identifiant d'utilisateur sur le [span](/glossary/span) ou dans une ligne de [log structuré](/glossary/structured-logging). Ceux-ci enregistrent des événements individuels, où des valeurs distinctes sont normales.

Ce qu'il ne faut pas faire, c'est retirer un label sur lequel reposent vos alertes. Si la question est « quelle région est en échec ? », `region` doit rester.

## Dans Bilis

Bilis stocke une ligne par point de données et ne fixe aucune limite de cardinalité à l'ingestion : un label incontrôlé coûte donc de l'espace disque et des graphiques plus lents. Un graphique lit au plus 500 séries et trace au plus 10 groupes, et il indique combien il en a laissé de côté. Le [guide des métriques](/docs/ingestion/metrics) contient une section de dimensionnement fondée sur le nombre de séries et l'intervalle d'export.

## Sources

- [Metric and label naming](https://prometheus.io/docs/practices/naming/) et [Instrumentation](https://prometheus.io/docs/practices/instrumentation/), documentation de Prometheus (en anglais) : les labels sans limite et les chiffres recommandés.
- [Metric types](https://prometheus.io/docs/concepts/metric_types/), documentation de Prometheus (en anglais) : les séries qui composent un histogramme classique.
- [Metrics SDK](https://opentelemetry.io/docs/specs/otel/metrics/sdk/), spécification d'OpenTelemetry (en anglais) : la limite de cardinalité par défaut et l'attribut de dépassement.
