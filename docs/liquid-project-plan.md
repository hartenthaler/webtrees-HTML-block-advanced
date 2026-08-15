# Liquid project plan

> Status: increments 1 and 2 implemented locally for issue #18; the remaining increments are planned.

## 1. Technical spike

Deliver a small production-ready spike with scalar values, automatic escaping, and `if`/`unless` conditions.

**Implemented:** `wt.language`, `wt.total_individuals`, and `wt.total_families` are available. Filters, loops, includes, and raw output remain unavailable.

**User value:** administrators can see whether Liquid is useful for a simple conditional section.

**Exit criteria:** selected parser works with supported webtrees/PHP versions; no PHP, includes, or raw output are enabled.

## 2. Safe block option

Add an opt-in per-block setting, disabled by default, plus clear error reporting for administrators.

**Implemented:** invalid templates keep their content and their enabled setting; the editor explains the reason. The renderer has source, output, and execution limits and returns no Liquid output to visitors after an unexpected render failure.

**User value:** existing blocks are unaffected; authors choose Liquid only where needed.

**Exit criteria:** source and output limits, neutral visitor errors, and the initial typed `wt` context are in place.

## 3. Existing webtrees variables

Expose an allow-list of current statistics values through `wt.*`, including trusted core tables and charts via placeholders. Keep `#...#` tags working unchanged.

**User value:** authors immediately gain useful existing content together with conditions and formatting.

**Exit criteria:** traditional and Liquid versions have matching visible output for every allowed tag.

**Implemented in this increment:** selected scalar statistics are available as typed `wt.*` values. Existing `#...#` tags still run after Liquid. Trusted core HTML tables and charts remain deferred.

## 4. Practical authoring

Add preview, examples, translations, user documentation, and a LinkEnhancer example.

**User value:** authors can safely learn the syntax without editing production blocks blindly.

**Exit criteria:** examples cover conditions, localized values, tables/charts, and enhanced links.

**Implemented in this increment:** the template picker includes a German TCGR-based family history introduction with compact sections and safe Liquid examples. Liquid source is protected from rich-text-editor reformatting.

## 5. Limited collections

Only after the previous steps are stable, add one or two deliberately prepared and size-limited collections.

**User value:** small dynamic lists and tables become possible.

**Exit criteria:** each collection has a documented privacy rule, fixed maximum size, generated URLs, and role-based tests.

## 6. Release review

Perform compatibility, security, performance, and documentation review before release.

**Exit criteria:** release notes explain that Liquid is optional and identify its supported feature set.
