<?php

return [
    'title' => 'Uptime calculator: SLA, downtime and error budget',
    'description' => 'Convert an uptime or SLA percentage to allowed downtime a day, week, 30 days and year, and work out the error budget, burn rate and time to exhaustion.',
    'heading' => 'Uptime calculator: allowed downtime and error budget',
    'answer' => 'A 99.9% uptime target allows 43 minutes 12 seconds of downtime in 30 days, or 8 hours 45 minutes 36 seconds in a 365-day year. Enter your own target to get its allowed downtime, the error budget it leaves and, from the error rate you see now, how fast that budget burns.',

    'fields' => [
        'slo' => ['label' => 'Uptime target, SLA or SLO (%)', 'hint' => 'The share of time or requests that must succeed.'],
        'window' => ['label' => 'Window (days)', 'hint' => 'The period the target is measured over.'],
        'errors' => ['label' => 'Errors right now (%)', 'hint' => 'The share of requests failing. 100 is a full outage.'],
    ],
    'submit' => 'Calculate',

    'result' => [
        'allowed' => '{1} Allowed downtime at :target% over :count day|[2,*] Allowed downtime at :target% over :count days',
        'budget' => 'The error budget is :budget% of the window.',
        'no_budget' => 'A 100% target leaves no error budget: any failure breaks it.',
        'day' => 'A day',
        'week' => 'A week',
        'month' => '30 days',
        'year' => 'A year',
        'burn' => 'Burn rate at :errors% errors',
        'burn_undefined' => 'No budget to burn',
        'burn_none' => 'No errors, so the budget is not being spent.',
        'exhausted' => 'A full budget is gone in :duration (:hours hours).',
        'lasts' => 'A full budget lasts :duration, so it is not spent before the window ends.',
    ],

    'explainer' => [
        ['h2' => 'Allowed downtime from 99% to 99.999%'],
        ['head' => ['Uptime', 'A day', 'A week', '30 days', 'A year (365 days)'], 'table' => 'targets'],
        ['p' => 'Allowed downtime is the length of the period × (100% − target). Each extra nine divides it by ten. Contracts often measure a calendar month rather than 30 days, and many leave out planned maintenance, so read the definition before you compare two numbers.'],
        ['h2' => 'Error budget and burn rate'],
        ['p' => 'The error budget is what the target leaves over: a 99.9% objective may fail 0.1% of the time. Burn rate says how fast you are spending it. It is the error ratio you observe divided by the budget, so a burn rate of 1 uses the budget up exactly at the end of the window.'],
        ['code' => 'formula'],
        ['p' => 'At 99.9% over 30 days, 5% errors burn 50 times too fast and a full budget is gone in 14.4 hours. <a href="https://sre.google/workbook/alerting-on-slos/">Google\'s SRE workbook</a> suggests paging at a burn rate of 14.4 over an hour, which spends 2% of a 30-day budget, and at 6 over six hours, which spends 5%.'],
        ['h2' => 'What your checks can actually measure'],
        ['p' => 'An uptime check only knows what it saw on each run. If a check has to fail twice in a row before it counts as down, an outage shorter than the interval between two runs can never be recorded, and only one that lasts two intervals is certain to be.'],
        ['head' => ['Check interval', 'Shortest outage that can count', 'Always caught from', 'Highest 30-day target it can judge'], 'table' => 'resolutions'],
        ['p' => 'The last column is the highest target whose 30-day budget still holds one outage the check is certain to catch. Above it, you can miss the target without the check noticing. Measure those objectives from request data instead: the share of failed spans or log lines sees every request, not one a minute.'],
        ['p' => ':quorum <a href=":uptime">How Bilis judges an uptime check</a>.'],
    ],
    'quorum' => '{1} These are the intervals <a href=":home">Bilis</a> runs its own checks at. It calls a site down when at least :count region has failed its last two runs.|[2,*] These are the intervals <a href=":home">Bilis</a> runs its own checks at. It calls a site down when at least :count regions have each failed their last two runs, so a network fault near one probe does not count as your outage. With only one region reporting to a self-hosted install, that one decides.',

    'faq' => [
        ['q' => 'How much downtime does 99.9% uptime allow?', 'a' => '99.9% uptime allows 1 minute 26 seconds of downtime a day, 10 minutes 5 seconds a week, 43 minutes 12 seconds in 30 days and 8 hours 45 minutes 36 seconds in a 365-day year.'],
        ['q' => 'What is the difference between 99.9% and 99.99% uptime?', 'a' => 'A factor of ten. Over 30 days, 99.9% allows 43 minutes 12 seconds of downtime and 99.99% allows 4 minutes 19 seconds. At 99.99%, one incident that a person has to wake up for usually spends the whole month\'s allowance.'],
        ['q' => 'What is an error budget?', 'a' => 'An error budget is the amount of failure a service level objective permits: 100% minus the target. A 99.9% objective has a budget of 0.1%, which over 30 days is 43 minutes of full outage or one failed request in every thousand.'],
        ['q' => 'How do I calculate burn rate?', 'a' => 'Divide the error ratio you observe by the error budget. With a 99.9% objective the budget is 0.1%, so 5% errors is a burn rate of 50. Divide the window by the burn rate to see how long a full budget lasts: 30 days divided by 50 is 14.4 hours.'],
        ['q' => 'What is the difference between an SLA and an SLO?', 'a' => 'An SLO is a target you set for yourself, such as 99.9% of requests succeeding over 30 days. An SLA is a promise to a customer with a consequence attached, usually a credit. Teams keep the SLO stricter than the SLA, so they find out before the customer does.'],
    ],
];
