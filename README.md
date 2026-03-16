# PrestaCorp 🏦
**Sistema Moderno de Gestión de Préstamos e Inversiones**

PrestaCorp es una plataforma web integral diseñada para la administración eficiente de carteras de préstamos, gestión de inversionistas y seguimiento financiero. Con una interfaz móvil-primero (Mobile-First) y un diseño premium basado en **Tailwind CSS**.

## ✨ Características Principales

- **💻 Interfaz Moderna**: Diseño limpio, intuitivo y optimizado para dispositivos móviles utilizando la paleta de colores Emerald/Slate.
- **📊 Tablero de Control (Dashboard)**: Visualización en tiempo real de capital en calle, cobros pendientes de hoy, cobros próximos y estadísticas generales.
- **📁 Gestión de Préstamos**: Creación, edición y seguimiento detallado de préstamos, incluyendo fechas de pago personalizadas.
- **👥 Sistema de Socios (Inversionistas)**: Seguimiento de capital aportado por socios, ROI estimado y participación en cartera.
- **📈 Informes Financieros**: Balances globales, distribución de capital por socio y registro histórico de cobros.
- **🔐 Seguridad y Roles**: Gestión de usuarios con permisos granulares (Administradores y Gestores).
- **🖨️ Recibos y Reportes**: Sistema optimizado para impresión de estados de cuenta y reportes financieros.

## 🛠️ Tecnologías Utilizadas

- **Backend**: PHP 8.x
- **Base de Datos**: MySQL / MariaDB
- **Frontend**: Tailwind CSS, Vanilla JavaScript, Font Awesome.
- **Iconografía**: Material Symbols & Font Awesome.
- **Fuentes**: Google Fonts (Public Sans / Inter).

## 🚀 Instalación y Configuración

1. **Clonar el Repositorio**:
   ```bash
   git clone https://github.com/Xylom/prestacorp.git
   ```

2. **Configurar el entorno**:
   - Asegúrate de tener un servidor local como **Laragon**, XAMPP o WAMP.
   - Importa el archivo `database.sql` en tu gestor de base de datos MySQL.

3. **Conexión a la Base de Datos**:
   - Edita el archivo `includes/db.php` con tus credenciales locales:
     ```php
     $host = 'localhost';
     $db   = 'prestacorp';
     $user = 'root';
     $pass = '';
     ```

4. **Acceso al Sistema**:
   - El usuario por defecto es: `admin@prestacorp.com`
   - La contraseña por defecto es: `password`

## 📱 Vista Móvil
El sistema está diseñado para sentirse como una aplicación nativa en dispositivos móviles, con una barra de navegación fija y acciones rápidas ergonómicas.

---
Desarrollado con ❤️ para la gestión financiera eficiente.
