#!/usr/bin/env python3
"""Build a production-layout ZIP without development files."""
from pathlib import Path
from zipfile import ZipFile, ZIP_DEFLATED
import hashlib
root = Path(__file__).resolve().parent.parent
dist = root / 'dist'
dist.mkdir(exist_ok=True)
out = dist / 'jh-woo-dynamic-pricing.zip'
files = [root / f for f in ['jh-woo-dynamic-pricing.php', 'uninstall.php', 'readme.txt', 'LICENSE']]
for folder in ['includes', 'assets', 'languages', 'templates']:
    files.extend(p for p in (root / folder).rglob('*') if p.is_file())
with ZipFile(out, 'w', ZIP_DEFLATED) as archive:
    for p in sorted(files):
        archive.write(p, 'jh-woo-dynamic-pricing/' + p.relative_to(root).as_posix())
(dist / (out.name + '.sha256')).write_text(hashlib.sha256(out.read_bytes()).hexdigest() + '  ' + out.name + '\n')
print(out)
