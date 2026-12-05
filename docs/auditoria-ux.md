# Auditoría de UX y accesibilidad (spec 012)

Evaluación de la aplicación con las **10 heurísticas de Nielsen** y con **WCAG 2.2 nivel AA**. Los hallazgos se corrigieron en la misma spec.

## Método y alcance

| Capa | Cómo se verifica | Dónde queda |
|---|---|---|
| Estructura accesible (idioma, `h1` único enfocable, enlace de salto, etiquetas, tablas, nombres de controles, imágenes, sin manejadores en línea, ids únicos) | **Automática**: `tests/Support/HtmlAudit.php` recorre el HTML de cada pantalla | `tests/Feature/AccessibilityAuditTest.php` |
| Cobertura de rutas | **Automática**: falla si aparece una ruta GET sin auditar o sin motivo de exclusión | `AccessibilityAuditTest` |
| Contraste de color | **Automática** sobre la paleta usada (cálculo WCAG) | `tests/Unit/ContrastTest.php` |
| Resumen de errores, estados vacíos, páginas de error | **Automática** | `tests/Feature/UxFeedbackTest.php` |
| Orden de foco, foco visible en pantalla, lector de pantalla, zoom al 200 % | **Manual**: lista de la sección 4 | Este documento |

La auditoría automática recorre 40 pantallas como Superadmin (y las de interesados como gerente asignado), más las del gerente, la página 403 y la 404.

## 1. Evaluación heurística de Nielsen

Gravedad: **Crítica** (impide completar una tarea), **Alta**, **Media**, **Baja**.

| # | Heurística | Hallazgo | Gravedad | Pantalla | Corrección / estado |
|---|---|---|---|---|---|
| 1 | Visibilidad del estado del sistema | El indicador guiado de fases y los semáforos del CMI ya muestran dónde está el proyecto y por qué. Sin hallazgo. | — | `/proyectos/{id}`, `/proyectos/{id}/cmi` | Conforme |
| 2 | Relación con el mundo real | Vocabulario PMBOK en español (fases, dominios, línea base, valor ganado). Los códigos internos no se muestran. Se detectó que el código `posible_duplicado` podía aparecer en pantalla al agrupar errores. | Media | Interesados | Corregido: el resumen de errores omite el campo técnico `confirm_duplicate` |
| 3 | Control y libertad del usuario | Las acciones destructivas usan `<dialog>` nativo con «Cancelar» enfocado. Los pasos de fase se pueden rechazar con motivo. | — | Varias | Conforme |
| 4 | Consistencia y estándares | Un solo diseño base (`layouts/app.blade.php`), los mismos componentes de campo y los mismos botones. | — | Todas | Conforme |
| 5 | Prevención de errores | Bloqueo optimista del acta, condiciones de cierre, avisos de posible duplicado de interesados, barrera de aprobación. | — | Acta, interesados, cierre | Conforme |
| 6 | Reconocer en lugar de recordar | Los estados vacíos explican qué falta y qué hacer (proyectos, lecciones, portafolio, auditoría). | — | Listas | Conforme (verificado en `UxFeedbackTest`) |
| 7 | Flexibilidad y eficiencia | Filtros combinados en el portafolio y en la auditoría; exportación a PDF y Excel del CMI. | — | `/proyectos`, `/cmi` | Conforme |
| 8 | Diseño estético y minimalista | Una acción principal por pantalla; información secundaria en `slate-700` o más oscuro. | — | Todas | Conforme |
| 9 | Ayuda para reconocer, diagnosticar y recuperarse de errores | **No había resumen de errores**: tras un envío inválido el usuario tenía que buscar cada mensaje. | Alta | Todos los formularios | **Corregido**: componente `x-error-summary` en el layout, con enlaces a cada campo y foco automático (`resources/js/app.js`) |
| 9 | (idem) | **Solo existía la página 403**: un 404, 419, 500 o 503 mostraba la pantalla genérica sin navegación. | Alta | Errores | **Corregido**: `resources/views/errors/{404,419,500,503}.blade.php`, en español, con salida clara |
| 9 | (idem) | **Error 500 en Ejecución** con un plan cuyo equipo no tenía rol (`Undefined array key "role"`), detectado por la auditoría con datos de demostración. | Crítica | `/proyectos/{id}/ejecucion` | **Corregido**: los datos de demostración incluyen rol, dedicación y tarifa; la auditoría ya recorre la pantalla |
| 10 | Ayuda y documentación | No existía guía de uso. | Media | — | **Corregido**: `docs/guia-superadmin.md` y `docs/guia-gerente.md` |

## 2. Hallazgos de WCAG 2.2 AA

| Criterio | Hallazgo | Gravedad | Corrección / estado |
|---|---|---|---|
| 1.3.1 Información y relaciones | Estructura verificada en todas las pantallas (un `h1`, etiquetas, `caption` y `scope`). | — | Conforme (automático) |
| 1.4.3 Contraste mínimo | Todo el texto de la paleta cumple 4.5:1 (el más bajo es el error `rose-700`, 6.3:1). | — | Conforme (`ContrastTest`) |
| 1.4.11 Contraste de componentes no textuales | **El borde de los campos (`slate-400`) daba 2.6:1**, por debajo de 3:1. | Alta | **Corregido**: 31 vistas pasan a `slate-500` (4.8:1). Una prueba impide reintroducir `slate-400` |
| 2.4.1 Saltar bloques | Enlace «Saltar al contenido principal» en todas las páginas. | — | Conforme (automático) |
| 2.4.2 Título de la página | Todas tienen `<title>` no vacío. | — | Conforme (automático) |
| 2.4.7 Foco visible / 2.4.11 Foco no oculto | Contorno de 3 px `blue-700` (6.7:1 sobre blanco) en enlaces, botones y campos. | — | Conforme por CSS; ver lista manual |
| 3.1.1 Idioma de la página | `lang="es"` en el layout y en las páginas de error. | — | Conforme (automático) |
| 3.3.1 Identificación de errores / 3.3.3 Sugerencia | Antes sin resumen (ver heurística 9). | Alta | **Corregido** |
| 4.1.2 Nombre, función, valor | Todos los enlaces y botones tienen nombre accesible. | — | Conforme (automático) |
| 4.1.3 Mensajes de estado | El resumen de errores usa `role="alert"`; los mensajes de éxito, `role="status"`. | — | Conforme |

## 3. Resumen de hallazgos

| Gravedad | Encontrados | Corregidos |
|---|---|---|
| Crítica | 1 | 1 |
| Alta | 4 | 4 |
| Media | 2 | 2 |
| Baja | 0 | 0 |

## 4. Lista manual (requiere navegador)

Estas comprobaciones **no se pueden automatizar** en el HTML y deben repetirse antes de cada entrega. Marca cada fila con la fecha y quién la revisó.

| Comprobación | Cómo | Resultado |
|---|---|---|
| Navegación solo con teclado: se alcanza todo control en orden lógico y sin trampas | `Tab` y `Mayús+Tab` en `/login`, `/proyectos`, un formulario y el tablero de Ejecución | Pendiente de revisión humana |
| Foco visible sobre fondos claros y oscuros | Recorrer con `Tab` y comprobar el contorno | Pendiente de revisión humana |
| Enlace de salto visible al recibir foco | `Tab` desde la carga de la página | Pendiente de revisión humana |
| Tras un envío con errores el foco va al resumen y el lector lo anuncia | Enviar `/login` vacío con NVDA o VoiceOver | Pendiente de revisión humana |
| Diálogo de confirmación: foco en «Cancelar», `Esc` cierra, el foco vuelve al botón | Probar una acción destructiva | Pendiente de revisión humana |
| Zoom al 200 % y reflujo a 320 px sin pérdida de contenido (1.4.4, 1.4.10) | Ampliar en el navegador | Pendiente de revisión humana |
| Matriz de interesados y Gantt comprensibles con lector de pantalla (tabla equivalente) | Leer con lector | Pendiente de revisión humana |

Lo que se afirma como conforme arriba es lo que verifican las pruebas automáticas y el cálculo de contraste. Las filas de esta sección están **sin revisar por una persona**: no se declaran conformes hasta que alguien las complete.

## 5. Cómo repetir la auditoría

```bash
docker compose exec -T -u 1000:1000 -e HOME=/tmp app ./vendor/bin/pest tests/Feature/AccessibilityAuditTest.php tests/Unit/ContrastTest.php tests/Feature/UxFeedbackTest.php
```

Al añadir una pantalla GET nueva, la prueba de cobertura de rutas falla hasta que se incluya en `auditTargets()` o se excluya con motivo en `AUDIT_EXCLUDED_ROUTES`.
