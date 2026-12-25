import { useState, useEffect, useRef, type FormEvent } from 'react'
import { request } from '../../data/storeData'
import './partners.css'

type Branch = { id: string; name: string; code: string }
type Access = {
  global_roles: string[]
  branch_grants: { branch_id: string; permissions: string[] }[]
}
type Entry = {
  id: number
  provider: string
  kind: string
  reference: string
  amount: number
  expected: number | null
  fee: number
  owner: string
  owner_id: number
  issue: string
  resolution: string
  batch_id: number
}
type Payment = {
  id: number
  provider: string
  amount: number
  reference: string
  status: string
  order_number: string
  payment_id: number
  order_status: string
  requested_by: number
}
type View = {
  actor: number
  manage: boolean
  reconcile: boolean
  sandbox: boolean
  channels: string[]
  enabled: string[]
  outstanding: {
    total: number
    page: number
    pages: number
    items: (Entry & { order_number: string; occurred_at: string })[]
  }
  issues: Entry[]
  entries: Entry[]
  payments: Payment[]
  refunds: Payment[]
  batches: { id: number; code: string; provider: string; net: number }[]
  health: {
    late: string[]
    proofs: number
    missing: number
    failed: number
    queue: number
    cache: boolean
    checked_at: string
  }
}
const names: Record<string, string> = {
  momo: 'MoMo',
  zalopay: 'ZaloPay',
  bank_sandbox: 'Ngân hàng',
  card_sandbox: 'Thẻ',
  missing: 'Chưa khớp mã',
  over: 'Thu dư',
  short: 'Thiếu tiền',
  refund_required: 'Tiền về sau hủy',
  mismatch: 'Sai số tiền',
  payment: 'Thu',
  refund: 'Hoàn',
  event: 'Sự kiện',
  pending: 'Chờ xử lý',
  succeeded: 'Thành công',
  expired: 'Hết hạn',
}
const money = (n: number | null) => (n === null ? '—' : Number(n).toLocaleString('vi-VN') + ' ₫')
export default function Partners() {
  const [branches, set] = useState<Branch[]>([]),
    [id, choose] = useState(''),
    [error, fail] = useState('')
  useEffect(() => {
    let active = true
    Promise.all([request<Branch[]>('branches'), request<Access>('me')])
      .then(([all, u]) => {
        if (!active) return
        const allowed = all.filter(
          (b) =>
            u.global_roles.includes('chain_admin') ||
            u.branch_grants.some(
              (g) =>
                String(g.branch_id) === String(b.id) &&
                g.permissions.includes('admin.payments.events'),
            ),
        )
        set(allowed)
        choose(allowed[0]?.id ?? '')
        if (!allowed.length) fail('Bạn chưa có quyền xem đối soát.')
      })
      .catch(() => fail('Vui lòng đăng nhập lại.'))
    return () => {
      active = false
    }
  }, [])
  return (
    <main className="partners">
      <header>
        <div>
          <a href="/admin">← Quản trị</a>
          <h1>Đối soát & vận hành</h1>
        </div>
        <select aria-label="Chi nhánh" value={id} onChange={(e) => choose(e.target.value)}>
          {branches.map((b) => (
            <option key={b.id} value={b.id}>
              {b.code} · {b.name}
            </option>
          ))}
        </select>
      </header>
      {error && (
        <p role="alert">
          {error} <a href="/tai-khoan">Tài khoản</a>
        </p>
      )}
      {id && <Desk key={id} id={id} />}
    </main>
  )
}

function Desk({ id }: { id: string }) {
  const [view, set] = useState<View>(),
    [busy, lock] = useState(false),
    [error, fail] = useState(''),
    [readError, setReadError] = useState(''),
    [notice, notify] = useState('')
  const [page, go] = useState(1)
  const sequence = useRef(0)
  const url = 'partners?branch_id=' + id + '&page=' + page

  useEffect(() => {
    if (busy) return
    let active = true
    async function load() {
      const serial = ++sequence.current
      try {
        const next = await request<View>(url)
        if (!active || serial !== sequence.current) return
        set(next)
        if (next.outstanding.page !== page) go(next.outstanding.page)
        setReadError('')
      } catch {
        if (!active || serial !== sequence.current) return
        set(undefined)
        setReadError('Không tải được dữ liệu. Kiểm tra quyền và thử lại.')
      }
    }
    void load()
    const timer = setInterval(load, 30000)
    return () => {
      active = false
      clearInterval(timer)
    }
  }, [url, busy, page])
  async function act(path: string, fields: Record<string, unknown>, form?: HTMLFormElement) {
    if (busy) return
    sequence.current++
    lock(true)
    fail('')
    notify('')
    try {
      await request('partners/' + path, { method: 'POST', body: { ...fields, branch_id: id } })
      form?.reset()
      notify('Đã lưu thay đổi.')
    } catch (e) {
      fail(e instanceof Error ? e.message : 'Không thể ghi nhận.')
    } finally {
      lock(false)
    }
  }
  function submit(e: FormEvent<HTMLFormElement>) {
    e.preventDefault()
    const f = new FormData(e.currentTarget)
    const lines = String(f.get('lines'))
      .trim()
      .split(/\r?\n/)
      .map((row) => {
        const [kind, reference, amount, fee, ...rest] = row.split(',').map((x) => x.trim())
        if (
          rest.length ||
          !['payment', 'refund'].includes(kind) ||
          !reference ||
          !/^\d+$/.test(amount ?? '') ||
          !/^\d+$/.test(fee ?? '')
        )
          return null
        return { kind, reference, amount: Number(amount), fee: Number(fee) }
      })
    if (lines.includes(null)) {
      fail('Mỗi dòng cần loại, mã, số tiền và phí nguyên VND.')
      return
    }
    void act(
      'batches',
      { provider: f.get('provider'), code: f.get('code'), lines },
      e.currentTarget,
    )
  }
  if (!view) return <p role="status">{readError || 'Đang tải…'}</p>
  const h = view.health
  return (
    <>
      <p>
        {view.sandbox
          ? 'Mô phỏng cục bộ · Không chuyển tiền thật'
          : 'Kênh đối tác chưa được kết nối'}{' '}
        · Cập nhật {new Date(h.checked_at).toLocaleTimeString('vi-VN')} ·{' '}
        {h.cache ? 'Cache 15 giây' : 'Đọc trực tiếp'}
      </p>
      <div className="metrics">
        {[
          ['Sai lệch mở', view.issues.length],
          ['Đơn chậm ≥ 15 phút', h.late.length],
          ['Sự kiện chờ gửi', h.queue],
          ['Gửi thất bại sau 5 lần', h.failed],
          ['Thiếu bằng chứng', h.missing + ' / ' + h.proofs],
        ].map(([label, n]) => (
          <article key={label}>
            {label}
            <strong>{n}</strong>
          </article>
        ))}
      </div>
      {h.late.length > 0 && <p role="alert">Cần kiểm tra đơn {h.late.join(', ')}</p>}
      {error && <p role="alert">{error}</p>}
      {notice && <p role="status">{notice}</p>}
      {view.outstanding.total > 0 && (
        <section>
          <h2>Chưa có trong lô đối soát ({view.outstanding.total})</h2>
          <p>Các khoản thu và hoàn thành công đang chờ sao kê, từ cũ đến mới.</p>
          <table>
            <thead>
              <tr>
                {['Đơn', 'Thời điểm', 'Kênh', 'Loại', 'Tham chiếu', 'Số tiền'].map((label) => (
                  <th key={label}>{label}</th>
                ))}
              </tr>
            </thead>
            <tbody>
              {view.outstanding.items.map((item) => (
                <tr key={item.kind + item.id}>
                  <td>{item.order_number}</td>
                  <td>{item.occurred_at}</td>
                  <td>{names[item.provider]}</td>
                  <td>{names[item.kind]}</td>
                  <td>{item.reference}</td>
                  <td>{money(item.amount)}</td>
                </tr>
              ))}
            </tbody>
          </table>
          {view.outstanding.pages > 1 && (
            <nav aria-label="Giao dịch chưa đối soát">
              <button disabled={busy || page <= 1} onClick={() => go(page - 1)}>
                Trước
              </button>{' '}
              Trang {view.outstanding.page} / {view.outstanding.pages}{' '}
              <button
                disabled={busy || page >= view.outstanding.pages}
                onClick={() => go(page + 1)}
              >
                Tiếp
              </button>
            </nav>
          )}
        </section>
      )}
      <section>
        <h2>Kênh nhận đơn mới</h2>
        <div className="metrics">
          {view.channels.map((provider) => {
            const on = view.enabled.includes(provider)
            return (
              <button
                key={provider}
                aria-pressed={on}
                disabled={!view.manage || busy || !view.sandbox}
                onClick={() => act('channels', { provider, enabled: !on })}
              >
                {names[provider]} · {on ? 'Đang bật' : 'Đang tắt'}
              </button>
            )
          })}
        </div>
      </section>
      <section>
        <h2>Sai lệch cần xử lý</h2>
        {!view.issues.length && 'Không có sai lệch mở.'}
        {view.issues.map((i) => (
          <article key={i.id}>
            <b>
              {names[i.issue]} · {names[i.provider]} · {i.reference}
            </b>
            <p>
              {names[i.kind]} {money(i.amount)} / dự kiến {money(i.expected)} · Phụ trách {i.owner}
            </p>
            {view.reconcile &&
              (view.actor === i.owner_id ? (
                <form
                  onSubmit={(e) => {
                    e.preventDefault()
                    void act('issues/' + i.id, {
                      resolution: new FormData(e.currentTarget).get('note'),
                    })
                  }}
                >
                  <input
                    name="note"
                    required
                    minLength={3}
                    maxLength={255}
                    placeholder="Kết quả xử lý"
                  />
                  <button disabled={busy}>Đóng sai lệch</button>
                </form>
              ) : (
                view.manage && (
                  <button disabled={busy} onClick={() => act('issues/' + i.id, {})}>
                    Nhận xử lý
                  </button>
                )
              ))}
          </article>
        ))}
      </section>
      {view.reconcile && view.sandbox && (
        <section>
          <h2>Nhập lô đối soát</h2>
          <p>
            Mỗi dòng gồm payment hoặc refund, mã tham chiếu, số tiền, phí (VND). Tối đa 200 dòng.
            Dùng lại mã lô khi gửi lại cùng dữ liệu.
          </p>
          <form onSubmit={submit}>
            <select aria-label="Đối tác" name="provider">
              {view.channels.map((k) => (
                <option value={k} key={k}>
                  {names[k]}
                </option>
              ))}
            </select>
            <input name="code" required maxLength={60} placeholder="Mã lô" />
            <textarea
              required
              name="lines"
              aria-label="Giao dịch"
              placeholder="payment,GD001,50000,500"
              rows={3}
            />
            <button disabled={busy}>Đối chiếu lô</button>
          </form>
        </section>
      )}
      <section>
        <h2>Lô gần đây · sau phí</h2>
        {view.batches.length
          ? view.batches.map((b) => (
              <p key={b.id}>
                #{b.id} · {b.code} · {names[b.provider]} · <b>{money(b.net)}</b>
              </p>
            ))
          : 'Chưa nhập lô.'}
      </section>
      {(
        [
          ['Giao dịch', view.payments],
          ['Hoàn tiền', view.refunds],
        ] as const
      ).map(([title, rows]) => (
        <section key={title}>
          <h2>{title}</h2>
          {rows.length ? (
            <table>
              <thead>
                <tr>
                  <th>Mã</th>
                  <th>Đơn / giao dịch</th>
                  <th>Kênh</th>
                  <th>Tham chiếu</th>
                  <th>Số tiền</th>
                  <th>Trạng thái</th>
                </tr>
              </thead>
              <tbody>
                {rows.map((p) => (
                  <tr key={p.id}>
                    <td>#{p.id}</td>
                    <td>{p.order_number ?? '#' + p.payment_id}</td>
                    <td>{names[p.provider]}</td>
                    <td>{p.reference || '—'}</td>
                    <td>{money(p.amount)}</td>
                    <td>{names[p.status] ?? p.status}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          ) : (
            'Chưa có giao dịch.'
          )}
        </section>
      ))}
      <section>
        <h2>Chi tiết đối chiếu gần đây</h2>
        <table>
          <thead>
            <tr>
              {['Lô', 'Kênh', 'Loại', 'Tham chiếu', 'Số tiền', 'Phí', 'Kết quả', 'Phụ trách'].map(
                (x) => (
                  <th key={x}>{x}</th>
                ),
              )}
            </tr>
          </thead>
          <tbody>
            {view.entries.map((i) => (
              <tr key={i.id}>
                <td>{i.batch_id ?? '—'}</td>
                <td>{names[i.provider]}</td>
                <td>{names[i.kind]}</td>
                <td>{i.reference}</td>
                <td>{money(i.amount)}</td>
                <td>{money(i.fee)}</td>
                <td>{i.resolution || names[i.issue] || 'Khớp'}</td>
                <td>{i.owner}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </section>
    </>
  )
}
