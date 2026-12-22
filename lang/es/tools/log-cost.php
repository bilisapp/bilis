<?php

return [
    'title' => 'Calculadora de volumen y coste de logs',
    'description' => 'Convierte eventos por segundo en GB al día, estima la factura de un servicio de logs que cobra por GB y calcula el disco que necesitas si los autoalojas.',
    'heading' => 'Calculadora de volumen y coste de logs',
    'answer' => 'El volumen de logs es eventos por segundo × tamaño medio del evento × 86.400 segundos al día. Con 200 eventos por segundo de 500 bytes cada uno, son 8,64 GB al día y unos 259 GB al mes. Introduce tu propio ritmo para ver el volumen, la factura de un proveedor que cobra por GB y el disco que ocupan autoalojados.',

    'fields' => [
        'eps' => ['label' => 'Eventos por segundo', 'hint' => 'La media del día, no el pico.'],
        'size' => ['label' => 'Tamaño medio del evento (bytes)', 'hint' => 'Sin comprimir, tal como se envía. Una línea de log en JSON suele ocupar entre 300 y 1000.'],
        'retention' => ['label' => 'Retención (días)', 'hint' => 'Cuánto tiempo se puede buscar una línea.'],
        'ingest' => ['label' => 'Precio por GB ingerido ($)', 'hint' => 'La parte de la factura que va por GB.'],
        'index' => ['label' => 'Precio por millón de eventos indexados ($)', 'hint' => 'La parte que va por evento, para la retención indicada arriba.'],
        'ratio' => ['label' => 'Ratio de compresión en disco', 'hint' => 'En almacenamiento columnar de logs, normalmente 5–15×. Mide el tuyo.'],
    ],
    'submit' => 'Calcular',

    'result' => [
        'events_day' => 'Eventos al día',
        'events_month' => 'Eventos al mes',
        'ingested_day' => 'Ingerido al día',
        'ingested_month' => 'Ingerido al mes',
        'bill' => 'Factura SaaS por GB',
        'per_month' => '/ mes',
        'per_year' => ':amount al año',
        'ingest_line' => 'Ingesta: :volume × :price',
        'index_line' => 'Indexación (eventos): :events × :price/M',
        'self_hosted' => '{1} Autoalojado, el mismo :count día|[2,*] Autoalojado, los mismos :count días',
        'on_disk' => 'en disco',
        'disk_note' => ':raw de logs en bruto guardados a la vez, comprimidos :ratio×. La factura es lo que te cueste ese servidor: no crece con cada gigabyte.',
    ],

    'explainer' => [
        ['h2' => 'Cómo se calculan las cifras'],
        ['p' => 'Los eventos al día son los eventos por segundo × 86.400. El volumen es eventos × tamaño medio, en gigabytes decimales (10<sup>9</sup> bytes), porque es la unidad en la que facturan los proveedores. Un mes son 30 días.'],
        ['p' => 'La factura SaaS sigue el modelo de la mayoría de los proveedores de logs: un precio por gigabyte ingerido más un precio por millón de eventos disponibles para búsqueda durante un periodo de retención. Los valores iniciales son los precios de lista que Datadog publica para Log Management, comprobados el 9 de octubre de 2026: 0,10 US$ por GB ingerido y 1,70 US$ por millón de eventos indexados con 15 días de retención, con facturación anual (2,55 US$ bajo demanda). Una retención más larga, otros niveles y los descuentos negociados lo cambian; introduce las cifras de tu propio contrato.'],
        ['p' => 'La cifra del autoalojamiento es disco, no dinero: el volumen en bruto que tendrías en cada momento, dividido entre el ratio de compresión. Los logs se comprimen muy bien en un almacenamiento columnar, porque una columna de timestamps, severidades o nombres de servicio es casi toda repetición. Entre cinco y quince veces es lo habitual; la cifra real depende de lo variados que sean tus mensajes.'],
        ['h2' => 'Cómo medir tus propios datos'],
        ['p' => 'Para el ritmo, cuenta las líneas de un día y divide entre 86.400: basta con <code>wc -l</code> sobre el archivo de log de un día. Para el tamaño, divide los bytes de ese archivo entre sus líneas: <code>wc -c</code> y luego <code>wc -l</code>. Si ya usas ClickHouse, te dirá directamente el ratio de compresión de una tabla:'],
        ['code' => 'ratio'],
        ['h2' => 'Por qué las dos respuestas crecen de forma distinta'],
        ['p' => 'Una factura por GB crece en línea recta con cada línea de log que añades, y por eso los equipos acaban haciendo muestreo, descartando logs de depuración o acortando la retención para contenerla. El disco también crece, pero a una décima parte del ritmo y en escalones que compras una sola vez. Esa diferencia es la razón de ser de <a href=":home">Bilis</a>: logs, trazas y métricas de OpenTelemetry en tu propio servidor, sin una línea por gigabyte en ninguna factura. <a href=":datadog">Cómo se compara Bilis con Datadog</a>, límites incluidos.'],
    ],

    'faq' => [
        ['q' => '¿Cómo calculo el volumen de logs en GB al día?', 'a' => 'Multiplica los eventos por segundo por 86.400 y por el tamaño medio del evento en bytes, y divide entre 1.000.000.000. Por ejemplo, 1000 eventos por segundo de 500 bytes cada uno son 43,2 GB al día, o 1296 GB en un mes de 30 días.'],
        ['q' => '¿Cuánto cuesta por GB la gestión de logs de Datadog?', 'a' => 'El precio de lista de Datadog, comprobado el 9 de octubre de 2026, es de 0,10 US$ por GB ingerido más 1,70 US$ por millón de eventos de log indexados con 15 días de retención, con facturación anual. La indexación suele ser la parte mayor: con 1000 eventos por segundo de 500 bytes, son 4406 US$ de una factura mensual de 4536 US$.'],
        ['q' => '¿Cuánto disco necesitan los logs si los autoalojo?', 'a' => 'Multiplica el volumen diario por los días que los conservas y divide entre el ratio de compresión. Con 43,2 GB al día, 15 días de retención y una compresión de diez a uno, los logs ocupan 64,8 GB. Deja margen para los merges, las trazas y las métricas, y mide el ratio con tus propios datos.'],
        ['q' => '¿Cuánto ocupa una línea de log media?', 'a' => 'Depende del formato, así que mídelo: divide los bytes del archivo de log de un día entre su número de líneas. Una línea JSON estructurada con timestamp, nivel, servicio y unos pocos atributos suele ocupar entre 300 y 1000 bytes antes de comprimir, y los stack traces son mucho mayores.'],
    ],
];
