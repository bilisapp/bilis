---
title: Uptime checks
description: HTTP(S) checks run every minute from several regions, judged by a quorum, with incidents, uptime %, response times and alerts through your existing channels.
order: 6
answer: A Bilis uptime check requests an HTTP or HTTPS address every one or five minutes from the probe regions your instance has. It is marked down when at least two regions fail twice in a row, which opens an incident and sends an alert. Checks can also test the response body and warn before a TLS certificate expires.
faq:
    - q: How quickly does Bilis detect that a site is down?
      a: About two to three minutes for a check that runs every minute. Two failed runs in a row are needed from at least two regions, and the results then have to arrive and be judged. A check that runs every five minutes takes correspondingly longer.
    - q: Why does an uptime monitor check from several regions?
      a: Because one failing location is often a network problem between that location and your site, not an outage. Bilis calls a check down only when at least two regions fail twice in a row. With one region failing it shows degraded and sends nothing.
    - q: Can Bilis monitor a private or internal URL?
      a: Not with its hosted probes, which refuse loopback, private and link-local addresses. Use the Bilis server agent to check addresses from inside your network, or, if you run your own probes, allow private addresses on them. Agent checks do not open incidents.
    - q: Does Bilis have status pages or phone alerts?
      a: Status pages, yes. A team can publish a page showing the uptime checks it chooses and write updates during an outage. Phone alerts, no. Uptime messages go out by email, Slack or a signed webhook, with no phone calls, SMS, on-call schedules or escalation. The webhook can pass events on to a service that does offer those.
---

Checks live on the **Uptime** page of your team, next to the logs, traces and
issues of the same project, so an incident links straight to the logs of the
moment it happened.

| Setting                   | Value                                                                           |
| ------------------------- | ------------------------------------------------------------------------------- |
| Interval                  | 1 or 5 minutes                                                                  |
| Timeout                   | 10 seconds for the whole request (`BILIS_UPTIME_TIMEOUT`)                       |
| Regions needed for "down" | 2, each failing twice in a row (`BILIS_UPTIME_MIN_REGIONS`); 1 if only one runs |
| TLS certificate warnings  | 14 and 3 days before expiry                                                     |
| Response-time history     | 30 days                                                                         |

The variables are for self-hosted installs.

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
  To see how much downtime a target such as 99.9% allows, use the
  [uptime calculator](/tools/uptime-calculator).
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

## Status pages

A status page shows your customers whether your services are working. Open
**Uptime → Status pages**, choose the checks to show and give each a name your
customers know. The page is private until you mark it **Published**; then it is
at `/status/{address}`, with an Atom feed at `/status/{address}/feed.xml`.

- **Outages appear on their own.** A service is down on the page while its
  check has an open incident. Checks that fail within five minutes of each
  other are shown as one outage.
- **Write updates** from the page's editor during an outage, or afterwards to
  say what happened. They are public as soon as you post them. The signature is
  optional and is whatever you type, never your account name.
- **What stays private:** the check's own name, its URL, status codes, error
  messages and response times. The chart shows when things got slower, without
  numbers, and can be turned off.
- **Degraded is not shown**, because it often means one region had a network
  problem. A service with no recent checks reads "Not checked", never up.

Changes can take up to a minute to appear for visitors. Email subscriptions and
logos are not supported yet.

### Your own domain

A page can also be served from a subdomain you own, such as
`status.example.com`. In the page's editor, enter it under **Your own domain**
and add the two DNS records shown there:

| Type  | Name                               | Value                         |
| ----- | ---------------------------------- | ----------------------------- |
| CNAME | `status.example.com`               | the address the editor shows  |
| TXT   | `_bilis-status.status.example.com` | `bilis-verify=…`, shown there |

Bilis looks for them every minute, then gets a certificate, usually within a
couple of minutes. From then on the Bilis address forwards visitors to your
domain, and only the status page and its feed are served there.

- **On Cloudflare**, set the CNAME to "DNS only". With the proxy on, Bilis
  cannot see where the record points.
- **If you have a CAA record**, it must allow `letsencrypt.org`.
- **Keep both records.** If they disappear, visitors use the Bilis address, and
  after three days the domain is switched off and you get an email.

On a self-hosted Bilis this needs Traefik and some setup first; see
`specs/status-pages.md` in the repository. Until then the editor does not show
the section.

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

No on-call schedules or escalation, phone or SMS, and no TCP,
DNS, ping or browser checks. Intervals are one or five minutes.
