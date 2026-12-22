<?php

/*
 * The pricing page. No number belongs in this file: every published limit is
 * a placeholder filled from App\Services\Plans\PlanLimits.
 */
return [

    'title' => 'Pricing',
    'description' => 'Free on bilis.app, with published limits and no card. Anything larger is a conversation rather than a checkout — and self-hosting stays first-class and free.',

    'hero' => [
        'label' => 'Pricing',
        'title' => 'Free on bilis.app. Free on your own box.',
        'lead' => 'Bilis is free to use. The hosted Free plan on bilis.app includes :events events a day, :days-day retention and no card or trial. Self-hosting Bilis is free too, with no plan and no per-gigabyte fee: you pay only for your server. Teams that outgrow the hosted plan agree a larger one with us directly.',
    ],

    'plans' => [
        'label' => 'The plans',
        'title' => 'One that is free, and one that is a conversation',
        'free' => [
            'name' => 'Free',
            'price' => '€0 — no card',
            'lead' => 'Enough room to run a real service on, not a demo. Everything the product does is in here — logs, traces, metrics, issues, alerts, uptime checks, dashboards and autofix.',
            'facts' => [
                'projects' => ['fact' => ':total project|:total projects', 'detail' => 'per team — one project per application you ship from.'],
                'members' => ['fact' => ':total member|:total members', 'detail' => 'per team, the owner included.'],
                'events' => ['fact' => ':total event a day|:total events a day', 'detail' => 'log records plus spans, counted across the team from 00:00 UTC.'],
                'metric_points' => ['fact' => ':total metric data point a day|:total metric data points a day', 'detail' => 'one gauge reading, counter value or histogram point each, counted separately from events.'],
                'alert_rules' => ['fact' => ':total alert rule|:total alert rules', 'detail' => 'per team, over logs, traces or metrics. New and regressed issues notify without one.'],
                'retention' => ['fact' => ':total-day retention', 'detail' => 'for logs, spans and metrics, then deleted automatically.'],
                'requests' => ['fact' => ':total request a minute|:total requests a minute', 'detail' => 'per API key on the ingest endpoints. A batching exporter sends thousands of records per request.'],
                'features' => ['fact' => 'Every feature', 'detail' => 'no capability is held back for a paid tier that does not exist yet.'],
            ],
            'soft' => '<span class=":strong">These limits are soft, with one exception.</span> Going over does not drop a log line, reject a span, or block a button; the dashboard starts saying so at :percent%. The exception is requests a minute: past it, ingest answers a 429 with Retry-After, and OpenTelemetry exporters wait and retry.',
            'open_dashboard' => 'Open the dashboard',
            'create_account' => 'Create an account',
        ],
        'team' => [
            'name' => 'Team',
            'price' => 'Contact us',
            'lead' => 'For a team whose volume, retention or headcount has outgrown the Free plan. Same product, more room, and a person who answers.',
            'facts' => [
                'projects' => ['fact' => 'More projects and members', 'detail' => 'as many as your team actually has.'],
                'retention' => ['fact' => 'Longer retention', 'detail' => 'when :days days is not enough to close an incident.'],
                'volume' => ['fact' => 'Higher volume', 'detail' => 'sized to what you send rather than to a tier boundary.'],
                'support' => ['fact' => 'Priority support', 'detail' => 'a direct line rather than the general inbox.'],
            ],
            'no_list' => '<span class=":strong">No price list yet.</span> We are sizing it with the first teams rather than guessing at a table of tiers. Tell us what you run and we come back with a number.',
            'contact' => 'Tell us what you run',
        ],
    ],

    'compare' => [
        'label' => 'Side by side',
        'title' => 'Bilis hosted Free plan compared with self-hosting',
        'aspect' => 'Limit',
        'hosted' => 'Hosted Free (bilis.app)',
        'self_hosted' => 'Self-hosted',
        'rows' => [
            'price' => ['aspect' => 'Price', 'hosted' => '€0, no card', 'self_hosted' => '€0 for Bilis; you pay for the server'],
            'projects' => ['aspect' => 'Projects per team', 'hosted' => ':projects', 'self_hosted' => 'No plan limit'],
            'members' => ['aspect' => 'Members per team', 'hosted' => ':members', 'self_hosted' => 'No plan limit'],
            'events' => ['aspect' => 'Log records and spans a day', 'hosted' => ':events per team', 'self_hosted' => 'What your disk holds'],
            'metric_points' => ['aspect' => 'Metric data points a day', 'hosted' => ':points per team', 'self_hosted' => 'What your disk holds'],
            'alert_rules' => ['aspect' => 'Alert rules per team', 'hosted' => ':rules', 'self_hosted' => 'No plan limit'],
            'retention' => ['aspect' => 'Retention', 'hosted' => ':days days', 'self_hosted' => ':days days by default; you can change it'],
            'requests' => ['aspect' => 'Ingest requests a minute, per API key', 'hosted' => ':requests, then a retryable 429', 'self_hosted' => ':requests by default; you can change it or turn it off'],
            'uptime' => ['aspect' => 'Uptime checks', 'hosted' => 'Run by our probes', 'self_hosted' => 'You run at least one probe'],
            'operations' => ['aspect' => 'Upgrades and server upkeep', 'hosted' => 'Us', 'self_hosted' => 'You, backups included'],
        ],
        'note' => 'Hosted allowances other than requests a minute are soft: going over them drops nothing and blocks nothing.',
    ],

    'self_hosting' => [
        'label' => 'Self-hosting',
        'title' => 'Self-hosting stays first-class',
        'body' => 'The hosted service is a convenience, not the product\'s real home. Bilis is source-available under the <a href=":url" class=":link" target="_blank" rel="noopener noreferrer">Functional Source License</a>, and an instance you run yourself has <span class=":strong">no plan to buy or outgrow</span>. What retention costs you there is disk you already pay for: roughly 80–120 bytes per log line after compression.',
        'limits' => 'Limits and behaviour',
        'source' => 'Read the source',
    ],

    'faq' => [
        'label' => 'Questions',
        'heading' => 'Questions about Bilis pricing',
        'entries' => [
            'logs' => [
                'q' => 'How many logs can I send on the Bilis free plan?',
                'a' => 'The hosted Bilis Free plan includes :events events a day per team, where one log record or one span is one event. Metric data points have a separate allowance of :points a day. Logs, spans and metrics are kept for :days days. A self-hosted Bilis has no plan limits.',
            ],
            'over' => [
                'q' => 'What happens if I go over the free plan limits?',
                'a' => 'Bilis does not drop, reject or switch off anything when a team passes its daily events, metric points, projects, members or alert rules. The dashboard shows it, and we get in touch if it stays that way. Only :requests ingest requests a minute per API key is enforced, with a 429 that exporters retry.',
            ],
            'event' => [
                'q' => 'What counts as an event on the Bilis free plan?',
                'a' => 'One log record or one span is one event in Bilis. A trace of forty spans is forty events, and a batch of five thousand log lines in one request is five thousand. The count restarts at 00:00 UTC. Metric data points are not events: each gauge reading, counter value or histogram point counts towards its own allowance.',
            ],
            'pay' => [
                'q' => 'Can I pay for a larger Bilis plan?',
                'a' => 'Not through a checkout: nothing on the Bilis pricing page is purchasable today. If your team needs more volume, longer retention or more members than the Free plan includes, tell us what you run through the contact form and we agree a plan with you directly.',
            ],
            'storage' => [
                'q' => 'Where does bilis.app store my data?',
                'a' => 'The hosted Bilis service stores logs, traces and metrics on :provider hardware in :country. The privacy policy lists the sub-processors and how long each kind of data is kept. If the data has to stay on your own infrastructure, self-host Bilis instead; the software is the same.',
            ],
            'leave' => [
                'q' => 'Can I move from hosted Bilis to my own server?',
                'a' => 'Yes, at any time and without asking us. The hosted service and self-hosted Bilis run the same source-available software, so you can start your own instance and point your exporters at it with a new API key. There is no contract on the Free plan, and your data remains yours.',
            ],
        ],
        'more' => 'Anything else: <a href=":contact" class=":link">write to us</a>, or read the <a href=":terms" class=":link">terms</a> and the <a href=":privacy" class=":link">privacy policy</a>.',
    ],

];
