# Pré-voo SÓ LEITURA do modo sombra. Não grava, não cria pasta, não abre config.php e não mostra o crontab.
#   ssh SERVIDOR "RAIZ_APP=<raiz do app> VENV=<venv> bash -s" < sombra/preflight.sh
# Rode antes e depois do piloto e compare: as linhas "retrato" têm de sair iguais.
: "${RAIZ_APP:?}" "${VENV:?}"
DESTINO=${DESTINO:-$HOME/lupalegal-sombra}
echo "python: $("$VENV/bin/python" -V 2>&1); gancho de isolamento: $("$VENV/bin/python" -B -c 'import sys; print(hasattr(sys, "addaudithook"))')"
echo "pymupdf: $("$VENV/bin/python" -B -c 'import fitz; print(fitz.VersionBind)' 2>&1 | tail -1)"
echo "limite de CPU por processo: $(ulimit -t) s; disco livre: $(df -Ph "$HOME" | awk 'NR==2 {print $4}')"
echo "destino: $([ -e "$DESTINO" ] && echo 'JÁ EXISTE, olhar antes' || echo livre)"
echo "leitor de cláusulas instalado no app: $(find "$RAIZ_APP" -name 'clausulas*.py' -not -path '*/venv/*' 2>/dev/null | wc -l) arquivo(s)"
echo "referência à sombra no app: $(grep -rlE 'LUPALEGAL_SOMBRA|referencia_clausulas' "$RAIZ_APP" --include=*.php --include=*.py --include=*.sh 2>/dev/null | wc -l) arquivo(s)"
echo "referência à sombra no cron: $(crontab -l 2>/dev/null | grep -ci sombra)"
echo "retrato cron: $(crontab -l 2>/dev/null | sha256sum | cut -c1-16)"
for d in app public tools backend; do
  [ -d "$RAIZ_APP/$d" ] && echo "retrato $d: $(cd "$RAIZ_APP/$d" && find . -type f \( -name '*.php' -o -name '*.py' -o -name '*.sh' -o -name '*.sql' -o -name '*.js' \) -not -path '*/__pycache__/*' -print0 | sort -z | xargs -0 sha256sum | sha256sum | cut -c1-16)"
done
