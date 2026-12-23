import { Clock, Minus, Plus, X } from 'lucide-react'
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
        <Minus size={14} strokeWidth={2} />
      </button>
      <span className="qty-val">{qty}</span>
      <button
        type="button"
        className="qty-btn"
        disabled={qty >= maxQty}
        onClick={() => onChange(qty + 1)}
        aria-label="Tăng số lượng"
      >
        <Plus size={14} strokeWidth={2} />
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

  const discountPct =
    sku.default_price_vnd > sku.price_vnd
      ? Math.round(
          ((sku.default_price_vnd - sku.price_vnd) / sku.default_price_vnd) * 100,
        )
      : 0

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
        <img src={cover || undefined} alt={sku.name} loading="lazy" />
        {discountPct > 0 && (
          <span className="product-sale-tag">-{discountPct}%</span>
        )}
        {available <= 0 && (
          <div className="product-soldout-overlay">
            <span className="badge badge-slate">Tạm hết hàng</span>
          </div>
        )}
      </div>

      <div className="product-body">
        <div className="product-meta">
          <span>{sku.brand_name}</span>
          <span className="tabular">
            {available > 0 ? `Còn ${available} ${sku.unit.name.toLowerCase()}` : 'Hết hàng'}
          </span>
        </div>

        <h3 className="product-title" onClick={() => onOpenDetail(sku)}>
          {sku.name}
        </h3>

        <div className="product-subnote">
          {sku.prep_minutes !== null ? (
            <>
              <Clock size={12} strokeWidth={1.8} />
              <span>Làm nóng {sku.prep_minutes} phút tại quầy</span>
            </>
          ) : (
            <span>Đơn vị: {sku.unit.name}</span>
          )}
        </div>

        <PriceDisplay
          currentVnd={sku.price_vnd}
          listVnd={sku.default_price_vnd}
        />

        <div className="product-footer-row">
          <button
            type="button"
            className="btn btn-sm btn-ghost"
            style={{ paddingInline: 8 }}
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
              <Plus size={14} strokeWidth={2.2} />
              <span>Thêm</span>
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
            <div style={{ fontWeight: 600, fontSize: '0.85rem', color: 'var(--ink-900)' }}>
              {t.title}
            </div>
            {t.detail && (
              <div style={{ fontSize: '0.78rem', color: 'var(--ink-600)', marginTop: 2 }}>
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
              color: 'var(--ink-400)',
              padding: 2,
              display: 'inline-flex',
            }}
            aria-label="Đóng thông báo"
          >
            <X size={15} />
          </button>
        </div>
      ))}
    </div>
  )
}
