# Rapi

Rapi is an Indonesian-language personal and small-business finance tracker. The production web app is a static page backed by Supabase Auth and Postgres.

## Production on Vercel

Vercel serves `rapi-v28.html` at the site root via `vercel.json`. Login and cross-device state sync use `supabase-client.js` and the public client configuration in `supabase-config.js`. Apply `supabase/migrations/20261219000000_app_states.sql` to the Supabase project when setting up a new environment.

Vercel does not execute this repository's legacy PHP backend. `.vercelignore` excludes `api/` and `local/` from deployments so PHP source files are not served as static files.

The Supabase publishable key is intended for browser use. Never put a Supabase service-role key or other secret in client-side files.

## Legacy PHP/MySQL

The PHP API and local SQLite adapter remain for the legacy Hostinger/local setup. See [HOSTINGER_SETUP.md](HOSTINGER_SETUP.md) and [TEST_LOKAL.md](TEST_LOKAL.md) for those instructions.
