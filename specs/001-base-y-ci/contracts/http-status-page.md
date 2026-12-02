# Contrato HTTP: Página de Estado y Healthcheck

**Feature Branch**: `001-base-y-ci` | **Date**: 2026-12-02

## 1. Endpoints expuestos

| Método | Ruta | Formato | Propósito |
|---|---|---|---|
| `GET` | `/` | `text/html; charset=UTF-8` | Página principal pública de estado del sistema en español. |
| `GET` | `/estado` | `text/html; charset=UTF-8` | Alias semántico en español que renderiza la misma vista de estado. |
| `GET` | `/health` | `application/json` | Endpoint estructurado para *healthchecks* de Docker/CI y futura integración de observabilidad (spec `011`). |

---

## 2. Códigos de estado y respuestas

### 2.1 Escenario operativo (`application = ok` y `mongodb = ok`)

- **Código HTTP**: `200 OK`
- **Vista HTML (`/` y `/estado`)**:
  - Muestra distintivo textual e iconográfico de estado **"Sistema operativo"** (no depender únicamente del color).
  - Lista ambos componentes con su estado: **Aplicación web** (`Operativa`) y **Almacenamiento (MongoDB)** (`Disponible`, con latencia en ms).
  - Muestra la versión de la aplicación, entorno activo y marca temporal de verificación.
- **Respuesta JSON (`/health`)**:

```json
{
  "status": "operational",
  "checked_at": "2026-12-02T17:30:00Z",
  "version": "0.1.0",
  "environment": "local",
  "checks": {
    "application": {
      "status": "ok",
      "message": "Aplicación operativa."
    },
    "mongodb": {
      "status": "ok",
      "message": "Conexión verificada correctamente.",
      "latency_ms": 4
    }
  }
}
```

### 2.2 Escenario degradado (`mongodb = error`)

- **Código HTTP**: `503 Service Unavailable`
- **Vista HTML (`/` y `/estado`)**:
  - Renderiza la página completa en español (sin pantalla de error genérica ni volcados de pila) con el distintivo **"Estado degradado"**.
  - Muestra **Aplicación web** (`Operativa`) y **Almacenamiento (MongoDB)** (`No disponible`) con mensaje seguro: `"No se pudo establecer conexión con el almacenamiento en este momento."`.
- **Respuesta JSON (`/health`)**:

```json
{
  "status": "degraded",
  "checked_at": "2026-12-02T17:31:00Z",
  "version": "0.1.0",
  "environment": "local",
  "checks": {
    "application": {
      "status": "ok",
      "message": "Aplicación operativa."
    },
    "mongodb": {
      "status": "error",
      "message": "No se pudo establecer conexión con el almacenamiento en este momento.",
      "latency_ms": null
    }
  }
}
```

---

## 3. Requisitos de accesibilidad (WCAG 2.2 AA) y seguridad

- **Idioma y estructura**: `<html lang="es">`, regiones semánticas `<header>`, `<main>` y `<footer>`, enlace de salto al contenido principal y jerarquía lógica de encabezados (`<h1>` único para el título de la página, `<h2>` para secciones).
- **Contraste y color**: relación de contraste mínima `4.5:1` en texto normal y `3:1` en texto grande o componentes de interfaz; todo indicador de estado comunica su significado mediante texto explícito e ícono/etiqueta además del color.
- **Teclado y foco**: todos los elementos interactivos (enlace de salto, botón de actualizar estado) son alcanzables mediante teclado y exhiben indicador de foco visible (`focus-visible`).
- **Diseño *responsive***: usable sin desplazamiento horizontal en escritorio (`>= 1280px`) y tableta (`>= 768px`).
- **Seguridad**: PROHIBIDO incluir en HTML o JSON mensajes de excepción crudos, cadenas de conexión (`mongodb://...`), credenciales, rutas de archivos del servidor o variables de entorno sensibles.
