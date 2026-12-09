#!/bin/sh
set -eu

if [ "$#" -ne 1 ]; then
    echo "Usage: $0 /path/to/site-chatbot.zip" >&2
    exit 2
fi
root=$(CDPATH= cd -- "$(dirname -- "$0")/.." && pwd)
out_dir=$(CDPATH= cd -- "$(dirname -- "$1")" && pwd)
filename=$(basename -- "$1")
stage=$(mktemp -d)
trap 'rm -rf "$stage"' EXIT HUP INT TERM

cp -R "$root/wordpress/site-chatbot" "$stage/"
mkdir "$stage/site-chatbot/assets"
for asset in style.css; do
    cp "$root/public/$asset" "$stage/site-chatbot/assets/"
done
find "$stage/site-chatbot" -type d -exec chmod 755 {} +
find "$stage/site-chatbot" -type f -exec chmod 644 {} +
(cd "$stage" && zip -qr bundle.zip site-chatbot)
mv "$stage/bundle.zip" "$out_dir/$filename"
printf '%s\n' "$out_dir/$filename"
