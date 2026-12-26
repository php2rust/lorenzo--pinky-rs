#!/usr/bin/env bash
# Record test vectors from real PHP and lorenzo/pinky (the oracle in
# oracle/, Docker) into the crate's tests/data/.
#
#   scripts/record.sh    crates/pinky/tests/data/pinky.json
#                        (pinky's own tests and the recorder's edge
#                        inputs: loadTemplateString() and transformString(),
#                        each then saveHTML())
#
#                        and pinky_generated.json (generated input)
#
# PHP_BIN runs another PHP for the generated input; it must use libxml2
# 2.9.14, as the image does.
#
# Run scripts/fetch-upstream.sh first: the recorder loads the package from
# upstream/.
set -euo pipefail
root=$(cd "$(dirname "$0")/.." && pwd)
cd "$root"
export MSYS_NO_PATHCONV=1

if [[ ! -d upstream/lorenzo/pinky ]]; then
    echo "upstream/ is not fetched: run scripts/fetch-upstream.sh" >&2
    exit 1
fi

# record RECORDER TARGET.JSON
record() {
    out=crates/pinky/tests/data/$2
    tmp=$(mktemp -p oracle/out)
    if [[ -n ${PHP_BIN:-} ]]; then
        "$PHP_BIN" "oracle/recorders/$1" > "$tmp"
    else
        docker compose -f oracle/compose.yaml run --rm -T php "oracle/recorders/$1" > "$tmp"
    fi
    python3 -c 'import json,sys; d=json.load(open(sys.argv[1], encoding="utf-8")); print(sum(map(len, d.values())) if isinstance(d, dict) else len(d), "cases")' "$tmp"
    mv "$tmp" "$out"
    echo "written to $out"
}

mkdir -p oracle/out
if [[ -z ${PHP_BIN:-} ]]; then
    # Build the image first, with its log on stderr, so that the build log
    # does not go into the recorder's JSON output.
    docker compose -f oracle/compose.yaml build php >&2
    record pinky.php pinky.json
fi
record pinky_generated.php pinky_generated.json
