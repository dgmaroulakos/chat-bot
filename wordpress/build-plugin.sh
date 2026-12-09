#!/bin/sh
set -eu

if [ "$#" -ne 1 ]; then
    echo "Usage: $0 /path/to/ustudies-chatbot.zip" >&2
    exit 2
fi
root=$(CDPATH= cd -- "$(dirname -- "$0")/.." && pwd)
out_dir=$(CDPATH= cd -- "$(dirname -- "$1")" && pwd)
filename=$(basename -- "$1")
stage=$(mktemp -d)
trap 'rm -rf "$stage"' EXIT HUP INT TERM

cp -R "$root/wordpress/ustudies-chatbot" "$stage/"
mkdir "$stage/ustudies-chatbot/assets"
for asset in chat.js topics.js style.css ustudies-logo.svg; do
    cp "$root/public/$asset" "$stage/ustudies-chatbot/assets/"
done
find "$stage/ustudies-chatbot" -type d -exec chmod 755 {} +
find "$stage/ustudies-chatbot" -type f -exec chmod 644 {} +
(cd "$stage" && zip -qr bundle.zip ustudies-chatbot)
mv "$stage/bundle.zip" "$out_dir/$filename"
printf '%s\n' "$out_dir/$filename"
