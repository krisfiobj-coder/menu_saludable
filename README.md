# Healthy Living – Sistema Web de Planificación y Control de Menú Saludable

Aplicación web desarrollada en **PHP nativo, MySQL (MySQLi) y Bootstrap 5** para la organización de alimentación semanal, control calórico y estimación de presupuesto alimentario adaptado a Costa Rica.

**Desarrollado por:** Kristel Fiorella Benavides Jiménez  
**Repositorio:** https://github.com/krisfiobj-coder/menu_saludable

## Funcionalidades Implementadas

* **Planificación Semanal y Filtros Dinámicos:** Asignación de platillos por día de la semana (Lunes a Domingo) y categoría (Desayuno, Almuerzo, Cena, Snack), con validación automática para evitar platillos duplicados en un mismo día.
* **Control Calórico y Meta Nutricional:** Cálculo automático de calorías totales, promedio por platillo, barra de progreso respecto a la meta saludable diaria (2,000 kcal) y consejos nutricionales dinámicos.
* **Presupuesto Canasta Básica Costa Rica (₡):** Estimación automática del costo por platillo y presupuesto total del menú en colones costarricenses.
* **Lista de Compras Inteligente:** Consolidación automática de ingredientes requeridos según el menú activo, con desglose de precios unitarios y botón de exportación directa para WhatsApp.
* **Panel Administrativo Seguro (`admin.php` y `catalogo_admin.php`):** Autenticación mediante sesiones PHP, edición y eliminación de comidas programadas, y gestión CRUD del catálogo base de recetas saludables.

## Instalación Local (XAMPP)

1. Copiar la carpeta del proyecto dentro de `C:\xampp\htdocs\menu_saludable`.
2. Iniciar **Apache** y **MySQL** desde el panel de control de XAMPP.
3. Importar el script `.sql` incluido en el repositorio desde **phpMyAdmin**.
4. Acceder desde el navegador a `http://localhost/menu_saludable/index.php`.