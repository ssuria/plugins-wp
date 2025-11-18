# WordPress Plugins - Content Generator & reCAPTCHA

Se recogerán los plugins de generación de contenidos, de recaptcha

## 📋 Tabla de Contenidos

- [Descripción](#descripción)
- [Requisitos](#requisitos)
- [Instalación](#instalación)
- [Testing](#testing)
- [Estructura del Proyecto](#estructura-del-proyecto)
- [Contribuir](#contribuir)

## 📝 Descripción

Este repositorio contiene plugins de WordPress para:
- **Generación de Contenidos**: Herramientas para generar contenido automatizado
- **reCAPTCHA**: Integración de Google reCAPTCHA para protección contra bots

## 🔧 Requisitos

- PHP >= 7.4
- WordPress >= 6.0
- Composer
- MySQL >= 5.7 (para testing)

## 📦 Instalación

```bash
# Clonar el repositorio
git clone https://github.com/tu-usuario/plugins-wp.git
cd plugins-wp

# Instalar dependencias
composer install
```

## 🧪 Testing

Este proyecto utiliza PHPUnit con el framework de testing de WordPress para garantizar la calidad del código.

### Configuración Inicial

1. **Instalar dependencias de testing:**
```bash
composer install --dev
```

2. **Configurar el entorno de testing:**
```bash
# Crear base de datos de testing
mysql -u root -p -e "CREATE DATABASE wordpress_test;"

# Instalar WordPress test suite
bash bin/install-wp-tests.sh wordpress_test root 'tu-password' localhost latest
```

3. **Configurar variables de entorno (opcional):**
```bash
# Copiar y editar el archivo de configuración
cp tests/wp-tests-config.php tests/wp-tests-config-local.php

# Editar tests/wp-tests-config-local.php con tus credenciales
```

### Ejecutar Tests

```bash
# Ejecutar todos los tests
composer test

# Ejecutar solo tests unitarios
composer test:unit

# Ejecutar solo tests de integración
composer test:integration

# Generar reporte de cobertura (HTML)
composer test:coverage
# El reporte se generará en coverage/index.html
```

### Ejecutar Tests Específicos

```bash
# Un archivo específico
./vendor/bin/phpunit tests/Unit/ContentGeneratorTest.php

# Un método específico
./vendor/bin/phpunit --filter test_content_generation tests/Unit/ContentGeneratorTest.php
```

### Estándares de Código

```bash
# Verificar estándares de código
composer phpcs

# Corregir automáticamente errores de estilo
composer phpcs:fix
```

## 📊 Cobertura de Testing

### Estado Actual

![Tests](https://github.com/tu-usuario/plugins-wp/workflows/Tests/badge.svg)
[![Coverage](https://codecov.io/gh/tu-usuario/plugins-wp/branch/main/graph/badge.svg)](https://codecov.io/gh/tu-usuario/plugins-wp)

### Áreas Cubiertas

#### ✅ Tests Unitarios
- **Content Generator** (`tests/Unit/ContentGeneratorTest.php`)
  - Generación de contenido con parámetros válidos
  - Manejo de parámetros inválidos
  - Sanitización de contenido
  - Limitación de longitud
  - Validación de formato

- **ReCaptcha** (`tests/Unit/ReCaptchaTest.php`)
  - Validación de API key
  - Verificación de captcha (mocked)
  - Manejo de tokens inválidos
  - Score threshold
  - Manejo de timeouts

- **Security** (`tests/Unit/SecurityTest.php`)
  - Prevención XSS
  - Prevención SQL injection
  - Verificación de nonces
  - Validación de capabilities
  - Protección CSRF
  - Sanitización de datos

#### ✅ Tests de Integración
- **Admin Interface** (`tests/Integration/AdminIntegrationTest.php`)
  - Registro de menús
  - Renderizado de páginas de configuración
  - Guardado de configuraciones
  - Control de acceso por rol
  - Hooks de activación/desactivación

- **Hooks & Filters** (`tests/Integration/HooksAndFiltersTest.php`)
  - Integración con hooks de WordPress
  - Prioridades de filtros
  - Custom post types
  - REST API endpoints

- **Database** (`tests/Integration/DatabaseTest.php`)
  - Creación de tablas custom
  - Inserción de datos
  - Prevención de SQL injection
  - Transacciones
  - Operaciones bulk

### Objetivos de Cobertura

| Componente | Objetivo | Prioridad |
|------------|----------|-----------|
| Funciones de seguridad | 100% | 🔴 Alta |
| Lógica de negocio principal | 80%+ | 🟡 Media |
| Integraciones WordPress | 70%+ | 🟡 Media |
| UI/Admin | 60%+ | 🟢 Baja |

## 📁 Estructura del Proyecto

```
plugins-wp/
├── .github/
│   └── workflows/
│       └── tests.yml          # CI/CD con GitHub Actions
├── bin/
│   └── install-wp-tests.sh    # Script instalación test suite
├── src/                        # Código fuente (próximamente)
│   ├── ContentGenerator/
│   ├── ReCaptcha/
│   └── Admin/
├── tests/
│   ├── Unit/                   # Tests unitarios
│   │   ├── ContentGeneratorTest.php
│   │   ├── ReCaptchaTest.php
│   │   └── SecurityTest.php
│   ├── Integration/            # Tests de integración
│   │   ├── AdminIntegrationTest.php
│   │   ├── HooksAndFiltersTest.php
│   │   └── DatabaseTest.php
│   ├── fixtures/               # Datos de prueba
│   ├── BaseTestCase.php        # Clase base para tests
│   ├── bootstrap.php           # Bootstrap de PHPUnit
│   └── wp-tests-config.php     # Configuración WP test suite
├── .gitignore
├── composer.json               # Dependencias y scripts
├── phpunit.xml                 # Configuración PHPUnit
└── README.md
```

## 🔄 Integración Continua

El proyecto utiliza GitHub Actions para ejecutar automáticamente:

- Tests en múltiples versiones de PHP (7.4, 8.0, 8.1, 8.2)
- Tests en múltiples versiones de WordPress (6.0, 6.1, 6.2, 6.3, latest)
- Análisis de calidad de código (PHPCS)
- Escaneo de seguridad
- Generación de reportes de cobertura

Los tests se ejecutan automáticamente en:
- Cada push a `main`, `develop` o ramas `claude/**`
- Cada pull request a `main` o `develop`

## 📝 Escribiendo Tests

### Ejemplo de Test Unitario

```php
<?php
namespace PluginsWP\Tests\Unit;

use PluginsWP\Tests\BaseTestCase;

class MiTest extends BaseTestCase {

    public function test_mi_funcionalidad() {
        // Arrange
        $esperado = 'resultado esperado';

        // Act
        $resultado = mi_funcion();

        // Assert
        $this->assertEquals( $esperado, $resultado );
    }
}
```

### Ejemplo de Test de Integración

```php
<?php
namespace PluginsWP\Tests\Integration;

use PluginsWP\Tests\BaseTestCase;

class MiIntegracionTest extends BaseTestCase {

    public function test_hook_integration() {
        // Crear post de prueba
        $post_id = $this->createTestPost();

        // Verificar que el hook se ejecutó
        $meta = get_post_meta( $post_id, '_mi_meta', true );
        $this->assertNotEmpty( $meta );
    }
}
```

## 🤝 Contribuir

1. Fork el proyecto
2. Crea una rama para tu feature (`git checkout -b feature/AmazingFeature`)
3. **Escribe tests para tu código**
4. Asegúrate de que todos los tests pasen (`composer test`)
5. Verifica los estándares de código (`composer phpcs`)
6. Commit tus cambios (`git commit -m 'Add some AmazingFeature'`)
7. Push a la rama (`git push origin feature/AmazingFeature`)
8. Abre un Pull Request

### Requisitos para Pull Requests

- ✅ Todos los tests deben pasar
- ✅ Cobertura de código >= 80% para nuevo código
- ✅ Sin violaciones de estándares de código
- ✅ Sin vulnerabilidades de seguridad
- ✅ Documentación actualizada

## 📄 Licencia

Este proyecto está bajo la licencia GPL-3.0-or-later. Ver el archivo `LICENSE` para más detalles.

## 🔗 Enlaces Útiles

- [WordPress Testing Handbook](https://make.wordpress.org/core/handbook/testing/automated-testing/phpunit/)
- [PHPUnit Documentation](https://phpunit.de/documentation.html)
- [WordPress Coding Standards](https://developer.wordpress.org/coding-standards/)
