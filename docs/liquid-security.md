# Liquid security analysis

> Status: source/output/execution limits and automatic escaping are implemented locally for increments 1 and 2. The remaining controls are release requirements for later increments.

## Trust model

Administrators may create HTML blocks, but a Liquid block is rendered for visitors at request time. The renderer must therefore be treated as an interpreter for untrusted template source and untrusted genealogy data.

## Required controls

| Risk | Required control |
| --- | --- |
| PHP or server access | Use a non-evaluating Liquid parser. Do not register PHP execution, filesystem, network, include, render, or dynamic-template features. |
| XSS from values | Enable automatic escaping for normal Liquid output. Do not register a general `raw` filter or tag. |
| HTML from core statistics | In a later increment, insert only request-local placeholders issued for an explicit allow-list of core tags. |
| Private genealogy data | Build every context for the current tree, language, and visitor. Apply webtrees visibility checks before a value is exposed. |
| Resource exhaustion | The current implementation limits source size (64 KiB), rendered output (256 KiB), and renderer ticks (1,000). Do not offer loops or unbounded collections. |
| Information disclosure | Show visitors a neutral rendering failure. Log technical details without exposing paths, configuration, or source code. |
| Unsafe links | Supply server-generated URLs where needed. Do not let templates build record URLs or bypass access checks. |
| Cache leakage | Include block, tree, language, and access context in any cache key, or avoid cross-request output caching initially. |

## Explicitly excluded from the first release

- custom Liquid tags and user-defined filters;
- `raw` output;
- template includes and file loading;
- remote content;
- arbitrary database queries;
- arbitrary individual collections;
- automatic conversion of existing blocks.

## Test requirements

Tests must cover malformed templates, XSS-looking values, missing data, output and loop limits, visitor/member/manager access, language changes, existing `#...#` tags, trusted tables and charts, and LinkEnhancer links.

For every allowed webtrees statistics tag, a test must compare the traditional `#tag#` result with the corresponding Liquid value.
