<?php

return [
    'title' => 'Calculadora de uptime: SLA, caída y presupuesto de error',
    'description' => 'Convierte un porcentaje de uptime o SLA en tiempo de inactividad por día, semana, 30 días y año, y calcula el presupuesto de error y el burn rate.',
    'heading' => 'Calculadora de uptime: inactividad permitida y presupuesto de error',
    'answer' => 'Un objetivo de uptime del 99,9 % permite 43 minutos y 12 segundos de inactividad en 30 días, u 8 horas, 45 minutos y 36 segundos en un año de 365 días. Escribe tu propio objetivo para ver la inactividad permitida, el presupuesto de error que deja y, según tu tasa de errores actual, a qué ritmo se consume.',

    'fields' => [
        'slo' => ['label' => 'Objetivo de uptime, SLA o SLO (%)', 'hint' => 'La proporción de tiempo o de peticiones que debe ir bien.'],
        'window' => ['label' => 'Ventana (días)', 'hint' => 'El periodo en el que se mide el objetivo.'],
        'errors' => ['label' => 'Errores ahora mismo (%)', 'hint' => 'La proporción de peticiones que fallan. 100 es una caída total.'],
    ],
    'submit' => 'Calcular',

    'result' => [
        'allowed' => '{1} Inactividad permitida con un :target % en :count día|[2,*] Inactividad permitida con un :target % en :count días',
        'budget' => 'El presupuesto de error es el :budget % de la ventana.',
        'no_budget' => 'Un objetivo del 100 % no deja presupuesto de error: cualquier fallo lo incumple.',
        'day' => 'Un día',
        'week' => 'Una semana',
        'month' => '30 días',
        'year' => 'Un año',
        'burn' => 'Burn rate con un :errors % de errores',
        'burn_undefined' => 'No hay presupuesto que consumir',
        'burn_none' => 'Sin errores, así que el presupuesto no se está gastando.',
        'exhausted' => 'Un presupuesto completo se agota en :duration (:hours horas).',
        'lasts' => 'Un presupuesto completo dura :duration, así que no se gasta antes de que termine la ventana.',
    ],

    'explainer' => [
        ['h2' => 'Tiempo de inactividad permitido del 99 % al 99,999 %'],
        ['head' => ['Uptime', 'Un día', 'Una semana', '30 días', 'Un año (365 días)'], 'table' => 'targets'],
        ['p' => 'La inactividad permitida es la duración del periodo × (100 % − objetivo). Cada nueve adicional la divide entre diez. Los contratos suelen medir un mes natural en lugar de 30 días, y muchos excluyen el mantenimiento planificado, así que lee la definición antes de comparar dos números.'],
        ['h2' => 'Presupuesto de error y burn rate'],
        ['p' => 'El presupuesto de error es lo que sobra del objetivo: un objetivo del 99,9 % puede fallar el 0,1 % del tiempo. El burn rate, o velocidad de consumo, dice a qué ritmo lo estás gastando. Es la proporción de errores que observas dividida entre el presupuesto, así que un burn rate de 1 agota el presupuesto justo al final de la ventana.'],
        ['code' => 'formula'],
        ['p' => 'Con un 99,9 % en 30 días, un 5 % de errores consume 50 veces más rápido de lo debido y agota un presupuesto completo en 14,4 horas. <a href="https://sre.google/workbook/alerting-on-slos/">El manual de SRE de Google</a> sugiere avisar a la persona de guardia con un burn rate de 14,4 durante una hora, que gasta el 2 % de un presupuesto de 30 días, y de 6 durante seis horas, que gasta el 5 %.'],
        ['h2' => 'Qué pueden medir de verdad tus comprobaciones'],
        ['p' => 'Una comprobación de uptime solo sabe lo que vio en cada ejecución. Si tiene que fallar dos veces seguidas para contar como caída, una interrupción más corta que el intervalo entre dos ejecuciones nunca puede quedar registrada, y solo se registra con seguridad la que dura dos intervalos.'],
        ['head' => ['Intervalo de comprobación', 'Caída más corta que puede contar', 'Siempre se detecta a partir de', 'Mayor objetivo a 30 días que puede juzgar'], 'table' => 'resolutions'],
        ['p' => 'La última columna es el objetivo más alto cuyo presupuesto de 30 días todavía admite una caída que la comprobación detecta con seguridad. Por encima, puedes incumplir el objetivo sin que la comprobación lo note. Mide esos objetivos con los datos de las peticiones: la proporción de spans o líneas de log con error tiene en cuenta cada petición, no una por minuto.'],
        ['p' => ':quorum <a href=":uptime">Cómo juzga Bilis una comprobación de uptime</a>.'],
    ],
    'quorum' => '{1} Estos son los intervalos a los que <a href=":home">Bilis</a> ejecuta sus propias comprobaciones. Da un sitio por caído cuando al menos :count región ha fallado en sus dos últimas ejecuciones.|[2,*] Estos son los intervalos a los que <a href=":home">Bilis</a> ejecuta sus propias comprobaciones. Da un sitio por caído cuando al menos :count regiones han fallado, cada una, en sus dos últimas ejecuciones, así que un fallo de red cerca de una sonda no cuenta como una caída tuya. Si a una instalación autoalojada solo le informa una región, decide esa.',

    'faq' => [
        ['q' => '¿Cuánto tiempo de inactividad permite un uptime del 99,9 %?', 'a' => 'Un uptime del 99,9 % permite 1 minuto y 26 segundos de inactividad al día, 10 minutos y 5 segundos a la semana, 43 minutos y 12 segundos en 30 días y 8 horas, 45 minutos y 36 segundos en un año de 365 días.'],
        ['q' => '¿Qué diferencia hay entre un uptime del 99,9 % y del 99,99 %?', 'a' => 'Un factor de diez. En 30 días, el 99,9 % permite 43 minutos y 12 segundos de inactividad y el 99,99 %, 4 minutos y 19 segundos. Con un 99,99 %, un solo incidente que obligue a despertar a alguien suele gastar el margen de todo el mes.'],
        ['q' => '¿Qué es un presupuesto de error?', 'a' => 'Un presupuesto de error (error budget) es la cantidad de fallos que permite un objetivo de nivel de servicio: 100 % menos el objetivo. Un objetivo del 99,9 % tiene un presupuesto del 0,1 %, que en 30 días son 43 minutos de caída total o una petición fallida de cada mil.'],
        ['q' => '¿Cómo se calcula el burn rate?', 'a' => 'Divide la proporción de errores que observas entre el presupuesto de error. Con un objetivo del 99,9 % el presupuesto es del 0,1 %, así que un 5 % de errores es un burn rate de 50. Divide la ventana entre el burn rate para saber cuánto dura un presupuesto completo: 30 días entre 50 son 14,4 horas.'],
        ['q' => '¿Qué diferencia hay entre un SLA y un SLO?', 'a' => 'Un SLO es un objetivo que te fijas tú, como que el 99,9 % de las peticiones vaya bien en 30 días. Un SLA es una promesa a un cliente con una consecuencia asociada, normalmente un abono. Los equipos mantienen el SLO más estricto que el SLA para enterarse antes que el cliente.'],
    ],
];
