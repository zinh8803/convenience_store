import { useEffect, useRef, useState, type FormEvent } from 'react'
import { request, message } from '../../data/storeData'
import './extensions.css'
import { productionRecipe } from '../../services/extensionRules'

type Branch = { id: string; name: string; code: string }
type Access = {
  global_roles: string[]
  branch_grants: { branch_id: string; permissions: string[] }[]
}
const titles: Record<string, string> = {
  recipe: 'Định mức nguyên liệu',
  produce: 'Sản xuất theo mẻ',
  split: 'Tách lốc',
  route: 'Lập lộ trình',
  leg: 'Nhận tại điểm dừng',
  handover: 'Bàn giao đối tác',
  deliver: 'Xác nhận giao',
  return: 'Nhận lại hàng',
  settle: 'Thu COD đối tác',
  dispute: 'Mở tranh chấp',
  resolve: 'Tất toán tranh chấp',
  invoice: 'Phát hành hóa đơn',
  adjust: 'Điều chỉnh hóa đơn',
}
const groups = [
  ['Kho & chế biến', 'recipe', 'produce', 'split'],
  ['Điều chuyển', 'route', 'leg'],
  ['Giao đối tác', 'handover', 'deliver', 'return', 'settle', 'dispute', 'resolve'],
  ['Hóa đơn', 'invoice', 'adjust'],
]
type Operation = {
  id: number
  kind: string
  ref: number
  created_at: string
  actor_id: number
  payload: Record<string, unknown>
}
type Desk = {
  actions: string[]
  sandbox: boolean
  stock: {
    id: number
    location: number
    sku: string
    name: string
    on_hand_qty: string
    reserved_qty: string
  }[]
  lots: { id: number; variant_id: number; lot_code: string }[]
  recipes: {
    id: number
    ref: number
    version: number
    ingredients: { id: number; qty: number; loss: number }[]
  }[]
  transfers: { id: number; code: string; status: string }[]
  orders: { id: number; order_number: string; status: string; grand_total: number }[]
  history: { data: Operation[]; current_page: number; last_page: number }
}
const permissions = [
  'inventory.documents.post',
  'inventory.transfers.dispatch',
  'deliveries.assign',
  'partners.reconcile',
  'cod_settlements.store',
  'payments.record',
  'refunds.store',
]
export default function Extensions() {
  const [branches, list] = useState<Branch[]>([]),
    [id, choose] = useState(''),
    [error, fail] = useState('')
  useEffect(() => {
    let live = true
    Promise.all([request<Branch[]>('branches'), request<Access>('me')])
      .then(([all, user]) => {
        if (!live) return
        const visible = all.filter(
          (b) =>
            user.global_roles.includes('chain_admin') ||
            user.branch_grants.some(
              (g) =>
                String(g.branch_id) === String(b.id) &&
                permissions.some((k) => g.permissions.includes('admin.' + k)),
            ),
        )
        list(visible)
        choose(String(visible[0]?.id ?? ''))
        if (!visible.length) fail('Không có quyền vận hành tại cửa hàng nào.')
      })
      .catch((e) => {
        if (live) fail(message(e))
      })
    return () => {
      live = false
    }
  }, [])
  return (
    <main className="ext">
      <header>
        <div>
          <a href="/admin">← Quản trị</a>
          <h1>Vận hành cửa hàng</h1>
        </div>
        <select aria-label="Chi nhánh" value={id} onChange={(e) => choose(e.target.value)}>
          {branches.map((b) => (
            <option key={b.id} value={b.id}>
              {b.code} · {b.name}
            </option>
          ))}
        </select>
      </header>
      {error && <p role="alert">{error}</p>}
      {id && <Workspace key={id} branch={id} />}
    </main>
  )
}
function Workspace({ branch }: { branch: string }) {
  const [desk, set] = useState<Desk>(),
    [selected, select] = useState(''),
    [page, go] = useState(1),
    [filter, find] = useState(''),
    [reload, refresh] = useState(0),
    [info, show] = useState(''),
    [err, fail] = useState('')
  useEffect(() => {
    let active = true
    request<Desk>('extensions?branch_id=' + branch + '&page=' + page + '&ref=' + filter)
      .then((d) => {
        if (active) set(d)
      })
      .catch((e) => {
        if (active) fail(message(e))
      })
    return () => {
      active = false
    }
  }, [branch, page, filter, reload])
  const action = selected || desk?.actions[0] || ''
  return (
    <>
      {err && <p role="alert">{err}</p>}
      {desk && (
        <>
          <div className="ext-grid">
            <nav>
              {groups.map(
                ([name, ...keys]) =>
                  keys.some((k) => desk.actions.includes(k)) && (
                    <section key={name}>
                      <h3>{name}</h3>
                      {keys
                        .filter((k) => desk.actions.includes(k))
                        .map((k) => (
                          <button
                            type="button"
                            key={k}
                            aria-pressed={action === k}
                            onClick={() => {
                              select(k)
                              show('')
                            }}
                          >
                            {titles[k]}
                          </button>
                        ))}
                    </section>
                  ),
              )}
            </nav>
            <section>
              <h2>{titles[action]}</h2>
              {info && <p role="status">{info}</p>}
              <OperationForm
                key={action + reload}
                action={action}
                desk={desk}
                branch={branch}
                done={(id) => {
                  show('Đã ghi nhận chứng từ #' + id)
                  go(1)
                  find('')
                  refresh((n) => n + 1)
                }}
              />
            </section>
          </div>
          <section>
            <header>
              <h2>Nhật ký chi nhánh</h2>
              <input
                type="number"
                min="1"
                placeholder="Lọc theo ID tham chiếu"
                value={filter}
                onChange={(e) => {
                  go(1)
                  find(e.target.value)
                }}
              />
            </header>
            {desk.history.data.length === 0 && <p>Chưa có chứng từ.</p>}
            {desk.history.data.map((row) => (
              <details key={row.id}>
                <summary>
                  #{row.id} · {titles[row.kind]} · Tham chiếu {row.ref} · {row.created_at}
                </summary>
                <p>Nhân viên #{row.actor_id}</p>
                <Facts data={row.payload} />
                {['invoice', 'adjust'].includes(row.kind) && (
                  <>
                    <strong>BẢN MÔ PHỎNG · Không dùng kê khai</strong>{' '}
                    <button
                      onClick={() => {
                        const a = document.createElement('a')
                        a.href = URL.createObjectURL(
                          new Blob([JSON.stringify(row, null, 2)], { type: 'application/json' }),
                        )
                        a.download = 'SIM-' + row.id + '.json'
                        a.click()
                        setTimeout(() => URL.revokeObjectURL(a.href), 1000)
                      }}
                    >
                      Tải bản lưu
                    </button>
                  </>
                )}
              </details>
            ))}
            <footer>
              <button disabled={page <= 1} onClick={() => go(page - 1)}>
                Trước
              </button>{' '}
              {page} / {desk.history.last_page}{' '}
              <button disabled={page >= desk.history.last_page} onClick={() => go(page + 1)}>
                Sau
              </button>
            </footer>
          </section>
        </>
      )}
    </>
  )
}
const labels: Record<string, string> = {
  version: 'Phiên bản',
  yield: 'Sản lượng',
  ingredients: 'Nguyên liệu',
  loss: 'Hao hụt (%)',
  qty: 'Định mức',
  variant_id: 'Mã SKU',
  quantity: 'Số lượng',
  unit_cost: 'Giá vốn đơn vị',
  stock_location_id: 'Kho',
  lot_id: 'Lô',
  total_cost: 'Tổng giá vốn',
  consumed: 'Xuất',
  received: 'Nhập',
  out_doc: 'Phiếu xuất',
  in_doc: 'Phiếu nhập',
  order: 'Đơn hàng',
  amount: 'Đã nhận',
  cost: 'Chi phí',
  stops: 'Tuyến',
  stop: 'Điểm đến',
  cost_total: 'Lũy kế',
  step: 'Chặng',
  transfer: 'Phiếu chuyển',
  tracking: 'Vận đơn',
  carrier: 'Đối tác',
  expected: 'COD dự kiến',
  note: 'Ghi chú',
  total: 'Thành tiền',
  difference: 'Điều chỉnh',
  previous: 'Bản trước',
  number: 'Số hóa đơn',
  provider: 'Kênh',
  shipping: 'Phí giao',
  refunded: 'Đã hoàn',
  items: 'Hàng hóa',
  sku_snapshot: 'SKU',
  name_snapshot: 'Tên',
  unit_price: 'Đơn giá',
  line_total: 'Thành tiền',
}
function Facts({ data }: { data: unknown }) {
  if (!data || typeof data !== 'object') return <span>{String(data ?? '—')}</span>
  return (
    <dl>
      {Object.entries(data).map(([k, v]) => (
        <div key={k}>
          <dt>{labels[k] ?? k}</dt>
          <dd>
            <Facts data={v} />
          </dd>
        </div>
      ))}
    </dl>
  )
}

function OperationForm({
  action: a,
  desk: d,
  branch,
  done,
}: {
  action: string
  desk: Desk
  branch: string
  done: (id: number) => void
}) {
  const [ref, pick] = useState(''),
    [dest, target] = useState(''),
    [n, count] = useState(1),
    [busy, lock] = useState(false),
    [error, fail] = useState('')
  const last = useRef({ fingerprint: '', key: '' })
  const stock = ['recipe', 'split', 'produce'].includes(a),
    route = ['route', 'leg'].includes(a)
  const recipe = productionRecipe(a, ref, d.recipes)
  const variants = [...new Map(d.stock.map((x) => [x.id, x])).values()]
  const output = a === 'produce' ? recipe?.ref : Number(dest)
  const options = variants.map((v) => (
    <option key={v.id} value={v.id}>
      #{v.id} · {v.sku} · {v.name}
    </option>
  ))
  const field = (label: string, name: string, type = 'text', min = 0, step = 1) => (
    <label>
      {label}
      <input
        name={name}
        required
        type={type}
        min={min}
        step={step}
        maxLength={name === 'otp' ? 6 : 150}
      />
    </label>
  )
  const lot = (name: string, id?: number) => (
    <label>
      Lô
      <select name={name}>
        <option value="">Không theo lô</option>
        {d.lots
          .filter((l) => Number(l.variant_id) === Number(id))
          .map((l) => (
            <option key={l.id} value={l.id}>
              {l.lot_code}
            </option>
          ))}
      </select>
    </label>
  )
  async function submit(e: FormEvent<HTMLFormElement>) {
    e.preventDefault()
    if (busy) return
    const f = new FormData(e.currentTarget)
    const value = (k: string) => String(f.get(k) ?? '').trim()
    const num = (k: string) => Number(value(k))
    const body: Record<string, unknown> = { branch_id: branch, ref: Number(ref) }
    for (const k of [
      'yield',
      'location',
      'count',
      'output',
      'output_lot',
      'ratio',
      'amount',
      'cost',
      'step',
    ])
      if (value(k)) body[k] = num(k)
    for (const k of ['note', 'carrier', 'tracking', 'otp']) if (value(k)) body[k] = value(k)
    if (a === 'recipe')
      body.ingredients = Array.from({ length: n }, (_, i) => ({
        id: num('v' + i),
        qty: value('q' + i),
        loss: num('l' + i),
      }))
    if (a === 'split' || a === 'produce')
      body.sources = Array.from({ length: recipe?.ingredients.length ?? 1 }, (_, i) => ({
        lot: num('lot' + i) || null,
        cost: num('cost' + i),
      }))
    if (a === 'route')
      body.stops = value('stops')
        .split('\n')
        .map((x) => x.trim())
        .filter(Boolean)
    const fingerprint = JSON.stringify(body)
    if (last.current.fingerprint !== fingerprint)
      last.current = { fingerprint, key: crypto.randomUUID() }
    try {
      lock(true)
      fail('')
      const r = await request<{ id: number }>('extensions/' + a, {
        method: 'POST',
        body: { ...body, key: last.current.key },
      })
      done(r.id)
    } catch (err) {
      fail(message(err))
    } finally {
      lock(false)
    }
  }
  if (!stock && !route && !d.sandbox) return <p>Kênh này chỉ hỗ trợ mô phỏng cục bộ.</p>
  return (
    <form onSubmit={submit}>
      {!stock && !route && <p>Mô phỏng cục bộ · Không gửi yêu cầu đến nhà cung cấp.</p>}
      <label>
        {a === 'recipe'
          ? 'SKU thành phẩm'
          : a === 'split'
            ? 'SKU lốc'
            : a === 'produce'
              ? 'Phiên bản công thức'
              : route
                ? 'Phiếu điều chuyển'
                : 'Đơn hàng'}
        {stock ? (
          <select required value={ref} onChange={(e) => pick(e.target.value)}>
            <option value="">Chọn…</option>
            {a === 'produce'
              ? d.recipes.map((x) => (
                  <option key={x.id} value={x.id}>
                    #{x.id} · SKU {x.ref} · v{x.version}
                  </option>
                ))
              : options}
          </select>
        ) : (
          <>
            <input
              required
              type="number"
              min="1"
              placeholder="Nhập ID hoặc chọn từ danh sách"
              list="ext-refs"
              value={ref}
              onChange={(e) => pick(e.target.value)}
            />
            <datalist id="ext-refs">
              {route
                ? d.transfers.map((t) => (
                    <option key={t.id} value={t.id}>
                      {t.code} · {t.status}
                    </option>
                  ))
                : d.orders.map((o) => (
                    <option key={o.id} value={o.id}>
                      {o.order_number} · {o.grand_total} ₫
                    </option>
                  ))}
            </datalist>
          </>
        )}
      </label>
      {a === 'recipe' && (
        <>
          {field('Số thành phẩm mỗi mẻ', 'yield', 'number', 1)}
          <p>
            Định mức cho một mẻ. Lượng xuất cộng thêm % hao hụt, làm tròn lên đến 0,001 đơn vị. Mỗi
            lần lưu tạo một phiên bản mới.
          </p>
          {Array.from({ length: n }, (_, i) => (
            <fieldset key={i}>
              <legend>Nguyên liệu {i + 1}</legend>
              <select name={'v' + i} required>
                <option value="">Chọn SKU</option>
                {options}
              </select>
              {field('Định mức', 'q' + i, 'number', 0.001, 0.001)}
              <label>
                Hao hụt (%)
                <input required type="number" min="0" max="100" name={'l' + i} defaultValue={0} />
              </label>
            </fieldset>
          ))}
          <button type="button" disabled={n >= 30} onClick={() => count(n + 1)}>
            + Nguyên liệu
          </button>{' '}
          <button type="button" disabled={n <= 1} onClick={() => count(n - 1)}>
            Bỏ dòng cuối
          </button>
        </>
      )}
      {a === 'split' && (
        <>
          <label>
            SKU bán lẻ
            <select name="output" value={dest} onChange={(e) => target(e.target.value)} required>
              <option value="">Chọn…</option>
              {options}
            </select>
          </label>
          {field('Số đơn vị mỗi lốc', 'ratio', 'number', 2)}
        </>
      )}
      {['produce', 'split'].includes(a) && (
        <>
          <label>
            Kho xuất và nhập
            <select name="location" required>
              {[...new Set(d.stock.map((v) => v.location))].map((x) => (
                <option value={x} key={x}>
                  Kho #{x}
                </option>
              ))}
            </select>
          </label>
          {field(a === 'split' ? 'Số lốc' : 'Số mẻ', 'count', 'number', 1)}
          {(recipe?.ingredients ?? [{ id: Number(ref), qty: 1, loss: 0 }]).map((v, i) => (
            <fieldset key={v.id}>
              <legend>
                Xuất {variants.find((x) => x.id === Number(v.id))?.sku} · {v.qty} + {v.loss}%
              </legend>
              {lot('lot' + i, v.id)}
              {field('Giá vốn mỗi đơn vị đầu vào (₫)', 'cost' + i, 'number')}
            </fieldset>
          ))}
          <fieldset>
            <legend>Thành phẩm</legend>
            {lot('output_lot', output)}
          </fieldset>
        </>
      )}
      {a === 'route' && (
        <label>
          Điểm trung chuyển, mỗi dòng một địa điểm. Kho đích được thêm tự động.
          <textarea name="stops" required />
        </label>
      )}
      {a === 'leg' && field('Số thứ tự chặng', 'step', 'number', 1)}
      {a === 'handover' && (
        <>
          {field('Tên đối tác', 'carrier')}
          {field('Mã vận đơn', 'tracking')}
        </>
      )}
      {['handover', 'leg'].includes(a) && field('Chi phí (₫)', 'cost', 'number')}
      {['deliver', 'settle', 'resolve', 'dispute'].includes(a) &&
        field('Tiền COD đã nhận tổng cộng (₫)', 'amount', 'number')}
      {a === 'deliver' && field('Mã giao hàng của khách', 'otp')}
      {['leg', 'return', 'adjust', 'settle', 'dispute', 'resolve'].includes(a) &&
        field('Lý do hoặc mã chứng từ', 'note')}
      {a === 'adjust' && <p>Điều chỉnh theo các khoản hoàn thành công phát sinh từ bản trước.</p>}
      {error && <p role="alert">{error}</p>}
      <button className="submit" disabled={busy}>
        {busy ? 'Đang lưu…' : 'Xác nhận'}
      </button>
    </form>
  )
}
