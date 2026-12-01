/**
 * Categorias aceites pela API (enum App\Enums\ExpenseCategory no Laravel)
 * com o nome que mostramos no ecrã.
 */
export const CATEGORIES = [
  { value: 'food', label: 'Alimentação' },
  { value: 'transport', label: 'Transporte' },
  { value: 'housing', label: 'Habitação' },
  { value: 'health', label: 'Saúde' },
  { value: 'education', label: 'Educação' },
  { value: 'leisure', label: 'Lazer' },
  { value: 'other', label: 'Outros' },
]

const labels = Object.fromEntries(CATEGORIES.map((category) => [category.value, category.label]))

export function categoryLabel(value) {
  return labels[value] ?? value
}
