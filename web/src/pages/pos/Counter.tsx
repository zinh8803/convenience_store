import { readQueue } from './queueName'
import { OfflineCash } from './OfflineCash'
import { useCallback, useEffect, useRef, useState, type FormEvent } from 'react'
import { QRCodeSVG } from 'qrcode.react'
import { request } from '../../data/storeData'
import { ApiHttpError } from '../../api/httpClient'
import './counter.css'

type Line = {
  id: number
  item?: number
  sku: string
  name: string
  unit?: string
  qty: number
  price: number
  discount: number
  sum: number
}
type Intent = {
  method: string
  reference: string
  currency: string
  amount: number
  confirmed: boolean
  until: number
}
type Basket = {
  cart: number
  lines: Line[]
  total: number
  member?: string
  coupon?: string
  points?: number
  stock?: Record<number, number>
  earn?: number
  max_points?: number
  subtotal?: number
  discount?: number
  intent?: Intent
  paid?: { amount: number; change: number }
}
type Receipt = Basket & {
  number: string
  branch: string
  terminal: string
  time: string
  method: string
  tendered: number
  change: number
  reference?: string
}
type Shift = {
  id: number
  state: string
  version: number
  opening: number
  expected: number
  counted: number
  variance: number
  reason: string
  basket: Basket
  paired: boolean
}
type Screen = { terminal: string; shift: number; version: number; basket: Basket }
type Desk = {
  terminals: { id: number; name: string; code: string }[]
  manage: boolean
  simulator: boolean
  staff: boolean
  own: boolean
  busy?: boolean
  shift?: Shift
  receipts?: Receipt[]
  moves?: { type: string; amount_signed: number; reason: string }[]
  cod?: { id: number; received_amount: number }[]
  returns?: { id: number; number: string; amount: number; reason: string }[]
  history?: {
    id: number
    actual_closing_cash: number
    difference_amount: number
    approval_note?: string
  }[]
}
type Payload = Record<string, unknown>
type Result = { id?: number; code?: string; receipt?: Receipt; return?: string; replayed?: boolean }
const money = (v: number) => Number(v || 0).toLocaleString('vi-VN') + ' ₫'
const msg = (e: unknown) => (e instanceof Error ? e.message : 'Chưa kết nối được máy chủ')
const data = (e: FormEvent<HTMLFormElement>) => {
  e.preventDefault()
  return Object.fromEntries(new FormData(e.currentTarget))
}
const post = <T,>(path: string, body: Payload) => request<T>(path, { method: 'POST', body })
function Logo() {
  return (
    <strong className="register-brand">
      fresh<span>mart</span>
    </strong>
  )
}
function Lines({ b, qty }: { b: Basket; qty?: (id: number, n: number) => void }) {
  return (
    <div>
      {!b.lines.length && (
        <div className="register-empty">
          <b>{b.paid ? 'Cảm ơn quý khách!' : 'Sẵn sàng phục vụ'}</b>
          {b.paid
            ? 'Đã nhận ' + money(b.paid.amount) + ' · Tiền thừa ' + money(b.paid.change)
            : 'Sản phẩm sẽ hiện ở đây khi quét mã.'}
        </div>
      )}
      {b.lines.map((l) => (
        <div key={l.id} className="register-line">
          <div>
            <b>{l.name}</b>
            <small>
              {l.sku} · {money(l.price)} {b.stock && ' · Tồn ' + b.stock[l.id]}{' '}
              {l.discount > 0 && ' · Giảm ' + money(l.discount)}
            </small>
          </div>
          {qty ? (
            <div className="register-row">
              <button
                aria-label={'Giảm ' + l.sku}
                onClick={() => qty(l.id, Math.max(0, Math.round((l.qty - 1) * 1000) / 1000))}
              >
                −
              </button>
              <b>
                {l.qty} {l.unit}
              </b>
              <button
                aria-label={'Tăng ' + l.sku}
                onClick={() => qty(l.id, Math.round((l.qty + 1) * 1000) / 1000)}
              >
                +
              </button>
              <button aria-label={'Xóa ' + l.sku} onClick={() => qty(l.id, 0)}>
                ×
              </button>
            </div>
          ) : (
            <b>
              × {l.qty} {l.unit}
            </b>
          )}
          <b>{money(l.sum)}</b>
        </div>
      ))}
      {b.lines.length > 0 && (
        <>
          <p>
            Tạm tính <b>{money(b.subtotal || 0)}</b>
          </p>
          <p>
            Ưu đãi {b.coupon} <b>− {money(b.discount || 0)}</b>
          </p>
          <p>
            Điểm đã dùng {b.member && ' · Dự kiến cộng ' + (b.earn || 0) + ' điểm'}{' '}
            <b>{b.points || 0}</b>
          </p>
          <div className="register-total">
            Thanh toán <strong>{money(b.total)}</strong>
          </div>
        </>
      )}
    </div>
  )
}
function Payment({ i }: { i: Intent }) {
  return (
    <div className="register-pay">
      <b>
        {i.method === 'qr' ? 'QR' : 'Thẻ'} thử nghiệm · {money(i.amount)}
      </b>
      {i.method === 'qr' && (
        <QRCodeSVG
          size={144}
          value={JSON.stringify({
            simulator: true,
            reference: i.reference,
            amount: i.amount,
            currency: 'VND',
          })}
        />
      )}
      <code>{i.reference}</code>
      {i.confirmed ? 'Đã xác nhận' : 'Chờ quản lý xác nhận'} · Hết hạn{' '}
      {new Date(i.until * 1000).toLocaleTimeString('vi-VN')}
    </div>
  )
}
function Display() {
  const [token, set] = useState(() => sessionStorage.getItem('fm-display') || ''),
    [screen, show] = useState<Screen>(),
    [error, warn] = useState('')
  useEffect(() => {
    if (!token) return
    let active = true,
      timer: number
    async function sync() {
      try {
        const res = await fetch('/api/v1/counter/display', {
          credentials: 'omit',
          headers: { Authorization: 'Bearer ' + token, Accept: 'application/json' },
          cache: 'no-store',
        })
        if (!active) return
        if ([401, 403].includes(res.status)) {
          sessionStorage.removeItem('fm-display')
          set('')
          show(undefined)
          warn('Phiên đã kết thúc. Vui lòng ghép lại.')
          return
        }
        if (!res.ok) throw Error()
        const next: Screen = (await res.json()).data
        if (active) {
          show((old) =>
            old && old.shift === next.shift && old.version > next.version ? old : next,
          )
          warn('')
        }
      } catch {
        if (active) warn('Đang kết nối lại…')
      }
      if (active) timer = window.setTimeout(sync, 1200)
    }
    void sync()
    return () => {
      active = false
      clearTimeout(timer)
    }
  }, [token])
  const b = screen?.basket
  return (
    <main className="register display">
      <header>
        <Logo />
        <b>{screen?.terminal} · Màn hình khách</b>
      </header>
      {error && <aside>{error}</aside>}
      {!token ? (
        <form
          className="register-card"
          onSubmit={async (e) => {
            const v = data(e)
            try {
              const res = await fetch('/api/v1/counter/pair', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                credentials: 'omit',
                body: JSON.stringify(v),
              })
              if (!res.ok) throw Error('Mã sai hoặc đã hết hạn')
              const t = (await res.json()).data.token
              sessionStorage.setItem('fm-display', t)
              set(t)
            } catch (e) {
              warn(msg(e))
            }
          }}
        >
          <h1>Ghép màn hình</h1>
          <input required name="code" placeholder="Mã ghép 8 số" maxLength={8} />
          <button className="go">Kết nối</button>
        </form>
      ) : (
        screen &&
        b &&
        !error && (
          <section className="register-card">
            <small>
              Giỏ #{b.cart} · v{screen.version}
            </small>
            <h2>{b.member || 'Xin chào quý khách'}</h2>
            <Lines b={b} />
            {b.intent && <Payment i={b.intent} />}
          </section>
        )
      )}
    </main>
  )
}
export default function Counter() {
  return location.pathname.startsWith('/pos/display') ? <Display /> : <Register />
}
function Register() {
  const [branches, stores] = useState<{ id: string; name: string; code: string }[]>([]),
    [branch, choose] = useState(sessionStorage.getItem('fm-branch') || ''),
    [terminal, select] = useState(Number(sessionStorage.getItem('fm-till')) || 0)
  const [desk, update] = useState<Desk>(),
    [otp, promptCode] = useState(false),
    [auth, login] = useState(true),
    [offline, disconnect] = useState(false),
    [busy, lock] = useState(false),
    [error, warn] = useState(''),
    [info, tell] = useState(''),
    [tab, open] = useState('Bán hàng'),
    [ticket, pick] = useState<Receipt>(),
    [search, find] = useState(''),
    [cash, tender] = useState(''),
    [code, pair] = useState('')
  const scanner = useRef<HTMLInputElement>(null),
    pending = useRef(false),
    epoch = useRef(0)
  const s = desk?.shift,
    b = s?.basket,
    m = desk?.terminals.find((t) => t.id === terminal),
    i = b?.intent
  const active = s?.state === 'open',
    operator = desk?.own && active,
    editable = operator && !i?.confirmed
  useEffect(() => {
    request<{ id: string; name: string; code: string }[]>('branches')
      .then((rows) => {
        stores(rows)
        if (rows.length)
          choose((old) => (rows.some((x) => String(x.id) === old) ? old : String(rows[0].id)))
      })
      .catch((e) => warn(msg(e)))
  }, [])
  const sync = useCallback(async () => {
    if (!branch) return
    const current = ++epoch.current
    try {
      const view = await request<Desk>(
        'counter?branch_id=' +
          branch +
          '&terminal_id=' +
          terminal +
          '&receipt=' +
          encodeURIComponent(search),
      )
      if (epoch.current !== current) return
      update(view)
      warn((old) => (old.startsWith('Tài khoản không có quyền') ? '' : old))
      disconnect(false)
      login(true)
      if (!view.terminals.some((t) => t.id === terminal) && view.terminals.length) {
        select(view.terminals[0].id)
        sessionStorage.setItem('fm-till', String(view.terminals[0].id))
      }
    } catch (e) {
      if (epoch.current !== current) return
      if (e instanceof ApiHttpError && [401, 403].includes(e.status)) {
        update(undefined)
        pick(undefined)
        pair('')
        login(e.status !== 401)
        if (e.status === 403) warn('Tài khoản không có quyền bán tại chi nhánh này.')
      } else disconnect(true)
    }
  }, [branch, terminal, search])
  useEffect(() => {
    const initial = window.setTimeout(() => void sync(), 0)
    const timer = setInterval(() => {
      if (!pending.current) void sync()
    }, 4500)
    const lost = () => disconnect(true)
    window.addEventListener('offline', lost)
    window.addEventListener('online', sync)
    return () => {
      clearTimeout(initial)
      clearInterval(timer)
      window.removeEventListener('offline', lost)
      window.removeEventListener('online', sync)
    }
  }, [sync])
  async function act(action: string, body: Payload = {}) {
    if (pending.current || offline || !navigator.onLine) {
      if (!navigator.onLine) disconnect(true)
      return
    }
    if (action === 'close' && s) {
      const queue = readQueue(s.id)
      if (!queue || queue.length) {
        warn(
          queue
            ? 'Còn phiếu ngoại tuyến chưa đồng bộ.'
            : 'Không đọc được hàng chờ. Cần đối chiếu trước khi kết ca.',
        )
        return
      }
    }
    pending.current = true
    epoch.current++
    lock(true)
    warn('')
    tell('')
    try {
      const payload = {
        branch_id: branch,
        terminal_id: terminal,
        shift_id: s?.id,
        version: s?.version,
        key: crypto.randomUUID(),
        ...body,
      }
      const send = () => post<Result>('counter/' + action, payload)
      const result = await send().catch((error: unknown) => {
        if (error instanceof ApiHttpError || !navigator.onLine || !['scan', 'pay'].includes(action))
          throw error
        return send()
      })
      if (result.replayed && !result.receipt) tell('Thao tác đã được ghi nhận. Đã đồng bộ lại giỏ.')
      if (result.code) pair(result.code)
      if (result.id) {
        select(result.id)
        sessionStorage.setItem('fm-till', String(result.id))
      }
      if (result.receipt) {
        pick(result.receipt)
        find('')
        open('Biên nhận')
        tender('')
        tell('Đã thu tiền · Trả khách ' + money(result.receipt.change))
      }
      if (result.return) tell('Đã gửi phiếu ' + result.return)
      if (['close', 'open', 'reset'].includes(action)) {
        pair('')
        tender('')
        open(action === 'close' ? 'Sổ quỹ' : 'Bán hàng')
      }
      if (action === 'otp') tell('Khách xem mã trong thông báo tài khoản.')
      if (action === 'print' && body.status === 'requested') window.print()
      return true
    } catch (e) {
      warn(msg(e))
      if (!(e instanceof ApiHttpError)) disconnect(true)
    } finally {
      await sync()
      pending.current = false
      lock(false)
      if (action === 'scan') setTimeout(() => scanner.current?.focus(), 0)
    }
  }
  function switchDesk(id: number, newBranch = branch) {
    epoch.current++
    update(undefined)
    pick(undefined)
    find('')
    pair('')
    tell('')
    warn('')
    open('Bán hàng')
    tender('')
    choose(newBranch)
    select(id)
    sessionStorage.setItem('fm-branch', newBranch)
    sessionStorage.setItem('fm-till', String(id))
  }
  return (
    <main className="register">
      <header>
        <Logo />
        <select
          disabled={busy}
          aria-label="Chi nhánh"
          value={branch}
          onChange={(e) => switchDesk(0, e.target.value)}
        >
          {branches.map((x) => (
            <option key={x.id} value={x.id}>
              {x.code} · {x.name}
            </option>
          ))}
        </select>
        {auth && desk && (
          <select
            disabled={busy}
            aria-label="Máy POS"
            value={terminal}
            onChange={(e) => switchDesk(+e.target.value)}
          >
            {desk.terminals.map((t) => (
              <option key={t.id} value={t.id}>
                {t.code} · {t.name}
              </option>
            ))}
          </select>
        )}
        <button onClick={() => void sync()}>{offline ? 'Kết nối lại' : '↻ Đồng bộ'}</button>
        {auth && (
          <button
            disabled={busy}
            onClick={async () => {
              try {
                await post('auth/logout', {})
                location.reload()
              } catch (e) {
                warn(msg(e))
              }
            }}
          >
            Đăng xuất
          </button>
        )}
      </header>
      {offline && (
        <aside>
          Mất kết nối · Kiểm tra biên nhận trước khi thử lại. Chỉ dùng phiếu tiền mặt khi giỏ trống.
        </aside>
      )}
      {operator && s && b && (
        <OfflineCash
          key={s.id}
          branch={branch}
          terminal={terminal}
          shift={s.id}
          offline={offline}
          busy={busy}
          empty={!b.lines.length && !b.member}
          act={act}
        />
      )}
      {error && <aside role="alert">{error}</aside>}
      {info && <aside className="success">{info}</aside>}
      {!auth && (
        <form
          className="register-card login"
          onSubmit={async (e) => {
            const v = data(e)
            try {
              await post('auth/web/login', v)
              promptCode(false)
              warn('')
              await sync()
            } catch (e) {
              if (e instanceof ApiHttpError && e.fields?.otp) promptCode(true)
              warn(msg(e))
            }
          }}
        >
          <h1>Đăng nhập quầy</h1>
          {otp && (
            <>
              <input name="otp" required pattern="[0-9]{6}" placeholder="Mã nhân viên" />
              <button type="button" onClick={() => promptCode(false)}>
                Yêu cầu mã mới
              </button>
            </>
          )}
          <input name="identifier" placeholder="Email nhân viên" required />
          <input type="password" name="password" placeholder="Mật khẩu" required />
          <button className="go">Đăng nhập</button>
        </form>
      )}
      {auth && desk && (
        <fieldset disabled={busy || offline}>
          <nav>
            {['Bán hàng', 'Biên nhận', 'Sổ quỹ', 'Máy & ca'].map((x) => (
              <button
                key={x}
                className={tab === x ? 'selected' : ''}
                onClick={() => {
                  open(x)
                  warn('')
                  tell('')
                }}
              >
                {x}
              </button>
            ))}
            <small>
              {m?.code} {s && ' · Ca #' + s.id + ' · v' + s.version}
            </small>
          </nav>
          {desk.busy && <aside>Quầy đang có ca của nhân viên khác.</aside>}
          {(tab === 'Máy & ca' || !s || s.state === 'closed') && (
            <section className="register-card">
              {desk.manage && (
                <form onSubmit={(e) => void act('register', data(e))}>
                  <h2>Đăng ký máy</h2>
                  <input required name="code" placeholder="Mã máy" />
                  <input required name="name" placeholder="Tên quầy" />
                  <button>Đăng ký</button>
                </form>
              )}
              {m && desk.staff && !desk.busy && (!s || s.state === 'closed') && (
                <form onSubmit={(e) => void act('open', data(e))}>
                  <h2>Mở ca · {m.name}</h2>
                  <input required type="number" min="0" name="amount" placeholder="Tiền đầu ca" />
                  <button className="go">Mở ca</button>
                </form>
              )}
              {operator && (
                <div className="register-row">
                  <button onClick={() => act('pairing')}>Tạo mã ghép</button>
                  <a target="_blank" rel="noreferrer" href="/pos/display">
                    Mở màn hình khách ↗
                  </a>
                  <strong>{s.paired ? 'Đã ghép' : code && 'Mã ghép ' + code + ' · 2 phút'}</strong>
                </div>
              )}
              {desk.history?.map((h) => (
                <p key={h.id}>
                  Ca #{h.id} · Đã đóng · {money(h.actual_closing_cash)} · {h.approval_note}
                  <b>Lệch {money(h.difference_amount)}</b>
                </p>
              ))}
            </section>
          )}
          {tab === 'Bán hàng' && active && b && (
            <div className="register-grid">
              <section className="register-card">
                <h2>Giỏ hàng #{b.cart}</h2>
                {editable && (
                  <form
                    onSubmit={async (e) => {
                      const f = e.currentTarget
                      const input = data(e)
                      if (!input.weight) delete input.weight
                      if (await act('scan', input)) f.reset()
                    }}
                  >
                    <input
                      autoFocus
                      ref={scanner}
                      required
                      name="barcode"
                      placeholder="Quét mã vạch hoặc nhập SKU"
                    />
                    <input
                      name="weight"
                      aria-label="Khối lượng (kg)"
                      placeholder="kg nếu cân"
                      type="number"
                      min="0.001"
                      max="999"
                      step="0.001"
                      style={{ maxWidth: 112 }}
                    />
                    <button className="go">Thêm món</button>
                  </form>
                )}
                <Lines
                  b={b}
                  qty={editable ? (id, qty) => void act('quantity', { id, qty }) : undefined}
                />
                {!i?.confirmed && (operator || desk.manage) && (
                  <button
                    onClick={() => {
                      if (!b.lines.length || window.confirm('Xóa giỏ hàng tại quầy?'))
                        void act('reset')
                    }}
                  >
                    Xóa giỏ
                  </button>
                )}
              </section>
              <section className="register-card">
                <h2>{b.member || 'Khách lẻ'}</h2>
                {editable && (
                  <>
                    <form
                      onSubmit={(e) => {
                        const f = e.currentTarget
                        void act('member', data(e))
                        f.reset()
                      }}
                    >
                      <input name="member" placeholder="Số điện thoại / mã thành viên" />
                      <button>Nhận diện</button>
                    </form>
                    {b.member && (
                      <>
                        <button onClick={() => act('member', { member: '' })}>Bỏ thành viên</button>
                        <form key={s.version} onSubmit={(e) => void act('discount', data(e))}>
                          <input
                            placeholder="Voucher"
                            name="coupon"
                            defaultValue={b.coupon || ''}
                          />
                          <input
                            type="number"
                            name="points"
                            min="0"
                            max={b.max_points || 0}
                            defaultValue={b.points || 0}
                            aria-label="Dùng điểm"
                          />
                          <button>Áp dụng</button>
                        </form>
                        <small>Dùng tối đa {b.max_points || 0} điểm</small>
                      </>
                    )}

                    {!!b.lines.length && desk.simulator && (
                      <div className="register-row">
                        <button onClick={() => act('intent', { method: 'qr' })}>
                          QR thử nghiệm
                        </button>
                        <button onClick={() => act('intent', { method: 'card' })}>
                          Thẻ thử nghiệm
                        </button>
                        {i && (
                          <button onClick={() => act('cancel-intent', { reference: i.reference })}>
                            Về tiền mặt
                          </button>
                        )}
                      </div>
                    )}
                  </>
                )}
                {operator && !!b.points && (
                  <button onClick={() => act('otp')}>Gửi mã dùng điểm</button>
                )}
                {i && <Payment i={i} />}
                {i?.confirmed &&
                  (desk.manage ? (
                    <button
                      onClick={() => {
                        if (window.confirm('Hủy xác nhận thử nghiệm ' + i.reference + '?'))
                          void act('void', { reference: i.reference })
                      }}
                    >
                      Hủy xác nhận mô phỏng
                    </button>
                  ) : (
                    <small>Giỏ đã khóa. Thu tiền hoặc nhờ quản lý hủy xác nhận mô phỏng.</small>
                  ))}
                {desk.manage && i && !i.confirmed && (
                  <button
                    onClick={() =>
                      act('confirm', {
                        reference: i.reference,
                        amount: i.amount,
                        currency: i.currency,
                      })
                    }
                  >
                    Xác nhận mô phỏng
                  </button>
                )}
                {operator && !!b.lines.length && (
                  <form
                    className="register-stack"
                    onSubmit={(e) =>
                      void act('pay', {
                        ...data(e),
                        amount: i ? b.total : Number(cash),
                        method: i?.method || 'cash',
                        expected_total: b.total,
                        cart_id: b.cart,
                      })
                    }
                  >
                    {!i && (
                      <>
                        <input
                          type="number"
                          min={b.total}
                          placeholder="Tiền khách đưa"
                          required
                          value={cash}
                          onChange={(e) => tender(e.target.value)}
                        />
                        <button type="button" onClick={() => tender(String(b.total))}>
                          Nhận vừa đủ
                        </button>
                        <p>
                          Tiền thừa <b>{money(Math.max(0, Number(cash) - b.total))}</b>
                        </p>
                      </>
                    )}
                    {!!b.points && (
                      <input name="otp" placeholder="Mã 6 số của khách" required maxLength={6} />
                    )}
                    <button className="go" disabled={!!i && !i.confirmed}>
                      Thu {money(b.total)}
                    </button>
                  </form>
                )}
              </section>
            </div>
          )}
          {tab === 'Biên nhận' && (
            <div className="register-grid">
              <section className="register-card">
                <h2>Tra cứu tại chi nhánh</h2>
                <form
                  onSubmit={(e) => {
                    const v = data(e)
                    find(String(v.number))
                    pick(undefined)
                  }}
                >
                  <input name="number" placeholder="Mã đơn" />
                  <button>Tìm</button>
                </form>
                {desk.receipts?.map((t) => (
                  <button key={t.number} onClick={() => pick(t)}>
                    {t.number} · {money(t.total)}
                  </button>
                ))}
                {desk.returns?.map((x) => (
                  <p key={x.id}>
                    {x.number} · {x.reason} · {money(x.amount)}
                    {desk.manage && active && (
                      <button onClick={() => act('refund', { id: x.id })}>Duyệt và hoàn</button>
                    )}
                  </p>
                ))}
              </section>
              {ticket && (
                <section className="register-card receipt">
                  <Logo />
                  <h2>{ticket.number}</h2>
                  <small>
                    {ticket.branch} · {ticket.terminal} ·{' '}
                    {new Date(ticket.time).toLocaleString('vi-VN')}
                  </small>
                  <Lines b={ticket} />
                  <p>
                    {ticket.method} {ticket.reference} <b>{money(ticket.tendered)}</b>
                  </p>
                  <p>
                    Tiền thừa <b>{money(ticket.change)}</b>
                  </p>
                  {operator && (
                    <div className="no-print">
                      <button
                        className="go"
                        onClick={() => act('print', { number: ticket.number, status: 'requested' })}
                      >
                        In biên nhận
                      </button>
                      <button
                        onClick={() =>
                          act('print', {
                            number: ticket.number,
                            status: 'failed',
                            error: 'Lỗi máy in',
                          })
                        }
                      >
                        Ghi nhận lỗi in
                      </button>
                      <form
                        key={ticket.number}
                        onSubmit={(e) => {
                          const v = data(e)
                          void act('return', {
                            number: ticket.number,
                            reason: v.reason,
                            items: ticket.lines
                              .filter((l) => Number(v['qty' + l.item]) > 0)
                              .map((l) => ({
                                order_item_id: l.item,
                                quantity: Number(v['qty' + l.item]),
                              })),
                          })
                        }}
                      >
                        <h2>Trả hàng</h2>
                        {ticket.lines.map((l) => (
                          <label key={l.id}>
                            {l.name}
                            <input
                              type="number"
                              name={'qty' + l.item}
                              defaultValue="0"
                              min="0"
                              step="0.001"
                              max={l.qty}
                            />
                          </label>
                        ))}
                        <input required name="reason" placeholder="Lý do trả" />
                        <button>Gửi phiếu trả</button>
                      </form>
                    </div>
                  )}
                </section>
              )}
            </div>
          )}
          {tab === 'Sổ quỹ' && s && (
            <div className="register-grid">
              <section className="register-card">
                <h2>Quỹ tiền mặt</h2>
                <p>
                  Đầu ca <b>{money(s.opening)}</b>
                </p>
                {desk.moves?.map((x, k) => (
                  <p key={k}>
                    {
                      (
                        {
                          cash_in: 'Thu',
                          cash_out: 'Chi',
                          cod: 'Nộp COD',
                          sale: 'Bán hàng',
                          refund: 'Hoàn tiền',
                        } as Record<string, string>
                      )[x.type]
                    }{' '}
                    · {x.reason}
                    <b>{money(x.amount_signed)}</b>
                  </p>
                ))}
                <div className="register-total">
                  Kỳ vọng <strong>{money(s.expected)}</strong>
                </div>
                {operator && (
                  <>
                    <form
                      onSubmit={(e) => {
                        const f = e.currentTarget
                        void act('movement', data(e))
                        f.reset()
                      }}
                    >
                      <select name="type">
                        <option value="cash_in">Thu thêm</option>
                        <option value="cash_out">Rút quỹ</option>
                      </select>
                      <input name="amount" required min="1" type="number" placeholder="Số tiền" />
                      <input name="reason" placeholder="Nội dung thu chi" required />
                      <button>Ghi sổ</button>
                    </form>
                    {desk.cod?.map((c) => (
                      <button key={c.id} onClick={() => act('cod', { id: c.id })}>
                        Nhận COD #{c.id} · {money(c.received_amount)}
                      </button>
                    ))}
                  </>
                )}
              </section>
              <section className="register-card">
                <h2>
                  {active ? 'Kết ca' : s.state === 'closed' ? 'Đã đóng ca' : 'Chờ duyệt chênh lệch'}
                </h2>
                {active ? (
                  <form onSubmit={(e) => void act('close', data(e))}>
                    <input
                      name="amount"
                      required
                      min="0"
                      type="number"
                      placeholder="Tiền thực đếm"
                    />
                    <input name="reason" placeholder="Lý do chênh lệch" />
                    <button className="go">Đóng ca</button>
                  </form>
                ) : (
                  <>
                    <p>
                      Thực đếm <b>{money(s.counted)}</b>
                    </p>
                    <p>
                      Chênh lệch <b>{money(s.variance)}</b>
                    </p>
                    {s.reason}
                    {desk.manage && s.state === 'reconciling' && (
                      <form onSubmit={(e) => void act('approve', data(e))}>
                        <input name="reason" placeholder="Ghi chú kiểm tra" required />
                        <button>Duyệt chênh lệch</button>
                      </form>
                    )}
                  </>
                )}
              </section>
            </div>
          )}
        </fieldset>
      )}
    </main>
  )
}
