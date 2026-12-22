<?php

return [
    'title' => 'Generador de configuración del OpenTelemetry Collector',
    'description' => 'Genera un YAML del OpenTelemetry Collector para logs, trazas y métricas por OTLP/HTTP, con límite de memoria, lotes en el exportador y cola en disco.',
    'heading' => 'Generador de configuración del OpenTelemetry Collector',
    'answer' => 'Este generador escribe una configuración completa del OpenTelemetry Collector que recibe logs, trazas y métricas y los reenvía a cualquier backend que acepte OTLP por HTTP. Incluye límite de memoria, lotes en el exportador, reintentos y una cola en disco. La API key no se pide en el formulario: el archivo la lee de una variable de entorno.',

    'fields' => [
        'endpoint' => ['label' => 'Endpoint OTLP/HTTP', 'hint' => 'La URL base. El exportador añade /v1/logs, /v1/traces y /v1/metrics. Nunca pongas una clave en ella.'],
        'signals' => 'Señales',
        'signals_hint' => 'Si no marcas ninguna, se incluyen las tres.',
        'signal' => ['logs' => 'Logs', 'traces' => 'Trazas', 'metrics' => 'Métricas'],
        'receivers' => 'Receptores',
        'receivers_hint' => 'Si no marcas ninguno, se usa OTLP.',
        'receiver' => [
            'otlp' => 'OTLP, desde tus aplicaciones',
            'host_metrics' => 'Métricas del host: CPU, memoria, disco, red',
            'file_log' => 'Archivos de log de esta máquina',
        ],
        'listen' => 'OTLP acepta desde',
        'listen_local' => 'Solo esta máquina',
        'listen_all' => 'Cualquier dirección',
        'memory' => ['label' => 'Límite de memoria (MiB)', 'hint' => 'Para el heap. El proceso necesita unos 50 MiB más.'],
        'batch' => ['label' => 'Tamaño del lote (elementos)', 'hint' => 'Registros de log, spans o puntos de datos. El valor por defecto es 8192.'],
        'flush' => ['label' => 'Enviar tras (ms)', 'hint' => 'Envía un lote más pequeño pasado este tiempo.'],
    ],
    'submit' => 'Generar',

    'result' => [
        'file' => 'config.yaml',
        'key' => 'Define <code class="font-mono text-foreground">:variable</code> en el entorno del Collector. Esta página no tiene un campo para la clave a propósito: aquí cada resultado es un enlace, y una clave en un enlace acaba en el historial del navegador, en los logs del servidor y en los chats.',
    ],

    'notes' => [
        'path' => 'El endpoint terminaba en la ruta de una señal, que el exportador añade por su cuenta, así que se ha quitado.',
        'grpc' => 'El 4317 es el puerto habitual de gRPC, y este archivo envía OTLP por HTTP, que suele escuchar en el 4318.',
        'plaintext' => 'El endpoint usa http sin cifrar, así que la API key viajaría en claro por la red.',
        'signal' => 'Ninguno de los receptores elegidos produce :signal, así que no hay pipeline para esa señal.',
        'receiver' => 'El receptor :receiver no produce ninguna de las señales elegidas, así que se ha omitido.',
        'nothing' => 'Ninguno de los receptores elegidos produce una de las señales elegidas, así que no hay nada que generar. Añade el receptor OTLP u otra señal.',
    ],
    'errors' => [
        'endpoint' => 'Ese endpoint no se puede usar. Escribe una URL http o https sencilla, como https://bilis.example.com/api, sin nombre de usuario, parámetros de consulta ni caracteres especiales.',
    ],

    'explainer' => [
        ['h2' => 'Cómo ejecutarlo'],
        ['p' => 'El archivo es para la distribución <em>contrib</em>, <code>otelcol-contrib</code>, versión 0.151 o posterior. Las versiones anteriores conocen los mismos componentes como <code>otlphttp</code>, <code>hostmetrics</code> y <code>filelog</code>. Guárdalo como <code>config.yaml</code>, compruébalo y arranca el Collector con la clave en su entorno:'],
        ['code' => 'run'],
        ['p' => 'El Collector necesita permiso de escritura en <code>/var/lib/otelcol/storage</code>, donde vive la cola. En un contenedor, monta ahí un volumen o la cola se perderá con el contenedor.'],
        ['h2' => 'Para qué sirve cada parte'],
        ['ul' => [
            '<strong>memory_limiter</strong> va primero en cada pipeline. Por encima de su límite blando rechaza datos, así que los emisores que reintentan bajan el ritmo en lugar de que el Collector se quede sin memoria. El límite de pico es una quinta parte del límite duro, como sugiere la documentación del Collector, que también recomienda fijar <code>GOMEMLIMIT</code> en el 80 % del límite duro.',
            '<strong>sending_queue.batch</strong> agrupa los registros en menos peticiones y mejor comprimidas. Sustituye al procesador <code>batch</code>, que OpenTelemetry marcó como obsoleto en el Collector 0.167 y <a href="https://opentelemetry.io/blog/2026/collector-batching-migration/">tiene previsto eliminar</a>.',
            '<strong>file_storage</strong> guarda la cola en disco, de modo que lo que aún no se ha enviado sobrevive a un reinicio. También recuerda hasta dónde se leyó cada archivo de log.',
            '<strong>retry_on_failure</strong> reintenta un lote fallido durante un máximo de cinco minutos por defecto. Después, el lote se descarta.',
        ]],
        ['h2' => 'Qué cambiar antes de pasar a producción'],
        ['ul' => [
            'Apunta <code>file_log</code> a tus propios archivos de log. Por defecto empieza por el final de cada archivo, así que las líneas anteriores no se envían.',
            'Deja el receptor OTLP solo para esta máquina, salvo que otros hosts tengan que llegar a él. Si lo abres a cualquier dirección, ponlo detrás de un firewall: acepta datos sin autenticación.',
            'Si tu backend espera una cabecera distinta de <code>Authorization: Bearer</code>, cámbiala en <code>headers</code>.',
        ]],
        ['h2' => 'Enviar datos a Bilis'],
        ['p' => 'En <a href=":home">Bilis</a>, el endpoint es la dirección de tu instancia seguida de <code>/api</code>, y la clave es una API key de proyecto. Bilis solo acepta OTLP por HTTP, no gRPC. Tus servicios pueden seguir hablando gRPC con el Collector en el puerto 4317. Consulta <a href=":shippers">cómo enviar con un Collector</a>. Para un único servidor Linux, el <a href=":agent">agente de servidor</a> instala y configura un Collector por ti.'],
    ],

    'faq' => [
        ['q' => '¿Qué necesita una configuración mínima del OpenTelemetry Collector?', 'a' => 'Una configuración del Collector necesita al menos un receptor, un exportador y un pipeline en service que los conecte. Un componente definido que no aparece en ningún pipeline no hace nada. El limitador de memoria y la cola de envío son opcionales, pero sin ellos un backend lento puede hacerte perder datos.'],
        ['q' => '¿Debo seguir usando el procesador batch en el OpenTelemetry Collector?', 'a' => 'No en una configuración nueva. OpenTelemetry marcó el procesador batch como obsoleto en el Collector 0.167 y tiene previsto eliminarlo. Agrupa en el exportador, con sending_queue y batch activados. Así los datos esperan en la cola del exportador, que se puede guardar en disco, y no en la memoria del procesador.'],
        ['q' => '¿Cómo evito poner una API key en la configuración del Collector?', 'a' => 'Escribe ${env:NAME} donde va el valor y define la variable en el entorno del proceso del Collector, por ejemplo desde un EnvironmentFile de systemd que solo root pueda leer o desde un secreto de Kubernetes. Así el archivo se puede versionar y compartir sin la clave.'],
        ['q' => '¿Qué diferencia hay entre los puertos 4317 y 4318?', 'a' => 'El puerto 4317 es el predeterminado para OTLP sobre gRPC y el 4318, para OTLP sobre HTTP. No son intercambiables: un exportador que habla gRPC con un puerto HTTP falla, y al revés también. El receptor OTLP del Collector puede escuchar en ambos a la vez.'],
        ['q' => '¿Qué diferencia hay entre otelcol y otelcol-contrib?', 'a' => 'otelcol es la distribución básica, con un conjunto pequeño de componentes. otelcol-contrib incluye además componentes de la comunidad, entre ellos la extensión file_storage que esta configuración usa para guardar la cola en disco. Si un Collector avisa de un tipo desconocido al arrancar, suele ser la versión básica.'],
    ],
];
