create table if not exists public.app_states (
    user_id uuid primary key references auth.users (id) on delete cascade,
    payload jsonb not null,
    revision bigint not null default 1 check (revision > 0),
    updated_at timestamptz not null default pg_catalog.now()
);

alter table public.app_states enable row level security;

grant usage on schema public to authenticated;
revoke all on table public.app_states from public, anon, authenticated;
grant select on table public.app_states to authenticated;

drop policy if exists "Users can read their own app state" on public.app_states;
create policy "Users can read their own app state"
    on public.app_states
    for select
    to authenticated
    using ((select auth.uid()) = user_id);

create or replace function public.save_app_state(
    p_state jsonb,
    p_expected_revision bigint
)
returns bigint
language plpgsql
security definer
set search_path = ''
as $function$
declare
    v_user_id uuid := auth.uid();
    v_revision bigint;
    v_book jsonb;
begin
    if v_user_id is null then
        raise exception using errcode = '28000', message = 'authentication_required';
    end if;

    if p_expected_revision is null or p_expected_revision < 0 then
        raise exception using errcode = '22023', message = 'invalid_revision';
    end if;

    if p_expected_revision > 0
       and not exists (
           select 1
           from public.app_states
           where user_id = v_user_id
       ) then
        raise exception using errcode = 'P0001', message = 'sync_conflict';
    end if;

    if pg_catalog.jsonb_typeof(p_state) is distinct from 'object'
       or pg_catalog.jsonb_typeof(p_state -> 'ver') is distinct from 'number'
       or p_state ->> 'ver' is distinct from '2'
       or pg_catalog.jsonb_typeof(p_state -> 'books') is distinct from 'array' then
        raise exception using errcode = '22023', message = 'invalid_state';
    end if;

    if pg_catalog.jsonb_array_length(p_state -> 'books') < 1
       or pg_catalog.jsonb_array_length(p_state -> 'books') > 30 then
        raise exception using errcode = '22023', message = 'invalid_books';
    end if;

    if p_state ->> 'cur' is null
       or not exists (
           select 1
           from pg_catalog.jsonb_array_elements(p_state -> 'books') as book(value)
           where book.value ->> 'id' = p_state ->> 'cur'
       ) then
        raise exception using errcode = '22023', message = 'invalid_current_book';
    end if;

    for v_book in
        select value
        from pg_catalog.jsonb_array_elements(p_state -> 'books') as book(value)
    loop
        if pg_catalog.jsonb_typeof(v_book) is distinct from 'object'
           or pg_catalog.jsonb_typeof(v_book -> 'data') is distinct from 'object' then
            raise exception using errcode = '22023', message = 'invalid_book';
        end if;

        if pg_catalog.jsonb_typeof(v_book -> 'data' -> 'tx') is distinct from 'array' then
            raise exception using errcode = '22023', message = 'invalid_transactions';
        end if;

        if pg_catalog.jsonb_array_length(v_book -> 'data' -> 'tx') > 50000 then
            raise exception using errcode = '22023', message = 'too_many_transactions';
        end if;
    end loop;

    if pg_catalog.octet_length(p_state::text) > 2097152 then
        raise exception using errcode = '22023', message = 'state_too_large';
    end if;

    insert into public.app_states as current_state (user_id, payload, revision, updated_at)
    values (v_user_id, p_state, 1, pg_catalog.now())
    on conflict (user_id) do update
        set payload = excluded.payload,
            revision = current_state.revision + 1,
            updated_at = pg_catalog.now()
        where current_state.revision = p_expected_revision
    returning revision into v_revision;

    if v_revision is null then
        raise exception using errcode = 'P0001', message = 'sync_conflict';
    end if;

    return v_revision;
end;
$function$;

revoke all on function public.save_app_state(jsonb, bigint) from public, anon, authenticated;
grant execute on function public.save_app_state(jsonb, bigint) to authenticated;
