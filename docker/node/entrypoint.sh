#!/bin/sh
set -e

# Node trusts the mkcert root CA through NODE_EXTRA_CA_CERTS; Chromium only
# through the user's NSS store. Both need the CA nginx generates at runtime,
# so a run before nginx has started (CI installs dependencies first) trusts
# neither, instead of Node warning that the file is missing.
if [ -f /certs/rootCA.pem ]; then
    export NODE_EXTRA_CA_CERTS=/certs/rootCA.pem
    mkdir -p "$HOME/.pki/nssdb"
    certutil -d "sql:$HOME/.pki/nssdb" -N --empty-password 2>/dev/null || true
    certutil -d "sql:$HOME/.pki/nssdb" -A -t "C,," -n mkcert-root-ca -i /certs/rootCA.pem
fi

exec "$@"
