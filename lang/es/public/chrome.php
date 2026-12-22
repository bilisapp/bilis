<?php

/*
 * What every public page shares: the header, the footer, the titles and
 * descriptions a layout falls back to, and small parts used on several pages.
 *
 * `:name` is the product name and stays as it is. Product names (Datadog, MCP,
 * GitHub) and the licence name are not translated. HTML is allowed only where
 * the English line has it.
 */
return [

    'title' => ':name: logs, trazas y métricas autoalojados',
    'description' => 'Logs, trazas y métricas autoalojados que leen por igual tú y tu agente de programación: en tu servidor, en formatos de OpenTelemetry y sin factura por GB.',
    'social_image' => ':name: tus logs, en tu propio servidor.',

    'nav' => [
        'features' => 'Funciones',
        'mcp' => 'Agentes',
        'pricing' => 'Precios',
        'docs' => 'Docs',
        'blog' => 'Blog',
        'source' => 'Código',
        'open_app' => 'Abrir la app',
        'log_in' => 'Entrar',
        'get_started' => 'Empezar gratis',
    ],

    // The menus under Features and Learn. `plate` is the line on the drawing beside them.
    'menu' => [
        'label' => 'Principal',
        'learn' => 'Aprender',
        'open' => 'Abrir el menú',
        'close' => 'Cerrar el menú',
        'back' => 'Volver',
        'see' => 'Ver qué pasó',
        'know' => 'Saber cuándo falla',
        'fix' => 'Arreglarlo',
        'read' => 'Leer',
        'compare' => 'Comparar',
        'all_features' => 'Todas las funciones',
        'all_tools' => 'Todas las herramientas gratuitas',
        'learn_plate' => 'Siempre estuvo en los logs.',
        'items' => [
            'logs' => [
                'name' => 'Logs',
                'detail' => 'Busca en cada línea de tu app',
                'plate' => 'Siempre estuvo en los logs.',
            ],
            'traces' => [
                'name' => 'Trazas',
                'detail' => 'Ve qué hizo lenta una petición',
                'plate' => 'Algo va lento ahí dentro. Mira qué.',
            ],
            'metrics' => [
                'name' => 'Métricas',
                'detail' => 'Gráficos de tu app y tus servidores',
                'plate' => 'Míralo crecer antes de que importe.',
            ],
            'issues' => [
                'name' => 'Issues',
                'detail' => 'Errores repetidos, agrupados en uno',
                'plate' => 'Cuarenta y ocho errores. Un problema.',
            ],
            'alerts' => [
                'name' => 'Alertas',
                'detail' => 'Por correo, Slack o webhook',
                'plate' => 'Entérate antes de que reviente.',
            ],
            'uptime' => [
                'name' => 'Uptime',
                'detail' => 'Dos regiones deben coincidir',
                'plate' => 'Hacen falta dos para darlo por caído.',
            ],
            'status' => [
                'name' => 'Páginas de estado',
                'detail' => 'Avisa a tus clientes antes de que pregunten',
                'plate' => 'Avisa a tus clientes antes de que pregunten.',
            ],
            'agent' => [
                'name' => 'Conecta tu agente',
                'detail' => 'Claude Code, Cursor y otros',
                'plate' => 'Deja de pegar logs en tu agente.',
            ],
            'autofix' => [
                'name' => 'Autofix',
                'detail' => 'Un pull request para que lo revises',
                'plate' => 'Fusiona el arreglo. Mira cómo cesa el error.',
            ],
            'quickstart' => [
                'name' => 'Inicio rápido',
                'detail' => 'Ejecútalo en tu propio servidor',
            ],
            'blog' => [
                'name' => 'Blog',
                'detail' => 'Cómo está hecho Bilis, y por qué',
            ],
            'glossary' => [
                'name' => 'Glosario',
                'detail' => 'La jerga, en palabras sencillas',
            ],
            'timestamp' => [
                'detail' => 'De tiempo Unix a fecha, y al revés',
            ],
            'uptime_tool' => [
                'detail' => 'Cuánta caída permite un 99,9 %',
            ],
            'log_cost' => [
                'detail' => 'Lo que costarían tus logs',
            ],
            'log_levels' => [
                'detail' => 'Cuál usar, y cuándo',
            ],
            'datadog' => [
                'name' => 'Bilis y Datadog',
                'detail' => 'Coste y alcance, frente a frente',
            ],
        ],
    ],

    'footer' => [
        'label' => 'Pie de página',
        'tagline' => ':name: logs, trazas y métricas autoalojados que tu agente de programación puede leer.',
        'product' => 'Producto',
        'learn' => 'Aprender',
        'company' => 'Empresa',
        'tools' => 'Herramientas gratuitas',
        'glossary' => 'Glosario',
        'styleguide' => 'Guía de estilo',
        'contact' => 'Contacto',
        'github' => 'Código en GitHub',
        'terms' => 'Términos',
        'privacy' => 'Privacidad',
        'security' => 'Seguridad',
        // :operator is a company name and :address its postal address.
        'operator' => ':name está operado por :operator, :address, :country. Código fuente disponible bajo FSL-1.1-ALv2.',
        // :register names a court register and is not translated.
        'register' => 'Inscrita en: :register.',
    ],

    // The list of this page's other languages, in the footer.
    'languages' => 'Idioma',

    'faq_heading' => 'Preguntas frecuentes',

    // The tooltip on the "#" link beside a heading in a post or glossary term.
    'permalink' => 'Enlace permanente a esta sección',

    // The strip of assistants on the home page.
    'agent_clients' => [
        'title' => 'Se conecta al asistente que ya usas',
        'meta' => 'una URL · OAuth · sin clave',
        'custom_connector' => 'conector personalizado',
        'any' => 'O cualquier cliente que hable MCP sobre Streamable HTTP.',
        'trademarks' => 'Claude es una marca de Anthropic, ChatGPT de OpenAI, Gemini de Google, Cursor de Anysphere y GitHub Copilot de GitHub; :name no está afiliado a ninguna de ellas.',
    ],

];
