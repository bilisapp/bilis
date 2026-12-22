---
title: Sentry-compatible ingest
description: Bilis accepts what the Sentry SDKs send, so an SDK you already have can report exceptions here, grouped into issues next to your logs.
order: 11
answer: Bilis accepts events from the Sentry SDKs: change the DSN to one from your Bilis project and the SDK reports exceptions there instead. Each one is stored as an error log and grouped with others like it into an issue you can resolve or ignore. Performance transactions, session data and attachments are not stored.
faq:
  - q: Can I use the Sentry SDK with a different backend?
    a: Yes, if the backend accepts the SDK's envelope protocol. Bilis does: replace the DSN with the one shown on your Bilis project page and leave the rest of the SDK setup alone. Set the traces sample rate to zero, because Bilis does not store Sentry transactions.
  - q: Does Bilis group Sentry SDK errors into issues?
    a: Yes. Records at error level or above that name an exception type or carry a readable stack trace are grouped by a fingerprint. An issue shows its stack, breadcrumbs, request context and events, and can be resolved, ignored or reopened. There is no assignment to people.
  - q: Is Bilis a full replacement for Sentry?
    a: No. Bilis covers grouped exceptions, logs, traces, metrics and alerts in one self-hosted place, but it drops Sentry's transactions, sessions, attachments and minidumps, and has no issue assignment. If your team depends on those parts, stay with Sentry.
  - q: Why are browser errors from the Sentry SDK not arriving in Bilis?
    a: The usual cause is the origin list. A web page may only post to Bilis from an origin listed under Browser origins in the project settings, with its scheme, host and any unusual port. The list starts empty, which allows servers but no browsers.
---

Sentry's SDKs are good at one thing Bilis does not do itself: catching an
exception in your application and packaging it with the context around it.

This is protocol compatibility for error events, and nothing more. Exceptions
arrive as log records in the same table as everything else you ship, searchable
over the same time range. They also appear on the **Issues** page, where repeats
of one error are a single issue with its stack trace, breadcrumbs and events.
Issues can be resolved, ignored and reopened, and a resolved issue that comes
back is marked as regressed. There is no assignment.

> Sentry is a trademark of Functional Software, Inc. Bilis is not affiliated
> with, endorsed by, or a replacement for it; the SDKs remain theirs, and this
> page only describes an endpoint that accepts what they send.

## Pointing an SDK at Bilis

An SDK is configured with a DSN, which carries the
[public half of an API key](/docs/ingestion/api-keys#the-public-half). Copy it
from **Projects → your project**, under the key you want to use:

```
https://bilis_pk_YOUR_PUBLIC_KEY@bilis.example.com/1
```

Set it wherever the SDK reads its DSN:

```bash
SENTRY_DSN="https://bilis_pk_YOUR_PUBLIC_KEY@bilis.example.com/1"
```

That is the whole setup. The SDK builds its own endpoint from the DSN and posts
envelopes to `POST /api/{id}/envelope/`, which is why the path is Sentry's shape
rather than `/api/v1`.

The project id at the end of the DSN is ignored. The project is always the one
the public key belongs to, exactly as it is for the other ingest endpoints.

## What is stored

One envelope `event` becomes one log record:

| Log field       | Comes from                                                      |
| --------------- | --------------------------------------------------------------- |
| Body            | `Type: message` of the thrown exception, or the event's message |
| Severity        | The SDK's level (`warning` becomes `WARN`)                      |
| Service         | The `service` tag, falling back to `server_name`                |
| Trace / span id | `contexts.trace`, which is already OpenTelemetry's hex          |
| Timestamp       | The event timestamp                                             |

Everything else is flattened into attributes, under the OpenTelemetry names the
rest of your logs already use rather than the ones on the wire:

| Attribute                                     | Was                                  |
| --------------------------------------------- | ------------------------------------ |
| `exception.type`, `exception.message`         | the thrown exception                 |
| `exception.stacktrace`                        | the frames, most recent first        |
| `exception.origin`                            | the innermost frame in your own code |
| `exception.handled`, `exception.mechanism`    | how it was caught                    |
| `service.version`, `service.dist`             | release, dist                        |
| `deployment.environment`                      | environment                          |
| `transaction.name`, `logger.name`, `event.id` | transaction, logger, event id        |
| `host.name`                                   | server name                          |
| `telemetry.sdk.name`, `.version`, `.language` | which client reported it             |
| `process.runtime.name`, `.version`            | the runtime context                  |
| `tag.*`, `extra.*`, `user.*`, `http.*`        | tags, extras, user, request          |
| `breadcrumbs`                                 | breadcrumbs, newest first            |

Search them the way you search any attribute: `@exception.type:TypeError` on the
Logs page finds one class of failure. See
[Log search](/docs/reference/log-search) for the rest.

## What is not stored

An SDK sends more than events. Performance transactions, sessions, attachments,
minidumps and client reports have no place in what this endpoint stores, so they
are counted and dropped. The SDK is never told they failed — it would only retry
them.

`transaction` items are among what is dropped: this endpoint stores errors, and
Bilis takes traces over [OTLP](/docs/ingestion/traces) instead. Leave
`traces_sample_rate` at zero, or a transaction is sent only to be discarded.

Errors still join the traces you send over OTLP. When the SDK puts a
`contexts.trace` on an event — which it does whenever it is running inside a
propagated trace — its `trace_id` and `span_id` are stored in the log record's
`TraceId` / `SpanId` columns, so the error links to that trace's waterfall and
the span links back to the error. Both must be OpenTelemetry's hex spelling
(32 and 16 characters); an id in any other shape is left empty rather than
stored as something no trace will ever match.

## From the browser

A page can only post to Bilis from an origin you have listed. Add it under
**Projects → your project → Browser origins**, one per line:

```
https://shop.example.com
https://*.staging.example.com
```

Scheme and host, plus a port if it is not the default. A leading `*.` stands
for exactly one subdomain label, so `https://*.example.com` covers
`https://app.example.com` and not `https://a.b.example.com`. A lone `*` allows
any origin, which is worth doing only while you are testing.

An empty list means no browser may post at all, which is the right setting for
a project that only ships from servers. Nothing is rejected outright — the
request may still reach Bilis — but without a header naming its origin the
browser discards the response, and the SDK is told its request went nowhere.

This is per project, not per key, because it describes where your application
is served from. It is also why the [public key](/docs/ingestion/api-keys) being
readable costs you little: the key alone is not enough to post from a page you
do not control.

## Compatibility

- Server-side SDKs work as they are, including `@sentry/cloudflare` in a Worker — see [Cloudflare Workers](/docs/ingestion/cloudflare-workers).
- Browser SDKs work once their origin is listed above.
- The older `POST /api/{id}/store/` endpoint is accepted too.
- Gzipped bodies, which most SDKs send by default, are inflated.

Everything else follows the usual ingest contract: a payload Bilis cannot read
is counted and dropped, never answered with a client error. See
[Limits and behavior](/docs/reference/limits-and-behavior).
