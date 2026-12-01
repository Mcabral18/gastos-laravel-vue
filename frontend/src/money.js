/**
 * Dinheiro anda pela aplicação SEMPRE em cêntimos inteiros (12,50 € => 1250).
 * Só convertemos para texto na hora de mostrar, e de texto para cêntimos ao ler o formulário.
 */

const LOCALE = 'pt-PT'
const CURRENCY = 'EUR'

const formatter = new Intl.NumberFormat(LOCALE, { style: 'currency', currency: CURRENCY })

/** 1250 -> "12,50 €" */
export function formatCents(cents) {
  return formatter.format(cents / 100)
}

/** 1250 -> "12,50" (para preencher o campo ao editar) */
export function centsToInput(cents) {
  return (cents / 100).toFixed(2).replace('.', ',')
}

/**
 * Lê o que a pessoa digitou e devolve cêntimos, ou null se for inválido.
 * Aceita "12", "12,5", "12,50", "1.234,56", "1 234,56", "1234.56" e "7,99 €".
 * Não usa parseFloat para não cair em erros de arredondamento.
 */
export function parseAmountToCents(text) {
  let value = String(text).replace(/€/g, '').replace(/\s/g, '')

  if (value.includes(',')) {
    value = value.replace(/\./g, '').replace(',', '.')
  }

  const match = value.match(/^(\d+)(?:\.(\d{1,2}))?$/)
  if (!match) {
    return null
  }

  const [, whole, fraction = ''] = match
  return Number(whole) * 100 + Number(fraction.padEnd(2, '0'))
}

/** Data de hoje no fuso horário do utilizador, no formato "AAAA-MM-DD". */
export function todayIso() {
  const now = new Date()
  const pad = (n) => String(n).padStart(2, '0')
  return `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}`
}

/** "2026-12-10" -> "10/12/2026" */
export function formatDate(isoDate) {
  const [year, month, day] = isoDate.split('-')
  return `${day}/${month}/${year}`
}
