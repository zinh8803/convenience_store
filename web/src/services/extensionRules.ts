export function productionRecipe<T extends { id: number }>(
  action: string,
  ref: string,
  recipes: T[],
) {
  return action === 'produce'
    ? recipes.find((recipe) => Number(recipe.id) === Number(ref))
    : undefined
}

export function canSaveOfflineSale(
  loadedAt: number,
  now: number,
  lines: { id: number; qty: number; price: number }[],
  catalog: { id: number; price: number; available: number }[],
  queue: { lines: { id: number; qty: number }[] }[],
) {
  if (!loadedAt || now < loadedAt || now - loadedAt >= 3600000 || queue.length >= 20) return false
  return lines.every((line) => {
    const item = catalog.find((v) => v.id === line.id)
    const queued = queue
      .flatMap((sale) => sale.lines)
      .reduce((sum, row) => sum + (row.id === line.id ? row.qty : 0), 0)
    return item && item.price === line.price && item.available >= line.qty + queued
  })
}
