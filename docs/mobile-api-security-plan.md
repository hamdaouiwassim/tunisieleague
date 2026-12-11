# Mobile API Security Plan (`tn.tunisieleague.app`)

Goal: Restrict `/api/v1/*` so only the **TunisieLeague** Android app can consume it, blocking public scraping, `curl` scripts, and third-party browser requests.

> **Important Security Note:** Any static secret compiled into an APK can eventually be extracted if someone decompiles the app. That is why combining **Google Play Integrity attestation** (Phase 2) with **signed requests + rate limiting** (Phase 1) provides real defense-in-depth.

---

## Phase 1 — Immediate Protection (Laravel Middleware + Flutter Signing + Rate Limiting)

### 1. Disable Cross-Origin Browser Access (`config/cors.php`)
- Restrict `api/*` so external websites cannot call `/api/v1/*` from browsers (`allowed_origins => []`).

### 2. Signed Request Middleware (`VerifyMobileApp` on `routes/api.php`)
Require every `/api/v1/*` request to include:
- `X-App-Id`: `tn.tunisieleague.app`
- `X-Timestamp`: current UTC Unix timestamp (reject requests outside ±60 seconds to prevent replay attacks)
- `X-Signature`: `HMAC-SHA256("<METHOD>|<PATH>|<TIMESTAMP>", APP_API_SECRET)`

Configuration:
- Store `APP_API_SECRET` in Laravel `.env` (and `.env.example` placeholder, never commit real secrets).
- Pass the secret into Flutter at build time via `--dart-define=API_SECRET=...`.
- Update `mobile/lib/services/api_service.dart` to sign every `GET`/`POST` request automatically.

### 3. Strict Per-Device & Per-IP Rate Limiting
Configure `RateLimiter::for('mobile-api', ...)` in `AppServiceProvider`:
- `60 requests/min` per `device_id` / IP for read endpoints
- `10 requests/min` for `POST /api/v1/matches/{match}/motm-vote`

---

## Phase 2 — Production App Attestation (Google Play Integrity API)

Once the app is uploaded to Google Play (even on an internal/closed test track):

1. **Android (`mobile/`)**:
   - Integrate the **Google Play Integrity API** in `MainActivity.kt` (or a Flutter plugin) to request a hardware-backed integrity token from Google Play.
2. **Laravel Handshake (`POST /api/v1/auth/handshake`)**:
   - Verify the Play Integrity token with Google's server API (confirming package name `tn.tunisieleague.app`, release signing certificate SHA-256, and a genuine Android device).
   - Issue a short-lived signed **Bearer token** (e.g. 30–60 minutes TTL) that `ApiService` attaches to all `/api/v1/*` calls.
   - Blocks cloned APKs, scripts, and unauthorized clients even if the Phase 1 secret is extracted.

---

## Phase 3 — Transport & Asset Hardening

- **HTTPS-only**: Point production builds to `https://tunisieleague.tn/api/v1` and remove `android:usesCleartextTraffic="true"` from `mobile/android/app/src/main/AndroidManifest.xml` before release.
- **Optional SSL Pinning**: Pin the server certificate/public key in Flutter's `HttpClient` to prevent MITM proxy inspection of headers/tokens.
- **Media Assets**: Keep `public/storage/*` and `public/images/*` publicly accessible (used by both the website and `Image.network` in Flutter).
