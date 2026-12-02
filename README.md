# FlipPlay Laravel API

REST API for the FlipPlay media catalog and personal collections, extended for Modul 5 with JWT authentication, protected routes, and public cover-image uploads.

## Requirements

- PHP 8.2 or later
- Composer
- SQLite with the PHP PDO SQLite extension

## Run locally

From this directory:

    composer install
    if (!(Test-Path .env)) { Copy-Item .env.example .env }
    php artisan key:generate
    php artisan jwt:secret
    if (!(Test-Path database/database.sqlite)) { New-Item -ItemType File database/database.sqlite | Out-Null }
    php artisan migrate --seed
    php artisan storage:link
    php artisan route:list --path=api
    php artisan serve --host=127.0.0.1 --port=8097

The API base URL is `http://127.0.0.1:8097/api`. Send `Accept: application/json` on API requests. Send `Content-Type: application/json` for JSON bodies. For uploads, use `multipart/form-data` and let Postman set its content type and boundary.

For an existing Modul 4 checkout, keep its `.env` and database; run `composer install`, `php artisan migrate --seed`, and `php artisan storage:link` to add Modul 5 without resetting existing records.

The database is SQLite at `database/database.sqlite`. The demo seeder creates:

- Demo user: `demo@flipplay.test`, password `password`
- Four FlipPlay media records
- The first two media records attached to the demo user's collection

## Authentication and route access

Register and login are public. Both return an access token; send it to protected routes with `Authorization: Bearer <token>`. `GET /api/media` and `GET /api/media/{media}` are public. Creating, updating, uploading a cover, deleting media, reading a user's collection, and logging out require a valid JWT. Collection routes also verify that the authenticated user owns the requested collection.

| Method | Endpoint | Access | Purpose |
| --- | --- | --- | --- |
| POST | `/api/auth/register` | Public | Register a user and return a JWT |
| POST | `/api/auth/login` | Public | Validate credentials and return a JWT |
| GET | `/api/me` | JWT | Show the authenticated profile |
| POST | `/api/auth/logout` | JWT | Invalidate the current token |
| GET | `/api/media` | Public | List media; accepts `search` and `category` filters |
| GET | `/api/media/{media}` | Public | Show a media record |
| POST | `/api/media` | JWT | Create media; accepts optional `cover_image` |
| PATCH / PUT | `/api/media/{media}` | JWT | Update media fields |
| POST | `/api/media/{media}/cover` | JWT | Upload or replace a cover image |
| DELETE | `/api/media/{media}` | JWT | Delete media and its uploaded cover |
| GET | `/api/users/{user}/collection` | JWT, owner only | Show the authenticated user's collection |
| POST | `/api/users/{user}/collection/{media}` | JWT, owner only | Attach media to the user's collection |
| DELETE | `/api/users/{user}/collection/{media}` | JWT, owner only | Detach media from the user's collection |

Registration input requires `name`, `email`, `password`, and `password_confirmation`. Passwords must be at least 8 characters. Invalid credentials return HTTP 401; validation errors return HTTP 422.

## Cover image upload

Use `POST /api/media/{media}/cover` with Bearer Token authorization and a `form-data` field named `cover_image` of type **File**. Accepted formats are JPG, JPEG, PNG, and WebP; the maximum size is 2 MB. The response includes `cover_path` and a public `cover_url`. The normal `PATCH /api/media/{media}` update also accepts `cover_image`; in Postman, send it as `form-data` with `_method=PATCH` so PHP parses the uploaded file.

Files are stored on Laravel's `public` disk under `storage/app/public/media/covers`. The `php artisan storage:link` command creates the `public/storage` symbolic link so the returned URL can serve the file. If the cover is replaced or its media is deleted, the old uploaded file is removed.

On Windows, if `storage:link` reports `Access is denied`, enable Developer Mode or run the terminal as Administrator, then run the command again.

## Postman demo

Import `postman/FlipPlay_API.postman_collection.json`. Its `base_url` defaults to `http://127.0.0.1:8097`. Run requests in order: the collection registers a fresh demo user, logs in, saves the returned JWT for protected requests, exercises public and protected endpoints, and checks failure responses. Before running the successful cover-upload request, open it in Postman and choose a local image file for the `cover_image` form-data field.

The API already uses Laravel's CORS middleware defaults. If a separate frontend runs on a different origin, publish and configure CORS for that exact frontend origin; Postman itself does not require CORS configuration.

## Existing Modul 4 API features

Media CRUD uses Form Requests, Eloquent resources, and the `Media`-`User` many-to-many relationship. Media titles are required and unique, and invalid request data returns JSON with field-level errors. API resources include relationships only when they have been loaded.
