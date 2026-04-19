# Arquitectura Frontend: Framed Workspace (Dark Obsidian)

**Fecha Documento:** Abril 2026  
**Objetivo:** Establecer el estándar visual y la estructura anatómica fundamental del Frontend para garantizar la coherencia visual en todos los módulos operativos (Caja, Estadías, Reservas, Habitaciones).

---

## 1. Concepto Core: "Framed Workspace" (Espacio de Trabajo Enmarcado)

A diferencia de las aplicaciones web tradicionales que extienden el contenido de borde a borde (edge-to-edge), HostalApp utiliza un paradigma **Framed Workspace**. 

**¿Qué significa en la práctica?**
- El navegador actúa como un "Canvas" negro mate profundo (`bg-black` o `#000000`).
- La aplicación "flota" o se enmarca dentro de este canvas con paddings consistentes (`md:p-3`), dándole la estética de un software nativo, un panel de control o un monitor táctil (como los cajeros POS físicos).
- El contenedor principal hereda bordes redondeados (`md:rounded-xl`) y un contorno fino (`border-hostal-border`).

## 2. Paleta de Colores: Obsidian & Electric Blue

Se ha integrado el Framework visual de Tailwind CSS, personalizando los tokens bajo la familia `zinc`, optimizados para fatiga visual cero en turnos nocturnos de 12 horas.

| Token CSS | Hexadecimal (Dark) | Equivalente UI y Uso Funcional |
|-----------|------------------|---------------------------------|
| `--bodybg`| `#000000`        | El abismo visual. Canvas externo o marco. |
| `--bg`    | `#09090b`        | Fondo principal del panel central. |
| `--surface`| `#18181b`       | Tarjetas (Cards), modales y menú lateral. |
| `--border`| `#27272a`        | Divisores de secciones y matrices de tablas. |
| `--elevated`| `#3f3f46`      | Elementos con hover o dropdowns. |

### 2.1 Colores Semánticos (Estados)
* **`hostal-primary`** (`#2563eb`): Botones de acción, enlaces.
* **`hostal-success`** (`#22c55e`): Caja abierta, checkout limpio, habitación disponible.
* **`hostal-danger`** (`#ef4444`): Descuadres de caja, alertas, eliminar.
* **`hostal-warning`** (`#f59e0b`): Limpiezas pendientes, deudas no críticas.
* **`hostal-info`** (`#8b5cf6`): Mantenimientos técnicos.

## 3. Disposición del Layout (app.blade.php)

El componente maestro es la rejilla principal. Todo el sistema hereda de `@extends('layouts.app')`.

1. **Sidebar Navigation (Panel Lateral Izquierdo):**
   - Menú jerárquico.
   - En pantallas Desktop posee ocultamiento de barra de desplazamiento (`scrollbar-width: none`) que solo aparece al hacer un *hover* encima para mantener la limpieza.
   - Es colapsable, convirtiéndose en íconos compactos para maximizar la visibilidad de tablas financieras gigantes.

2. **Área Principal de Contenido (Main Workspace):**
   - La caja interior `<main>` ostenta un `overflow-hidden` nativo, garantizando que el scroll principal ocurra **por dentro de la aplicación** (en su propio `div` interior) y *no a través de todo el navegador del usuario*.
   - Se utilizan etiquetas estandarizadas `@yield('header')`, `@yield('actions')` para poblar el Topbar (la barra de título universal), y `@yield('content')` para los componentes interactivos.

## 4. Tipografía "Plus Jakarta Sans"

Se importó `@fontsource/plus-jakarta-sans` porque ofrece contornos geométricos nítidos. En paneles donde abundan números y celdas cerradas, esta tipografía evita las ambigüedades numéricas (el '0' vs la 'O', o el '1' vs la 'l').

## 5. Diseño Componentizado Modular

Para nutrir el *"Framed Workspace"*, el ecosistema Blade se basa en directivas reutilizables:

- `<x-card>`: Todas las subdivisiones de información. Utiliza `bg-hostal-surface border border-hostal-border`. 
- `<x-button>`: Normaliza el grosor y reacciones a pulsaciones físicas.
- `<x-badge>`: Muestra estados visuales rápidamente, por ejemplo: ` <x-badge variant="success">ACTIVA</x-badge>`
- `<x-stat-card>`: Para los paneles numéricos financieros.

## 6. Manejo Sensible del Efecto Hover (Transiciones)

Todas las animaciones o efectos "fade" en transiciones de fondo y bordes están declaradas en `app.css` cuidando anularlas de un tirón si el sistema cambia brutalmente del tema Oscuro al Claro, evitando "flashes" epileptiformes o que ciegue temporalmente al operador.
