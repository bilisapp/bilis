<script setup lang="ts">
import { ref } from 'vue';
import AlertError from '@/components/AlertError.vue';
import ApiKeyCreatedDialog from '@/components/ApiKeyCreatedDialog.vue';
import AppLogo from '@/components/AppLogo.vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import AppLogoMark from '@/components/AppLogoMark.vue';
import AskAiMenu from '@/components/AskAiMenu.vue';
import AutofixUpsellModal from '@/components/AutofixUpsellModal.vue';
import BrowserOriginsCard from '@/components/BrowserOriginsCard.vue';
import ConnectAgentCallout from '@/components/ConnectAgentCallout.vue';
import ConnectAgentCard from '@/components/ConnectAgentCard.vue';
import ConnectAgentDialog from '@/components/ConnectAgentDialog.vue';
import CopyableSnippet from '@/components/CopyableSnippet.vue';
import CopyableValue from '@/components/CopyableValue.vue';
import ErrorMonitoringSetup from '@/components/ErrorMonitoringSetup.vue';
import GetStartedPanel from '@/components/GetStartedPanel.vue';
import GitHubLoginButton from '@/components/GitHubLoginButton.vue';
import Heading from '@/components/Heading.vue';
import IngestRateCard from '@/components/IngestRateCard.vue';
import InputError from '@/components/InputError.vue';
import LogEntryRow from '@/components/LogEntryRow.vue';
import LogQueryBar from '@/components/LogQueryBar.vue';
import LogQuerySyntaxDialog from '@/components/LogQuerySyntaxDialog.vue';
import LogRowActions from '@/components/LogRowActions.vue';
import LogsHistogram from '@/components/LogsHistogram.vue';
import LogsShortcutsDialog from '@/components/LogsShortcutsDialog.vue';
import LogsToolbar from '@/components/LogsToolbar.vue';
import PlaceholderPattern from '@/components/PlaceholderPattern.vue';
import PlanUsageCard from '@/components/PlanUsageCard.vue';
import RunAutofixModal from '@/components/RunAutofixModal.vue';
import ServerInstallCommand from '@/components/ServerInstallCommand.vue';
import SetupPanel from '@/components/SetupPanel.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { appendTerm, withService } from '@/lib/logQuery';
import { SEVERITY_LEVELS } from '@/lib/logs';
import { tracesExporterSnippet } from '@/lib/setup';
import {
    demoHistogram,
    demoIngestRate,
    demoIngestRateDisabled,
    demoLogEntry,
    demoPlanUsage,
    demoPlanUsageOver,
    demoPlanUsageUnavailable,
    demoPlanUsageWarn,
} from '@/pages/styleguide/data';
import { styleguide } from '@/routes';
import type {
    LogAutofixTarget,
    LogProject,
    LogRangePreset,
    SeverityLevel,
} from '@/types';
import DemoBlock from './DemoBlock.vue';

const demoEntries = SEVERITY_LEVELS.map((level, index) => ({
    level,
    entry: demoLogEntry(level, index),
}));

const expandedLevel = ref<SeverityLevel | null>('error');

/**
 * The two answers a row can get when somebody asks it to be fixed: a
 * repository responsible for the line's service, or none yet.
 */
const demoAutofixConnected: LogAutofixTarget = {
    project: {
        slug: 'checkout',
        name: 'Checkout',
        catchAll: 'bilisapp/checkout',
        services: {},
    },
    repository: 'bilisapp/checkout',
};

const demoAutofixUnconnected: LogAutofixTarget = {
    project: {
        slug: 'checkout',
        name: 'Checkout',
        catchAll: null,
        services: {},
    },
    repository: null,
};

const demoErrorEntry = demoLogEntry('error', 2);

const toggleExpanded = (level: SeverityLevel) => {
    expandedLevel.value = expandedLevel.value === level ? null : level;
};

const demoProjects: LogProject[] = [
    { name: 'checkout-api', slug: 'checkout-api' },
    { name: 'bilis-ingest', slug: 'bilis-ingest' },
];

const demoServices: string[] = [
    'checkout-web',
    'checkout-worker',
    'otlp-collector',
    'payments-gateway',
];

const toolbarProject = ref<string | null>('checkout-api');
const toolbarQuery = ref(
    'level:>=warn @http.route:/checkout "connection reset"',
);
const toolbarRange = ref<LogRangePreset>('15m');
const toolbarLiveTail = ref(true);
const brokenQuery = ref('service:checkout-web level:loud');
const syntaxOpen = ref(false);

const demoAttributeKeys = [
    'http.route',
    'http.status_code',
    'http.request.method',
    'host.name',
    'user.id',
];

const demoAttributeValues: Record<string, string[]> = {
    'http.route': ['/checkout', '/cart', '/health'],
    'http.status_code': ['200', '404', '503'],
    'http.request.method': ['GET', 'POST'],
    'host.name': ['web-1', 'web-2'],
};

const apiKeyDialogOpen = ref(false);

const demoProject = {
    id: 12,
    name: 'Checkout',
    slug: 'checkout',
    allowedOrigins: [
        'https://shop.example.com',
        'https://*.staging.example.com',
    ],
    createdAt: '2026-08-01T09:00:00Z',
};

const demoApiKey = {
    name: 'Production collector',
    key: 'bilis_9fZ1qPdK3sWmXbT7vRcYhN2eJgL4uA6oQ8iM0zSr',
    dsn: 'https://bilis_pk_T4hW9nQ2rLxK7bV3mJ8cYzD6sF1gP0aUeR5oI/12',
};

const shortcutsOpen = ref(false);

const histogram = demoHistogram();
const histogramSeverity = ref<SeverityLevel[]>([]);
const histogramZoom = ref<string | null>(null);

const onHistogramZoom = (window: { from: string; to: string }) => {
    histogramZoom.value = `${window.from} → ${window.to}`;
};
</script>

<template>
    <div class="space-y-6">
        <DemoBlock
            title="LogEntryRow"
            description="one row per severity bucket; the error row starts expanded to show the attribute panel, where hovering an attribute offers it as a filter (here it lands in the LogsToolbar demo below). Every row carries a 1px severity hairline on its left edge, so a stack of rows reads as a temperature ribbon before a single line is read — and warn, error and fatal add a resting tint, because those are the only levels that mean something broke."
        >
            <div class="overflow-x-auto rounded-md border">
                <LogEntryRow
                    v-for="demo in demoEntries"
                    :key="demo.level"
                    :entry="demo.entry"
                    :expanded="expandedLevel === demo.level"
                    filterable
                    @filter="toolbarQuery = appendTerm(toolbarQuery, $event)"
                    @toggle="toggleExpanded(demo.level)"
                />
            </div>
        </DemoBlock>

        <DemoBlock
            title="LogRowActions"
            description="what one line can be handed to without leaving the stream: copy the line as UTC plain text, ask a general-purpose assistant about it, or hand it to the autofix agent. In a log row it floats above the line rather than taking a column of it — reserving the width would shorten every line on the page to make room for a control that is invisible most of the time — and it is untouchable while hidden, so it never swallows a click aimed at the line beneath. Shown here in the flow, since positioning is the caller's business. The fix button is present in both states — with a repository responsible for the line's service it opens the run dialog, without one it opens the case for connecting a repository. A button that disappears teaches nobody the feature exists."
        >
            <div class="flex flex-wrap items-center gap-6">
                <LogRowActions
                    :entry="demoErrorEntry"
                    team-slug="bilis"
                    :autofix="demoAutofixConnected"
                />
                <LogRowActions
                    :entry="demoErrorEntry"
                    team-slug="bilis"
                    :autofix="demoAutofixUnconnected"
                />
            </div>
        </DemoBlock>

        <DemoBlock
            title="RunAutofixModal"
            description="the step between the click and the run, because a run costs money and opens a pull request. It quotes the line back and names the repository the server resolved for it — the only place the reader sees that answer before agreeing to it — and offers the assistant route in the same footer. The scan's five-occurrence floor does not apply here: it exists to stop an unattended loop spending on noise, and the person in front of this dialog has already made that call. Submitting from the styleguide posts to a team slug that does not exist."
        >
            <RunAutofixModal
                :entry="demoErrorEntry"
                team-slug="bilis"
                repository="bilisapp/checkout"
            >
                <Button variant="secondary">Show the run dialog</Button>
            </RunAutofixModal>
        </DemoBlock>

        <DemoBlock
            title="AskAiMenu"
            description="the escape hatch for every line autofix cannot take: no repository connected, no model key, or simply not worth an agent run. The prompt is built from the line rather than typed, so what reaches the assistant carries the timestamp, the service and the attributes — the parts people forget to paste and then get a worse answer for. Gemini has no prefill parameter, so its item copies the prompt and says so."
        >
            <AskAiMenu :entry="demoErrorEntry" align="start" />
        </DemoBlock>

        <DemoBlock
            title="AutofixUpsellModal"
            description="what the fix button says when nothing can fix it yet. It answers the question the click was asking — here is what a connected repository would have done with this line, here is where to connect one — and offers the assistant route as a real answer rather than a consolation. It opens on a click, never on its own."
        >
            <AutofixUpsellModal
                :entry="demoErrorEntry"
                team-slug="bilis"
                project-slug="checkout"
                project-name="Checkout"
            >
                <Button variant="secondary">Show the case</Button>
            </AutofixUpsellModal>
        </DemoBlock>

        <DemoBlock
            title="LogsHistogram"
            description="log volume across the window, stacked by severity and coloured from the same --severity-* tokens as the rows beneath it. The server picks the bucket width from the window; clicking a bar zooms the viewer into that bucket."
        >
            <LogsHistogram
                :histogram="histogram"
                :severity="histogramSeverity"
                @zoom="onHistogramZoom"
            />
            <p class="text-xs text-muted-foreground">
                <template v-if="histogramZoom">
                    Zoomed to
                    <span class="font-mono">{{ histogramZoom }}</span>
                </template>
                <template v-else> Click a bar to emit a zoom window. </template>
            </p>
        </DemoBlock>

        <DemoBlock
            title="LogsHistogram — waiting and empty"
            description="the deferred prop has not landed yet, and a window with nothing in it. The empty case draws a dashed baseline rather than collapsing, so the strip never changes height."
        >
            <LogsHistogram :severity="[]" />
            <LogsHistogram
                :severity="[]"
                :histogram="{
                    buckets: [],
                    intervalSeconds: 60,
                    total: 0,
                    unavailable: false,
                }"
            />
        </DemoBlock>

        <DemoBlock
            title="GetStartedPanel — no projects"
            description="contextual onboarding, step one. A team with nowhere to send logs is told to make somewhere first; no snippets appear until a project exists, because a curl line without a key behind it is a dead end."
        >
            <GetStartedPanel
                stage="no-projects"
                team-slug="bilis"
                origin="https://bilis.app"
            />
        </DemoBlock>

        <DemoBlock
            title="GetStartedPanel — no logs yet"
            description="step two: the project exists and has never received a line. The ingest host is read off the current origin so a copied snippet always points at this install, the key stays a placeholder (Bilis only ever shows a key once, at creation), and the logs page polls behind this panel so it flips to the stream on its own."
        >
            <GetStartedPanel
                stage="no-logs"
                :projects="demoProjects"
                team-slug="bilis"
                origin="https://bilis.app"
            />
        </DemoBlock>

        <DemoBlock
            title="SetupPanel — no projects"
            description="every section's never-had-data state shares this shell. Without a project there is no key and so no way in: the panel's only job is to make one."
        >
            <SetupPanel
                class="w-full border-t"
                title="Send your first trace"
                signal="traces"
                team-slug="bilis"
                :projects="[]"
            />
        </DemoBlock>

        <DemoBlock
            title="SetupPanel — set up this section"
            description="with projects, the section's own instructions go in the slot (here the trace exporter; issues put ErrorMonitoringSetup there, hosts ServerInstallCommand), with a project picker, the way to its API keys and the guide. The waiting line is only passed by pages that refresh themselves behind it."
        >
            <SetupPanel
                class="w-full border-t"
                title="Send your first trace"
                signal="traces"
                team-slug="bilis"
                :projects="demoProjects"
                docs-href="/docs/ingestion/traces"
                docs-label="Sending traces"
                waiting="Waiting for your first span — this list fills in the moment one arrives."
            >
                <template #description>
                    Point any OpenTelemetry SDK or Collector at
                    <code class="font-mono">/api/v1/traces</code> over
                    OTLP/HTTP.
                </template>
                <CopyableSnippet
                    :value="tracesExporterSnippet('https://bilis.app')"
                    label="Copy exporter settings"
                />
            </SetupPanel>
        </DemoBlock>

        <DemoBlock
            title="CopyableSnippet"
            description="the multi-line sibling of CopyableValue: an env file or config excerpt with a copy button in its corner, falling back to execCommand on plain-http installs"
        >
            <CopyableSnippet
                class="w-full max-w-xl"
                :value="tracesExporterSnippet('https://bilis.app')"
            />
        </DemoBlock>

        <DemoBlock
            title="LogsShortcutsDialog"
            description="the sheet behind ? in the log viewer. The stream answers to the same keys as less — j/k to walk lines, o to expand, / to search, g/G for the ends — because the people who self-host a log viewer already have that muscle memory. Every shortcut has a pointer equivalent; none of them is the only way to do anything."
        >
            <Button variant="secondary" @click="shortcutsOpen = true">
                Show the sheet
            </Button>

            <LogsShortcutsDialog v-model:open="shortcutsOpen" />
        </DemoBlock>

        <DemoBlock
            title="LogsToolbar"
            description="the log viewer's question. The query and its window are one control, with Live and Run beside it; nothing is searched until Enter or Run. Underneath, Project is a scope and so not part of the query, while Service edits the query's service: term — change it and watch the text. Wired to local refs, so Run does nothing here."
        >
            <LogsToolbar
                v-model:query="toolbarQuery"
                v-model:project="toolbarProject"
                v-model:range="toolbarRange"
                v-model:live-tail="toolbarLiveTail"
                :projects="demoProjects"
                :services="demoServices"
                :attribute-keys="demoAttributeKeys"
                :attribute-values="demoAttributeValues"
                from="2026-08-26T08:59:00.000Z"
                to="2026-08-26T09:14:00.000Z"
                traces-href="#"
                metrics-href="#"
                @update:service="
                    toolbarQuery = withService(toolbarQuery, $event)
                "
            />
        </DemoBlock>

        <DemoBlock
            title="LogQueryBar"
            description="the field on its own, holding a query that cannot be read. What it understood sits on a quiet chip, a severity wears its own colour because it is data, and the term that is wrong is underlined; it never says why — the toolbar that hosts it prints the reason beneath, as in the demo above once its query is run. Click into it for completion: fields, then the attribute keys and values seen in the window."
        >
            <div class="flex h-11 rounded-lg border border-input">
                <LogQueryBar
                    v-model="brokenQuery"
                    show-error
                    :services="demoServices"
                    :attribute-keys="demoAttributeKeys"
                    :attribute-values="demoAttributeValues"
                />
            </div>
        </DemoBlock>

        <DemoBlock
            title="LogQuerySyntaxDialog"
            description="the whole query language by example, behind the book in the query bar. Picking a line adds it to the query."
        >
            <Button variant="secondary" @click="syntaxOpen = true">
                Show the syntax
            </Button>

            <LogQuerySyntaxDialog
                v-model:open="syntaxOpen"
                @example="toolbarQuery = appendTerm(toolbarQuery, $event)"
            />
        </DemoBlock>

        <DemoBlock
            title="IngestRateCard"
            description="the dashboard's live throughput card: what each API key has spent of its per-minute ingest budget. The counter is the throttle's own rolling minute, so the card says &quot;this minute&quot; and never charts it. A resting bar is chart data (teal); at 80% it takes the warn hue and at the ceiling the error hue, because a key at its limit is being answered with 429s."
        >
            <IngestRateCard :usage="demoIngestRate" />
        </DemoBlock>

        <DemoBlock
            title="IngestRateCard — limiter off, and no keys yet"
            description="BILIS_INGEST_RATE_LIMIT=0 turns the limiter off entirely: the keys are still listed, but nothing is counted and no bar can fill. A team whose projects have no keys gets the third state instead."
        >
            <IngestRateCard :usage="demoIngestRateDisabled" />
            <IngestRateCard
                :usage="{ limit: 1200, disabled: false, keys: [] }"
            />
        </DemoBlock>

        <DemoBlock
            title="ConnectAgentCard"
            description="the one line that points an AI client at this instance over MCP, on the team settings page. The command is the whole setup — the OAuth flow happens in a browser, so there is no key on the card and nothing here is a secret. The JSON for clients that do not take a command is folded away, because most readers need one line and the fold is what keeps it one line."
        >
            <ConnectAgentCard
                url="https://bilis.example.com/mcp"
                docs-href="/docs/reference/mcp"
            />
        </DemoBlock>

        <DemoBlock
            title="ConnectAgentCallout"
            description="the dashboard's invitation to connect a coding agent, shown at every onboarding stage until this account has approved one (a live Passport token), then gone. Before data flows it sells the agent as the one who helps instrument the app; after, as the one who checks new issues. The button opens ConnectAgentDialog."
        >
            <div class="flex flex-col gap-4">
                <ConnectAgentCallout url="https://bilis.example.com/mcp" />
                <ConnectAgentCallout
                    ready
                    url="https://bilis.example.com/mcp"
                />
            </div>
        </DemoBlock>

        <DemoBlock
            title="ConnectAgentDialog"
            description="ConnectAgentCard (bare) in a dialog, around any trigger in its slot — the dashboard callout, the Issues header and the rail's footer all open the same one. Below the connect command sits a first thing to ask, phrased as a standing check of new errors, since that is what connecting is for."
        >
            <ConnectAgentDialog url="https://bilis.example.com/mcp">
                <Button variant="outline">Connect your agent</Button>
            </ConnectAgentDialog>
        </DemoBlock>

        <DemoBlock
            title="PlanUsageCard"
            description='where a team stands on the hosted Free plan: projects, seats, and today&apos;s logs + spans since midnight UTC. Same meter grammar as IngestRateCard — a resting bar is chart data, warn and over borrow the severity ramp — because both cards answer "how much headroom is left". Every limit is soft: the card reports, it never gates.'
        >
            <PlanUsageCard :usage="demoPlanUsage" />
        </DemoBlock>

        <DemoBlock
            title="PlanUsageCard — close, over, and unmeasurable"
            description='at the warn threshold the card names the allowance without alarm; past it, it says plainly that nothing was dropped and offers a conversation. When ClickHouse cannot answer, the events meter reads "not measurable" and draws no bar rather than showing a zero someone might believe.'
        >
            <PlanUsageCard :usage="demoPlanUsageWarn" />
            <PlanUsageCard :usage="demoPlanUsageOver" />
            <PlanUsageCard :usage="demoPlanUsageUnavailable" />
        </DemoBlock>

        <div class="grid items-start gap-4 xl:grid-cols-2">
            <DemoBlock title="Heading" description="default and small variants">
                <Heading
                    title="Projects"
                    description="Every source that ships logs into this team."
                />
                <Heading
                    variant="small"
                    title="Danger zone"
                    description="Deleting a project drops its rows from ClickHouse."
                />
            </DemoBlock>

            <DemoBlock
                title="TextLink"
                description="an inertia link in running copy"
            >
                <p class="text-sm">
                    Point your exporter at the ingest endpoint, then head to the
                    <TextLink :href="styleguide()">styleguide</TextLink>
                    to check how a component renders in both modes.
                </p>
            </DemoBlock>

            <DemoBlock
                title="GitHubLoginButton"
                description="the OAuth entry point on the login and register pages. An outline button like any other — the GitHub mark is drawn in currentColor, so the chrome stays achromatic. The optional separator divides it from the email form beneath."
            >
                <GitHubLoginButton />
                <GitHubLoginButton
                    label="Continue with GitHub"
                    separator="Or continue with email"
                />
            </DemoBlock>

            <DemoBlock
                title="AlertError"
                description="deduplicates the messages it is given"
            >
                <AlertError
                    :errors="[
                        'The project name has already been taken.',
                        'Retention must be at least 1 day.',
                        'The project name has already been taken.',
                    ]"
                />
                <AlertError
                    title="Ingest rejected the batch."
                    :errors="['Payload exceeded the 5 MB limit.']"
                />
            </DemoBlock>

            <DemoBlock
                title="InputError"
                description="the per-field validation message under a control"
            >
                <div class="grid gap-1.5">
                    <Label for="sg-error-field">Project name</Label>
                    <Input
                        id="sg-error-field"
                        model-value="checkout api"
                        aria-invalid="true"
                    />
                    <InputError
                        message="The project name may only contain letters, numbers and dashes."
                    />
                </div>
            </DemoBlock>
        </div>

        <DemoBlock
            title="AppLogo"
            description="the sidebar wordmark: the square mark next to the app name"
        >
            <div class="flex items-center">
                <AppLogo />
            </div>
        </DemoBlock>

        <DemoBlock
            title="AppLogoMark"
            description="the full brand mark — the fish trailing its three speed stripes. Use wherever the layout gives the logo room to run horizontally"
        >
            <AppLogoMark class="h-16 w-auto" />
        </DemoBlock>

        <DemoBlock
            title="AppLogoIcon"
            description="the same mark turned 45deg so it squares off — for tiles, the sidebar and the favicon. The three tail stripes are the origin of the product's data palette, so the mark keeps them; body and detail follow the surface via --logo-body / --logo-detail, as the inverted tile on the right shows"
        >
            <div class="flex items-end gap-6">
                <AppLogoIcon class="size-16" />
                <AppLogoIcon class="size-8" />
                <AppLogoIcon class="size-5" />
                <div
                    class="flex size-16 items-center justify-center rounded-lg bg-foreground [--logo-detail:var(--foreground)]"
                >
                    <AppLogoIcon class="size-12" />
                </div>
            </div>
        </DemoBlock>

        <DemoBlock
            title="ApiKeyCreatedDialog"
            description="the one and only time a plaintext key is on screen: a monospace field, a copy button that flips to a check, and a warning that Bilis stores nothing but the hash"
        >
            <Button variant="secondary" @click="apiKeyDialogOpen = true">
                Show the dialog
            </Button>

            <ApiKeyCreatedDialog
                v-model:open="apiKeyDialogOpen"
                :api-key="demoApiKey"
            />
        </DemoBlock>

        <DemoBlock
            title="BrowserOriginsCard"
            description="the allow list a page must be served from before Bilis answers it — a monospace textarea, one origin per line, and a footer that says plainly when the list is closed"
        >
            <div class="w-full max-w-xl">
                <BrowserOriginsCard :project="demoProject" team-slug="acme" />
            </div>
        </DemoBlock>

        <DemoBlock
            title="CopyableValue"
            description="a read-only monospace field with a copy button that flips to a check — used for anything meant to be pasted somewhere else, like an ingest key or a DSN"
        >
            <div class="w-full max-w-xl space-y-3">
                <CopyableValue :value="demoApiKey.dsn" label="Copy DSN" />
                <CopyableValue
                    value="https://logs.example.com/api/v1/ingest"
                    label="Copy ingest endpoint"
                />
            </div>
        </DemoBlock>

        <DemoBlock
            title="ServerInstallCommand"
            description="the one-liner that installs the Linux server agent — the real key only inside the key-created dialog, the placeholder everywhere else, since Bilis keeps nothing but the hash"
        >
            <div class="w-full max-w-xl space-y-4">
                <ServerInstallCommand
                    :api-key="demoApiKey.key"
                    origin="https://bilis.app"
                />
                <ServerInstallCommand origin="https://bilis.app" />
                <ServerInstallCommand origin="https://bilis.app" compact />
            </div>
        </DemoBlock>

        <DemoBlock
            title="ErrorMonitoringSetup"
            description="the project page's error-monitoring snippets — Cloudflare's own OTLP export first, then Sentry-compatible SDKs pointed at the project's DSN, which is public and so always filled in"
        >
            <div class="w-full max-w-2xl">
                <ErrorMonitoringSetup
                    :dsn="demoApiKey.dsn"
                    service="checkout-edge"
                    origin="https://bilis.app"
                />
            </div>
        </DemoBlock>

        <DemoBlock
            title="PlaceholderPattern"
            description="the diagonal hatch that fills a not-yet-built panel"
        >
            <div
                class="relative aspect-[3/1] overflow-hidden rounded-xl border border-sidebar-border/70 dark:border-sidebar-border"
            >
                <PlaceholderPattern />
            </div>
        </DemoBlock>
    </div>
</template>
