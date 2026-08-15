# Liquid architecture

> Status: increments 1 and 2 are implemented locally for issue #18. This document also records the architecture planned for later increments.

## Goal

Liquid adds conditions and localized values to HTML Block Advanced without allowing PHP execution, database queries, filesystem access, or network access from a block. Loops and formatting are deliberately deferred.

The module will use the **structured-context approach**. It will not apply Liquid after webtrees has already converted every value to text.

## Rendering pipeline

```text
Sanitized saved block source
    -> Liquid rendering with a small typed context
    -> replacement of module-owned trusted-core placeholders
    -> existing webtrees #tag# expansion
    -> final HTML response
    -> optional LinkEnhancer processing in the browser
```

Existing `#totalFamilies#`-style tags remain supported. Existing blocks are not migrated automatically.

## Liquid context

All values use the `wt` namespace. The initial context contains only approved values.

```liquid
{{ wt.total_families }}
{{ wt.total_individuals }}
{{ wt.language }}
```

The current implementation provides exactly these three scalar values. They are HTML-escaped by default. Complex output from the webtrees statistics service, such as tables and charts, is deferred.

## Trusted core HTML

The module does not reimplement the webtrees statistics tags. A later increment may use the same webtrees statistics service that expands `#tag#` today. Its result would be held behind an unpredictable, request-local placeholder while Liquid is rendered. Only placeholders issued by the module would then be replaced with the corresponding core result.

This would keep the convenient syntax `{{ wt.get_all_tags_table }}` while avoiding a general-purpose raw-HTML filter. A user cannot turn arbitrary data into trusted HTML.

## Links and LinkEnhancer

Liquid creates ordinary final HTML. LinkEnhancer can then enrich generated links such as:

```html
<a href="#@wt=i@I123@">View person</a>
```

Liquid must never construct record URLs itself. If a future context exposes people, PHP supplies an already authorized URL and only after applying the relevant webtrees visibility checks.

## Compatibility

- Existing `#...#` tags remain unchanged.
- Liquid is opt-in for each block and disabled by default.
- No automatic regex conversion of stored content is performed.
- The integration point must be verified against the supported webtrees 2.2 and 2.3 rendering APIs before implementation.
