# Developer guide
Pure PHP classes live under Pricing and Rules; the adapters in Core, Cart, Admin and Frontend load through the plugin autoloader. Run `php tests/engine.php` and PHP lint before contributing. The PHP engine does not require WordPress.
## Filters
- `jh_wdp_eligible_item` receives the normalized product context and WC_Product, returns context (including boolean eligible).
- `jh_wdp_applicable_rules` receives the normalized rule map and cart items, returns a normalized rule map.
- `jh_wdp_discounted_unit_price` receives the winning numeric unit price, result array and WC_Product; returns a numeric unit price bounded by zero and base price.
Use only trusted server prices and preserve rule field types in filters.
## Storage
Rules use the non-autoloaded jh_wdp_rules option; settings use jh_wdp_settings. The read/modify/write design is intended for modest rule counts; simultaneous administrators may overwrite changes. This needs concurrency hardening before stable release. No customer data is exported by tools.
