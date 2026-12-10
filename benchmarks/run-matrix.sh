#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
mkdir -p benchmarks/results
for version in 8.4 8.5 8.6; do
    image="dunglas/frankenphp:1-php${version}-bookworm"
    image_id=$(docker image inspect --format '{{.Id}}' "$image")
    docker image inspect "$image_id" > "benchmarks/results/php${version}-image.json"
    for round in 1 2 3; do
        docker run --rm --entrypoint php --network none --cpuset-cpus=0-3 --cpus=4 \
            --memory=512m --memory-swap=512m --pids-limit=128 \
            --tmpfs /tmp:rw,size=128m --user "$(id -u):$(id -g)" \
            -v "$PWD:/app:ro" -w /app "$image_id" \
            -n -d opcache.enable_cli=0 -d opcache.jit=0 benchmarks/run.php \
            > "benchmarks/results/php${version}-serial-${round}.json"
    done
    docker run --rm --entrypoint php --network none --cpuset-cpus=0-3 --cpus=4 \
        --memory=512m --memory-swap=512m --pids-limit=128 \
        --tmpfs /tmp:rw,size=128m --user "$(id -u):$(id -g)" \
        -v "$PWD:/app:ro" -w /app "$image_id" \
        -n -d opcache.enable_cli=0 -d opcache.jit=0 benchmarks/concurrency.php \
        > "benchmarks/results/php${version}-concurrency.json"
done
