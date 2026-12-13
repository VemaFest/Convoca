#!/usr/bin/env bash
# =============================================================================
# Arnés de rupturas deliberadas (CLAUDE.md §5, docs/plan-commits.md §6)
# =============================================================================
# Una prueba que nunca ha fallado no demuestra nada. Este arnés rompe a propósito lo que una prueba
# dice cubrir (cambia una línea de código de producción), corre la suite, restaura el archivo y
# dice si alguna prueba cayó.
#
# USO (desde la raíz del proyecto; el script de mutaciones hace `source` de este archivo):
#
#   source tests/mutaciones/mutlib.sh
#   mut_iniciar tests/Feature/Eventos            # las pruebas de la entidad que se toca (lo normal)
#   mut_iniciar --completa                       # la suite completa desde el principio
#   mut_f "nombre" ruta/archivo.php "texto viejo" "texto nuevo"
#   mut_multi "nombre" a.php "viejo1" "nuevo1" b.php "viejo2" "nuevo2"   # varias a la vez
#
# EL VEREDICTO Y CONTRA QUÉ SE MIDIÓ
#   Cada línea de salida dice CAE o SOBREVIVE y, siempre, contra qué conjunto de pruebas se midió.
#   - Se recorta a las pruebas de la entidad: un CAE así ya vale. Sólo contra la suite completa
#     «SOBREVIVE» quiere decir «ninguna prueba del proyecto la atrapa» y habilita hablar de equivalente,
#     así que lo que sobrevive a la recortada se repite SOLO contra la completa, sin pedirlo. La prueba
#     que la atrapa puede vivir en otra carpeta: ya pasó (tipos-evento, id_organizacion asignable).
#   Un veredicto «equivalente» en un reporte se escribe sólo con un SOBREVIVE de suite completa.
#
# GARANTÍAS (por qué es seguro correrlo sobre el árbol de trabajo)
#   1. LOCK: `mkdir` atómico en $TMPDIR/convoca-mutaciones.lock. Si otra corrida está viva, ésta se
#      niega (exit 9). Dos corridas a la vez comparten `convoca_test` y se pisan los archivos.
#   2. RESPALDO POR CORRIDA: un `mktemp -d` propio, nunca una ruta fija. Un respaldo compartido entre
#      dos corridas restaura un archivo con el contenido de otro (pasó el 12 dic 2026: policy y
#      controlador de tipos-evento quedaron cambiados).
#   3. RESTAURACIÓN GARANTIZADA: `trap` en EXIT/INT/TERM devuelve cada archivo a su original aunque
#      la corrida muera. La suite corre en segundo plano con `wait` para que el trap dispare de
#      inmediato (bash lo difiere mientras espera un hijo en primer plano).
#   4. RECUPERACIÓN TRAS `kill -9`: el lock guarda archivo|respaldo de la mutación en curso. Si la
#      siguiente corrida encuentra un lock cuyo pid ya no existe, restaura esos archivos antes de seguir.
#   5. COMPROBACIÓN DE HASH: se compara el sha256 de cada archivo antes y después de cada mutación.
#      Si no son idénticos, aborta (exit 8): nunca se sigue con un archivo cambiado.
#
# CUIDADOS
#   - Una mutación a la vez y sin tocar el repositorio mientras corre: muta archivos reales.
#   - No correrlo a la vez que otra suite (`convoca_test` es una sola base).
#   - El «texto viejo» debe ser único en el archivo; si no, el arnés avisa «ANCLA» y no corre nada.
#   - Este directorio no es una testsuite: phpunit.xml sólo lee tests/Unit y tests/Feature.
# =============================================================================

MUT_LOCK="${TMPDIR:-/tmp}/convoca-mutaciones.lock"

# mut_iniciar rutas de pruebas separadas por espacio | --completa
mut_iniciar() {
  if [ $# -eq 0 ]; then
    echo "ABORTO: decí qué pruebas (p. ej. tests/Feature/Eventos) o --completa." >&2
    exit 2
  fi
  MUT_PRUEBAS="$*"
  [ "$1" = "--completa" ] && MUT_PRUEBAS=""
  if ! mkdir "$MUT_LOCK" 2>/dev/null; then
    local pid; pid=$(cat "$MUT_LOCK/pid" 2>/dev/null)
    if [ -n "$pid" ] && kill -0 "$pid" 2>/dev/null; then
      echo "ABORTO: ya hay una corrida de mutaciones viva (pid $pid). No se corren dos a la vez." >&2
      exit 9
    fi
    echo "AVISO: lock huérfano (pid ${pid:-?} ya no existe); se toma." >&2
    # La corrida muerta pudo dejar archivos mutados: se restauran desde su respaldo antes de seguir.
    while IFS='|' read -r f b; do
      if [ -n "$b" ] && [ -f "$b" ]; then cp "$b" "$f" && echo "AVISO: restaurado $f desde el respaldo de la corrida muerta." >&2; rm -rf "$(dirname "$b")"; fi
    done < "$MUT_LOCK/estado" 2>/dev/null
    rm -rf "$MUT_LOCK" && mkdir "$MUT_LOCK" || { echo "ABORTO: no se pudo tomar el lock" >&2; exit 9; }
  fi
  echo $$ > "$MUT_LOCK/pid"
  : > "$MUT_LOCK/estado"
  MUT_BAK=$(mktemp -d "${TMPDIR:-/tmp}/convoca-mut.XXXXXX")
  MUT_HIJO=""
  trap mut_limpiar EXIT
  trap 'exit 130' INT TERM
  if [ -z "$MUT_PRUEBAS" ]; then
    echo "== Arnés de mutaciones: se mide contra la SUITE COMPLETA ==" >&2
  else
    echo "== Suite recortada a «$MUT_PRUEBAS». Lo que sobreviva se repite contra la completa. ==" >&2
  fi
}

# Restaura todo lo que esté mutado y suelta el lock. Corre siempre al salir.
mut_limpiar() {
  [ -n "$MUT_HIJO" ] && kill "$MUT_HIJO" 2>/dev/null
  if [ -f "$MUT_LOCK/estado" ]; then
    while IFS='|' read -r f b; do
      if [ -n "$b" ] && [ -f "$b" ]; then cp "$b" "$f"; fi
    done < "$MUT_LOCK/estado"
  fi
  rm -rf "$MUT_BAK" "$MUT_LOCK"
}

# mut_f "nombre" archivo viejo nuevo
mut_f() { mut_multi "$1" "$2" "$3" "$4"; }

# mut_multi "nombre" archivo1 viejo1 nuevo1 [archivo2 viejo2 nuevo2 ...]
mut_multi() {
  local nombre="$1"; shift
  local -a archivos=() hashes=()
  local i=0
  : > "$MUT_LOCK/estado"
  while [ $# -ge 3 ]; do
    local f="$1" o="$2" n="$3"; shift 3
    hashes[$i]=$(sha256sum "$f" | cut -d' ' -f1); archivos[$i]="$f"
    cp "$f" "$MUT_BAK/orig_$i"
    # Ruta absoluta: la recuperación tras un kill -9 puede arrancar desde otro directorio.
    printf '%s|%s\n' "$(cd "$(dirname "$f")" && pwd)/$(basename "$f")" "$MUT_BAK/orig_$i" >> "$MUT_LOCK/estado"
    if ! OLD="$o" NEW="$n" F="$f" python - <<'PY'
import os
f = os.environ['F']
s = open(f, encoding='utf-8', newline='').read()
o = os.environ['OLD']
if s.count(o) != 1:
    print("ANCLA NO ÚNICA:", s.count(o))
    raise SystemExit(3)
open(f, 'w', encoding='utf-8', newline='').write(s.replace(o, os.environ['NEW']))
PY
    then
      for j in $(seq 0 $i); do cp "$MUT_BAK/orig_$j" "${archivos[$j]}"; done
      : > "$MUT_LOCK/estado"
      echo "[$nombre] ERROR de ANCLA en $f (nada se corrió)"; return
    fi
    i=$((i+1))
  done

  # En segundo plano y con wait: así el trap corre en el acto si la corrida recibe INT/TERM.
  # shellcheck disable=SC2086
  php artisan test --compact $MUT_PRUEBAS > "$MUT_BAK/salida" 2>&1 &
  MUT_HIJO=$!; wait "$MUT_HIJO"; MUT_HIJO=""
  local salida; salida=$(cat "$MUT_BAK/salida")

  # Sobrevivir a la suite recortada no dice nada: se repite contra la completa, con la mutación puesta.
  local medido="$MUT_PRUEBAS" t p
  t=$(echo "$salida" | grep -o '"tests":[0-9]*' | head -1 | cut -d: -f2)
  p=$(echo "$salida" | grep -o '"passed":[0-9]*' | head -1 | cut -d: -f2)
  if [ -n "$medido" ] && [ -n "$t" ] && [ "$t" = "$p" ]; then
    php artisan test --compact > "$MUT_BAK/salida" 2>&1 &
    MUT_HIJO=$!; wait "$MUT_HIJO"; MUT_HIJO=""
    salida=$(cat "$MUT_BAK/salida")
    medido=""
  fi

  for j in $(seq 0 $((i-1))); do
    cp "$MUT_BAK/orig_$j" "${archivos[$j]}"
    if [ "$(sha256sum "${archivos[$j]}" | cut -d' ' -f1)" != "${hashes[$j]}" ]; then
      echo "ABORTO: ${archivos[$j]} no quedó idéntico tras '$nombre'" >&2; exit 8
    fi
  done
  : > "$MUT_LOCK/estado"

  local total pasaron
  total=$(echo "$salida" | grep -o '"tests":[0-9]*' | head -1 | cut -d: -f2)
  pasaron=$(echo "$salida" | grep -o '"passed":[0-9]*' | head -1 | cut -d: -f2)
  local conjunto="suite completa"; [ -n "$medido" ] && conjunto="suite RECORTADA a «$medido»"
  if [ -z "$total" ] || [ -z "$pasaron" ]; then
    echo "[$nombre] SIN VEREDICTO (la corrida no devolvió conteo; ¿error de sintaxis en la mutación?) :: contra: $conjunto"; return
  fi
  if [ "$total" = "$pasaron" ]; then
    echo "[$nombre] SOBREVIVE :: $pasaron/$total pasan :: contra: $conjunto :: ninguna prueba del proyecto la atrapa"
  else
    local caidas; caidas=$(echo "$salida" | grep -o '"test":"[^"]*' | sed 's/.*__pest_evaluable__//' | cut -c1-70 | head -2 | tr '\n' '|')
    echo "[$nombre] CAE :: $pasaron/$total pasan :: contra: $conjunto :: $caidas"
  fi
}
