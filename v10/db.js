// v10/db.js
import mysql from "mysql2/promise"

export const db = await mysql.createPool({
  host: "localhost",
  user: "root",
  password: "",
  database: "v10",
  waitForConnections: true,
  connectionLimit: 10
})

/**
 * Resolve o ID da categoria a partir de:
 *  - número (id) já fornecido, ou
 *  - nome (ex.: "tela", "bateria", "conector", ...)
 */
async function resolveCategoriaId(categoriaNomeOuId) {
  // se vier number ou string numérica
  if (
    typeof categoriaNomeOuId === "number" ||
    (/^\d+$/.test(String(categoriaNomeOuId)))
  ) {
    return Number(categoriaNomeOuId)
  }

  // senão, trata como nome
  const nome = String(categoriaNomeOuId || "").trim().toLowerCase()
  const [rows] = await db.query(
    "SELECT id FROM categorias WHERE LOWER(nome) = ? LIMIT 1",
    [nome]
  )
  if (!rows.length) {
    throw new Error(`Categoria não encontrada: ${categoriaNomeOuId}`)
  }
  return rows[0].id
}

/**
 * Busca itens por categoria (nome ou id) e termo do modelo.
 * Sempre retorna {id, marca, modelo, qualidade, preco}.
 */
export async function buscarNoBanco(categoriaNomeOuId, termoModelo, limit = 15) {
  const categoriaId = await resolveCategoriaId(categoriaNomeOuId)

  // normaliza o termo
  const termoRaw = String(termoModelo || "").trim()
  if (!termoRaw) return []

  // 1) Igualdade exata (sem mexer em acento; só lower/trim)
  const termoEq = termoRaw.toLowerCase().replace(/\s+/g, " ")

  // 2) Fallback por tokens com fronteiras (evita g10→g100)
  const tokens = termoEq.split(/\s+/).filter(Boolean)
  const esc = (s) => s.replace(/([.^$*+?()[\]{}|\\])/g, "\\$1")
  const patterns = tokens.map(tok => `(^|[^A-Za-z0-9])${esc(tok)}([^A-Za-z0-9]|$)`)
  const andModelo = patterns.map(() => `modelo REGEXP ?`).join(" AND ")
  const andFull   = patterns.map(() => `CONCAT_WS(' ', IFNULL(marca,''), modelo) REGEXP ?`).join(" AND ")
  const paramsRegex = [...patterns, ...patterns]

  // Consulta única com 3 estratégias:
  //  A) LOWER(modelo) = termo exato
  //  B) LOWER(marca + ' ' + modelo) = termo exato
  //  C) Fallback REGEXP por tokens
  const [rows] = await db.query(
    `
    SELECT id, marca, modelo, qualidade, preco
      FROM itens
     WHERE categoria_id = ?
       AND (
            LOWER(TRIM(modelo)) = ?
         OR  LOWER(TRIM(CONCAT_WS(' ', IFNULL(marca,''), modelo))) = ?
         OR (
              (${andModelo})
           OR (${andFull})
            )
       )
     ORDER BY
       -- prioridade: matches exatos primeiro
       (LOWER(TRIM(modelo)) = ?) DESC,
       (LOWER(TRIM(CONCAT_WS(' ', IFNULL(marca,''), modelo))) = ?) DESC,
       modelo ASC
     LIMIT ?
    `,
    [
      categoriaId,
      termoEq,                          // igualdade (modelo)
      termoEq,                          // igualdade (marca+modelo)
      ...paramsRegex,                   // REGEXP modelo + marca+modelo
      termoEq,                          // order by prioridade
      termoEq,                          // order by prioridade
      Number(limit)
    ]
  )

  // Se você quiser mostrar *apenas* os exatos quando existirem,
  // filtramos aqui: se houver algum exato, descarta os demais.
  const exact = rows.filter(r =>
    r.modelo?.toLowerCase().trim() === termoEq ||
    (`${(r.marca||'').trim()} ${r.modelo||''}`.toLowerCase().trim() === termoEq)
  )
  const finalRows = exact.length ? exact : rows

  return finalRows.map(r => ({
    id: r.id,
    marca: r.marca || null,
    modelo: r.modelo,
    qualidade: r.qualidade || null,
    preco: Number(r.preco)
  }))
}

