---
title: Metric dashboards
description: Save a metric chart as a card, put it on one dashboard or several, and arrange what your team needs to see together.
order: 5
---

A dashboard is a page of saved metric charts. Each chart is a **card**, and one
card can be on as many dashboards as you like. Change the card once and it
changes on all of them.

Find them under **Metrics → Dashboards**. They belong to the team: every member
sees the same ones and can edit them.

## Make a card

1. Open **Metrics → Explorer** and pick a metric. Filter it, group it, and
   choose how its series are combined, until the chart shows what you want.
2. Choose **Add to dashboard**.
3. Name the card, tick the dashboards it goes on, or name a new dashboard.

The card remembers the metric, project, service, filters, grouping and how
series are combined. It does not remember the time window: the dashboard sets
that for every card at once.

A card saved with **All projects** selected covers projects you add later too.

## Put cards on a dashboard

The link between a card and a dashboard can be changed from either side:

| Where                                     | What you tick                  |
| ----------------------------------------- | ------------------------------ |
| On a dashboard, **Add card**              | the cards this dashboard shows |
| In a card's menu, **Name and dashboards** | the dashboards this card is on |

Order and width belong to the dashboard, so a card can be full width on one and
half width on another. Use the card's menu to move or resize it.

## Change or remove a card

- **Edit chart** opens the card in the explorer. Change the chart, then choose
  **Update card**. Every dashboard it is on shows the new version.
- **Remove from dashboard** takes it off this dashboard only. The card stays
  saved.
- **Delete card**, in the list under **Metrics → Dashboards**, removes it
  everywhere.

Deleting a dashboard keeps its cards. Deleting a project deletes the cards that
read only that project.

## Limits

| Limit                  | Value                                             |
| ---------------------- | ------------------------------------------------- |
| Cards per dashboard    | up to 20 cards                                    |
| Dashboards per card    | no limit                                          |
| Window                 | 30 days, which is how long metric points are kept |
| Groups drawn per chart | 10, as in the explorer                            |
| What a card can chart  | metrics only, not logs or traces                  |

See [what the explorer does with each type](/docs/ingestion/metrics#what-the-explorer-does-with-each-type)
for how a chart is drawn. To be told when a metric crosses a line, use an
[alert rule](/docs/reference/alerting).
