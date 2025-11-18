<?php
/**
 * Plugin Name: Coda to WordPress Migration
 * Plugin URI: https://github.com/yourusername/plugins-wp
 * Description: Script para migrar datos desde Coda.io a WordPress como Custom Post Type
 * Version: 1.0.0
 * Author: Tu Nombre
 * License: GPL v2 or later
 */

// Prevenir acceso directo
if (!defined('ABSPATH') && !defined('WP_CLI')) {
    // Intentar cargar WordPress si se ejecuta desde CLI
    $wp_load_path = dirname(__FILE__) . '/../../../wp-load.php';
    if (file_exists($wp_load_path)) {
        require_once($wp_load_path);
    } else {
        die('Este script debe ejecutarse en el contexto de WordPress');
    }
}

/**
 * ============================================================================
 * CONFIGURACIÓN
 * ============================================================================
 * Modifica estos valores según tu configuración de Coda.io
 */

// Coda API Configuration
define('CODA_API_TOKEN', 'TU_TOKEN_DE_CODA_AQUI');
define('CODA_DOC_ID', 'TU_DOC_ID_AQUI');
define('CODA_TABLE_ID', 'TU_TABLE_ID_AQUI');
define('CODA_API_URL', 'https://coda.io/apis/v1');

// Nombres de columnas en Coda (ajustar según tu tabla)
define('CODA_COLUMN_TITLE', 'Título');
define('CODA_COLUMN_CONTENT', 'Contenido');
define('CODA_COLUMN_TAGS', 'Etiquetas');

// WordPress Configuration
define('POST_TYPE', 'dato_interno');
define('TAXONOMY_NAME', 'dato_tag');

/**
 * ============================================================================
 * CLASE PRINCIPAL DE MIGRACIÓN
 * ============================================================================
 */
class CodaToWordPressMigration {

    private $stats = [
        'created' => 0,
        'updated' => 0,
        'skipped' => 0,
        'errors' => 0
    ];

    private $log_messages = [];

    /**
     * Constructor - Inicializa el plugin
     */
    public function __construct() {
        // Registrar hooks de WordPress
        add_action('init', [$this, 'register_custom_post_type']);
        add_action('init', [$this, 'register_taxonomy']);
    }

    /**
     * Registra el Custom Post Type 'dato_interno'
     */
    public function register_custom_post_type() {
        $labels = [
            'name' => 'Datos Internos',
            'singular_name' => 'Dato Interno',
            'menu_name' => 'Datos Internos',
            'add_new' => 'Añadir Nuevo',
            'add_new_item' => 'Añadir Nuevo Dato Interno',
            'edit_item' => 'Editar Dato Interno',
            'new_item' => 'Nuevo Dato Interno',
            'view_item' => 'Ver Dato Interno',
            'search_items' => 'Buscar Datos Internos',
            'not_found' => 'No se encontraron datos internos',
            'not_found_in_trash' => 'No hay datos internos en la papelera'
        ];

        $args = [
            'labels' => $labels,
            'public' => true,
            'has_archive' => true,
            'publicly_queryable' => true,
            'show_ui' => true,
            'show_in_menu' => true,
            'show_in_rest' => true,
            'menu_icon' => 'dashicons-database',
            'supports' => ['title', 'editor', 'custom-fields'],
            'taxonomies' => [TAXONOMY_NAME],
            'rewrite' => ['slug' => 'datos-internos']
        ];

        register_post_type(POST_TYPE, $args);

        $this->log('Custom Post Type "' . POST_TYPE . '" registrado correctamente');
    }

    /**
     * Registra la taxonomía personalizada para etiquetas
     */
    public function register_taxonomy() {
        $labels = [
            'name' => 'Etiquetas de Datos',
            'singular_name' => 'Etiqueta',
            'search_items' => 'Buscar Etiquetas',
            'all_items' => 'Todas las Etiquetas',
            'edit_item' => 'Editar Etiqueta',
            'update_item' => 'Actualizar Etiqueta',
            'add_new_item' => 'Añadir Nueva Etiqueta',
            'new_item_name' => 'Nuevo Nombre de Etiqueta',
            'menu_name' => 'Etiquetas'
        ];

        $args = [
            'labels' => $labels,
            'hierarchical' => false,
            'public' => true,
            'show_ui' => true,
            'show_admin_column' => true,
            'show_in_rest' => true,
            'rewrite' => ['slug' => 'dato-tag']
        ];

        register_taxonomy(TAXONOMY_NAME, [POST_TYPE], $args);

        $this->log('Taxonomía "' . TAXONOMY_NAME . '" registrada correctamente');
    }

    /**
     * Conecta con la API de Coda.io y obtiene las filas de la tabla
     *
     * @return array|false Array de filas o false en caso de error
     */
    private function fetch_coda_data() {
        $this->log('Conectando con Coda.io API...');

        try {
            $url = CODA_API_URL . '/docs/' . CODA_DOC_ID . '/tables/' . CODA_TABLE_ID . '/rows';

            $args = [
                'headers' => [
                    'Authorization' => 'Bearer ' . CODA_API_TOKEN,
                    'Content-Type' => 'application/json'
                ],
                'timeout' => 30
            ];

            $response = wp_remote_get($url, $args);

            if (is_wp_error($response)) {
                throw new Exception('Error en la petición HTTP: ' . $response->get_error_message());
            }

            $status_code = wp_remote_retrieve_response_code($response);
            if ($status_code !== 200) {
                throw new Exception('Error HTTP ' . $status_code . ': ' . wp_remote_retrieve_body($response));
            }

            $body = wp_remote_retrieve_body($response);
            $data = json_decode($body, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new Exception('Error al decodificar JSON: ' . json_last_error_msg());
            }

            if (!isset($data['items'])) {
                throw new Exception('Respuesta de API no contiene el campo "items"');
            }

            $this->log('✓ Datos obtenidos correctamente: ' . count($data['items']) . ' filas encontradas');

            return $data['items'];

        } catch (Exception $e) {
            $this->log('✗ Error al obtener datos de Coda: ' . $e->getMessage(), 'error');
            $this->stats['errors']++;
            return false;
        }
    }

    /**
     * Extrae el valor de una columna de una fila de Coda
     *
     * @param array $row Fila de datos de Coda
     * @param string $column_name Nombre de la columna
     * @return string Valor de la columna
     */
    private function get_column_value($row, $column_name) {
        if (!isset($row['values'])) {
            return '';
        }

        foreach ($row['values'] as $column => $value) {
            if ($column === $column_name) {
                // Manejar diferentes tipos de valores
                if (is_array($value)) {
                    return isset($value[0]) ? $value[0] : '';
                }
                return $value;
            }
        }

        return '';
    }

    /**
     * Sanitiza el contenido antes de insertarlo en WordPress
     *
     * @param string $content Contenido a sanitizar
     * @param string $type Tipo de contenido (title, content, tag)
     * @return string Contenido sanitizado
     */
    private function sanitize_content($content, $type = 'content') {
        switch ($type) {
            case 'title':
                return sanitize_text_field(trim($content));

            case 'tag':
                return sanitize_text_field(trim($content));

            case 'content':
            default:
                // Permitir HTML básico en el contenido
                return wp_kses_post(trim($content));
        }
    }

    /**
     * Verifica si ya existe un post con el mismo título
     *
     * @param string $title Título del post
     * @return int|false ID del post si existe, false si no existe
     */
    private function post_exists_by_title($title) {
        global $wpdb;

        $post_id = $wpdb->get_var($wpdb->prepare(
            "SELECT ID FROM {$wpdb->posts}
            WHERE post_title = %s
            AND post_type = %s
            AND post_status != 'trash'",
            $title,
            POST_TYPE
        ));

        return $post_id ? (int) $post_id : false;
    }

    /**
     * Procesa y crea/actualiza un post desde una fila de Coda
     *
     * @param array $row Fila de datos de Coda
     * @return bool True si tuvo éxito, false si hubo error
     */
    private function process_row($row) {
        try {
            // Extraer datos de la fila
            $title = $this->get_column_value($row, CODA_COLUMN_TITLE);
            $content = $this->get_column_value($row, CODA_COLUMN_CONTENT);
            $tags_string = $this->get_column_value($row, CODA_COLUMN_TAGS);

            // Validar que al menos tengamos un título
            if (empty($title)) {
                $this->log('⊘ Fila omitida: sin título', 'warning');
                $this->stats['skipped']++;
                return false;
            }

            // Sanitizar datos
            $title = $this->sanitize_content($title, 'title');
            $content = $this->sanitize_content($content, 'content');

            // Verificar si el post ya existe
            $existing_post_id = $this->post_exists_by_title($title);

            // Preparar datos del post
            $post_data = [
                'post_title' => $title,
                'post_content' => $content,
                'post_type' => POST_TYPE,
                'post_status' => 'publish',
                'post_author' => 1
            ];

            if ($existing_post_id) {
                // Actualizar post existente
                $post_data['ID'] = $existing_post_id;
                $post_id = wp_update_post($post_data);
                $action = 'actualizado';
                $this->stats['updated']++;
            } else {
                // Crear nuevo post
                $post_id = wp_insert_post($post_data);
                $action = 'creado';
                $this->stats['created']++;
            }

            if (is_wp_error($post_id)) {
                throw new Exception('Error al insertar/actualizar post: ' . $post_id->get_error_message());
            }

            // Procesar y asignar etiquetas
            if (!empty($tags_string)) {
                $tags = array_map('trim', explode(',', $tags_string));
                $tags = array_map(function($tag) {
                    return $this->sanitize_content($tag, 'tag');
                }, $tags);
                $tags = array_filter($tags); // Eliminar vacíos

                if (!empty($tags)) {
                    wp_set_post_terms($post_id, $tags, TAXONOMY_NAME, false);
                }
            }

            $this->log("✓ Post '{$title}' {$action} correctamente (ID: {$post_id})");

            return true;

        } catch (Exception $e) {
            $this->log('✗ Error al procesar fila: ' . $e->getMessage(), 'error');
            $this->stats['errors']++;
            return false;
        }
    }

    /**
     * Ejecuta el proceso completo de migración
     *
     * @return bool True si tuvo éxito, false si hubo errores
     */
    public function run_migration() {
        $this->log('========================================');
        $this->log('INICIANDO MIGRACIÓN DE CODA A WORDPRESS');
        $this->log('========================================');
        $this->log('Fecha: ' . date('Y-m-d H:i:s'));
        $this->log('');

        // Validar configuración
        if (CODA_API_TOKEN === 'TU_TOKEN_DE_CODA_AQUI') {
            $this->log('✗ Error: Debes configurar CODA_API_TOKEN en el archivo', 'error');
            return false;
        }

        // Obtener datos de Coda
        $rows = $this->fetch_coda_data();

        if ($rows === false || empty($rows)) {
            $this->log('✗ No se pudieron obtener datos de Coda o la tabla está vacía', 'error');
            return false;
        }

        $this->log('');
        $this->log('Procesando ' . count($rows) . ' filas...');
        $this->log('');

        // Procesar cada fila
        $total = count($rows);
        foreach ($rows as $index => $row) {
            $current = $index + 1;
            $this->log("--- Procesando fila {$current}/{$total} ---");
            $this->process_row($row);
            $this->log('');
        }

        // Mostrar resumen
        $this->show_summary();

        return $this->stats['errors'] === 0;
    }

    /**
     * Muestra un resumen de la migración
     */
    private function show_summary() {
        $this->log('========================================');
        $this->log('RESUMEN DE MIGRACIÓN');
        $this->log('========================================');
        $this->log('Posts creados:      ' . $this->stats['created']);
        $this->log('Posts actualizados: ' . $this->stats['updated']);
        $this->log('Filas omitidas:     ' . $this->stats['skipped']);
        $this->log('Errores:            ' . $this->stats['errors']);
        $this->log('========================================');
        $this->log('Fecha finalización: ' . date('Y-m-d H:i:s'));
        $this->log('');

        if ($this->stats['errors'] === 0) {
            $this->log('✓ Migración completada exitosamente');
        } else {
            $this->log('⚠ Migración completada con errores');
        }
    }

    /**
     * Registra un mensaje de log
     *
     * @param string $message Mensaje a registrar
     * @param string $level Nivel del mensaje (info, warning, error)
     */
    private function log($message, $level = 'info') {
        $timestamp = date('Y-m-d H:i:s');
        $formatted_message = "[{$timestamp}] [{$level}] {$message}";

        // Guardar en array de mensajes
        $this->log_messages[] = $formatted_message;

        // Mostrar en pantalla
        echo $message . "\n";

        // Guardar en archivo de log
        $log_file = dirname(__FILE__) . '/migration.log';
        file_put_contents($log_file, $formatted_message . "\n", FILE_APPEND);
    }

    /**
     * Obtiene las estadísticas de la migración
     *
     * @return array Array con las estadísticas
     */
    public function get_stats() {
        return $this->stats;
    }
}

/**
 * ============================================================================
 * EJECUCIÓN DEL SCRIPT
 * ============================================================================
 */

// Detectar si se ejecuta desde CLI
if (php_sapi_name() === 'cli' || defined('WP_CLI')) {

    // Crear instancia de la clase
    $migration = new CodaToWordPressMigration();

    // Registrar el Custom Post Type y Taxonomía manualmente
    $migration->register_custom_post_type();
    $migration->register_taxonomy();

    // Ejecutar la migración
    $success = $migration->run_migration();

    // Código de salida
    exit($success ? 0 : 1);

} else {
    // Si se ejecuta como plugin, solo registrar hooks
    $coda_migration = new CodaToWordPressMigration();

    // Agregar página de admin para ejecutar manualmente
    add_action('admin_menu', function() use ($coda_migration) {
        add_management_page(
            'Migración Coda',
            'Migración Coda',
            'manage_options',
            'coda-migration',
            function() use ($coda_migration) {
                ?>
                <div class="wrap">
                    <h1>Migración de Coda a WordPress</h1>

                    <?php
                    if (isset($_POST['run_migration']) && check_admin_referer('coda_migration_nonce')) {
                        echo '<div style="background: #fff; padding: 20px; font-family: monospace; white-space: pre-wrap;">';
                        $coda_migration->run_migration();
                        echo '</div>';
                    } else {
                        ?>
                        <div class="card">
                            <h2>Ejecutar Migración</h2>
                            <p>Este proceso importará datos desde Coda.io a WordPress.</p>
                            <form method="post">
                                <?php wp_nonce_field('coda_migration_nonce'); ?>
                                <input type="submit" name="run_migration" class="button button-primary"
                                       value="Ejecutar Migración Ahora"
                                       onclick="return confirm('¿Estás seguro de que quieres ejecutar la migración?');">
                            </form>
                        </div>

                        <div class="card" style="margin-top: 20px;">
                            <h2>Configuración</h2>
                            <p>Asegúrate de haber configurado correctamente los siguientes valores en el archivo <code>coda-migration.php</code>:</p>
                            <ul>
                                <li><strong>CODA_API_TOKEN:</strong> Token de autenticación de Coda.io</li>
                                <li><strong>CODA_DOC_ID:</strong> ID del documento de Coda</li>
                                <li><strong>CODA_TABLE_ID:</strong> ID de la tabla de Coda</li>
                                <li><strong>Nombres de columnas:</strong> Ajustar según tu tabla de Coda</li>
                            </ul>
                        </div>
                        <?php
                    }
                    ?>
                </div>
                <?php
            }
        );
    });
}
