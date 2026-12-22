<script setup lang="ts">
import AgentChecksTable from '@/components/AgentChecksTable.vue';
import StatusPageDomainCard from '@/components/StatusPageDomainCard.vue';
import UptimeBars from '@/components/UptimeBars.vue';
import UptimeCheckRow from '@/components/UptimeCheckRow.vue';
import UptimeIncidentRow from '@/components/UptimeIncidentRow.vue';
import UptimeStateBadge from '@/components/UptimeStateBadge.vue';
import { UPTIME_ROW_GRID } from '@/lib/uptime';
import { cn } from '@/lib/utils';
import {
    DEMO_AGENT_CHECKS,
    DEMO_STATUS_PAGE_DOMAINS,
    DEMO_UPTIME_CHECKS,
    DEMO_UPTIME_DAILY_90,
    DEMO_UPTIME_INCIDENTS,
} from '@/pages/styleguide/data';
import DemoBlock from './DemoBlock.vue';
</script>

<template>
    <div class="flex flex-col gap-6">
        <DemoBlock
            title="UptimeStateBadge"
            description="where a check stands. State is data: down takes the severity-error token and degraded — failing in fewer regions than the quorum — severity-warn, both with a dot. Up is neutral with a check glyph: a healthy endpoint is the expected case, not news, so it gets no hue. Unknown (not judged yet), paused and muted are quiet outlines. Every variant carries its word."
        >
            <div class="flex flex-wrap gap-2">
                <UptimeStateBadge state="down" />
                <UptimeStateBadge state="degraded" />
                <UptimeStateBadge state="up" />
                <UptimeStateBadge state="unknown" />
                <UptimeStateBadge state="paused" />
                <UptimeStateBadge state="muted" label="Muted until 13:00" />
            </div>
        </DemoBlock>

        <DemoBlock
            title="UptimeBars"
            description="daily uptime as a status strip — plain divs, not a chart — oldest on the left. A full day up is neutral chrome; a day that lost time is data and takes the severity ramp: warn above 99%, error below. A day nobody watched (before the check existed, or while paused) is an empty slot. Hover a bar for its day, uptime and downtime. Thirty days on the list, ninety on a check's page."
        >
            <div class="flex flex-col gap-4">
                <UptimeBars :bars="DEMO_UPTIME_DAILY_90" height="2rem" />
                <div class="max-w-xs">
                    <UptimeBars
                        :bars="DEMO_UPTIME_CHECKS[2].daily"
                        height="1.25rem"
                    />
                </div>
            </div>
        </DemoBlock>

        <DemoBlock
            title="UptimeCheckRow"
            description="one check in the Uptime list, trouble first: state, name, method and host in mono, project, the last response time, thirty days of bars, the 30-day uptime (truncated, never rounded up to 100%) and the days left on the certificate — warn inside 14 days, error inside 3. A muted check wears a bell; a paused one is dimmed. Columns come from UPTIME_ROW_GRID, which the page's column header shares. The whole row opens the check."
        >
            <div class="overflow-hidden rounded-md border bg-card">
                <header
                    :class="
                        cn(
                            UPTIME_ROW_GRID,
                            'border-b column-header px-4 py-2.5 md:px-10',
                        )
                    "
                >
                    <span>State</span>
                    <span>Check</span>
                    <span class="hidden text-right md:block">Response</span>
                    <span class="hidden md:block">Last 30 days</span>
                    <span class="text-right">Uptime</span>
                    <span class="hidden text-right md:block">TLS</span>
                </header>
                <UptimeCheckRow
                    v-for="check in DEMO_UPTIME_CHECKS"
                    :key="check.id"
                    :check="check"
                    team-slug="acme"
                />
            </div>
        </DemoBlock>

        <DemoBlock
            title="UptimeIncidentRow"
            description="one incident on a check's page: start and end in the reader's zone (UTC on hover), duration, cause (No response, Error status, Failed assertion), the regions that failed, and what the target answered. An ongoing incident has the filled severity-error dot and says so; an ended one is the hollow dot alert history uses for a recovery. 'Open logs' opens the project's logs five minutes either side."
        >
            <div class="overflow-hidden rounded-md border bg-card">
                <UptimeIncidentRow
                    v-for="incident in DEMO_UPTIME_INCIDENTS"
                    :key="incident.id"
                    :incident="incident"
                />
            </div>
        </DemoBlock>

        <DemoBlock
            title="AgentChecksTable"
            description="the URLs a team's own agents request from inside their servers (install.sh --check), listed under the checks. Read-only — nothing judges them — so there is no state badge, only the latest result: a failing row takes the severity-error dot and word, with the error the agent hit when nothing answered."
        >
            <div class="overflow-hidden rounded-md border bg-card">
                <AgentChecksTable :checks="DEMO_AGENT_CHECKS" />
            </div>
        </DemoBlock>

        <DemoBlock
            title="StatusPageDomainCard"
            description="a status page's own domain, from typing it to serving visitors: waiting for DNS with the two records to copy, getting a certificate, and live. Setup stages are quiet outlines and live is neutral; only records that went missing afterwards take severity-warn. It emits save, check and remove; the page does the requests."
        >
            <div class="flex max-w-3xl flex-col gap-10">
                <StatusPageDomainCard
                    v-for="(domain, index) in DEMO_STATUS_PAGE_DOMAINS"
                    :key="index"
                    :domain="domain"
                />
            </div>
        </DemoBlock>
    </div>
</template>
