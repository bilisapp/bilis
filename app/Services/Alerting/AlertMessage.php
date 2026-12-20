<?php

namespace App\Services\Alerting;

use App\Enums\AlertCondition;
use App\Enums\AlertEventType;
use App\Enums\AlertSeverity;
use App\Models\AlertEvent;
use App\Models\NotificationChannel;
use App\Models\Team;
use App\Services\Alerting\Sources\AlertExample;
use App\Services\Alerting\Sources\TraceAlertSource;
use Carbon\CarbonImmutable;

/**
 * What one notification says, shaped once so email, Slack and the webhook
 * say the same thing (specs/alerting.md, "Notifications").
 *
 * `$payload` is the Standard Webhooks `data` object; the other fields are the
 * human rendering of it.
 */
final readonly class AlertMessage
{
    /**
     * What every notification from a template rule ends with.
     */
    public const TEMPLATE_FOOTER = 'Bilis set this alert up automatically. Tune it or turn it off:';

    /**
     * @param  string  $type  the webhook event type, e.g. `alert.firing`
     * @param  string  $title  one line: `[FIRING] Checkout error spike — service.name=checkout`
     * @param  string  $headline  one sentence on what happened
     * @param  array<string, string>  $facts  label => value, in display order
     * @param  string|null  $url  the explorer over the evaluated window
     * @param  array<string, mixed>  $payload
     * @param  string|null  $footer  the last line, for a rule Bilis set up itself (specs/alerting-defaults.md §4)
     * @param  list<AlertExample>  $examples  what the window was made of, most first (firing events only)
     */
    public function __construct(
        public string $type,
        public string $title,
        public string $headline,
        public array $facts,
        public ?string $url,
        public string $state,
        public ?AlertSeverity $severity,
        public CarbonImmutable $occurredAt,
        public array $payload,
        public ?string $footer = null,
        public array $examples = [],
    ) {}

    /**
     * The message for a recorded event. The rule may be gone (history
     * outlives it) and issue events never had one.
     */
    public static function fromEvent(AlertEvent $event): self
    {
        $rule = $event->rule;
        $team = $event->team;
        $context = $event->context ?? [];
        $labels = $event->labels;
        $occurredAt = CarbonImmutable::instance($event->occurred_at);
        [$from, $to] = self::window($context);

        $state = match ($event->type) {
            AlertEventType::Firing => 'firing',
            AlertEventType::Resolved => 'resolved',
            AlertEventType::RuleError => 'error',
            AlertEventType::IssueNew => 'new',
            AlertEventType::IssueRegressed => 'regressed',
            AlertEventType::UptimeDown => 'down',
            AlertEventType::UptimeRecovered => 'recovered',
            AlertEventType::UptimeTlsExpiring => 'tls_expiring',
        };

        $isIssue = self::isIssueEvent($event);
        $isUptime = $event->type->isUptime();
        // Judged as recorded: the threshold, comparison and severity were
        // frozen on the event, so a rule edited since never rewrites it.
        $condition = $event->judgedCondition();
        $severity = $event->judgedSeverity();
        $name = $rule !== null ? $rule->name : ($isIssue ? 'Issue' : 'Deleted rule');

        $explorer = match (true) {
            $isUptime => self::uptimeLink($event, $team),
            $rule !== null && $from !== null && $to !== null => AlertExplorerLink::forRule($rule, $team, $labels, $from, $to),
            default => self::issuesLink($event, $team),
        };

        // The rule's live page: its series, its chart and what it is catching now.
        $ruleUrl = $rule !== null
            ? route('alerts.show', ['current_team' => $team->slug, 'alertRule' => $rule->id])
            : null;
        $editUrl = $rule !== null
            ? route('alerts.edit', ['current_team' => $team->slug, 'alertRule' => $rule->id])
            : null;

        $offset = self::compareOffset($context);
        $normal = $offset !== null ? self::normalText($context, $offset) : null;
        $examples = $event->type === AlertEventType::Firing ? self::examples($context) : [];

        $facts = $isUptime ? self::uptimeFacts($event, $context) : ($isIssue ? self::issueFacts($event, $context) : array_filter([
            'Value' => $event->value !== null ? self::valueText($event, $event->value, $normal) : null,
            'Counted' => self::countedText($event, $context, $offset),
            'Threshold' => $condition !== null && $event->threshold !== null
                ? $condition->value.' '.self::valueText($event, $event->threshold, $normal)
                : null,
            'Severity' => $severity?->value,
            'Window' => $from !== null && $to !== null ? self::windowText($from, $to) : null,
            'Labels' => $labels !== [] ? self::labelText($labels) : null,
        ], fn (?string $value): bool => $value !== null));

        return new self(
            type: 'alert.'.$event->type->value,
            title: $isUptime ? self::uptimeTitle($event, $context) : ($isIssue
                ? self::issueTitle($event, $context)
                : '['.strtoupper(str_replace('_', ' ', $event->type->value)).'] '.$name.($labels !== [] ? ' — '.self::labelText($labels) : '')),
            headline: self::headline($event, $condition, $context),
            facts: $facts,
            url: $explorer,
            state: $state,
            severity: $severity,
            occurredAt: $occurredAt,
            payload: [
                'event_id' => $event->id,
                'rule' => $rule === null ? null : [
                    'id' => $rule->id,
                    'name' => $rule->name,
                    'severity' => $rule->severity->value,
                    'template_key' => $rule->template_key,
                ],
                'labels' => (object) $labels,
                'value' => $event->value,
                'threshold' => $event->threshold,
                'condition' => $condition?->value,
                'state' => $state,
                'severity' => $severity?->value,
                'window' => $from !== null && $to !== null
                    ? ['from' => $from->toIso8601ZuluString(), 'to' => $to->toIso8601ZuluString()]
                    : null,
                'error' => $event->type === AlertEventType::RuleError && is_string($context['error'] ?? null) ? $context['error'] : null,
                'issue' => $isIssue ? self::issuePayload($context) : null,
                'uptime' => $isUptime ? self::uptimePayload($event, $context) : null,
                'reading' => $isIssue || $isUptime ? null : self::readingPayload($context),
                'examples' => array_map(fn (AlertExample $example): array => $example->toArray(), $examples),
                'links' => ['explorer' => $explorer, 'rule' => $ruleUrl, 'edit' => $editUrl],
            ],
            footer: $rule !== null && $rule->isTemplate() && $editUrl !== null
                ? self::TEMPLATE_FOOTER.' '.$editUrl
                : null,
            examples: $examples,
        );
    }

    /**
     * A clearly-labelled message that exists only to prove a channel works.
     */
    public static function test(NotificationChannel $channel): self
    {
        $now = CarbonImmutable::now();

        return new self(
            type: 'alert.test',
            title: '[TEST] Bilis notification test',
            headline: "This is a test notification for the \"{$channel->name}\" channel. Nothing is firing.",
            facts: [],
            url: null,
            state: 'test',
            severity: null,
            occurredAt: $now,
            payload: [
                'event_id' => null,
                'rule' => null,
                'labels' => (object) [],
                'value' => null,
                'threshold' => null,
                'condition' => null,
                'state' => 'test',
                'severity' => null,
                'window' => null,
                'error' => null,
                'issue' => null,
                'uptime' => null,
                'reading' => null,
                'examples' => [],
                'links' => ['explorer' => null, 'rule' => null, 'edit' => null],
            ],
        );
    }

    /**
     * A number as a person reads it: no float noise, at most four decimals —
     * except below 0.0001, where four decimals would print a real value as
     * `0`, so it keeps three significant digits (`0.0000312`).
     */
    public static function number(float $value): string
    {
        $magnitude = abs($value);
        $decimals = $magnitude > 0 && $magnitude < 0.0001
            ? min(20, 2 - (int) floor(log10($magnitude)))
            : 4;

        $text = rtrim(rtrim(number_format($value, $decimals, '.', ''), '0'), '.');

        return $text === '-0' ? '0' : $text;
    }

    /**
     * @param  array<string, string>  $labels
     */
    public static function labelText(array $labels): string
    {
        ksort($labels, SORT_STRING);

        return implode(', ', array_map(
            fn (string $key, string $value): string => "{$key}={$value}",
            array_keys($labels),
            $labels,
        ));
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private static function headline(AlertEvent $event, ?AlertCondition $condition, array $context): string
    {
        $noData = ($context['no_data'] ?? false) === true || $event->value === null;
        $offset = self::compareOffset($context);
        $comparison = $condition !== null && $event->threshold !== null
            ? self::comparison($condition).' the threshold of '.($offset !== null ? self::number($event->threshold).'×' : self::valueText($event, $event->threshold))
            : null;
        $belowFloor = ($context['below_floor'] ?? false) === true && is_numeric($context['reading'] ?? null);
        $belowMinimum = ($context['below_minimum'] ?? false) === true && is_int($context['events'] ?? null);

        return match ($event->type) {
            AlertEventType::Firing => match (true) {
                $noData => 'No data arrived in the window, and the rule treats that as firing.',
                $offset !== null => self::comparedHeadline($event, $context, $offset, $comparison),
                $comparison !== null => 'The value is '.self::valueText($event, (float) $event->value).", {$comparison}.",
                default => 'The value is '.self::valueText($event, (float) $event->value).'.',
            },
            AlertEventType::Resolved => match (true) {
                $belowMinimum => 'Resolved: only '.self::rows($context['events'], $context)
                    .' in the window'
                    .(is_int($context['min_events'] ?? null) ? ', under the rule\'s minimum of '.number_format($context['min_events']) : '')
                    .' — too few to judge, so the rule stopped firing.',
                $belowFloor => 'Resolved: '.self::readingName($event).' is '.self::valueText($event, (float) $context['reading'])
                    .(is_numeric($context['min_value'] ?? null) ? ', under the rule\'s floor of '.self::valueText($event, (float) $context['min_value']) : '')
                    .' — too low to matter, whatever it was before.',
                $noData => in_array($context['source'] ?? null, ['logs', 'traces'], true)
                    ? 'Resolved: nothing matched in the window.'
                    : 'Resolved: no data arrived in the window.',
                $offset !== null => 'Resolved: back to '.self::number((float) $event->value).'× '.self::normalText($context, $offset)
                    .(is_int($context['events'] ?? null) ? ' ('.self::rows($context['events'], $context).' in the window)' : '').'.',
                default => 'Resolved: the value is back to '.self::valueText($event, (float) $event->value).'.',
            },
            AlertEventType::RuleError => 'The rule could not be evaluated: '
                .(is_string($context['error'] ?? null) ? rtrim($context['error'], '.') : 'unknown error').'.',
            AlertEventType::IssueNew => self::issueWhere('A new issue was seen', $context)
                .(is_int($context['events'] ?? null) ? ' — '.self::eventCount($context['events']).' so far.' : '.'),
            AlertEventType::IssueRegressed => self::issueWhere('A resolved issue was seen again', $context)
                .(is_string($context['resolved_at'] ?? null)
                    ? ', after it was resolved on '.CarbonImmutable::parse($context['resolved_at'])->utc()->format('Y-m-d H:i').' UTC.'
                    : '.'),
            AlertEventType::UptimeDown => self::uptimeDownHeadline($context),
            AlertEventType::UptimeRecovered => self::uptimeCheckName($context).' is back up'
                .(is_int($context['duration_seconds'] ?? null) ? ' after '.self::durationText($context['duration_seconds']) : '').'.',
            AlertEventType::UptimeTlsExpiring => 'The TLS certificate of '.self::uptimeCheckName($context).' expires '
                .(is_string($context['tls_expires_at'] ?? null)
                    ? 'on '.CarbonImmutable::parse($context['tls_expires_at'])->utc()->format('Y-m-d H:i').' UTC'
                    : 'soon')
                .(is_int($context['days_left'] ?? null) ? ', in '.self::dayCount($context['days_left']) : '').'.',
        };
    }

    /**
     * A compared reading in words: `21 matching log lines in the window,
     * against none at the same time last week — 21×, above the threshold of
     * 3×.` A count names both counts, a ratio or a percentile both readings
     * (the multiple alone on an event recorded before readings were kept).
     *
     * @param  array<string, mixed>  $context
     */
    private static function comparedHeadline(AlertEvent $event, array $context, int $offset, ?string $comparison): string
    {
        $value = self::number((float) $event->value).'×';
        $then = self::isDailyPeak($context) ? 'at the worst of a usual day' : 'at the same time '.self::offsetText($offset);
        $tail = $comparison !== null ? " — {$value}, {$comparison}." : " — {$value}.";

        if (self::isComparedCount($event) && is_int($context['events'] ?? null) && is_numeric($context['baseline'] ?? null)) {
            $baseline = (int) $context['baseline'];

            return ucfirst(self::rows($context['events'], $context)).' in the window, against '
                .($baseline === 0 ? 'none' : number_format($baseline))." {$then}{$tail}";
        }

        if (is_numeric($context['reading'] ?? null) && is_numeric($context['baseline'] ?? null)) {
            return ucfirst(self::readingName($event)).' was '.self::valueText($event, (float) $context['reading'])
                .', against '.self::valueText($event, (float) $context['baseline'])." {$then}{$tail}";
        }

        return "The reading is {$value} what it was {$then}".($comparison !== null ? ", {$comparison}." : '.');
    }

    /**
     * Whether the rule compared event counts (`count`/`rate`), whose baseline
     * is a number of rows rather than a value.
     */
    private static function isComparedCount(AlertEvent $event): bool
    {
        return in_array($event->rule?->query['aggregation'] ?? null, ['count', 'rate'], true);
    }

    /**
     * `21 matching log lines`, `1 span`.
     *
     * @param  array<string, mixed>  $context
     */
    private static function rows(int $count, array $context): string
    {
        $noun = match ($context['source'] ?? null) {
            'logs' => $count === 1 ? 'matching log line' : 'matching log lines',
            'traces' => $count === 1 ? 'span' : 'spans',
            default => $count === 1 ? 'event' : 'events',
        };

        return number_format($count).' '.$noun;
    }

    /**
     * The "Counted" fact: how many rows the reading was over, and the
     * baseline's count for a compared count rule.
     *
     * @param  array<string, mixed>  $context
     */
    private static function countedText(AlertEvent $event, array $context, ?int $offset): ?string
    {
        if (! is_int($context['events'] ?? null) || ! in_array($context['source'] ?? null, ['logs', 'traces'], true)) {
            return null;
        }

        $text = self::rows($context['events'], $context).' in the window';

        if ($offset !== null && self::isComparedCount($event) && is_numeric($context['baseline'] ?? null)) {
            $text .= ', '.number_format((int) $context['baseline']).' '.(self::isDailyPeak($context) ? 'at the worst of a usual day' : self::offsetText($offset));
        }

        return $text;
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private static function compareOffset(array $context): ?int
    {
        return is_int($context['compare_offset_seconds'] ?? null) && $context['compare_offset_seconds'] > 0
            ? $context['compare_offset_seconds']
            : null;
    }

    /**
     * What a compared value is a multiple of: `last week`, or `a usual day's
     * peak`.
     *
     * @param  array<string, mixed>  $context
     */
    private static function normalText(array $context, int $offset): string
    {
        return self::isDailyPeak($context) ? 'a usual day\'s peak' : self::offsetText($offset);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private static function isDailyPeak(array $context): bool
    {
        return ($context['compare_baseline'] ?? null) === TraceAlertSource::DAILY_PEAK;
    }

    /**
     * A value in the unit the rule reads, as the app shows it: a multiple of
     * `$normal` when given, else a share as `96.1%`, a span percentile as
     * `2.7 s`, anything else as a plain number.
     */
    private static function valueText(AlertEvent $event, float $value, ?string $normal = null): string
    {
        if ($normal !== null) {
            return self::number($value).'× '.$normal;
        }

        $source = $event->rule?->source;
        $query = $event->rule->query ?? [];
        $aggregation = (string) ($query['aggregation'] ?? '');

        return match (true) {
            $source === 'logs' && $aggregation === 'ratio',
            $source === 'traces' && $aggregation === 'error_ratio',
            $source === 'metrics' && str_ends_with((string) ($query['metric'] ?? ''), '.utilization') => self::number(round($value * 100, abs($value) < 0.01 ? 2 : 1)).'%',
            $source === 'traces' && in_array($aggregation, ['p50', 'p95', 'p99'], true) => TraceAlertSource::duration($value),
            default => self::number($value),
        };
    }

    /**
     * What the rule reads, as a sentence's subject: `p95`, `the error ratio`.
     */
    private static function readingName(AlertEvent $event): string
    {
        $aggregation = $event->rule?->query['aggregation'] ?? null;

        return match ($aggregation) {
            'p50', 'p95', 'p99' => $aggregation,
            'error_ratio' => 'the error ratio',
            default => 'the reading',
        };
    }

    private static function offsetText(int $seconds): string
    {
        return match ($seconds) {
            86_400 => 'yesterday',
            604_800 => 'last week',
            default => self::number($seconds / 3600).' h earlier',
        };
    }

    /**
     * The webhook's `reading` object: the counts behind the value.
     *
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    private static function readingPayload(array $context): array
    {
        return [
            'events' => is_int($context['events'] ?? null) ? $context['events'] : null,
            'baseline' => is_numeric($context['baseline'] ?? null) ? (float) $context['baseline'] : null,
            'value' => is_numeric($context['reading'] ?? null) ? (float) $context['reading'] : null,
            'compare_offset_seconds' => self::compareOffset($context),
            'compare_baseline' => self::compareOffset($context) === null ? null : (self::isDailyPeak($context) ? TraceAlertSource::DAILY_PEAK : 'same_time'),
            'min_events' => is_int($context['min_events'] ?? null) ? $context['min_events'] : null,
            'below_minimum' => ($context['below_minimum'] ?? false) === true,
            'below_floor' => ($context['below_floor'] ?? false) === true,
        ];
    }

    /**
     * @param  array<string, mixed>  $context
     * @return list<AlertExample>
     */
    private static function examples(array $context): array
    {
        $examples = is_array($context['examples'] ?? null) ? $context['examples'] : [];

        return array_values(array_filter(array_map(AlertExample::fromArray(...), $examples)));
    }

    /**
     * One example as a line: `333 × Failed to write OTLP metrics (bilis) — 3 failed · p95 1.2 s`.
     */
    public static function exampleLine(AlertExample $example): string
    {
        return number_format($example->count).' × '.$example->title
            .($example->service !== null ? " ({$example->service})" : '')
            .($example->detail !== null ? " — {$example->detail}" : '');
    }

    private static function comparison(AlertCondition $condition): string
    {
        return match ($condition) {
            AlertCondition::GreaterThan => 'above',
            AlertCondition::GreaterThanOrEqual => 'at or above',
            AlertCondition::LessThan => 'below',
            AlertCondition::LessThanOrEqual => 'at or below',
        };
    }

    /**
     * The evaluated window from the event's context.
     *
     * @param  array<string, mixed>  $context
     * @return array{0: CarbonImmutable|null, 1: CarbonImmutable|null}
     */
    private static function window(array $context): array
    {
        $window = $context['window'] ?? null;

        if (! is_array($window) || ! is_string($window['from'] ?? null) || ! is_string($window['to'] ?? null)) {
            return [null, null];
        }

        return [CarbonImmutable::parse($window['from'])->utc(), CarbonImmutable::parse($window['to'])->utc()];
    }

    private static function windowText(CarbonImmutable $from, CarbonImmutable $to): string
    {
        $minutes = (int) round($from->diffInSeconds($to) / 60);
        $length = $minutes >= 60 && $minutes % 60 === 0 ? ($minutes / 60).' h' : $minutes.' min';

        return $from->format('Y-m-d H:i').' – '.$to->format($from->isSameDay($to) ? 'H:i' : 'Y-m-d H:i')." UTC ({$length})";
    }

    /**
     * Issue events link to the issue's own page when the event names it,
     * otherwise to the team's issue list.
     */
    private static function issuesLink(AlertEvent $event, Team $team): ?string
    {
        if (! self::isIssueEvent($event)) {
            return null;
        }

        $context = $event->context ?? [];
        $slug = $context['project_slug'] ?? null;
        $fingerprint = $context['fingerprint'] ?? null;

        if (is_string($slug) && $slug !== '' && is_string($fingerprint) && $fingerprint !== '') {
            return route('issues.show', ['current_team' => $team->slug, 'project' => $slug, 'fingerprint' => $fingerprint]);
        }

        return route('issues.index', ['current_team' => $team->slug]);
    }

    private static function isIssueEvent(AlertEvent $event): bool
    {
        return in_array($event->type, [AlertEventType::IssueNew, AlertEventType::IssueRegressed], true);
    }

    /**
     * `[NEW ISSUE] TypeError: Cannot read properties of undefined — checkout`.
     *
     * @param  array<string, mixed>  $context
     */
    private static function issueTitle(AlertEvent $event, array $context): string
    {
        $tag = $event->type === AlertEventType::IssueNew ? '[NEW ISSUE]' : '[REGRESSED ISSUE]';
        $service = self::contextString($context, 'service');

        return $tag.' '.self::issueName($context).($service !== '' ? ' — '.$service : '');
    }

    /**
     * The issue as the list names it: `Type: message`, without repeating a
     * type the message already starts with.
     *
     * @param  array<string, mixed>  $context
     */
    private static function issueName(array $context): string
    {
        $type = self::contextString($context, 'exception_type');
        $message = trim(strtok(self::contextString($context, 'message'), "\n") ?: '');

        $name = match (true) {
            $type === '' && $message === '' => 'Issue',
            $type === '' => $message,
            $message === '' || str_starts_with($message, $type) => $message !== '' ? $message : $type,
            default => $type.': '.$message,
        };

        return mb_strimwidth($name, 0, 120, '…');
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private static function issueWhere(string $sentence, array $context): string
    {
        $project = self::contextString($context, 'project_name');

        return $project !== '' ? $sentence.' in '.$project : $sentence;
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array<string, string>
     */
    private static function issueFacts(AlertEvent $event, array $context): array
    {
        return array_filter([
            'Issue' => self::issueName($context),
            'Project' => self::contextString($context, 'project_name'),
            'Service' => self::contextString($context, 'service'),
            'Events' => is_int($context['events'] ?? null) ? number_format($context['events']) : '',
            'First seen' => is_string($context['first_seen'] ?? null)
                ? CarbonImmutable::parse($context['first_seen'])->utc()->format('Y-m-d H:i:s').' UTC'
                : '',
            'Resolved' => $event->type === AlertEventType::IssueRegressed && is_string($context['resolved_at'] ?? null)
                ? CarbonImmutable::parse($context['resolved_at'])->utc()->format('Y-m-d H:i:s').' UTC'
                : '',
        ], fn (string $value): bool => $value !== '');
    }

    /**
     * The webhook's `issue` object.
     *
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    private static function issuePayload(array $context): array
    {
        return [
            'project' => self::contextString($context, 'project_slug') ?: null,
            'fingerprint' => self::contextString($context, 'fingerprint') ?: null,
            'type' => self::contextString($context, 'exception_type') ?: null,
            'message' => self::contextString($context, 'message') ?: null,
            'service' => self::contextString($context, 'service') ?: null,
            'events' => is_int($context['events'] ?? null) ? $context['events'] : null,
            'first_seen' => self::contextString($context, 'first_seen') ?: null,
            'resolved_at' => self::contextString($context, 'resolved_at') ?: null,
        ];
    }

    private static function eventCount(int $events): string
    {
        return number_format($events).' '.($events === 1 ? 'event' : 'events');
    }

    /**
     * Uptime events link to the check's page, or to the Uptime list once the
     * check has been deleted.
     */
    private static function uptimeLink(AlertEvent $event, Team $team): string
    {
        return $event->uptime_check_id !== null
            ? route('uptime.show', ['current_team' => $team->slug, 'uptimeCheck' => $event->uptime_check_id])
            : route('uptime.index', ['current_team' => $team->slug]);
    }

    /**
     * `[DOWN] Checkout API`, `[RECOVERED] Checkout API after 4 min`,
     * `[TLS] Checkout API expires in 3 days`.
     *
     * @param  array<string, mixed>  $context
     */
    private static function uptimeTitle(AlertEvent $event, array $context): string
    {
        $name = self::uptimeCheckName($context);

        return match ($event->type) {
            AlertEventType::UptimeRecovered => '[RECOVERED] '.$name
                .(is_int($context['duration_seconds'] ?? null) ? ' after '.self::durationText($context['duration_seconds']) : ''),
            AlertEventType::UptimeTlsExpiring => '[TLS] '.$name
                .(is_int($context['days_left'] ?? null) ? ' expires in '.self::dayCount($context['days_left']) : ' certificate expiring'),
            default => '[DOWN] '.$name,
        };
    }

    /**
     * `Checkout API is down from eu-west and us-east: HTTP 503.`
     *
     * @param  array<string, mixed>  $context
     */
    private static function uptimeDownHeadline(array $context): string
    {
        $regions = is_array($context['regions'] ?? null) ? array_values(array_filter($context['regions'], is_string(...))) : [];
        $reason = match ($context['cause'] ?? null) {
            'status' => is_int($context['status_code'] ?? null) ? 'it answered HTTP '.$context['status_code'] : 'it answered with an error status',
            'validation' => 'the response failed an assertion'.(self::contextString($context, 'error') !== '' ? ' ('.self::contextString($context, 'error').')' : ''),
            default => self::contextString($context, 'error') !== '' ? 'no response ('.self::contextString($context, 'error').')' : 'there was no response',
        };

        return self::uptimeCheckName($context).' is down'
            .($regions !== [] ? ' from '.self::listText($regions) : '')
            .': '.$reason
            .(($context['single_region'] ?? false) === true ? ' — judged from a single region.' : '.');
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array<string, string>
     */
    private static function uptimeFacts(AlertEvent $event, array $context): array
    {
        $regions = is_array($context['regions'] ?? null) ? array_values(array_filter($context['regions'], is_string(...))) : [];

        return array_filter([
            'Check' => self::uptimeCheckName($context),
            'URL' => trim(self::contextString($context, 'method').' '.self::contextString($context, 'url')),
            'Project' => self::contextString($context, 'project_name'),
            'Regions' => $event->type === AlertEventType::UptimeTlsExpiring ? '' : implode(', ', $regions),
            'Status' => is_int($context['status_code'] ?? null) ? 'HTTP '.$context['status_code'] : '',
            'Error' => self::contextString($context, 'error'),
            'Down since' => $event->type === AlertEventType::UptimeRecovered && is_string($context['started_at'] ?? null)
                ? CarbonImmutable::parse($context['started_at'])->utc()->format('Y-m-d H:i:s').' UTC'
                : '',
            'Downtime' => is_int($context['duration_seconds'] ?? null) ? self::durationText($context['duration_seconds']) : '',
            'Certificate expires' => is_string($context['tls_expires_at'] ?? null)
                ? CarbonImmutable::parse($context['tls_expires_at'])->utc()->format('Y-m-d H:i').' UTC'
                : '',
        ], fn (string $value): bool => $value !== '');
    }

    /**
     * The webhook's `uptime` object.
     *
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    private static function uptimePayload(AlertEvent $event, array $context): array
    {
        return [
            'check' => [
                'id' => $event->uptime_check_id ?? (is_int($context['check_id'] ?? null) ? $context['check_id'] : null),
                'name' => self::contextString($context, 'check_name') ?: null,
                'project' => self::contextString($context, 'project_slug') ?: null,
            ],
            'url' => self::contextString($context, 'url') ?: null,
            'state' => self::contextString($context, 'state') ?: null,
            'incident' => is_int($context['incident_id'] ?? null) ? [
                'id' => $context['incident_id'],
                'started_at' => self::contextString($context, 'started_at') ?: null,
                'duration_seconds' => is_int($context['duration_seconds'] ?? null) ? $context['duration_seconds'] : null,
            ] : null,
            'regions' => is_array($context['regions'] ?? null) ? array_values($context['regions']) : [],
            'cause' => self::contextString($context, 'cause') ?: null,
            'status_code' => is_int($context['status_code'] ?? null) ? $context['status_code'] : null,
            'error' => self::contextString($context, 'error') ?: null,
            'tls_expires_at' => self::contextString($context, 'tls_expires_at') ?: null,
        ];
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private static function uptimeCheckName(array $context): string
    {
        $name = self::contextString($context, 'check_name');

        return $name !== '' ? $name : 'An uptime check';
    }

    /**
     * `45 s`, `4 min`, `2 h 5 min`, `3 d 4 h`.
     */
    public static function durationText(int $seconds): string
    {
        return match (true) {
            $seconds < 60 => $seconds.' s',
            $seconds < 3600 => intdiv($seconds, 60).' min',
            $seconds < 86_400 => intdiv($seconds, 3600).' h'.(intdiv($seconds % 3600, 60) > 0 ? ' '.intdiv($seconds % 3600, 60).' min' : ''),
            default => intdiv($seconds, 86_400).' d'.(intdiv($seconds % 86_400, 3600) > 0 ? ' '.intdiv($seconds % 86_400, 3600).' h' : ''),
        };
    }

    private static function dayCount(int $days): string
    {
        return $days === 1 ? '1 day' : "{$days} days";
    }

    /**
     * `eu-west`, `eu-west and us-east`, `eu-west, us-east and ap-southeast`.
     *
     * @param  list<string>  $items
     */
    private static function listText(array $items): string
    {
        if (count($items) <= 1) {
            return implode('', $items);
        }

        $last = array_pop($items);

        return implode(', ', $items).' and '.$last;
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private static function contextString(array $context, string $key): string
    {
        return is_scalar($context[$key] ?? null) ? trim((string) $context[$key]) : '';
    }
}
