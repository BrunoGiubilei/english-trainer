#!/usr/bin/env bash
# English Trainer - start/stop/status dos serviços locais
#
#   ./scripts/english-trainer.sh start    # sobe speech (8710), backend (8080) e frontend (4200)
#   ./scripts/english-trainer.sh stop     # para tudo
#   ./scripts/english-trainer.sh status   # mostra o que está rodando
#   ./scripts/english-trainer.sh restart
#
# Logs em .run/*.log

set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
RUN_DIR="$ROOT/.run"
mkdir -p "$RUN_DIR"

# Usa ferramentas locais se existirem (instalação sem root em ~/.local)
for tool_dir in "$HOME/.local/php" "$HOME/.local/bin" "$HOME/.local/node/bin"; do
  if [ -d "$tool_dir" ]; then
    PATH="$tool_dir:$PATH"
  fi
done
export PATH

SPEECH_PORT=8710
BACKEND_PORT=8080
FRONTEND_PORT=4200

alive() {
  [[ -f "$1" ]] && kill -0 "$(cat "$1")" 2>/dev/null
}

start_one() {
  local name=$1 port=$2 dir=$3; shift 3
  local pidfile="$RUN_DIR/$name.pid"
  if alive "$pidfile"; then
    echo "$name já está rodando (pid $(cat "$pidfile"))"
    return
  fi
  # set -m: cada serviço vira líder do próprio grupo de processos,
  # assim "kill -- -PID" derruba também os filhos (npm/php/uvicorn).
  pushd "$dir" >/dev/null
  set -m
  nohup "$@" >"$RUN_DIR/$name.log" 2>&1 &
  echo $! >"$pidfile"
  set +m
  popd >/dev/null
  echo "$name iniciado na porta $port (log: .run/$name.log)"
}

start() {
  start_one speech "$SPEECH_PORT" "$ROOT/speech" .venv/bin/uvicorn app:app --host 127.0.0.1 --port "$SPEECH_PORT"
  start_one backend "$BACKEND_PORT" "$ROOT/backend" php artisan serve --host 127.0.0.1 --port "$BACKEND_PORT"
  start_one frontend "$FRONTEND_PORT" "$ROOT/frontend" npx ng serve --port "$FRONTEND_PORT"
}

stop_one() {
  local name=$1 pattern=$2
  local pidfile="$RUN_DIR/$name.pid"
  if alive "$pidfile"; then
    local pid
    pid=$(cat "$pidfile")
    kill -- "-$pid" 2>/dev/null || kill "$pid" 2>/dev/null || true
    echo "$name parado"
  else
    echo "$name não está rodando"
  fi
  # garante que filhos órfãos (npx/uvicorn/php) também morram
  pkill -f "$pattern" 2>/dev/null || true
  rm -f "$pidfile"
}

stop() {
  stop_one frontend 'ng serve'
  stop_one backend 'artisan serve'
  stop_one speech 'uvicorn app:app'
}

status_one() {
  local name=$1
  if alive "$RUN_DIR/$name.pid"; then
    echo "$name: rodando (pid $(cat "$RUN_DIR/$name.pid"))"
  else
    echo "$name: parado"
  fi
}

status() {
  status_one speech
  status_one backend
  status_one frontend
}

case "${1:-}" in
  start) start ;;
  stop) stop ;;
  restart) stop; start ;;
  status) status ;;
  *)
    echo "uso: $0 {start|stop|restart|status}"
    exit 1
    ;;
esac
