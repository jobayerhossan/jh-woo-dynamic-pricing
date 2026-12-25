# Changelog
## 1.1.0
- Add native WordPress update notifications for stable public GitHub releases.
- Verify release asset SHA-256 before native upgrades; reject unexpected download URLs and missing digests.
- Add native plugin details, update caching, and update regression tests.
- Preserve existing pricing rules and settings during upgrades.
## 1.0.0
- Establish independent plugin architecture and development roadmap.
- Add deterministic tier matching, rule validation, quantity aggregation, price calculation and initial test suite.
- Implement WordPress admin dashboard, tier editor, simulator, targeted searches, settings and JSON tools.
- Add initial cart integration, product table and card layouts, and order item metadata.
- Add packaging and release CI configuration.
- Add atomic option writes, stale-form detection, import limits, native pricing-table block, and session restoration.
- Declare HPOS and Cart/Checkout Blocks compatibility; add regression, security, and performance checks.
