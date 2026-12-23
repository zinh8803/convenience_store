import { useEffect, useState } from 'react'
import { ArrowRight, ArrowRightLeft, ChevronDown, Plus, Search, Trash2, X } from 'lucide-react'
import { list, message } from '../../data/storeData'
import { useStore } from '../../state/storeContext'
import { canAct } from './access'
import './Transfers.css'

const path = 'admin/inventory/transfers'
const states = {
  draft: 'Chờ xuất',
  dispatched: 'Đang chuyển',
  partial: 'Nhận một phần',
  shortage: 'Chờ xử lý thiếu',
  received: 'Đã nhận',
  returned: 'Đã trả phần thiếu',
  lost: 'Đã chốt thiếu',
  reconciled: 'Đã đối chiếu',
  cancelled: 'Đã hủy',
}
type Stage = keyof typeof states
type Location = {
  id: string
  name: string
  branch_id: string
  branch: { name: string; code: string }
}
type Variant = { name: string; sku: string; unit: { name: string; allows_fraction: boolean } }
type Lot = { lot_code: string; expires_at?: string; status: string }
type Transfer = {
  id: string
  code: string
  status: Stage
  from_location: Location
  to_location: Location
  created_at: string
  dispatched_at?: string
  received_at?: string
  events: ReceiptEvent[]
  items: {
    id: string
    variant: Variant
    lot?: Lot
    requested_qty: string
    dispatched_qty: string
    returned_qty: string
    lost_qty: string
    received_qty: string
  }[]
}
type Balance = {
  id: string
  stock_location_id: string
  variant_id: string
  available_qty: string
  variant: Variant & {
    status: string
    track_lot: boolean
    track_expiry: boolean
    unit: { name: string; allows_fraction: boolean }
  }
  lot_balances: { lot_id: string; lot: Lot; on_hand_qty: string; reserved_qty: string }[]
}
const branch = (l: Location) => l.branch.name.replace(/^FreshMart /, '')
const place = (l: Location) => branch(l) + ' · ' + l.name
const date = (s: string) =>
  new Date(s).toLocaleString('vi-VN', { dateStyle: 'short', timeStyle: 'short' })
const qty = (v: string | number) => Number(v).toLocaleString('vi-VN')
const permission = 'admin.inventory.transfers.'

function CreateTransfer({ close }: { close: () => void }) {
  const { mutate, busy } = useStore()
  const [data, setData] = useState<{ locations: Location[]; balances: Balance[] }>()
  const [error, setError] = useState('')
  const [from, setFrom] = useState('')
  const [to, setTo] = useState('')
  const [lines, setLines] = useState([{ key: '', quantity: '1' }])
  useEffect(() => {
    let active = true
    Promise.all([list<Location>(path + '/locations'), list<Balance>('admin/inventory/balances')])
      .then(([locations, balances]) => {
        if (active) setData({ locations, balances })
      })
      .catch((e) => {
        if (active) setError(message(e))
      })
    return () => {
      active = false
    }
  }, [])
  const locations = data?.locations ?? []
  const source = locations.find((l) => String(l.id) === from)
  const targets = locations.filter(
    (l) => source && String(l.branch_id) !== String(source.branch_id),
  )
  const options = (data?.balances ?? [])
    .filter(
      (b) =>
        String(b.stock_location_id) === from &&
        b.variant.status === 'active' &&
        Number(b.available_qty) > 0,
    )
    .flatMap((b) => {
      const base = {
        variant_id: b.variant_id,
        label: b.variant.sku + ' · ' + b.variant.name,
        unit: b.variant.unit,
      }
      if (!b.variant.track_lot && !b.variant.track_expiry)
        return [
          {
            ...base,
            key: String(b.id),
            lot_id: null as string | null,
            available: Number(b.available_qty),
          },
        ]
      return b.lot_balances
        .filter(
          (l) =>
            l.lot.status === 'active' &&
            (!l.lot.expires_at || new Date(l.lot.expires_at) > new Date()),
        )
        .map((l) => ({
          ...base,
          key: b.id + '-' + l.lot_id,
          lot_id: l.lot_id,
          label: base.label + ' · Lô ' + l.lot.lot_code,
          available: Math.min(
            Number(b.available_qty),
            Number((Number(l.on_hand_qty) - Number(l.reserved_qty)).toFixed(3)),
          ),
        }))
        .filter((o) => o.available > 0)
    })
  const items = lines.map((l) => ({
    option: options.find((o) => o.key === l.key),
    quantity: l.quantity,
  }))
  return (
    <section className="ops-panel tr-form">
      <div className="ops-between">
        <h2>Lập phiếu điều chuyển</h2>
        <button type="button" className="btn btn-ghost" aria-label="Đóng biểu mẫu" onClick={close}>
          <X size={18} />
        </button>
      </div>
      {error ? (
        <p role="alert">{error}</p>
      ) : !data ? (
        <p>Đang tải kho và tồn khả dụng…</p>
      ) : (
        <form
          onSubmit={async (e) => {
            e.preventDefault()
            if (!from || !to || items.some((l) => !l.option)) return
            const ok = await mutate(
              path,
              {
                method: 'POST',
                body: {
                  from_location_id: from,
                  to_location_id: to,
                  items: items.map(({ option, quantity }) => ({
                    variant_id: option?.variant_id,
                    lot_id: option?.lot_id,
                    requested_qty: quantity,
                  })),
                },
              },
              'Đã lập phiếu chờ xuất',
            )
            if (ok) close()
          }}
        >
          <div className="tr-pair">
            <label>
              Kho gửi
              <select
                className="input"
                required
                value={from}
                onChange={(e) => {
                  setFrom(e.target.value)
                  setTo('')
                  setLines([{ key: '', quantity: '1' }])
                }}
              >
                <option value="">Chọn kho gửi</option>
                {locations.map((l) => (
                  <option key={l.id} value={l.id}>
                    {place(l)}
                  </option>
                ))}
              </select>
            </label>
            <label>
              Kho nhận
              <select
                className="input"
                required
                disabled={!from}
                value={to}
                onChange={(e) => setTo(e.target.value)}
              >
                <option value="">Chọn kho nhận</option>
                {targets.map((l) => (
                  <option key={l.id} value={l.id}>
                    {place(l)}
                  </option>
                ))}
              </select>
            </label>
          </div>
          {from && !options.length ? (
            <p>Kho này chưa có hàng khả dụng.</p>
          ) : (
            from &&
            lines.map((line, i) => {
              const selected = items[i].option
              return (
                <div className="tr-line" key={i}>
                  <label>
                    Sản phẩm và lô
                    <select
                      className="input"
                      required
                      value={line.key}
                      onChange={(e) =>
                        setLines(
                          lines.map((l, j) =>
                            j === i ? { key: e.target.value, quantity: '' } : l,
                          ),
                        )
                      }
                    >
                      <option value="">Chọn SKU</option>
                      {options.map((o) => (
                        <option
                          key={o.key}
                          value={o.key}
                          disabled={lines.some((l, j) => i !== j && l.key === o.key)}
                        >
                          {o.label} · Còn {qty(o.available)} {o.unit.name}
                        </option>
                      ))}
                    </select>
                  </label>
                  <label>
                    Số lượng
                    <input
                      className="input"
                      required
                      type="number"
                      disabled={!selected}
                      value={line.quantity}
                      min={selected?.unit.allows_fraction ? 0.001 : 1}
                      step={selected?.unit.allows_fraction ? 0.001 : 1}
                      max={selected?.available}
                      onChange={(e) =>
                        setLines(
                          lines.map((l, j) => (j === i ? { ...l, quantity: e.target.value } : l)),
                        )
                      }
                    />
                  </label>
                  <button
                    type="button"
                    className="btn btn-ghost"
                    aria-label="Xóa dòng"
                    disabled={lines.length === 1}
                    onClick={() => setLines(lines.filter((_, j) => i !== j))}
                  >
                    <Trash2 size={16} />
                  </button>
                </div>
              )
            })
          )}
          {options.length > lines.length && (
            <button
              type="button"
              className="btn btn-outline"
              onClick={() => setLines([...lines, { key: '', quantity: '1' }])}
            >
              <Plus size={15} />
              Thêm dòng
            </button>
          )}
          <div className="ops-between">
            <small>Hàng chỉ trừ khỏi kho gửi khi xác nhận xuất.</small>
            <button className="btn btn-primary" disabled={busy || !to || !options.length}>
              Lưu phiếu
            </button>
          </div>
        </form>
      )}
    </section>
  )
}

const events = {
  split: 'Chia theo SKU và lô',
  receive: 'Nhận hàng',
  shortage: 'Báo thiếu',
  resume: 'Cho nhận tiếp',
  loss: 'Xác nhận thất thoát',
  return: 'Hàng đã về kho gửi',
}
type ReceiptEvent = {
  id: string
  kind: keyof typeof events
  actor_id: string
  actor: { name: string }
  created_at: string
  note?: string
  inventory_document_id?: string
  details: {
    item_id: string
    qty: number
    remaining: number
    returned_qty?: number
    lost_qty?: number
  }[]
}
type Line = Transfer['items'][number]
const remaining = (item: Line) =>
  Number(
    (
      Number(item.dispatched_qty) -
      Number(item.received_qty) -
      Number(item.returned_qty) -
      Number(item.lost_qty)
    ).toFixed(3),
  )
const decisions = {
  split:
    'Chia đủ số thiếu của từng dòng. Chỉ hàng đã kiểm đếm trả về mới được cộng lại kho gửi. Phần thất thoát sẽ chốt ngay.',
  resume: 'Mở lại để nhận phần còn thiếu. Chưa thay đổi tồn kho.',
  return: 'Chỉ xác nhận khi đã kiểm đếm hàng trả về. Cộng phần thiếu vào kho gửi.',
  loss: 'Chốt phần thiếu là thất thoát. Không cộng vào kho nào và không trừ thêm.',
}

const splitFields = { resume_qty: 'Nhận tiếp', returned_qty: 'Trả kho gửi', lost_qty: 'Thất thoát' }
type Part = keyof typeof splitFields
const parts = Object.keys(splitFields) as Part[]
type Allocation = Record<Part, string>
const empty: Allocation = { resume_qty: '', returned_qty: '', lost_qty: '' }
function allocationGap(line: Line, values: Allocation) {
  return (
    (Math.round(remaining(line) * 1000) -
      parts.reduce((sum, k) => sum + Math.round(Number(values[k]) * 1000), 0)) /
    1000
  )
}

function SplitLine({
  line,
  values,
  change,
}: {
  line: Line
  values: Allocation
  change: (next: Allocation) => void
}) {
  const gap = allocationGap(line, values)
  const unit = line.variant.unit
  return (
    <fieldset className="tr-split">
      <legend>
        {line.variant.sku} · {line.variant.name}
        {line.lot && ' · Lô ' + line.lot.lot_code}
      </legend>
      <div className="tr-split-info">
        <strong>
          Thiếu {qty(remaining(line))} {unit.name}
        </strong>
        <span role="status" className={gap ? 'unbalanced' : ''}>
          {gap === 0
            ? 'Đã phân bổ đủ'
            : (gap > 0 ? 'Còn thiếu ' : 'Dư ') + qty(Math.abs(gap)) + ' ' + unit.name}
        </span>
      </div>
      <div className="tr-parts">
        {parts.map((key) => (
          <label key={key}>
            {splitFields[key]}
            <input
              className="input"
              type="number"
              placeholder="0"
              value={values[key]}
              min="0"
              step={unit.allows_fraction ? 0.001 : 1}
              max={remaining(line)}
              onChange={(e) => change({ ...values, [key]: e.target.value })}
            />
          </label>
        ))}
      </div>
      <div className="tr-quick">
        <span>Phân bổ nhanh</span>
        {parts.map((k) => (
          <button
            type="button"
            key={k}
            onClick={() => change({ ...empty, [k]: String(remaining(line)) })}
          >
            {splitFields[k]} toàn bộ
          </button>
        ))}
      </div>
    </fieldset>
  )
}

function Receipt({ row }: { row: Transfer }) {
  const { currentUser, mutate, busy } = useStore()
  const [values, setValues] = useState<Record<string, string>>({})
  const [flagged, setReport] = useState(false)
  const [decision, setDecision] = useState<keyof typeof decisions>('split')
  const [allocations, setAllocations] = useState<Record<string, Allocation>>({})
  const [note, setNote] = useState('')
  const pending = row.items.filter((i) => remaining(i) > 0)
  const split = decision === 'split'
  const valid = !split || pending.every((i) => allocationGap(i, allocations[i.id] ?? empty) === 0)
  const amount = (i: Line) => Number(values[i.id] || 0)
  const incomplete = pending.some((i) => amount(i) < remaining(i))
  const report = flagged && incomplete
  const canReceive =
    ['dispatched', 'partial'].includes(row.status) &&
    canAct(currentUser, permission + 'receive', row.to_location.branch_id)
  const canResolve =
    row.status === 'shortage' &&
    canAct(currentUser, permission + 'resolve', row.from_location.branch_id)
  const last = row.events.at(-1)
  const version = row.events.length
  const url = path + '/' + row.id
  return (
    <>
      {canReceive && (
        <form
          className="tr-receipt"
          onSubmit={(e) => {
            e.preventDefault()
            const items = pending.map((i) => ({ item_id: i.id, received_qty: values[i.id] || '0' }))
            if (
              confirm(
                (report
                  ? 'Nhập số thực nhận và báo thiếu'
                  : incomplete
                    ? 'Nhận một phần'
                    : 'Nhận đủ hàng') +
                  ' · ' +
                  row.code +
                  '?\n' +
                  pending
                    .map(
                      (i) =>
                        i.variant.sku +
                        (i.lot ? ' · ' + i.lot.lot_code : '') +
                        ' +' +
                        qty(amount(i)),
                    )
                    .join('\n'),
              )
            )
              void mutate(
                url + '/receive',
                {
                  method: 'POST',
                  body: { version, items, report_shortage: report, note: note.trim() || null },
                },
                report ? 'Đã chuyển báo thiếu về kho gửi' : 'Đã ghi nhận số hàng thực nhận',
              )
          }}
        >
          <div className="ops-between">
            <strong>Kiểm đếm tại kho nhận</strong>
            <button
              type="button"
              className="btn btn-outline"
              onClick={() => {
                setValues(Object.fromEntries(pending.map((i) => [i.id, String(remaining(i))])))
                setReport(false)
              }}
            >
              Điền đủ số còn lại
            </button>
          </div>
          {pending.map((i) => (
            <label className="tr-quantity" key={i.id}>
              <span>
                {i.variant.sku} · {i.variant.name}
                {i.lot && ' · ' + i.lot.lot_code}
                <small>
                  Còn {qty(remaining(i))} {i.variant.unit.name} · Sau đợt này còn{' '}
                  {qty(Math.max(0, remaining(i) - amount(i)))}
                </small>
              </span>
              <span>
                Nhận đợt này
                <input
                  className="input"
                  type="number"
                  aria-label={'Thực nhận ' + i.variant.sku + (i.lot ? ' ' + i.lot.lot_code : '')}
                  min="0"
                  max={remaining(i)}
                  step={i.variant.unit.allows_fraction ? 0.001 : 1}
                  placeholder="0"
                  value={values[i.id] ?? ''}
                  onChange={(e) => setValues({ ...values, [i.id]: e.target.value })}
                />
              </span>
            </label>
          ))}
          {incomplete && (
            <label>
              <input
                type="checkbox"
                checked={report}
                onChange={(e) => setReport(e.target.checked)}
              />{' '}
              Báo thiếu và tạm dừng nhận để kho gửi đối chiếu
            </label>
          )}
          <textarea
            className="input"
            aria-label="Ghi chú nhận hàng"
            placeholder={
              report && incomplete ? 'Lý do thiếu hàng (bắt buộc)' : 'Ghi chú nhận hàng (tùy chọn)'
            }
            required={report && incomplete}
            maxLength={500}
            value={note}
            onChange={(e) => setNote(e.target.value)}
          />
          <div className="tr-actions">
            <small>
              {incomplete
                ? 'Để trống dòng chưa nhận. Chỉ số lượng thực nhận được nhập kho.'
                : 'Đã điền đủ phần còn lại.'}
            </small>
            <button
              className="btn btn-primary"
              disabled={
                busy ||
                (!report && !pending.some((i) => amount(i) > 0)) ||
                (report && incomplete && !note.trim())
              }
            >
              {report && incomplete
                ? 'Gửi báo thiếu'
                : incomplete
                  ? 'Nhận một phần'
                  : 'Xác nhận nhận hàng'}
            </button>
          </div>
        </form>
      )}
      {row.status === 'shortage' && (
        <p className="tr-warning">Chờ kho gửi đối chiếu · {last?.note}</p>
      )}
      {canResolve &&
        (String(last?.actor_id) === String(currentUser?.user_id) ? (
          <p>Cần người khác xác nhận báo thiếu này.</p>
        ) : (
          <form
            className="tr-receipt"
            onSubmit={(e) => {
              e.preventDefault()
              if (!valid) return
              const items = split
                ? pending.map((line) => {
                    const values = allocations[line.id] ?? empty
                    return {
                      item_id: line.id,
                      resume_qty: values.resume_qty || '0',
                      returned_qty: values.returned_qty || '0',
                      lost_qty: values.lost_qty || '0',
                    }
                  })
                : undefined
              const summary = items
                ?.map(
                  (part, i) =>
                    pending[i].variant.sku +
                    (pending[i].lot ? ' · ' + pending[i].lot?.lot_code : '') +
                    ' — nhận tiếp ' +
                    qty(part.resume_qty) +
                    ', trả ' +
                    qty(part.returned_qty) +
                    ', mất ' +
                    qty(part.lost_qty),
                )
                .join('\n')
              if (
                confirm(
                  events[decision] +
                    ' · ' +
                    row.code +
                    '? ' +
                    (summary ? '\n' + summary : decisions[decision]),
                )
              )
                void mutate(
                  url + '/resolve',
                  { method: 'POST', body: { version, decision, items, note: note.trim() } },
                  'Đã xử lý báo thiếu',
                )
            }}
          >
            <label>
              Hướng xử lý
              <select
                className="input"
                value={decision}
                onChange={(e) => setDecision(e.target.value as keyof typeof decisions)}
              >
                {(Object.keys(decisions) as (keyof typeof decisions)[]).map((k) => (
                  <option key={k} value={k}>
                    {events[k]}
                  </option>
                ))}
              </select>
            </label>
            <small>{decisions[decision]}</small>
            {split &&
              pending.map((line) => (
                <SplitLine
                  key={line.id}
                  line={line}
                  values={allocations[line.id] ?? empty}
                  change={(next) => setAllocations((prev) => ({ ...prev, [line.id]: next }))}
                />
              ))}
            {split && (
              <strong>
                {pending.filter((i) => allocationGap(i, allocations[i.id] ?? empty) === 0).length}/
                {pending.length} dòng đã phân bổ đủ
              </strong>
            )}
            <textarea
              className="input"
              aria-label="Kết quả đối chiếu"
              required
              maxLength={500}
              value={note}
              onChange={(e) => setNote(e.target.value)}
              placeholder="Kết quả đối chiếu và căn cứ xử lý"
            />
            <button className="btn btn-primary" disabled={busy || !valid || !note.trim()}>
              Xác nhận xử lý
            </button>
          </form>
        ))}
      {!!version && (
        <details className="tr-log">
          <summary>Lịch sử nhận và đối chiếu ({version})</summary>
          {row.events.map((ev) => (
            <div key={ev.id}>
              <strong>{events[ev.kind]}</strong> · {ev.actor.name} · {date(ev.created_at)}{' '}
              {ev.inventory_document_id && ' · Chứng từ #' + ev.inventory_document_id}
              {ev.details.map((detail) => {
                const line = row.items.find((i) => String(i.id) === String(detail.item_id))
                return (
                  <small key={detail.item_id}>
                    {line?.variant.sku} {line?.lot?.lot_code}{' '}
                    {detail.returned_qty != null &&
                    ['split', 'resume', 'return', 'loss'].includes(ev.kind) ? (
                      <>
                        · Nhận tiếp {qty(detail.remaining)} · Trả {qty(detail.returned_qty)} · Mất{' '}
                        {qty(detail.lost_qty ?? 0)}
                      </>
                    ) : (
                      <>
                        · Nhận {qty(detail.qty)} · Chênh lệch {qty(detail.remaining)}
                      </>
                    )}
                  </small>
                )
              })}
              {ev.note && <p>{ev.note}</p>}
            </div>
          ))}
        </details>
      )}
    </>
  )
}

function Ticket({ row }: { row: Transfer }) {
  const { currentUser, mutate, busy } = useStore()
  const { from_location: from, to_location: to } = row
  const action = (key: 'dispatch' | 'cancel', label: string, text: string) => {
    if (!canAct(currentUser, permission + key, from.branch_id)) return null
    return (
      <button
        className={key === 'cancel' ? 'btn btn-ghost' : 'btn btn-primary'}
        disabled={busy}
        onClick={() => {
          if (confirm(label + ' · ' + row.code + '? ' + text))
            void mutate(
              path + '/' + row.id + '/' + key,
              { method: 'POST' },
              'Đã cập nhật ' + row.code,
            )
        }}
      >
        {label}
      </button>
    )
  }
  return (
    <details className="tr-ticket">
      <summary>
        <div>
          <strong>{row.code}</strong>
          <small>{date(row.created_at)}</small>
        </div>
        <div>
          <b>
            {branch(from)} <ArrowRight size={15} /> {branch(to)}
          </b>
          <small>
            {row.items.length} dòng · {row.items[0]?.variant.name}
            {row.items.length > 1 ? '…' : ''}
          </small>
        </div>
        <span className="tr-state" data-stage={row.status}>
          {states[row.status]}
        </span>
        <ChevronDown size={17} />
      </summary>
      <section>
        <p>
          {from.name} → {to.name}
        </p>
        {row.items.map((i) => (
          <div className="tr-item" key={i.id}>
            <span>
              {i.variant.sku} · {i.variant.name}
              {i.lot && ' · Lô ' + i.lot.lot_code}
            </span>
            <strong>
              {row.dispatched_at ? (
                <>
                  Nhận {qty(i.received_qty)} / {qty(i.dispatched_qty)} {i.variant.unit.name}
                  {Number(i.returned_qty) > 0 && <small>Đã trả {qty(i.returned_qty)}</small>}
                  {Number(i.lost_qty) > 0 && <small>Thất thoát {qty(i.lost_qty)}</small>}
                  {remaining(i) > 0 && <small>Còn thiếu {qty(remaining(i))}</small>}
                </>
              ) : (
                <>× {qty(i.requested_qty)}</>
              )}
            </strong>
          </div>
        ))}
        <div className="tr-actions">
          <small>
            {row.dispatched_at && 'Xuất ' + date(row.dispatched_at)}{' '}
            {row.received_at && ' · Nhận ' + date(row.received_at)}
          </small>
          {row.status === 'draft' && (
            <>
              {action('cancel', 'Hủy phiếu', 'Phiếu đã hủy không thể xuất.')}
              {action('dispatch', 'Xác nhận xuất', 'Trừ toàn bộ số lượng tại ' + from.name + '.')}
            </>
          )}
        </div>
        <Receipt row={row} />
      </section>
    </details>
  )
}

export default function Transfers() {
  const { currentUser } = useStore()
  const [rows, setRows] = useState<Transfer[]>()
  const [error, setError] = useState('')
  const [search, setSearch] = useState('')
  const [status, setStatus] = useState('')
  const [filter, setFilter] = useState('')
  const [creating, setCreating] = useState(false)
  useEffect(() => {
    let active = true
    list<Transfer>(path)
      .then((r) => {
        if (active) setRows(r)
      })
      .catch((e) => {
        if (active) setError(message(e))
      })
    return () => {
      active = false
    }
  }, [])
  if (error) return <p role="alert">{error}</p>
  if (!rows) return <p role="status">Đang tải phiếu điều chuyển…</p>
  const grants = currentUser?.branch_grants ?? []
  const canCreate =
    canAct(currentUser, permission + 'store') ||
    grants.filter((g) => g.permissions.includes(permission + 'store')).length > 1
  const branches = new Map(
    rows
      .flatMap((r) => [r.from_location, r.to_location])
      .map((l) => [String(l.branch_id), branch(l)]),
  )
  const matching = rows.filter(
    (r) =>
      (!filter || [r.from_location, r.to_location].some((l) => String(l.branch_id) === filter)) &&
      [
        r.code,
        place(r.from_location),
        place(r.to_location),
        ...r.items.map((i) => i.variant.sku + ' ' + i.variant.name + ' ' + (i.lot?.lot_code ?? '')),
      ]
        .join(' ')
        .toLowerCase()
        .includes(search.trim().toLowerCase()),
  )
  const visible = matching.filter((r) => !status || r.status === status)
  return (
    <div className="tr-board">
      <div className="ops-tools">
        <label>
          <Search size={17} />
          <input
            type="search"
            aria-label="Tìm phiếu"
            placeholder="Tìm mã phiếu, SKU, lô hàng…"
            value={search}
            onChange={(e) => setSearch(e.target.value)}
          />
        </label>
        <select
          aria-label="Chi nhánh liên quan"
          value={filter}
          onChange={(e) => setFilter(e.target.value)}
        >
          <option value="">Tất cả chi nhánh</option>
          {[...branches].map(([id, name]) => (
            <option key={id} value={id}>
              {name}
            </option>
          ))}
        </select>
        {canCreate && !creating && (
          <button className="btn btn-primary" onClick={() => setCreating(true)}>
            <Plus size={17} />
            Tạo phiếu
          </button>
        )}
      </div>
      {creating && <CreateTransfer close={() => setCreating(false)} />}
      <div className="tr-tabs">
        {Object.entries({ '': 'Tất cả', ...states }).map(([k, v]) => (
          <button key={k} aria-pressed={status === k} onClick={() => setStatus(k)}>
            {v} <b>{matching.filter((r) => !k || r.status === k).length}</b>
          </button>
        ))}
      </div>
      {visible.length ? (
        visible.map((row) => <Ticket key={row.id} row={row} />)
      ) : (
        <div className="ops-panel">
          <ArrowRightLeft size={18} /> Không có phiếu phù hợp.
        </div>
      )}
    </div>
  )
}
