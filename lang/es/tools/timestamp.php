<?php

return [
    'title' => 'Conversor de timestamp Unix a fecha y de fecha a epoch',
    'description' => 'Convierte una fecha a timestamp Unix, o un timestamp epoch a fecha, en segundos, milisegundos, microsegundos y nanosegundos. En cualquier zona horaria.',
    'heading' => 'Conversor de timestamp Unix: de fecha a epoch y de epoch a fecha',
    'intro' => 'Escribe una fecha para obtener su timestamp Unix, o pega un timestamp epoch, en segundos o milisegundos, para obtener la fecha. La unidad se detecta por la longitud del número y ves todas las unidades a la vez, con precisión de nanosegundo.',

    'fields' => [
        'value' => 'Timestamp o fecha',
        'placeholder' => '2026-12-10 14:30:00 o 1796913000; vacío para la hora actual',
        'unit' => 'Unidad',
        'timezone' => 'Zona horaria',
    ],
    'units' => [
        'auto' => 'Detectar',
        's' => 'Segundos',
        'ms' => 'Milisegundos',
        'us' => 'Microsegundos',
        'ns' => 'Nanosegundos',
    ],
    'examples' => [
        'to_timestamp' => 'De fecha a timestamp:',
        'to_date' => 'De timestamp a fecha:',
        'milliseconds' => 'De milisegundos a fecha:',
    ],
    'submit' => 'Convertir',

    'result' => [
        'now' => 'La hora actual, en el momento de generar esta página.',
        'read_as' => [
            's' => 'Leído como segundos: :relative.',
            'ms' => 'Leído como milisegundos: :relative.',
            'us' => 'Leído como microsegundos: :relative.',
            'ns' => 'Leído como nanosegundos: :relative.',
            'date' => 'Leído como fecha: :relative.',
        ],
    ],

    'errors' => [
        'negative' => 'Los timestamps negativos son anteriores a 1970; los campos de tiempo de OTLP no tienen signo y no pueden contenerlos.',
        'before_epoch' => 'Las fechas anteriores a 1970 no se pueden escribir como timestamp de OTLP, que no tiene signo.',
        'past_limit' => 'Eso es posterior al 2262-04-11, el último instante que cabe en un timestamp de 64 bits en nanosegundos.',
        'unreadable' => 'Eso no es ni un número ni una fecha que podamos leer. Prueba con 1700000000, 1700000000123 o 2026-10-09T14:30:00Z.',
    ],

    'explainer' => [
        ['h2' => 'Convertir una fecha a timestamp Unix en código'],
        ['p' => 'Cada línea da <code>1796913000</code>, el timestamp de 2026-12-10 14:30:00 UTC. Indica siempre la zona horaria: JavaScript y Python, por ejemplo, interpretan una fecha y hora sin zona según la zona local de la máquina, así que el mismo código puede dar un número en un portátil y otro en un servidor.'],
        ['head' => ['Lenguaje', 'De fecha a timestamp, en segundos'], 'table' => 'languages'],
        ['h2' => 'De milisegundos a fecha y de fecha a milisegundos'],
        ['p' => 'Un timestamp de 13 dígitos está en milisegundos. Pega <code>1796913000000</code> arriba para obtener su fecha, 2026-12-10 14:30:00 UTC, o escribe una fecha y lee la fila Milisegundos. Para pasar de milisegundos a segundos, divide entre 1000 y descarta el resto.'],
        ['p' => 'JavaScript cuenta en milisegundos, así que <code>new Date(1796913000000)</code> es correcto y <code>new Date(1796913000)</code> cae en enero de 1970. Una fecha que sale en 1970 casi siempre son segundos leídos como milisegundos.'],
        ['h2' => '¿En qué unidad está mi timestamp?'],
        ['p' => 'Cuenta los dígitos. El timestamp Unix de cualquier fecha entre 2001 y 2286 tiene 10 dígitos en segundos, 13 en milisegundos, 16 en microsegundos y 19 en nanosegundos. El conversor usa la misma regla (hasta 11 dígitos son segundos; 12–14, milisegundos; 15–17, microsegundos; más, nanosegundos) y puedes elegir la unidad a mano cuando un valor es ambiguo.'],
        ['head' => ['Unidad', 'Dígitos hoy', 'Dónde la encuentras'], 'rows' => [
            ['Segundos', '10', '<code>date +%s</code>, <code>time()</code> de PHP, <code>int(time.time())</code> de Python, <code>exp</code> de JWT'],
            ['Milisegundos', '13', '<code>Date.now()</code> de JavaScript, <code>System.currentTimeMillis()</code> de Java'],
            ['Microsegundos', '16', 'PostgreSQL, internamente; <code>time.time_ns() // 1000</code> de Python'],
            ['Nanosegundos', '19', '<code>timeUnixNano</code> de OpenTelemetry, <code>UnixNano()</code> de Go, <code>date +%s%N</code>'],
        ]],
        ['h2' => 'Nanosegundos en OpenTelemetry'],
        ['p' => 'OTLP transporta todos los tiempos como nanosegundos <code>fixed64</code> desde el epoch: <code>timeUnixNano</code> en un registro de log, <code>startTimeUnixNano</code> y <code>endTimeUnixNano</code> en un span. En OTLP/JSON el valor se escribe como <em>cadena</em>, porque un entero de 19 dígitos no cabe en un número de JavaScript: <code>1760020200123456789</code> interpretado como double vuelve como <code>1760020200123456800</code>. Este conversor nunca pasa el valor por un float, así que los últimos dígitos se conservan. El campo no tiene signo, por lo que no puede expresar fechas anteriores a 1970, y el mayor valor que cabe en un entero de 64 bits con signo es 2262-04-11.'],
        ['h2' => 'Cómo guardarlos'],
        ['p' => 'ClickHouse guarda el tiempo en nanosegundos en <code>DateTime64(9)</code>, que es lo que usan las tablas del exportador de OpenTelemetry y donde <a href=":home">Bilis</a> almacena logs, spans y métricas. El literal de la última línea de arriba se puede pegar tal cual en el <code>WHERE</code> de una consulta.'],
    ],

    'faq' => [
        ['q' => '¿Cómo convierto una fecha a timestamp Unix?', 'a' => 'Escribe la fecha en el conversor, elige la zona horaria en la que está escrita y lee la fila Segundos. 2026-12-10 14:30:00 UTC es 1796913000. Una fecha que lleva su propio desfase, como 2026-12-10T15:30:00+01:00, se lee con ese desfase sea cual sea la zona elegida.'],
        ['q' => '¿Mi timestamp está en segundos, milisegundos o nanosegundos?', 'a' => 'Cuenta los dígitos. Para cualquier fecha entre 2001 y 2286, los segundos tienen 10 dígitos, los milisegundos 13, los microsegundos 16 y los nanosegundos 19.'],
        ['q' => '¿Qué es el tiempo POSIX?', 'a' => 'Lo mismo que el tiempo Unix o epoch: el número de segundos desde 1970-01-01 00:00:00 UTC, contando cada día como exactamente 86.400 segundos. Los segundos intercalares no se cuentan.'],
        ['q' => '¿Cuál es el epoch actual?', 'a' => 'Deja el campo vacío y el conversor muestra la hora actual en todas las unidades, leída de nuestro servidor en el momento de generar el resultado.'],
        ['q' => '¿Un timestamp Unix tiene zona horaria?', 'a' => 'No. Identifica un instante, y ese instante tiene el mismo número en todas partes. La zona horaria solo importa al convertir una fecha escrita en timestamp, o un timestamp en una fecha local.'],
        ['q' => '¿Qué pasará con los timestamps Unix en 2038?', 'a' => 'Un entero de 32 bits con signo se agota en 2147483647, que es 2038-01-19 03:14:07 UTC. Los sistemas que guardan los segundos en 64 bits no se ven afectados.'],
    ],
];
