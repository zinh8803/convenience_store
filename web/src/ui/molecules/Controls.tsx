import { useStore } from '../../state/storeContext'
import type { StorefrontSku } from '../../types/domain'
import { parseAvailableQty } from '../../utils/format'
import { PriceDisplay } from '../atoms/Primitives'

export function QuantityPicker({
  qty,
  maxQty,
  onChange,
}: {
  qty: number
  maxQty: number
  onChange: (nextQty: number) => void
}) {
  return (
    <div className="qty-picker" aria-label="Chọn số lượng">
      <button
        type="button"
        className="qty-btn"
        onClick={() => onChange(Math.max(0, qty - 1))}
        aria-label="Giảm số lượng"
      >
        −
      </button>
      <span className="qty-val">{qty}</span>
      <button
        type="button"
        className="qty-btn"
        disabled={qty >= maxQty}
        onClick={() => onChange(qty + 1)}
        aria-label="Tăng số lượng"
      >
        +
      </button>
    </div>
  )
}

export function ProductCard({
  sku,
  onOpenDetail,
}: {
  sku: StorefrontSku
  onOpenDetail: (sku: StorefrontSku) => void
}) {
  const { currentCart, setCartItemQuantity } = useStore()
  const available = parseAvailableQty(sku.available_qty)
  const cartLine = currentCart.items.find((i) => i.sku_id === sku.id)
  const inCartQty = cartLine ? Number.parseInt(cartLine.qty, 10) || 0 : 0
  const cover = sku.product.images[0]?.file_path ?? ''

  return (
    <article className="product-card">
      <div
        className="product-thumb-wrap"
        onClick={() => onOpenDetail(sku)}
        role="button"
        tabIndex={0}
        onKeyDown={(e) => {
          if (e.key === 'Enter') onOpenDetail(sku)
        }}
      >
        <img src={cover} alt={sku.name} loading="lazy" />
        {sku.promo_badge && (
          <span className="product-promo-tag">{sku.promo_badge}</span>
        )}
        <span className="product-stock-tag">
          {available > 0 ? `Còn ${available} ${sku.unit.name}` : 'Tạm hết hàng'}
        </span>
      </div>

      <div className="product-body">
        <div className="product-meta">
          <span>{sku.brand_name}</span>
          <span>{sku.sku}</span>
        </div>

        <h3 className="product-title" onClick={() => onOpenDetail(sku)}>
          {sku.name}
        </h3>

        {sku.prep_minutes !== null && (
          <div style={{ fontSize: '0.75rem', color: 'var(--emerald-700)', fontWeight: 600 }}>
            🔥 Làm nóng ~{sku.prep_minutes} phút • {sku.allergens.length > 0 ? `Lưu ý: ${sku.allergens.join(', ')}` : 'Chế biến tươi'}
          </div>
        )}

        <PriceDisplay
          currentVnd={sku.price_vnd}
          listVnd={sku.default_price_vnd}
        />

        <div
          style={{
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'space-between',
            gap: 8,
            marginTop: 4,
          }}
        >
          <button
            type="button"
            className="btn btn-sm btn-outline"
            onClick={() => onOpenDetail(sku)}
          >
            Chi tiết
          </button>

          {available <= 0 ? (
            <button type="button" className="btn btn-sm btn-outline" disabled>
              Hết hàng
            </button>
          ) : inCartQty > 0 ? (
            <QuantityPicker
              qty={inCartQty}
              maxQty={available}
              onChange={(next) => setCartItemQuantity(sku.id, next)}
            />
          ) : (
            <button
              type="button"
              className="btn btn-sm btn-primary"
              onClick={() => setCartItemQuantity(sku.id, 1)}
            >
              + Thêm giỏ
            </button>
          )}
        </div>
      </div>
    </article>
  )
}

export function ToastViewport() {
  const { toasts, dismissToast } = useStore()
  if (toasts.length === 0) return null

  return (
    <div className="toast-stack" role="status" aria-live="polite">
      {toasts.map((t) => (
        <div key={t.id} className={`toast-item ${t.tone}`}>
          <div>
            <div style={{ fontWeight: 700, fontSize: '0.86rem', color: 'var(--slate-900)' }}>
              {t.title}
            </div>
            {t.detail && (
              <div style={{ fontSize: '0.78rem', color: 'var(--slate-600)', marginTop: 2 }}>
                {t.detail}
              </div>
            )}
          </div>
          <button
            type="button"
            onClick={() => dismissToast(t.id)}
            style={{
              border: 'none',
              background: 'transparent',
              color: 'var(--slate-400)',
              fontWeight: 700,
              padding: 0,
            }}
            aria-label="Đóng thông báo"
          >
            ✕
          </button>
        </div>
      ))}
    </div>
  )
}
