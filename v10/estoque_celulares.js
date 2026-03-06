// estoque_celulares.js
// Funções de vitrine/estoque de aparelhos (novo/usado)

import { db } from "./db.js"

/**
 * Busca aparelhos por palavra-chave (marca, modelo ou variante)
 * Aceita:
 *  - só marca: "apple"
 *  - só modelo: "iphone 13"
 *  - marca + modelo: "apple iphone 13"
 *
 * A frase é quebrada em termos, e cada termo precisa aparecer em
 * marca OU modelo OU variante (AND entre termos).
 *
 * @param {string|null} palavraChave - ex: "s24", "iphone 13", "apple iphone 13"
 * @param {"novo"|"usado"|null} condicao - se null, traz ambos
 * @param {number} limit
 */
export async function buscarAparelhosPorPalavra(palavraChave, condicao = null, limit = 10) {
  const params = []
  let sql = `
    SELECT
      c.id,
      c.marca,
      c.modelo,
      c.armazenamento,
      c.ram,
      c.cor,
      c.condicao,
      c.valor,
      c.descricao,
      c.saude_bateria,
      c.foto_url,
      c.status,
      c.emprestado_para_cliente_id,
      cli.nome AS lojista_nome
    FROM celulares_estoque c
    LEFT JOIN clientes cli
      ON cli.id = c.emprestado_para_cliente_id
    WHERE 1 = 1
  `


  // 🔹 status opcional: só filtra se a coluna existir e estiver em uso
  // status opcional
  sql += " AND (c.status IS NULL OR c.status <> 'vendido')"
  if (condicao) {
    sql += " AND LOWER(c.condicao) = LOWER(?)"
    params.push(condicao)
  }



  // 🔎 Busca flexível por termos
  if (palavraChave && palavraChave.trim() !== "") {
    // separa em palavras: "apple iphone 13" -> ["apple", "iphone", "13"]
    const termos = palavraChave
      .toLowerCase()
      .split(/\s+/)
      .map(t => t.trim())
      .filter(t => t.length > 0)

for (const termo of termos) {
  const like = `%${termo}%`
    sql += `
        AND (
          LOWER(c.marca)  LIKE ?
          OR LOWER(c.modelo) LIKE ?
        )
      `

  params.push(like, like)
}

  }

  sql += " ORDER BY marca, modelo, armazenamento LIMIT ?"
  params.push(limit)

  const [rows] = await db.query(sql, params)

  // DEBUG opcional: ver no console o que voltou da query
  console.log("[DEBUG] buscarAparelhosPorPalavra:", {
    palavraChave,
    condicao,
    sql,
    params,
    qtde: rows.length
  })

  return rows
}


/**
 * Lista catálogo inteiro de aparelhos por condição (novo/usado ou ambos)
 */
export async function listarCatalogoPorCondicao(condicao = null, limit = 30) {
  const params = []
  let sql = `
    SELECT
      c.id,
      c.marca,
      c.modelo,
      c.armazenamento,
      c.ram,
      c.cor,
      c.condicao,
      c.descricao,
      c.valor,
      c.foto_url,
      c.status,
      c.emprestado_para_cliente_id,
      cli.nome AS lojista_nome
    FROM celulares_estoque c
    LEFT JOIN clientes cli
      ON cli.id = c.emprestado_para_cliente_id
    WHERE 1 = 1
  `


  // status opcional
  sql += " AND (status IS NULL OR status = 'em_estoque')"

  if (condicao) {
    sql += " AND LOWER(condicao) = LOWER(?)"
    params.push(condicao)
  }

  sql += " ORDER BY marca, modelo, armazenamento LIMIT ?"
  params.push(limit)

  const [rows] = await db.query(sql, params)

  console.log("[DEBUG] listarCatalogoPorCondicao:", {
    condicao,
    sql,
    params,
    qtde: rows.length
  })

  return rows
}


/**
/**
 * Monta a legenda bonitinha pro WhatsApp
 * Exemplo:
 *  *Samsung Galaxy S24* 📱
 *  Variante: Plus
 *  RAM: 8GB
 *  Armazenamento: 256GB
 *  Cor: Creme
 *  Estado: Novo
 *  Valor: R$ 4.999,00
 *  Observação: Sem carregador
 *
 *  (descrição em bloco separado embaixo)
 */
/**
 * Monta a legenda bonitinha pro WhatsApp
 */
export function formatarLegendaAparelho(row) {
  const partes = []

  // título
  const titulo = `*${(row.marca || "").trim()} ${(row.modelo || "").trim()}* 📱`.trim()
  partes.push(titulo)

  // ficha técnica em linhas separadas
  if (row.variante) {
    partes.push(`*Modelo:* ${row.variante}`)
  }
  if (row.ram) {
    partes.push(`*RAM:* ${row.ram}`)
  }
  if (row.armazenamento) {
    partes.push(`*Armazenamento:* ${row.armazenamento}`)
  }
  if (row.cor) {
    partes.push(`*Cor:* ${row.cor}`)
  }

  // estado (novo/usado)
  if (row.condicao) {
    const estado = String(row.condicao).toLowerCase() === "novo" ? "Novo" : "Usado"
    partes.push(`*Estado:* ${estado}`)
  }

  // valor
  if (row.valor != null) {
    const valorNum = Number(row.valor) || 0
    partes.push(`*Valor:* R$ ${valorNum.toFixed(2)}`)
  }

  // 🔋 saúde da bateria (logo DEPOIS do valor)
  if (row.saude_bateria) {
    partes.push(`*Saúde da bateria:* ${row.saude_bateria}`)
  }

  // observação
  if (row.observacao) {
    partes.push(`*Observação:* ${row.observacao}`)
  }

  // descrição em bloco separado
  if (row.descricao) {
    partes.push("") // linha em branco
    partes.push(row.descricao)
  }

  return partes.join("\n")
}
