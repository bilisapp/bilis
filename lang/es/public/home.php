<?php

/*
 * The landing page, its partials included. Exception messages, log lines,
 * service names and commands stay in the views: they are data, not copy.
 */
return [

    'description' => 'Logs, trazas y métricas autoalojados que leen por igual tú y tu agente de programación: en tu servidor, en formatos de OpenTelemetry y sin factura por GB.',

    'actions' => [
        'open_app' => 'Abrir la app',
        'run_yourself' => 'Instálalo tú',
        'start_hosted' => 'Empezar gratis, alojado',
        'copy' => 'Copiar',
        'copied' => 'Copiado',
    ],

    'hero' => [
        'title_agent' => 'Tu agente lee los logs.',
        'title_server' => 'El servidor es tuyo.',
        'lead' => 'Bilis reúne tus logs, trazas, errores, alertas y comprobaciones de uptime en una sola app. Claude Code o Cursor pueden preguntarle qué falló. Ejecútalo gratis en tu servidor, o deja que lo alojemos nosotros.',
    ],

    'story' => [
        'title' => 'Una mala noche, de principio a fin.',
        'lead' => 'Una caída de ejemplo. El producto se comporta así.',
        'hear' => [
            'title' => 'Te enteras.',
            'body' => 'Dos regiones fallan dos veces seguidas, así que recibes un mensaje. Una sola ruta mala no te habría despertado.',
            'down' => 'El checkout está caído',
            'detail' => 'HTTP 503 desde Fráncfort y Virginia',
        ],
        'ask' => [
            'title' => 'Preguntas.',
            'body' => 'Tu agente encuentra los errores, abre la petición que falló y lee tu código. En Bilis puede verlo todo y no cambiar nada.',
            'question' => 'El checkout está caído. ¿Por qué?',
            'errors' => 'TooManyConnections, 48 veces desde las 20:11',
            'trace' => 'El checkout esperó 30 segundos a la base de datos',
            'answer' => 'La exportación nocturna abre una conexión por cada pedido y nunca la cierra. El checkout se queda sin ninguna. El arreglo va en <code class=":code">export.js</code>, línea 48.',
        ],
        'merge' => [
            'title' => 'Fusionas el arreglo.',
            'body' => 'Con Autofix activado, el pull request ya te espera, escrito a partir del error y de la petición que falló. Lo lees y decides.',
            'pull' => 'Cerrar las conexiones tras cada exportación',
            'by' => 'Abierto por Autofix',
        ],
        'check' => [
            'title' => 'Comprueba que funcionó.',
            'body' => 'Bilis vuelve a los logs y te dice en el pull request si el error cesó. Ya puedes irte a dormir.',
            'result' => 'El error cesó.',
            'since' => 'Ninguno desde la fusión',
            'merged' => 'Fusionado',
            'chart' => 'Errores por intervalo: suben, bajan al fusionar el arreglo y se quedan en cero.',
        ],
    ],

    'own' => [
        'title' => 'Tres comandos, y es tuyo.',
        'lead' => 'Es el mismo software que alojamos nosotros. Sin clave de licencia y sin nada reservado para un plan mayor. Para las comprobaciones de uptime, ejecutas además una pequeña sonda en cada lugar desde el que quieras comprobar.',
        'terminal' => 'Tu servidor',
        'quickstart' => 'Leer el inicio rápido',
        'points' => [
            'bill' => [
                'title' => 'Sin factura por gigabyte.',
                'body' => 'Una noche ruidosa te cuesta espacio en disco.',
            ],
            'people' => [
                'title' => 'Sin precio por persona.',
                'body' => 'Invita a quien necesite mirar.',
            ],
            'leave' => [
                'title' => 'Sin ataduras.',
                'body' => 'Entra OpenTelemetry estándar, y el código es público.',
            ],
        ],
    ],

    'included' => [
        'title' => 'Viene todo incluido.',
    ],

    'compare' => [
        'title' => '¿También estás mirando Better Stack?',
        'lead' => 'Es un buen producto y hace más que Bilis. Si necesitas una llamada a las 3 de la mañana, elígelos a ellos. Si lo quieres en tu propia máquina, elígenos a nosotros.',
        'aspect' => 'Qué comparar',
        'yes' => 'Sí',
        'no' => 'No',
        'rows' => [
            'runs' => [
                'label' => 'Dónde se ejecuta',
                'bilis' => 'En tu servidor o en el nuestro',
                'other' => 'En su nube. Puedes usar tu propio almacenamiento o pedir un clúster en tu propia VPC',
            ],
            'pay' => [
                'label' => 'Qué pagas',
                'bilis' => 'Autoalojado: solo tu servidor. Alojado: nada, o habla con nosotros si necesitas más',
                'other' => 'Por gigabyte, más :price al mes por cada persona de guardia',
            ],
            'free' => [
                'label' => 'Plan gratuito alojado',
                'bilis' => ':events logs y spans al día, guardados :days días',
                'other' => 'Para proyectos personales: 3 GB de logs y 3 GB de trazas, guardados 3 días',
            ],
            'agent' => [
                'label' => 'Qué puede hacer un agente',
                'bilis' => 'Leer. No hay ninguna herramienta que escriba',
                'other' => 'Leer y escribir, o solo leer si lo configuras',
            ],
            'calls' => [
                'label' => 'Llamadas y guardias',
            ],
            'replay' => [
                'label' => 'Repetición de sesiones, pruebas de navegador',
            ],
        ],
        'note' => 'Según las páginas públicas de Better Stack, leídas el :date; :price es el precio con pago anual. Better Stack es una marca de Better Stack, Inc., que no está afiliada a Bilis.',
    ],

    'faq' => [
        'heading' => 'Preguntas sobre Bilis',
        'entries' => [
            'what' => [
                'q' => '¿Qué es Bilis y qué hace?',
                'a' => 'Bilis es un software de observabilidad autoalojado y con el código fuente disponible. Guarda los logs, trazas y métricas que tus servicios envían por OpenTelemetry, enlaza cada línea de log con la petición de la que procede, agrupa las excepciones en issues, ejecuta alertas y comprobaciones de uptime, y permite que los agentes de programación lean los mismos datos por MCP.',
            ],
            'self_host' => [
                'q' => '¿Puedo autoalojar mis logs, trazas y métricas gratis?',
                'a' => 'Sí. Autoalojar Bilis es gratis, sin plan, sin tarifa por gigabyte y sin precio por usuario; pagas el servidor y su disco. El código fuente está disponible bajo FSL-1.1-ALv2, que permite el uso comercial interno, pero no ofrecer Bilis a terceros como un servicio que compita con él.',
            ],
            'agents' => [
                'q' => '¿Pueden Claude Code o Cursor leer mis logs de producción?',
                'a' => 'Sí, mediante MCP. Bilis incluye un servidor MCP con once herramientas de solo lectura para logs, trazas, métricas y alertas. Añades una URL a Claude Code, Cursor u otro cliente MCP, inicias sesión en el navegador y apruebas la conexión. No se copia ninguna API key, y el agente no puede cambiar tus datos en Bilis.',
            ],
            'hosted' => [
                'q' => '¿Hay una versión alojada de Bilis?',
                'a' => 'Sí. bilis.app tiene un plan Free que no pide tarjeta. Incluye :events registros de log y spans al día por equipo, :points puntos de datos de métricas al día y :days días de retención. Esos límites son orientativos, así que superarlos no descarta datos. Los planes más grandes se acuerdan por contacto directo.',
            ],
            'requirements' => [
                'q' => '¿Qué necesito para ejecutar Bilis en mi propio servidor?',
                'a' => 'Para empezar basta un servidor con Docker: un solo archivo Compose ejecuta la aplicación web, el worker de colas, el planificador, Redis y ClickHouse. En disco, calcula unos 80–120 bytes por línea de log después de comprimir. Bilis funciona en un solo nodo sin replicación, así que las copias de seguridad corren de tu cuenta.',
            ],
            'alerts' => [
                'q' => '¿Bilis me avisa cuando algo se rompe?',
                'a' => 'Sí. Las reglas de alerta de Bilis vigilan logs, trazas o métricas y te avisan por correo, Slack o un webhook firmado. Los equipos nuevos empiezan con un canal de correo para issues nuevos y reaparecidos, y se añaden reglas recomendadas para los datos que envían. Bilis no tiene turnos de guardia ni políticas de escalado.',
            ],
        ],
    ],

    'start' => [
        'title_production' => 'Es tu producción.',
        'title_keep' => 'Quédatela.',
        'body' => 'Autoalojarlo es gratis y no tiene plan. El plan Free alojado tiene límites publicados y no pide tarjeta. <a href=":url" class=":link">Ver precios</a>.',
    ],

    'frame' => [
        'label' => 'La página de issues de Bilis',
        'nav' => [
            'dashboard' => 'Dashboard',
            'explore' => 'Explorar',
            'logs' => 'Logs',
            'traces' => 'Trazas',
            'metrics' => 'Métricas',
            'triage' => 'Triaje',
            'issues' => 'Issues',
            'alerts' => 'Alertas',
            'uptime' => 'Uptime',
            'autofix' => 'Autofix',
        ],
        'summary' => '<span class=":strong">5 sin resolver</span> · últimos 7 días · <span class=":alarm">1 reaparecido</span>',
        'unresolved' => 'Sin resolver',
        'resolved' => 'Resueltos',
        'all' => 'Todos',
        'issue' => 'Issue',
        'last_7_days' => 'Últimos 7 días',
        'events' => 'Eventos',
        'last_seen' => 'Visto',
        'regressed' => 'Reaparecido',
        'new' => 'Nuevo',
        'seen' => 'hace :minutes min',
    ],

    'waterfall' => [
        'label' => 'Una traza en cascada: POST /checkout a través de tres servicios, en la que la llamada al proveedor de pagos falla tras 590 milisegundos.',
        'summary' => '3 servicios · 6 spans · <span class=":alarm">1 fallido</span>',
        'span' => 'Span',
        'took' => 'Duración',
    ],

    'tail' => [
        'tailing' => 'En vivo',
        'scope' => 'todos los proyectos · última hora',
        'lines' => '<span data-live-tail-count>1284</span> líneas',
        'time' => 'Hora',
        'level' => 'Nivel',
        'service' => 'Servicio',
        'message' => 'Mensaje',
    ],

];
