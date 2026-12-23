#!/usr/bin/env bash
# Baixa uma voz do Piper para speech/voices/.
#
# Uso: ./download-voice.sh [en_US-mike-medium]
#
# Aviso de licença: cada voz tem a sua própria licença (veja o MODEL_CARD no
# Hugging Face). A voz padrão en_US-mike-medium tem cadeia CC0 (base rdh).
# Não versione os arquivos .onnx.

set -euo pipefail

VOICE="${1:-${PIPER_VOICE:-en_US-mike-medium}}"

LOCALE="${VOICE%%-*}"     # en_US
REST="${VOICE#*-}"        # mike-medium
SPEAKER="${REST%-*}"      # mike
QUALITY="${REST##*-}"     # medium
LANG="${LOCALE%%_*}"      # en

DEST="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)/voices"
mkdir -p "$DEST"

BASE="https://huggingface.co/rhasspy/piper-voices/resolve/main/$LANG/$LOCALE/$SPEAKER/$QUALITY/$VOICE"

for EXT in onnx onnx.json; do
  echo "baixando $VOICE.$EXT"
  curl -fL --progress-bar -o "$DEST/$VOICE.$EXT" "$BASE.$EXT"
done

echo "voz pronta em $DEST/$VOICE.onnx"
