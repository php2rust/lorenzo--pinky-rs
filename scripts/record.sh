#!/usr/bin/env bash
# Record test vectors from real PHP and lorenzo/pinky (the oracle in
# oracle/, Docker) into the crate's tests/data/.
#
#   scripts/record.sh    crates/pinky/tests/data/pinky.json
#                        (pinky's own tests and the recorder's edge
#                        inputs: loadTemplateString() and transformString(),
#                        each then saveHTML())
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

# Build the image first, with its log on stderr, so that the build log
# does not go into the recorder's JSON output.
docker compose -f oracle/compose.yaml build php >&2
out=crates/pinky/tests/data/pinky.json
mkdir -p oracle/out
tmp=$(mktemp -p oracle/out)
docker compose -f oracle/compose.yaml run --rm -T php oracle/recorders/pinky.php > "$tmp"
python -c 'import json,sys; d=json.load(open(sys.argv[1], encoding="utf-8")); print(len(d["pinky"]), "pinky test documents,", len(d["inputs"]), "inputs")' "$tmp"
mv "$tmp" "$out"
echo "written to $out"
