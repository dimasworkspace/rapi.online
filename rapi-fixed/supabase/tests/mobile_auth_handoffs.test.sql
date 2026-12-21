begin;

select plan(8);

select has_table('public', 'mobile_auth_handoffs', 'handoff table exists');
select ok(
    (select relrowsecurity from pg_catalog.pg_class where oid = 'public.mobile_auth_handoffs'::pg_catalog.regclass),
    'row-level security is enabled'
);
select ok(
    not pg_catalog.has_table_privilege('authenticated', 'public.mobile_auth_handoffs', 'SELECT'),
    'authenticated users cannot read handoff codes'
);
select ok(
    not pg_catalog.has_table_privilege('anon', 'public.mobile_auth_handoffs', 'INSERT'),
    'anonymous users cannot create handoff records'
);
select ok(
    pg_catalog.has_table_privilege('service_role', 'public.mobile_auth_handoffs', 'INSERT'),
    'server-side service role can create handoff records'
);
select ok(
    pg_catalog.has_function_privilege('service_role', 'public.consume_mobile_auth_handoff(text)', 'EXECUTE'),
    'server-side service role can consume handoff records'
);
select ok(
    not pg_catalog.has_function_privilege('authenticated', 'public.consume_mobile_auth_handoff(text)', 'EXECUTE'),
    'authenticated users cannot consume handoff records directly'
);
select ok(
    not pg_catalog.has_function_privilege('anon', 'public.consume_mobile_auth_handoff(text)', 'EXECUTE'),
    'anonymous users cannot consume handoff records'
);

select * from finish();

rollback;
