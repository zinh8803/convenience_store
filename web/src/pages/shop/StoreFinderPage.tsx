import {
  Clock,
  LocateFixed,
  MapPin,
  Phone,
} from 'lucide-react'
import { useMemo, useState } from 'react'
import { filterBranchesByLocation } from '../../services/storeGateway'
import { useStore } from '../../state/storeContext'
import { formatVnd } from '../../utils/format'

export function StoreFinderPage() {
  const { db, selectedBranch, requestSelectBranch, pushToast } = useStore()
  const [query, setQuery] = useState('')
  const [coords, setCoords] = useState<{ lat: number; lng: number } | null>(null)
  const [activeLocLabel, setActiveLocLabel] = useState<string>('Chưa định vị')

  const branches = useMemo(() => {
    return filterBranchesByLocation(db.branches, query, coords)
  }, [coords, db.branches, query])

  const handleBrowserGeolocation = () => {
    if (!navigator.geolocation) {
      pushToast('warning', 'Trình duyệt không hỗ trợ định vị GPS')
      return
    }
    navigator.geolocation.getCurrentPosition(
      (pos) => {
        setCoords({ lat: pos.coords.latitude, lng: pos.coords.longitude })
        setActiveLocLabel(
          `Vị trí của bạn (${pos.coords.latitude.toFixed(4)}, ${pos.coords.longitude.toFixed(4)})`,
        )
        pushToast('success', 'Đã cập nhật khoảng cách từ vị trí hiện tại')
      },
      () => {
        pushToast(
          'info',
          'Chưa cấp quyền truy cập vị trí',
          'Bạn có thể tìm theo tên đường.',
        )
      },
    )
  }

  return (
    <div className="page-shell">
      <div className="section-head">
        <div>
          <h1 className="section-title">Hệ thống cửa hàng & Vùng giao</h1>
          <p className="section-sub">
            Tra cứu cửa hàng gần bạn, khung giờ mở cửa và điều kiện phí giao tại từng chi nhánh
          </p>
        </div>
        <span className="badge badge-slate">Điểm tính khoảng cách: {activeLocLabel}</span>
      </div>

      <div className="card card-pad" style={{ marginBottom: 20 }}>
        <div className="store-search-row">
          <input
            className="input"
            placeholder="Tìm theo tên đường, quận hoặc mã cửa hàng (ví dụ: Nguyễn Huệ, Quận 3, Thảo Điền)..."
            value={query}
            onChange={(e) => setQuery(e.target.value)}
          />
          <button
            type="button"
            className="btn btn-outline"
            onClick={handleBrowserGeolocation}
          >
            <LocateFixed size={15} />
            <span>Định vị của tôi</span>
          </button>
        </div>
      </div>

      {!branches.length && <p>Không tìm thấy cửa hàng đang hoạt động.</p>}
      <div className="grid-2">
        {branches.map((branch) => {
          const isCurrent = branch.id === selectedBranch.id
          return (
            <article
              key={branch.id}
              className="card card-pad"
              style={{
                borderColor: isCurrent ? 'var(--brand)' : 'var(--border)',
                display: 'flex',
                flexDirection: 'column',
                gap: 12,
                height: '100%',
              }}
            >
              <div style={{ display: 'flex', justifyContent: 'space-between', gap: 8, flexWrap: 'wrap' }}>
                <div style={{ display: 'flex', gap: 6, flexWrap: 'wrap' }}>
                  <span className="badge badge-slate">{branch.code}</span>
                  {branch.online_enabled ? (
                    <span className="badge badge-emerald">
                      {branch.is_24h ? 'Mở cửa 24/7' : 'Đang nhận đơn'}
                    </span>
                  ) : (
                    <span className="badge badge-amber">Tạm ngưng đơn online</span>
                  )}
                </div>
                {branch.distance_km != null && (
                  <span className="badge badge-slate tabular">Cách {branch.distance_km} km</span>
                )}
              </div>

              <h2 style={{ margin: 0, fontSize: '1.08rem', color: 'var(--ink-900)' }}>
                {branch.name}
              </h2>

              <div style={{ fontSize: '0.84rem', color: 'var(--ink-600)', display: 'flex', flexDirection: 'column', gap: 5 }}>
                <div style={{ display: 'flex', alignItems: 'flex-start', gap: 7 }}>
                  <MapPin size={14} style={{ marginTop: 3, flexShrink: 0 }} />
                  <span>{branch.address}</span>
                </div>
                <div style={{ display: 'flex', alignItems: 'center', gap: 14, flexWrap: 'wrap' }}>
                  <span style={{ display: 'inline-flex', alignItems: 'center', gap: 5 }}>
                    <Phone size={13} />
                    {branch.phone}
                  </span>
                  <span style={{ display: 'inline-flex', alignItems: 'center', gap: 5 }}>
                    <Clock size={13} />
                    {branch.is_24h
                      ? 'Phục vụ 24/7'
                      : branch.business_hours.map(h => h.opens_at + ' – ' + h.closes_at).join(', ') || 'Chưa có lịch mở cửa'}
                  </span>
                </div>
              </div>

              <p>Phí giao {formatVnd(branch.fee_vnd)}</p>
              <div style={{ marginTop: 'auto', paddingTop: 4 }}>
                <button
                  type="button"
                  className={`btn btn-sm ${isCurrent ? 'btn-outline' : 'btn-primary'}`}
                  onClick={() => requestSelectBranch(branch.id)}
                >
                  {isCurrent ? 'Đang là cửa hàng hiện tại' : 'Chọn mua tại cửa hàng này'}
                </button>
              </div>
            </article>
          )
        })}
      </div>
    </div>
  )
}
