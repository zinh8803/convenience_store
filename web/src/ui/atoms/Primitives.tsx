import type { AnchorHTMLAttributes, ReactNode } from 'react'
import type { MembershipTierCode, OrderState } from '../../types/domain'
import { formatVnd } from '../../utils/format'
import { navigateTo } from '../../utils/router'

export interface AppLinkProps extends AnchorHTMLAttributes<HTMLAnchorElement> {
  to: string
  children: ReactNode
}

export function AppLink({ to, children, onClick, ...rest }: AppLinkProps) {
  return (
    <a
      href={to}
      onClick={(event) => {
        onClick?.(event)
        if (
          event.defaultPrevented ||
          event.metaKey ||
          event.ctrlKey ||
          event.shiftKey ||
          event.altKey ||
          event.button !== 0
        ) {
          return
        }
        event.preventDefault()
        navigateTo(to)
      }}
      {...rest}
    >
      {children}
    </a>
  )
}

export function PriceDisplay({
  currentVnd,
  listVnd,
}: {
  currentVnd: number
  listVnd?: number
}) {
  const hasDiscount = listVnd !== undefined && listVnd > currentVnd
  return (
    <div className="price-row">
      <span className="price-current">{formatVnd(currentVnd)}</span>
      {hasDiscount && <span className="price-old">{formatVnd(listVnd)}</span>}
    </div>
  )
}

export function OrderStateBadge({ state }: { state: OrderState }) {
  const map: Record<OrderState, { label: string; cls: string }> = {
    PENDING_PAYMENT: { label: 'Chờ thanh toán', cls: 'badge-amber' },
    PLACED: { label: 'Đã đặt • Chờ cửa hàng', cls: 'badge-blue' },
    CONFIRMED: { label: 'Đã nhận đơn', cls: 'badge-blue' },
    PREPARING: { label: 'Đang chế biến / soạn', cls: 'badge-amber' },
    READY: { label: 'Sẵn sàng giao', cls: 'badge-emerald' },
    OUT_FOR_DELIVERY: { label: 'Đang giao hàng', cls: 'badge-emerald' },
    COMPLETED: { label: 'Hoàn tất', cls: 'badge-emerald' },
    DELIVERY_EXCEPTION: { label: 'Sự cố giao hàng', cls: 'badge-red' },
    CANCELLED: { label: 'Đã hủy', cls: 'badge-slate' },
  }
  const info = map[state]
  return <span className={`badge ${info.cls}`}>{info.label}</span>
}

export function TierBadge({ tier }: { tier: MembershipTierCode }) {
  if (tier === 'GOLD') {
    return <span className="badge badge-amber">👑 Hạng Vàng (3%)</span>
  }
  if (tier === 'SILVER') {
    return <span className="badge badge-blue">🥈 Hạng Bạc (2%)</span>
  }
  return <span className="badge badge-slate">🥉 Hạng Đồng (1%)</span>
}

export function EmptyState({
  icon,
  title,
  description,
  action,
}: {
  icon: string
  title: string
  description: string
  action?: ReactNode
}) {
  return (
    <div
      className="card card-pad"
      style={{ textAlign: 'center', padding: '38px 20px' }}
    >
      <div style={{ fontSize: '2.4rem', marginBottom: 8 }}>{icon}</div>
      <h3 style={{ margin: '0 0 6px', color: 'var(--slate-900)' }}>{title}</h3>
      <p style={{ margin: '0 auto 16px', maxWidth: 460, color: 'var(--slate-500)', fontSize: '0.9rem' }}>
        {description}
      </p>
      {action}
    </div>
  )
}
