#!/usr/bin/env bash
# Builds dist/chatbot.zip with only the files needed in production.
set -euo pipefail
cd "$(dirname "$0")"
rm -rf dist && mkdir -p dist/chatbot
rsync -a --exclude-from=- ./ dist/chatbot/ <<'LIST'
.git
.gitignore
node_modules
dist
ts
tsconfig.json
package.json
package-lock.json
package.sh
.DS_Store
LIST
(cd dist && zip -qr chatbot.zip chatbot)
echo "Created dist/chatbot.zip"
