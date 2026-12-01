# IberianTax · API de gastos de inmuebles

API REST para registrar los gastos deducibles de inmuebles de propietarios no residentes y consultar su resumen anual.

## Requisitos

- PHP 8.3 o superior
- Composer

La base de datos es SQLite, no hace falta instalar ningún servidor de base de datos.

## Instalación

```bash
git clone <url-del-repositorio> iberiantax
cd iberiantax
composer install
cp .env.example .env
php artisan key:generate
php -r "touch('database/database.sqlite');"
php artisan migrate
php artisan serve
```

php -r "touch(...)" crea el archivo de la base de datos SQLite y php artisan migrate crea las tablas.

La API queda en `http://127.0.0.1:8000/api`.

## Tests

```bash
php artisan test
```

Los tests usan una base de datos en memoria y no tocan los datos locales. Hay un archivo por caso de uso, en `tests/Feature/`:

- `CreatePropertyTest`: alta de inmueble y sus errores (campos obligatorios, formato de la referencia, referencia duplicada, referencia en minúsculas, dirección demasiado larga).
- `RegisterExpenseTest`: registro de gasto y sus errores (inmueble inexistente, categoría, importe, fecha futura o mal formada).
- `ExpenseSummaryTest`: resumen anual (sumas por categoría, límites del año, año por defecto, que no se mezclen inmuebles) y sus errores.

## Endpoints

| Método | Ruta | Descripción |
|---|---|---|
| POST | `/api/properties` | Dar de alta un inmueble |
| POST | `/api/properties/{id}/expenses` | Registrar un gasto del inmueble |
| GET | `/api/properties/{id}/expense-summary?year=2026` | Resumen anual: gastos del año, total por categoría y total general |

Respuestas: 
- `201` al crear.
- `200` en el resumen.
- `422` si los datos no son válidos (con el detalle de cada campo).
- `404` si el inmueble no existe.

### Dar de alta un inmueble

```json
POST /api/properties
{
  "cadastral_reference": "9872023VH5797S0001WX",
  "address": "Calle Mayor 1, Madrid"
}
```

- `cadastral_reference`: obligatoria, exactamente 20 caracteres alfanuméricos y única (acepta minúsculas y se guarda en mayúsculas).
- `address`: obligatoria, máximo 255 caracteres.

### Registrar un gasto

```json
POST /api/properties/1/expenses
{
  "category": "ibi",
  "amount": 450.75,
  "date": "2026-06-30",
  "description": "Recibo IBI"
}
```

- `category`: obligatoria. Uno de `ibi`, `comunidad`, `seguro`, `reparaciones`, `suministros`, `intereses_hipoteca`.
- `amount`: obligatorio, en euros, mayor que 0 y con 2 decimales como máximo.
- `date`: obligatoria, formato `AAAA-MM-DD`, no puede ser futura.
- `description`: opcional, máximo 255 caracteres.

### Resumen anual

```
GET /api/properties/1/expense-summary?year=2026
```

`year` es opcional; si no se indica, se usa el año actual.

```json
{
  "property_id": 1,
  "year": 2026,
  "expenses": [
    {
      "id": 1,
      "property_id": 1,
      "category": "ibi",
      "date": "2026-06-30",
      "description": "Recibo IBI",
      "created_at": "2026-11-30T11:30:51.000000Z",
      "updated_at": "2026-11-30T11:30:51.000000Z",
      "amount": "450.75"
    }
  ],
  "totals_by_category": {
    "ibi": "450.75",
    "comunidad": "0.00",
    "seguro": "0.00",
    "reparaciones": "0.00",
    "suministros": "0.00",
    "intereses_hipoteca": "0.00"
  },
  "total": "450.75"
}
```

## Decisiones

- **Estructura estándar de Laravel** (modelos, controladores y rutas en sus carpetas habituales).
- **Los gastos cuelgan del inmueble en la URL** (`/properties/{id}/expenses`), porque un gasto siempre pertenece a un inmueble. Si el inmueble no existe, Laravel responde 404 automáticamente.
- **El resumen se calcula al consultarlo**, no se guarda: así nunca queda desactualizado.
- **El año del resumen es un parámetro opcional** (`?year=`): por defecto el actual, pero permite consultar años anteriores, que es lo que se necesita para declarar.
- **Importes guardados en céntimos (entero)**: los decimales en coma flotante no son exactos (`0.1 + 0.2` no da `0.3`), y con enteros las sumas siempre cuadran. En la API se muestran en euros como texto (`"450.75"`).
- **Todas las categorías aparecen en el resumen**, con `0.00` si no hay gastos, para que la respuesta tenga siempre la misma forma.
- **Zona horaria `Europe/Madrid`**: para que la fecha de hoy sea de España.
- **Compatibilidad con PHP 8.3** fijada en `composer.json` (`config.platform.php`), para que las dependencias sean compatibles con la versión mínima pedida.
- **SQLite**: no requiere instalar nada y la base de datos se crea con un comando.
- **Referencia catastral en mayúsculas**: se acepta en minúsculas pero se guarda en mayúsculas, para que la misma referencia no se pueda dar de alta dos veces.

## Qué haría con más tiempo

- Autenticación (Laravel Sanctum) para que cada propietario solo vea sus inmuebles.
- Endpoints para listar, editar y borrar inmuebles y gastos.
- Mensajes de error en español y un 404 con mensaje propio.
- Validar los caracteres de control de la referencia catastral, no solo el formato.
