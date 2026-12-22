<?php

return [
    'title' => 'Convertisseur de timestamp Unix : date et epoch',
    'description' => 'Convertissez une date en timestamp Unix, ou un timestamp epoch en date : secondes, millisecondes, microsecondes, nanosecondes, tout fuseau horaire.',
    'heading' => 'Convertisseur de timestamp Unix : date vers epoch, epoch vers date',
    'intro' => 'Saisissez une date pour obtenir son timestamp Unix, ou collez un timestamp epoch, en secondes ou en millisecondes, pour obtenir la date. L\'unité est déduite de la longueur du nombre, et vous obtenez toutes les unités à la fois, à la nanoseconde près.',

    'fields' => [
        'value' => 'Timestamp ou date',
        'placeholder' => '2026-12-10 14:30:00 ou 1796913000 — vide pour maintenant',
        'unit' => 'Unité',
        'timezone' => 'Fuseau horaire',
    ],
    'units' => [
        'auto' => 'Détecter',
        's' => 'Secondes',
        'ms' => 'Millisecondes',
        'us' => 'Microsecondes',
        'ns' => 'Nanosecondes',
    ],
    'examples' => [
        'to_timestamp' => 'Date en timestamp :',
        'to_date' => 'Timestamp en date :',
        'milliseconds' => 'Millisecondes en date :',
    ],
    'submit' => 'Convertir',

    'result' => [
        'now' => 'L\'heure actuelle, au moment où cette page a été générée.',
        'read_as' => [
            's' => 'Lu en secondes — :relative.',
            'ms' => 'Lu en millisecondes — :relative.',
            'us' => 'Lu en microsecondes — :relative.',
            'ns' => 'Lu en nanosecondes — :relative.',
            'date' => 'Lu comme une date — :relative.',
        ],
    ],

    'errors' => [
        'negative' => 'Les timestamps négatifs sont antérieurs à 1970 ; les champs de temps OTLP sont non signés et ne peuvent pas les contenir.',
        'before_epoch' => 'Les dates antérieures à 1970 ne peuvent pas s\'écrire comme un timestamp OTLP, qui est non signé.',
        'past_limit' => 'C\'est au-delà du 2262-04-11, le dernier instant que peut contenir un timestamp de 64 bits en nanosecondes.',
        'unreadable' => 'Ce n\'est ni un nombre ni une date que nous sachions lire. Essayez 1700000000, 1700000000123 ou 2026-10-09T14:30:00Z.',
    ],

    'explainer' => [
        ['h2' => 'Convertir une date en timestamp Unix dans le code'],
        ['p' => 'Chaque ligne donne <code>1796913000</code>, le timestamp du 2026-12-10 14:30:00 UTC. Précisez toujours le fuseau horaire : JavaScript et Python, par exemple, lisent une date et une heure sans fuseau dans celui de la machine, si bien qu\'un même code peut donner un nombre sur un ordinateur portable et un autre sur un serveur.'],
        ['head' => ['Langage', 'Date en timestamp, en secondes'], 'table' => 'languages'],
        ['h2' => 'Millisecondes en date, et date en millisecondes'],
        ['p' => 'Un timestamp de 13 chiffres est en millisecondes. Collez <code>1796913000000</code> ci-dessus pour obtenir sa date, 2026-12-10 14:30:00 UTC, ou saisissez une date et lisez la ligne Millisecondes. Pour passer des millisecondes aux secondes, divisez par 1 000 et ignorez le reste.'],
        ['p' => 'JavaScript compte en millisecondes : <code>new Date(1796913000000)</code> est donc correct, et <code>new Date(1796913000)</code> tombe en janvier 1970. Une date qui ressort en 1970 vient presque toujours de secondes lues comme des millisecondes.'],
        ['h2' => 'Dans quelle unité est mon timestamp ?'],
        ['p' => 'Comptez les chiffres. Pour toute date entre 2001 et 2286, un timestamp Unix a 10 chiffres en secondes, 13 en millisecondes, 16 en microsecondes et 19 en nanosecondes. Le convertisseur applique la même règle — jusqu\'à 11 chiffres, des secondes ; 12 à 14, des millisecondes ; 15 à 17, des microsecondes ; au-delà, des nanosecondes — et vous pouvez imposer l\'unité avec le sélecteur quand une valeur est ambiguë.'],
        ['head' => ['Unité', 'Chiffres aujourd\'hui', 'Où vous la rencontrez'], 'rows' => [
            ['Secondes', '10', '<code>date +%s</code>, PHP <code>time()</code>, Python <code>int(time.time())</code>, JWT <code>exp</code>'],
            ['Millisecondes', '13', 'JavaScript <code>Date.now()</code>, Java <code>System.currentTimeMillis()</code>'],
            ['Microsecondes', '16', 'Mécanismes internes de PostgreSQL, Python <code>time.time_ns() // 1000</code>'],
            ['Nanosecondes', '19', 'OpenTelemetry <code>timeUnixNano</code>, Go <code>UnixNano()</code>, <code>date +%s%N</code>'],
        ]],
        ['h2' => 'Les nanosecondes dans OpenTelemetry'],
        ['p' => 'OTLP transporte chaque instant en nanosecondes <code>fixed64</code> depuis l\'epoch — <code>timeUnixNano</code> sur un log, <code>startTimeUnixNano</code> et <code>endTimeUnixNano</code> sur un span. En OTLP/JSON, la valeur s\'écrit comme une <em>chaîne</em>, car un entier de 19 chiffres ne tient pas dans un nombre JavaScript : <code>1760020200123456789</code> lu comme un double revient sous la forme <code>1760020200123456800</code>. Ce convertisseur ne fait jamais passer la valeur par un flottant, et les derniers chiffres sont donc préservés. Le champ est non signé : les dates antérieures à 1970 ne peuvent pas être exprimées, et la plus grande valeur d\'un entier signé de 64 bits correspond au 2262-04-11.'],
        ['h2' => 'Les stocker'],
        ['p' => 'ClickHouse garde les instants en nanosecondes dans <code>DateTime64(9)</code>, le type qu\'utilisent les tables de l\'exportateur OpenTelemetry et dans lequel <a href=":home">Bilis</a> stocke logs, spans et métriques. Le littéral de la dernière ligne ci-dessus se colle directement dans le <code>WHERE</code> d\'une requête.'],
    ],

    'faq' => [
        ['q' => 'Comment convertir une date en timestamp Unix ?', 'a' => 'Saisissez la date dans le convertisseur, choisissez le fuseau horaire dans lequel elle a été écrite et lisez la ligne Secondes. 2026-12-10 14:30:00 UTC donne 1796913000. Une date qui porte son propre décalage, comme 2026-12-10T15:30:00+01:00, est lue avec ce décalage quel que soit le fuseau choisi.'],
        ['q' => 'Mon timestamp est-il en secondes, en millisecondes ou en nanosecondes ?', 'a' => 'Comptez les chiffres. Pour toute date entre 2001 et 2286, les secondes ont 10 chiffres, les millisecondes 13, les microsecondes 16 et les nanosecondes 19.'],
        ['q' => 'Qu\'est-ce que l\'heure POSIX ?', 'a' => 'La même chose que l\'heure Unix ou l\'epoch : le nombre de secondes écoulées depuis le 1970-01-01 00:00:00 UTC, chaque jour comptant exactement 86 400 secondes. Les secondes intercalaires ne sont pas comptées.'],
        ['q' => 'Quel est le timestamp Unix actuel ?', 'a' => 'Laissez le champ vide : le convertisseur affiche l\'heure actuelle dans toutes les unités, lue sur notre serveur au moment où le résultat a été généré.'],
        ['q' => 'Un timestamp Unix a-t-il un fuseau horaire ?', 'a' => 'Non. Il désigne un instant, et cet instant a le même nombre partout. Le fuseau horaire ne compte que lorsque vous convertissez une date écrite en timestamp, ou un timestamp en date locale.'],
        ['q' => 'Qu\'arrivera-t-il aux timestamps Unix en 2038 ?', 'a' => 'Un entier signé de 32 bits atteint sa limite à 2147483647, soit le 2038-01-19 03:14:07 UTC. Les systèmes qui stockent les secondes sur 64 bits ne sont pas concernés.'],
    ],
];
