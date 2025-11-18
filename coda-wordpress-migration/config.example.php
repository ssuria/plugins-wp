<?php
/**
 * Archivo de Configuración de Ejemplo para Migración Coda to WordPress
 *
 * Copia este archivo como 'config.php' y completa con tus datos reales
 */

// ============================================================================
// CONFIGURACIÓN DE CODA.IO
// ============================================================================

/**
 * Token de API de Coda
 *
 * Para obtener tu token:
 * 1. Accede a https://coda.io/account
 * 2. Ve a la sección "API Settings"
 * 3. Haz clic en "Generate API token"
 * 4. Copia el token generado
 */
define('CODA_API_TOKEN', 'TU_TOKEN_DE_CODA_AQUI');

/**
 * ID del Documento de Coda
 *
 * Para encontrar el Document ID:
 * 1. Abre tu documento en Coda
 * 2. La URL será algo como: https://coda.io/d/Nombre-Documento_dABCDEFGHI
 * 3. El ID del documento es la parte después de "_d": ABCDEFGHI
 */
define('CODA_DOC_ID', 'TU_DOC_ID_AQUI');

/**
 * ID de la Tabla en Coda
 *
 * Para encontrar el Table ID:
 * 1. En tu documento de Coda, haz clic derecho en la tabla
 * 2. Selecciona "Copy table URL"
 * 3. La URL será algo como: https://coda.io/d/_dDOCID#Table-Name_tABCDEF/r1
 * 4. El ID de la tabla es la parte después de "_t": ABCDEF
 *
 * Alternativamente, puedes usar la API de Coda para listar tablas:
 * GET https://coda.io/apis/v1/docs/{docId}/tables
 */
define('CODA_TABLE_ID', 'TU_TABLE_ID_AQUI');

/**
 * URL base de la API de Coda
 * (normalmente no necesitas cambiar esto)
 */
define('CODA_API_URL', 'https://coda.io/apis/v1');

// ============================================================================
// CONFIGURACIÓN DE COLUMNAS DE CODA
// ============================================================================

/**
 * Nombres de las columnas en tu tabla de Coda
 *
 * IMPORTANTE: Los nombres deben coincidir EXACTAMENTE con los nombres
 * de las columnas en tu tabla de Coda (respetando mayúsculas/minúsculas)
 */

// Columna que contiene el título del post
define('CODA_COLUMN_TITLE', 'Título');

// Columna que contiene el contenido del post
define('CODA_COLUMN_CONTENT', 'Contenido');

// Columna que contiene las etiquetas (separadas por comas)
define('CODA_COLUMN_TAGS', 'Etiquetas');

// ============================================================================
// CONFIGURACIÓN DE WORDPRESS
// ============================================================================

/**
 * Nombre del Custom Post Type que se creará
 */
define('POST_TYPE', 'dato_interno');

/**
 * Nombre de la taxonomía para las etiquetas
 */
define('TAXONOMY_NAME', 'dato_tag');

// ============================================================================
// NOTAS IMPORTANTES
// ============================================================================

/**
 * SEGURIDAD:
 * - NO subas este archivo con tus credenciales reales a repositorios públicos
 * - Mantén tu token de API en secreto
 * - Considera usar variables de entorno para credenciales sensibles
 *
 * FORMATO DE DATOS EN CODA:
 * - El título debe ser texto simple
 * - El contenido puede incluir formato (se convertirá a HTML)
 * - Las etiquetas deben estar separadas por comas (ej: "tag1, tag2, tag3")
 *
 * EJECUCIÓN:
 * - Puedes ejecutar este script desde CLI: php coda-migration.php
 * - O activarlo como plugin y usar la interfaz de WordPress
 * - Se creará un archivo migration.log con el registro de la migración
 */
