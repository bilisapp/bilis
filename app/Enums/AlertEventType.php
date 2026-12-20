<?php

namespace App\Enums;

/**
 * What an `alert_events` row records. `Firing` and `Resolved` are the only
 * transitions the state machine emits; the rest come from elsewhere —
 * issues from `IssueAlertScan`, uptime from `UptimeEvaluator`.
 */
enum AlertEventType: string
{
    case Firing = 'firing';
    case Resolved = 'resolved';
    case IssueNew = 'issue_new';
    case IssueRegressed = 'issue_regressed';
    case RuleError = 'rule_error';
    case UptimeDown = 'uptime_down';
    case UptimeRecovered = 'uptime_recovered';
    case UptimeTlsExpiring = 'uptime_tls_expiring';

    /**
     * Whether an uptime check raised it (specs/uptime.md, "Notifications").
     */
    public function isUptime(): bool
    {
        return in_array($this, [self::UptimeDown, self::UptimeRecovered, self::UptimeTlsExpiring], true);
    }

    /**
     * Whether an issue raised it.
     */
    public function isIssue(): bool
    {
        return in_array($this, [self::IssueNew, self::IssueRegressed], true);
    }
}
