# Marketing

Everything Bilis says and draws outside the app: the message, the drawings with the prompts that made them, and a small tool that turns one topic into every picture we need.

```
brand/message.md      what we say, how it sounds, how it looks, what we never say
brand/rules.json      the part of that a script can check
plates/plates.json    the style prompt, and the subject prompt of every drawing
plates/originals/     the drawings as they came out
topics/*.json         one idea per file: title, line, what to ask your agent, drawing
templates/            one HTML file per format, sizes in formats.json
briefs/               prompts for writing a topic or inventing a drawing
sheet/                the original exploration: pictures and words
out/                  what the tool makes (not in git)
```

The tool needs `uv` and Chrome, `pnpm run build` once for the font, and `agy` for new drawings.

## Make the pictures

```bash
marketing/bin/studio list                          # what there is
marketing/bin/studio render                        # everything
marketing/bin/studio render memory-leak            # one topic, all its formats
marketing/bin/studio render -f social-post         # one format, all topics
```

They land in `out/<format>/<topic>.png`. `out/contact-sheet.png` shows them all at once.

## Add something new

1. **Write it.** The brief carries the message, the rules and everything we already have, so any model can answer it:

   ```bash
   marketing/bin/studio brief topic "a queue that nobody is working through" | claude -p
   ```

   Save the answer in `topics/`. A format can have its own words under `overrides`, as in `topics/slow-query.json`.

2. **Draw it**, if no drawing fits. Ask for ideas, add the best one to `plates/plates.json`, then draw a few and keep one:

   ```bash
   marketing/bin/studio brief plate "a queue that nobody is working through" | claude -p
   marketing/bin/studio draw <plate> -n 3
   marketing/bin/studio accept marketing/out/drafts/<file>.jpg
   ```

   The style is added for you. Never put it in the subject, or the drawings drift apart. `agy` has an image quota; a draft that hits it says so.

3. **Check it.** `marketing/bin/studio check` looks for words we don't use, text that is too long and missing drawings. It can't tell whether a claim is true: run the `fact-check` skill before anything goes out.

4. **Render it**, and look at the contact sheet before you post.

To use a drawing on the website, run `marketing/bin/studio publish <plate>`. It makes a small WebP in `public/plates`.

## Add a format

Add its size to `templates/formats.json` and a `templates/<name>.html` that uses `{{title}}`, `{{line}}`, `{{ask}}`, `{{label}}`, `{{plate}}` or `{{logo}}`. Then name it in the topics that need it.

## What's next

| | What to make | How we know it worked |
| --- | --- | --- |
| Done | The landing page, and the features page that said we had no status pages | |
| 1 | The link preview: `public/og.png` still says "log storage and search". `out/link-preview/home.png` can replace it | Every shared link describes today's product |
| 2 | The first email, after the first log arrives (words in `sheet/copy.md`) | More new teams connect an agent |
| 3 | Feature pages: Uptime first (`sheet/frames/feature-uptime.webp`), then the others on the same pattern | People arrive from search and start a check or a project |
| 4 | The field guide, one creature at a time: a page that teaches how to find the problem, and a post that links to it | Visits and shares per creature. Draw more of what works |
| 5 | The launch: Show HN and developer communities, with a one-minute recording (`../video`) | Teams still sending data two weeks later |
