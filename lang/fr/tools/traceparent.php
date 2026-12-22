<?php

return [
    'title' => 'Décodeur et générateur de traceparent',
    'description' => 'Décodez et validez un en-tête traceparent W3C Trace Context — version, trace id, span id parent, indicateur sampled — ou générez-en un valide.',
    'heading' => 'Décodeur et générateur de traceparent',
    'answer' => 'Un traceparent est l\'en-tête W3C Trace Context qui transmet une trace d\'un service au suivant. Il comporte quatre champs séparés par des tirets : version, trace id, parent id et flags. Collez-en un pour le décoder et savoir si un récepteur strict l\'accepterait, ou générez-en un valide pour vos tests.',

    'submit' => 'Décoder',
    'generate' => 'En générer un nouveau',

    'result' => [
        'generated' => 'Un nouvel en-tête avec des ids aléatoires, échantillonné. Générez à nouveau pour en obtenir un autre.',
        'valid' => 'Valide. Un récepteur conforme au W3C poursuivra cette trace.',
        'version' => 'Version',
        'version_current' => 'La seule version définie à ce jour.',
        'version_future' => 'Une version future : lisez les quatre premiers champs, ignorez le reste.',
        'flags' => 'Flags',
        'sampled_on' => 'sampled activé',
        'sampled_off' => 'sampled désactivé',
        'random_on' => 'random activé',
        'random_off' => 'random désactivé',
        'unknown_bits' => 'bits inconnus activés',
        'trace_id' => 'Trace id',
        'trace_id_note' => '16 octets, communs à tous les spans de la trace.',
        'parent_id' => 'Parent id',
        'parent_id_note' => '8 octets : le span id de l\'appelant.',
    ],

    'errors' => [
        'empty' => 'Collez une valeur traceparent pour la décoder.',
        'uppercase' => 'La valeur contient de l\'hexadécimal en majuscules. La spécification n\'autorise que les minuscules : un récepteur strict rejette cet en-tête et commence une nouvelle trace.',
        'version_ff' => 'La version ff est interdite par la spécification.',
        'extra_fields' => 'La version 00 comporte exactement quatre champs ; celui-ci en a d\'autres après les flags.',
        'zero_trace_id' => 'Le trace id ne contient que des zéros, ce que la spécification définit comme invalide.',
        'zero_parent_id' => 'Le parent id ne contient que des zéros, ce que la spécification définit comme invalide.',
        'too_few_fields' => 'Un traceparent comporte quatre champs séparés par des tirets — version, trace id, parent id, flags — et celui-ci en a :count.',
        'length' => [
            'version' => 'La version doit compter :expected caractères hexadécimaux ; elle en a :actual.',
            'trace_id' => 'Le trace id doit compter :expected caractères hexadécimaux ; il en a :actual.',
            'parent_id' => 'Le parent id doit compter :expected caractères hexadécimaux ; il en a :actual.',
            'flags' => 'Les flags doivent compter :expected caractères hexadécimaux ; ils en ont :actual.',
        ],
        'not_hex' => [
            'version' => 'La version contient des caractères non hexadécimaux.',
            'trace_id' => 'Le trace id contient des caractères non hexadécimaux.',
            'parent_id' => 'Le parent id contient des caractères non hexadécimaux.',
            'flags' => 'Les flags contiennent des caractères non hexadécimaux.',
        ],
        'unparsable' => 'Cette valeur ne peut pas être lue comme un en-tête traceparent.',
    ],

    'explainer' => [
        ['h2' => 'Qu\'est-ce qu\'un en-tête traceparent'],
        ['p' => '<code>traceparent</code> est l\'en-tête HTTP que le standard <a href="https://www.w3.org/TR/trace-context-2/">W3C Trace Context</a> utilise pour transmettre une trace d\'un service au suivant. Chaque SDK OpenTelemetry l\'écrit sur les requêtes sortantes et le lit sur les requêtes entrantes : c\'est ainsi qu\'un span d\'un service devient l\'enfant d\'un span d\'un autre.'],
        ['code' => 'anatomy'],
        ['h2' => 'Les quatre champs'],
        ['ul' => [
            '<strong>version</strong> — deux chiffres hexadécimaux, <code>00</code> aujourd\'hui. <code>ff</code> est interdit.',
            '<strong>trace id</strong> — 16 octets sous forme de 32 caractères hexadécimaux en minuscules, identiques pour tous les spans de la trace. Composé uniquement de zéros, il est invalide.',
            '<strong>parent id</strong> — 8 octets sous forme de 16 caractères hexadécimaux : le span id du span qui a effectué l\'appel. Composé uniquement de zéros, il est invalide.',
            '<strong>trace flags</strong> — un octet. Le bit 0 (<code>01</code>) est <em>sampled</em> : l\'appelant a peut-être enregistré cette trace. Le niveau 2 ajoute le bit 1 (<code>02</code>), <em>random</em> : les sept octets de droite du trace id sont aléatoires, et il peut donc servir à un échantillonnage cohérent.',
        ]],
        ['h2' => 'Pourquoi un en-tête est rejeté'],
        ['p' => 'Un récepteur qui trouve l\'en-tête mal formé doit l\'ignorer et commencer une nouvelle trace — un mauvais en-tête ne provoque donc jamais d\'erreur, il coupe silencieusement une requête en deux traces. Les causes habituelles sont de l\'hexadécimal en majuscules (la spécification n\'autorise que les minuscules), un trace id complété ou tronqué à la mauvaise longueur, un id composé uniquement de zéros issu d\'un contexte non initialisé, ou un proxy qui réécrit l\'en-tête. Le décodeur ci-dessus indique laquelle.'],
        ['h2' => 'Suivre la trace'],
        ['p' => 'Le trace id est la clé de tout ce que la requête a touché. Dans <a href=":home">Bilis</a>, ce même id relie une ligne de log à son span et ouvre toute la cascade, à travers chaque service qui a transmis l\'en-tête. Voir <a href=":docs">la documentation</a> pour envoyer des traces en OTLP.'],
    ],

    'anatomy' => [
        'version' => 'version',
        'trace_id' => 'trace id (32 hex)',
        'parent_id' => 'parent id (16)',
        'flags' => 'flags',
    ],

    'faq' => [
        ['q' => 'À quoi ressemble un en-tête traceparent ?', 'a' => 'Un en-tête traceparent ressemble à 00-4bf92f3577b34da6a3ce929d0e0e4736-00f067aa0ba902b7-01 : une version de deux chiffres, un trace id de 32 chiffres, un parent id de 16 chiffres et deux chiffres de flags, le tout en hexadécimal minuscule et séparé par des tirets. Celui-ci est l\'exemple de la spécification du W3C.'],
        ['q' => 'Que signifie le 01 à la fin d\'un traceparent ?', 'a' => 'Les deux derniers chiffres sont les trace flags, un champ de bits. 01 signifie sampled (échantillonné) : l\'appelant a peut-être enregistré cette trace. 00 signifie qu\'il ne l\'a pas fait. 03 signifie échantillonné avec un trace id généré aléatoirement, le second indicateur qu\'ajoute Trace Context Level 2.'],
        ['q' => 'Quelle est la différence entre un trace id et un parent id ?', 'a' => 'Le trace id désigne la requête entière et reste le même dans chaque service qu\'elle traverse. Le parent id désigne un seul span, celui qui a effectué cet appel : chaque service le remplace donc par son propre span id avant d\'appeler le suivant.'],
        ['q' => 'Que se passe-t-il quand un en-tête traceparent est invalide ?', 'a' => 'Le récepteur l\'ignore et commence une nouvelle trace. La requête elle-même n\'échoue pas : le symptôme est une requête qui apparaît comme deux traces sans lien. L\'hexadécimal en majuscules, une mauvaise longueur et un id composé uniquement de zéros sont des causes courantes.'],
        ['q' => 'Quelle est la différence entre traceparent et tracestate ?', 'a' => 'traceparent transporte le trace id, le parent id et les flags dans un format fixe que tous les fournisseurs lisent. tracestate est un en-tête complémentaire facultatif, qui contient une liste de paires clé-valeur propres à chaque fournisseur. Une trace se poursuit sans tracestate, mais jamais sans un traceparent valide.'],
    ],
];
