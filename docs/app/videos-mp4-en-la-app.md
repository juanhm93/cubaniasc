# Videos MP4 de las figuras en la app (cambio de la API v1.1)

Qué cambió en el backend para que la app reproduzca los MP4 propios de las figuras, sin YouTube, y qué tiene que hacer `cubania_app` para usarlos. El contrato exacto sigue en [`docs/api/v1/openapi.yaml`](../api/v1/openapi.yaml) (versión 1.1.0). Las descargas y el modo sin conexión se explican en [`videos-de-figuras.md`](videos-de-figuras.md).

## Por qué no se veían los videos

No era una caché. La API v1 no entregaba los MP4:

- Las figuras del repaso (`figure-options`, `figures` y `selected_figures`) no traían el bloque `video`, así que para la app ninguna figura tenía MP4.
- `GET /level-contents` y `POST /level-contents/{id}/download-url` estaban documentados, pero no existían en el servidor y respondían 404.

Además, el repaso podía ofrecer figuras sin ningún video entre las opciones. Ahora estas solo se ofrecen cuando no hay suficientes con video.

## Qué cambió en el backend

| Cambio | Detalle |
|---|---|
| Figuras del repaso | `GET /review/sessions/{id}/figure-options`, `POST /review/sessions/{id}/figures` y `selected_figures` de la sesión ahora traen `sort_order` y el bloque `video`. |
| Nuevo `GET /api/v1/level-contents` | Lista las figuras del alumno con el estado de su MP4. |
| Nuevo `POST /api/v1/level-contents/{id}/download-url` | Devuelve la URL firmada del MP4, para descargarlo (`download`) o reproducirlo (`stream`). |
| Prioridad de figuras con video | Al armar las opciones del repaso, las figuras con YouTube o MP4 van primero. Siguen garantizadas al menos 2 del nivel actual cuando las hay. |

No hay un endpoint de video dentro de la sesión de repaso de la app: dentro del repaso se usa el mismo `download-url` con `purpose: stream`.

## La figura (`Figure`)

La misma forma en `/level-contents` y en todas las respuestas del repaso:

```json
{
  "id": 12,
  "level_id": 4,
  "level_name": "Básico 2",
  "name": "Dile que no",
  "description": "Salida lateral desde guapea.",
  "sort_order": 3,
  "video_url": "https://www.youtube.com/watch?v=dQw4w9WgXcQ",
  "youtube_video_id": "dQw4w9WgXcQ",
  "video": {
    "available": true,
    "size_bytes": 48211234,
    "duration_seconds": 74,
    "version": 3
  }
}
```

| Campo | Notas |
|---|---|
| `sort_order` | **Nuevo en el repaso.** Orden dentro de su nivel. |
| `video` | **Nuevo en el repaso.** Siempre viene, aunque la figura no tenga MP4. |
| `video.available` | `true` si hay un MP4 que se puede reproducir o descargar. |
| `video.size_bytes` | Tamaño exacto del archivo. `null` sin MP4. |
| `video.duration_seconds` | Aproximada. Puede ser `null` aunque haya MP4. |
| `video.version` | Entero que solo sube cuando el profesor sube, reemplaza o quita el MP4. `0` si nunca tuvo. |
| `video_url` / `youtube_video_id` | YouTube. Puede venir junto al MP4 o ser `null`. |

La URL del archivo nunca viene en la figura: se pide aparte.

## Endpoints

Todos con `Authorization: Bearer <token de la app>` y `Accept: application/json`.

### `GET /api/v1/level-contents`

Figuras del nivel actual y de los niveles anteriores que su curso incluye en el repaso. Vienen ordenadas por nivel (el actual primero, como `meta.levels`) y, dentro de cada nivel, por `sort_order`. Incluye las figuras sin MP4. Sin inscripción activa, `data` y `meta.levels` vienen vacíos y `meta.current_level_id` es `null`.

```json
{
  "data": [ { "...": "Figure" } ],
  "meta": {
    "current_level_id": 4,
    "levels": [
      { "id": 4, "name": "Básico 2", "slug": "basico-2", "sort_order": 2, "is_current": true },
      { "id": 3, "name": "Básico 1", "slug": "basico-1", "sort_order": 1, "is_current": false }
    ]
  }
}
```

### `POST /api/v1/level-contents/{id}/download-url`

Body opcional: `{"purpose": "stream"}` para reproducir o `{"purpose": "download"}` para guardar. Sin body se toma `download`.

```json
{
  "data": {
    "url": "https://ACCOUNT_ID.r2.cloudflarestorage.com/…&X-Amz-Signature=…",
    "expires_at": "2026-12-04T15:30:00-04:00",
    "size_bytes": 48211234,
    "version": 3,
    "filename": "dile-que-no-12-v3.mp4"
  }
}
```

| `purpose` | Vence a los | R2 responde con |
|---|---|---|
| `stream` | 60 minutos | `Content-Disposition: inline` |
| `download` | 30 minutos | `Content-Disposition: attachment` |

| Código | Qué significa | Qué hace la app |
|---|---|---|
| 403 | La figura no es de sus niveles, ya no tiene inscripción activa, o el token no es de la app. | Usar YouTube si hay; si no, mostrar que no está disponible. |
| 404 | La figura no existe, se borró o no tiene MP4. | Igual que 403. Volver a pedir la lista: el MP4 pudo haberse quitado. |
| 422 | `purpose` inválido. | Error de programación. |
| 429 | Más de 60 pedidos por minuto. | Esperar y reintentar. |
| 503 | El almacenamiento no está disponible. | Reintentar más tarde o usar YouTube. |

## Qué tiene que hacer la app

### 1. Modelo

- Agregar a `Figure` los campos `sortOrder` y `video` (`FigureVideo` con `available`, `sizeBytes`, `durationSeconds`, `version`).
- `size_bytes` y `duration_seconds` pueden ser `null`.
- Usar el mismo modelo para `/level-contents` y para el repaso.

### 2. Reproductor del repaso (paso `review_figures`)

Elegir la fuente en este orden:

1. **Copia local**: hay un archivo descargado con `versión == video.version`. Se reproduce con `video_player` desde el archivo.
2. **MP4 por streaming**: `video.available == true` y hay conexión. Pedir `POST /level-contents/{id}/download-url` con `{"purpose": "stream"}` **justo antes** de reproducir y pasar `data.url` a `VideoPlayerController.networkUrl`.
3. **YouTube**: `youtube_video_id` no es `null`.
4. **Sin video**: mostrar el nombre y la descripción de la figura, con un aviso de que aún no tiene video.

Reglas para la URL firmada:

- Pedirla **sin** el cliente Dio de la API. R2 es otro dominio: con `Authorization`, el header `Host` de Herd u otros headers propios, R2 rechaza la firma.
- No guardarla ni reutilizarla entre figuras o sesiones: pedir una nueva cada vez que se va a reproducir.
- Si el reproductor falla con 403 de R2 (URL vencida), pedir otra URL y volver a abrir el video en la misma posición.

### 3. No quedarse con datos viejos

Los datos del video se leen del servidor en cada petición, así que un video que el profesor agrega aparece en la siguiente respuesta. Para que la app lo muestre:

- Al entrar al paso `review_figures`, o al retomar la sesión, usar `selected_figures` de `GET /review/sessions/{id}`. No usar una copia de las figuras guardada en memoria o en disco desde antes.
- Volver a pedir `GET /level-contents` al abrir la pantalla de figuras (y con pull-to-refresh). Si la app guarda la lista para el modo sin conexión, usarla solo cuando no hay red.
- Si `download-url` responde 404, volver a pedir la lista: el MP4 pudo haberse quitado.

Las **opciones** del repaso se guardan la primera vez que se piden en el día: recargar devuelve las mismas figuras. Una figura nueva que el profesor agrega a un nivel entra en las opciones del día siguiente. El video de una figura que ya estaba entre las opciones sí aparece en cuanto se vuelve a pedir la sesión.

### 4. Descargas y modo sin conexión

Sin cambios respecto a [`videos-de-figuras.md`](videos-de-figuras.md): índice local por `level_content_id` y `version`, descarga en segundo plano con `purpose: download` y validación del tamaño con `size_bytes`. Ahora esos endpoints existen.

## Lista de verificación

- [ ] `Figure` parsea `sort_order` y `video` (con nulos) en el repaso y en `/level-contents`.
- [ ] El reproductor del repaso usa el MP4 cuando `video.available` es `true`, sin depender de YouTube.
- [ ] La URL firmada se pide justo antes de reproducir, con un cliente HTTP sin los headers de la API.
- [ ] Una URL vencida (403 de R2) se renueva sin que el alumno pierda la posición.
- [ ] Una figura sin video muestra un aviso en lugar de un reproductor vacío.
- [ ] Las figuras del repaso salen de `GET /review/sessions/{id}`, no de una copia vieja.
- [ ] 403, 404 y 503 de `download-url` caen a YouTube o al aviso de "sin video".

## Probar contra staging o local

```bash
# Token de la app: POST /api/v1/auth/request-code y luego /api/v1/auth/verify-code.
TOKEN="..."
BASE="https://cubania.purphura.com/api/v1"

# Figuras del alumno con el estado de su MP4
curl -s -H "Authorization: Bearer $TOKEN" -H "Accept: application/json" "$BASE/level-contents"

# URL para reproducir el MP4 de la figura 12
curl -s -X POST -H "Authorization: Bearer $TOKEN" -H "Accept: application/json" \
  -H "Content-Type: application/json" -d '{"purpose":"stream"}' \
  "$BASE/level-contents/12/download-url"

# Abrir data.url sin headers: tiene que responder 200 (o 206 con Range) y video/mp4
curl -sI "PEGAR_AQUI_DATA_URL"
```

Respuestas de ejemplo para fixtures: [`level-contents.json`](../api/v1/examples/level-contents.json) y [`level-content-download-url.json`](../api/v1/examples/level-content-download-url.json). Un test del backend comprueba que tienen la misma estructura que las respuestas reales.
