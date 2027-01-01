---
paths:
  - 'resources/js/pages/**'
---

# Pages

## Every app page is PageHeader + bands on the work surface, never cards
The app layout makes the content pane a white surface (bg-card) and hides the breadcrumb bar on desktop; PageHeader.vue prints the layout's breadcrumbs (minus the page) as its uppercase eyebrow via usePageTrail, so keep declaring `breadcrumbs` in each page's layout option. Pages stack bands on the gutter `px-4 md:px-10`: PageHeader (title, one summary sentence, #actions) → one toolbar row (search + FilterSelect chips) → optional volume band (BarSparkline) → list (uppercase column header on bg-muted/40, hairline rows, fixed numeric lanes) → footer with KeyHint (only keys useListCursor really binds). No outer p-4, no Card wrappers around a page's own sections — h2 text-base + hairline instead. Tabs/status → SegmentedControl (hrefs for section tabs). DESIGN.md "Layout" is the spec.

## Page sections, fact strips and empty states are shared components
Don't hand-write section chrome. A section on the gutter is `PageSection.vue` (title/note/description, `#aside`, `flush` for edge-to-edge tables, `collapsible`; `class="pt-8"` for the first one under a band); a bare heading inside a grid column is `SectionHeader.vue`. The hairline strip of facts under a detail header is `FactStrip.vue` + `TraceFact`. Attribute pairs are `KeyValueList.vue`. Empty/expired content is `SurfaceMessage.vue`; a ClickHouse read that timed out is `StorageBusy.vue store="Trace storage"` — one wording everywhere. No local SECTION_HEADER/SECTION_TITLE class constants.

## A list directly under a section heading has no top border
SectionHeader already draws the hairline under the title. A table or list that follows it directly in a flush PageSection starts on that line: no `mt-3 border-t` wrapper, which shows as a double line. Only when a description or a toolbar sits between the heading and the table does the table open with its own `mt-3 border-t`.
