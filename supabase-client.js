(function (global) {
  "use strict";

  var config = global.RAPI_SUPABASE;
  var client = null;
  var initError = null;

  try {
    if (!config || !/^https:\/\/[a-z0-9-]+\.supabase\.co$/i.test(config.url || "") || !config.publishableKey) {
      throw new Error("Konfigurasi Supabase belum lengkap. Periksa supabase-config.js.");
    }
    if (!global.supabase || typeof global.supabase.createClient !== "function") {
      throw new Error("Library Supabase gagal dimuat. Periksa koneksi internet lalu muat ulang.");
    }
    client = global.supabase.createClient(config.url, config.publishableKey, {
      auth: {
        autoRefreshToken: true,
        detectSessionInUrl: true,
        persistSession: true
      }
    });
  } catch (error) {
    initError = error;
  }

  function throwSupabaseError(error) {
    var message = error && error.message ? error.message : "Permintaan Supabase gagal.";
    var code = error && error.code ? error.code : "supabase_error";
    var normalized = new Error(message);
    normalized.code = code;
    normalized.status = error && Number(error.status) ? Number(error.status) : 0;
    if (code === "P0001" && message.indexOf("sync_conflict") !== -1) {
      normalized.status = 409;
      normalized.message = "Catatan berubah di perangkat lain. Muat ulang data terbaru sebelum menyimpan lagi.";
    }
    if (code === "invalid_credentials" || /invalid login credentials/i.test(message)) {
      normalized.message = "Email atau password salah.";
    } else if (code === "email_not_confirmed") {
      normalized.message = "Konfirmasi email terlebih dahulu melalui tautan yang kami kirim.";
    } else if (code === "over_email_send_rate_limit" || code === "over_request_rate_limit") {
      normalized.message = "Terlalu banyak permintaan. Tunggu sebentar lalu coba lagi.";
    } else if (code === "weak_password") {
      normalized.message = "Gunakan password yang lebih kuat, minimal 12 karakter.";
    }
    throw normalized;
  }

  async function request(action, body) {
    if (!client) {
      throw initError || new Error("Supabase belum siap.");
    }

    var result;
    var error;
    if (action === "register") {
      result = await client.auth.signUp({
        email: body.email,
        password: body.password,
        options: { emailRedirectTo: global.location.href.split("?")[0].split("#")[0] }
      });
      error = result.error;
      if (error) throwSupabaseError(error);
      return { user: result.data.user, session: result.data.session };
    }

    if (action === "login") {
      result = await client.auth.signInWithPassword({ email: body.email, password: body.password });
      error = result.error;
      if (error) throwSupabaseError(error);
      return { user: result.data.user, session: result.data.session };
    }

    if (action === "request-reset") {
      result = await client.auth.resetPasswordForEmail(body.email, {
        redirectTo: global.location.href.split("?")[0].split("#")[0]
      });
      if (result.error) throwSupabaseError(result.error);
      return {
        message: "Jika email terdaftar, tautan pemulihan akan dikirim. Periksa kotak masuk dan folder spam."
      };
    }

    if (action === "reset-password") {
      result = await client.auth.updateUser({ password: body.password });
      if (result.error) throwSupabaseError(result.error);
      return { ok: true, message: "Password berhasil diubah. Silakan masuk kembali." };
    }

    if (action === "logout") {
      result = await client.auth.signOut({ scope: "local" });
      if (result.error) throwSupabaseError(result.error);
      return { ok: true };
    }

    if (action === "load") {
      result = await client.from("app_states").select("payload,revision").maybeSingle();
      if (result.error) throwSupabaseError(result.error);
      return {
        state: result.data ? result.data.payload : null,
        revision: result.data ? Number(result.data.revision) : 0
      };
    }

    if (action === "save") {
      result = await client.rpc("save_app_state", {
        p_state: body.state,
        p_expected_revision: body.revision
      });
      if (result.error) throwSupabaseError(result.error);
      var revision = Number(result.data);
      if (!Number.isSafeInteger(revision) || revision < 1) {
        throw new Error("Supabase mengembalikan nomor revisi yang tidak valid.");
      }
      return { ok: true, revision: revision };
    }

    throw new Error("Permintaan backend tidak dikenal.");
  }

  global.RapiBackend = {
    client: client,
    error: initError,
    request: request
  };
})(window);
