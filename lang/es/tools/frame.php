<?php

/*
 * What every tool page shares, and the /tools index.
 *
 * In all of these files: `:name` is filled in by the page, HTML is allowed in
 * `explainer` blocks and nowhere else, and code, units, header names and
 * severity names are not translated.
 */

return [
    'breadcrumb' => 'Ruta de navegación',
    'home' => 'Inicio',
    'tools' => 'Herramientas gratuitas',
    'more' => 'Más herramientas gratuitas',
    'faq' => 'Preguntas frecuentes',
    'copy' => 'Copiar',
    'copied' => 'Copiado',
    'about' => 'Estas herramientas son obra de :name: logs, trazas y métricas autoalojados que leen por igual tú y tu agente de programación, guardados en tu propio servidor en los formatos de OpenTelemetry. <a href=":features" class=":class">Mira lo que hace</a> o <a href=":docs" class=":class">lee la documentación</a>.',

    'million' => ':value millón|:value millones',
    'billion' => ':value mil millones',

    'duration' => [
        'days' => ':count d',
        'hours' => ':count h',
        'minutes' => ':count min',
        'seconds' => ':count s',
    ],

    'index' => [
        'title' => 'Herramientas gratuitas para logs, trazas y uptime',
        'description' => 'Calculadoras de coste de logs, uptime y percentiles, generador de configuración del Collector, decodificadores, niveles de log y vista de crawler.',
        'heading' => 'Pequeñas herramientas para las dudas que plantean los logs y las trazas',
        'intro' => 'Sin registro, sin instalar nada, y cada resultado es un enlace que puedes pegar en un ticket. También funcionan sin JavaScript.',
        'about' => 'Obra de :name: logs, trazas y métricas autoalojados que leen por igual tú y tu agente de programación. Alojarlo en tu servidor es gratis y es una opción de pleno derecho; también existe un plan Free alojado por nosotros. <a href=":features" class=":class">Mira lo que hace</a>.',
    ],
];
