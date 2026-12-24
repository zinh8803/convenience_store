type Line = { sku_id: string; name: string; qty: string; unit_vnd: number }
type Offer = { id: string; price_vnd: number; available_qty: string; is_active_at_branch?: boolean }

export function branchChanges(lines: Line[], offers: Offer[]): string[] {
  const prices = new Map(offers.map(o => [String(o.id), o]))
  const money = (n: number) => Number(n).toLocaleString('vi-VN') + ' ₫'
  return lines.flatMap(item => {
    const sku = prices.get(String(item.sku_id))
    const available = Number(sku?.available_qty ?? 0)
    if (!sku || sku.is_active_at_branch === false || available <= 0)
      return [item.name + ' · Hết hàng']
    const diff: string[] = []
    if (available < Number(item.qty)) diff.push('Còn ' + available + '/' + Number(item.qty))
    if (Number(sku.price_vnd) !== Number(item.unit_vnd))
      diff.push(money(item.unit_vnd) + ' → ' + money(sku.price_vnd))
    return diff.length ? [item.name + ' · ' + diff.join(' · ')] : []
  })
}
