<?php

/*
 * The landing page, its partials included. Exception messages, log lines,
 * service names and commands stay in the views: they are data, not copy.
 */
return [

    'description' => 'Self-hosted logs, traces and metrics that you and your coding agent read alike — on your own box, in OpenTelemetry formats, with no per-GB bill.',

    'actions' => [
        'open_app' => 'Open the app',
        'run_yourself' => 'Run it yourself',
        'start_hosted' => 'Start free, hosted',
        'copy' => 'Copy',
        'copied' => 'Copied',
    ],

    'hero' => [
        'title_agent' => 'Your agent reads the logs.',
        'title_server' => 'You own the server.',
        'lead' => 'Bilis keeps your logs, traces, errors, alerts and uptime checks in one app. Claude Code or Cursor can ask it what broke. Run it yourself for free, or let us host it.',
    ],

    'story' => [
        'title' => 'One bad evening, start to finish.',
        'lead' => 'An example outage. The product behaves like this.',
        'hear' => [
            'title' => 'You hear about it.',
            'body' => 'Two regions fail twice in a row, so you get one message. A single bad route wouldn’t have woken you.',
            'down' => 'Checkout is down',
            'detail' => 'HTTP 503 from Frankfurt and Virginia',
        ],
        'ask' => [
            'title' => 'You ask.',
            'body' => 'Your agent finds the errors, opens the failing request and reads your code. In Bilis it can look at everything and change nothing.',
            'question' => 'Checkout is down. Why?',
            'errors' => 'TooManyConnections, 48 times since 20:11',
            'trace' => 'Checkout waited 30 seconds for the database',
            'answer' => 'The nightly export opens a connection for every order and never closes it. Checkout can’t get one. The fix is in <code class=":code">export.js</code>, line 48.',
        ],
        'merge' => [
            'title' => 'You merge the fix.',
            'body' => 'With Autofix on, the pull request is already waiting, written from the error and the request that failed. You read it and decide.',
            'pull' => 'Close connections after each export',
            'by' => 'Opened by Autofix',
        ],
        'check' => [
            'title' => 'It checks the fix worked.',
            'body' => 'Bilis goes back to the logs and tells you on the pull request whether the error stopped. You can go to bed.',
            'result' => 'The error stopped.',
            'since' => 'None since you merged',
            'merged' => 'You merged',
            'chart' => 'Errors per interval: they climb, fall as the fix is merged, and stay at zero.',
        ],
    ],

    'own' => [
        'title' => 'Three commands, and it’s yours.',
        'lead' => 'It’s the same software we host. No licence key, nothing held back for a bigger plan. For uptime checks, you also run a small probe in each place you want to check from.',
        'terminal' => 'Your server',
        'quickstart' => 'Read the quickstart',
        'points' => [
            'bill' => [
                'title' => 'No bill per gigabyte.',
                'body' => 'A noisy night costs you disk space.',
            ],
            'people' => [
                'title' => 'No price per person.',
                'body' => 'Invite whoever needs to look.',
            ],
            'leave' => [
                'title' => 'No lock-in.',
                'body' => 'Standard OpenTelemetry in, and the source is public.',
            ],
        ],
    ],

    'included' => [
        'title' => 'It’s all in the box.',
    ],

    'compare' => [
        'title' => 'Looking at Better Stack too?',
        'lead' => 'It’s a good product and it does more than Bilis. If you need a phone call at 3 am, choose them. If you want it on your own machine, choose us.',
        'aspect' => 'What to compare',
        'yes' => 'Yes',
        'no' => 'No',
        'rows' => [
            'runs' => [
                'label' => 'Where it runs',
                'bilis' => 'Your server, or ours',
                'other' => 'Their cloud. You can bring your own storage, or ask for a cluster in your own VPC',
            ],
            'pay' => [
                'label' => 'What you pay',
                'bilis' => 'Self-hosted: only your server. Hosted: free, or talk to us for more',
                'other' => 'Per gigabyte, plus :price a month for each person on call',
            ],
            'free' => [
                'label' => 'Hosted free plan',
                'bilis' => ':events logs and spans a day, kept :days days',
                'other' => 'For personal projects: 3 GB of logs and 3 GB of traces, kept 3 days',
            ],
            'agent' => [
                'label' => 'What an agent can do',
                'bilis' => 'Read. There is no tool that writes',
                'other' => 'Read and write, or read-only if you set it',
            ],
            'calls' => [
                'label' => 'Phone calls and on-call',
            ],
            'replay' => [
                'label' => 'Session replay, browser tests',
            ],
        ],
        'note' => 'From Better Stack’s public pages, read on :date; :price is the price when billed yearly. Better Stack is a trademark of Better Stack, Inc., which is not affiliated with Bilis.',
    ],

    'faq' => [
        'heading' => 'Questions about Bilis',
        'entries' => [
            'what' => [
                'q' => 'What is Bilis and what does it do?',
                'a' => 'Bilis is self-hosted, source-available observability software. It stores the logs, traces and metrics your services send over OpenTelemetry, links a log line to the request it came from, groups exceptions into issues, runs alerts and uptime checks, and lets coding agents read the same data over MCP.',
            ],
            'self_host' => [
                'q' => 'Can I self-host my logs, traces and metrics for free?',
                'a' => 'Yes. Bilis is free to self-host, with no plan, no per-gigabyte fee and no per-seat price; you pay for the server and its disk. It is source-available under FSL-1.1-ALv2, which allows internal commercial use but not offering Bilis to others as a competing service.',
            ],
            'agents' => [
                'q' => 'Can Claude Code or Cursor read my production logs?',
                'a' => 'Yes, through MCP. Bilis includes an MCP server with eleven read-only tools for logs, traces, metrics and alerts. You add one URL to Claude Code, Cursor or another MCP client, sign in through your browser and approve the connection. No API key is copied, and the agent cannot change your data in Bilis.',
            ],
            'hosted' => [
                'q' => 'Is there a hosted version of Bilis?',
                'a' => 'Yes. bilis.app has a Free plan that needs no card. It includes :events log records and spans a day per team, :points metric data points a day, and :days days of retention. Those allowances are soft, so going over them does not drop data. Larger plans are agreed by contact.',
            ],
            'requirements' => [
                'q' => 'What do I need to run Bilis on my own server?',
                'a' => 'A server with Docker is enough to start: one Compose file runs the web app, queue worker, scheduler, Redis and ClickHouse. For disk, plan on roughly 80–120 bytes per log line after compression. Bilis runs on one node with no replication, so backing up the data is your job.',
            ],
            'alerts' => [
                'q' => 'Does Bilis alert me when something breaks?',
                'a' => 'Yes. Bilis alert rules watch logs, traces or metrics and notify you by email, Slack or a signed webhook. New teams start with an email channel for new and regressed issues, and recommended rules are added for the data they send. Bilis has no on-call schedules or escalation policies.',
            ],
        ],
    ],

    'start' => [
        'title_production' => 'It’s your production.',
        'title_keep' => 'Keep it.',
        'body' => 'Self-hosting is free and has no plan. The hosted Free plan has published limits and needs no card. <a href=":url" class=":link">See pricing</a>.',
    ],

    'frame' => [
        'label' => 'The Bilis issues page',
        'nav' => [
            'dashboard' => 'Dashboard',
            'explore' => 'Explore',
            'logs' => 'Logs',
            'traces' => 'Traces',
            'metrics' => 'Metrics',
            'triage' => 'Triage',
            'issues' => 'Issues',
            'alerts' => 'Alerts',
            'uptime' => 'Uptime',
            'autofix' => 'Autofix',
        ],
        'summary' => '<span class=":strong">5 unresolved</span> · last 7 days · <span class=":alarm">1 regressed</span>',
        'unresolved' => 'Unresolved',
        'resolved' => 'Resolved',
        'all' => 'All',
        'issue' => 'Issue',
        'last_7_days' => 'Last 7 days',
        'events' => 'Events',
        'last_seen' => 'Last seen',
        'regressed' => 'Regressed',
        'new' => 'New',
        'seen' => ':minutesm ago',
    ],

    'waterfall' => [
        'label' => 'A trace waterfall: POST /checkout across three services, with the payment provider call failing after 590 milliseconds.',
        'summary' => '3 services · 6 spans · <span class=":alarm">1 failed</span>',
        'span' => 'Span',
        'took' => 'Took',
    ],

    'tail' => [
        'tailing' => 'Tailing',
        'scope' => 'all projects · last hour',
        'lines' => '<span data-live-tail-count>1284</span> lines',
        'time' => 'Time',
        'level' => 'Level',
        'service' => 'Service',
        'message' => 'Message',
    ],

];
