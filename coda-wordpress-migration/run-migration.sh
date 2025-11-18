#!/bin/bash

###############################################################################
# Script para ejecutar la migración de Coda a WordPress
#
# Este script puede ser usado manualmente o programado con cron
#
# Uso manual:
#   bash run-migration.sh
#
# Uso con cron (ejecutar diariamente a las 2 AM):
#   0 2 * * * /ruta/completa/a/run-migration.sh
#
###############################################################################

# Configuración
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PHP_SCRIPT="$SCRIPT_DIR/coda-migration.php"
LOG_DIR="$SCRIPT_DIR/logs"
LOG_FILE="$LOG_DIR/cron-$(date +%Y%m%d-%H%M%S).log"

# Colores para output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# Función para logging
log() {
    echo -e "$1" | tee -a "$LOG_FILE"
}

# Crear directorio de logs si no existe
mkdir -p "$LOG_DIR"

# Inicio
log "${GREEN}========================================${NC}"
log "${GREEN}Iniciando migración de Coda a WordPress${NC}"
log "${GREEN}========================================${NC}"
log "Fecha: $(date '+%Y-%m-%d %H:%M:%S')"
log "Script: $PHP_SCRIPT"
log ""

# Verificar que existe el script PHP
if [ ! -f "$PHP_SCRIPT" ]; then
    log "${RED}✗ Error: No se encuentra el script PHP en $PHP_SCRIPT${NC}"
    exit 1
fi

# Verificar que PHP está instalado
if ! command -v php &> /dev/null; then
    log "${RED}✗ Error: PHP no está instalado o no está en el PATH${NC}"
    exit 1
fi

# Verificar versión de PHP
PHP_VERSION=$(php -r 'echo PHP_VERSION;')
log "Versión de PHP: $PHP_VERSION"
log ""

# Ejecutar el script de migración
log "${YELLOW}Ejecutando migración...${NC}"
log "----------------------------------------"

# Ejecutar y capturar el código de salida
php "$PHP_SCRIPT" 2>&1 | tee -a "$LOG_FILE"
EXIT_CODE=${PIPESTATUS[0]}

log "----------------------------------------"
log ""

# Verificar resultado
if [ $EXIT_CODE -eq 0 ]; then
    log "${GREEN}✓ Migración completada exitosamente${NC}"
    log "Código de salida: $EXIT_CODE"
else
    log "${RED}✗ Migración completada con errores${NC}"
    log "Código de salida: $EXIT_CODE"
fi

log ""
log "Log guardado en: $LOG_FILE"
log "${GREEN}========================================${NC}"

# Limpiar logs antiguos (mantener solo los últimos 30 días)
find "$LOG_DIR" -name "cron-*.log" -type f -mtime +30 -delete 2>/dev/null

# Salir con el mismo código que el script PHP
exit $EXIT_CODE
