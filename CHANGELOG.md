# Changelog

## 1.1.0 – 2026-12-14

- Consent categories (`analytics`, `marketing`, `external`) on services, `<x-consent category="...">`, `<x-cookie-list />`, and an expandable Settings section in the banner when two or more categories are active.
- Backward-compatible `lapis_consent` cookie format (`1`, `0`, or comma-separated category names).
- Dispatches the `lapis:consent` browser `CustomEvent` on load and on every choice change for integrations such as Google Consent Mode v2.

## 1.0.0 – 2026-12-01

The first release, for Lapis 1.0: one accept-or-decline banner, `<x-consent>` for scripts and embeds that wait for consent, `<x-cookie-list />` for the privacy page. English and Hungarian texts.
