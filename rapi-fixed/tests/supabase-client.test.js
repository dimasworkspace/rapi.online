const assert = require("node:assert/strict");
const fs = require("node:fs");
const path = require("node:path");
const vm = require("node:vm");

const source = fs.readFileSync(path.join(__dirname, "..", "supabase-client.js"), "utf8");
const calls = [];
const state = { ver: 2, cur: "b1", books: [{ id: "b1", data: { tx: [] } }] };
let revision = 1;
let nextError = null;
const client = {
  auth: {
    signUp: async (credentials) => {
      calls.push(["signUp", credentials]);
      return { data: { user: { id: "user-1" }, session: null }, error: null };
    },
    signInWithPassword: async (credentials) => {
      calls.push(["signInWithPassword", credentials]);
      return { data: { user: { id: "user-1" }, session: { access_token: "test" } }, error: null };
    },
    resetPasswordForEmail: async (email, options) => {
      calls.push(["resetPasswordForEmail", email, options]);
      return { error: null };
    },
    updateUser: async (attributes) => {
      calls.push(["updateUser", attributes]);
      return { error: null };
    },
    signOut: async (options) => {
      calls.push(["signOut", options]);
      return { error: null };
    },
  },
  from(table) {
    calls.push(["from", table]);
    return {
      select(columns) {
        calls.push(["select", columns]);
        return {
          async maybeSingle() {
            return { data: { payload: state, revision }, error: null };
          },
        };
      },
    };
  },
  async rpc(name, args) {
    calls.push(["rpc", name, args]);
    if (nextError) {
      const error = nextError;
      nextError = null;
      return { data: null, error };
    }
    revision += 1;
    return { data: revision, error: null };
  },
};

const context = {
  RAPI_SUPABASE: {
    url: "https://example-project.supabase.co",
    publishableKey: "sb_publishable_test",
  },
  location: { href: "https://rapi.example/rapi-v28.html?ignored=1#hash" },
  supabase: {
    createClient(url, key, options) {
      calls.push(["createClient", url, key, options]);
      return client;
    },
  },
};
context.window = context;
vm.runInNewContext(source, context);

async function main() {
  const backend = context.RapiBackend;
  assert.ok(backend.client);
  assert.equal(backend.error, null);
  assert.equal(JSON.stringify(calls[0]), JSON.stringify([
    "createClient",
    "https://example-project.supabase.co",
    "sb_publishable_test",
    {
      auth: {
        autoRefreshToken: true,
        detectSessionInUrl: true,
        persistSession: true,
      },
    },
  ]));

  const signup = await backend.request("register", { email: "one@example.com", password: "password12345" });
  assert.equal(signup.user.id, "user-1");
  assert.equal(signup.session, null);

  const login = await backend.request("login", { email: "one@example.com", password: "password12345" });
  assert.equal(login.session.access_token, "test");

  const reset = await backend.request("request-reset", { email: "one@example.com" });
  assert.match(reset.message, /tautan pemulihan/i);
  assert.equal(calls.find((call) => call[0] === "resetPasswordForEmail")[2].redirectTo, "https://rapi.example/rapi-v28.html");

  await backend.request("reset-password", { password: "newpassword123" });
  assert.equal(JSON.stringify(calls.find((call) => call[0] === "updateUser")[1]), '{"password":"newpassword123"}');

  const loaded = await backend.request("load", {});
  assert.deepEqual(JSON.parse(JSON.stringify(loaded)), { state, revision: 1 });

  const saved = await backend.request("save", { state, revision: 1 });
  assert.deepEqual(JSON.parse(JSON.stringify(saved)), { ok: true, revision: 2 });
  assert.equal(JSON.stringify(calls.find((call) => call[0] === "rpc").slice(1)), JSON.stringify([
    "save_app_state",
    { p_state: state, p_expected_revision: 1 },
  ]));

  nextError = { code: "P0001", message: "sync_conflict", status: 400 };
  await assert.rejects(
    backend.request("save", { state, revision: 1 }),
    (error) => error.status === 409 && /Catatan berubah/.test(error.message),
  );

  await backend.request("logout", {});
  assert.equal(JSON.stringify(calls.find((call) => call[0] === "signOut")[1]), '{"scope":"local"}');

  await assert.rejects(backend.request("unknown", {}), /tidak dikenal/);
  console.log("Supabase adapter tests passed.");
}

main().catch((error) => {
  console.error(error);
  process.exitCode = 1;
});
