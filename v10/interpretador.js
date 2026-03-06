// v10/interpretador.js
// Converte texto do cliente em JSON { itens: [...] } para o esquema v10.
// Agora: sem qualidade; a escolha será por número da opção depois.

const CATEGORIAS_VALIDAS = [
  "tela",
  "bateria",
  "conector",
  "alto_falante",
  "lente_camera",
  "flex_sub",
  "flex_power",
  "flex_digital",
  "auricular",
  "camera_frontal",
  "camera_traseira",
  "microfone",
  "tampa",
  "wifi",
  "gaveta",
  "pelicula",
  // novas
  "carregador",
  "fonte",
  "cabo",
  "suporte_de_carro",
  "carcaca",
  "capa",
  "fone_de_ouvido",
  "controle",
  "acessorios",
  "fpc",
  "pendrive"
]

// Mapas de detecção (regex) por categoria.
// Use palavras comuns e variações com/sem acento.
const DETECTORES = [
  { cat: "tela",             pats: ["\\btelas?\\b"] },
  { cat: "bateria",          pats: ["\\bbaterias?\\b", "\\bbat\\b", "\\bbt\\b"] },
  { cat: "conector",         pats: ["\\bconector(?:\\s*de\\s*carga)?\\b", "\\bc/c\\b", "\\bconec\\b"] },
  { cat: "flex_power",       pats: ["\\bflex\\s*power\\b", "\\bpower\\s*flex\\b"] },
  { cat: "flex_sub",         pats: ["\\bflex\\s*sub\\b", "(?:^|\\s)sub(?:\\s|$)"] },
  { cat: "flex_digital",     pats: ["\\bflex\\s*digital\\b", "(?:^|\\s)digital(?:\\s|$)"] },
  { cat: "alto_falante",     pats: ["alto\\s*-?\\s*falantes?", "\\bfalantes?\\b", "\\bspeaker\\b", "(?:^|\\s)falante(?:\\s|$)"] },
  { cat: "lente_camera",     pats: ["\\blente\\b"] },
  { cat: "auricular",        pats: ["\\bauricular\\b", "\\bear\\s*speaker\\b", "\\bearpiece\\b", "fone\\s*superior"] },
  { cat: "camera_frontal",   pats: ["c[aâ]mera.*frontal", "frontal.*c[aâ]mera", "\\bselfie\\b"] },
  { cat: "camera_traseira",  pats: ["c[aâ]mera.*traseira", "traseira.*c[aâ]mera", "\\bprincipal\\b"] },
  { cat: "microfone",        pats: ["\\bmicrofone\\b", "\\bmic\\b"] },
  { cat: "tampa",            pats: ["\\btampa\\b", "back\\s*cover", "tampa\\s*traseira"] },
  { cat: "wifi",             pats: ["\\bwi[-\\s]?fi\\b", "\\bwifi\\b", "\\bantena\\b"] },
  { cat: "gaveta",           pats: ["\\bgaveta\\b", "\\bbandeja\\b", "\\btray\\b", "\\bslot\\b"] },
  { cat: "pelicula",         pats: ["pel[ií]culas?"] },

  // novas categorias
  { cat: "carregador",       pats: ["\\bcarregador(?:es)?\\b", "\\bcharger\\b"] },
  { cat: "fonte",            pats: ["\\bfontes?\\b", "\\bfonte\\s*de\\s*alimentacao\\b", "\\bfonte\\s*turbo\\b"] },
  { cat: "cabo",             pats: ["\\bcabos?\\b", "\\busb\\b", "\\blightning\\b", "\\btype\\s*c\\b", "\\btypec\\b", "\\busb[-\\s]?c\\b", "\\busb[-\\s]?a\\b"] },
  { cat: "suporte_de_carro", pats: ["suporte\\s*(de)?\\s*carro", "suporte\\s*veicular", "suporte\\s*para\\s*carro"] },
  { cat: "carcaca",          pats: ["carca[cç]a", "carcaca", "back\\s*housing", "shell\\b"] },
  { cat: "fone_de_ouvido",   pats: ["\\bfones?\\b", "fone\\s*de\\s*ouvido", "\\bearbuds?\\b", "\\bheadset\\b"] },
  { cat: "capa",             pats: ["\\bcapas?\\b", "\\capinhas?\\b"] },
  { cat: "controle",         pats: ["\\bcontrole\\b", "gamepad", "joystick"] },
  { cat: "fpc",              pats: ["\\bfpc\\b"] },
  { cat: "pendrive",         pats: ["\\bpen[-\\s]?drive\\b", "\\bpendrive\\b"] },
  { cat: "acessorios",       pats: ["acess[óo]rios?", "acessorios"] }
  
]

// Filler/ruído para limpar o início
const FILLER_WORDS = [
  "eu","quero","queria","preciso","procuro","procurando","busco","buscando",
  "tenho","trocar","comprar","orçamento","orcamento","valor","valores","preco","preço",
  "só","so","apenas","por","favor","por favor","pf","pfv",
  "uma","um","umas","uns","meu","minha","seu","sua","dele","dela","nosso","nossa",
  "eh","é","opa","olá","ola","oi","de","da","do","pra","para","p","qtd"
]

// Números por extenso (PT-BR)
const QTY_WORDS = {
  "um":1, "uma":1, "dois":2, "duas":2, "tres":3, "três":3,
  "quatro":4, "cinco":5, "seis":6, "sete":7, "oito":8, "nove":9, "dez":10,
  "onze":11, "doze":12, "treze":13, "catorze":14, "quatorze":14, "quinze":15,
  "dezesseis":16, "dezessete":17, "dezoito":18, "dezenove":19, "vinte":20, "trinta":30
}

// ===== Helpers =====
const norm = (s) => String(s ?? "")
  .normalize("NFD").replace(/[\u0300-\u036f]/g, "")
  .toLowerCase()
  .replace(/[^a-z0-9\s]/g, " ")
  .replace(/\s+/g, " ")
  .trim()

function aplicarAtalhos(texto) {
  let r = texto.toLowerCase()
  r = r.replace(/\b(i|ip|iph|iphone)\s?(\d{1,2})\b/g, "iphone $2")
  r = r.replace(/\b(i|ip|iph|iphone)\s?(x|xs|xr|se)\b/g, "iphone $2")
  return r
}

function stripFillerInicio(s) {
  const fw = FILLER_WORDS.map(norm).join("|")
  let n = " " + norm(s) + " "
  const re = new RegExp(`^(?:\\s*(?:${fw})\\b)+\\s*`, "i")
  n = n.replace(re, "")
  return n.trim()
}

function extrairQuantidade(parteNorm) {
  let qtd = 1
  let resto = parteNorm

  let m = parteNorm.match(/^(\d+)\s*(x|un|und|unid)?\s+(.+)$/i)
  if (m) return { qtd: Math.max(1, parseInt(m[1], 10)||1), resto: m[3] }

  const first = parteNorm.split(/\s+/)[0]
  if (QTY_WORDS[first]) {
    resto = parteNorm.replace(new RegExp(`^${first}\\s+`), "")
    return { qtd: QTY_WORDS[first], resto }
  }
  return { qtd, resto }
}

function detectarCategoria(parteNorm) {
  for (const { cat, pats } of DETECTORES) {
    for (const p of pats) {
      const re = new RegExp(p, "i")
      if (re.test(parteNorm)) return cat
    }
  }
  return null
}

function limparModeloPorCategoria(texto, categoria) {
  let n = " " + norm(texto) + " "
  const rm = (arr) => arr.forEach(w => { n = n.replace(new RegExp(`\\b${w}\\b`, "g"), " ") })

  // comuns
  rm(FILLER_WORDS.map(norm))

  // por tipo
  const porTipo = {
    tela: ["tela","telas","frontal"],
    bateria: ["bateria","baterias","bat","bt"],
    conector: ["conector","conector de carga","c","c c","conec"],
    flex_power: ["flex","power","flex power","power flex","fp"],
    flex_sub: ["flex","sub","flex sub"],
    flex_digital: ["flex","digital","flex digital"],
    alto_falante: ["alto","falante","falantes","alto falante","alto-falante","speaker","fone","caixa","som"],
    lente_camera: ["lente","lentecamera","camera","câmera","cam"],
    auricular: ["auricular","earpiece","ear","fone","fone superior","ear speaker"],
    camera_frontal: ["camera","câmera","frontal","selfie"],
    camera_traseira: ["camera","câmera","traseira","principal"],
    microfone: ["microfone","mic"],
    tampa: ["tampa","back","back cover","traseira"],
    wifi: ["wifi","wi-fi","wi","fi","antena"],
    gaveta: ["gaveta","bandeja","tray","slot"],
    pelicula: ["pelicula","película","peliculas","películas"],

    // novas
    carregador: ["carregador","charger"],
    fonte: ["fonte","fontes"],
    cabo: ["cabo","cabos","usb","type c","typec","usb c","usb a","lightning"],
    suporte_de_carro: ["suporte","carro","veicular","suporte de carro","suporte veicular","suporte para carro"],
    carcaca: ["carcaca","carcaça","back housing","shell"],
    capa: ["capa","capas","capinha","capinhas"],
    fone_de_ouvido: ["fone","fones","fone de ouvido","earbuds","headset"],
    controle: ["controle","gamepad","joystick"],
    fpc: ["fpc"],
    pendrive: ["pendrive","pen","pen drive","pen-drive"],
    acessorios: ["acessorio","acessório","acessorios","acessórios"]
  }

  if (porTipo[categoria]) rm(porTipo[categoria].map(norm))
  n = n.replace(/\b(pro|pra)\s+(?=[a-z]?\d)/g, " ")
  n = n.replace(/\s+/g, " ").trim()
  return n
}

function inferirTelaQuandoGenerico(parteNorm) {
  // se contiver fpc, flex, cabo, carregador etc, não é tela
  if (/\b(fpc|flex|cabo|carregador|fonte|pelicula|capa|controle|fone|conector|microfone|bateria)\b/i.test(parteNorm)) {
    return false
  }

  const hasOutros = DETECTORES.some(d => d.cat !== "tela" && d.pats.some(p => new RegExp(p, "i").test(parteNorm)))
  if (hasOutros) return false

  // agora só entra como "tela" se for um modelo genérico sem peça
  if (/\b(iphone\s*(\d+|x|xs|xr|se)|moto\s*[a-z]*\s*\d+|[a-z]+\s*\d+|\d+\s*[a-z]+)\b/i.test(parteNorm)) {
    return true
  }
  return false
}

export async function interpretarMensagem(textoOriginal) {
  if (!textoOriginal) return { itens: [] }

  const texto = aplicarAtalhos(textoOriginal)
  const partes = texto
    .replace(/\s{2,}/g, " ")
    .split(/\s*(?:,|;|\/|\+|\n|\se\s)\s*/gi)
    .map(s => s.trim())
    .filter(Boolean)

  const itens = []

  for (let parte of partes) {
    const base = stripFillerInicio(parte)
    let parteNorm = norm(base)
    if (!parteNorm) continue

    const { qtd, resto } = extrairQuantidade(parteNorm)
    parteNorm = resto

    let categoria = detectarCategoria(parteNorm)

    // Caso especial: "<modelo> power" sem outra peça → tela do modelo "xxx power"
    if (!categoria) {
      const mModelThenPower = parteNorm.match(/\b((?:moto\s*g\s*\d+|moto\s*[a-z]*\s*\d+|iphone\s*(?:\d+|x|xs|xr|se)|[a-z]+\s*\d+))\s+power\b/i)
      if (mModelThenPower) {
        const conflito = DETECTORES.some(d => d.cat !== "tela" && d.pats.some(p => new RegExp(p, "i").test(parteNorm)))
        if (!conflito) categoria = "tela"
      }
    }

    if (!categoria && inferirTelaQuandoGenerico(parteNorm)) categoria = "tela"
    if (!categoria || !CATEGORIAS_VALIDAS.includes(categoria)) continue

    let modelo = limparModeloPorCategoria(parteNorm, categoria)
    if (!modelo) {
      const m = base.match(/\b([a-z]+[\s-]*\d+|iphone\s*(?:\d+|x|xs|xr|se)|moto\s*[a-z]*\s*\d+)\b/i)
      if (m) modelo = norm(m[0])
    }
    if (!modelo) continue

    const BRANDS = ["samsung","apple","iphone","motorola","moto","xiaomi","redmi","poco","realme","asus","nokia","lg","huawei","lenovo","blu","alcatel","multilaser"]
    const marca = BRANDS.find(b => new RegExp(`\\b${b}\\b`, "i").test(parteNorm)) || null

    const quantidade = Math.max(1, Number.isFinite(qtd) ? qtd : 1)

    itens.push({
      categoria,
      marca,
      modelo,
      quantidade
    })
  }

  // Mesclar duplicados (mesma categoria+modelo)
  const keyOf = (it) => `${it.categoria}|${norm(it.modelo)}`
  const merged = []
  const seen = new Map()
  for (const it of itens) {
    const k = keyOf(it)
    if (!seen.has(k)) {
      seen.set(k, merged.length)
      merged.push({ ...it })
    } else {
      merged[seen.get(k)].quantidade += it.quantidade
    }
  }

  return { itens: merged }
}
