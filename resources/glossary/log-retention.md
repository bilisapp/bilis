---
term: Log retention
title: What is log retention?
description: Log retention is how long log records are kept before deletion. How to choose a period, what each one costs in disk, and what the GDPR says about it.
answer: Log retention is the period for which log records are kept before they are deleted or archived. The right length balances three things, namely how far back investigations need to look, what legal or contractual rules require, and what storage costs. Logs that contain personal data should not be kept longer than necessary.
updated: 2026-12-21
related: log-aggregation, structured-logging, metric-cardinality
resources: /tools/log-cost-calculator, /docs/reference/limits-and-behavior
faq:
    - q: How long should application logs be kept?
      a: There is no universal figure. Start from how long it takes you to notice a problem and finish investigating it, then add a margin. If bugs are typically reported within two weeks, 30 days leaves room to compare with normal behaviour. Security and audit logs often need longer, and specific laws or contracts may set a minimum.
    - q: Does the GDPR set a maximum log retention period?
      a: No, it gives no number of days. Article 5(1)(e) says personal data must be kept in identifiable form no longer than necessary for its purpose. You decide the period, document the reason and apply it. Logs with IP addresses, emails or user IDs can contain personal data, so the principle can apply to them.
    - q: What is the difference between log retention and log rotation?
      a: Log rotation closes the current log file and starts a new one, by schedule or by size, so that no file grows without limit. Log retention decides how long the resulting data is kept. Rotation tools often do both, because they delete the oldest files after a set count, but the two settings answer different questions.
---

Every log line is written once and stored for the whole retention period. That makes retention a multiplier: doubling it doubles the disk, while the number of times anyone reads the older half stays close to zero until the day it matters.

## What a period costs

Take a service writing 200 lines per second at 500 bytes each. That is 200 × 500 × 86,400 = 8.64 GB a day before compression.

| Retention | Raw volume held | At 10:1 compression |
| --------- | --------------- | ------------------- |
| 7 days    | 60.5 GB         | 6.0 GB              |
| 14 days   | 121.0 GB        | 12.1 GB             |
| 30 days   | 259.2 GB        | 25.9 GB             |
| 90 days   | 777.6 GB        | 77.8 GB             |
| 365 days  | 3,153.6 GB      | 315.4 GB            |

The 10:1 ratio is an assumption for the example, and your data decides the real one. Put your own rate and size into the [log cost calculator](/tools/log-cost-calculator).

Once the first full period has passed, the volume stops growing, because each day's deletion balances each day's arrivals. After that, disk use follows your log _rate_, and a noisy release shows up directly.

## Choosing a period

Different logs deserve different answers:

| Kind of log                  | Question it answers      | What sets the period                           |
| ---------------------------- | ------------------------ | ---------------------------------------------- |
| Debug output                 | What is this code doing? | Days: the life of a debugging session          |
| Application and request logs | Why did this fail?       | Weeks: time to notice plus time to investigate |
| Security events              | Who got in, and when?    | Months: intrusions can be found late           |
| Audit and financial records  | Can we prove it?         | The law or contract that applies to you        |

Two mistakes are common. One is a single long period for everything, which pays to store debug output for a year. The other is a single short one, which deletes the audit trail along with the noise. If your store supports only one period, send the records with a legal requirement somewhere else.

## Personal data

The GDPR's storage limitation principle says personal data must be kept in a form that identifies people for no longer than is necessary for its purpose. Recital 39 adds that controllers should set time limits for erasure or periodic review. No number is given, so "we never got round to deleting it" is not a reason, and a documented period enforced by software is much easier to defend. This is general information and not legal advice.

The simplest way to need less retention policy is to log less personal data in the first place.

## Retention, preservation and archival

NIST's log management guide separates terms that are often mixed:

- **Archival** is keeping logs for an extended period, typically on separate storage.
- **Retention** is archiving regularly, as part of standard operations.
- **Preservation** is keeping logs that would normally be discarded, because they record activity of particular interest, such as an incident.

The last one is worth planning. An investigation that takes five weeks will outlive a 30-day window, so export the relevant lines at the start.

## How Bilis handles it

Logs, spans and metric data points are kept for 30 days by default, and expire automatically by event time. On a self-hosted install you change the period with one `ALTER TABLE` per table. It is a property of the table, so you cannot set it per project or per severity, and there is no archival tier. The statements are in [limits and behavior](/docs/reference/limits-and-behavior#changing-retention).

## Sources

- [Guide to Computer Security Log Management, SP 800-92](https://nvlpubs.nist.gov/nistpubs/Legacy/SP/nistspecialpublication800-92.pdf), NIST: archival, retention, preservation and rotation.
- [Regulation (EU) 2016/679](https://eur-lex.europa.eu/eli/reg/2016/679/oj), EUR-Lex: GDPR Article 5(1)(e) and Recital 39.
