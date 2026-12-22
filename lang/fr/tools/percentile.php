<?php

return [
    'title' => 'Calculateur de percentiles : p50, p95 et p99',
    'description' => 'Calculez p50, p90, p95 et p99 à partir des buckets d\'un histogramme, voyez l\'erreur d\'interpolation et ce que cache le dernier bucket ouvert.',
    'heading' => 'Calculateur de percentiles pour histogrammes',
    'answer' => 'Un histogramme enregistre combien de valeurs sont tombées dans chaque bucket (intervalle), pas les valeurs elles-mêmes : ses p50, p90, p95 et p99 sont donc des estimations. Collez les bornes et les effectifs des buckets pour les obtenir : le calculateur trouve le bucket qui contient chaque rang et interpole à l\'intérieur, comme le fait Prometheus.',

    'fields' => [
        'bounds' => ['label' => 'Bornes des buckets', 'hint' => 'Bornes supérieures par ordre croissant, dans n\'importe quelle unité. Séparez-les par des virgules ou des espaces.'],
        'counts' => ['label' => 'Effectifs des buckets', 'hint' => 'Un effectif par bucket, non cumulé, plus un dernier pour tout ce qui dépasse la borne la plus haute.'],
    ],
    'submit' => 'Calculer',

    'result' => [
        'open' => 'Dans le bucket ouvert : la vraie valeur est supérieure à :lower, et l\'histogramme ne peut pas dire de combien.',
        'open_low' => 'Dans le premier bucket : la vraie valeur est inférieure ou égale à :upper, et rien ne dit de combien.',
        'between' => 'La vraie valeur est supérieure à :lower et ne dépasse pas :upper.',
        'observations' => '{1} :formatted observation dans :buckets buckets.|[2,*] :formatted observations dans :buckets buckets.',
        'bucket' => 'Bucket',
        'count' => 'Effectif',
        'cumulative' => 'Cumul',
        'above' => 'plus de :lower',
        'up_to' => 'jusqu\'à :upper',
        'range' => 'de :lower à :upper',
    ],

    'errors' => [
        'number' => 'L\'une des valeurs n\'est pas un nombre utilisable. Saisissez de simples nombres séparés par des virgules ou des espaces, avec un point pour les décimales.',
        'empty' => 'Saisissez au moins une borne de bucket.',
        'too_many' => 'Cela fait plus de :limit bornes. Fusionnez d\'abord des buckets voisins.',
        'order' => 'Les bornes doivent être en ordre croissant, chacune plus grande que la précédente.',
        'lengths' => 'Les deux listes ne correspondent pas. Avec :bounds bornes, il faut :expected buckets, car le dernier contient tout ce qui dépasse la borne la plus haute ; or il y a :counts effectifs.',
        'negative' => 'Un bucket ne peut pas avoir un effectif négatif.',
        'no_observations' => 'Tous les buckets sont vides : il n\'y a aucun percentile à lire.',
    ],

    'explainer' => [
        ['h2' => 'Comment lire un percentile sur un histogramme'],
        ['p' => 'Le p95 est la valeur que 95 % des observations ne dépassent pas. Avec 1 000 observations, c\'est la 950e. Un histogramme ne garde pas la 950e valeur, seulement le bucket où elle se trouve. Le calculateur additionne donc les effectifs jusqu\'à atteindre ce rang et suppose que les valeurs du bucket sont réparties uniformément.'],
        ['code' => 'formula'],
        ['p' => 'Dans l\'exemple par défaut, le p50 est au rang 500. Le premier bucket contient les rangs 1 à 600 et va de 0 à 100, donc l\'estimation est 100 × 500 / 600 = 83,3.'],
        ['h2' => 'De combien l\'estimation peut se tromper'],
        ['p' => 'D\'autant que le bucket est large. Si le p90 tombe dans un bucket allant de 250 à 500, la vraie valeur peut se trouver n\'importe où dans cet intervalle, quel que soit le nombre affiché. L\'estimation n\'est exacte que si le percentile tombe sur une borne. Pour qu\'un nombre qui déclenche une alerte soit fiable, placez une borne de bucket sur le seuil lui-même.'],
        ['h2' => 'Le dernier bucket, ouvert'],
        ['p' => 'Le dernier bucket n\'a pas de borne supérieure : il n\'y a rien vers quoi interpoler. Ce calculateur, comme la fonction <a href="https://prometheus.io/docs/prometheus/latest/querying/functions/#histogram_quantile"><code>histogram_quantile</code></a> de Prometheus, renvoie alors la borne la plus haute. Un p99 posé sur votre borne la plus haute et qui ne bouge jamais signifie que les requêtes les plus lentes dépassent l\'histogramme : ajoutez des buckets plus grands.'],
        ['h2' => 'Les buckets de Prometheus sont cumulatifs'],
        ['p' => 'Une série <code>_bucket</code> de Prometheus compte tout jusqu\'à son label <code>le</code>. Il faut donc d\'abord transformer <code>600, 850, 950, 990, 1000</code> en <code>600, 250, 100, 40, 10</code> : soustrayez de chaque effectif le précédent. Les <code>bucketCounts</code> d\'OpenTelemetry donnent déjà un effectif par bucket et se collent tels quels.'],
        ['h2' => 'Les percentiles dans Bilis'],
        ['p' => '<a href=":home">Bilis</a> trace les p50, p95 et p99 de tout histogramme OpenTelemetry avec le code de cette page : les deux concordent donc. Il additionne d\'abord les buckets de toutes les séries, puis lit le percentile. Voir <a href=":metrics">l\'envoi de métriques</a>.'],
    ],

    'faq' => [
        ['q' => 'Comment calculer le p95 à partir des buckets d\'un histogramme ?', 'a' => 'Multipliez l\'effectif total par 0,95 pour obtenir un rang, puis additionnez les effectifs des buckets jusqu\'à l\'atteindre. Le p95 se trouve dans ce bucket. Estimez-le par interpolation linéaire : borne inférieure + largeur du bucket × (rang − effectif avant le bucket) ÷ effectif du bucket.'],
        ['q' => 'Pourquoi mon p99 affiche-t-il toujours le même nombre ?', 'a' => 'C\'est probablement la borne de bucket la plus haute. Quand le p99 tombe dans le bucket ouvert au-dessus de cette borne, l\'histogramme n\'a pas de limite supérieure vers laquelle interpoler, et des outils comme Prometheus renvoient la borne elle-même. Ajoutez des buckets plus grands jusqu\'à ce que moins de 1 % des valeurs dépassent la dernière borne.'],
        ['q' => 'Peut-on faire la moyenne des percentiles de plusieurs serveurs ?', 'a' => 'Non. La moyenne de deux p95 n\'est pas le p95 du trafic combiné, car elle ignore combien de requêtes chaque serveur a traitées et comment elles étaient réparties. Additionnez les effectifs des histogrammes, bucket par bucket, et lisez le percentile sur la somme.'],
        ['q' => 'Quelle est la différence entre p50, p95 et p99 ?', 'a' => 'Le p50 est la médiane : la moitié des valeurs lui sont inférieures ou égales. Le p95 écarte les 5 % les plus lents, et le p99 le 1 % le plus lent. Pour la latence, le p50 décrit une requête typique, tandis que p95 et p99 décrivent les requêtes lentes que les moyennes cachent.'],
        ['q' => 'Quelle est la précision d\'un percentile tiré d\'un histogramme ?', 'a' => 'Il est d\'autant plus précis que le bucket où il tombe est étroit. La vraie valeur se trouve quelque part entre les bornes de ce bucket, et le nombre interpolé suppose une répartition uniforme que les latences réelles ont rarement. Des buckets étroits autour des valeurs qui vous importent réduisent l\'erreur.'],
    ],
];
