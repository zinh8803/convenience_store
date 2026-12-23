import { useState } from 'react'
import { list, message } from '../../data/storeData'
import { formatVnd, formatDateTimeVn } from '../../utils/format'

type Price = { id: string; price: number; starts_at: string; ends_at?: string }
export function PriceHistory({ path }: { path: string }) {
  const [rows, setRows] = useState<Price[]>()
  const [error, setError] = useState('')
  return (
    <details
      onToggle={(e) => {
        if (e.currentTarget.open)
          void list<Price>(path)
            .then(setRows)
            .catch((e) => setError(message(e)))
      }}
    >
      <summary>Lịch sử giá</summary>
      {error ||
        (!rows
          ? 'Đang tải…'
          : rows.length === 0
            ? 'Đang dùng giá mặc định'
            : rows.map((r) => (
                <p key={r.id}>
                  {formatVnd(r.price)} · {formatDateTimeVn(r.starts_at)} →{' '}
                  {r.ends_at ? formatDateTimeVn(r.ends_at) : 'Không thời hạn'}
                </p>
              )))}
    </details>
  )
}
export function ShipperSelect({ branch }: { branch: string }) {
  const [staff, setStaff] = useState<{ id: string; name: string }[]>()
  const [error, setError] = useState('')
  return (
    <select
      required
      className="input"
      name="branch_user_id"
      aria-label="Nhân viên giao hàng"
      onFocus={() => {
        if (!staff)
          void list<{ id: string; name: string }>('admin/deliveries/staff?branch_id=' + branch)
            .then(setStaff)
            .catch((e) => setError(message(e)))
      }}
    >
      <option value="">
        {staff?.length === 0
          ? 'Không có nhân viên đang làm việc'
          : error || 'Chọn nhân viên giao hàng'}
      </option>
      {staff?.map((s) => (
        <option key={s.id} value={s.id}>
          {s.name} · #{s.id}
        </option>
      ))}
    </select>
  )
}
