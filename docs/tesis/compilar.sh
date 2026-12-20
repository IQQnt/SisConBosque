#!/usr/bin/env bash
# =====================================================================
#  compilar.sh
#  Compila el documento y deja:
#    - el PDF final en   Doc/proyecto.pdf
#    - los auxiliares en Doc/logs/
# =====================================================================
set -euo pipefail

TESIS_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
DOC_DIR="$(cd "$TESIS_DIR/.." && pwd)"
LOG_DIR="$DOC_DIR/logs"

mkdir -p "$LOG_DIR"
cd "$TESIS_DIR"

if command -v latexmk >/dev/null 2>&1; then
  latexmk -pdf -interaction=nonstopmode -halt-on-error \
          -outdir="$LOG_DIR" main.tex
else
  for _ in 1 2 3; do
    pdflatex -interaction=nonstopmode -halt-on-error \
             -output-directory="$LOG_DIR" main.tex
  done
fi

cp "$LOG_DIR/main.pdf" "$DOC_DIR/proyecto.pdf"

echo "PDF generado: $DOC_DIR/proyecto.pdf"
echo "Auxiliares:   $LOG_DIR/"
