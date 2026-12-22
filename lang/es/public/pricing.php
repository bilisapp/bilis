<?php

/*
 * The pricing page. No number belongs in this file: every published limit is
 * a placeholder filled from App\Services\Plans\PlanLimits.
 */
return [

    'title' => 'Precios',
    'description' => 'Gratis en bilis.app, con límites publicados y sin tarjeta. Algo mayor se habla, no se paga en línea. Y autoalojarlo sigue siendo gratis y de pleno derecho.',

    'hero' => [
        'label' => 'Precios',
        'title' => 'Gratis en bilis.app. Gratis en tu propio servidor.',
        'lead' => 'Usar Bilis es gratis. El plan Free alojado en bilis.app incluye :events eventos al día, :days días de retención y no pide tarjeta ni tiene periodo de prueba. Autoalojar Bilis también es gratis, sin plan ni tarifa por gigabyte: solo pagas tu servidor. Los equipos a los que se les queda pequeño el plan alojado acuerdan uno mayor directamente con nosotros.',
    ],

    'plans' => [
        'label' => 'Los planes',
        'title' => 'Uno que es gratis y otro que es una conversación',
        'free' => [
            'name' => 'Free',
            'price' => '0 €, sin tarjeta',
            'lead' => 'Espacio suficiente para un servicio de verdad, no para una demo. Aquí está todo lo que hace el producto: logs, trazas, métricas, issues, alertas, comprobaciones de uptime, dashboards y Autofix.',
            'facts' => [
                'projects' => ['fact' => ':total proyecto|:total proyectos', 'detail' => 'por equipo: un proyecto por cada aplicación desde la que envías datos.'],
                'members' => ['fact' => ':total miembro|:total miembros', 'detail' => 'por equipo, incluido el propietario.'],
                'events' => ['fact' => ':total evento al día|:total eventos al día', 'detail' => 'registros de log más spans, contados en todo el equipo desde las 00:00 UTC.'],
                'metric_points' => ['fact' => ':total punto de datos de métricas al día|:total puntos de datos de métricas al día', 'detail' => 'uno por cada lectura de gauge, valor de contador o punto de histograma, contados aparte de los eventos.'],
                'alert_rules' => ['fact' => ':total regla de alerta|:total reglas de alerta', 'detail' => 'por equipo, sobre logs, trazas o métricas. Los issues nuevos y reaparecidos avisan sin necesidad de una.'],
                'retention' => ['fact' => ':total días de retención', 'detail' => 'para logs, spans y métricas; después se eliminan automáticamente.'],
                'requests' => ['fact' => ':total petición por minuto|:total peticiones por minuto', 'detail' => 'por API key en los endpoints de ingesta. Un exportador que agrupa en lotes envía miles de registros por petición.'],
                'features' => ['fact' => 'Todas las funciones', 'detail' => 'no se reserva ninguna para un nivel de pago que todavía no existe.'],
            ],
            'soft' => '<span class=":strong">Estos límites son orientativos, con una excepción.</span> Superarlos no descarta una línea de log, no rechaza un span ni bloquea un botón; el dashboard empieza a avisarlo al llegar al :percent %. La excepción son las peticiones por minuto: por encima de ese límite, la ingesta responde un 429 con Retry-After, y los exportadores de OpenTelemetry esperan y reintentan.',
            'open_dashboard' => 'Abrir el dashboard',
            'create_account' => 'Crear una cuenta',
        ],
        'team' => [
            'name' => 'Team',
            'price' => 'Contáctanos',
            'lead' => 'Para un equipo cuyo volumen, retención o número de personas ya no cabe en el plan Free. El mismo producto, más espacio y una persona que responde.',
            'facts' => [
                'projects' => ['fact' => 'Más proyectos y miembros', 'detail' => 'tantos como tenga tu equipo en realidad.'],
                'retention' => ['fact' => 'Mayor retención', 'detail' => 'para cuando :days días no bastan para cerrar un incidente.'],
                'volume' => ['fact' => 'Más volumen', 'detail' => 'ajustado a lo que envías y no a la frontera entre dos niveles.'],
                'support' => ['fact' => 'Soporte prioritario', 'detail' => 'una línea directa en lugar del buzón general.'],
            ],
            'no_list' => '<span class=":strong">Todavía no hay lista de precios.</span> La estamos dimensionando con los primeros equipos en lugar de adivinar una tabla de niveles. Cuéntanos qué ejecutas y te respondemos con una cifra.',
            'contact' => 'Cuéntanos qué ejecutas',
        ],
    ],

    'compare' => [
        'label' => 'Lado a lado',
        'title' => 'El plan Free alojado de Bilis frente al autoalojamiento',
        'aspect' => 'Límite',
        'hosted' => 'Free alojado (bilis.app)',
        'self_hosted' => 'Autoalojado',
        'rows' => [
            'price' => ['aspect' => 'Precio', 'hosted' => '0 €, sin tarjeta', 'self_hosted' => '0 € por Bilis; tú pagas el servidor'],
            'projects' => ['aspect' => 'Proyectos por equipo', 'hosted' => ':projects', 'self_hosted' => 'Sin límite de plan'],
            'members' => ['aspect' => 'Miembros por equipo', 'hosted' => ':members', 'self_hosted' => 'Sin límite de plan'],
            'events' => ['aspect' => 'Registros de log y spans al día', 'hosted' => ':events por equipo', 'self_hosted' => 'Lo que quepa en tu disco'],
            'metric_points' => ['aspect' => 'Puntos de datos de métricas al día', 'hosted' => ':points por equipo', 'self_hosted' => 'Lo que quepa en tu disco'],
            'alert_rules' => ['aspect' => 'Reglas de alerta por equipo', 'hosted' => ':rules', 'self_hosted' => 'Sin límite de plan'],
            'retention' => ['aspect' => 'Retención', 'hosted' => ':days días', 'self_hosted' => ':days días por defecto; puedes cambiarla'],
            'requests' => ['aspect' => 'Peticiones de ingesta por minuto y API key', 'hosted' => ':requests; después, un 429 que se puede reintentar', 'self_hosted' => ':requests por defecto; puedes cambiarlo o desactivarlo'],
            'uptime' => ['aspect' => 'Comprobaciones de uptime', 'hosted' => 'Las ejecutan nuestras sondas', 'self_hosted' => 'Tú ejecutas al menos una sonda'],
            'operations' => ['aspect' => 'Actualizaciones y mantenimiento del servidor', 'hosted' => 'Nosotros', 'self_hosted' => 'Tú, copias de seguridad incluidas'],
        ],
        'note' => 'Salvo las peticiones por minuto, los límites del plan alojado son orientativos: superarlos no descarta ni bloquea nada.',
    ],

    'self_hosting' => [
        'label' => 'Autoalojamiento',
        'title' => 'El autoalojamiento sigue siendo una opción de pleno derecho',
        'body' => 'El servicio alojado es una comodidad, no el verdadero hogar del producto. El código fuente de Bilis está disponible bajo la <a href=":url" class=":link" target="_blank" rel="noopener noreferrer">Functional Source License</a>, y una instancia que ejecutas tú <span class=":strong">no tiene un plan que comprar ni que se te quede pequeño</span>. Lo que cuesta ahí la retención es disco que ya pagas: unos 80–120 bytes por línea de log después de comprimir.',
        'limits' => 'Límites y comportamiento',
        'source' => 'Leer el código',
    ],

    'faq' => [
        'label' => 'Preguntas',
        'heading' => 'Preguntas sobre los precios de Bilis',
        'entries' => [
            'logs' => [
                'q' => '¿Cuántos logs puedo enviar con el plan gratuito de Bilis?',
                'a' => 'El plan Free alojado de Bilis incluye :events eventos al día por equipo, donde un registro de log o un span es un evento. Los puntos de datos de métricas tienen un límite aparte de :points al día. Los logs, spans y métricas se conservan :days días. Un Bilis autoalojado no tiene límites de plan.',
            ],
            'over' => [
                'q' => '¿Qué pasa si supero los límites del plan gratuito?',
                'a' => 'Bilis no descarta, rechaza ni desactiva nada cuando un equipo supera sus eventos diarios, puntos de métricas, proyectos, miembros o reglas de alerta. El dashboard lo muestra, y nos ponemos en contacto si la situación se mantiene. Solo se aplica de forma estricta el límite de :requests peticiones de ingesta por minuto y API key, con un 429 que los exportadores reintentan.',
            ],
            'event' => [
                'q' => '¿Qué cuenta como evento en el plan gratuito de Bilis?',
                'a' => 'En Bilis, un registro de log o un span es un evento. Una traza de cuarenta spans son cuarenta eventos, y un lote de cinco mil líneas de log en una petición son cinco mil. El recuento vuelve a empezar a las 00:00 UTC. Los puntos de datos de métricas no son eventos: cada lectura de gauge, valor de contador o punto de histograma cuenta para su propio límite.',
            ],
            'pay' => [
                'q' => '¿Puedo pagar por un plan de Bilis más grande?',
                'a' => 'No mediante un proceso de compra: hoy no se puede comprar nada en la página de precios de Bilis. Si tu equipo necesita más volumen, más retención o más miembros de los que incluye el plan Free, cuéntanos qué ejecutas en el formulario de contacto y acordamos un plan contigo directamente.',
            ],
            'storage' => [
                'q' => '¿Dónde guarda bilis.app mis datos?',
                'a' => 'El servicio alojado de Bilis guarda los logs, trazas y métricas en hardware de :provider en :country. La política de privacidad enumera los subencargados del tratamiento y cuánto se conserva cada tipo de dato. Si los datos tienen que quedarse en tu propia infraestructura, autoaloja Bilis; el software es el mismo.',
            ],
            'leave' => [
                'q' => '¿Puedo pasar del Bilis alojado a mi propio servidor?',
                'a' => 'Sí, en cualquier momento y sin pedírnoslo. El servicio alojado y el Bilis autoalojado ejecutan el mismo software de código fuente disponible, así que puedes arrancar tu propia instancia y apuntar a ella tus exportadores con una API key nueva. El plan Free no tiene contrato y tus datos siguen siendo tuyos.',
            ],
        ],
        'more' => 'Para cualquier otra cosa, <a href=":contact" class=":link">escríbenos</a> o lee los <a href=":terms" class=":link">términos</a> y la <a href=":privacy" class=":link">política de privacidad</a>.',
    ],

];
