// bot.js (ESM) — versão completa, sem cortes
// ✅ Sem duplicação (dedupe por id + por texto usando canonicalKey)
// ✅ Você vê as mensagens do bot na MESMA conversa do cliente
// ✅ Regra de ouro aplicada: responde sempre no mesmo JID (LID/PN) que chegou
// ✅ Estados internos usam canonicalKey estável (pnDigits quando disponível)
//
// Requisitos: Node 18+, "type":"module" no package.json

import makeWASocket, {
  useMultiFileAuthState,
  DisconnectReason,
  fetchLatestBaileysVersion,
  Browsers,
  makeCacheableSignalKeyStore,
  delay,
  jidDecode,
} from "@whiskeysockets/baileys"

import express from "express"
import fs from "fs"
import path from "path"
import qrcode from "qrcode-terminal"
import pino from "pino"
import net from "net"
import http from "http"
import https from "https"

import { buscarNoBanco, db } from "./db.js"
import { interpretarMensagem } from "./interpretador.js"
import { gerarPDF } from "./pdf.js"

import {
  buscarAparelhosPorPalavra,
  listarCatalogoPorCondicao,
  formatarLegendaAparelho
} from "./estoque_celulares.js"
// =======================================================
// 🌐 EXPRESS (PDFs)
// =======================================================
const app = express()
const PORT = 3000

const pedidosDir = "C:/xampp/htdocs/v10/pedidos"

if (!fs.existsSync(pedidosDir)) {
  console.error("❌ Pasta 'v10/pedidos' não encontrada!")
} else {
  console.log("📂 Servindo PDFs de:", pedidosDir)
}

app.use("/pedidos", express.static(pedidosDir))

app.get("/pedidos", (req, res) => {
  fs.readdir(pedidosDir, (err, files) => {
    if (err) return res.status(500).send("Erro ao listar PDFs.")
    if (files.length === 0) return res.send("Nenhum PDF disponível.")
    const links = files
      .map(f => `<a href="/pedidos/${f}" target="_blank">${f}</a>`)
      .join("<br>")
    res.send(`<h3>📄 PDFs disponíveis:</h3>${links}`)
  })
})

app.listen(PORT, () => console.log(`✅ Server rodando em http://localhost:${PORT}`))

// =======================================================
// 🧠 ESTADOS EM MEMÓRIA (AGORA EM canonicalKey)
// =======================================================
const carrinhos = {}               // { canonicalKey: [ {categoria, modelo, preco, quantidade, marca?} ] }
const aguardandoEscolha = {}       // { canonicalKey: { itemPedido, opcoes:[...], quantidade } }
const filaPedidos = {}             // { canonicalKey: [ {categoria, modelo, quantidade, marca?} ] }
const atendenteAtivo = {}          // { canonicalKey: true }
const timeouts = {}               // { canonicalKey: { aviso: Timeout, fim: Timeout } }
const aguardandoClienteFinal = {} // { canonicalKeyInterno: { itens:[...], pedidoTempId?, escolhas? } }
const timeoutsHumano = {}         // timers específicos do modo humano por cliente

const fluxoAparelhos = {}   // { canonicalKey: { etapa: "esperando_tipo", palavraChave: "s24" | null } }

// guarda o último PN digits conhecido para cada canonicalKey
const clientPnDigits = {}         // { canonicalKey: "5512999..." }

// guarda o último JID preferido (LID/PN) que a pessoa usou
const lastPreferred = {}          // { canonicalKey: { jid, mode:'lid'|'pn'|undefined } }

const vitrineSelections = {}      // { buttonId: { canonicalKey, aparelho:{...} } }

const vitrinePorCliente = {}



// =======================================================
// 👮‍♂️ NÚMEROS / PERMISSÕES
// =======================================================
const ADMIN_NUMEROS = new Set([
  "5512997026909@s.whatsapp.net", // Ney
  "5512991092913@s.whatsapp.net", // Tay
  "5512992157731@s.whatsapp.net", // Josue
  "5512992249450@s.whatsapp.net", // Mikaela
])

const ADMIN_NUMERO = Array.from(ADMIN_NUMEROS)[0] || "55XXXXXXXXXXX@s.whatsapp.net"

const INTERNOS = new Set([
  "5512992438547@s.whatsapp.net", // Daniel
  "5512991092913@s.whatsapp.net", // Tay
  "5512992249450@s.whatsapp.net", // Mikaela
  "5512997026909@s.whatsapp.net", // Ney
  "5512991235862@s.whatsapp.net", // Aleky
  "5512992157731@s.whatsapp.net", // Josue
  "5512991294438@s.whatsapp.net", // João Luska
  "5512996309293@s.whatsapp.net", // Pamela
  "5512981964272@s.whatsapp.net", // Loja
])

const NUMERO_DONO = "55XXXXXXXXXXX@s.whatsapp.net"

// =======================================================
// 🔧 HELPERS LID/PN REAL
// =======================================================
const digitsFromJid = (jid) => (jid || "").replace(/[^\d]/g, "")

async function getPnDigitsForDb(msg, sock) {
  const jid = msg?.key?.remoteJid || ""
  const alt = msg?.key?.remoteJidAlt || msg?.key?.participantAlt || ""

  if (alt.endsWith("@s.whatsapp.net")) return digitsFromJid(alt)
  if (jid.endsWith("@s.whatsapp.net")) return digitsFromJid(jid)

  try {
    const decoded = jidDecode(jid)
    if (decoded?.server === "lid" || jid.endsWith("@lid")) {
      const pn = await sock?.signalRepository?.lidMapping?.getPNForLID?.(jid)
      if (pn) return digitsFromJid(pn)
    }
  } catch {}

  return null
}

// canonicalKey: usa pnDigits quando existe, senão remoto
async function getCanonicalContext(msg, sock) {
  const remote = msg?.key?.remoteJid || ""
  const pnDigits = (await getPnDigitsForDb(msg, sock)) || digitsFromJid(remote)
  const isGroup = remote.endsWith("@g.us")

  const canonicalKey = isGroup
    ? remote
    : (pnDigits && pnDigits.length >= 10 ? `pn:${pnDigits}` : remote)

  let preferred = { jid: remote, mode: undefined }
  if (remote.endsWith("@lid")) preferred = { jid: remote, mode: "lid" }
  else if (remote.endsWith("@s.whatsapp.net")) preferred = { jid: remote, mode: "pn" }

  lastPreferred[canonicalKey] = preferred
  if (pnDigits) clientPnDigits[canonicalKey] = pnDigits

  return { remote, pnDigits, canonicalKey, preferred }
}

// achar canonicalKey ativo pelo número (digits) — admin "sair 5512..."
function findActiveKeyByDigits(digits) {
  if (!digits) return null
  const alvo = String(digits)
  const keyTry = `pn:${alvo}`
  if (atendenteAtivo[keyTry]) return keyTry

  for (const k of Object.keys(atendenteAtivo)) {
    if (clientPnDigits[k] === alvo) return k
    if (k === keyTry) return k
  }
  return null
}

// sets de dígitos para admins/internos
const ADMIN_DIGITS = new Set([...ADMIN_NUMEROS].map(digitsFromJid))
const INTERNOS_DIGITS = new Set([...INTERNOS].map(digitsFromJid))
const DONO_DIGITS = digitsFromJid(NUMERO_DONO)

// =======================================================
// 🧯 DEDUPE DE UPSERT
// =======================================================
const seenMsgs = new Map()

function alreadySeenId(id) {
  if (!id) return false
  const now = Date.now()
  const last = seenMsgs.get(id)
  if (last && (now - last) < 60_000) return true
  seenMsgs.set(id, now)

  if (seenMsgs.size > 5000) {
    for (const [k, t] of seenMsgs) {
      if ((now - t) > 60_000) seenMsgs.delete(k)
    }
  }
  return false
}

// dedupe extra: mesma mensagem chegando lid+pn quase ao mesmo tempo
const lastInbound = {} // { canonicalKey: { text, at } }

function alreadySeenText(canonicalKey, text) {
  const now = Date.now()
  const last = lastInbound[canonicalKey]
  if (last && last.text === text && (now - last.at) < 2500) return true
  lastInbound[canonicalKey] = { text, at: now }
  return false
}

// =======================================================
// 📤 SEND SMART (SEMPRE NO MESMO JID DE ENTRADA)
// =======================================================
async function sendSmart(sock, canonicalKey, content, msg = null) {
  let pref = lastPreferred[canonicalKey]

  // se veio msg, prioriza o JID dela (regra de ouro)
  if (msg?.key?.remoteJid) {
    const r = msg.key.remoteJid
    if (r.endsWith("@lid")) pref = { jid: r, mode: "lid" }
    else if (r.endsWith("@s.whatsapp.net")) pref = { jid: r, mode: "pn" }
    else pref = { jid: r, mode: undefined }
    lastPreferred[canonicalKey] = pref
  }

  // fallback se não tiver preferido
  if (!pref?.jid) {
    const digits = clientPnDigits[canonicalKey]
    if (digits) pref = { jid: `${digits}@s.whatsapp.net`, mode: "pn" }
  }

  const jid = pref?.jid || canonicalKey
  const mode = pref?.mode

  try {
    if (mode) {
      // Baileys v7 aceita addressingMode (quando disponível)
      return await sock.sendMessage(jid, content, { addressingMode: mode })
    }
    return await sock.sendMessage(jid, content)
  } catch (e) {
    // último fallback sem options
    try { return await sock.sendMessage(jid, content) } catch {}
  }
}

// =======================================================
// 📢 HELPERS DE BROADCAST
// =======================================================
async function notifyAdmins(sock, text) {
  for (const jid of ADMIN_NUMEROS) {
    try { await sock.sendMessage(jid, { text }) } catch {}
  }
}

async function notifyAtendentes(sock, text) {
  for (const jid of INTERNOS) {
    try { await sock.sendMessage(jid, { text }) } catch {}
  }
}

// =======================================================
// 🔧 HELPERS GERAIS
// =======================================================
async function urlExists(urlStr) {
  return new Promise((resolve) => {
    try {
      const u = new URL(urlStr)
      const lib = u.protocol === "https:" ? https : http

      const req = lib.request(
        {
          method: "HEAD",
          hostname: u.hostname,
          port: u.port || (u.protocol === "https:" ? 443 : 80),
          path: u.pathname + u.search,
          timeout: 3000
        },
        (res) => {
          const ok = res.statusCode >= 200 && res.statusCode < 400
          resolve(ok)
        }
      )

      req.on("error", () => resolve(false))
      req.on("timeout", () => {
        req.destroy()
        resolve(false)
      })
      req.end()
    } catch {
      // URL inválida, já considera que não existe
      resolve(false)
    }
  })
}

function precoToNumber(raw) {
  if (raw == null) return 0

  if (typeof raw === "number") {
    return raw
  }

  if (typeof raw === "string") {
    let s = raw.trim()
    if (!s) return 0

    // Caso BR: "1.499,90"
    if (s.includes(".") && s.includes(",")) {
      s = s.replace(/\./g, "").replace(",", ".")
    } else if (s.includes(",")) {
      // Caso "1499,90"
      s = s.replace(",", ".")
    }
    const n = parseFloat(s)
    return Number.isNaN(n) ? 0 : n
  }

  return 0
}

async function enviarAparelhoVitrine(sock, canonicalKey, row, msg) {
  const caption = formatarLegendaAparelho(row)

  console.log("[DEBUG vitrine] Enviando aparelho:", {
    id: row.id,
    marca: row.marca,
    modelo: row.modelo,
    foto_url: row.foto_url,
    preco: row.preco,
    preco_venda: row.preco_venda,
    cor: row.cor,
    condicao: row.condicao,
    observacao: row.observacao,
    armazenamento: row.armazenamento
  })

  // 🔢 preço bruto vindo do banco (ajuste aqui se seus campos tiverem outro nome)
  const precoRaw =
    row.preco ??
    row.preco_venda ??
    row.precoVenda ??
    row.valor ??
    0

  const preco = precoToNumber(precoRaw)

  const armazenamento = row.armazenamento || null
  const estado        = row.condicao || row.estado || null
  const cor           = row.cor || null
  const observacao    = row.observacao || row.obs || null
  const descricao     = row.descricao || row.descricao_detalhada || null

if (!vitrinePorCliente[canonicalKey]) vitrinePorCliente[canonicalKey] = {}
vitrinePorCliente[canonicalKey][row.id] = {
  aparelho_id: row.id,          // 🔹 guarda o ID do aparelho
  categoria: "aparelho",
  marca: row.marca || null,
  modelo: row.modelo || "",
  armazenamento,
  cor,
  estado,
  observacao,
  descricao,

  saude_bateria: row.saude_bateria || null,

  qualidade: estado || armazenamento || null,
  preco,
  quantidadePadrao: 1,
}




  const textoBase =
    caption +
    "\n\n✅ Para *adicionar este aparelho ao carrinho*, responda com:\n" +
    `👉 *aparelho ${row.id}*`

  try {
    const temUrl = row.foto_url && String(row.foto_url).trim() !== ""
    const url = temUrl ? String(row.foto_url).trim() : null

    if (url && await urlExists(url)) {
      console.log("[DEBUG vitrine] URL OK, enviando foto:", url)
      await sendSmart(
        sock,
        canonicalKey,
        {
          image: { url },
          caption: textoBase
        },
        msg
      )
    } else {
      console.log("[DEBUG vitrine] Sem foto válida, enviando só texto")
      await sendSmart(
        sock,
        canonicalKey,
        {
          text: textoBase
        },
        msg
      )
    }
  } catch (e) {
    console.error("[ERRO vitrine] Falha ao enviar aparelho (foto ou texto):", e)
    // fallback final: tenta pelo menos o texto simples
    try {
      await sendSmart(sock, canonicalKey, { text: caption }, msg)
    } catch (e2) {
      console.error("[ERRO vitrine] Falha no fallback texto:", e2)
    }
  }
}



function slugNome(nome) {
  return String(nome || "")
    .normalize("NFD").replace(/[\u0300-\u036f]/g, "")
    .replace(/[^a-z0-9]+/gi, "_")
    .replace(/^_+|_+$/g, "")
    .toLowerCase()
}

function agendarFimHumano(sock, canonicalKey, ms = 300000) { // 5min
  if (timeoutsHumano[canonicalKey]) clearTimeout(timeoutsHumano[canonicalKey])
  timeoutsHumano[canonicalKey] = setTimeout(async () => {
    if (atendenteAtivo[canonicalKey]) {
      delete atendenteAtivo[canonicalKey]
      await resetCliente(sock, canonicalKey,
        "⌛ Atendimento encerrado (sem resposta do cliente). Você voltou ao atendimento automático."
      )
    }
  }, ms)
}

async function resetCliente(sock, canonicalKey, msg = null) {
  carrinhos[canonicalKey] = []
  filaPedidos[canonicalKey] = []
  delete aguardandoEscolha[canonicalKey]
  delete aguardandoClienteFinal[canonicalKey]
  delete atendenteAtivo[canonicalKey]
  delete fluxoAparelhos[canonicalKey]
  delete vitrinePorCliente[canonicalKey]


  if (timeouts[canonicalKey]) {
    const t = timeouts[canonicalKey]
    if (t.aviso) clearTimeout(t.aviso)
    if (t.fim) clearTimeout(t.fim)
    delete timeouts[canonicalKey]
  }

  if (timeoutsHumano[canonicalKey]) {
    clearTimeout(timeoutsHumano[canonicalKey])
    delete timeoutsHumano[canonicalKey]
  }

  // NOVO: limpa seleções da vitrine desse cliente
  for (const [btnId, info] of Object.entries(vitrineSelections)) {
    if (info.canonicalKey === canonicalKey) {
      delete vitrineSelections[btnId]
    }
  }

  if (msg) {
    await sendSmart(sock, canonicalKey, { text: msg })
  }
}


// 2m30 aviso + fecha 3m
function resetInatividade(sock, canonicalKey, totalMs = 180000) {
  if (!timeouts[canonicalKey]) timeouts[canonicalKey] = {}
  const t = timeouts[canonicalKey]

  if (t.aviso) clearTimeout(t.aviso)
  if (t.fim) clearTimeout(t.fim)

  t.aviso = setTimeout(async () => {
    if (timeouts[canonicalKey]) {
      await sendSmart(sock, canonicalKey, {
        text: "⚠️ Sua conversa será encerrada em 30 segundos por inatividade."
      })
    }
  }, Math.max(0, totalMs - 30000))

  t.fim = setTimeout(async () => {
    if (timeouts[canonicalKey]) {
      try { await resetCliente(sock, canonicalKey, "⌛ Conversa encerrada por inatividade. Tudo foi resetado.") } catch {}
    }
  }, totalMs)
}

function addCarrinho(canonicalKey, it) {
  if (!carrinhos[canonicalKey]) carrinhos[canonicalKey] = []
  const key = (x) => `${x.categoria}|${(x.modelo||"").toLowerCase()}|${(x.qualidade||"").toLowerCase()}`
  const idx = carrinhos[canonicalKey].findIndex(x => key(x) === key(it) && x.preco === it.preco)
  if (idx >= 0) carrinhos[canonicalKey][idx].quantidade += it.quantidade
  else carrinhos[canonicalKey].push({ ...it })
}

async function mostrarCarrinho(sock, canonicalKey, msg) {
  const itens = carrinhos[canonicalKey] || []
  if (!itens.length) {
    await sendSmart(sock, canonicalKey, { text: "🛒 Seu carrinho está vazio." }, msg)
    return
  }

  let total = 0
  let txt = "🛒 *Carrinho:*\n\n"

  itens.forEach((i) => {
    const precoNum = precoToNumber(i.preco)
    const qtd = Number(i.quantidade || 1)
    const sub = precoNum * qtd
    total += sub

    const marcaTxt = i.marca ? i.marca + " " : ""
    const detalhes = []

    if (i.armazenamento) detalhes.push(i.armazenamento)          // ex: 256GB
    if (i.cor)           detalhes.push(`Cor: ${i.cor}`)          // ex: Cor: Creme
    if (i.estado || i.qualidade) {
      detalhes.push(i.estado || i.qualidade)                     // ex: Novo / Usado
    }

    if (i.saude_bateria) {
      detalhes.push(`Saúde bateria: ${i.saude_bateria}`)         // 🔋 entra aqui
    }

    if (i.descricao) {
      const desc = String(i.descricao).trim()
      if (desc) detalhes.push(desc)
    }

    if (i.observacao)   detalhes.push(i.observacao)


    const detTxt = detalhes.length ? ` [${detalhes.join(" | ")}]` : ""


    txt += `• ${qtd}x ${i.categoria.toUpperCase()} ${marcaTxt}${i.modelo}${detTxt} → R$ ${sub.toFixed(2)}\n`
  })

  txt += `\n💰 *Total:* R$ ${total.toFixed(2)}\n\nComandos: *finalizar*, *cancelar*`
  await sendSmart(sock, canonicalKey, { text: txt }, msg)
}


async function processarFila(sock, canonicalKey, msg) {
  if (!filaPedidos[canonicalKey]?.length) return

  const pedido = filaPedidos[canonicalKey].shift()
  const lista = await buscarNoBanco(pedido.categoria, pedido.modelo, 15)

  if (!lista.length) {
    await sendSmart(sock, canonicalKey, {
      text: `⚠️ Não encontrei ${pedido.categoria} para "${pedido.modelo}".`
    }, msg)
    if (filaPedidos[canonicalKey]?.length) return processarFila(sock, canonicalKey, msg)
    return
  }

  const opcoesTxt = lista.map((r, i) => {
    const q = r.qualidade ? ` (${r.qualidade})` : ""
    const marcaTxt = r.marca ? r.marca + " " : ""
    return `*${i+1}.* ${pedido.categoria.toUpperCase()} ${marcaTxt}${r.modelo}${q} → R$ ${Number(r.preco).toFixed(2)}`
  }).join("\n")

  aguardandoEscolha[canonicalKey] = {
    itemPedido: pedido,
    opcoes: lista.map(r => ({ ...r })),
    quantidade: Math.max(1, +pedido.quantidade || 1)
  }

  await sendSmart(sock, canonicalKey, {
    text:
      `📒 *Opções para ${pedido.categoria.toUpperCase()} "${pedido.modelo}"*:\n\n` +
      `${opcoesTxt}\n\nResponda com o *número* da opção.\nDigite *voltar* para cancelar`
  }, msg)
}

// =======================================================
// ✅ AUTH / STARTBOT CORRIGIDO
// =======================================================
const AUTH_DIR   = "C:/V10Auth/auth"
const BACKUP_DIR = "C:/V10Auth/auth_backup"
fs.mkdirSync(AUTH_DIR, { recursive: true })
fs.mkdirSync(BACKUP_DIR, { recursive: true })

let sock = null
let reconnecting = false
let backupTimer = null

function latestBackupFolder() {
  if (!fs.existsSync(BACKUP_DIR)) return null
  const backups = fs.readdirSync(BACKUP_DIR)
    .filter(f => f.startsWith("auth_"))
    .sort()
  if (!backups.length) return null
  return path.join(BACKUP_DIR, backups[backups.length - 1])
}

async function loadVersionSafe() {
  try {
    const r = await fetchLatestBaileysVersion()
    if (r?.version) return r.version
  } catch {
    console.log("⚠️ fetchLatestBaileysVersion falhou, seguindo sem version fixa…")
  }
  return undefined
}

export async function startBot() {
  if (reconnecting) return
  reconnecting = true

  if (sock) {
    try { sock.end?.() } catch {}
    sock = null
  }

  const { state, saveCreds } = await useMultiFileAuthState(AUTH_DIR)
  const version = await loadVersionSafe()

  sock = makeWASocket({
    ...(version ? { version } : {}),
    auth: {
      creds: state.creds,
      keys: makeCacheableSignalKeyStore(state.keys, pino({ level: "silent" })),
    },
    logger: pino({ level: "silent" }),
    browser: Browsers.windows("Chrome"),
    connectTimeoutMs: 60_000,
    keepAliveIntervalMs: 20_000,
    markOnlineOnConnect: false,
    syncFullHistory: false,
  })

  sock.ev.on("creds.update", async () => {
    try { await saveCreds() } catch {}

    if (backupTimer) return
    backupTimer = setTimeout(() => {
      backupTimer = null
      try {
        const dest = path.join(BACKUP_DIR, `auth_${Date.now()}`)
        fs.cpSync(AUTH_DIR, dest, { recursive: true })
        console.log("💾 Backup de auth criado:", dest)
      } catch (e) {
        console.log("⚠️ Falha ao criar backup:", e?.message)
      }
    }, 60_000)
  })

  sock.ev.on("connection.update", async (update) => {
    const { connection, lastDisconnect, qr } = update

    if (qr) {
      console.log("📲 Escaneie o QR Code:")
      qrcode.generate(qr, { small: true })
    }

    if (connection === "open") {
      reconnecting = false
      console.log("✅ Bot conectado com sucesso!")
      return
    }

    if (connection === "close") {
      const code = lastDisconnect?.error?.output?.statusCode
      console.log("🚨 Conexão fechada:", code, lastDisconnect?.error?.message)

      const isLoggedOut = code === DisconnectReason.loggedOut || code === 401

      if (isLoggedOut) {
        console.log("⚠️ Sessão inválida. Tentando restaurar último backup…")
        try {
          const latest = latestBackupFolder()
          fs.rmSync(AUTH_DIR, { recursive: true, force: true })

          if (latest) {
            fs.cpSync(latest, AUTH_DIR, { recursive: true })
            console.log("✅ Auth restaurada de:", latest)
          } else {
            console.log("❌ Sem backup válido. Vai gerar QR novo.")
          }
        } catch (e) {
          console.log("❌ Falha ao restaurar auth:", e?.message)
          try { fs.rmSync(AUTH_DIR, { recursive: true, force: true }) } catch {}
        }
      }

      reconnecting = false
      await delay(3000)
      startBot()
    }
  })

  // =======================================================
  // 📨 HANDLER DE MENSAGENS
  // =======================================================
  sock.ev.on("messages.upsert", async ({ messages }) => {
    const msg = messages[0]
    if (!msg?.message || msg.key.fromMe) return
    if (alreadySeenId(msg?.key?.id)) return

    const { remote, pnDigits, canonicalKey } = await getCanonicalContext(msg, sock)




    const texto =
      msg.message.conversation ||
      msg.message.extendedTextMessage?.text ||
      msg.message.imageMessage?.caption ||
      msg.message.videoMessage?.caption ||
      ""

    if (!texto?.trim()) return
    if (!remote.endsWith("@g.us") && alreadySeenText(canonicalKey, texto.trim())) return

    const isAdmin = ADMIN_DIGITS.has(pnDigits)
    const isInterno = INTERNOS_DIGITS.has(pnDigits)

    let clienteNome = "Cliente"

    // ... (bloco de grupos etc)




    // ADMIN passa sempre
    if (!isAdmin && !remote.endsWith("@g.us")) {
      const pnJid = pnDigits ? `${pnDigits}@s.whatsapp.net` : null
      const [rows] = await db.query(
        `SELECT id, nome, numero
           FROM clientes
          WHERE numero = ?
             OR numero = ?
             OR REPLACE(numero, '@s.whatsapp.net','') = ?
             OR REPLACE(numero, '@lid','') = ?
          LIMIT 1`,
        [pnJid, remote, pnDigits, pnDigits]
      )

      if (!rows.length) {
        console.log("❌ Ignorado número não cadastrado:", remote, "(pnDigits:", pnDigits, ")")
        return
      }

      clienteNome = rows[0].nome
    }

    // ===== GRUPOS =====
    if (remote.endsWith("@g.us")) {
      const grupoJid = remote
      const autorRaw = msg.key.participantAlt || msg.key.participant || ""
      const autorDigits = digitsFromJid(autorRaw)
      const tLower = texto.trim().toLowerCase()

      if (tLower.startsWith("/setgrupo")) {
        if (autorDigits !== DONO_DIGITS) {
          await sock.sendMessage(grupoJid, { text: "⚠️ Apenas o *dono* pode usar este comando aqui." })
          return
        }

        const nomeCli = texto.replace(/\/setgrupo/i, "").trim()
        if (!nomeCli) {
          await sock.sendMessage(grupoJid, {
            text: "Uso: */setgrupo <nome do cliente>*\nEx.: /setgrupo Daniel"
          })
          return
        }

        const [r] = await db.query(
          "SELECT id, nome FROM clientes WHERE nome LIKE ? ORDER BY id DESC LIMIT 1",
          [`%${nomeCli}%`]
        )
        if (!r.length) {
          await sock.sendMessage(grupoJid, { text: "⚠️ Cliente não encontrado no banco. Verifique o nome." })
          return
        }

        await db.query(
          "INSERT INTO grupos_pedidos (cliente_id, grupo_jid) VALUES (?, ?) ON DUPLICATE KEY UPDATE grupo_jid = VALUES(grupo_jid)",
          [r[0].id, grupoJid]
        )

        await sock.sendMessage(grupoJid, { text: `✅ Grupo vinculado ao cliente *${r[0].nome}*.` })
        return
      }

      return
    }

  const t = texto.trim().toLowerCase()
  
    if (!t) return
  // ===== SELEÇÃO DE APARELHO PELO ID (vitrine em memória, sem banco) =====
  {
    const mSel = t.match(/^aparelho\s+(\d+)/i)
    if (mSel) {
      const aparelhoId = parseInt(mSel[1], 10)

      if (!Number.isNaN(aparelhoId)) {
        const vitrineDoCliente = vitrinePorCliente[canonicalKey] || {}
        const ap = vitrineDoCliente[aparelhoId]

        if (!ap) {
          await sendSmart(sock, canonicalKey, {
            text:
              "⚠️ Não achei esse aparelho na sua última vitrine.\n" +
              "Envie *aparelho* novamente para ver o catálogo atualizado e depois responda com *aparelho <id>*."
          }, msg)
          return
        }

        addCarrinho(canonicalKey, {
          aparelho_id: ap.aparelho_id || aparelhoId,  // 🔹 ID do aparelho

          categoria: ap.categoria,
          marca: ap.marca,
          modelo: ap.modelo,
          qualidade: ap.qualidade || ap.estado || ap.armazenamento || null,

          armazenamento: ap.armazenamento || null,
          cor: ap.cor || null,
          estado: ap.estado || null,
          observacao: ap.observacao || null,
          descricao: ap.descricao || null,
          saude_bateria: ap.saude_bateria || null,

          preco: ap.preco,
          quantidade: ap.quantidadePadrao || 1,
        })




        await sendSmart(sock, canonicalKey, {
          text: "✅ Aparelho adicionado ao seu carrinho!"
        }, msg)

        await mostrarCarrinho(sock, canonicalKey, msg)
        return
      }
    }
  }


    // =======================================================
    // 📱 VITRINE DE APARELHOS – SEMPRE ANTES DO RESTO
    // =======================================================

if (fluxoAparelhos[canonicalKey]?.etapa === "esperando_tipo") {
  const ctx = fluxoAparelhos[canonicalKey]
  const escolha = t

  // ✅ CANCELAR funciona aqui
  if (escolha === "cancelar" || escolha === "sair") {
    delete fluxoAparelhos[canonicalKey]
    await sendSmart(sock, canonicalKey, {
      text: "❌ Vitrine de aparelhos cancelada. Você voltou ao atendimento normal."
    }, msg)
    return
  }

  // ✅ VOLTAR também
  if (escolha === "voltar") {
    delete fluxoAparelhos[canonicalKey]
    await sendSmart(sock, canonicalKey, {
      text: "↩️ Ok! Você pode digitar *aparelho* novamente ou fazer outro pedido."
    }, msg)
    return
  }

  let condicao = null
  if (escolha === "1" || escolha.includes("usado")) condicao = "usado"
  if (escolha === "2" || escolha.includes("novo"))  condicao = "novo"
  if (escolha === "3" || escolha.includes("tudo") || escolha.includes("todos")) condicao = "todos"

  if (!condicao) {
    await sendSmart(sock, canonicalKey, {
      text:
        "Responda com:\n" +
        "*1* para *usado*\n" +
        "*2* para *novo*\n" +
        "*3* para *ver tudo*\n\n" +
        "Ou digite *cancelar* para sair."
    }, msg)
    return
  }

  // 🔓 Sai oficialmente do estado
  delete fluxoAparelhos[canonicalKey]

  const palavra = (ctx.palavraChave || "").trim()
  let lista = []

  // helper pra não repetir código
  async function carregarPorCond(cond) {
    if (palavra) {
      return buscarAparelhosPorPalavra(palavra, cond, 10)
    } else {
      return listarCatalogoPorCondicao(cond, 30)
    }
  }

  // 🔎 monta lista conforme a condição escolhida
  if (condicao === "todos") {
    const usados = await carregarPorCond("usado")
    const novos  = await carregarPorCond("novo")

    // junta e remove duplicados por id (se houver)
    const map = new Map()
    ;[...usados, ...novos].forEach(r => {
      if (r && r.id != null) {
        map.set(r.id, r)
      }
    })
    lista = Array.from(map.values())
  } else {
    lista = await carregarPorCond(condicao)
  }

  const labelModelo = palavra ? palavra.toUpperCase() : ""
  let labelCond

  if (condicao === "todos") {
    labelCond = "novos e usados"
  } else {
    labelCond = condicao === "novo" ? "novos" : "usados"
  }

  // ➜ Achou aparelhos na(s) condição(ões) escolhida(s)
  if (lista.length) {
    if (palavra) {
      await sendSmart(sock, canonicalKey, {
        text: `📱 Aqui estão os *${labelModelo}* *${labelCond}* em estoque:`
      }, msg)
    } else {
      await sendSmart(sock, canonicalKey, {
        text: `📱 Aqui está o catálogo de aparelhos *${labelCond}* em estoque:`
      }, msg)
    }

    console.log("[DEBUG fluxoAparelhos] Enviando lista de aparelhos:", {
      qtde: lista.length,
      condicao,
      palavra
    })

    for (let i = 0; i < lista.length; i++) {
      const row = lista[i]
      try {
        console.log(`[DEBUG vitrine] Enviando item ${i + 1}/${lista.length} (id=${row.id})`)
        await enviarAparelhoVitrine(sock, canonicalKey, row, msg)
        await delay(400)
      } catch (err) {
        console.error("[ERRO vitrine] Erro geral ao enviar aparelho id:", row.id, err)
      }
    }

    return
  }

  // ➜ NÃO achou nada
  if (condicao === "todos") {
    // nada nem novo nem usado
    if (palavra) {
      await sendSmart(sock, canonicalKey, {
        text:
          `❌ Não temos nenhum *${labelModelo}* (novo ou usado) em estoque no momento.\n\n` +
          `📖 Você pode conferir o catálogo completo digitando *aparelho* para ver todos os modelos disponíveis.`
      }, msg)
    } else {
      await sendSmart(sock, canonicalKey, {
        text:
          "❌ No momento não temos nenhum aparelho (novo ou usado) em estoque.\n" +
          "Tente novamente mais tarde."
      }, msg)
    }
    return
  }

  // ➜ fluxo antigo de fallback (novo ↔ usado) quando escolheu só um tipo
  const condicaoAlt = condicao === "novo" ? "usado" : "novo"
  let listaAlt = await carregarPorCond(condicaoAlt)
  const labelCondAlt = condicaoAlt === "novo" ? "novos" : "usados"

  if (listaAlt.length) {
    if (palavra) {
      await sendSmart(sock, canonicalKey, {
        text:
          `❌ Não encontrei nenhum modelo *${labelModelo}* *${condicao}* em estoque.\n\n` +
          `📱 Aqui estão os *${labelModelo}* *${labelCondAlt}*:`
      }, msg)
    } else {
      await sendSmart(sock, canonicalKey, {
        text:
          `❌ Não encontrei aparelhos *${condicao}* em estoque.\n\n` +
          `📱 Mas encontrei estes aparelhos *${labelCondAlt}*:`
      }, msg)
    }

    for (let i = 0; i < listaAlt.length; i++) {
      const row = listaAlt[i]
      try {
        console.log(`[DEBUG vitrine] Enviando item ALT ${i + 1}/${listaAlt.length} (id=${row.id})`)
        await enviarAparelhoVitrine(sock, canonicalKey, row, msg)
        await delay(400)
      } catch (err) {
        console.error("[ERRO vitrine] Erro geral ao enviar aparelho ALT id:", row.id, err)
      }
    }

    return
  }

  // ➜ Não tem em nenhuma condição
  if (palavra) {
    await sendSmart(sock, canonicalKey, {
      text:
        `❌ Não temos nenhum *${labelModelo}* em estoque no momento.\n\n` +
        `📖 Você pode conferir o catálogo completo digitando *aparelho* para ver todos os modelos disponíveis.`
    }, msg)
  } else {
    await sendSmart(sock, canonicalKey, {
      text:
        "❌ No momento não temos nenhum aparelho em estoque.\n" +
        "Tente novamente mais tarde."
    }, msg)
  }

  return
}



    // ---------- ETAPA 1: detectar a palavra "aparelho" ----------
    if (!fluxoAparelhos[canonicalKey]) {
      const textoLower = texto.toLowerCase()

      if (textoLower.includes("aparelho")) {
        // tudo que vem DEPOIS da palavra "aparelho" vira palavra-chave
        let resto = textoLower.split("aparelho")[1] || ""
        resto = resto.replace(/[^\w\s\-]+/g, " ").trim()

        const palavraChave = resto || null  // ex: "s24", "iphone 13"

        fluxoAparelhos[canonicalKey] = {
          etapa: "esperando_tipo",
          palavraChave
        }

        if (palavraChave) {
          await sendSmart(sock, canonicalKey, {
text:
  `Você está buscando o aparelho *${palavraChave.toUpperCase()}*.\n\n` +
  `Escolha uma opção:\n` +
  `*1* - Usado\n` +
  `*2* - Novo\n` +
  `*3* - Ver tudo (novos e usados)`
          }, msg)
        } else {
          await sendSmart(sock, canonicalKey, {
text:
  "Você quer ver aparelhos *usados*, *novos* ou *ver tudo*?\n\n" +
  "*1* - Usados\n" +
  "*2* - Novos\n" +
  "*3* - Ver tudo (novos e usados)"
          }, msg)
        }

        return
      }
    }


    // reseta inatividade para clientes
    if (!isAdmin) {
      resetInatividade(sock, canonicalKey)
      if (atendenteAtivo[canonicalKey]) agendarFimHumano(sock, canonicalKey)
    }

    // ===== ATENDIMENTO HUMANO (cliente ativa) =====
    if (!isAdmin && ["lindo", "linda", "atendente"].includes(t)) {
      atendenteAtivo[canonicalKey] = true
      agendarFimHumano(sock, canonicalKey)
      resetInatividade(sock, canonicalKey)

      await sendSmart(sock, canonicalKey, {
        text:
          "📞 Você está falando com um atendente lindo. Aguarde resposta.\n" +
          "O atendente tem até 5 minutos para te responder, caso não ocorra, tente novamente."
      }, msg)

      return
    }

    // ===== SAIR (cliente) =====
    if (!isAdmin && t === "sair") {
      if (atendenteAtivo[canonicalKey]) {
        delete atendenteAtivo[canonicalKey]
        await sendSmart(sock, canonicalKey, { text: "✅ Atendimento encerrado. Você voltou ao atendimento automático do bot." }, msg)
      } else {
        await sendSmart(sock, canonicalKey, { text: "ℹ️ Você já está no atendimento automático." }, msg)
      }
      return
    }

    // ===== COMANDOS DO ADMIN =====
    if (isAdmin) {
      if (t.startsWith("sair")) {
        const alvoRaw = texto.slice(4).trim()
        if (!alvoRaw) {
          await sock.sendMessage(ADMIN_NUMERO, {
            text: "Uso: *sair <número ou nome>*\nEx.: sair 5512999999999 ou sair Daniel"
          })
          return
        }

        let alvoKey = null
        const alvoDigits = alvoRaw.replace(/\D/g, "")

        if (alvoDigits.length >= 10) {
          alvoKey = findActiveKeyByDigits(alvoDigits) || `pn:${alvoDigits}`
        } else {
          const [match] = await db.query(
            "SELECT numero FROM clientes WHERE nome LIKE ? ORDER BY id DESC LIMIT 1",
            [`%${alvoRaw}%`]
          )
          if (match.length) {
            const digBanco = digitsFromJid(match[0].numero)
            alvoKey = findActiveKeyByDigits(digBanco) || `pn:${digBanco}`
          }
        }

        if (!alvoKey) {
          await sock.sendMessage(ADMIN_NUMERO, {
            text: "⚠️ Não encontrei o cliente. Informe um número válido ou parte do nome."
          })
          return
        }

        if (atendenteAtivo[alvoKey]) {
          delete atendenteAtivo[alvoKey]
          resetInatividade(sock, alvoKey)
          await sock.sendMessage(ADMIN_NUMERO, { text: `✅ Atendimento do cliente *${alvoKey}* encerrado.` })
          try {
            await sendSmart(sock, alvoKey, {
              text: "✅ Atendimento com o atendente foi encerrado. Você voltou ao atendimento automático do bot."
            })
          } catch {}
        } else {
          await sock.sendMessage(ADMIN_NUMERO, {
            text: `ℹ️ O cliente *${alvoKey}* já estava no atendimento automático.`
          })
        }
        return
      }

      if (t === "listar atendimentos") {
        const ativos = Object.keys(atendenteAtivo)
        if (!ativos.length) {
          await sock.sendMessage(ADMIN_NUMERO, { text: "Nenhum atendimento humano ativo no momento." })
          return
        }
        let linhas = []
        for (const key of ativos) {
          const dig = clientPnDigits[key] || key.replace(/^pn:/, "")
          const [r] = await db.query(
            "SELECT nome FROM clientes WHERE REPLACE(numero,'@s.whatsapp.net','') = ? LIMIT 1",
            [dig]
          )
          const nome = r?.[0]?.nome || key
          linhas.push(`• ${nome} (${key})`)
        }
        await sock.sendMessage(ADMIN_NUMERO, { text: `Atendimentos ativos:\n${linhas.join("\n")}` })
        return
      }
    }

    // bloqueio total se humano ativo
    if (atendenteAtivo[canonicalKey]) {
      console.log(`📞 Cliente ${clienteNome} em atendimento humano, ignorando fluxo do bot`)
      return
    }

    // ===== SAUDAÇÃO =====
    {
      const saudacoes = ["oi", "olá", "ola", "bom dia", "boa tarde", "boa noite"]
      if (saudacoes.some(s => t.startsWith(s))) {
        const hora = new Date().getHours()
        let saudacao
        if (hora >= 5 && hora < 12) saudacao = "Bom dia ☀️"
        else if (hora >= 12 && hora < 18) saudacao = "Boa tarde 🌤️"
        else saudacao = "Boa noite 🌙"

        await sendSmart(sock, canonicalKey, {
          text: `${saudacao}, ${clienteNome}!\n\nFaça seu pedido ou digite *lindo* ou *linda* para falar com atendente.`
        }, msg)
        return
      }
    }

    // ===== COMANDOS DE CARRINHO =====
    if (t === "carrinho") {
      await mostrarCarrinho(sock, canonicalKey, msg)
      return
    }

    if (t === "cancelar") {
      await resetCliente(sock, canonicalKey, "❌ Pedido cancelado e conversa encerrada.")
      return
    }

if (t === "voltar") {
  // se estiver no fluxo interno (selecionando cliente), volta pra digitar outro cliente
  if (aguardandoClienteFinal[canonicalKey] && isInterno) {
    const ctx = aguardandoClienteFinal[canonicalKey]
    delete ctx.escolhas
    delete ctx.clienteSelecionado
    ctx.step = "ask_cliente"

    await sendSmart(sock, canonicalKey, {
      text: "↩️ Ok! Você pode informar outro *cliente* (nome ou número)."
    }, msg)
    return
  }

  // fluxo normal (escolha de produto)
  delete aguardandoEscolha[canonicalKey]
  await sendSmart(sock, canonicalKey, {
    text: "↩️ Escolha cancelada. Você pode informar outro item."
  }, msg)
  if (filaPedidos[canonicalKey]?.length) await processarFila(sock, canonicalKey, msg)
  return
}


    // ===== FINALIZAR (INTERNO) =====
    if (isInterno && t === "finalizar") {
      const itens = carrinhos[canonicalKey] || []
      if (!itens.length) {
        await sendSmart(sock, canonicalKey, { text: "Seu carrinho (interno) está vazio. Adicione itens antes de finalizar." }, msg)
        return
      }
      aguardandoClienteFinal[canonicalKey] = { itens }
      await sendSmart(sock, canonicalKey, {
        text: "📋 Para qual *cliente* é este pedido?\nDigite o *nome* ou o *número* (ex.: 55129xxxxxxxx)."
      }, msg)
      return
    }

// ===== ESCOLHER CLIENTE (fluxo interno) =====
if (aguardandoClienteFinal[canonicalKey] && isInterno) {
  const ctx = aguardandoClienteFinal[canonicalKey]

  // compat: se vier do seu código antigo sem step
  if (!ctx.step) ctx.step = "ask_cliente"

  const textoRaw = (texto || "").trim()
  const tLower = textoRaw.toLowerCase()

  // helper: finaliza de fato (gera pedido + pdf + envia + reseta)
  const finalizarPedidoInterno = async (clienteRow) => {
    const itens = ctx.itens || []
    if (!itens.length) {
      delete aguardandoClienteFinal[canonicalKey]
      await sendSmart(sock, canonicalKey, { text: "Carrinho interno está vazio. Refaça o processo." }, msg)
      return
    }

    const [pedidoResult] = await db.query(
      "INSERT INTO pedidos (cliente_id) VALUES (?)",
      [clienteRow.id]
    )
    const pedidoId = pedidoResult.insertId

    for (const it of itens) {
      await db.query(
        "INSERT INTO pedido_itens (pedido_id, categoria, marca, modelo, qualidade, quantidade, preco) VALUES (?, ?, ?, ?, ?, ?, ?)",
        [pedidoId, it.categoria, it.marca || null, it.modelo || "", it.qualidade || null, it.quantidade, it.preco]
      )
    }

    // 🔗 Marca no estoque: aparelhos deste pedido agora estão com este cliente
    const aparelhosIds = itens
      .filter(it => it.categoria === "aparelho" && it.aparelho_id)
      .map(it => it.aparelho_id)

    for (const aparelhoId of aparelhosIds) {
      await db.query(
        "UPDATE celulares_estoque SET emprestado_para_cliente_id = ? WHERE id = ?",
        [clienteRow.id, aparelhoId]
      )
    }

    const fileName = `pedido_${pedidoId}_${slugNome(clienteRow.nome)}.pdf`
    const pdfPath  = path.join(pedidosDir, fileName)
    const ok = await gerarPDF(pedidoId, clienteRow.nome, itens, pdfPath)

    if (ok) {
      const buffer = fs.readFileSync(pdfPath)
      await sendSmart(sock, canonicalKey, { document: buffer, fileName, mimetype: "application/pdf" }, msg)
    } else {
      await sendSmart(sock, canonicalKey, { text: "⚠️ Pedido salvo, mas não consegui gerar o PDF agora." }, msg)
    }

    // envia no grupo se existir
    try {
      const [grp] = await db.query(
        "SELECT grupo_jid FROM grupos_pedidos WHERE cliente_id = ? LIMIT 1",
        [clienteRow.id]
      )
      if (grp.length && grp[0].grupo_jid && ok) {
        const buffer = fs.readFileSync(pdfPath)
        await sock.sendMessage(grp[0].grupo_jid, {
          document: buffer,
          fileName: `pedido_${clienteRow.nome}.pdf`,
          mimetype: "application/pdf"
        })
      }
    } catch (e) {
      console.log("⚠️ Envio a grupo falhou:", e?.message)
    }

    await resetCliente(sock, canonicalKey)
    await sendSmart(sock, canonicalKey, { text: `✅ Pedido #${pedidoId} registrado para *${clienteRow.nome}*.` }, msg)
  }

  // ✅ VOLTAR/TROCAR em QUALQUER etapa (sem cancelar o carrinho)
  if (["voltar", "trocar", "alterar"].includes(tLower)) {
    delete ctx.escolhas
    delete ctx.clienteSelecionado
    ctx.step = "ask_cliente"
    await sendSmart(sock, canonicalKey, {
      text: "↩️ Ok! Digite novamente o *nome* ou o *número* do cliente (ex.: 55129xxxxxxxx)."
    }, msg)
    return
  }

  // ✅ se existe lista de escolhas, aceita:
  // - número (1,2,3...)
  // - OU digitar outro nome/número (faz nova busca)
  if (ctx.escolhas && ctx.escolhas.length) {
    const mNum = textoRaw.match(/^\s*(\d+)\s*$/)
    if (mNum) {
      const idx = Math.max(0, parseInt(mNum[1], 10) - 1)
      const pick = ctx.escolhas[idx]
      if (!pick) {
        await sendSmart(sock, canonicalKey, { text: "Número inválido. Tente novamente ou digite *voltar*." }, msg)
        return
      }

      delete ctx.escolhas
      ctx.clienteSelecionado = pick
      ctx.step = "ask_cliente" // Pular confirmação

      await finalizarPedidoInterno(pick)
      return
    } else {
      // digitou outro texto: interpreta como NOVA busca
      delete ctx.escolhas
      // continua o fluxo abaixo usando textoRaw normalmente
    }
  }

  if (!textoRaw) {
    await sendSmart(sock, canonicalKey, {
      text: "Envie o *nome* do cliente (ou número completo) para finalizar.\nDica: digite *voltar* para recomeçar esta etapa."
    }, msg)
    return
  }

  let clienteRow = null
  const digits = textoRaw.replace(/\D/g, "")

  // busca por número
  if (digits.length >= 10) {
    const jid = `${digits}@s.whatsapp.net`
    const [r1] = await db.query(
      `SELECT id, nome, numero
         FROM clientes
        WHERE numero = ?
           OR REPLACE(numero, '@s.whatsapp.net','') = ?
        LIMIT 1`,
      [jid, digits]
    )
    if (r1.length) clienteRow = r1[0]
  }

  // busca por nome
  if (!clienteRow) {
    const [r2] = await db.query(
      "SELECT id, nome, numero FROM clientes WHERE nome LIKE ? ORDER BY id DESC LIMIT 5",
      [`%${textoRaw}%`]
    )

    if (!r2.length) {
      await sendSmart(sock, canonicalKey, {
        text:
          "⚠️ Cliente não encontrado.\n" +
          "Digite outro *nome* ou o *número* completo.\n" +
          "Você também pode digitar *voltar* para recomeçar."
      }, msg)
      return
    }

    if (r2.length > 1) {
      const opts = r2.map((c, i) => `*${i + 1}.* ${c.nome} (${c.numero})`).join("\n")
      ctx.escolhas = r2
      ctx.step = "ask_cliente"
      await sendSmart(sock, canonicalKey, {
        text:
          `Encontrei mais de um cliente:\n\n${opts}\n\n` +
          "Responda com o *número* da opção.\n" +
          "Ou digite outro *nome/número* para pesquisar de novo.\n" +
          "Digite *voltar* para recomeçar."
      }, msg)
      return
    }

    clienteRow = r2[0]
  }

  // ✅ achou 1 cliente -> faz o pedido sem confirmação
  ctx.clienteSelecionado = clienteRow
  ctx.step = "ask_cliente" // Pular confirmação

  await finalizarPedidoInterno(clienteRow)
  return
}


    // ===== FINALIZAR (CLIENTE) =====
    if (t === "finalizar") {
      const itens = carrinhos[canonicalKey] || []
      if (!itens.length) {
        await sendSmart(sock, canonicalKey, { text: "Seu carrinho está vazio." }, msg)
        return
      }

      const [cliRows] = await db.query(
        "SELECT id, nome FROM clientes WHERE REPLACE(numero,'@s.whatsapp.net','') = ? LIMIT 1",
        [pnDigits]
      )
      if (!cliRows.length) {
        await sendSmart(sock, canonicalKey, { text: "⚠️ Seu número não está vinculado a um cliente. Fale com o administrador." }, msg)
        return
      }

      const clienteId = cliRows[0].id
      const clienteNome_ = cliRows[0].nome

      const [pedidoResult] = await db.query(
        "INSERT INTO pedidos (cliente_id) VALUES (?)",
        [clienteId]
      )
      const pedidoId = pedidoResult.insertId

      for (const it of itens) {
        await db.query(
          "INSERT INTO pedido_itens (pedido_id, categoria, marca, modelo, qualidade, quantidade, preco) VALUES (?, ?, ?, ?, ?, ?, ?)",
          [pedidoId, it.categoria, it.marca || null, it.modelo, it.qualidade || null, it.quantidade, it.preco]
        )
      }
  // 🔗 Marca no estoque: aparelhos deste pedido agora estão com este cliente
  const aparelhosIdsCli = itens
    .filter(it => it.categoria === "aparelho" && it.aparelho_id)
    .map(it => it.aparelho_id)

  for (const aparelhoId of aparelhosIdsCli) {
    await db.query(
      "UPDATE celulares_estoque SET emprestado_para_cliente_id = ? WHERE id = ?",
      [clienteId, aparelhoId]
    )
  }

      const fileName = `pedido_${pedidoId}_${slugNome(clienteNome_)}.pdf`
      const pdfPath = path.join(pedidosDir, fileName)
      const ok = await gerarPDF(pedidoId, clienteNome_, itens, pdfPath)

      if (ok) {
        const buffer = fs.readFileSync(pdfPath)
        await sendSmart(sock, canonicalKey, {
          document: buffer,
          fileName,
          mimetype: "application/pdf"
        }, msg)
      } else {
        await sendSmart(sock, canonicalKey, { text: "⚠️ Pedido salvo, mas não consegui gerar o PDF agora." }, msg)
      }

      let resumo = `✅ Pedido #${pedidoId} finalizado!\n\n`
      let total = 0
      for (const it of itens) {
        const sub = it.preco * it.quantidade
        total += sub
        const q = it.qualidade ? ` (${it.qualidade})` : ""
        const marcaTxt = it.marca ? it.marca + " " : ""
        resumo += `- ${it.quantidade}x ${it.categoria.toUpperCase()} ${marcaTxt}${it.modelo}${q} → R$ ${sub.toFixed(2)}\n`
      }
      resumo += `\n💰 Total: R$ ${total.toFixed(2)}`
      await sendSmart(sock, canonicalKey, { text: resumo }, msg)
      await resetCliente(sock, canonicalKey)
      return
    }

    // ===== ESCOLHA DE OPÇÃO =====
    if (aguardandoEscolha[canonicalKey]) {
      const ctx = aguardandoEscolha[canonicalKey]

      if (/^\d+$/.test(t)) {
        const idx = parseInt(t, 10) - 1
        const opt = ctx.opcoes[idx]
        if (!opt) {
          await sendSmart(sock, canonicalKey, { text: "Número inválido. Tente novamente." }, msg)
          return
        }

        addCarrinho(canonicalKey, {
          categoria: ctx.itemPedido.categoria,
          marca: opt.marca || null,
          modelo: opt.modelo,
          qualidade: opt.qualidade || null,
          preco: Number(opt.preco),
          quantidade: ctx.quantidade
        })

        delete aguardandoEscolha[canonicalKey]
        await mostrarCarrinho(sock, canonicalKey, msg)
        if (filaPedidos[canonicalKey]?.length) await processarFila(sock, canonicalKey, msg)
        return
      }

      const mQtd = t.match(/^(\d+)\s*x?\s*(.+)$/i)
      let alvo = t
      let qtd = ctx.quantidade
      if (mQtd) {
        qtd = Math.max(1, parseInt(mQtd[1], 10) || 1)
        alvo = mQtd[2].trim()
      }

      const opt = ctx.opcoes.find(o => {
        const base = (o.qualidade && o.qualidade.trim() !== "")
          ? o.qualidade
          : (o.modelo || o.nome || "")
        return base && base.toLowerCase().includes(alvo)
      })

      if (opt) {
        addCarrinho(canonicalKey, {
          categoria: ctx.itemPedido.categoria,
          marca: opt.marca || null,
          modelo: opt.modelo,
          qualidade: opt.qualidade || null,
          preco: Number(opt.preco),
          quantidade: qtd
        })
        delete aguardandoEscolha[canonicalKey]
        await mostrarCarrinho(sock, canonicalKey, msg)
        if (filaPedidos[canonicalKey]?.length) await processarFila(sock, canonicalKey, msg)
        return
      }

      await sendSmart(sock, canonicalKey, {
        text: "Envie apenas o *número* da opção (ex.: 1) ou digite *voltar* para pesquisar outro produto"
      }, msg)
      return
    }
    // =======================================================
    // 📱 FLUXO DA VITRINE DE APARELHOS – ETAPA 1 (detecção "aparelho")
    // =======================================================
    {
      const textoLower = texto.toLowerCase()

      // evita reentrar se já está em outro passo da vitrine
      if (!fluxoAparelhos[canonicalKey]) {
        if (textoLower.includes("aparelho")) {
          // separa tudo que vem depois da palavra "aparelho"
          let resto = textoLower.split("aparelho")[1] || ""
          // limpa símbolos soltos
          resto = resto.replace(/[^\w\s\-]+/g, " ").trim()

          const palavraChave = resto || null  // ex: "s24", "iphone 13"

          fluxoAparelhos[canonicalKey] = {
            etapa: "esperando_tipo",
            palavraChave
          }

          if (palavraChave) {
            await sendSmart(sock, canonicalKey, {
              text:
                `Você está buscando o aparelho *${palavraChave.toUpperCase()}*.\n\n` +
                `Escolha uma opção:\n` +
                `*1* - Usado\n` +
                `*2* - Novo`
            }, msg)
          } else {
            await sendSmart(sock, canonicalKey, {
              text:
                "Você quer ver aparelhos *usados* ou *novos*?\n\n" +
                "*1* - Usados\n" +
                "*2* - Novos"
            }, msg)
          }

          return
        }
      }
    }

    // ===== FLUXO NORMAL: interpretar mensagem e enfileirar pedidos =====
    {
      const { itens } = await interpretarMensagem(texto)
      if (!itens?.length) {
        await sendSmart(sock, canonicalKey, {
          text:
            "📒 Não entendi seu pedido.\n" +
            "Digite o nome completo (ex: *Bateria Redmi Note 14 Pro*).\n\n" +
            "💬 Caso prefira falar diretamente com um *atendente* ou *pausar as mensagens do bot* temporariamente, digite: 👉 *lindo* ou *linda*."
        }, msg)
        return
      }

      if (!filaPedidos[canonicalKey]) filaPedidos[canonicalKey] = []
      for (const it of itens) filaPedidos[canonicalKey].push(it)

      if (filaPedidos[canonicalKey].length) await processarFila(sock, canonicalKey, msg)
      return
    }
  })

  reconnecting = false
  return sock
}

// =======================================================
// 🔄 Aguarda portas antes de iniciar o bot
// =======================================================
function esperarPorta(porta, host = "localhost", timeout = 30000) {
  return new Promise((resolve, reject) => {
    const start = Date.now()

    const tentar = () => {
      const socket = new net.Socket()
      socket.setTimeout(2000)

      socket.once("error", () => {
        socket.destroy()
        if (Date.now() - start > timeout) reject(new Error(`Timeout ao aguardar porta ${porta}`))
        else setTimeout(tentar, 1000)
      })

      socket.once("timeout", () => {
        socket.destroy()
        if (Date.now() - start > timeout) reject(new Error(`Timeout ao aguardar porta ${porta}`))
        else setTimeout(tentar, 1000)
      })

      socket.connect(porta, host, () => {
        socket.end()
        resolve()
      })
    }

    tentar()
  })
}

async function iniciarComVerificacao() {
  console.log("⏳ Verificando serviços locais antes de iniciar o bot...")

  try {
    await esperarPorta(3306)
    console.log("✅ MySQL ativo (porta 3306)")
  } catch (err) {
    console.error("❌ MySQL não respondeu a tempo:", err.message)
    process.exit(1)
  }

  try {
    await esperarPorta(80)
    console.log("✅ Apache ativo (porta 80)")
  } catch (err) {
    console.error("❌ Apache não respondeu a tempo:", err.message)
    process.exit(1)
  }

  console.log("🚀 Todos os serviços online — iniciando o bot...\n")
  startBot()
}

iniciarComVerificacao()
