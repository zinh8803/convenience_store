import {
  AlertTriangle,
  Calendar,
  CheckCircle2,
  Clock,
  LocateFixed,
  MapPin,
  Phone,
} from 'lucide-react'
import { useMemo, useState } from 'react'
import { filterBranchesByLocation } from '../../services/storeGateway'
import { useStore } from '../../state/storeContext'
import { formatVnd } from '../../utils/format'

const PRESET_LOCATIONS = [
  { label: 'Bitexco Quận 1', lat: 10.7717, lng: 106.7044 },
  { label: 'Hồ Con Rùa Quận 3', lat: 10.7827, lng: 106.6959 },
  { label: 'Landmark 81 Bình Thạnh', lat: 10.795, lng: 106.7218 },
  { label: 'Thảo Điền TP. Thủ Đức', lat: 10.8062, lng: 106.7319 },
]

export function StoreFinderPage() {
  const { db, selectedBranch, requestSelectBranch, pushToast } = useStore()
  const [query, setQuery] = useState('')
  const [coords, setCoords] = useState<{ lat: number; lng: number } | null>(null)
  const [activeLocLabel, setActiveLocLabel] = useState<string>('Trung tâm Quận 1')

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
          'Bạn có thể chọn khu vực mẫu bên dưới hoặc tìm theo tên đường.',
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
            Tra cứu cửa hàng gần bạn, khung giờ mở cửa và điều kiện phí giao theo bán kính phục vụ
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

        <div style={{ display: 'flex', flexWrap: 'wrap', gap: 8, alignItems: 'center' }}>
          <span style={{ fontSize: '0.8rem', color: 'var(--ink-500)', fontWeight: 500 }}>
            Chọn nhanh khu vực:
          </span>
          {PRESET_LOCATIONS.map((loc) => (
            <button
              key={loc.label}
              type="button"
              className={`btn btn-sm ${activeLocLabel === loc.label ? 'btn-primary' : 'btn-outline'}`}
              onClick={() => {
                setCoords({ lat: loc.lat, lng: loc.lng })
                setActiveLocLabel(loc.label)
              }}
            >
              <MapPin size={13} />
              <span>{loc.label}</span>
            </button>
          ))}
        </div>
      </div>

      <div className="grid-2">
        {branches.map((branch) => {
          const isCurrent = branch.id === selectedBranch.id
          const dist = branch.distance_km ?? 99
          const matchedZone =
            branch.delivery_zones
              .filter((z) => dist <= z.radius_km)
              .sort((a, b) => a.radius_km - b.radius_km)[0] ?? null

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
                      : `${branch.business_hours[0]?.opens_at} – ${branch.business_hours[0]?.closes_at}`}
                  </span>
                </div>
              </div>

              <div
                className="tabular"
                style={{
                  background: matchedZone ? 'var(--brand-soft)' : 'var(--bg-subtle)',
                  border: `1px solid ${matchedZone ? 'var(--brand-border)' : 'var(--border)'}`,
                  borderRadius: 'var(--radius-sm)',
                  padding: '10px 12px',
                  fontSize: '0.81rem',
                }}
              >
                {matchedZone ? (
                  <>
                    <div style={{ fontWeight: 600, color: 'var(--brand)', display: 'flex', alignItems: 'center', gap: 6 }}>
                      <CheckCircle2 size={14} />
                      <span>Trong phạm vi giao: {matchedZone.name}</span>
                    </div>
                    <div style={{ marginTop: 4, color: 'var(--ink-700)' }}>
                      Phí giao <strong>{formatVnd(matchedZone.fee_vnd)}</strong> · Đơn tối thiểu{' '}
                      <strong>{formatVnd(matchedZone.min_order_vnd)}</strong> · Dự kiến{' '}
                      <strong>~{matchedZone.eta_minutes} phút</strong>
                    </div>
                  </>
                ) : (
                  <div>
                    <strong style={{ color: 'var(--ink-800)' }}>
                      Ngoài bán kính giao tận nơi ({branch.delivery_zones.map((z) => `≤${z.radius_km}km`).join(', ')})
                    </strong>
                    <div style={{ color: 'var(--ink-500)', marginTop: 2 }}>
                      Hỗ trợ đặt trước và nhận trực tiếp tại quầy miễn phí giao.
                    </div>
                  </div>
                )}
              </div>

              {branch.date_overrides.length > 0 && (
                <div style={{ fontSize: '0.78rem', color: 'var(--info)', display: 'flex', alignItems: 'center', gap: 6 }}>
                  <Calendar size={13} />
                  <span>
                    Lịch ngày lễ {branch.date_overrides[0].date}: {branch.date_overrides[0].opens_at}–
                    {branch.date_overrides[0].closes_at} ({branch.date_overrides[0].reason})
                  </span>
                </div>
              )}

              {branch.pause_reason && (
                <div style={{ fontSize: '0.79rem', color: 'var(--warn)', display: 'flex', alignItems: 'center', gap: 6 }}>
                  <AlertTriangle size={13} />
                  <span>{branch.pause_reason}</span>
                </div>
              )}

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
