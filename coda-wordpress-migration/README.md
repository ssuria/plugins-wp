# Migración de Coda.io a WordPress

Plugin/Script PHP para migrar datos desde tablas de Coda.io a WordPress como Custom Post Type.

## 📋 Características

- ✅ Conexión con la API de Coda.io
- ✅ Extracción de datos de tablas específicas
- ✅ Creación de Custom Post Type 'Datos Internos'
- ✅ Importación de título, contenido y etiquetas
- ✅ Prevención de duplicados
- ✅ Manejo robusto de errores
- ✅ Sistema de logging detallado
- ✅ Sanitización de datos
- ✅ Ejecución desde CLI o interfaz de WordPress
- ✅ Compatible con cron jobs

## 🔧 Requisitos

- WordPress 5.0 o superior
- PHP 7.4 o superior
- Cuenta en Coda.io con acceso a la API
- Permisos de lectura en el documento y tabla de Coda

## 📦 Instalación

### Opción 1: Como Plugin de WordPress

1. Descarga o clona este repositorio
2. Copia la carpeta `coda-wordpress-migration` a `/wp-content/plugins/`
3. Activa el plugin desde el panel de administración de WordPress
4. Configura las credenciales (ver sección de Configuración)

### Opción 2: Script Standalone

1. Descarga el archivo `coda-migration.php`
2. Colócalo en un directorio accesible desde tu instalación de WordPress
3. Edita el archivo y configura las credenciales
4. Ejecuta desde línea de comandos (ver sección de Uso)

## ⚙️ Configuración

### 1. Obtener Token de API de Coda

1. Accede a [https://coda.io/account](https://coda.io/account)
2. Ve a la sección **API Settings**
3. Haz clic en **Generate API token**
4. Copia el token generado (guárdalo en un lugar seguro)

### 2. Obtener Document ID

1. Abre tu documento en Coda
2. La URL será similar a: `https://coda.io/d/Nombre-Documento_dABCDEFGHI`
3. El Document ID es la parte después de `_d`: **ABCDEFGHI**

### 3. Obtener Table ID

**Método 1: Desde la interfaz de Coda**
1. Haz clic derecho en la tabla
2. Selecciona "Copy table URL"
3. La URL será similar a: `https://coda.io/d/_dDOCID#Table-Name_tABCDEF/r1`
4. El Table ID es la parte después de `_t`: **ABCDEF**

**Método 2: Usando la API**
```bash
curl -H "Authorization: Bearer TU_TOKEN" \
  https://coda.io/apis/v1/docs/TU_DOC_ID/tables
```

### 4. Configurar el Script

Edita el archivo `coda-migration.php` y modifica las siguientes constantes:

```php
// Credenciales de Coda
define('CODA_API_TOKEN', 'tu-token-de-coda');
define('CODA_DOC_ID', 'tu-doc-id');
define('CODA_TABLE_ID', 'tu-table-id');

// Nombres de columnas (deben coincidir con tu tabla de Coda)
define('CODA_COLUMN_TITLE', 'Título');
define('CODA_COLUMN_CONTENT', 'Contenido');
define('CODA_COLUMN_TAGS', 'Etiquetas');
```

### 5. Estructura de la Tabla en Coda

Tu tabla en Coda debe tener al menos estas columnas:

| Columna | Tipo | Descripción | Obligatorio |
|---------|------|-------------|-------------|
| Título | Texto | Título del post | Sí |
| Contenido | Texto largo | Contenido del post | No |
| Etiquetas | Texto | Tags separados por comas | No |

**Ejemplo:**

| Título | Contenido | Etiquetas |
|--------|-----------|-----------|
| Mi primer dato | Este es el contenido detallado... | importante, urgente, revisar |
| Segundo dato | Más contenido aquí... | archivo, documentación |

## 🚀 Uso

### Opción 1: Desde Línea de Comandos (CLI)

```bash
# Navega al directorio del plugin
cd /ruta/a/wordpress/wp-content/plugins/coda-wordpress-migration

# Ejecuta el script
php coda-migration.php
```

**Salida esperada:**
```
========================================
INICIANDO MIGRACIÓN DE CODA A WORDPRESS
========================================
Fecha: 2025-11-18 10:30:00

Custom Post Type "dato_interno" registrado correctamente
Taxonomía "dato_tag" registrada correctamente
Conectando con Coda.io API...
✓ Datos obtenidos correctamente: 10 filas encontradas

Procesando 10 filas...

--- Procesando fila 1/10 ---
✓ Post 'Mi primer dato' creado correctamente (ID: 123)

--- Procesando fila 2/10 ---
✓ Post 'Segundo dato' creado correctamente (ID: 124)

...

========================================
RESUMEN DE MIGRACIÓN
========================================
Posts creados:      8
Posts actualizados: 2
Filas omitidas:     0
Errores:            0
========================================
✓ Migración completada exitosamente
```

### Opción 2: Desde el Panel de WordPress

1. Ve a **Herramientas → Migración Coda** en el menú de administración
2. Revisa la configuración
3. Haz clic en **Ejecutar Migración Ahora**
4. Observa el progreso en pantalla

### Opción 3: Programar con Cron

Para ejecutar la migración automáticamente cada día:

```bash
# Edita el crontab
crontab -e

# Agrega esta línea (ejecutar todos los días a las 2 AM)
0 2 * * * cd /ruta/a/wordpress/wp-content/plugins/coda-wordpress-migration && php coda-migration.php >> /var/log/coda-migration.log 2>&1
```

## 📊 Custom Post Type Creado

El script crea un Custom Post Type llamado **Datos Internos** con estas características:

- **Nombre interno:** `dato_interno`
- **Slug:** `datos-internos`
- **Soporta:** Título, editor, campos personalizados
- **Taxonomía:** `dato_tag` (etiquetas personalizadas)
- **Visible en:** Admin de WordPress
- **API REST:** Habilitada

### Acceder a los datos

**En el panel de WordPress:**
- Ve a **Datos Internos** en el menú lateral

**Por código:**
```php
// Obtener todos los datos internos
$args = array(
    'post_type' => 'dato_interno',
    'posts_per_page' => -1
);
$datos = get_posts($args);

// Obtener posts por etiqueta
$args = array(
    'post_type' => 'dato_interno',
    'tax_query' => array(
        array(
            'taxonomy' => 'dato_tag',
            'field' => 'slug',
            'terms' => 'importante'
        )
    )
);
$datos_importantes = get_posts($args);
```

**Via API REST:**
```
GET https://tu-sitio.com/wp-json/wp/v2/dato_interno
```

## 📝 Logging

El script genera un archivo de log en:
```
/wp-content/plugins/coda-wordpress-migration/migration.log
```

Cada ejecución registra:
- Fecha y hora
- Filas procesadas
- Posts creados/actualizados
- Errores encontrados
- Resumen final

## 🔍 Prevención de Duplicados

El script verifica automáticamente si ya existe un post con el mismo título antes de crear uno nuevo:

- ✅ **Si existe:** Actualiza el contenido y las etiquetas
- ✅ **Si no existe:** Crea un nuevo post

Esto permite ejecutar el script múltiples veces sin crear duplicados.

## ⚠️ Manejo de Errores

El script incluye manejo robusto de errores:

- **Error de conexión API:** Se registra y se detiene la ejecución
- **Fila sin título:** Se omite y se continúa con la siguiente
- **Error al crear post:** Se registra y se continúa con la siguiente
- **Error de red:** Timeout de 30 segundos

Todos los errores se registran en el archivo de log.

## 🔒 Seguridad

### Recomendaciones:

1. **No subas el archivo con credenciales reales a repositorios públicos**
2. Usa el archivo `config.example.php` como plantilla
3. Agrega `config.php` al `.gitignore`
4. Limita los permisos del archivo:
   ```bash
   chmod 600 coda-migration.php
   ```
5. Considera usar variables de entorno para credenciales sensibles

### Sanitización de datos:

El script sanitiza automáticamente:
- ✅ Títulos con `sanitize_text_field()`
- ✅ Contenido con `wp_kses_post()` (permite HTML seguro)
- ✅ Etiquetas con `sanitize_text_field()`

## 🐛 Solución de Problemas

### Error: "Este script debe ejecutarse en el contexto de WordPress"

**Solución:** Asegúrate de que:
- El archivo está en la carpeta de plugins de WordPress
- La ruta a `wp-load.php` es correcta
- Tienes permisos de lectura en los archivos de WordPress

### Error: "Error en la petición HTTP: cURL error..."

**Solución:**
- Verifica tu conexión a internet
- Comprueba que el token de API es válido
- Revisa que los IDs de documento y tabla son correctos

### Error: "Respuesta de API no contiene el campo 'items'"

**Solución:**
- Verifica que el Table ID es correcto
- Comprueba que tienes permisos de lectura en la tabla
- Revisa que la tabla contiene datos

### Los posts se crean pero sin contenido

**Solución:**
- Verifica que los nombres de columnas coinciden exactamente con los de Coda
- Revisa que las columnas están en mayúsculas/minúsculas correctas
- Comprueba el archivo de log para ver qué datos se están extrayendo

## 📚 Documentación de APIs

- [Coda API Documentation](https://coda.io/developers/apis/v1)
- [WordPress Post Functions](https://developer.wordpress.org/reference/functions/wp_insert_post/)
- [WordPress Custom Post Types](https://developer.wordpress.org/plugins/post-types/)

## 🤝 Contribuir

Si encuentras un bug o tienes una sugerencia:

1. Abre un issue en el repositorio
2. Describe el problema o mejora
3. Si es posible, proporciona un pull request

## 📄 Licencia

GPL v2 or later

## ✨ Créditos

Desarrollado para migrar datos desde Coda.io a WordPress de manera eficiente y segura.

---

**¿Necesitas ayuda?** Abre un issue en el repositorio con:
- Descripción del problema
- Logs relevantes
- Versión de PHP y WordPress
