import type { RecordData } from './RecordTools'

export function exportSales(rows: RecordData[], start: string, end: string) {
  const cell = (value: string | number) => {
    const s = String(value)
    return '"' + (/^\s*[=+@-]/.test(s) ? "'" : '') + s.replaceAll('"', '""') + '"'
  }
  const data = [
    [
      'Chi nhánh',
      'Đơn hoàn tất',
      'Tổng đơn hoàn tất',
      'Hoàn đơn hoàn tất',
      'Thực thu',
      'Tổng tiền hoàn',
      'COD chưa nộp',
      'Giảm giá',
      'Lượt mã',
      'Điểm đã dùng',
    ],
    ...rows.map((r) => [
      r.name ?? '',
      r.orders_count ?? 0,
      r.gross ?? 0,
      r.refunded_total ?? 0,
      r.collected ?? 0,
      r.all_refunds ?? 0,
      r.outstanding ?? 0,
      r.discounts ?? 0,
      r.codes_used ?? 0,
      r.points_used ?? 0,
    ]),
  ]
  const blob = new Blob(['\uFEFF' + data.map((line) => line.map(cell).join(',')).join('\r\n')], {
    type: 'text/csv;charset=utf-8',
  })
  const href = URL.createObjectURL(blob)
  const link = document.createElement('a')
  link.href = href
  link.download = 'doanh-thu-' + (start || 'dau') + '-' + (end || 'nay') + '.csv'
  link.click()
  setTimeout(() => URL.revokeObjectURL(href), 1000)
}
