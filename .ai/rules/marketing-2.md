---
paths:
  - 'marketing/**'
---

# Marketing 2

## One topic file, every format
New marketing pictures come from `marketing/topics/*.json` through `marketing/bin/studio` (see marketing/README.md), never from a one-off file. A drawing is a subject in `plates/plates.json`; the style prompt is shared and added by the tool, so never repeat or change it for one drawing. Run `studio check` and then the fact-check skill before anything is published: check only knows words, not truth. `public/plates` is the site's own small copy, written by `studio publish`.
