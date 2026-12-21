import { createClient } from "npm:@supabase/supabase-js@2";

const encoder = new TextEncoder();

function getRequiredEnv(name: string): string {
  const value = Deno.env.get(name);
  if (!value) {
    throw new Error(`Missing required environment variable: ${name}`);
  }
  return value;
}

function getAllowedOrigins(): Set<string> {
  const origins = new Set(
    getRequiredEnv("MOBILE_AUTH_ALLOWED_ORIGINS")
      .split(",")
      .map((origin) => origin.trim())
      .filter(Boolean),
  );
  if (origins.size === 0) {
    throw new Error("MOBILE_AUTH_ALLOWED_ORIGINS must contain at least one origin.");
  }
  return origins;
}

function isRecord(value: unknown): value is Record<string, unknown> {
  return typeof value === "object" && value !== null && !Array.isArray(value);
}

function response(
  body: Record<string, unknown>,
  status: number,
  origin: string | null,
  allowedOrigins: Set<string>,
): Response {
  const headers = new Headers({
    "Content-Type": "application/json",
    "Cache-Control": "no-store",
    Vary: "Origin",
  });

  if (origin && allowedOrigins.has(origin)) {
    headers.set("Access-Control-Allow-Origin", origin);
    headers.set("Access-Control-Allow-Headers", "authorization, apikey, content-type");
    headers.set("Access-Control-Allow-Methods", "POST, OPTIONS");
  }

  return new Response(status === 204 ? null : JSON.stringify(body), { status, headers });
}

function encodeBase64Url(bytes: Uint8Array): string {
  let binary = "";
  for (const byte of bytes) {
    binary += String.fromCharCode(byte);
  }
  return btoa(binary).replace(/\+/g, "-").replace(/\//g, "_").replace(/=+$/g, "");
}

async function hashCode(code: string): Promise<string> {
  const digest = await crypto.subtle.digest("SHA-256", encoder.encode(code));
  return Array.from(new Uint8Array(digest), (byte) => byte.toString(16).padStart(2, "0")).join("");
}

Deno.serve(async (request) => {
  let allowedOrigins: Set<string>;
  try {
    allowedOrigins = getAllowedOrigins();
  } catch (error) {
    console.error("Mobile auth handoff is not configured.", error);
    return new Response(JSON.stringify({ error: "mobile_auth_unavailable" }), {
      status: 500,
      headers: { "Content-Type": "application/json", "Cache-Control": "no-store" },
    });
  }

  const origin = request.headers.get("Origin");
  if (origin && !allowedOrigins.has(origin)) {
    return response({ error: "origin_not_allowed" }, 403, origin, allowedOrigins);
  }

  if (request.method === "OPTIONS") {
    return response({}, 204, origin, allowedOrigins);
  }
  if (request.method !== "POST") {
    return response({ error: "method_not_allowed" }, 405, origin, allowedOrigins);
  }

  let body: Record<string, unknown>;
  try {
    const parsed: unknown = await request.json();
    if (!isRecord(parsed)) {
      return response({ error: "invalid_request" }, 400, origin, allowedOrigins);
    }
    body = parsed;
  } catch {
    return response({ error: "invalid_request" }, 400, origin, allowedOrigins);
  }

  try {
    const supabaseUrl = getRequiredEnv("SUPABASE_URL");
    const anonKey = getRequiredEnv("SUPABASE_ANON_KEY");
    const serviceRoleKey = getRequiredEnv("SUPABASE_SERVICE_ROLE_KEY");
    const admin = createClient(supabaseUrl, serviceRoleKey, {
      auth: { autoRefreshToken: false, persistSession: false },
    });

    if (body.action === "create") {
      const authorization = request.headers.get("Authorization");
      if (!authorization) {
        return response({ error: "authentication_required" }, 401, origin, allowedOrigins);
      }

      const authClient = createClient(supabaseUrl, anonKey, {
        auth: { autoRefreshToken: false, persistSession: false },
        global: { headers: { Authorization: authorization } },
      });
      const { data: userData, error: userError } = await authClient.auth.getUser();
      if (userError || !userData.user) {
        return response({ error: "authentication_required" }, 401, origin, allowedOrigins);
      }

      const codeBytes = crypto.getRandomValues(new Uint8Array(32));
      const code = encodeBase64Url(codeBytes);
      const tokenHash = await hashCode(code);
      const now = new Date().toISOString();
      const { error: cleanupError } = await admin
        .from("mobile_auth_handoffs")
        .delete()
        .lt("expires_at", now);
      if (cleanupError) {
        throw cleanupError;
      }

      const { data: handoff, error: insertError } = await admin
        .from("mobile_auth_handoffs")
        .insert({ token_hash: tokenHash, user_id: userData.user.id })
        .select("expires_at")
        .single();
      if (insertError) {
        throw insertError;
      }

      return response({ code, expires_at: handoff.expires_at }, 200, origin, allowedOrigins);
    }

    if (body.action === "exchange") {
      if (typeof body.code !== "string" || !/^[A-Za-z0-9_-]{43}$/.test(body.code)) {
        return response({ error: "invalid_or_expired_code" }, 400, origin, allowedOrigins);
      }

      const tokenHash = await hashCode(body.code);
      const { data: userId, error: consumeError } = await admin.rpc(
        "consume_mobile_auth_handoff",
        { p_token_hash: tokenHash },
      );
      if (consumeError) {
        throw consumeError;
      }
      if (typeof userId !== "string") {
        return response({ error: "invalid_or_expired_code" }, 401, origin, allowedOrigins);
      }

      const { data: userData, error: userError } = await admin.auth.admin.getUserById(userId);
      if (userError || !userData.user?.email) {
        throw userError || new Error("Handoff account does not have an email address.");
      }

      const { data: linkData, error: linkError } = await admin.auth.admin.generateLink({
        type: "magiclink",
        email: userData.user.email,
      });
      if (linkError) {
        throw linkError;
      }

      const tokenHashForSession = linkData.properties?.hashed_token;
      if (!tokenHashForSession) {
        throw new Error("Supabase did not return a one-time sign-in token.");
      }

      return response(
        { token_hash: tokenHashForSession, user_id: userData.user.id },
        200,
        origin,
        allowedOrigins,
      );
    }

    return response({ error: "invalid_action" }, 400, origin, allowedOrigins);
  } catch (error) {
    console.error(
      "Mobile auth handoff failed.",
      error instanceof Error ? error.message : "Unknown error",
    );
    return response({ error: "mobile_auth_unavailable" }, 500, origin, allowedOrigins);
  }
});
