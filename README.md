# Auth Broker for Amazon SP-API OAuth

A Laravel 10 service that centralizes Login With Amazon (LWA) authorization for multiple ERP tenants. The broker validates ERP signed requests, redirects sellers through Amazon LWA, stores encrypted refresh tokens, and delivers authorization results via secure webhooks or a pollable session API.

## Features

- Multi-tenant HMAC-authenticated `/v1/auth/init` endpoint with nonce and timestamp enforcement.
- PKCE-secured Amazon Login With Amazon authorization with Redis-backed state store.
- libsodium sealed refresh token storage in MySQL with per-app credentials.
- Seller metadata tracking and webhook delivery via queued jobs with exponential backoff.
- Pollable `/v1/auth/session/{id}` endpoint exposing safe authorization status fields only.

## Prerequisites

- PHP 8.1+
- MySQL 8+
- Redis 6+
- Apache (or another web server) with TLS (e.g. Certbot for certificates)
- Composer
- Node.js 18+ (for Laravel mix/Vite tooling if needed)

## Installation

1. Clone the repository onto your Ubuntu server.
2. Copy the environment file and update the values:

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

3. Edit `.env` and provide:
   - Database credentials for the `auth_broker` schema.
   - Redis connection details.
   - Amazon LWA client ID/secret, auth/token URLs, and scope.
   - `BROKER_MASTER_KEY_BASE64`: base64-encoded 32-byte master key for refresh token encryption.
   - HMAC header names and allowed return URL regex.

4. Install dependencies and run migrations:

   ```bash
   composer install --no-dev --optimize-autoloader
   php artisan migrate
   ```

5. Configure the queue worker (e.g. Supervisor or `php artisan queue:work`) so webhook jobs are processed.
6. Point your HTTPS virtual host (e.g. Apache + Certbot) at the Laravel `public/` directory.

## Authorization Flow

1. **ERP Initialization** – POST `/v1/auth/init` with JSON body containing `tenant_id`, `app_id`, and `return_url`. Sign the request using the canonical HMAC string `METHOD\nPATH\nSHA256(body)\nTIMESTAMP` and supply the signature plus timestamp and nonce headers.
2. **Redirect** – The broker responds with the Amazon authorization URL and a session ID. Redirect the seller to the provided URL.
3. **Amazon Callback** – Upon return to `/callback/amazon`, the broker exchanges the authorization code for a refresh token, encrypts it, stores seller metadata, queues webhook delivery, and renders a success page.
4. **Webhook / Polling** – The queued `DeliverAuthResultJob` sends a signed webhook to the ERP. Alternatively, the ERP can poll `/v1/auth/session/{id}` to check status.

## Table Overview

| Table | Purpose |
| --- | --- |
| `tenants` | Tenant registry (name, active flag). |
| `apps` | ERP applications per tenant with webhook and HMAC secrets. |
| `sellers` | Seller metadata (SPID + marketplace list). |
| `lwa_credentials` | Encrypted refresh tokens per tenant/app. |
| `auth_sessions` | PKCE session records, return URL, and status lifecycle. |
| `auth_events` | Audit log of key state changes. |

## HMAC Signing

Signature format for broker endpoints:

```
signature = HMAC_SHA256(secret, METHOD + "\n" + PATH + "\n" + SHA256(body) + "\n" + timestamp)
```

Headers used (configurable via `config/broker.php`):

- `X-Broker-Signature`
- `X-Broker-Timestamp` (UNIX epoch seconds)
- `X-Broker-Nonce`

Requests older than five minutes or nonce replays are rejected.

## Running Tests

```bash
php artisan test
```

Feature tests cover the full init → callback flow with mocked Amazon responses. Unit tests validate HMAC signing, PKCE generation, and refresh token encryption.

## Queue & Webhooks

Webhook delivery is handled by `DeliverAuthResultJob`, which signs payloads with the application's webhook secret and retries using the backoff schedule defined in `config/broker.php`. Configure a queue worker to avoid delivery delays.

## Security Notes

- Never log refresh tokens or secrets. Audit data is stored in `auth_events`.
- Use HTTPS everywhere and enforce strict CORS to trusted ERP domains.
- Rotate `BROKER_MASTER_KEY_BASE64` carefully; re-encrypt stored tokens if the key changes.

## License

This project is released under the MIT License.
