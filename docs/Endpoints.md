# Rutas de la API

| Ruta            | Método | Descripción                                                         |
| --------------- | ------ | ------------------------------------------------------------------- |
| /fuentes/{slug} | GET    | Listar árboles de una fuente                                        |
| /especies       | GET    | Listar especies                                                     |
| /arboles        | GET    | Listar árboles                                                      |
| /arboles/{id}   | GET    | Mostrar los detalles de un árbol                                    |
| /usuarios       | POST   | Obtener la fuente de un usuario y abrir una sesión de censista      |
| /arboles (POST) | POST   | Agregar un nuevo árbol (requiere sesión de censista)                |
| /aportes        | POST   | Agregar un nuevo aporte                                             |
| /sesion         | DELETE | Cerrar la sesión de censista del navegador                          |
| /errores        | POST   | Registrar errores del cliente (requiere sesión de censista)         |
| /identificar    | POST   | Identificar una especie a partir de fotos usando la API de PlantNet |

- Las rutas que devuelven datos responden en formato `application/json`.
- Las rutas `POST` esperan el cuerpo de la petición en formato `multipart/form-data`.

### Sesión de censista

`POST /usuarios` abre una sesión con la cookie `__Host-arbolado_sesion` (`HttpOnly; Secure; SameSite=Lax; Path=/`), que `POST /arboles` exige en lugar de un captcha. El cliente la manda con `credentials: 'include'` (CORS con `supports_credentials`).

- La cookie guarda un token aleatorio; la base (`sesiones_censistas`) guarda solo su hash SHA-256.
- Vence a los 7 días sin un envío aceptado, y a los 30 días como máximo. Sin "Recordar datos" (`remember=0`) vence a la hora, y la cookie no lleva `Max-Age`.
- Una sola por navegador: validar otro código reemplaza la sesión de la cookie.
- `POST /arboles`, `DELETE /sesion` y `POST /errores` responden `403` a un `Origin` que no esté en `allowed_origins` de `config/cors.php`.

### Rutas de administración

| Ruta                                 | Método | Descripción                                               |
| ------------------------------------ | ------ | --------------------------------------------------------- |
| /admin/aportes/pendientes            | GET    | Listar aportes pendientes de revisión agrupados por fuente |
| /admin/aportes/{id}/aprobar          | POST   | Aprobar un aporte (queda pendiente de finalizar)          |
| /admin/aportes/{id}/rechazar         | POST   | Rechazar un aporte (queda pendiente de finalizar)         |
| /admin/fuentes/{fuenteId}/revision   | GET    | Vista previa de la revisión de una fuente                 |
| /admin/fuentes/{fuenteId}/finalizar  | POST   | Publicar las decisiones y notificar al colaborador        |

Ver [Rutas de administración](#rutas-de-administración-1).

---

## `GET /fuentes/{slug}`

Retorna los árboles de una fuente.

### Parámetros de ruta

| Parámetro | Tipo   | Requerido | Descripción                             |
| --------- | ------ | --------- | --------------------------------------- |
| `slug`    | string | Sí        | Identificador único (slug) de la fuente |

### Respuesta exitosa — `200 OK`

```ts
type Tree = {
    id: number;
    lat: string;
    lng: string;
    species: number;
};

type Response = Tree[];
```

### Códigos de estado

| Código | Descripción                                 |
| ------ | ------------------------------------------- |
| `200`  | Éxito. Devuelve el arreglo de árboles       |
| `404`  | No existe una fuente con el `slug` indicado |

---

## `GET /especies`

Devuelve un listado de especies disponibles en el sistema.
Los campos nulos, vacíos o con valor `0` son omitidos de cada objeto.

### Parámetros de consulta

| Parámetro     | Requerido | Descripción                                                    |
| ------------- | --------- | -------------------------------------------------------------- |
| `comestibles` | No        | Si se incluye, se retornan únicamente las especies comestibles |

### Respuesta exitosa — `200 OK`

```ts
type Species = {
    id: number;
    nombre_cientifico: string;
    nombre_comun?: string;
    url?: string;
    icono?: string;
    color?: string;
    comestible?: string;
    medicinal?: string;
};

type Response = Species[];
```

### Códigos de estado

| Código | Descripción                            |
| ------ | -------------------------------------- |
| `200`  | Éxito. Devuelve el arreglo de especies |

---

## `GET /arboles`

Devuelve un listado de árboles disponibles en el sistema.

### Parámetros de consulta

| Parámetro     | Requerido | Descripción                                                                                 |
| ------------- | --------- | ------------------------------------------------------------------------------------------- |
| `comestibles` | No        | Si se incluye, se retornan únicamente los árboles comestibles                               |
| `fecha`       | No        | Si se incluye, se retornan únicamente los árboles actualizados después de la fecha indicada |

### Respuesta exitosa — `200 OK`

```ts
type Tree = {
    id: number;
    lat: string;
    lng: string;
    species: number;
    deleted: string;
};

type Response = Tree[];
```

### Códigos de estado

| Código | Descripción                           |
| ------ | ------------------------------------- |
| `200`  | Éxito. Devuelve el arreglo de árboles |

---

## `GET /arboles/{id}`

Devuelve los detalles completos de un árbol específico, incluyendo su especie, familia, tipo y registros asociados.

### Parámetros de ruta

| Parámetro | Tipo    | Requerido | Descripción                   |
| --------- | ------- | --------- | ----------------------------- |
| `id`      | integer | Sí        | Identificador único del árbol |

### Respuesta exitosa — `200 OK`

```ts
type Source = {
    id: number
    nombre: string
    descripcion: string
    facebook?: string
    instagram?: string
    twitter?: string
    url?: string
}

type Record = {
    id: number
    altura?: string
    diametro_a_p?: string
    inclinacion?: string
    fecha_creacion: string
    estado_fitosanitario?: string
    etapa_desarrollo?: string
    source: Source
}

type Response = {
    id: number
    calle?: string
    calle_altura?: string
    espacio_verde?: string
    streetview?: string
    lat: number
    lng: number
    species: {
        id: number
        nombre_cientifico: string
        nombre_comun: string
        origen: string
        procedencia_exotica?: string
        icono: string
        url?: string
        family: { id: number familia: string }
        type: { id: number tipo: string }
    }
    records: Record[]
}
```

### Códigos de estado

| Código | Descripción                               |
| ------ | ----------------------------------------- |
| `200`  | Éxito. Devuelve el objeto árbol           |
| `404`  | No existe un árbol con el `id` indicado   |
| `422`  | El parámetro `id` no superó la validación |

---

## `POST /usuarios`

Determina a qué fuente pertenece un usuario a partir de su código y abre una [sesión de censista](#sesión-de-censista). Límite: 10 intentos por minuto y 50 por hora por IP.

### Cuerpo de la petición

| Campo      | Tipo    | Requerido | Descripción                                                                                  |
| ---------- | ------- | --------- | -------------------------------------------------------------------------------------------- |
| `code`     | string  | Sí        | Código de identificación del usuario                                                         |
| `captcha`  | string  | Sí        | Token de verificación captcha                                                                |
| `remember` | boolean | No        | Si el usuario eligió "Recordar datos". `0` abre una sesión de una hora. Por defecto `1`       |

### Respuesta exitosa — `200 OK`

Con la cookie de sesión (`Set-Cookie: __Host-arbolado_sesion=...`).

```ts
type Response = {
    slug: string;
    lat: number | null;
    lng: number | null;
};
```

### Códigos de estado

| Código | Descripción                                                   |
| ------ | ------------------------------------------------------------- |
| `200`  | Éxito. Devuelve la fuente del usuario y abre la sesión        |
| `404`  | No existe un usuario con el `code` indicado                   |
| `422`  | Algún campo del cuerpo no superó la validación                |
| `429`  | Demasiados intentos. Incluye `Retry-After` en segundos        |

---

## `POST /arboles`

Agrega un nuevo árbol al sistema. Requiere una [sesión de censista](#sesión-de-censista) del usuario del `code`: si no la hay, responde `401` antes de validar los campos, y el cliente vuelve a validar el código con `POST /usuarios`. Límite: 60 envíos por minuto por sesión.

Un envío repetido con el mismo `uuid` responde `200` sin crear otro árbol ni mandar otro email.

### Cuerpo de la petición

| Campo            | Tipo   | Requerido | Descripción                                                               |
| ---------------- | ------ | --------- | ------------------------------------------------------------------------- |
| `uuid`           | string | Sí        | UUID generado por el cliente al cargar el árbol. Clave de idempotencia    |
| `code`           | string | Sí        | Código del usuario que registra el árbol: el de la sesión                 |
| `coordinates`    | string | Sí        | Coordenadas geográficas en formato `latitud,longitud` (ej. `-34.6,-58.4`) |
| `species`        | string | No\*      | Nombre de la especie del árbol. Requerido si no se provee `speciesUrl`    |
| `speciesUrl`     | string | No\*      | Slug identificador de la especie. Requerido si no se provee `species`     |
| `block`          | string | Sí        | Manzana o bloque donde se encuentra el árbol                              |
| `orientation`    | string | Sí        | Orientación o frente del árbol respecto a la vía pública                  |
| `height`         | string | No        | Altura del árbol                                                          |
| `diameterTrunk`  | string | No        | Diámetro del tronco del árbol                                             |
| `diameterCanopy` | string | No        | Diámetro de la copa del árbol                                             |
| `inclination`    | string | No        | Inclinación del árbol                                                     |
| `health`         | string | No        | Estado fitosanitario del árbol                                            |
| `development`    | string | No        | Estado de desarrollo del árbol                                            |
| `notes`          | string | No        | Observaciones o notas adicionales sobre el árbol                          |

_\* Al menos uno de los dos es requerido._

### Respuesta exitosa — `200 OK`

```ts
type Response = {}; // Objeto JSON vacío
```

### Códigos de estado

| Código | Descripción                                                                   |
| ------ | ----------------------------------------------------------------------------- |
| `200`  | Éxito. El árbol fue creado, o ya existía con ese `uuid`                       |
| `401`  | No hay una sesión vigente, o el `code` no es el del usuario de la sesión       |
| `403`  | El `Origin` no está permitido                                                 |
| `404`  | El `speciesUrl` fue provisto pero no se encontró ninguna especie con ese slug |
| `409`  | Otro usuario ya envió un árbol con ese `uuid`                                 |
| `422`  | Algún campo del cuerpo no superó la validación                                |
| `429`  | Demasiados envíos. Incluye `Retry-After` en segundos                          |

---

## `POST /aportes`

Agrega un nuevo aporte (árbol pendiente de aprobación por un administrador). Un envío repetido con el mismo `uuid` responde `200` sin crear otro aporte ni mandar otros emails.

### Cuerpo de la petición

| Campo            | Tipo   | Requerido | Descripción                                                               |
| ---------------- | ------ | --------- | ------------------------------------------------------------------------- |
| `uuid`           | string | Sí        | UUID generado por el cliente al cargar el árbol. Clave de idempotencia    |
| `email`          | string | Sí        | Correo electrónico del contribuyente                                      |
| `name`           | string | Sí        | Nombre del contribuyente                                                  |
| `coordinates`    | string | Sí        | Coordenadas geográficas en formato `latitud,longitud` (ej. `-34.6,-58.4`) |
| `species`        | string | No\*      | Nombre de la especie del árbol. Requerido si no se provee `speciesUrl`. Máximo 255 caracteres |
| `speciesUrl`     | string | No\*      | Slug identificador de la especie. Requerido si no se provee `species`     |
| `captcha`        | string | Sí        | Token de verificación captcha                                             |
| `website`        | string | No        | Sitio web del contribuyente                                               |
| `height`         | string | No        | Altura del árbol                                                          |
| `diameterTrunk`  | string | No        | Diámetro del tronco del árbol                                             |
| `diameterCanopy` | string | No        | Diámetro de la copa del árbol                                             |
| `inclination`    | string | No        | Inclinación del árbol                                                     |
| `health`         | string | No        | Estado fitosanitario del árbol. Máximo 255 caracteres |
| `development`    | string | No        | Estado de desarrollo del árbol. Máximo 255 caracteres |
| `notes`          | string | No        | Observaciones o notas adicionales sobre el árbol                          |

_\* Al menos uno de los dos es requerido._

### Respuesta exitosa — `200 OK`

```ts
type Response = {}; // Objeto JSON vacío
```

### Códigos de estado

| Código | Descripción                                                                   |
| ------ | ----------------------------------------------------------------------------- |
| `200`  | Éxito. El aporte fue registrado y queda pendiente de aprobación, o ya existía con ese `uuid` |
| `404`  | El `speciesUrl` fue provisto pero no se encontró ninguna especie con ese slug |
| `409`  | El `email` pertenece a una fuente censista (`{"error": "census_source"}`): debe cargar el árbol con su código |
| `422`  | Algún campo del cuerpo no superó la validación                                |

---

## `DELETE /sesion`

Cierra la [sesión de censista](#sesión-de-censista) del navegador: la borra y vence la cookie (`Max-Age=0`). El cliente la llama al terminar cada envío sin "Recordar datos" y cuando el usuario desmarca esa opción.

### Respuesta exitosa — `204 No Content`

También si no había sesión.

### Códigos de estado

| Código | Descripción                    |
| ------ | ------------------------------ |
| `204`  | Éxito                          |
| `403`  | El `Origin` no está permitido  |

---

## `POST /errores`

Registra errores que ocurrieron en el navegador de un censista, en el log `cliente` (`storage/logs/cliente-AAAA-MM-DD.log`, se guardan 30 días o `LOG_CLIENTE_DAYS`). Cada línea lleva el `usuario_id` de la sesión y el `User-Agent` del pedido.

Exige una [sesión de censista](#sesión-de-censista) vigente, sin el `code` (cualquier sesión alcanza), y no la renueva. Se limita a 10 pedidos por minuto por cookie.

### Cuerpo de la petición

En formato `application/json`, a diferencia de las demás rutas `POST`: manda varios errores juntos.

```ts
type Body = {
    errores: {          // Entre 1 y 20
        mensaje: string;   // Hasta 1000 caracteres
        stack?: string;    // Hasta 5000 caracteres
        url?: string;      // Ruta de la página donde ocurrió, hasta 500 caracteres
        fecha?: string;    // Cuándo ocurrió (ISO 8601): pudo ser sin conexión, mucho antes del pedido
        veces?: number;    // Cuántas veces ocurrió el mismo error
    }[];
};
```

### Respuesta exitosa — `204 No Content`

### Códigos de estado

| Código | Descripción                                    |
| ------ | ---------------------------------------------- |
| `204`  | Éxito                                          |
| `401`  | No hay una sesión de censista vigente          |
| `403`  | El `Origin` no está permitido                  |
| `422`  | Algún campo del cuerpo no superó la validación |
| `429`  | Demasiados pedidos                             |

---

## `POST /identificar`

Envía fotos de un árbol a la API de PlantNet para identificar su especie.

### Cuerpo de la petición

| Campo     | Tipo   | Requerido | Descripción                               |
| --------- | ------ | --------- | ----------------------------------------- |
| `captcha` | string | Sí        | Token de verificación captcha             |
| `images`  | File[] | Sí        | Lista de imágenes del árbol a identificar |

### Respuesta exitosa — `200 OK`

```ts
type Response = PlantNetResponse; // https://my.plantnet.org/doc/api/identify
```

### Códigos de estado

| Código | Descripción                                    |
| ------ | ---------------------------------------------- |
| `200`  | Éxito. Devuelve la respuesta de PlantNet       |
| `422`  | Algún campo del cuerpo no superó la validación |

---

# Rutas de administración

Todas las rutas bajo `/admin` requieren el encabezado `Authorization: Bearer <token>`, donde `<token>` es el valor de la variable de entorno `ADMIN_API_TOKEN`. Si el token falta o es incorrecto responden `401` con `{ "message": "Acceso no autorizado" }`.

### Estados de un aporte (`cargado`)

| Valor  | Significado                                      |
| ------ | ------------------------------------------------ |
| `null` | Pendiente de revisión                            |
| `-1`   | Aprobado, pendiente de finalizar                 |
| `-2`   | Rechazado, pendiente de finalizar                |
| `1`    | Aprobado y publicado (se creó el árbol)          |
| `2`    | Rechazado y notificado                           |

El flujo es: aprobar/rechazar cada aporte (`null` → `-1`/`-2`), consultar la vista previa de la fuente y finalizar (`-1` → `1`, `-2` → `2`). Un aporte en `-1` o `-2` puede volver a aprobarse o rechazarse antes de finalizar.

---

## `GET /admin/aportes/pendientes`

Lista los aportes en estado `null`, `-1` o `-2`, agrupados por fuente.

### Respuesta exitosa — `200 OK`

```ts
type Response = {
  total_pendientes: number; // Aportes en estado null
  total_aportes: number;
  total_fuentes: number;
  fuentes: {
    fuente_id: number;
    nombre: string | null;
    slug: string | null;
    cantidad_pendientes: number;
    cantidad_aprobados_sin_notificar: number;
    cantidad_rechazados_sin_notificar: number;
    aportes: Aporte[]; // Incluye las relaciones source y species
  }[];
};
```

---

## `POST /admin/aportes/{id}/aprobar`

Aprueba un aporte, guardando los datos corregidos por el administrador. El aporte pasa a `cargado = -1`.

### Parámetros de ruta

| Parámetro | Tipo    | Requerido | Descripción      |
| --------- | ------- | --------- | ---------------- |
| `id`      | integer | Sí        | ID del aporte    |

### Cuerpo de la petición

| Campo                  | Tipo    | Requerido | Descripción                         |
| ---------------------- | ------- | --------- | ----------------------------------- |
| `lat`                  | number  | Sí        | Latitud (entre -90 y 90)            |
| `lng`                  | number  | Sí        | Longitud (entre -180 y 180)         |
| `especie_id`           | integer | Sí        | ID de una especie existente         |
| `altura`               | number  | No        | Altura del árbol (≥ 0)              |
| `diametro_a_p`         | number  | No        | Diámetro a la altura del pecho (≥ 0) |
| `diametro_copa`        | number  | No        | Diámetro de la copa (≥ 0)           |
| `inclinacion`          | integer | No        | Inclinación del árbol               |
| `estado_fitosanitario` | string  | No        | Estado fitosanitario (máx. 255)     |
| `etapa_desarrollo`     | string  | No        | Etapa de desarrollo (máx. 255)      |
| `notas`                | string  | No        | Observaciones                       |

### Respuesta exitosa — `200 OK`

```ts
type Response = { estado: "aprobado_pendiente"; cargado: -1 };
```

### Códigos de estado

| Código | Descripción                                                          |
| ------ | -------------------------------------------------------------------- |
| `200`  | Éxito                                                                |
| `404`  | No existe un aporte con ese `id`                                     |
| `422`  | Validación fallida o el aporte ya fue finalizado (`cargado` 1 o 2)   |

---

## `POST /admin/aportes/{id}/rechazar`

Rechaza un aporte. El aporte pasa a `cargado = -2`.

### Parámetros de ruta

| Parámetro | Tipo    | Requerido | Descripción      |
| --------- | ------- | --------- | ---------------- |
| `id`      | integer | Sí        | ID del aporte    |

### Respuesta exitosa — `200 OK`

```ts
type Response = { estado: "rechazado_pendiente"; cargado: -2 };
```

### Códigos de estado

| Código | Descripción                                          |
| ------ | ---------------------------------------------------- |
| `200`  | Éxito                                                |
| `404`  | No existe un aporte con ese `id`                     |
| `422`  | El aporte ya fue finalizado (`cargado` 1 o 2)        |

---

## `GET /admin/fuentes/{fuenteId}/revision`

Devuelve una vista previa de las decisiones (aprobados y rechazados) pendientes de finalizar para una fuente.

### Parámetros de ruta

| Parámetro  | Tipo    | Requerido | Descripción     |
| ---------- | ------- | --------- | --------------- |
| `fuenteId` | integer | Sí        | ID de la fuente |

### Respuesta exitosa — `200 OK`

```ts
type Response = {
  fuente_id: number;
  nombre: string;
  tiene_email: boolean; // La fuente tiene un correo válido
  slug: string | null;
  url_mapa: string | null; // Construida a partir de ARBOLADO_MAPA_FUENTE_URL
  aprobados: number;
  rechazados: number;
  ids: number[]; // IDs de los aportes a finalizar; se envían a /finalizar
  puede_finalizar: boolean;
};
```

### Códigos de estado

| Código | Descripción                             |
| ------ | --------------------------------------- |
| `200`  | Éxito                                   |
| `404`  | No existe una fuente con ese `fuenteId` |

---

## `POST /admin/fuentes/{fuenteId}/finalizar`

Publica las decisiones de una fuente: crea un árbol y su registro por cada aporte aprobado, marca los aportes como finalizados y envía un correo al colaborador. La publicación es atómica y el correo se envía después; repetir la llamada no duplica árboles.

### Parámetros de ruta

| Parámetro  | Tipo    | Requerido | Descripción     |
| ---------- | ------- | --------- | --------------- |
| `fuenteId` | integer | Sí        | ID de la fuente |

### Cuerpo de la petición

| Campo     | Tipo      | Requerido | Descripción                                                      |
| --------- | --------- | --------- | ---------------------------------------------------------------- |
| `asunto`  | string    | Sí        | Asunto del correo (máx. 200)                                     |
| `mensaje` | string    | Sí        | Cuerpo del correo (máx. 15000)                                   |
| `ids`     | integer[] | Sí        | IDs devueltos por `/revision`; deben coincidir con los actuales  |

### Respuesta exitosa — `200 OK`

```ts
type Response = {
  estado: "finalizado";
  aprobados: number;
  rechazados: number;
  total: number;
  correo: "enviado";
};
```

### Códigos de estado

| Código | Descripción                                                                                                                                       |
| ------ | ------------------------------------------------------------------------------------------------------------------------------------------------- |
| `200`  | Éxito                                                                                                                                             |
| `404`  | No existe una fuente con ese `fuenteId`                                                                                                           |
| `422`  | Validación fallida, no hay decisiones pendientes, los `ids` no coinciden con la vista previa, la fuente no tiene correo válido o falta su `slug` |
| `500`  | Los árboles se publicaron pero falló el envío del correo (`estado: "publicado_sin_notificar"`). No es necesario volver a finalizar               |
