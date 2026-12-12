---
title: Log search
description: The query language of the Logs page. Search by word or phrase, filter by service, level, trace and any attribute, exclude what you do not want, and compare numbers.
order: 4
---

The bar at the top of the **Logs** page takes a query. Type a word to search the
messages, or add filters to narrow them down:

```text
service:checkout level:>=warn @http.status_code:>=500 "connection refused"
```

That reads: lines from the `checkout` service, at warning or worse, with an HTTP
status of 500 or more, whose message contains the phrase "connection refused".

Press **Enter** or **Run** to search. Nothing runs while you are typing.

## The rules

- Terms are separated by spaces, and a line has to match **all** of them.
- A comma inside a filter means **any of**: `service:api,worker`.
- A minus in front **excludes**: `-service:worker`.
- There is no `OR` between terms, and there are no brackets.

The project and the time window are not part of the query. Pick them with their
own controls.

## Searching messages

| You type               | It finds                                               |
| ---------------------- | ------------------------------------------------------ |
| `timeout`              | the whole word, in upper or lower case                 |
| `connection refused`   | lines with both words, anywhere and in any order       |
| `"connection refused"` | the exact phrase, in upper or lower case               |
| `time*`                | any text containing "time", so `timeout` and `runtime` |
| `conn*refused`         | "conn", then "refused" somewhere after it              |
| `-healthcheck`         | lines without the word                                 |

A plain word of three or more ASCII letters and digits matches **whole words**, so
`time` does not find `timeout`. Add a `*` when you want part of a word. Anything
shorter, or with punctuation in it such as `user_id` or `/checkout`, matches
wherever that text appears.

Whole words are the fastest to search, because they use the text index directly.

You can paste most things as they are: `TypeError:`, a URL or
`App\Exceptions\Declined` need no quotes. Use quotes when the text contains
spaces, starts with a minus, or starts with a filter name such as `level:`.
Inside quotes, write `\"` for a quote and `\\` for a backslash.

## Filters

| Filter     | Takes                                                | Example                                  |
| ---------- | ---------------------------------------------------- | ---------------------------------------- |
| `service:` | one or more service names                            | `service:api,worker`                     |
| `level:`   | `trace`, `debug`, `info`, `warn`, `error` or `fatal` | `level:error,fatal`                      |
| `trace:`   | a trace id, 32 hex characters                        | `trace:4bf92f3577b34da6a3ce929d0e0e4736` |
| `span:`    | a span id, 16 hex characters                         | `span:00f067aa0ba902b7`                  |
| `@key:`    | the value of any [attribute](#attributes)            | `@http.route:/checkout`                  |

`severity:`, `trace_id:` and `span_id:` work too, and so does `warning` as a
level. Filter names and levels can be in upper or lower case.

Write the value straight after the colon, with no space. Put it in quotes if it
contains a space or a comma:

```text
service:"billing worker"
```

## Attributes

Put `@` in front of an attribute's name to filter by its value:

```text
@http.route:/checkout
@exception.type:TypeError
@http.request.method:POST,PUT
@user.email:"ada@example.com"
```

Bilis looks at the **log line's own attributes first**, then at its resource
attributes. So `@host.name:web-1` works even though `host.name` describes the
machine rather than the line.

Attribute names and values are matched **exactly, including upper and lower
case**. Service names are too.

| You type                  | It finds                                                    |
| ------------------------- | ----------------------------------------------------------- |
| `@http.route:/checkout`   | exactly that value                                          |
| `@http.route:/api/*`      | values starting with `/api/`                                |
| `@user.id:*`              | any line that has the attribute                             |
| `-@user.id:*`             | lines that do not have it                                   |
| `-@http.route:/health`    | every other line, **including** those without the attribute |
| `@http.status_code:>=500` | values that are numbers, 500 or more                        |

In a filter, a `*` is needed wherever more text is allowed: `@http.route:/api`
matches only `/api` itself. Put the value in quotes if you are looking for a real
asterisk.

An attribute whose name contains a space, a colon or a quote cannot be filtered
by.

## Comparing

`>`, `>=`, `<` and `<=` work on levels and on attributes that hold numbers:

```text
level:>=warn
level:<info
@http.status_code:>=500
@queue.wait_seconds:>2.5
```

A comparison takes a single plain number, without a unit. An attribute that is
missing, or is not a number, does not match it.

## Faster than typing

- **Suggestions** appear as you type: filters first, then attribute names, then
  their values. Use the arrow keys and **Tab** or **Enter** to pick one, or
  **Esc** to close the list. They come from the newest 5,000 lines in the
  window, so a rare attribute may not be listed. You can still type it.
- **Open a log line** and hover an attribute: **+** shows only lines with that
  value, **−** hides them.
- **The Service control and the level legend** above the chart edit the query
  for you.
- **`/`** puts the cursor in the query bar. **Step back** undoes the last change
  and **Reset** clears everything.
- **The address bar holds the query**, so you can share a search as a link.
- **Go live** keeps the query: only new lines that match it appear.

## Recipes

Server errors on checkout, without the health checks:

```text
service:checkout @http.status_code:>=500 -@http.route:/health*
```

Everything that went wrong, except one noisy worker:

```text
level:>=error -service:report-worker
```

One customer's failed requests:

```text
@user.id:1842 level:error,fatal
```

One class of exception, on one host:

```text
@exception.type:TypeError @host.name:web-1
```

Every line from one request:

```text
trace:4bf92f3577b34da6a3ce929d0e0e4736
```

## When a query cannot be read

The term that is wrong is underlined, with the reason below the bar. Bilis does
not search at all until it is fixed, rather than ignoring the term and showing
you lines you did not ask for.

| Message                                                  | What to do                                                    |
| -------------------------------------------------------- | ------------------------------------------------------------- |
| `A quote is never closed.`                               | Add the missing `"`.                                          |
| `service: needs a value.`                                | Write the value straight after the colon, with no space.      |
| `level: takes trace, debug, info, warn, error or fatal.` | Use one of those. A level cannot contain a `*`.               |
| `Only level and @attributes can be compared.`            | Remove the `>` or `<`.                                        |
| `A comparison takes one value.`                          | Compare with a single value, not a comma-separated list.      |
| `@http.status_code: needs a number to compare with.`     | Use a plain number: `500`, not `5xx`.                         |
| `trace: takes a 32-character hex id.`                    | Paste the whole id. A span id is 16 characters.               |
| `A query can hold 20 terms.`                             | Combine values with commas: `service:api,worker` is one term. |

A query can be up to 1,000 characters long.

## Where it works

This language is for the Logs page. [Alert rules](/docs/reference/alerting) and
the `search-logs` tool of the [MCP server](/docs/reference/mcp) have their own
service, severity and search fields, and treat the search text as one plain word
or phrase.
