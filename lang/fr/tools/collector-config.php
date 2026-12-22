<?php

return [
    'title' => 'Générateur de configuration OpenTelemetry Collector',
    'description' => 'Générez la configuration YAML d\'un OpenTelemetry Collector : logs, traces et métriques en OTLP/HTTP, limite mémoire, envoi par lots et file sur disque.',
    'heading' => 'Générateur de configuration OpenTelemetry Collector',
    'answer' => 'Ce générateur écrit une configuration complète d\'OpenTelemetry Collector, qui reçoit des logs, des traces et des métriques et les transmet à tout backend acceptant OTLP sur HTTP. Elle définit une limite mémoire, des lots au niveau de l\'exportateur, des nouvelles tentatives et une file d\'attente sur disque. La clé d\'API reste hors du formulaire : le fichier la lit dans une variable d\'environnement.',

    'fields' => [
        'endpoint' => ['label' => 'Endpoint OTLP/HTTP', 'hint' => 'L\'URL de base. L\'exportateur ajoute /v1/logs, /v1/traces et /v1/metrics. N\'y mettez jamais de clé.'],
        'signals' => 'Signaux',
        'signals_hint' => 'Aucune case cochée équivaut aux trois.',
        'signal' => ['logs' => 'Logs', 'traces' => 'Traces', 'metrics' => 'Métriques'],
        'receivers' => 'Récepteurs',
        'receivers_hint' => 'Aucune case cochée équivaut à OTLP.',
        'receiver' => [
            'otlp' => 'OTLP, depuis vos applications',
            'host_metrics' => 'Métriques de l\'hôte : CPU, mémoire, disque, réseau',
            'file_log' => 'Fichiers de log de cette machine',
        ],
        'listen' => 'OTLP accepte les données de',
        'listen_local' => 'Cette machine uniquement',
        'listen_all' => 'N\'importe quelle adresse',
        'memory' => ['label' => 'Limite mémoire (MiB)', 'hint' => 'Pour le tas (heap). Le processus a besoin d\'environ 50 MiB de plus.'],
        'batch' => ['label' => 'Taille des lots (éléments)', 'hint' => 'Logs, spans ou points de données. La valeur par défaut est 8 192.'],
        'flush' => ['label' => 'Envoyer après (ms)', 'hint' => 'Passé ce délai, un lot incomplet part quand même.'],
    ],
    'submit' => 'Générer',

    'result' => [
        'file' => 'config.yaml',
        'key' => 'Définissez <code class="font-mono text-foreground">:variable</code> dans l\'environnement du Collector. L\'absence de champ pour la clé sur cette page est volontaire : chaque résultat est un lien, et une clé placée dans un lien finit dans l\'historique du navigateur, les logs du serveur et les messageries.',
    ],

    'notes' => [
        'path' => 'L\'endpoint se terminait par le chemin d\'un signal, que l\'exportateur ajoute lui-même ; il a donc été retiré.',
        'grpc' => 'Le port 4317 est habituellement celui de gRPC, alors que ce fichier envoie de l\'OTLP sur HTTP, qui écoute en général sur 4318.',
        'plaintext' => 'L\'endpoint est en http simple : la clé d\'API traverserait le réseau sans chiffrement.',
        'signal' => 'Aucun des récepteurs choisis ne produit le signal :signal, qui n\'a donc pas de pipeline.',
        'receiver' => 'Le récepteur :receiver ne produit aucun des signaux choisis ; il a donc été écarté.',
        'nothing' => 'Aucun des récepteurs choisis ne produit un signal choisi : il n\'y a rien à générer. Ajoutez le récepteur OTLP ou un autre signal.',
    ],
    'errors' => [
        'endpoint' => 'Cet endpoint n\'est pas utilisable. Saisissez une URL http ou https simple, par exemple https://bilis.example.com/api, sans nom d\'utilisateur, paramètres de requête ni caractères spéciaux.',
    ],

    'explainer' => [
        ['h2' => 'Comment l\'exécuter'],
        ['p' => 'Le fichier est destiné à la distribution <em>contrib</em>, <code>otelcol-contrib</code>, version 0.151 ou plus récente. Les versions antérieures connaissent les mêmes composants sous les noms <code>otlphttp</code>, <code>hostmetrics</code> et <code>filelog</code>. Enregistrez-le sous <code>config.yaml</code>, vérifiez-le, puis démarrez le Collector avec la clé dans son environnement :'],
        ['code' => 'run'],
        ['p' => 'Le Collector doit pouvoir écrire dans <code>/var/lib/otelcol/storage</code>, où se trouve la file d\'attente. Dans un conteneur, montez-y un volume, sinon la file disparaît avec le conteneur.'],
        ['h2' => 'À quoi sert chaque partie'],
        ['ul' => [
            '<strong>memory_limiter</strong> vient en premier dans chaque pipeline. Au-delà de sa limite souple, il refuse les données : les émetteurs qui réessaient ralentissent, au lieu que le Collector tombe à court de mémoire. La marge de pic (spike limit) vaut un cinquième de la limite stricte, comme le suggère la documentation du Collector. Elle recommande aussi de régler <code>GOMEMLIMIT</code> à 80 % de la limite stricte.',
            '<strong>sending_queue.batch</strong> regroupe les enregistrements en requêtes moins nombreuses et mieux compressées. Il remplace le processeur <code>batch</code>, qu\'OpenTelemetry a déprécié dans le Collector 0.167 et <a href="https://opentelemetry.io/blog/2026/collector-batching-migration/">prévoit de supprimer</a>.',
            '<strong>file_storage</strong> conserve la file d\'attente sur disque : ce qui n\'a pas encore été envoyé survit à un redémarrage. Il retient aussi jusqu\'où chaque fichier de log a été lu.',
            '<strong>retry_on_failure</strong> retente l\'envoi d\'un lot en échec pendant cinq minutes au maximum par défaut. Ensuite, le lot est abandonné.',
        ]],
        ['h2' => 'Ce qu\'il faut changer avant la production'],
        ['ul' => [
            'Faites pointer <code>file_log</code> vers vos propres fichiers de log. Par défaut, il commence à la fin de chaque fichier : les lignes plus anciennes ne sont donc pas envoyées.',
            'Gardez le récepteur OTLP limité à cette machine, sauf si d\'autres hôtes doivent l\'atteindre. Si vous l\'ouvrez à toutes les adresses, placez-le derrière un pare-feu : il accepte les données sans authentification.',
            'Si votre backend attend un autre en-tête que <code>Authorization: Bearer</code>, modifiez-le sous <code>headers</code>.',
        ]],
        ['h2' => 'Envoyer vers Bilis'],
        ['p' => 'Pour <a href=":home">Bilis</a>, l\'endpoint est l\'adresse de votre instance suivie de <code>/api</code>, et la clé est une clé d\'API de projet. Bilis n\'accepte OTLP que sur HTTP, pas sur gRPC. Vos services peuvent toujours parler gRPC au Collector sur le port 4317. Voir <a href=":shippers">l\'envoi avec un Collector</a>. Pour un seul serveur Linux, l\'<a href=":agent">agent serveur</a> installe et configure un Collector à votre place.'],
    ],

    'faq' => [
        ['q' => 'Que doit contenir une configuration minimale d\'OpenTelemetry Collector ?', 'a' => 'Il faut au moins un récepteur, un exportateur et un pipeline sous service qui les relie. Un composant défini mais absent de tout pipeline ne fait rien. Un limiteur de mémoire et une file d\'envoi sont facultatifs, mais sans eux un backend lent peut vous faire perdre des données.'],
        ['q' => 'Faut-il encore utiliser le processeur batch dans OpenTelemetry Collector ?', 'a' => 'Pas dans une nouvelle configuration. OpenTelemetry a déprécié le processeur batch dans le Collector 0.167 et prévoit de le supprimer. Regroupez plutôt dans l\'exportateur, avec sending_queue et batch activés. Les données attendent alors dans la file de l\'exportateur, qui peut être conservée sur disque, et non dans la mémoire du processeur.'],
        ['q' => 'Comment garder une clé d\'API hors de la configuration du Collector ?', 'a' => 'Écrivez ${env:NAME} à l\'endroit de la valeur et définissez la variable dans l\'environnement du processus Collector, par exemple depuis un EnvironmentFile systemd que seul root peut lire ou un secret Kubernetes. Le fichier peut alors être versionné et partagé sans la clé.'],
        ['q' => 'Quelle est la différence entre les ports 4317 et 4318 ?', 'a' => 'Le port 4317 est le port par défaut d\'OTLP sur gRPC, et 4318 celui d\'OTLP sur HTTP. Ils ne sont pas interchangeables : un exportateur qui parle gRPC à un port HTTP échoue, et inversement. Le récepteur OTLP du Collector peut écouter sur les deux à la fois.'],
        ['q' => 'Quelle est la différence entre otelcol et otelcol-contrib ?', 'a' => 'otelcol est la distribution de base, avec un petit ensemble de composants. otelcol-contrib y ajoute des composants de la communauté, dont l\'extension file_storage que cette configuration utilise pour garder sa file sur disque. Si un Collector signale un type inconnu au démarrage, il s\'agit en général de la distribution de base.'],
    ],
];
