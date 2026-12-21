# Rapi

Rapi is an Indonesian-language personal and small-business finance tracker. The current Supabase-backed app is in [`rapi-fixed/`](rapi-fixed/).

## Run locally

Configure the Supabase project in `rapi-fixed/supabase-config.js`, apply the migration in `rapi-fixed/supabase/migrations/`, then run:

- Windows: `rapi-fixed/start-lokal.bat`
- macOS/Linux: `cd rapi-fixed && ./start-lokal.sh`

See [`rapi-fixed/TEST_LOKAL.md`](rapi-fixed/TEST_LOKAL.md) for local setup and testing.

## Deploy

Deploy the static bundle from [`rapi-fixed/`](rapi-fixed/) to Hostinger. Follow [`rapi-fixed/HOSTINGER_SETUP.md`](rapi-fixed/HOSTINGER_SETUP.md) for Supabase Auth redirects, RLS migration, and production checks. The production ZIP is `rapi-fixed-hostinger.zip`.

The legacy PHP/MySQL implementation and its SQLite test adapter remain in the repository-root `api/` and `local/` folders; they are not included in the Supabase deployment bundle.

## Mobile beta

The Android/iOS Capacitor wrapper, beta install page, and one-time QR sign-in handoff are in [`mobile/`](mobile/). See [`mobile/README.md`](mobile/README.md) for build and distribution requirements. Store/TestFlight download links and production Supabase deployment are not configured yet.
