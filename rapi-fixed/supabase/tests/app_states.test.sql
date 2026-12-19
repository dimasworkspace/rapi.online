begin;

select plan(9);

select has_table('public', 'app_states', 'state table exists');
select ok(
    (select relrowsecurity from pg_catalog.pg_class where oid = 'public.app_states'::pg_catalog.regclass),
    'row-level security is enabled'
);
select ok(
    exists (
        select 1
        from pg_catalog.pg_policies
        where schemaname = 'public'
          and tablename = 'app_states'
          and cmd = 'SELECT'
          and roles @> array['authenticated']::name[]
          and qual ilike '%auth.uid%'
          and qual ilike '%user_id%'
    ),
    'authenticated users can only select their own state'
);
select ok(
    pg_catalog.has_table_privilege('authenticated', 'public.app_states', 'SELECT'),
    'authenticated users can read state rows'
);
select ok(
    not pg_catalog.has_table_privilege('authenticated', 'public.app_states', 'INSERT'),
    'authenticated users cannot write around the revision check'
);
select ok(
    not pg_catalog.has_table_privilege('anon', 'public.app_states', 'SELECT'),
    'anonymous users cannot read state rows'
);
select ok(
    pg_catalog.has_function_privilege('authenticated', 'public.save_app_state(jsonb,bigint)', 'EXECUTE'),
    'authenticated users can save through the revision-checked function'
);
select ok(
    not pg_catalog.has_function_privilege('anon', 'public.save_app_state(jsonb,bigint)', 'EXECUTE'),
    'anonymous users cannot save state'
);

select pg_catalog.set_config('request.jwt.claim.sub', '10000000-0000-4000-8000-000000000001', true);
select throws_ok(
    $$select public.save_app_state(
        '{"ver":2,"books":[{"id":"b1","data":{"tx":[]}}],"cur":"b1"}'::jsonb,
        1
    )$$,
    'P0001',
    'sync_conflict',
    'stale revision cannot create a missing row'
);

select * from finish();

rollback;
