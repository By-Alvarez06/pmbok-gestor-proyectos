#!/usr/bin/env bash
# Prueba de carga corta y reproducible (spec 011, US4). Sin dependencias: curl y xargs.
# Uso: BASE_URL=http://localhost:8000 DURATION=20 CONCURRENCY=4 ./observability/load-test.sh
set -euo pipefail

BASE_URL="${BASE_URL:-http://localhost:8000}"
DURATION="${DURATION:-20}"
CONCURRENCY="${CONCURRENCY:-4}"
PATHS=("/" "/estado" "/health" "/login")

worker() {
  local end=$((SECONDS + DURATION)) ok=0 fail=0 code
  while [ "$SECONDS" -lt "$end" ]; do
    for path in "${PATHS[@]}"; do
      code=$(curl -s -o /dev/null -w '%{http_code}' --max-time 10 "${BASE_URL}${path}" || echo 000)
      if [ "$code" -ge 200 ] && [ "$code" -lt 400 ]; then ok=$((ok + 1)); else fail=$((fail + 1)); fi
    done
  done
  echo "$ok $fail"
}

echo "Prueba de carga: ${CONCURRENCY} hilos durante ${DURATION} s contra ${BASE_URL}"
export -f worker
export BASE_URL DURATION
export PATHS_JOINED="${PATHS[*]}"

results=$(seq "$CONCURRENCY" | xargs -P "$CONCURRENCY" -I{} bash -c 'PATHS=($PATHS_JOINED); worker')

total_ok=0
total_fail=0
while read -r ok fail; do
  total_ok=$((total_ok + ok))
  total_fail=$((total_fail + fail))
done <<< "$results"

echo "Peticiones correctas: ${total_ok}"
echo "Peticiones fallidas: ${total_fail}"
[ "$total_ok" -gt 0 ]
