import type { Component } from 'vue';
import type { StyleguideDemo } from './context';
import AlertsSection from './partials/AlertsSection.vue';
import AppComponentsSection from './partials/AppComponentsSection.vue';
import AutofixSection from './partials/AutofixSection.vue';
import ChartsSection from './partials/ChartsSection.vue';
import ComponentsBasics from './partials/ComponentsBasics.vue';
import ComponentsOverlays from './partials/ComponentsOverlays.vue';
import IssuesSection from './partials/IssuesSection.vue';
import MagnitudeSection from './partials/MagnitudeSection.vue';
import MetricsSection from './partials/MetricsSection.vue';
import PageChromeSection from './partials/PageChromeSection.vue';
import PaletteSection from './partials/PaletteSection.vue';
import SeveritySection from './partials/SeveritySection.vue';
import TokensSection from './partials/TokensSection.vue';
import TracesSection from './partials/TracesSection.vue';
import TypographySection from './partials/TypographySection.vue';
import UptimeSection from './partials/UptimeSection.vue';

/**
 * One showcase entry: a titled section of the gallery with its own anchor.
 *
 * The entry owns nothing but its metadata and the component that draws its
 * demos — the heading, the anchor, the nav row and the search index are all
 * derived from this record, so a new entry is one object in one array.
 */
export type StyleguideEntry = {
    /** Anchor and deep link target. Also namespaces the demo anchors inside. */
    id: string;
    /** Nav label and the first thing the filter matches on. */
    name: string;
    /** Rendered under the heading, and searched alongside the name. */
    description: string;
    /** The component that renders the entry's demos. */
    component: Component;
    /** Optional wrapper classes when the demos want a grid rather than a stack. */
    bodyClass?: string;
};

export type StyleguideCategory = {
    id: string;
    title: string;
    summary: string;
    entries: StyleguideEntry[];
};

/**
 * The single source of truth for the styleguide.
 *
 * Both the nav and the page body are rendered from this list, so the two
 * cannot drift: adding a component to the showcase means adding a `DemoBlock`
 * inside an existing entry's component (it registers its own anchor and turns
 * up in the nav and the filter by itself), or adding one entry object here.
 */
export const STYLEGUIDE_CATEGORIES: StyleguideCategory[] = [
    {
        id: 'foundations',
        title: 'Foundations',
        summary:
            'The material everything else is cut from: the achromatic ladder, the semantic tokens on top of it, the one place colour is spent, and the type scale.',
        entries: [
            {
                id: 'surfaces',
                name: 'Neutral ladder',
                description:
                    "Bilis spends colour on log severity and nowhere else. Everything that is not a severity — every surface, border, button, focus ring and piece of type — is cut from this achromatic ladder. The steps all carry the same faint cool cast so they read as one material rather than as a pile of unrelated greys, and the discipline is what leaves the data — the severity ramp and the chart series, both drawn from the mark's tail — as the only hues a reader can find on the screen. Ordered here from the deepest rail to full ink; every step inverts with the mode.",
                component: PaletteSection,
            },
            {
                id: 'tokens',
                name: 'Semantic tokens',
                description:
                    'Every swatch below is painted with its own utility, so this grid is also the proof that the theme inverts correctly. Toggle the appearance switch at the top of the page and watch this section swap.',
                component: TokensSection,
            },
            {
                id: 'severity',
                name: 'Severity scale',
                description:
                    'Six buckets, mapped from the OpenTelemetry severity number. The dot and text utilities live in app.css and are exposed through SEVERITY_DOT_CLASS and SEVERITY_TEXT_CLASS in resources/js/lib/logs.ts — always import those maps rather than writing the class strings by hand, because the values differ between light and dark mode.',
                component: SeveritySection,
            },
            {
                id: 'magnitude',
                name: 'Magnitude scale',
                description:
                    "The third family, and the only one that is not categorical. Severity and the chart slots separate adjacent members by hue so they read as different things; magnitude is one hue walking in a straight line, so four steps read as one scale and can never be mistaken for a set of categories. It starts at the interface's own neutral cast and departs from it toward violet as the number grows — a small number is chrome and says nothing, a large one has pulled away from the page — along the one stretch of the wheel severity and the chart palette leave empty. The thresholds are absolute rather than relative to whatever is on screen: a scale recomputed per page would paint the same 250ms trace cool on one screen and hot on the next, and a colour that means something different each time it is drawn still gets believed. Use durationClass() from resources/js/lib/traces.ts rather than writing the utilities by hand.",
                component: MagnitudeSection,
            },
            {
                id: 'typography',
                name: 'Typography',
                description:
                    'Geist for everything the interface says, Geist Mono for everything a machine wrote. The split is the whole type system: if it came out of a log — a body, a timestamp, an id, an attribute pair — it is monospace; if the interface is talking about that data, it is Geist. Headings stay tight; body copy sits at 14px and support copy at 12px, so a dense log table and its surrounding chrome share one rhythm.',
                component: TypographySection,
            },
        ],
    },
    {
        id: 'components',
        title: 'Components',
        summary:
            'Every family in resources/js/components/ui, rendered with the props and variants its index.ts actually exports. Nothing here is styled locally: if a demo looks wrong in one of the two modes, the token behind it is wrong.',
        entries: [
            {
                id: 'components-basics',
                name: 'Basics',
                description:
                    'The primitives a form or a panel is assembled from — buttons, badges, fields and the placeholders that stand in while data loads.',
                component: ComponentsBasics,
                bodyClass: 'grid items-start gap-4 lg:grid-cols-2',
            },
            {
                id: 'components-overlays',
                name: 'Overlays and menus',
                description:
                    'Everything that opens on top of the page or expands in place: dialogs, menus, sheets, tooltips and toasts.',
                component: ComponentsOverlays,
                bodyClass: 'grid items-start gap-4 lg:grid-cols-2',
            },
            {
                id: 'page-chrome',
                name: 'Page chrome',
                description:
                    'What every in-app page is assembled from, on the white work surface rather than in cards: the page header (trail, title, one summary sentence, actions), the toolbar row of filter chips, segmented tabs, the severity legend that filters, and the keyboard hints a list footer prints.',
                component: PageChromeSection,
            },
            {
                id: 'charts',
                name: 'Charts',
                description:
                    "Charts are Apache ECharts, always wrapped in ChartCanvas. Chart series are one of only two places this product spends colour — the interface itself is achromatic, and a series is data. Both data palettes come from the same place: the three stripes in the Bilis mark's tail, plus its navy body. The five series are those colours in order, authored twice so they hold on both the near-white and the dark card. A severity chart ignores this palette entirely and reads the --severity-* tokens directly, so its bars always agree with the dots in the log viewer.",
                component: ChartsSection,
            },
        ],
    },
    {
        id: 'product',
        title: 'Product surfaces',
        summary:
            'The Bilis-specific pieces built on top of the primitives, rendered with demo data so these blocks double as a regression check.',
        entries: [
            {
                id: 'app-components',
                name: 'App components',
                description:
                    'The Bilis-specific pieces that sit on top of the primitives. Everything below is the real component with demo data, so these blocks double as a regression check when the log UI changes.',
                component: AppComponentsSection,
            },
            {
                id: 'issues',
                name: 'Issues',
                description:
                    'Exceptions grouped by their fingerprint — the service, the exception class and the top of the stack, normalised so a line number or a release path cannot split one bug in two. The list reads counts from ClickHouse and status from the app database; the issue page reads one event at a time and lays out what an error-reporting SDK sends — frames with source, causes, breadcrumbs, request, user and tags — falling back to parsing a printed stack when that is all a log carried. Colour follows the product rule: every event is an exception, so trends and the regressed state take the severity-error token, tag shares take the magnitude ladder, and the chrome stays achromatic.',
                component: IssuesSection,
            },
            {
                id: 'alerts',
                name: 'Alerts',
                description:
                    "Threshold rules over logs, traces and metrics, evaluated on a schedule — never at ingest — with Prometheus' semantics: each series a rule produces is an alert instance that goes inactive → pending → firing, and only firing and resolved are announced. State colours are data: firing is --severity-error, pending --severity-warn, everything else is neutral chrome, including a rule that failed to evaluate. The condition is always said the same way ('p95 > 500 ms for 5m'), and a channel's URL or secret never reaches the browser. The editor's 24-hour preview is ThresholdChart, in the Charts section.",
                component: AlertsSection,
            },
            {
                id: 'uptime',
                name: 'Uptime',
                description:
                    "HTTP checks requested from outside by probes in several regions, judged once a minute: down when the quorum of regions fails, degraded when fewer do. State is data — down is --severity-error, degraded --severity-warn, and up, unknown and paused stay neutral, never a new hue. Daily uptime is a strip of bars on the same rule, uptime is truncated rather than rounded so a bad minute never reads as 100%, and a certificate warns inside two weeks. The agents' own in-box checks are listed read-only. The response-time chart is UptimeResponseChart, in the Charts section.",
                component: UptimeSection,
            },
            {
                id: 'traces',
                name: 'Traces',
                description:
                    'The trace surfaces: a list read from the summary table, a waterfall flattened server-side, and the panel that links a span back to its logs. Colour follows the same single rule the rest of the product does — a failed span or a non-zero error rate takes the severity-error token, latency series take chart slots, and nothing else is coloured at all. Three states here are designed rather than accidental and each one is shown: a trace whose summary outlived its spans, a span whose parent is missing, and a trace too large to draw in full.',
                component: TracesSection,
            },
            {
                id: 'metrics',
                name: 'Metrics',
                description:
                    'The metric explorer: one metric over the window, filtered and split by its attributes, with the whole query in the URL so a chart is a link. Each line is a data series and spends the chart palette; the chrome around it stays achromatic. How a metric is drawn follows from its type — a level as a level, a counter as a rate per second, a histogram or summary as percentiles — and the formatter follows the unit the SDK declared, so seconds, bytes and {request} counts each read in their own terms.',
                component: MetricsSection,
            },
            {
                id: 'autofix',
                name: 'Autofix',
                description:
                    'The surfaces that show what an agent did — to a production error the scan found, or to a change somebody asked for: a status ladder cut from the severity ramp, a session transcript, and the one component in the app that renders code.',
                component: AutofixSection,
            },
        ],
    },
];

/** Every entry, flattened, in page order. */
export const STYLEGUIDE_ENTRIES: StyleguideEntry[] =
    STYLEGUIDE_CATEGORIES.flatMap((category) => category.entries);

export type { StyleguideDemo, StyleguideDemoRegistry } from './context';
export { demoRegistryKey, entryIdKey, slugify } from './context';

/** One row of the nav: an entry plus whichever of its demos should be listed. */
export type NavEntry = {
    entry: StyleguideEntry;
    demos: StyleguideDemo[];
};

/** A category as the nav renders it, with its non-matching entries already dropped. */
export type NavGroup = {
    id: string;
    title: string;
    entries: NavEntry[];
};
