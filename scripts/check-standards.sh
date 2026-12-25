#!/usr/bin/env bash
set -euo pipefail
root="$(cd "$(dirname "$0")/.." && pwd)"
tmp="$(mktemp -d)"
trap 'rm -rf "$tmp"' EXIT
clone() {
  git clone --quiet --depth 1 --branch "$2" "https://github.com/$1.git" "$tmp/$3"
  test "$(git -C "$tmp/$3" rev-parse HEAD)" = "$4"
}
clone PHPCSStandards/PHP_CodeSniffer 3.13.6 phpcs 4c378e1a528ea066890fc2397cbdd2f94eb2fc91
clone WordPress/WordPress-Coding-Standards 3.3.0 wpcs 7795ec6fa05663d716a549d0b44e47ffc8b0d4a6
clone PHPCSStandards/PHPCSUtils 1.2.3 phpcsutils 5f35d9408c54d7b529501f3c688b6eae562aea1f
clone PHPCSStandards/PHPCSExtra 1.5.1 phpcsextra 39467533fdb742446d68c1d10ac33d625ee0311c
php "$tmp/phpcs/bin/phpcs" --config-set installed_paths "$tmp/wpcs,$tmp/phpcsutils,$tmp/phpcsextra"
cd "$root"
php "$tmp/phpcs/bin/phpcs" --standard=phpcs.xml.dist
