// C:\xampp\htdocs\v10\qr.cjs
const fs = require("fs");

(async () => {
  const baileys = await import("@whiskeysockets/baileys");
  const qrcodeTerm = (await import("qrcode-terminal")).default;

  const { default: makeWASocket, useMultiFileAuthState, DisconnectReason, Browsers, fetchLatestBaileysVersion } = baileys;

  const AUTH_DIR = "C:/V10Auth";
  const OWNER_NUMBER = "5512999999999"; // <-- SUBSTITUA pelo seu número (só dígitos)

  fs.mkdirSync(AUTH_DIR, { recursive: true });
  console.log("🔎 AUTH_DIR:", AUTH_DIR, "— contém:", fs.readdirSync(AUTH_DIR));

  try {
    const { state, saveCreds } = await useMultiFileAuthState(AUTH_DIR);
    console.log("✅ useMultiFileAuthState OK");

    const { version } = await fetchLatestBaileysVersion();
    console.log("📦 Versão WhatsApp Web:", version);

    const sock = makeWASocket({
      version,
      auth: state,
      logger: undefined,
      browser: Browsers.windows("Chrome"),
      connectTimeoutMs: 60000,
      keepAliveIntervalMs: 20000
    });

    let gotUpdate = false;
    let printedQR = false;

    // se em 8s não vier QR, tenta pairing code
    const watchdog = setTimeout(async () => {
      if (!gotUpdate && OWNER_NUMBER) {
        try {
          const code = await sock.requestPairingCode(OWNER_NUMBER);
          console.log("\n🔗 Pairing code (sem QR):", code, "\nNo celular: Configurações > Aparelhos conectados > Conectar com código.\n");
        } catch (e) {
          console.log("⚠️ Falha ao gerar pairing code:", e?.message || e);
        }
      }
    }, 8000);

    sock.ev.on("connection.update", (u) => {
      gotUpdate = true;
      const { connection, lastDisconnect, qr } = u;

      if (qr && !printedQR) {
        console.log("📲 Escaneie o QR abaixo (WhatsApp > Aparelhos conectados > Conectar com QR):");
        qrcodeTerm.generate(qr, { small: false });
        printedQR = true;
      }

      if (connection === "open") {
        clearTimeout(watchdog);
        console.log("✅ Conectado! (feche com Ctrl+C)");
      }

      if (connection === "close") {
        const code = lastDisconnect?.error?.output?.statusCode || 0;
        console.log("🚨 Fechou. Código:", code);
        if ([DisconnectReason.loggedOut, 401, 440].includes(code)) {
          try { fs.rmSync(AUTH_DIR, { recursive: true, force: true }); } catch {}
          console.log("🧹 Sessão limpa. Rode novamente para novo QR/código.");
          process.exit(1);
        }
      }
    });

    sock.ev.on("creds.update", async () => {
      try { await saveCreds(); console.log("💾 Creds salvas."); }
      catch(e) { console.log("⚠️ Falha ao salvar creds:", e?.message); }
    });
  } catch (e) {
    console.error("💥 Erro logo no início do qr.cjs:", e?.stack || e?.message || e);
  }
})();
