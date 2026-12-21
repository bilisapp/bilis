---
title: Uptime checks
description: HTTP(S) checks run every minute from several regions, judged by a quorum, with incidents, uptime %, response times and alerts through your existing channels.
order: 6
---

An uptime check requests one URL on a schedule from Bilis's probes in several
regions and tells you when it stops answering the way it should. Checks live
on the **Uptime** page of your team, next to the logs, traces and issues of
the same project — so when a check goes down, the request that failed is one
click away.

## Creating a check

**Uptime → New check**, then:

- **Project** — the check belongs to one project; its incidents link to that
  project's logs.
- **URL** and **method** — an `http://` or `https://` URL the public internet
  can reach. The probes refuse loopback, private and link-local addresses; to
  check something inside your network, see
  [Checks from your own servers](#checks-from-your-own-servers) (or, if you
  host the probes yourself, set `BILIS_PROBE_ALLOW_PRIVATE=true` on them). Put
  credentials in a header, never in the URL.
- **Headers** — sent with every request. Values are stored encrypted and are
  never shown again; leave a value blank when editing to keep it. Pointing
  the URL at another server asks for the values again, so a stored secret is
  never sent somewhere new.
- **Body** — for methods other than `GET` and `HEAD`.
- **Assertions** (optional) — the response must also:
    - **contain** or **not contain** a piece of text;
    - have a **JSON path** equal to a value (`$.status` = `ok`,
      `$.checks[0].state` = `pass`);
    - match a **regular expression** ([RE2](https://github.com/google/re2/wiki/Syntax)
      syntax: no lookaround and no backreferences);
    - be at least or at most a **size** in bytes.
- **Interval** — every minute or every five minutes.
- **Follow redirects** — on by default. Off, a `3xx` answer counts as up.

The probes pick a new or changed check up on their next poll, about a minute
later. A project cannot
hold the same exact request twice; there is no limit on how many checks a team
has.

## How a check is judged

Every run, in every region, passes or fails:

| Result           | Meaning                                                       |
| ---------------- | ------------------------------------------------------------- |
| No response      | DNS, connection, TLS or timeout (10 s for the whole request)  |
| Error status     | an answer outside `2xx`/`3xx`                                 |
| Failed assertion | a `2xx`/`3xx` answer whose body failed one of your assertions |

Bilis then compares the regions once a minute:

- **Down** — at least two regions failed their **last two** runs. This opens
  an **incident** and sends an [uptime event](/docs/reference/alerting#uptime-events).
- **Degraded** — a region's latest run failed, short of that. Shown on the
  page; no incident and no message, because one region failing is usually
  the network between that region and you.
- **Up** — no region's latest run failed. An open incident is closed and a
  "recovered" message is sent.
- **Unknown** — too few regions reported (a new check, a paused one, or the
  probes themselves having trouble). Unknown never becomes down on its own.

Each probe also checks a few well-known URLs every minute. If those fail too,
the problem is the probe's own network, and that region's results for the
minute are ignored rather than counted against your site.

**Detection time** is about two to three minutes for a one-minute check: two
failed runs, plus the time for results to arrive and be judged. It is not
thirty seconds.

A self-hosted Bilis with a single probe region judges every check from that
one region, and the page says "single region".

## Uptime, response time and incidents

The check page shows:

- **Uptime %** over 24 hours, 7, 30 and 90 days, and a bar per day — computed
  from incidents, so it is the share of time the check was not down. An
  incident is dated from the first failed run, not from when it was confirmed. Time
  before the check existed is not counted, nor is the time since it was paused
  while it is still paused. Once you resume it, that pause counts as up:
  past pauses are not recorded.
- **Response time** per region over the last hour to 30 days (results are kept
  for 30 days), with failed runs marked.
- The **latest run** from each region in the last 7 days.
- The **incident** history (the latest 50): when, for how long, why, from which regions, and
  a link to the project's logs over that window.

## Pausing and muting

- **Pause** stops the probes and the judging; the check becomes unknown and
  an open incident is closed. **Resume** starts it again.
- **Mute** for an hour, a day or a week: the check is still judged and its
  events still appear in the Alerts history, but no message is sent.

## Notifications

Down, recovered and certificate-expiry messages go through your team's
[notification channels](/docs/reference/alerting#channels) — every enabled
channel with **uptime events** switched on. The Team email channel Bilis sets
up has it on. See [Uptime events](/docs/reference/alerting#uptime-events) for
what each message and webhook carries.

## Checks from your own servers

The [server agent](/docs/ingestion/server-agent) can also check URLs from
inside your network (`install.sh --check http://localhost:8080/up`). Those
checks are listed under **Agent checks** on the Uptime page with their last
result and response time. They are not judged from several regions and open
no incidents; to be told when one fails, write a metric alert rule on
`httpcheck.error`.

## Monitoring the monitor

If you host Bilis yourself, point an external check at:

```text
GET https://your-bilis-host/health/uptime
```

It needs no authentication and returns only counts. It answers `503` when
checks have not been judged for three minutes (`"status": "stale"` or
`"missing"`), or when fewer probe regions are reporting than a verdict needs
(`"blind"`) — the two situations in which every check would otherwise keep
showing its last state. `silent_probes` and `uncovered_regions` (a region
whose probes' shards do not cover every target) are worth alerting on too.

## What it does not do

No status pages, on-call schedules or escalation, phone or SMS, and no TCP,
DNS, ping or browser checks. Intervals are one or five minutes.
