import {
  Award,
  Box,
  CupSoda,
  Home,
  Inbox,
  Milk,
  Utensils,
} from 'lucide-react'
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

export function CategoryIcon({ name, size = 18 }: { name: string; size?: number }) {
  switch (name) {
    case 'utensils':
      return <Utensils size={size} strokeWidth={1.75} />
    case 'cup':
      return <CupSoda size={size} strokeWidth={1.75} />
    case 'can':
      return <Box size={size} strokeWidth={1.75} />
    case 'dairy':
      return <Milk size={size} strokeWidth={1.75} />
    case 'home':
      return <Home size={size} strokeWidth={1.75} />
    default:
      return <Box size={size} strokeWidth={1.75} />
  }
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
      <span className={`price-current ${hasDiscount ? 'is-sale' : ''}`}>
        {formatVnd(currentVnd)}
      </span>
      {hasDiscount && <span className="price-old">{formatVnd(listVnd)}</span>}
    </div>
  )
}

export function OrderStateBadge({ state }: { state: OrderState }) {
  const map: Record<OrderState, { label: string; cls: string }> = {
    PENDING_PAYMENT: { label: 'Chờ thanh toán', cls: 'badge-amber' },
    PLACED: { label: 'Chờ xác nhận', cls: 'badge-blue' },
    CONFIRMED: { label: 'Đã tiếp nhận', cls: 'badge-blue' },
    PREPARING: { label: 'Đang chuẩn bị', cls: 'badge-amber' },
    READY: { label: 'Chờ bàn giao', cls: 'badge-emerald' },
    OUT_FOR_DELIVERY: { label: 'Đang giao', cls: 'badge-emerald' },
    COMPLETED: { label: 'Hoàn tất', cls: 'badge-emerald' },
    DELIVERY_EXCEPTION: { label: 'Sự cố giao', cls: 'badge-red' },
    CANCELLED: { label: 'Đã hủy', cls: 'badge-slate' },
  }
  const info = map[state]
  return <span className={`badge ${info.cls}`}>{info.label}</span>
}

export function TierBadge({ tier }: { tier: MembershipTierCode }) {
  if (tier === 'GOLD') {
    return (
      <span className="badge badge-amber">
        <Award size={12} /> Hạng Vàng · 3%
      </span>
    )
  }
  if (tier === 'SILVER') {
    return (
      <span className="badge badge-blue">
        <Award size={12} /> Hạng Bạc · 2%
      </span>
    )
  }
  return (
    <span className="badge badge-slate">
      <Award size={12} /> Hạng Đồng · 1%
    </span>
  )
}

export function EmptyState({
  title,
  description,
  action,
}: {
  icon?: string
  title: string
  description: string
  action?: ReactNode
}) {
  return (
    <div
      className="card card-pad"
      style={{ textAlign: 'center', padding: '44px 24px' }}
    >
      <div
        style={{
          width: 44,
          height: 44,
          borderRadius: 10,
          background: 'var(--bg-subtle)',
          color: 'var(--ink-500)',
          display: 'inline-flex',
          alignItems: 'center',
          justifyContent: 'center',
          marginBottom: 12,
        }}
      >
        <Inbox size={22} strokeWidth={1.75} />
      </div>
      <h3 style={{ margin: '0 0 6px', fontSize: '1.05rem', color: 'var(--ink-900)' }}>
        {title}
      </h3>
      <p
        style={{
          margin: '0 auto 18px',
          maxWidth: 440,
          color: 'var(--ink-500)',
          fontSize: '0.88rem',
        }}
      >
        {description}
      </p>
      {action}
    </div>
  )
}
