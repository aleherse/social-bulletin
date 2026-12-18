# Spec Kit's `specify` CLI, pinned so every checkout installs the same preset (`make speckit`)
# and upgrades happen by bumping SPECKIT_VERSION (scripts/speckit-upgrade).
FROM python:3.12-slim

RUN apt-get update \
    && apt-get install -y --no-install-recommends git \
    && rm -rf /var/lib/apt/lists/*

ARG SPECKIT_VERSION=v1.5.1
RUN pip install --no-cache-dir "specify-cli @ git+https://github.com/github/spec-kit.git@${SPECKIT_VERSION}"

ENTRYPOINT ["specify"]
