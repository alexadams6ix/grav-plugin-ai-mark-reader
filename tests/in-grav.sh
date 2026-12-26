#!/usr/bin/env bash
# Uploads pictures to a fresh Grav through its API and looks at what the plugin wrote beside them.
# Usage: tests/in-grav.sh <folder of a fresh Grav with Admin2>
set -euo pipefail

plugin=$(cd "$(dirname "$0")/.." && pwd)
php=${PHP:-php}
cd "$1"
api=http://127.0.0.1:8765/api/v1
page=user/pages/01.home

mkdir user/plugins/ai-mark-reader
cp -R "$plugin"/{ai-mark-reader.php,ai-mark-reader.yaml,blueprints.yaml,classes,cli} user/plugins/ai-mark-reader/

pictures=$(mktemp -d)
$php -r '
    require $argv[1] . "/tests/pictures.php";
    foreach (["made" => ["trainedAlgorithmicMedia"], "changed" => ["digitalCapture", "trainedAlgorithmicMedia"], "photo" => []] as $name => $types) {
        file_put_contents("$argv[2]/$name.png", png(chunk("caBX", credentials(...$types))));
    }
' "$plugin" "$pictures"

$php bin/plugin login newuser -n -u tester -p "Test$(openssl rand -hex 8)A1" -e tester@example.com -l en -P b \
    --admin-type=api -N Tester -t Tester -s enabled > /dev/null
key=$($php bin/plugin api keys:generate -n -u tester | grep -o 'grav_[A-Za-z0-9]*' | head -1)
$php -S 127.0.0.1:8765 system/router.php > /dev/null 2>&1 &
server=$!
trap 'kill $server' EXIT
for _ in $(seq 30); do curl -s -o /dev/null http://127.0.0.1:8765/ && break; sleep 0.5; done

upload() { curl -s -o /dev/null -w '%{http_code}' -H "X-API-Key: $key" -F "file=@$1" "$2"; }
expect() {
    if [ "$2" != "$3" ]; then echo "FAILED: $1: expected \"$3\", got \"$2\""; exit 1; fi
    echo "ok: $1"
}
status() { grep -s '^ai_status' "$1.meta.yaml" || echo 'no status'; }

for name in made changed photo; do
    expect "$name.png reaches the page" "$(upload "$pictures/$name.png" $api/pages/home/media)" 201
done
expect 'made with AI' "$(status $page/made.png)" 'ai_status: generated'
expect 'changed with AI' "$(status $page/changed.png)" 'ai_status: altered'
expect 'a photo' "$(status $page/photo.png)" 'no status'

upload "$pictures/made.png" $api/media > /dev/null
expect 'site media' "$(status user/media/made.png)" 'ai_status: generated'

cp "$pictures/made.png" $page/decided.png
printf 'alt: Our words\nai_status: none\n' > $page/decided.png.meta.yaml
upload "$pictures/made.png" $api/pages/home/media > /dev/null
cp "$pictures/made.png" $page/copied.png
printf 'alt: Our words\n' > $page/copied.png.meta.yaml

$php bin/plugin ai-mark-reader scan -n --dry-run | grep -q '1 would be flagged'
expect 'a dry run writes nothing' "$(status $page/copied.png)" 'no status'
$php bin/plugin ai-mark-reader scan -n | grep -q '1 newly flagged'
expect 'the scan flags a picture that was copied in' "$(cat $page/copied.png.meta.yaml)" "$(printf "alt: 'Our words'\nai_status: generated")"
expect 'the decision of a person stays' "$(status $page/decided.png)" 'ai_status: none'
