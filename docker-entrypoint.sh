#!/bin/bash
set -e

# Verifica che la directory APP_DIR sia definita
if [ -n "$APP_DIR" ] && [ -n "$P1_DIR" ] && [ -n "$P2_DIR" ]; then
    BASE_DIR="/var/www/html/aula/$APP_DIR"
    echo "Creazione delle directory di progetto:"
    echo "    $BASE_DIR/$P1_DIR"
    mkdir -p "$BASE_DIR"/"$P1_DIR"
    echo "    $BASE_DIR/$P2_DIR"
    mkdir -p "$BASE_DIR"/"$P2_DIR"
    chown -R www-data:www-data "$BASE_DIR"
else
    echo "Variabili APP_DIR o P1_DIR o P2_DIR non definite. Salto creazione directory."
fi

# Imposta variabili di ambiente per il DB (da settare in .env) per impostare i valori nel file test.php

INDEX_FILE="$BASE_DIR/index.php"

if [ -f "$INDEX_FILE" ]; then
    echo "File index.php trovato. Sostituzione degli href nei progetti in itinere."
    # Sostituzione per Progetto 1
    sed -i 's|<a href="[^"]*">Progetto 1</a>|<a href="/'$APP_DIR'/'$P1_DIR'">Progetto 1</a>|' "$INDEX_FILE"
    # Sostituzione per Progetto 2
    sed -i 's|<a href="[^"]*">Progetto 2</a>|<a href="/'$APP_DIR'/'$P2_DIR'">Progetto 2</a>|' "$INDEX_FILE"
else
    echo "File index.php non trovato. Salto la sostituzione degli href."
fi


# Passa il controllo al comando principale
exec "$@"