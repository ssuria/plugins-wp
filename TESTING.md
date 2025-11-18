# Guía Completa de Testing

Esta guía proporciona información detallada sobre cómo escribir y ejecutar tests en este proyecto.

## 📖 Índice

1. [Filosofía de Testing](#filosofía-de-testing)
2. [Tipos de Tests](#tipos-de-tests)
3. [Estructura de Tests](#estructura-de-tests)
4. [Mejores Prácticas](#mejores-prácticas)
5. [Casos de Uso Comunes](#casos-de-uso-comunes)
6. [Debugging](#debugging)
7. [Solución de Problemas](#solución-de-problemas)

## 🎯 Filosofía de Testing

### Principios

1. **Test-Driven Development (TDD)**: Escribe los tests antes que el código
2. **Tests aislados**: Cada test debe ser independiente
3. **Tests rápidos**: Los tests unitarios deben ejecutarse en milisegundos
4. **Tests legibles**: El test debe servir como documentación
5. **Cobertura significativa**: Prioriza casos críticos sobre cobertura 100%

### Pirámide de Testing

```
        /\
       /  \      E2E Tests (Pocos)
      /____\
     /      \    Integration Tests (Algunos)
    /________\
   /          \  Unit Tests (Muchos)
  /__________\
```

## 🔍 Tipos de Tests

### 1. Tests Unitarios (Unit Tests)

**Propósito**: Probar funciones y métodos individuales en aislamiento.

**Características**:
- No dependen de WordPress
- Usan mocking para dependencias externas
- Muy rápidos (< 100ms por test)
- Alta cobertura de código

**Ejemplo**:
```php
public function test_sanitize_content_removes_scripts() {
    $sanitizer = new ContentSanitizer();
    $dirty = '<script>alert("XSS")</script>Hello';
    $clean = $sanitizer->sanitize( $dirty );

    $this->assertStringNotContainsString( '<script>', $clean );
    $this->assertStringContainsString( 'Hello', $clean );
}
```

### 2. Tests de Integración (Integration Tests)

**Propósito**: Probar la integración entre componentes y con WordPress.

**Características**:
- Usan la base de datos de testing de WordPress
- Prueban hooks, filters, y API de WordPress
- Más lentos que tests unitarios
- Prueban escenarios reales

**Ejemplo**:
```php
public function test_post_save_triggers_content_generation() {
    $post_id = $this->createTestPost( [
        'post_status' => 'draft',
    ] );

    // Verificar que el hook se ejecutó
    $generated = get_post_meta( $post_id, '_auto_generated', true );
    $this->assertTrue( $generated );
}
```

### 3. Tests de Seguridad (Security Tests)

**Propósito**: Verificar que el código está protegido contra vulnerabilidades.

**Áreas críticas**:
- XSS (Cross-Site Scripting)
- SQL Injection
- CSRF (Cross-Site Request Forgery)
- Authentication & Authorization
- Data sanitization

**Ejemplo**:
```php
public function test_admin_settings_require_capability() {
    $subscriber = $this->createTestUser( 'subscriber' );
    wp_set_current_user( $subscriber );

    $settings_page = new SettingsPage();

    $this->expectException( PermissionDeniedException::class );
    $settings_page->save( [ 'api_key' => 'test' ] );
}
```

## 📁 Estructura de Tests

### Organización de Archivos

```
tests/
├── Unit/                    # Tests unitarios
│   ├── ContentGenerator/
│   │   ├── GeneratorTest.php
│   │   └── SanitizerTest.php
│   └── ReCaptcha/
│       └── ValidatorTest.php
├── Integration/            # Tests de integración
│   ├── Admin/
│   │   └── SettingsTest.php
│   └── Hooks/
│       └── ContentHooksTest.php
├── fixtures/               # Datos de prueba
│   ├── sample-posts.json
│   └── test-images/
├── BaseTestCase.php       # Clase base
└── bootstrap.php          # Bootstrap
```

### Nombrado de Tests

**Convenciones**:
- Archivo: `{ClaseBajoPrueba}Test.php`
- Clase: `{ClaseBajoPrueba}Test`
- Método: `test_{accion}_{escenario}_{resultado_esperado}`

**Ejemplos**:
```php
test_generate_content_with_valid_parameters_returns_string()
test_verify_captcha_with_invalid_token_returns_false()
test_save_settings_without_permission_throws_exception()
```

## ✅ Mejores Prácticas

### 1. Patrón AAA (Arrange-Act-Assert)

```php
public function test_example() {
    // Arrange - Preparar datos y estado
    $generator = new ContentGenerator();
    $params = [ 'length' => 100 ];

    // Act - Ejecutar la acción
    $content = $generator->generate( $params );

    // Assert - Verificar el resultado
    $this->assertIsString( $content );
    $this->assertLessThanOrEqual( 100, strlen( $content ) );
}
```

### 2. Un Concepto por Test

```php
// ❌ MAL - Múltiples conceptos
public function test_content_generator() {
    $this->assertTrue( $generator->canGenerate() );
    $this->assertIsString( $generator->generate() );
    $this->assertEquals( 'html', $generator->getFormat() );
}

// ✅ BIEN - Un concepto por test
public function test_can_generate_returns_true_when_configured() {
    $this->assertTrue( $generator->canGenerate() );
}

public function test_generate_returns_string() {
    $this->assertIsString( $generator->generate() );
}

public function test_default_format_is_html() {
    $this->assertEquals( 'html', $generator->getFormat() );
}
```

### 3. Usar Nombres Descriptivos

```php
// ❌ MAL
public function test_recaptcha_1() { }

// ✅ BIEN
public function test_recaptcha_verification_fails_with_low_score() { }
```

### 4. Setup y Teardown

```php
class MyTest extends BaseTestCase {
    private $generator;

    public function setUp(): void {
        parent::setUp();
        $this->generator = new ContentGenerator();
    }

    public function tearDown(): void {
        $this->generator = null;
        parent::tearDown();
    }
}
```

### 5. Usar Data Providers para Tests Parametrizados

```php
/**
 * @dataProvider invalidInputProvider
 */
public function test_generate_throws_exception_with_invalid_input( $input ) {
    $this->expectException( InvalidArgumentException::class );
    $this->generator->generate( $input );
}

public function invalidInputProvider(): array {
    return [
        'null input' => [ null ],
        'empty array' => [ [] ],
        'negative length' => [ [ 'length' => -1 ] ],
        'invalid type' => [ [ 'type' => 'invalid' ] ],
    ];
}
```

## 🛠 Casos de Uso Comunes

### Mocking de APIs Externas

```php
use Mockery;

public function test_recaptcha_api_call() {
    $http_client = Mockery::mock( HttpClient::class );
    $http_client->shouldReceive( 'post' )
        ->once()
        ->with( 'https://www.google.com/recaptcha/api/siteverify', Mockery::any() )
        ->andReturn( [
            'success' => true,
            'score' => 0.9,
        ] );

    $validator = new ReCaptchaValidator( $http_client );
    $result = $validator->verify( 'test-token' );

    $this->assertTrue( $result['success'] );
}

public function tearDown(): void {
    Mockery::close();
    parent::tearDown();
}
```

### Testing de Hooks y Filters

```php
public function test_content_filter_modifies_output() {
    $original = 'Original content';
    $expected = 'Modified content';

    add_filter( 'the_content', function( $content ) use ( $expected ) {
        return $expected;
    } );

    $result = apply_filters( 'the_content', $original );

    $this->assertEquals( $expected, $result );
}
```

### Testing de AJAX

```php
public function test_ajax_generate_content() {
    $_POST['nonce'] = wp_create_nonce( 'generate_content' );
    $_POST['action'] = 'generate_content';

    try {
        $this->_handleAjax( 'generate_content' );
    } catch ( WPAjaxDieContinueException $e ) {
        // Expected
    }

    $response = json_decode( $this->_last_response, true );

    $this->assertTrue( $response['success'] );
    $this->assertArrayHasKey( 'data', $response );
}
```

### Testing de Metaboxes

```php
public function test_metabox_renders_correctly() {
    $post_id = $this->createTestPost();
    $post = get_post( $post_id );

    ob_start();
    render_content_generator_metabox( $post );
    $output = ob_get_clean();

    $this->assertStringContainsString( 'generate-content-btn', $output );
    $this->assertStringContainsString( 'nonce', $output );
}
```

### Testing de REST API

```php
public function test_rest_endpoint_requires_authentication() {
    $request = new WP_REST_Request( 'POST', '/content-generator/v1/generate' );
    $response = rest_do_request( $request );

    $this->assertEquals( 401, $response->get_status() );
}

public function test_rest_endpoint_generates_content() {
    $admin = $this->createTestUser( 'administrator' );
    wp_set_current_user( $admin );

    $request = new WP_REST_Request( 'POST', '/content-generator/v1/generate' );
    $request->set_param( 'length', 100 );

    $response = rest_do_request( $request );

    $this->assertEquals( 200, $response->get_status() );
    $data = $response->get_data();
    $this->assertArrayHasKey( 'content', $data );
}
```

## 🐛 Debugging

### Ejecutar Test Individual

```bash
./vendor/bin/phpunit --filter test_specific_method tests/Unit/MyTest.php
```

### Ver Output Durante Tests

```php
public function test_debug_output() {
    $value = expensive_calculation();

    // Temporal para debugging
    error_log( 'Debug value: ' . print_r( $value, true ) );

    $this->assertEquals( 'expected', $value );
}
```

### Pausar Ejecución

```php
public function test_pause_for_inspection() {
    $data = generate_data();

    // Inspeccionar estado
    var_dump( $data );
    readline( "Press enter to continue..." );

    $this->assertNotEmpty( $data );
}
```

### Modo Verbose

```bash
./vendor/bin/phpunit --verbose
./vendor/bin/phpunit --debug
```

## 🔧 Solución de Problemas

### Problema: "Table doesn't exist"

**Solución**: Reinstalar WordPress test suite
```bash
bash bin/install-wp-tests.sh wordpress_test root 'password' localhost latest
```

### Problema: "Class not found"

**Solución**: Regenerar autoloader
```bash
composer dump-autoload
```

### Problema: Tests lentos

**Diagnóstico**:
```bash
phpunit --log-junit results.xml
# Analizar results.xml para encontrar tests lentos
```

**Soluciones**:
- Mover tests lentos a Integration/
- Usar mocking en lugar de llamadas reales
- Optimizar setup/teardown

### Problema: Tests intermitentes

**Causas comunes**:
- Estado compartido entre tests
- Dependencia en orden de ejecución
- Recursos externos no controlados

**Solución**:
```bash
# Ejecutar en orden aleatorio
phpunit --order-by=random
```

### Problema: "Cannot modify header information"

**Causa**: Output antes de headers

**Solución**:
```php
public function setUp(): void {
    parent::setUp();
    ob_start(); // Capturar output
}

public function tearDown(): void {
    ob_end_clean(); // Limpiar buffer
    parent::tearDown();
}
```

## 📊 Coverage Reports

### Generar Reporte HTML

```bash
composer test:coverage
open coverage/index.html
```

### Interpretar Coverage

- **Verde (> 80%)**: Buena cobertura
- **Amarillo (50-80%)**: Cobertura aceptable
- **Rojo (< 50%)**: Requiere más tests

### Priorizar Coverage

1. **100% Coverage**: Código de seguridad
2. **80%+ Coverage**: Lógica de negocio crítica
3. **60%+ Coverage**: Utilidades y helpers
4. **No crítico**: UI, templates

## 🎓 Recursos Adicionales

- [PHPUnit Manual](https://phpunit.readthedocs.io/)
- [WordPress PHPUnit Testing](https://make.wordpress.org/core/handbook/testing/automated-testing/phpunit/)
- [Mockery Documentation](http://docs.mockery.io/)
- [Brain Monkey](https://brain-wp.github.io/BrainMonkey/)

## 📝 Checklist para Nuevos Tests

- [ ] Test tiene nombre descriptivo
- [ ] Sigue patrón AAA
- [ ] Es independiente de otros tests
- [ ] Tiene una sola assertion lógica
- [ ] Maneja teardown correctamente
- [ ] Documenta casos edge con comentarios
- [ ] Usa data providers si hay múltiples casos similares
- [ ] Mock de dependencias externas
- [ ] No tiene magic numbers o strings
