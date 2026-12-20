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
  const [activeLocLabel, setActiveLocLabel] = useState<string>('Mặc định trung tâm Q1')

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
          `GPS thiết bị (${pos.coords.latitude.toFixed(4)}, ${pos.coords.longitude.toFixed(4)})`,
        )
        pushToast('success', 'Đã tính khoảng cách Haversine từ vị trí GPS của bạn')
      },
      () => {
        pushToast(
          'info',
          'Không lấy được quyền GPS thiết bị',
          'Bạn vẫn có thể chọn tọa độ mẫu TP.HCM hoặc tìm theo tên đường/quận.',
        )
      },
    )
  }

  return (
    <div className="container">
      <section className="section-block">
        <div className="section-head">
          <div>
            <h1 className="section-title">Tìm cửa hàng & Tra cứu vùng giao</h1>
            <p className="section-sub">
              Tính khoảng cách Haversine, đối chiếu lịch tuần, lịch ngày đặc biệt và vùng giao nhỏ nhất bao phủ điểm nhận
            </p>
          </div>
          <span className="badge badge-blue">Điểm mốc: {activeLocLabel}</span>
        </div>

        <div className="card card-pad" style={{ marginBottom: 18 }}>
          <div
            style={{
              display: 'grid',
              gridTemplateColumns: 'minmax(0, 1fr) auto',
              gap: 10,
              marginBottom: 12,
            }}
          >
            <input
              className="input"
              placeholder="Nhập tên đường, quận, mã cửa hàng (VD: Nguyễn Huệ, Quận 3, Thảo Điền)..."
              value={query}
              onChange={(e) => setQuery(e.target.value)}
            />
            <button
              type="button"
              className="btn btn-outline"
              onClick={handleBrowserGeolocation}
            >
              📍 Dùng vị trí thiết bị
            </button>
          </div>

          <div style={{ display: 'flex', flexWrap: 'wrap', gap: 8, alignItems: 'center' }}>
            <span style={{ fontSize: '0.82rem', color: 'var(--slate-500)', fontWeight: 600 }}>
              Thử định vị nhanh tại TP.HCM:
            </span>
            {PRESET_LOCATIONS.map((loc) => (
              <button
                key={loc.label}
                type="button"
                className="btn btn-sm btn-outline"
                onClick={() => {
                  setCoords({ lat: loc.lat, lng: loc.lng })
                  setActiveLocLabel(loc.label)
                }}
              >
                📌 {loc.label}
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
                  borderColor: isCurrent ? 'var(--emerald-600)' : 'var(--slate-200)',
                  display: 'flex',
                  flexDirection: 'column',
                  gap: 10,
                }}
              >
                <div style={{ display: 'flex', justifyContent: 'space-between', gap: 8, flexWrap: 'wrap' }}>
                  <div>
                    <span className="badge badge-slate" style={{ marginRight: 6 }}>
                      {branch.code}
                    </span>
                    {branch.online_enabled ? (
                      <span className="badge badge-emerald">
                        {branch.is_24h ? 'Mở cửa 24/7' : 'Đang nhận đơn'}
                      </span>
                    ) : (
                      <span className="badge badge-amber">Tạm ngưng đơn online</span>
                    )}
                  </div>
                  {branch.distance_km != null && (
                    <span className="badge badge-blue">Cách ~{branch.distance_km} km</span>
                  )}
                </div>

                <h2 style={{ margin: 0, fontSize: '1.12rem', color: 'var(--slate-900)' }}>
                  {branch.name}
                </h2>

                <div style={{ fontSize: '0.86rem', color: 'var(--slate-600)' }}>
                  <div>📍 {branch.address}</div>
                  <div>☎️ {branch.phone} • Giờ mở cửa: {branch.is_24h ? '00:00 – 23:59 (24/7)' : `${branch.business_hours[0]?.opens_at} – ${branch.business_hours[0]?.closes_at}`}</div>
                </div>

                {/* Kết quả đối chiếu vùng giao nhỏ nhất */}
                <div
                  style={{
                    background: matchedZone ? 'var(--emerald-50)' : 'var(--slate-50)',
                    border: '1px solid var(--slate-200)',
                    borderRadius: 10,
                    padding: '10px 12px',
                    fontSize: '0.82rem',
                  }}
                >
                  {matchedZone ? (
                    <>
                      <strong style={{ color: 'var(--emerald-800)' }}>
                        ✓ Thuộc vùng giao: {matchedZone.name}
                      </strong>
                      <div style={{ marginTop: 3 }}>
                        Phí giao: <strong>{formatVnd(matchedZone.fee_vnd)}</strong> • Đơn tối thiểu:{' '}
                        <strong>{formatVnd(matchedZone.min_order_vnd)}</strong> • Dự kiến giao:{' '}
                        <strong>~{matchedZone.eta_minutes} phút</strong>
                      </div>
                    </>
                  ) : (
                    <div>
                      <strong>Ngoài bán kính giao tiêu chuẩn ({branch.delivery_zones.map((z) => `≤${z.radius_km}km`).join(', ')})</strong>
                      <div style={{ color: 'var(--slate-500)', marginTop: 2 }}>
                        Bạn vẫn có thể đặt hình thức <strong>Nhận tại cửa hàng (Pickup)</strong> miễn phí giao.
                      </div>
                    </div>
                  )}
                </div>

                {branch.date_overrides.length > 0 && (
                  <div style={{ fontSize: '0.78rem', color: 'var(--blue-700)' }}>
                    📅 Lịch đặc biệt sắp tới: {branch.date_overrides[0].date} ({branch.date_overrides[0].opens_at}–{branch.date_overrides[0].closes_at}: {branch.date_overrides[0].reason})
                  </div>
                )}

                {branch.pause_reason && (
                  <div style={{ fontSize: '0.8rem', color: 'var(--amber-700)' }}>
                    ⚠️ {branch.pause_reason}
                  </div>
                )}

                <div style={{ marginTop: 'auto', paddingTop: 4 }}>
                  <button
                    type="button"
                    className={`btn btn-sm ${isCurrent ? 'btn-outline' : 'btn-primary'}`}
                    onClick={() => requestSelectBranch(branch.id)}
                  >
                    {isCurrent ? 'Đang là cửa hàng phục vụ hiện tại ✓' : 'Chọn mua tại cửa hàng này'}
                  </button>
                </div>
              </article>
            )
          })}
        </div>
      </section>
    </div>
  )
}
