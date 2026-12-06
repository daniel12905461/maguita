# caserita

## 1. Requerimientos

### 1.1 Requerimientos no funcionales

| ID | Requerimiento |
| --- | --- |
| RNF-01 | Las contraseñas se almacenan con hash (bcrypt), nunca en texto plano y nunca se devuelven en las respuestas de la API. |
| RNF-02 | Las rutas de productos, inventario y ventas requieren autenticación mediante token. |
| RNF-03 | El listado de productos responde en menos de 1 segundo con hasta 10.000 productos. |
| RNF-04 | Registrar una venta es atómico: si falla cualquier paso, no se descuentan existencias ni se crea la venta. |
| RNF-05 | Las existencias nunca pueden quedar en negativo, incluso cuando se registran ventas concurrentes. |
| RNF-06 | Los mensajes de error y las etiquetas de la app están en español. |
| RNF-07 | La app funciona en Android e iOS (Flutter) y la API corre con PHP 8.2+ y MySQL. |

## 2. Módulos

Cada tabla de la base de datos tiene su propio modelo y su propio módulo. Algunos módulos solo almacenan datos; otros concentran reglas y operaciones.

### 2.1 Usuarios y roles

Gestión de cuentas, roles y accesos al sistema. Los registros de ejemplo son ficticios y servirán de base para los seeders.

#### 2.1.1 Usuario — usuarios

Datos de acceso de las personas que usan el sistema.

| Campo | Tipo | Restricción |
| --- | --- | --- |
| id | BIGINT UNSIGNED | PK |
| nombre | VARCHAR(255) | obligatorio |
| correo | VARCHAR(255) | único |
| correo_verificado_en | TIMESTAMP | opcional |
| contrasena | VARCHAR(255) | obligatorio (hash) |
| token_recordar | VARCHAR(100) | opcional |
| activo | BOOLEAN | activo/inactivo |
| creado_en / actualizado_en | TIMESTAMP | |

Relaciones: pertenece a muchos Roles a través de `usuario_rol`; tiene muchos Movimientos de inventario y muchas Ventas.

Reglas

- El correo es único.
- La contraseña se guarda con hash y nunca se devuelve en una respuesta.
- El registro público asigna siempre el rol `cliente`; no permite asignarse `administrador` ni `vendedor`.
- El inicio de sesión devuelve un token de Passport.
- Solo el administrador puede desactivar usuarios y cambiar roles.

Operaciones

- Registrar usuario (registro público).
- Iniciar sesión y cerrar sesión.
- Consultar el perfil del usuario autenticado (`/me`).
- Listar, ver, editar y desactivar usuarios (administrador).
- Asignar o cambiar el rol de un usuario (administrador).
- Buscar usuarios por nombre o correo.

Registro de ejemplo (para seeder)

```json
{
  "id": 1,
  "nombre": "Administrador",
  "correo": "admin@ejemplo.com",
  "correo_verificado_en": "2026-01-01 00:00:00",
  "contrasena": "$2y$12$hash_bcrypt_de_ejemplo_no_real",
  "token_recordar": null,
  "activo": true,
  "creado_en": "2026-01-01 00:00:00",
  "actualizado_en": "2026-01-01 00:00:00"
}
```

#### 2.1.2 Rol — roles

Permisos asignables a los usuarios del sistema.

| Campo | Tipo | Restricción |
| --- | --- | --- |
| id | BIGINT UNSIGNED | PK |
| nombre | VARCHAR(255) | obligatorio |
| codigo | VARCHAR(255) | único |
| creado_en / actualizado_en | TIMESTAMP | |

Relaciones: tiene muchos Usuarios a través de `usuario_rol`.

Reglas

- El código es único.
- Los roles del sistema son `administrador`, `vendedor` y `cliente`.
- Un rol asignado no se elimina; se desactiva o se sustituye.

Operaciones

- Listar roles.
- Crear y editar un rol.
- Asignar un rol a un usuario.

Registro de ejemplo (para seeder)

```json
{
  "id": 1,
  "nombre": "Administrador",
  "codigo": "administrador",
  "creado_en": "2026-01-01 00:00:00",
  "actualizado_en": "2026-01-01 00:00:00"
}
```

#### 2.1.3 UsuarioRol — usuario_rol

Asignación de roles a usuarios.

| Campo | Tipo | Restricción |
| --- | --- | --- |
| id | BIGINT UNSIGNED | PK |
| usuario_id | BIGINT UNSIGNED | FK → usuarios |
| rol_id | BIGINT UNSIGNED | FK → roles |
| creado_en / actualizado_en | TIMESTAMP | |

Relaciones: pertenece a un Usuario y a un Rol.

Reglas

- El par `(usuario_id, rol_id)` es único: un usuario no tiene el mismo rol dos veces.
- Al eliminar un usuario o un rol, se elimina la asignación.

Operaciones

- Asignar un rol a un usuario.
- Quitar un rol a un usuario.
- Consultar los roles de un usuario.

Registro de ejemplo (para seeder)

```json
{
  "id": 1,
  "usuario_id": 1,
  "rol_id": 1,
  "creado_en": "2026-01-01 00:00:00",
  "actualizado_en": "2026-01-01 00:00:00"
}
```

#### 2.1.4 Modelo relacional

```mermaid
erDiagram
    USUARIOS ||--o{ USUARIO_ROL : "tiene"
    ROLES ||--o{ USUARIO_ROL : "asigna"

    USUARIOS {
        BIGINT id PK
        VARCHAR nombre
        VARCHAR correo UK
        TIMESTAMP correo_verificado_en
        VARCHAR contrasena
        VARCHAR token_recordar
        TIMESTAMP creado_en
        TIMESTAMP actualizado_en
    }
    ROLES {
        BIGINT id PK
        VARCHAR nombre
        VARCHAR codigo UK
        TIMESTAMP creado_en
        TIMESTAMP actualizado_en
    }
    USUARIO_ROL {
        BIGINT id PK
        BIGINT usuario_id FK
        BIGINT rol_id FK
        TIMESTAMP creado_en
        TIMESTAMP actualizado_en
    }
```

### 2.2 Productos e inventario

Gestión del catálogo y de las existencias disponibles. Los registros de ejemplo son ficticios y servirán de base para los seeders.

Las existencias se guardan en dos lugares con funciones distintas: `productos.existencias` es la cantidad disponible en tiempo real y `movimientos_inventario` es el historial de cómo se llegó a esa cantidad. Toda modificación de las existencias crea un movimiento en la misma transacción.

Cada producto define su unidad base (por ejemplo libra, kilogramo o pieza). Las entradas y las ventas pueden registrarse en otras unidades (quintal, arroba, docena, caja...), pero se convierten a la unidad base mediante `producto_unidades`. El precio se define por producto y unidad de venta.

#### 2.2.1 Categoría — categorias

Agrupa los productos del catálogo.

| Campo | Tipo | Restricción |
| --- | --- | --- |
| id | BIGINT UNSIGNED | PK |
| nombre | VARCHAR(255) | obligatorio, único |
| descripcion | TEXT | opcional |
| activo | BOOLEAN | activo/inactivo |
| creado_en / actualizado_en | TIMESTAMP | |

Relaciones: tiene muchos Productos.

Reglas

- El nombre es único.
- Una categoría con productos no se elimina; se desactiva.

Operaciones

- Registrar categoría.
- Editar categoría.
- Desactivar categoría.
- Listar y buscar categorías.

Registro de ejemplo (para seeder)

```json
{
  "id": 1,
  "nombre": "Granos",
  "descripcion": "Lentejas, frijol, arroz y cereales",
  "activo": true,
  "creado_en": "2026-01-01 00:00:00",
  "actualizado_en": "2026-01-01 00:00:00"
}
```

#### 2.2.2 Producto — productos

Catálogo de productos, su unidad base y sus existencias disponibles.

| Campo | Tipo | Restricción |
| --- | --- | --- |
| id | BIGINT UNSIGNED | PK |
| categoria_id | BIGINT UNSIGNED | FK → categorias |
| unidad_base_id | BIGINT UNSIGNED | FK → unidades |
| nombre | VARCHAR(255) | obligatorio |
| codigo_producto | VARCHAR(255) | único |
| descripcion | TEXT | opcional |
| imagen | VARCHAR(255) | obligatorio, ruta de la imagen del producto |
| existencias | DECIMAL(12,4) | obligatorio, mayor o igual que 0, en unidad base |
| existencias_minimas | DECIMAL(12,4) | obligatorio, en unidad base |
| activo | BOOLEAN | activo/inactivo |
| creado_en / actualizado_en | TIMESTAMP | |

Relaciones: pertenece a una Categoría y a una Unidad base; tiene muchas ProductoUnidad, Movimientos de inventario y Detalles de venta.

Reglas

- El código de producto es único.
- La imagen se toma con la cámara o se selecciona de la galería; se sube al servidor y `imagen` guarda su ruta.
- `existencias` se guarda siempre en la unidad base del producto y nunca puede ser negativo.
- Un producto con `existencias <= existencias_minimas` se muestra como existencias bajas; con `existencias = 0` está sin existencias.
- La unidad base tiene un registro en `producto_unidades` con factor `1`.
- El precio de venta no se guarda en `productos`: se define por unidad en `producto_unidades`.
- Las conversiones y los precios de otras unidades se definen en `producto_unidades`.
- No se vende si la cantidad convertida a unidad base supera `existencias`; la fila se bloquea al validar para evitar ventas duplicadas.
- Las existencias iniciales se registran como movimiento de entrada convertido a unidad base, no se cargan directamente sin auditoría.
- La unidad base solo se cambia si el producto no tiene movimientos; si los tiene, se desactiva en lugar de eliminarse.

Operaciones

- Registrar producto con unidad base, existencias iniciales y precio de la unidad base.
- Editar nombre, descripción, categoría, imagen y existencias mínimas.
- Definir unidades de venta, factores de conversión y precios por unidad.
- Desactivar producto.
- Listar y buscar por nombre o código de producto.
- Filtrar por categoría y estado.
- Consultar detalle del producto con sus existencias, unidades disponibles y movimientos recientes.
- Listar productos con existencias bajas o sin existencias.

Registro de ejemplo (para seeder)

```json
{
  "id": 1,
  "categoria_id": 1,
  "unidad_base_id": 1,
  "nombre": "Lenteja",
  "codigo_producto": "LENTEJA-1",
  "descripcion": "Lenteja a granel",
  "imagen": "productos/lenteja.jpg",
  "existencias": 200.0000,
  "existencias_minimas": 20.0000,
  "activo": true,
  "creado_en": "2026-01-01 00:00:00",
  "actualizado_en": "2026-01-01 00:00:00"
}
```

#### 2.2.3 Unidad — unidades

Catálogo de unidades de medida disponibles (libra, kilogramo, arroba, quintal, docena, caja, unidad, litro, etc.). Los factores de conversión se definen por producto en `producto_unidades`.

| Campo | Tipo | Restricción |
| --- | --- | --- |
| id | BIGINT UNSIGNED | PK |
| nombre | VARCHAR(255) | obligatorio, único |
| simbolo | VARCHAR(50) | obligatorio |
| tipo | VARCHAR(255) | `peso` / `volumen` / `unidad` |
| activo | BOOLEAN | activo/inactivo |
| creado_en / actualizado_en | TIMESTAMP | |

Relaciones: tiene muchas ProductoUnidad; es unidad base de muchos Productos; se usa en los Movimientos de inventario.

Reglas

- El nombre es único.
- Una unidad en uso no se elimina; se desactiva.

Operaciones

- Registrar unidad.
- Editar unidad.
- Desactivar unidad.
- Listar unidades.

Registro de ejemplo (para seeder)

```json
{
  "id": 1,
  "nombre": "Libra",
  "simbolo": "lb",
  "tipo": "peso",
  "activo": true,
  "creado_en": "2026-01-01 00:00:00",
  "actualizado_en": "2026-01-01 00:00:00"
}
```

También se registran en `unidades`: `Kilogramo` (`kg`, `peso`), `Arroba` (`arroba`, `peso`) y `Quintal` (`qq`, `peso`).

#### 2.2.4 ProductoUnidad — producto_unidades

Unidades de venta de cada producto con su factor de conversión y su precio.

| Campo | Tipo | Restricción |
| --- | --- | --- |
| id | BIGINT UNSIGNED | PK |
| producto_id | BIGINT UNSIGNED | FK → productos |
| unidad_id | BIGINT UNSIGNED | FK → unidades |
| factor | DECIMAL(12,4) | obligatorio, mayor que 0 |
| precio | DECIMAL(10,2) | obligatorio, precio por esta unidad |
| activo | BOOLEAN | activo/inactivo |
| creado_en / actualizado_en | TIMESTAMP | |

Relaciones: pertenece a un Producto y a una Unidad.

Reglas

- El par `(producto_id, unidad_id)` es único.
- `factor` indica cuántas unidades base equivale 1 unidad de venta: `cantidad_base = cantidad_venta * factor`.
- La unidad base del producto tiene una fila con `factor = 1`.
- Solo se registran unidades de venta del mismo `tipo` que la unidad base.
- Ejemplo con unidad base libra: Kilogramo `factor = 2.2046` (1 kg = 2.2046 lb), Arroba `factor = 25` y Quintal `factor = 100`. Los factores se guardan por producto para permitir acuerdos comerciales distintos.
- El precio se define por unidad de venta y se copia al detalle de la venta.
- El precio de venta es el vigente en `producto_unidades.precio`; el precio de compra de cada ingreso no define el precio al público. Si hay dos ingresos a distinto costo, se vende al precio vigente y el administrador lo actualiza cuando cambie el mercado.
- Editar `precio` afecta solo a ventas futuras: las ventas ya registradas conservan el valor copiado en `detalles_venta`.
- Una unidad con ventas o movimientos registrados se desactiva en lugar de eliminarse.

Operaciones

- Registrar unidad de venta con factor y precio.
- Editar factor y precio.
- Desactivar unidad de venta.
- Listar unidades disponibles de un producto.
- Convertir una cantidad de venta a unidad base.

Registro de ejemplo (para seeder)

```json
{
  "id": 1,
  "producto_id": 1,
  "unidad_id": 1,
  "factor": 1.0000,
  "precio": 2.50,
  "activo": true,
  "creado_en": "2026-01-01 00:00:00",
  "actualizado_en": "2026-01-01 00:00:00"
}
```

Ejemplo de unidades de venta para `Lenteja` (unidad base: libra):

| Unidad | Símbolo | factor | precio |
| --- | --- | --- | --- |
| Libra | lb | 1.0000 | 2.50 |
| Kilogramo | kg | 2.2046 | 5.51 |
| Arroba | arroba | 25.0000 | 62.50 |
| Quintal | qq | 100.0000 | 250.00 |

Así la app puede mostrar el mismo producto a `Bs 2.50/lb`, `Bs 5.51/kg`, `Bs 62.50/arroba` o `Bs 250.00/qq` sin recalcular precios en el cliente.

#### 2.2.5 Proveedor — proveedores

Proveedores de la mercadería que entra al inventario.

| Campo | Tipo | Restricción |
| --- | --- | --- |
| id | BIGINT UNSIGNED | PK |
| nombre | VARCHAR(255) | obligatorio |
| nombre_contacto | VARCHAR(255) | opcional |
| telefono | VARCHAR(255) | opcional |
| correo | VARCHAR(255) | opcional |
| direccion | VARCHAR(255) | opcional |
| activo | BOOLEAN | activo/inactivo |
| creado_en / actualizado_en | TIMESTAMP | |

Relaciones: tiene muchos Movimientos de inventario de tipo entrada.

Reglas

- Un proveedor con entradas registradas se desactiva en lugar de eliminarse.

Operaciones

- Registrar proveedor.
- Editar proveedor.
- Desactivar proveedor.
- Listar y buscar proveedores.

Registro de ejemplo (para seeder)

```json
{
  "id": 1,
  "nombre": "Distribuidora La Esquina",
  "nombre_contacto": "Juan Pérez",
  "telefono": "70000000",
  "correo": "contacto@ejemplo.com",
  "direccion": "Av. Principal 123",
  "activo": true,
  "creado_en": "2026-01-01 00:00:00",
  "actualizado_en": "2026-01-01 00:00:00"
}
```

#### 2.2.6 Movimiento de inventario — movimientos_inventario

Historial de entradas, salidas, ajustes y anulaciones de existencias. Guarda la unidad usada en el registro y su equivalente en la unidad base del producto.

| Campo | Tipo | Restricción |
| --- | --- | --- |
| id | BIGINT UNSIGNED | PK |
| producto_id | BIGINT UNSIGNED | FK → productos |
| usuario_id | BIGINT UNSIGNED | FK → usuarios |
| proveedor_id | BIGINT UNSIGNED | FK → proveedores, opcional |
| venta_id | BIGINT UNSIGNED | FK → ventas, opcional (módulo 2.3) |
| unidad_id | BIGINT UNSIGNED | FK → unidades, unidad usada al registrar |
| tipo | VARCHAR(255) | `entrada` / `salida` / `ajuste` / `anulacion` |
| cantidad_unidad | DECIMAL(12,4) | obligatorio, cantidad en `unidad_id` |
| cantidad_base | DECIMAL(12,4) | obligatorio, positivo aumenta y negativo disminuye |
| existencias_antes | DECIMAL(12,4) | obligatorio, en unidad base |
| existencias_despues | DECIMAL(12,4) | obligatorio, en unidad base |
| motivo | TEXT | obligatorio en ajustes |
| referencia_factura | VARCHAR(255) | opcional |
| creado_en / actualizado_en | TIMESTAMP | |

Relaciones: pertenece a un Producto, a un Usuario y a una Unidad; opcionalmente a un Proveedor y a una Venta.

Reglas

- `cantidad_base = cantidad_unidad * factor` según `producto_unidades` para ese producto y unidad.
- `existencias_despues = existencias_antes + cantidad_base` y debe coincidir con `productos.existencias` al finalizar la transacción.
- `entrada` y `anulacion` aumentan las existencias; `salida` y `ajuste` pueden disminuirlas.
- Ejemplo: comprar 2 quintales con unidad base libra se registra como `cantidad_unidad = 2` en quintal y `cantidad_base = 200` en libras.
- Vender 3 libras genera una salida con `cantidad_unidad = 3` y `cantidad_base = 3`.
- Las salidas se generan solo desde una venta: `venta_id` es obligatorio; una por cada ítem vendido.
- Las existencias iniciales de un producto se registran como `entrada`.
- Los ajustes por conteo físico llevan motivo obligatorio y cantidad con signo (ej. `-2` si faltan dos unidades base).
- `proveedor_id` y `referencia_factura` se usan en entradas.
- El usuario responsable queda registrado en `usuario_id`.
- Los movimientos no se editan ni se eliminan; si hay un error se corrige con un nuevo ajuste.

Operaciones

- Registrar entrada de mercadería indicando la unidad (ej. 2 quintales), proveedor y referencia de factura.
- Generar salida automática al registrar una venta (ej. 3 libras).
- Registrar ajuste por conteo físico o merma en unidad base.
- Registrar anulación de venta que devuelve existencias.
- Listar y filtrar movimientos por producto, unidad, tipo, proveedor, venta y rango de fechas.
- Consultar las existencias actuales de un producto a partir de su último movimiento y de `productos.existencias`.

Registro de ejemplo (para seeder)

```json
{
  "id": 1,
  "producto_id": 1,
  "usuario_id": 1,
  "proveedor_id": 1,
  "venta_id": null,
  "unidad_id": 1,
  "tipo": "entrada",
  "cantidad_unidad": 200.0000,
  "cantidad_base": 200.0000,
  "existencias_antes": 0.0000,
  "existencias_despues": 200.0000,
  "motivo": "Compra inicial: 2 quintales convertidos a libras",
  "referencia_factura": "FAC-001",
  "creado_en": "2026-01-01 00:00:00",
  "actualizado_en": "2026-01-01 00:00:00"
}
```

#### 2.2.7 Modelo relacional

```mermaid
erDiagram
    CATEGORIAS ||--o{ PRODUCTOS : "agrupa"
    UNIDADES ||--o{ PRODUCTOS : "unidad base"
    UNIDADES ||--o{ PRODUCTO_UNIDADES : "define"
    PRODUCTOS ||--o{ PRODUCTO_UNIDADES : "ofrece"
    PRODUCTOS ||--o{ MOVIMIENTOS_INVENTARIO : "registra"
    PROVEEDORES ||--o{ MOVIMIENTOS_INVENTARIO : "provee"
    UNIDADES ||--o{ MOVIMIENTOS_INVENTARIO : "usa"
    USUARIOS ||--o{ MOVIMIENTOS_INVENTARIO : "responsable"
    VENTAS ||--o{ MOVIMIENTOS_INVENTARIO : "genera"

    CATEGORIAS {
        BIGINT id PK
        VARCHAR nombre UK
        TEXT descripcion
        BOOLEAN activo
        TIMESTAMP creado_en
        TIMESTAMP actualizado_en
    }
    UNIDADES {
        BIGINT id PK
        VARCHAR nombre UK
        VARCHAR simbolo
        VARCHAR tipo
        BOOLEAN activo
        TIMESTAMP creado_en
        TIMESTAMP actualizado_en
    }
    PRODUCTOS {
        BIGINT id PK
        BIGINT categoria_id FK
        BIGINT unidad_base_id FK
        VARCHAR nombre
        VARCHAR codigo_producto UK
        TEXT descripcion
        VARCHAR imagen
        DECIMAL existencias
        DECIMAL existencias_minimas
        BOOLEAN activo
        TIMESTAMP creado_en
        TIMESTAMP actualizado_en
    }
    PRODUCTO_UNIDADES {
        BIGINT id PK
        BIGINT producto_id FK
        BIGINT unidad_id FK
        DECIMAL factor
        DECIMAL precio
        BOOLEAN activo
        TIMESTAMP creado_en
        TIMESTAMP actualizado_en
    }
    PROVEEDORES {
        BIGINT id PK
        VARCHAR nombre
        VARCHAR nombre_contacto
        VARCHAR telefono
        VARCHAR correo
        VARCHAR direccion
        BOOLEAN activo
        TIMESTAMP creado_en
        TIMESTAMP actualizado_en
    }
    MOVIMIENTOS_INVENTARIO {
        BIGINT id PK
        BIGINT producto_id FK
        BIGINT usuario_id FK
        BIGINT proveedor_id FK
        BIGINT venta_id FK
        BIGINT unidad_id FK
        VARCHAR tipo
        DECIMAL cantidad_unidad
        DECIMAL cantidad_base
        DECIMAL existencias_antes
        DECIMAL existencias_despues
        TEXT motivo
        VARCHAR referencia_factura
        TIMESTAMP creado_en
        TIMESTAMP actualizado_en
    }
    USUARIOS {
        BIGINT id PK "definido en 2.1"
    }
    VENTAS {
        BIGINT id PK "definido en 2.3"
    }
```

### 2.3 Ventas

Registro de ventas desde la app móvil, con cliente, comprobante, pago en efectivo o QR y control de existencias. Los registros de ejemplo son ficticios y servirán de base para los seeders.

La venta se confirma en una sola transacción: se crea la cabecera y los detalles, se descuentan las existencias y se generan los movimientos de inventario de tipo `salida`. La API recalcula precios y factores, sin confiar en los valores enviados por la app.

#### 2.3.1 Cliente — clientes

Personas a las que se les vende. Se pueden registrar o seleccionar desde la app móvil al registrar la venta.

| Campo | Tipo | Restricción |
| --- | --- | --- |
| id | BIGINT UNSIGNED | PK |
| nombres | VARCHAR(255) | obligatorio |
| apellido_paterno | VARCHAR(255) | obligatorio |
| apellido_materno | VARCHAR(255) | opcional |
| ci | VARCHAR(255) | único |
| celular | VARCHAR(255) | opcional |
| correo | VARCHAR(255) | opcional |
| direccion | VARCHAR(255) | opcional |
| activo | BOOLEAN | activo/inactivo |
| creado_en / actualizado_en | TIMESTAMP | |

Relaciones: tiene muchas Ventas.

Reglas

- La cédula de identidad es única.
- Un cliente con ventas no se elimina; se desactiva.

Operaciones

- Registrar cliente desde la app móvil.
- Editar datos del cliente.
- Desactivar cliente.
- Buscar por CI, nombre o apellido.
- Consultar el historial de compras del cliente.

Registro de ejemplo (para seeder)

```json
{
  "id": 1,
  "nombres": "María",
  "apellido_paterno": "Pérez",
  "apellido_materno": "Gómez",
  "ci": "1234567",
  "celular": "70000000",
  "correo": "maria@ejemplo.com",
  "direccion": "Av. Principal 456",
  "activo": true,
  "creado_en": "2026-01-01 00:00:00",
  "actualizado_en": "2026-01-01 00:00:00"
}
```

#### 2.3.2 Venta — ventas

Cabecera de la venta registrada desde la app móvil.

| Campo | Tipo | Restricción |
| --- | --- | --- |
| id | BIGINT UNSIGNED | PK |
| cliente_id | BIGINT UNSIGNED | FK → clientes |
| usuario_id | BIGINT UNSIGNED | FK → usuarios, vendedor que registra |
| numero_comprobante | VARCHAR(255) | único, correlativo |
| metodo_pago | VARCHAR(255) | `efectivo` / `qr` |
| monto_recibido | DECIMAL(10,2) | opcional, usado en efectivo |
| vuelto | DECIMAL(10,2) | opcional, usado en efectivo |
| total | DECIMAL(10,2) | obligatorio |
| estado | VARCHAR(255) | `completada` / `anulada` |
| creado_en / actualizado_en | TIMESTAMP | |

Relaciones: pertenece a un Cliente y a un Usuario; tiene muchos Detalles de venta y muchos Movimientos de inventario.

Reglas

- `numero_comprobante` es correlativo y único.
- `total` es la suma de los subtotales de sus detalles.
- El pago es en efectivo o por QR.
- Si `metodo_pago = efectivo`, `monto_recibido >= total` y `vuelto = monto_recibido - total`.
- Si `metodo_pago = qr`, `monto_recibido = total` y `vuelto = 0`.
- La venta se confirma en una transacción: cabecera, detalles, descuento de existencias y movimientos de tipo `salida`.
- No se confirma una venta si algún ítem supera las existencias disponibles; la fila del producto se bloquea al validar.
- Al anular, `estado` pasa a `anulada` y se generan movimientos de tipo `anulacion` que devuelven existencias.
- Las ventas no se eliminan; se anulan. No se permiten devoluciones parciales.

Operaciones

- Registrar venta desde la app móvil con cliente, ítems y método de pago.
- Calcular automáticamente subtotales, total y vuelto.
- Generar comprobante de venta.
- Consultar el detalle de una venta.
- Listar y filtrar ventas por cliente, vendedor, fecha, estado y método de pago.
- Anular venta y revertir existencias.
- Consultar el historial de ventas del vendedor y del cliente.

Registro de ejemplo (para seeder)

```json
{
  "id": 1,
  "cliente_id": 1,
  "usuario_id": 1,
  "numero_comprobante": "V-0001",
  "metodo_pago": "efectivo",
  "monto_recibido": 100.00,
  "vuelto": 37.50,
  "total": 62.50,
  "estado": "completada",
  "creado_en": "2026-01-01 00:00:00",
  "actualizado_en": "2026-01-01 00:00:00"
}
```

#### 2.3.3 Detalle de venta — detalles_venta

Productos incluidos en cada venta, con la unidad elegida y el precio vigente al momento de la venta.

| Campo | Tipo | Restricción |
| --- | --- | --- |
| id | BIGINT UNSIGNED | PK |
| venta_id | BIGINT UNSIGNED | FK → ventas |
| producto_id | BIGINT UNSIGNED | FK → productos |
| unidad_id | BIGINT UNSIGNED | FK → unidades |
| cantidad | DECIMAL(12,4) | obligatorio, mayor que 0 |
| precio_unitario | DECIMAL(10,2) | obligatorio |
| factor | DECIMAL(12,4) | obligatorio |
| subtotal | DECIMAL(10,2) | obligatorio |
| creado_en / actualizado_en | TIMESTAMP | |

Relaciones: pertenece a una Venta, a un Producto y a una Unidad.

Reglas

- `precio_unitario` y `factor` se copian de `producto_unidades` al registrar la venta; no cambian si después se editan esos valores.
- El precio aplicado no depende del lote ni del precio de compra: se vende al precio vigente de la unidad elegida.
- Actualizar `producto_unidades.precio` no cambia el historial: `precio_unitario`, `subtotal` y `ventas.total` quedan guardados tal como se registraron.
- `subtotal = cantidad * precio_unitario`.
- Las existencias descontadas son `cantidad * factor`, en la unidad base del producto.
- El comprobante muestra `cantidad` y `unidad_id`; el inventario trabaja en unidad base.
- Los detalles se crean junto con la venta y no se editan de forma independiente.

Operaciones

- Crear detalle automáticamente al registrar la venta.
- Consultar los detalles de una venta.
- Consultar los productos más vendidos a partir de los detalles.

Registro de ejemplo (para seeder)

```json
{
  "id": 1,
  "venta_id": 1,
  "producto_id": 1,
  "unidad_id": 2,
  "cantidad": 1.0000,
  "precio_unitario": 62.50,
  "factor": 25.0000,
  "subtotal": 62.50,
  "creado_en": "2026-01-01 00:00:00",
  "actualizado_en": "2026-01-01 00:00:00"
}
```

#### 2.3.4 Modelo relacional

```mermaid
erDiagram
    CLIENTES ||--o{ VENTAS : "realiza"
    USUARIOS ||--o{ VENTAS : "registra"
    VENTAS ||--o{ DETALLES_VENTA : "contiene"
    PRODUCTOS ||--o{ DETALLES_VENTA : "vendido"
    UNIDADES ||--o{ DETALLES_VENTA : "se usa"
    VENTAS ||--o{ MOVIMIENTOS_INVENTARIO : "genera"

    CLIENTES {
        BIGINT id PK
        VARCHAR nombres
        VARCHAR apellido_paterno
        VARCHAR apellido_materno
        VARCHAR ci UK
        VARCHAR celular
        VARCHAR correo
        VARCHAR direccion
        BOOLEAN activo
        TIMESTAMP creado_en
        TIMESTAMP actualizado_en
    }
    VENTAS {
        BIGINT id PK
        BIGINT cliente_id FK
        BIGINT usuario_id FK
        VARCHAR numero_comprobante UK
        VARCHAR metodo_pago
        DECIMAL monto_recibido
        DECIMAL vuelto
        DECIMAL total
        VARCHAR estado
        TIMESTAMP creado_en
        TIMESTAMP actualizado_en
    }
    DETALLES_VENTA {
        BIGINT id PK
        BIGINT venta_id FK
        BIGINT producto_id FK
        BIGINT unidad_id FK
        DECIMAL cantidad
        DECIMAL precio_unitario
        DECIMAL factor
        DECIMAL subtotal
        TIMESTAMP creado_en
        TIMESTAMP actualizado_en
    }
    USUARIOS {
        BIGINT id PK "definido en 2.1"
    }
    PRODUCTOS {
        BIGINT id PK "definido en 2.2"
    }
    UNIDADES {
        BIGINT id PK "definido en 2.2"
    }
    MOVIMIENTOS_INVENTARIO {
        BIGINT id PK "definido en 2.2"
    }
```

### 2.4 App móvil

Cliente Flutter que consume la API de los módulos 2.1 a 2.3. Los mockups son esquemas de referencia para las pantallas principales; se dibujan primero Login y Catálogo.

#### 2.4.1 Login

```text
+--------------------------------+
|             caserita            |
|                                |
|  Correo                        |
|  [__________________________]  |
|                                |
|  Contraseña                    |
|  [__________________________]  |
|                                |
|  [         Ingresar         ]  |
|                                |
|  ¿No tienes cuenta?            |
|  [       Registrarse        ]  |
+--------------------------------+
```

Elementos: campos de correo y contraseña, botones `Ingresar` y `Registrarse`.

Acciones: validar credenciales, guardar el token devuelto por la API y navegar al catálogo. El registro público crea el usuario con rol `cliente`.

#### 2.4.2 Catálogo

```text
+--------------------------------------+
| [Ca] caserita       (U)     (···)    |
| ( Buscar producto...             )   |
| (Todos) (Granos) (Bebidas) (Otros)   |
|                                      |
| +---------------+ +---------------+  |
| | [IMG]         | | [IMG]         |  |
| | Lenteja       | | Arroz         |  |
| | Disponible    | | Disponible    |  |
| | [lb v] 2.50   | | [lb v] 3.00   |  |
| | [ - ] 2 [ + ] | |      [ + ]    |  |
| | [+ Carrito]   | | [+ Carrito]   |  |
| +---------------+ +---------------+  |
|                                      |
| +---------------+ +---------------+  |
| | [IMG]         | | [IMG]         |  |
| | Frijol        | | Azúcar        |  |
| | Agotado       | | Disponible    |  |
| | [lb v] 4.00   | | [lb v] 2.00   |  |
| |     [ - ]     | | [ - ] 1 [ + ] |  |
| |    Agotado    | | [+ Carrito]   |  |
| +---------------+ +---------------+  |
|                                      |
| [ Catálogo ] [ Carrito 3 ]          |
+--------------------------------------+
```

Elementos: barra superior con el logo de la app (`[Ca]`), el avatar del usuario autenticado (`(U)`: foto de Google o inicial del correo con el que inició sesión) junto al menú de tres puntitos `(···)` para configuración, buscador redondeado estilo WhatsApp, pastillas de categorías desplazables horizontalmente, lista de productos en tarjetas de a pares con imagen del producto (`[IMG]`), indicador de disponibilidad (`Disponible` / `Agotado`), precio en la unidad elegida con el chip `[lb v]` (`lb`, `kg`, `arroba`, `qq`), stepper de cantidad y botón `[+ Carrito]` solo cuando hay existencias, contador del carrito y menú inferior con `Catálogo` y `Carrito`.

Acciones: buscar por nombre, tocar una pastilla para filtrar, tocar el chip de unidad para ver el precio en lb, kg, arroba o quintal, tocar una tarjeta para ver el detalle, tocar `+` para ajustar la cantidad, `[+ Carrito]` para agregar esa cantidad sin salir del catálogo, y acceder al carrito desde el menú inferior. El precio mostrado viene de `producto_unidades`; la app no lo recalcula.

La app no muestra la cantidad numérica de existencias: solo el indicador `Disponible` cuando `productos.existencias > 0` o `Agotado` cuando es `0`. El número exacto sigue usándose internamente para validar la venta.

Para comprar 2 o 3 libras, el botón `+` de la tarjeta agrega 1 libra por toque y se convierte en el stepper `[ - ] 2 [ + ]`; el mismo stepper se usa en el carrito. Si el chip está en `kg` o `arroba`, cada `+` suma 1 kg o 1 arroba. La API recalcula `cantidad_base = cantidad * factor` y bloquea la venta si supera las existencias.

Modo búsqueda activo (al tocar el input):

```text
+--------------------------------------+
| <- ( Buscar producto...        ) [x] |
|                                      |
| Búsquedas recientes:                 |
| ( lenteja )  ( arroz )               |
|                                      |
| Resultados para "lenteja"            |
| +---------------+ +---------------+  |
| | [IMG]         | | [IMG]         |  |
| | Lenteja       | | Lenteja org.  |  |
| | Disponible    | | Disponible    |  |
| | [lb v] 2.50   | | [lb v] 3.20   |  |
| | [ - ] 1 [ + ] | |      [ + ]    |  |
| | [+ Carrito]   | | [+ Carrito]   |  |
| +---------------+ +---------------+  |
|                                      |
| [ Catálogo ] [ Carrito 3 ]          |
+--------------------------------------+
```

Al tocar el buscador se activa el modo búsqueda estilo WhatsApp: la barra superior pasa a `<- ( Buscar producto... ) [x]`, el campo queda enfocado y se muestran las búsquedas recientes. Al escribir, las tarjetas se filtran en vivo; `[x]` limpia el texto y `<-` cierra el modo y restaura el header con logo, avatar y tres puntitos.

#### 2.4.3 Carrito

```text
+--------------------------------------+
| [Ca] caserita       (U)     (···)    |
|                                      |
| Carrito                              |
|                                      |
| +----------------------------------+  |
| | [IMG] Lenteja                   |  |
| | Unidad: [ libra  v ]            |  |
| | [ - ]  2  [ + ]     Bs 5.00     |  |
| +----------------------------------+  |
|                                      |
| +----------------------------------+  |
| | [IMG] Arroz                     |  |
| | Unidad: [ libra  v ]            |  |
| | [ - ]  1  [ + ]     Bs 3.00     |  |
| +----------------------------------+  |
|                                      |
| Total: Bs 8.00                       |
| [          Continuar         ]       |
|                                      |
| [ Catálogo ] [ Carrito 3 ]          |
+--------------------------------------+
```

Elementos: barra superior con logo, avatar del usuario y tres puntitos; tarjetas por ítem con imagen del producto (`[IMG]`), nombre, selector de unidad, controles `-`/`+` y subtotal; total general y botón `Continuar`; menú inferior con `Catálogo` y `Carrito`.

Acciones: cambiar la unidad de venta, aumentar o disminuir cantidad validando existencias, eliminar un ítem, ver el total recalculado y continuar al checkout. La API recalcula subtotales con el `factor` de la unidad elegida.

#### 2.4.4 Checkout

```text
+--------------------------------------+
| [Ca] caserita       (U)     (···)    |
|                                      |
| Checkout                             |
|                                      |
| Cliente                              |
| [ Buscar por CI o nombre...      ]   |
| (*) María Pérez - 1234567            |
| [ + Registrar nuevo cliente ]        |
|                                      |
| Pago                                 |
| ( Efectivo )  ( QR )                 |
|                                      |
| Monto recibido: [ 100.00 ]           |
| Vuelto: 92.00                        |
|                                      |
| Resumen: 3 ítems     Total Bs 8.00   |
| [       Confirmar venta       ]      |
|                                      |
| [ Catálogo ] [ Carrito 3 ]          |
+--------------------------------------+
```

Elementos: barra superior con logo, avatar del usuario y tres puntitos; buscador/selección de cliente con opción de registro; opciones de pago `Efectivo` y `QR`; campo de monto recibido y vuelto calculado; resumen con total, botón `Confirmar venta` y menú inferior con `Catálogo` y `Carrito`.

Acciones: seleccionar o registrar cliente, elegir método de pago, ingresar el monto en efectivo (el QR usa el total exacto), ver el vuelto calculado por la API y confirmar la venta. Al confirmar se genera el `numero_comprobante`, se descuentan las existencias y se navega al comprobante.

#### 2.4.5 Detalle de producto

```text
+--------------------------------------+
| [Ca] caserita       (U)     (···)    |
|                                      |
| <- Detalle                           |
|                                      |
|             [ IMG ]                  |
|                                      |
| Lenteja                              |
| Disponible                           |
| [lb v] 2.50                          |
|                                      |
| Cantidad   [ - ] 2 [ + ]             |
| Subtotal   Bs 5.00                   |
|                                      |
| [        Comprar        ]            |
| [   Agregar al carrito  ]            |
|                                      |
| [ Catálogo ] [ Carrito 3 ]          |
+--------------------------------------+
```

Elementos: barra superior con logo, avatar del usuario y tres puntitos; imagen ampliada del producto, nombre, disponibilidad, chip de unidad, stepper de cantidad, subtotal calculado, los botones `Comprar` y `Agregar al carrito`, y menú inferior con `Catálogo` y `Carrito`.

Acciones: cambiar la unidad, ajustar la cantidad a 2, 3 o más, tocar `Comprar` para ir directo al checkout con ese ítem o `Agregar al carrito` para guardarlo y seguir comprando. Ambos botones usan el precio de `producto_unidades` y validan existencias en la API.

#### 2.4.6 Estado al cambiar de pestaña

El menú inferior solo tiene `Catálogo` y `Carrito`, pero cada pestaña conserva su estado al cambiar de una a otra. Volver a `Catálogo` no reinicia la pantalla: el cliente sigue exactamente donde la dejó.

En `Catálogo` se conservan: modo búsqueda activo, texto buscado, búsquedas recientes, pastilla de categoría seleccionada, chip de unidad de cada tarjeta, cantidad de los steppers y posición del scroll.

En la vista de detalle se conservan: producto abierto, chip de unidad, cantidad del stepper, subtotal y la búsqueda/scroll del catálogo que lo originó. Si el cliente abre `Lenteja` con 2 lb, va al carrito y vuelve, debe seguir en `<- Detalle` con 2 lb y `Bs 5.00`. La flecha `<- Detalle` cierra el detalle y regresa al catálogo sin perder la búsqueda.

En `Carrito` y en `Checkout` se conservan: ítems, unidades, cantidades, cliente seleccionado, método de pago y monto recibido. El cliente seleccionado no se limpia al ir al catálogo ni al abrir el detalle; al volver al checkout sigue marcado, por ejemplo `(*) María Pérez - 1234567`.

Ejemplo: buscar `lenteja`, abrir el detalle con 2 lb, tocar `Carrito` y volver debe mostrar otra vez el detalle con 2 lb; si se cierra el detalle, debe volver a `<- ( lenteja ) [x]` con los resultados y el scroll anteriores.

Recomendación técnica: mantener ambas pestañas vivas con `IndexedStack`/`PageController` y `AutomaticKeepAliveClientMixin`, o un Bloc/Cubit por pestaña y otro para `checkout`/`cliente`. No reconstruir el widget de `Catálogo` al volver del `Carrito`. El carrito y el cliente seleccionado pueden persistirse en almacenamiento local para sobrevivir al cierre de la app; la búsqueda y el detalle pueden conservarse solo durante la sesión.

#### 2.4.7 Menú de los tres puntitos

El icono `(···)` abre un menú contextual. Las opciones base son `Configuración` y `Cerrar sesión`. Si el usuario autenticado tiene el rol `administrador`, se muestra además `Ingresar`, que abre el panel de administración de productos, inventario, usuarios y reportes.

```text
+--------------------------------------+
| [Ca] caserita       (U)     (···)    |
|                                      |
|                 +-----------------+  |
|                 | Ingresar        |  |
|                 | Configuración   |  |
|                 | Cerrar sesión   |  |
|                 +-----------------+  |
| ( Buscar producto...             )   |
| (Todos) (Granos) (Bebidas) (Otros)   |
|                                      |
| [ Catálogo ] [ Carrito 3 ]          |
+--------------------------------------+
```

Reglas

- `Ingresar` aparece solo si el token del usuario incluye el rol `administrador` (ver 2.1).
- Para `vendedor` y `cliente`, el menú muestra solo `Configuración` y `Cerrar sesión`.
- La visibilidad en la app es solo UX: el panel y sus endpoints validan el rol en el servidor con Passport.

Acciones: tocar `Ingresar` navega al panel de administración; tocar `Configuración` abre preferencias; `Cerrar sesión` invalida el token y vuelve al login.

#### 2.4.8 Pendientes

Dibujar más adelante: comprobante de venta, anulación e historial de ventas.

### 2.5 Panel de administración

Vista que abre la opción `Ingresar` del menú de tres puntitos (2.4.7). Tiene un menú lateral en el lado izquierdo que se abre y cierra con el icono `[≡]` ubicado al lado del avatar `(U)`. El diseño es responsivo: en laptops el menú queda fijo a la izquierda y el contenido usa el resto del ancho; en móvil el menú se superpone como drawer.

#### 2.5.1 Vista laptop

```text
+----------------------------------------------------------------------------------+
| [Ca] caserita   Panel admin          [ Buscar... ]           (U) [≡]             |
+---------------------------+------------------------------------------------------+
| Menú lateral             | Resumen                                              |
| > Productos              | +-----------+ +-----------+ +-----------+            |
| > Inventario             | | Productos | | Stock bajo| | Ventas hoy|            |
| > Usuarios               | | 128       | | 12        | | 45        |            |
| > Ventas                 | +-----------+ +-----------+ +-----------+            |
| > Reportes               |                                                      |
| > Configuración          | [ Listado de productos ]                             |
| > Cerrar sesión          | | id | nombre | existencias | precio | acciones |     |
|                           | +--------------------------------------------------+ |
+---------------------------+------------------------------------------------------+
```

#### 2.5.2 Vista móvil con el menú abierto

```text
+--------------------------------------+
| [Ca] caserita       (U) [≡]          |
| +----------+                         |
| | Productos|                         |
| | Inventario|                        |
| | Usuarios |                         |
| | Ventas   |                         |
| | Reportes |                         |
| | Config.  |                         |
| | Salir    |                         |
| +----------+                         |
| Resumen                              |
| [Productos 128] [Stock bajo 12]       |
+--------------------------------------+
```

#### 2.5.3 Reglas y responsive

- `[≡]` abre y cierra el menú lateral izquierdo; `(U)` muestra el avatar del administrador.
- En laptops, el menú está visible por defecto a la izquierda, se puede contraer con `[≡]` y las tarjetas/tablas se organizan en dos o tres columnas.
- En móvil, el menú se abre como drawer superpuesto a la izquierda; se cierra con `[≡]` o tocando fuera de él.
- Opciones del menú: `Productos` e `Inventario` (2.2), `Usuarios` (2.1), `Ventas` (2.3), `Reportes`, `Configuración` y `Cerrar sesión`.
- El acceso visual depende del rol `administrador`, pero cada endpoint del panel valida el rol en el servidor con Passport.

#### 2.5.4 Productos

Pantalla del panel admin para gestionar el catálogo. A diferencia de la app del cliente, aquí sí se muestra la cantidad exacta de `existencias` en unidad base para control administrativo.

```text
+----------------------------------------------------------------------------------+
| [Ca] caserita  Panel admin  [ Buscar producto... ]    (U) [≡] [ + Nuevo producto ]|
+---------------------------+------------------------------------------------------+
| Menú lateral             | Productos                                            |
| > Productos              | [Todos] [Stock bajo] [Agotados] [Activos]            |
| > Inventario             |                                                      |
| > Usuarios               | +------+----------+----------+-----------+----------+ |
| > Ventas                 | | IMG  | Producto | Categoría| Existencias| Estado  | |
| > Reportes               | +------+----------+----------+-----------+----------+ |
| > Configuración          | | [IMG]| Lenteja  | Granos   | 200 lb    | Dispon.  | |
| > Cerrar sesión          | | [IMG]| Arroz    | Granos   | 8 lb      | Stock bajo| |
|                           | | [IMG]| Frijol  | Granos   | 0 lb      | Agotado  | |
|                           | +------+----------+----------+-----------+----------+ |
|                           | Fila: [Editar] [Unidades] [Ver]                     |
+---------------------------+------------------------------------------------------+
```

Elementos: buscador por nombre o código, filtros por estado, tabla con imagen, nombre, categoría, existencias en unidad base y estado, botones por fila para `Editar`, gestionar `Unidades` y `Ver`, y botón `+ Nuevo producto`.

Reglas

- El estado se deriva de `productos.existencias` y `productos.existencias_minimas` (2.2): `0` = `Agotado`, `<= existencias_minimas` = `Stock bajo`, mayor = `Disponible`.
- El símbolo de la unidad base se toma de `unidades.simbolo`.
- La tabla se ordena por nombre por defecto y se pagina.
- Al desactivar un producto se mantiene su historial de movimientos y ventas.

Acciones: buscar, filtrar, editar datos generales, gestionar unidades de venta con factores y precios, ver detalle con movimientos recientes y abrir el formulario de registro con `+ Nuevo producto`.

#### 2.5.5 Nuevo producto

Formulario que abre `+ Nuevo producto`. La imagen del producto se obtiene activando la cámara del celular o seleccionando una foto de la galería.

```text
+--------------------------------------+
| <- Nuevo producto                    |
|                                      |
|             [ IMG ]                  |
| [ Tomar foto ]  [ Galería ]          |
|                                      |
| Nombre                               |
| [________________________________]   |
| Código                               |
| [________________________________]   |
| Categoría       [ Granos  v ]        |
| Unidad base     [ Libra   v ]        |
| Existencias iniciales                |
| [____________]  [ lb ]               |
| Existencias mínimas                  |
| [____________]  [ lb ]               |
| Descripción                          |
| [________________________________]   |
|                                      |
| Unidades de venta                    |
| +----------+-------+--------+        |
| | Unidad   | Factor| Precio |        |
| +----------+-------+--------+        |
| | Libra    | 1     | 2.50   |        |
| | Kilo     | 2.2046| 5.51   |        |
| | Arroba   | 25    | 62.50  |        |
| [ + Unidad ] [ Sugerir precios ]     |
|                                      |
| [      Guardar producto       ]      |
+--------------------------------------+
```

Elementos: vista previa de la imagen, botones `Tomar foto` y `Galería`, campos de nombre, código, categoría, unidad base, existencias iniciales, existencias mínimas y descripción; tabla de `Unidades de venta` con unidad, factor y precio; botones `+ Unidad` y `Sugerir precios`; y botón `Guardar producto`.

Reglas

- `[ Tomar foto ]` pide permiso de cámara y abre la cámara del celular; `[ Galería ]` pide permiso de fotos y abre el selector de imágenes.
- La imagen seleccionada se muestra en `[ IMG ]` antes de guardar y se puede reemplazar.
- `Guardar producto` se habilita cuando hay imagen y los campos obligatorios están completos.
- La app comprime la imagen, la sube al servidor y guarda la ruta en `productos.imagen` (2.2).
- Si el permiso es denegado, se muestra un mensaje en español explicando cómo habilitarlo.
- Las existencias iniciales se registran después como movimiento de entrada, no se cargan sin auditoría.
- La fila de la unidad base se crea automáticamente con `factor = 1` y el precio indicado en el formulario.
- `+ Unidad` agrega una fila para kilo, arroba, quintal u otra unidad del mismo `tipo` que la base.
- `Sugerir precios` calcula `precio_sugerido = precio_base * factor` para cada fila, por ejemplo `2.50 * 25 = 62.50` para la arroba; el administrador puede editar el valor final.
- Cada fila se guarda en `producto_unidades` (2.2) con `factor` y `precio` propios. La app del cliente muestra ese precio, nunca lo recalcula.
- No se permite repetir una unidad en el mismo producto ni usar un factor menor o igual que cero.

Acciones: tomar foto, elegir desde galería, reemplazar la imagen, completar los datos, agregar unidades de venta, sugerir y ajustar precios por unidad, y guardar. Los factores y precios definidos aquí son los que después se usarán en las cards, el carrito y el checkout.

#### 2.5.6 Registrar ingreso

Formulario para dar entrada de mercadería al inventario. Permite registrar en la unidad que llega el producto (por ejemplo quintales) y convertirla automáticamente a la unidad base (libras).

```text
+--------------------------------------+
| <- Registrar ingreso                 |
|                                      |
| Producto    [ Lenteja         v ]    |
| Unidad      [ Quintal         v ]    |
| Cantidad    [ 2 ]                    |
| Factor      [ 100 ]  (automático)    |
| Equivale a  200 lb                    |
|                                      |
| Proveedor   [ Distribuidora  v ]     |
| Factura     [ FAC-001          ]     |
| Motivo      [ Compra           ]     |
|                                      |
| Antes:   50 lb                       |
| Después: 250 lb                      |
|                                      |
| [     Guardar ingreso        ]       |
+--------------------------------------+
```

Elementos: selector de producto, selector de unidad configurada para ese producto, campo de cantidad, factor automático con equivalencia en unidad base, proveedor, referencia de factura, motivo, existencias antes/después calculadas y botón `Guardar ingreso`. En laptop los campos se organizan en dos columnas.

Reglas

- Solo se pueden elegir unidades registradas en `producto_unidades` para ese producto.
- La API calcula `cantidad_base = cantidad_unidad * factor` con el factor de `producto_unidades`; el factor mostrado no se edita en el formulario.
- El movimiento se guarda con `tipo = entrada`, `cantidad_base` positiva, `usuario_id` del administrador autenticado y `proveedor_id`/`referencia_factura` cuando se indican.
- En la misma transacción se actualiza `productos.existencias` y se guardan `existencias_antes` y `existencias_despues` en `movimientos_inventario` (2.2).
- Para el stock inicial de un producto recién creado se usa este mismo formulario con motivo `Inicial`.
- Los movimientos no se editan ni se eliminan; un error se corrige con un ajuste posterior.
- El precio de compra de cada ingreso no define el precio de venta: se vende al precio vigente en `producto_unidades`. Si más adelante se quiere controlar margen con compras a distinto costo, se añadirá un campo de costo por ingreso y se usará costo promedio ponderado o FIFO solo para reportes internos.

Acciones: elegir producto y unidad, ingresar cantidad, revisar la equivalencia calculada, indicar proveedor y factura, guardar y ver el nuevo movimiento en el historial.
