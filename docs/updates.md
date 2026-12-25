# Updating the plugin

## Installation on existing sites
Version 1.0.0 does not contain an updater. Download the official 1.1.0 ZIP and use Plugins > Add New > Upload Plugin > Replace current with uploaded. Keep the existing folder name. Do not uninstall first: WordPress replaces plugin files and preserves configuration.

From version 1.1.0, keep the plugin active and choose Dashboard > Updates > Check again or Plugins > Update now. WordPress handles optional auto-updates using its normal per-plugin controls. Updates are not forced. Inactive plugins cannot execute their own updater; reactivate or upload the ZIP manually if needed.

The updater makes HTTPS requests to GitHub's public release API (no token, no site URL or customer data explicitly sent), caches successful results for one hour and failures for 15 minutes, and accepts stable vX.Y.Z releases only. WordPress controls normal check cadence. The ZIP filename and canonical repository URL must match. The ZIP must have a SHA-256 digest in the GitHub API response; failed verification stops the upgrade before installation. HTTPS and GitHub-provided digests protect against download corruption, not a compromised maintainer account. Host restrictions or GitHub rate limits can delay updates; manual ZIP upload remains available.

## Maintainer
Bump plugin header, constant, readme stable tag and changelog; build with python3 scripts/package.py, run tests, and publish a non-draft, non-prerelease vX.Y.Z tag with the exact jh-woo-dynamic-pricing.zip asset and checksum. Confirm GitHub reports the asset digest. Do not use source-code ZIPs. Future releases should preserve the canonical plugin directory and update URI. WordPress checks the actual uploaded plugin headers for compatibility when upgrading.
