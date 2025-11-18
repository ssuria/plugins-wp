# Guía de Inicio Rápido

## ⚡ Configuración en 5 Minutos

### 1. Obtén tus credenciales de Coda

```bash
# Token API: https://coda.io/account → API Settings → Generate API token
# Document ID: De la URL https://coda.io/d/Nombre_dABCDEFGHI → toma "ABCDEFGHI"
# Table ID: Clic derecho en tabla → Copy table URL → toma la parte después de "_t"
```

### 2. Configura el script

Edita `coda-migration.php` líneas 24-26:

```php
define('CODA_API_TOKEN', 'tu-token-aquí');
define('CODA_DOC_ID', 'tu-doc-id');
define('CODA_TABLE_ID', 'tu-table-id');
```

### 3. Ajusta nombres de columnas (líneas 29-31)

```php
define('CODA_COLUMN_TITLE', 'Título');      // Nombre exacto de tu columna
define('CODA_COLUMN_CONTENT', 'Contenido'); // Nombre exacto de tu columna
define('CODA_COLUMN_TAGS', 'Etiquetas');    // Nombre exacto de tu columna
```

### 4. Ejecuta la migración

**Opción A: Línea de comandos**
```bash
cd /ruta/a/wordpress/wp-content/plugins/coda-wordpress-migration
php coda-migration.php
```

**Opción B: Plugin de WordPress**
1. Copia la carpeta a `/wp-content/plugins/`
2. Activa el plugin en WordPress
3. Ve a **Herramientas → Migración Coda**
4. Clic en **Ejecutar Migración Ahora**

**Opción C: Script automatizado**
```bash
bash run-migration.sh
```

### 5. Verifica los resultados

- **Posts creados:** Ve a **Datos Internos** en el menú de WordPress
- **Logs:** Revisa `migration.log` en el directorio del plugin
- **Etiquetas:** Ve a **Datos Internos → Etiquetas**

## 📋 Checklist de Verificación

Antes de ejecutar, asegúrate de:

- [ ] Token de API configurado
- [ ] Document ID correcto
- [ ] Table ID correcto
- [ ] Nombres de columnas coinciden exactamente con Coda
- [ ] Tu tabla en Coda tiene datos
- [ ] WordPress está accesible

## 🆘 Problemas Comunes

### "Error: Debes configurar CODA_API_TOKEN"
→ Edita el archivo y reemplaza `'TU_TOKEN_DE_CODA_AQUI'` con tu token real

### "No se pudieron obtener datos de Coda"
→ Verifica Document ID y Table ID, asegúrate de tener permisos de lectura

### "Los posts se crean sin contenido"
→ Verifica que los nombres de columnas coinciden EXACTAMENTE (mayúsculas/minúsculas)

### "Este script debe ejecutarse en el contexto de WordPress"
→ Asegúrate de que está en `/wp-content/plugins/` o ejecuta desde el directorio de WordPress

## 📊 Formato de Tabla en Coda

Tu tabla debe verse así:

| Título | Contenido | Etiquetas |
|--------|-----------|-----------|
| Ejemplo 1 | Texto del contenido... | tag1, tag2, tag3 |
| Ejemplo 2 | Más contenido... | importante, urgente |

## 🔄 Actualizar Datos

Puedes ejecutar el script múltiples veces:
- **Posts nuevos:** Se crearán
- **Posts existentes:** Se actualizarán (por título)
- **Sin duplicados:** El script lo previene automáticamente

## ⏰ Automatizar (Opcional)

Para ejecutar automáticamente cada día a las 2 AM:

```bash
# Editar crontab
crontab -e

# Agregar esta línea
0 2 * * * /ruta/completa/a/run-migration.sh
```

## 📚 Más Ayuda

- **Documentación completa:** Ver `README.md`
- **Ejemplo de configuración:** Ver `config.example.php`
- **Logs:** Revisar `migration.log`

---

**¿Todo listo?** Ejecuta: `php coda-migration.php` 🚀
