# How the foundation works

## Add a resource

    php artisan core:make-crud Organization Branch name:string opened_on:date
    php artisan migrate && npm run build

This writes the model, migration, repository, service, DTO, request, resource, controllers, routes,
pages, translations, permissions, menu entry and a test. A new module is created when needed.
Review the migration and the Nepali text, then add business rules in the service.

## API

    GET    /api/{resource}            list
    GET    /api/{resource}/options    id and label pairs for selects (max 100)
    GET    /api/{resource}/{id}
    POST   /api/{resource}
    PUT    /api/{resource}/{id}
    DELETE /api/{resource}/{id}       DELETE /api/{resource} with ids for many
    POST   /api/{resource}/{id}/restore

## Search, filter and sort

| Query                                 | Meaning                                                                |
| ------------------------------------- | ---------------------------------------------------------------------- |
| `?search=ram`                         | every column in `$searchable`                                          |
| `?search=code:HR;name:human`          | named fields (`searchFields`, `searchJoin` adjust operator and and/or) |
| `?filter[status]=active`              | exact filter, only `$filterable`                                       |
| `?filter[joined_on][from]=2026-01-01` | range with `from` and `to`                                             |
| `?sort=-created_at,name`              | only `$sortable`; `orderBy` and `sortedBy` also work                   |
| `?include=parent`                     | only `$includable`                                                     |
| `?per_page=50`                        | capped by `core.max_per_page`                                          |

Columns that are not listed are ignored, so a client cannot query what you did not allow.
A dotted name such as `parent.name` searches a relation.

## Repository cache

- On per repository (`$cacheable = true`) and globally (`REPOSITORY_CACHE`). `withoutCache()` skips it once.
- Keys include the SQL, bindings, eager loads and a version per table. A write through Laravel changes
  the table's version, so only queries that read that table are recomputed.
- Skipped inside transactions and for locking reads. A hand-written eager-load closure that cannot be
  fingerprinted skips the cache unless you set `cacheVariant('name')`.
- Results are stored as plain arrays, so Laravel 13's `serializable_classes` needs no allow-list.
- If a query reads a table in a way Core cannot see, list it in `$cacheTables`.
- Writes from outside Laravel are not detected: they show after `REPOSITORY_CACHE_TTL` seconds, or at
  once after `php artisan repository:flush <table>`. Use Redis in production.

## Writes

`create`, `update`, `delete` fire model events. `insertMany`, `upsertMany`, `updateWhere`, `deleteWhere`
do not; they run the write guards and fire `RepositoryBulkWritten`.

## Theme and fonts

Administrators pick light and dark primary, secondary, accent and sidebar colors, corner radius and
text size under Branding. The server writes them as CSS variables into the page, and readable
foreground colors are derived from them. Defaults: `Modules/Core/config/theme.php`.
Fonts are bundled (Inter and Noto Sans Devanagari), so no external font service is needed.

## Shared React pieces (`@core`)

ResourceList, ResourceForm, DataTable, Pagination, SearchInput, StatusBadge, PageHeader, FormField,
ConfirmDialog, loading, empty and error states; hooks useTrans, useCan, useApi, useListQuery, useApiForm.
`resources/js/core/index.ts` lists what is exported.
