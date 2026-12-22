<?php

return [
    'title' => 'Niveles de log: qué significan y sus equivalencias',
    'description' => 'Niveles de log en syslog, PSR-3, Python, Log4j, slog de Go, pino, .NET y Ruby: números, nombres y su lugar en la escala de severidad de OpenTelemetry.',
    'heading' => 'Niveles de log y sus equivalencias entre lenguajes',
    'answer' => 'Los niveles de log ordenan las líneas de log por gravedad: de TRACE a FATAL, pasando por DEBUG, INFO, WARN y ERROR. Cada sistema los numera a su manera: syslog cuenta hacia abajo desde 7, Python sube de diez en diez y Go empieza por debajo de cero. OpenTelemetry los sitúa todos en una misma escala del 1 al 24.',

    'field' => 'Nombre o número del nivel',
    'placeholder' => 'warning, CRIT, 40, 17…',
    'submit' => 'Buscar',

    'result' => [
        'example' => 'Un ejemplo: qué significa <span class="font-mono text-foreground">:level</span>. Escribe cualquier otro nivel para buscarlo.',
        'none' => 'Ningún sistema llama <span class="font-mono text-foreground">:level</span> a un nivel. Un registro que llega con un texto de severidad desconocido y sin número se guarda como no especificado (severidad 0); envía <code class="font-mono">SeverityNumber</code> para ir sobre seguro.',
        'as_text' => 'Como texto de severidad, <span class="font-mono">:level</span> se lee como',
        'as_number' => 'Como SeverityNumber de OpenTelemetry, :level es',
    ],

    'table' => [
        'level' => 'Nivel',
        'value' => 'Valor',
    ],

    'explainer' => [
        ['h2' => 'La escala de severidad de OpenTelemetry'],
        ['p' => 'OpenTelemetry asigna a cada registro de log un <code>SeverityNumber</code> del 1 al 24, en seis rangos de cuatro, y un <code>SeverityText</code> opcional con el nombre que el origen le dio al nivel. Dentro de un rango, un número mayor es más grave: <code>ERROR2</code> (18) es peor que <code>ERROR</code> (17). Cero significa no especificado.'],
        ['head' => ['Rango', 'Números', 'Significado'], 'rows' => [
            ['<code>TRACE</code>', '1–4', 'Detalle paso a paso, normalmente desactivado en producción.'],
            ['<code>DEBUG</code>', '5–8', 'Diagnóstico que lee un desarrollador mientras persigue un bug.'],
            ['<code>INFO</code>', '9–12', 'Eventos normales que merece la pena registrar: una petición atendida, un trabajo terminado.'],
            ['<code>WARN</code>', '13–16', 'Algo inesperado de lo que el sistema se recuperó.'],
            ['<code>ERROR</code>', '17–20', 'Una operación falló; puede que alguien tenga que mirarlo.'],
            ['<code>FATAL</code>', '21–24', 'El proceso o el servicio no puede continuar.'],
        ]],
        ['h2' => 'Por qué no coinciden los números de cada sistema'],
        ['p' => 'Cada sistema eligió su dirección y su separación. Syslog (RFC 5424) va de 0, Emergency, a 7, Debug, porque en el protocolo un número menor era más urgente. Log4j mantuvo esa dirección, de cien en cien. Python y pino suben de diez en diez; las implementaciones de PSR-3, como Monolog, suben de cien en cien con pasos intermedios para Notice y Alert, y <code>slog</code> de Go pone Info en 0, de modo que Debug es negativo. Ninguno de esos números se puede comparar directamente, y ese es justo el problema que resuelve una escala común.'],
        ['h2' => 'Cómo se decide la columna de la derecha'],
        ['p' => 'Cuando un registro llega solo con el <em>nombre</em> del nivel, ese nombre se busca, sin distinguir mayúsculas de minúsculas, en una lista de alias: <code>warning</code> y <code>warn</code> son 13, <code>critical</code> es 18, <code>alert</code> 19, <code>emergency</code> y <code>fatal</code> 21. La columna de arriba la calcula la misma función que usa <a href=":home">Bilis</a> en la ingesta, así que es lo que Bilis guarda. Un SDK que envía <code>SeverityNumber</code> por su cuenta siempre tiene prioridad: si tu exportador convierte el <code>CRITICAL</code> de Python en <code>FATAL</code>, eso es lo que verás.'],
        ['h2' => 'Cómo elegir un nivel'],
        ['p' => 'Usa <strong>ERROR</strong> cuando algo falló y nadie gestiona el fallo más arriba; <strong>WARN</strong> cuando se gestionó, pero no debería seguir pasando; <strong>INFO</strong> para los eventos que querrías en la cronología de un incidente; <strong>DEBUG</strong> para lo que solo necesitas mientras arreglas uno. Las alertas que faltan y las que sobran suelen venir de equivocarse en los dos primeros.'],
    ],

    'faq' => [
        ['q' => '¿Cuáles son los niveles de log por orden de gravedad?', 'a' => 'De menos a más grave: TRACE, DEBUG, INFO, WARN, ERROR y FATAL. Son los seis rangos que define OpenTelemetry. Muchos sistemas usan solo algunos o añaden pasos intermedios, como el Notice de syslog entre Info y Warning, o Critical y Alert entre Error y Emergency.'],
        ['q' => '¿Cuáles son los niveles de severidad de syslog?', 'a' => 'La RFC 5424 define ocho severidades de syslog: 0 Emergency, 1 Alert, 2 Critical, 3 Error, 4 Warning, 5 Notice, 6 Informational y 7 Debug. Un número menor es más grave, al contrario que en Python, pino y OpenTelemetry.'],
        ['q' => '¿Qué diferencia hay entre WARN y ERROR?', 'a' => 'Un ERROR dice que una operación falló: no se atendió una petición, no terminó un trabajo. Un WARN dice que pasó algo inesperado, pero el sistema se recuperó, como un reintento que salió bien. Si nadie va a hacer nada al respecto, no es ninguno de los dos, e INFO es el nivel adecuado.'],
        ['q' => '¿Qué significa un SeverityNumber de OpenTelemetry igual a 17?', 'a' => 'El SeverityNumber 17 es ERROR, el más bajo de los cuatro valores de error. OpenTelemetry reserva del 17 al 20 para los errores, y dentro del rango un número mayor es peor. Los números del 13 al 16 son avisos y los del 21 al 24, errores fatales.'],
        ['q' => '¿Qué nivel de log debo usar en producción?', 'a' => 'INFO es el umbral habitual en producción: conserva los eventos que explican un incidente y deja fuera el detalle paso a paso de DEBUG y TRACE. Bájalo a DEBUG en un solo servicio mientras persigues un bug y luego vuelve a subirlo, porque la salida de depuración puede multiplicar el volumen de logs.'],
    ],
];
