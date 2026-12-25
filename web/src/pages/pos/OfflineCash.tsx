import './offline.css'
import { canSaveOfflineSale } from '../../services/extensionRules'
import { queueName, readQueue, type Sale } from './queueName'
import { useEffect, useState } from 'react'
import { request } from '../../data/storeData'
import { ApiHttpError } from '../../api/httpClient'

type Item = {
  id: number
  name: string
  sku: string
  codes: string[]
  price: number
  available: number
}
type Props = {
  branch: string
  terminal: number
  shift: number
  offline: boolean
  busy: boolean
  empty: boolean
  act: (name: string, payload: Record<string, unknown>) => Promise<boolean | undefined>
}
const money = (n: number) => n.toLocaleString('vi-VN') + ' ₫'
export function OfflineCash({ branch, terminal, shift, offline, busy, empty, act }: Props) {
  function saveSale() {
    const soldAt = new Date()
    if (!canSaveOfflineSale(ready, soldAt.getTime(), lines, catalog, queue))
      return show('Kiểm tra lại hạn bảng giá, giá bán, tồn kho và giới hạn 20 phiếu chờ.')
    const sale = {
      key: crypto.randomUUID(),
      sold_at: soldAt.toISOString(),
      amount: total,
      lines,
    }
    if (persist([...queue, sale])) {
      edit([])
      show('Đã lưu phiếu tạm ' + sale.key + ' · ' + money(total))
    }
  }
  const key = queueName(shift)
  const [catalog, set] = useState<Item[]>([]),
    [lines, edit] = useState<Sale['lines']>([]),
    [notice, show] = useState(''),
    [ready, loaded] = useState(0)
  const [saved, update] = useState(() => readQueue(shift))
  const queue = saved ?? []
  const total = lines.reduce((n, l) => n + l.qty * l.price, 0)
  useEffect(() => {
    if (offline) return
    let active = true
    const refresh = () =>
      request<Item[]>('counter/catalog?branch_id=' + branch)
        .then((items) => {
          if (active) {
            set(items)
            loaded(Date.now())
          }
        })
        .catch((e) => {
          if (active) show(e instanceof ApiHttpError ? e.message : 'Không tải được bảng giá')
        })
    void refresh()
    const timer = window.setInterval(refresh, 30 * 60 * 1000)
    return () => {
      window.clearInterval(timer)
      active = false
    }
  }, [branch, offline])
  function queueIsCurrent() {
    if (JSON.stringify(readQueue(shift)) === JSON.stringify(queue)) return true
    show('Không đọc được hàng chờ hoặc phiếu đã thay đổi. Tải lại và đối chiếu trước khi tiếp tục.')
    return false
  }
  function persist(next: Sale[]) {
    if (!queueIsCurrent()) return false
    try {
      localStorage.setItem(key, JSON.stringify(next))
      update(next)
      return true
    } catch {
      show('Thiết bị không lưu được phiếu. Dừng thu tiền.')
      return false
    }
  }
  function add(code: string) {
    const v = catalog.find((x) => x.sku === code || x.codes.includes(code))
    if (!v) return show('Mã chưa có trong bảng giá hàng đếm của ca.')
    const old = lines.find((x) => x.id === v.id)
    const used = queue
      .flatMap((x) => x.lines)
      .filter((x) => x.id === v.id)
      .reduce((a, b) => a + b.qty, 0)
    if (used + (old?.qty || 0) >= v.available)
      return show('Đã chạm tồn khả dụng lần đồng bộ gần nhất.')
    if (lines.reduce((n, l) => n + l.qty, 0) >= 20 || total + v.price > 500000)
      return show('Vượt giới hạn cho một phiếu.')
    edit(
      old
        ? lines.map((x) => (x === old ? { ...x, qty: x.qty + 1 } : x))
        : [...lines, { id: v.id, sku: v.sku, qty: 1, price: v.price }],
    )
    show('')
  }
  if (!saved)
    return (
      <p role="alert">
        Không đọc được hàng chờ. Dừng thu ngoại tuyến và đối chiếu với quản lý. Giữ nguyên dữ liệu
        trình duyệt.
      </p>
    )
  const first = queue[0]
  return (
    <details
      className="register-card offline-cash"
      open={offline || queue.length > 0 || lines.length > 0}
    >
      <summary>
        Tiền mặt ngoại tuyến · {ready ? catalog.length + ' SKU' : 'Đang chờ bảng giá'} ·{' '}
        {queue.length} phiếu chờ
      </summary>
      <p>
        Quầy #{terminal} · Ca #{shift} · Tối đa 20 món, 500.000 ₫ mỗi phiếu. Bảng giá dùng 60 phút.
        Giữ cửa sổ mở, đồng bộ trước khi kết ca.
      </p>
      {offline && !empty && <p>Giỏ trực tuyến đang có hàng. Đối chiếu khi kết nối lại.</p>}
      {offline && empty && (
        <form
          onSubmit={(e) => {
            e.preventDefault()
            add(String(new FormData(e.currentTarget).get('sku')).trim())
            e.currentTarget.reset()
          }}
        >
          <input name="sku" required placeholder="Mã hàng ngoại tuyến" />
          <button disabled={!ready || busy}>Thêm vào phiếu</button>
        </form>
      )}
      {lines.map((l) => (
        <p key={l.id}>
          {l.sku} × {l.qty} · {money(l.qty * l.price)}{' '}
          <button onClick={() => edit(lines.filter((x) => x !== l))}>Bỏ dòng</button>
        </p>
      ))}
      {lines.length > 0 && (
        <button disabled={busy || !empty} onClick={saveSale}>
          Xác nhận đã thu {money(total)}
        </button>
      )}
      {notice && <p role="status">{notice}</p>}
      {queue.map((x) => (
        <p key={x.key}>
          Phiếu {x.key.slice(0, 8)} · {new Date(x.sold_at).toLocaleString('vi-VN')} ·{' '}
          {x.lines.map((l) => l.sku + ' × ' + l.qty).join(', ')} · {money(x.amount)}
        </p>
      ))}
      {first && !offline && (
        <>
          <button
            disabled={busy || !empty}
            onClick={async () => {
              if (
                queueIsCurrent() &&
                (await act('offline', { ...first, expected_total: first.amount, method: 'cash' }))
              ) {
                if (persist(queue.slice(1))) show('Đã đồng bộ ' + first.key)
              }
            }}
          >
            Đồng bộ phiếu đầu
          </button>
          <button
            disabled={busy}
            onClick={async () => {
              const reason = window.prompt(
                'Chỉ xử lý sau khi đã trả tiền khách hoặc đối chiếu với quản lý. Ghi lý do và chứng từ.',
              )
              if (
                reason?.trim() &&
                queueIsCurrent() &&
                (await act('offline-void', { ...first, reason }))
              ) {
                if (persist(queue.slice(1))) show('Đã ghi nhận xử lý phiếu ' + first.key)
              }
            }}
          >
            Ghi nhận hủy sau đối chiếu
          </button>
        </>
      )}
    </details>
  )
}
