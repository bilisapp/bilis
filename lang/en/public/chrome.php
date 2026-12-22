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

    'title' => ':name — self-hosted logs, traces and metrics',
    'description' => 'Self-hosted logs, traces and metrics that you and your coding agent read alike — on your own box, in OpenTelemetry formats, with no per-GB bill.',
    'social_image' => ':name — your logs, on your own box.',

    'nav' => [
        'features' => 'Features',
        'mcp' => 'Agents',
        'pricing' => 'Pricing',
        'docs' => 'Docs',
        'blog' => 'Blog',
        'source' => 'Source',
        'open_app' => 'Open the app',
        'log_in' => 'Log in',
        'get_started' => 'Start free',
    ],

    // The menus under Features and Learn. `plate` is the line on the drawing beside them.
    'menu' => [
        'label' => 'Main',
        'learn' => 'Learn',
        'open' => 'Open menu',
        'close' => 'Close menu',
        'back' => 'Back',
        'see' => 'See what happened',
        'know' => 'Know when it breaks',
        'fix' => 'Get it fixed',
        'read' => 'Read',
        'compare' => 'Compare',
        'all_features' => 'All features',
        'all_tools' => 'All free tools',
        'learn_plate' => 'It was in the logs all along.',
        'items' => [
            'logs' => [
                'name' => 'Logs',
                'detail' => 'Search every line your app logs',
                'plate' => 'It was in the logs all along.',
            ],
            'traces' => [
                'name' => 'Traces',
                'detail' => 'See what made a request slow',
                'plate' => 'Something in there is slow. See what.',
            ],
            'metrics' => [
                'name' => 'Metrics',
                'detail' => 'Chart your app and servers',
                'plate' => 'See it growing before it matters.',
            ],
            'issues' => [
                'name' => 'Issues',
                'detail' => 'Repeated errors, grouped into one',
                'plate' => 'Forty-eight errors. One problem.',
            ],
            'alerts' => [
                'name' => 'Alerts',
                'detail' => 'By email, Slack or webhook',
                'plate' => 'Hear about it before it pops.',
            ],
            'uptime' => [
                'name' => 'Uptime',
                'detail' => 'Two regions have to agree',
                'plate' => 'It takes two to call it down.',
            ],
            'status' => [
                'name' => 'Status pages',
                'detail' => 'Tell customers before they ask',
                'plate' => 'Tell customers before they ask.',
            ],
            'agent' => [
                'name' => 'Connect your agent',
                'detail' => 'Claude Code, Cursor and others',
                'plate' => 'Stop pasting logs into your agent.',
            ],
            'autofix' => [
                'name' => 'Autofix',
                'detail' => 'A pull request for you to review',
                'plate' => 'Merge the fix. Watch the error stop.',
            ],
            'quickstart' => [
                'name' => 'Quickstart',
                'detail' => 'Run it on your own server',
            ],
            'blog' => [
                'name' => 'Blog',
                'detail' => 'How Bilis is built, and why',
            ],
            'glossary' => [
                'name' => 'Glossary',
                'detail' => 'The jargon, in plain English',
            ],
            'timestamp' => [
                'detail' => 'Unix time to a date, and back',
            ],
            'uptime_tool' => [
                'detail' => 'How much downtime 99.9% allows',
            ],
            'log_cost' => [
                'detail' => 'What your logs would cost',
            ],
            'log_levels' => [
                'detail' => 'Which one to use, and when',
            ],
            'datadog' => [
                'name' => 'Bilis and Datadog',
                'detail' => 'Cost and scope, side by side',
            ],
        ],
    ],

    'footer' => [
        'label' => 'Footer',
        'tagline' => ':name — self-hosted logs, traces and metrics your coding agent can read.',
        'product' => 'Product',
        'learn' => 'Learn',
        'company' => 'Company',
        'tools' => 'Free tools',
        'glossary' => 'Glossary',
        'styleguide' => 'Styleguide',
        'contact' => 'Contact',
        'github' => 'Source on GitHub',
        'terms' => 'Terms',
        'privacy' => 'Privacy',
        'security' => 'Security',
        // :operator is a company name and :address its postal address.
        'operator' => ':name is operated by :operator, :address, :country. Source-available under FSL-1.1-ALv2.',
        // :register names a court register and is not translated.
        'register' => 'Registered in :register.',
    ],

    // The list of this page's other languages, in the footer.
    'languages' => 'Language',

    'faq_heading' => 'Frequently asked questions',

    // The tooltip on the "#" link beside a heading in a post or glossary term.
    'permalink' => 'Permalink to this section',

    // The strip of assistants on the home page.
    'agent_clients' => [
        'title' => 'Connects to the assistant you already use',
        'meta' => 'one URL · OAuth · no key',
        'custom_connector' => 'custom connector',
        'any' => 'Or any client that speaks MCP over Streamable HTTP.',
        'trademarks' => 'Claude is a trademark of Anthropic, ChatGPT of OpenAI, Gemini of Google, Cursor of Anysphere and GitHub Copilot of GitHub; :name is not affiliated with any of them.',
    ],

];
