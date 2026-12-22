#!/usr/bin/env bash
# Tests the agent and rebuilds bin/judoscale-agent in Docker.
set -euo pipefail
cd "$(dirname "$0")"
docker run --rm -u "$(id -u):$(id -g)" -e HOME=/tmp -e CGO_ENABLED=0 -e GOARCH=amd64 \
    -v "$PWD:/src" -w /src/agent golang:1.27.5-alpine \
    sh -c 'test -z "$(gofmt -l .)" && go vet ./... && go test ./... && go build -trimpath -buildvcs=false -ldflags="-s -w" -o ../bin/judoscale-agent .'
