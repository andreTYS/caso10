#!/usr/bin/env bash
# Uso: sql/restaurar.sh [escenario] [base]
# Ejemplo: MYSQL="mysql -uroot -p" sql/restaurar.sh base
set -euo pipefail
cd "$(dirname "$0")"
ESCENARIO="${1:-base}"
BASE="${2:-sensores}"
MYSQL="${MYSQL:-mysql -uroot}"
cat 01_esquema.sql 02_procedimiento.sql 03_datos.sql "escenarios/$ESCENARIO.sql" \
  | $MYSQL --default-character-set=utf8mb4 "$BASE"
echo "Base '$BASE' restaurada con el escenario '$ESCENARIO'."
