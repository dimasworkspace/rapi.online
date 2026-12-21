create table if not exists public.mobile_auth_handoffs (
    token_hash text primary key check (token_hash ~ '^[0-9a-f]{64}$'),
    user_id uuid not null references auth.users (id) on delete cascade,
    expires_at timestamptz not null default (pg_catalog.now() + interval '5 minutes'),
    consumed_at timestamptz,
    created_at timestamptz not null default pg_catalog.now()
);

create index if not exists mobile_auth_handoffs_expires_at_idx
    on public.mobile_auth_handoffs (expires_at);

alter table public.mobile_auth_handoffs enable row level security;
revoke all on table public.mobile_auth_handoffs from public, anon, authenticated;
grant all on table public.mobile_auth_handoffs to service_role;

create or replace function public.consume_mobile_auth_handoff(p_token_hash text)
returns uuid
language sql
security definer
set search_path = ''
as $function$
    update public.mobile_auth_handoffs
    set consumed_at = pg_catalog.now()
    where token_hash = p_token_hash
      and consumed_at is null
      and expires_at > pg_catalog.now()
    returning user_id;
$function$;

revoke all on function public.consume_mobile_auth_handoff(text) from public, anon, authenticated;
grant execute on function public.consume_mobile_auth_handoff(text) to service_role;
