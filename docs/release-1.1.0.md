# Native WordPress updates

Version 1.1.0 adds built-in GitHub updates. WordPress detects new stable releases, displays their details, and installs the official ZIP using the native upgrader. The updater verifies the GitHub asset SHA-256 checksum before installation. No account, token or separate updater is required. Existing rules and settings are retained.

**Already on 1.0.0?** Upload this ZIP once using Plugins > Add New > Upload Plugin > Replace current with uploaded. Do not uninstall. Subsequent updates appear in WordPress for active installations using the official folder. Automatic updates are optional and controlled by WordPress.

Minimum requirements unchanged: WordPress 6.8.3, WooCommerce 10.0.4, PHP 8.2. See docs/updates.md for details and limitations.
