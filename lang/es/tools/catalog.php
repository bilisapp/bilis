<?php

return [
    'log-cost' => [
        'name' => 'Calculadora de volumen y coste de logs',
        'summary' => 'De eventos por segundo a GB al día, la factura de un SaaS que cobra por GB y el disco que esos mismos logs ocupan en tu propio servidor.',
    ],
    'uptime' => [
        'name' => 'Calculadora de uptime y presupuesto de error',
        'summary' => 'De un objetivo de uptime al tiempo de inactividad permitido por día, semana, mes y año, con su presupuesto de error y su burn rate.',
    ],
    'collector-config' => [
        'name' => 'Generador de configuración del OTel Collector',
        'summary' => 'Un archivo YAML completo del Collector para logs, trazas y métricas, con límite de memoria, envío por lotes y una cola en disco.',
    ],
    'percentile' => [
        'name' => 'Calculadora de percentiles',
        'summary' => 'p50, p90, p95 y p99 a partir de los límites y recuentos de los buckets de un histograma, con el rango en el que está el valor real.',
    ],
    'log-levels' => [
        'name' => 'Equivalencias de niveles de log',
        'summary' => 'Los niveles de syslog, PSR-3, Python, Log4j, slog, pino, .NET y Ruby, uno al lado del otro, en la escala de severidad de OpenTelemetry.',
    ],
    'traceparent' => [
        'name' => 'Decodificador de traceparent',
        'summary' => 'Decodifica, valida o genera una cabecera traceparent de W3C Trace Context.',
    ],
    'timestamp' => [
        'name' => 'Conversor de timestamp Unix',
        'summary' => 'De una fecha a su timestamp Unix, o de un timestamp epoch a una fecha, en segundos, milisegundos, microsegundos y nanosegundos.',
    ],
    'crawler-view' => [
        'name' => 'Ver una página sin JavaScript',
        'summary' => 'Descarga cualquier página como lo hace un crawler y lee lo que llega antes de que se ejecute un script: texto, encabezados, enlaces y metaetiquetas.',
    ],
];
