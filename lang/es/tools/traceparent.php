<?php

return [
    'title' => 'Decodificador y generador de traceparent',
    'description' => 'Decodifica y valida una cabecera traceparent de W3C Trace Context (versión, trace ID, span ID del padre y flag sampled) o genera una nueva y válida.',
    'heading' => 'Decodificador y generador de traceparent',
    'answer' => 'Un traceparent es la cabecera de W3C Trace Context que lleva una traza de un servicio al siguiente. Tiene cuatro campos separados por guiones: versión, trace ID, parent ID y flags. Pega uno para decodificarlo y ver si un receptor estricto lo aceptaría, o genera uno válido para hacer pruebas.',

    'submit' => 'Decodificar',
    'generate' => 'Generar uno nuevo',

    'result' => [
        'generated' => 'Una cabecera nueva con ID aleatorios y el flag sampled activado. Genera otra vez para obtener una distinta.',
        'valid' => 'Válido. Un receptor que cumpla la norma del W3C continuará esta traza.',
        'version' => 'Versión',
        'version_current' => 'La única versión definida hasta ahora.',
        'version_future' => 'Una versión futura: lee los cuatro primeros campos e ignora el resto.',
        'flags' => 'Flags',
        'sampled_on' => 'sampled activado',
        'sampled_off' => 'sampled desactivado',
        'random_on' => 'random activado',
        'random_off' => 'random desactivado',
        'unknown_bits' => 'hay bits desconocidos activados',
        'trace_id' => 'Trace ID',
        'trace_id_note' => '16 bytes, compartidos por todos los spans de la traza.',
        'parent_id' => 'Parent ID',
        'parent_id_note' => '8 bytes: el span ID de quien hace la llamada.',
    ],

    'errors' => [
        'empty' => 'Pega un valor traceparent para decodificarlo.',
        'uppercase' => 'El valor contiene hexadecimal en mayúsculas. La especificación solo admite minúsculas, así que un receptor estricto descarta esta cabecera e inicia una traza nueva.',
        'version_ff' => 'La especificación prohíbe la versión ff.',
        'extra_fields' => 'La versión 00 tiene exactamente cuatro campos; este valor tiene más después de los flags.',
        'zero_trace_id' => 'El trace ID es todo ceros, algo que la especificación define como no válido.',
        'zero_parent_id' => 'El parent ID es todo ceros, algo que la especificación define como no válido.',
        'too_few_fields' => 'Un traceparent tiene cuatro campos separados por guiones (versión, trace ID, parent ID y flags) y este tiene :count.',
        'length' => [
            'version' => 'La versión debe tener :expected caracteres hexadecimales; tiene :actual.',
            'trace_id' => 'El trace ID debe tener :expected caracteres hexadecimales; tiene :actual.',
            'parent_id' => 'El parent ID debe tener :expected caracteres hexadecimales; tiene :actual.',
            'flags' => 'Los flags deben tener :expected caracteres hexadecimales; tienen :actual.',
        ],
        'not_hex' => [
            'version' => 'La versión contiene caracteres que no son hexadecimales.',
            'trace_id' => 'El trace ID contiene caracteres que no son hexadecimales.',
            'parent_id' => 'El parent ID contiene caracteres que no son hexadecimales.',
            'flags' => 'Los flags contienen caracteres que no son hexadecimales.',
        ],
        'unparsable' => 'Esto no se puede interpretar como una cabecera traceparent.',
    ],

    'explainer' => [
        ['h2' => 'Qué es la cabecera traceparent'],
        ['p' => '<code>traceparent</code> es la cabecera HTTP que usa el estándar <a href="https://www.w3.org/TR/trace-context-2/">W3C Trace Context</a> para llevar una traza de un servicio al siguiente. Todos los SDK de OpenTelemetry la escriben en las peticiones salientes y la leen en las entrantes, y así es como un span de un servicio se convierte en hijo de un span de otro.'],
        ['code' => 'anatomy'],
        ['h2' => 'Los cuatro campos'],
        ['ul' => [
            '<strong>versión</strong>: dos dígitos hexadecimales, hoy <code>00</code>. <code>ff</code> está prohibido.',
            '<strong>trace ID</strong>: 16 bytes escritos como 32 caracteres hexadecimales en minúsculas, iguales en todos los spans de la traza. Todo ceros no es válido.',
            '<strong>parent ID</strong>: 8 bytes escritos como 16 caracteres hexadecimales: el span ID del span que hizo la llamada. Todo ceros no es válido.',
            '<strong>trace flags</strong>: un byte. El bit 0 (<code>01</code>) es <em>sampled</em>: es posible que quien llama haya registrado esta traza. El nivel 2 añade el bit 1 (<code>02</code>), <em>random</em>: los siete bytes situados más a la derecha del trace ID son aleatorios, así que sirve para un muestreo consistente.',
        ]],
        ['h2' => 'Por qué se descarta una cabecera'],
        ['p' => 'Un receptor que encuentra la cabecera mal formada debe ignorarla e iniciar una traza nueva, así que una cabecera incorrecta nunca da error: parte en silencio una petición en dos trazas. Las causas habituales son el hexadecimal en mayúsculas (la especificación solo admite minúsculas), un trace ID rellenado o recortado a una longitud incorrecta, un ID todo ceros procedente de un contexto sin inicializar o un proxy que reescribe la cabecera. El decodificador de arriba te dice cuál es.'],
        ['h2' => 'Seguir la traza'],
        ['p' => 'El trace ID es la clave de todo lo que tocó la petición. En <a href=":home">Bilis</a>, ese mismo ID enlaza una línea de log con su span y abre la cascada completa, con todos los servicios que propagaron la cabecera. Consulta <a href=":docs">la documentación</a> para enviar trazas por OTLP.'],
    ],

    'anatomy' => [
        'version' => 'versión',
        'trace_id' => 'trace ID (32 hex)',
        'parent_id' => 'parent ID (16)',
        'flags' => 'flags',
    ],

    'faq' => [
        ['q' => '¿Qué aspecto tiene una cabecera traceparent?', 'a' => 'Una cabecera traceparent tiene este aspecto: 00-4bf92f3577b34da6a3ce929d0e0e4736-00f067aa0ba902b7-01. Son una versión de dos dígitos, un trace ID de 32, un parent ID de 16 y dos dígitos de flags, todo en hexadecimal en minúsculas y separado por guiones. Es el ejemplo que usa la especificación del W3C.'],
        ['q' => '¿Qué significa el 01 al final de un traceparent?', 'a' => 'Los dos últimos dígitos son los trace flags, un campo de bits. 01 significa sampled: es posible que quien llama haya registrado esta traza. 00 significa que no lo hizo. 03 significa sampled con un trace ID generado al azar, el segundo flag que añade Trace Context Level 2.'],
        ['q' => '¿Qué diferencia hay entre un trace ID y un parent ID?', 'a' => 'El trace ID identifica la petición completa y no cambia en ninguno de los servicios por los que pasa. El parent ID identifica un solo span, el que hizo esta llamada, así que cada servicio lo sustituye por su propio span ID antes de llamar al siguiente.'],
        ['q' => '¿Qué pasa cuando una cabecera traceparent no es válida?', 'a' => 'El receptor la ignora e inicia una traza nueva. La petición en sí no falla, así que el síntoma es una sola petición que aparece como dos trazas sin relación. Son causas comunes el hexadecimal en mayúsculas, una longitud incorrecta y un ID todo ceros.'],
        ['q' => '¿Qué diferencia hay entre traceparent y tracestate?', 'a' => 'traceparent lleva el trace ID, el parent ID y los flags en un formato fijo que leen todos los proveedores. tracestate es una cabecera complementaria y opcional con una lista de pares de clave y valor propios de cada proveedor. Una traza continúa sin tracestate, pero nunca sin un traceparent válido.'],
    ],
];
