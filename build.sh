#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")"
find n4s-apps -name '*.php' -print0 | xargs -0 -n1 php -l >/dev/null
# Seiten mit Plugin bis 2.73.1 nehmen Updates nur mit diesem Namen im Dateikopf an (sichtbar heißt das Plugin „n4s All in One“).
grep -q '^ \* Plugin Name: n4s Apps$' n4s-apps/n4s-apps.php || { echo "Plugin Name im Dateikopf muss 'n4s Apps' bleiben"; exit 1; }
mkdir -p dist && rm -f dist/n4s-apps-plugin.zip
zip -rq dist/n4s-apps-plugin.zip n4s-apps -x '*/.*'
echo "dist/n4s-apps-plugin.zip ($(du -h dist/n4s-apps-plugin.zip | cut -f1))"
