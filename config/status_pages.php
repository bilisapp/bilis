<?php

/*
|--------------------------------------------------------------------------
| Public Status Pages: custom domains
|--------------------------------------------------------------------------
|
| A customer can serve a status page from their own domain
| (specs/status-pages.md, "Custom domains"). Traefik polls Bilis for the
| verified domains, routes them here and gets their certificates. All three of
| target, token and service must be set; otherwise the feature is off, the
| editor does not offer it and the Traefik endpoint answers 404.
|
*/

return [

    'domains' => [

        /*
         * The hostname customers point their CNAME at. It must resolve to the
         * machine Traefik runs on.
         */
        'target' => strtolower(rtrim(trim((string) env('BILIS_STATUS_DOMAINS_TARGET', '')), '.')),

        'traefik' => [

            /*
             * The bearer token Traefik sends when it polls.
             */
            'token' => (string) env('BILIS_STATUS_DOMAINS_TRAEFIK_TOKEN', ''),

            /*
             * Where Traefik sends the traffic: a service it already knows
             * (`https-0-<uuid>@docker` on Coolify) or a URL
             * (`http://bilis:8080`).
             */
            'service' => (string) env('BILIS_STATUS_DOMAINS_TRAEFIK_SERVICE', ''),

            /*
             * Names from Traefik's static configuration. The defaults are
             * Coolify's.
             */
            'http_entrypoint' => (string) env('BILIS_STATUS_DOMAINS_TRAEFIK_HTTP_ENTRYPOINT', 'http'),
            'https_entrypoint' => (string) env('BILIS_STATUS_DOMAINS_TRAEFIK_HTTPS_ENTRYPOINT', 'https'),
            'cert_resolver' => (string) env('BILIS_STATUS_DOMAINS_TRAEFIK_CERT_RESOLVER', 'letsencrypt'),
        ],

        /*
         * How long a verified domain may be without its DNS records before it
         * is switched off.
         */
        'grace_hours' => 72,

        /*
         * How long an unverified domain is looked up before Bilis waits for
         * someone to press "Check again".
         */
        'pending_days' => 7,
    ],

];
