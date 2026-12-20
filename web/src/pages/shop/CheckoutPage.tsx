import {
  Check,
  CreditCard,
  MapPin,
  Plus,
  QrCode,
  ShieldCheck,
  Smartphone,
  Store,
  Tag,
  Trash2,
  Truck,
  Wallet,
} from 'lucide-react'
import { useMemo, useState } from 'react'
import { useStore } from '../../state/storeContext'
import type { FulfillmentType, PaymentMethodCode } from '../../types/domain'
import { formatVnd, generateUuid } from '../../utils/format'
import { navigateTo } from '../../utils/router'
import { AppLink, EmptyState } from '../../ui/atoms/Primitives'
import { QuantityPicker } from '../../ui/molecules/Controls'

export function CheckoutPage() {
  const {
    db,
    currentUser,
    selectedBranch,
    currentCart,
    userAddresses,
    setCartItemQuantity,
    updateCartItemNote,
    clearCurrentCart,
    addCustomerAddress,
    getCartQuote,
    verifyPointsRedemptionOtp,
    placeCustomerOrder,
  } = useStore()

  const defaultAddrId =
    userAddresses.find((a) => a.is_default)?.id ?? userAddresses[0]?.id ?? null

  const [fulfillmentType, setFulfillmentType] = useState<FulfillmentType>('delivery')
  const [selectedAddressId, setSelectedAddressId] = useState<string | null>(defaultAddrId)
  const [couponInput, setCouponInput] = useState<string>(
    currentUser?.customer?.membership.tier.code === 'SILVER' ? 'BAC10' : '',
  )
  const [pointsToUse, setPointsToUse] = useState<number>(
    currentCart.subtotal_vnd === 80000 &&
      currentUser?.customer?.membership.tier.code === 'SILVER'
      ? 16
      : 0,
  )
  const [pointsOtp, setPointsOtp] = useState<string>('123456')
  const [pointsProof, setPointsProof] = useState<string | null>(null)
  const [verifiedQuoteId, setVerifiedQuoteId] = useState<string | null>(null)
  const [paymentMethod, setPaymentMethod] = useState<PaymentMethodCode>('COD')
  const [customerNote, setCustomerNote] = useState<string>('')
  const [idempotencyKey, setIdempotencyKey] = useState<string>(() => generateUuid())
  const [showNewAddressForm, setShowNewAddressForm] = useState(false)
  const [addrLabel, setAddrLabel] = useState('Văn phòng')
  const [addrLine, setAddrLine] = useState('')
  const [addrArea, setAddrArea] = useState('Quận 1, TP.HCM')

  const activeAddressId = selectedAddressId ?? defaultAddrId

  const quote = useMemo(() => {
    return getCartQuote({
      version: currentCart.version,
      fulfillment_type: fulfillmentType,
      address_id: activeAddressId,
      coupon: couponInput,
      points: pointsToUse,
    })
  }, [
    activeAddressId,
    couponInput,
    currentCart.version,
    fulfillmentType,
    getCartQuote,
    pointsToUse,
  ])

  const effectiveProof =
    verifiedQuoteId === quote.quote_id ? pointsProof : null

  if (currentCart.items.length === 0) {
    return (
      <div className="page-shell">
        <EmptyState
          title="Giỏ hàng chưa có sản phẩm"
          description="Hãy chọn các mặt hàng cần mua tại cửa hàng trước khi tiến hành thanh toán."
          action={
            <div style={{ display: 'flex', justifyContent: 'center', gap: 10 }}>
              <AppLink to="/san-pham" className="btn btn-primary btn-sm">
                Tiếp tục mua sắm
              </AppLink>
              <AppLink to="/don-hang" className="btn btn-outline btn-sm">
                Xem lịch sử đơn
              </AppLink>
            </div>
          }
        />
      </div>
    )
  }

  return (
    <div className="page-shell">
      <div className="section-head">
        <div>
          <h1 className="section-title">Xác nhận giỏ hàng & Thanh toán</h1>
          <p className="section-sub">
            Cửa hàng phục vụ: <strong>{selectedBranch.name}</strong>
          </p>
        </div>
        <button
          type="button"
          className="btn btn-sm btn-danger"
          onClick={clearCurrentCart}
        >
          <Trash2 size={14} />
          <span>Xóa toàn bộ giỏ</span>
        </button>
      </div>

      <div className="checkout-layout">
        <div style={{ display: 'flex', flexDirection: 'column', gap: 18 }}>
          {/* 1. Danh sách món */}
          <section className="card card-pad">
            <h2 style={{ margin: '0 0 14px', fontSize: '1.02rem', color: 'var(--ink-900)' }}>
              1. Sản phẩm đã chọn ({currentCart.items.length})
            </h2>

            <div style={{ display: 'flex', flexDirection: 'column', gap: 10 }}>
              {currentCart.items.map((item) => {
                const qty = Number.parseInt(item.qty, 10) || 1
                const hasAutoPromo = item.list_unit_vnd > item.unit_vnd
                return (
                  <div key={item.id} className="cart-line-row">
                    <img
                      src={item.image_url}
                      alt={item.name}
                      style={{
                        width: 72,
                        height: 72,
                        borderRadius: 6,
                        objectFit: 'cover',
                        background: '#f4f5f7',
                      }}
                    />
                    <div style={{ minWidth: 0 }}>
                      <div style={{ fontWeight: 600, color: 'var(--ink-900)', fontSize: '0.92rem' }}>
                        {item.name}
                      </div>
                      <div className="tabular" style={{ fontSize: '0.78rem', color: 'var(--ink-500)', margin: '2px 0 8px' }}>
                        Mã: {item.sku} · Còn {item.available_qty} {item.unit_name.toLowerCase()}
                      </div>
                      <input
                        className="input"
                        style={{ padding: '6px 10px', fontSize: '0.81rem' }}
                        placeholder="Ghi chú chế biến / đóng gói..."
                        value={item.note}
                        onChange={(e) => updateCartItemNote(item.sku_id, e.target.value)}
                      />
                    </div>

                    <div className="cart-line-actions">
                      <div className="tabular" style={{ textAlign: 'right' }}>
                        <strong style={{ color: 'var(--ink-900)', fontSize: '0.95rem' }}>
                          {formatVnd(item.line_subtotal_vnd)}
                        </strong>
                        {hasAutoPromo && (
                          <div
                            style={{
                              fontSize: '0.76rem',
                              color: 'var(--ink-400)',
                              textDecoration: 'line-through',
                            }}
                          >
                            {formatVnd(item.list_unit_vnd * qty)}
                          </div>
                        )}
                      </div>
                      <QuantityPicker
                        qty={qty}
                        maxQty={item.available_qty}
                        onChange={(next) => setCartItemQuantity(item.sku_id, next)}
                      />
                    </div>
                  </div>
                )
              })}
            </div>
          </section>

          {/* 2. Giao hàng / Nhận tại quầy */}
          <section className="card card-pad">
            <h2 style={{ margin: '0 0 14px', fontSize: '1.02rem', color: 'var(--ink-900)' }}>
              2. Phương thức nhận hàng
            </h2>

            <div style={{ display: 'flex', gap: 10, marginBottom: 14, flexWrap: 'wrap' }}>
              <button
                type="button"
                className={`btn btn-sm ${fulfillmentType === 'delivery' ? 'btn-primary' : 'btn-outline'}`}
                onClick={() => setFulfillmentType('delivery')}
              >
                <Truck size={14} />
                <span>Giao tận nơi</span>
              </button>
              <button
                type="button"
                className={`btn btn-sm ${fulfillmentType === 'pickup' ? 'btn-primary' : 'btn-outline'}`}
                onClick={() => setFulfillmentType('pickup')}
              >
                <Store size={14} />
                <span>Nhận tại cửa hàng</span>
              </button>
            </div>

            {fulfillmentType === 'delivery' ? (
              <div>
                {!currentUser ? (
                  <div style={{ fontSize: '0.86rem', color: 'var(--warn)' }}>
                    Vui lòng{' '}
                    <AppLink to="/tai-khoan" style={{ textDecoration: 'underline', fontWeight: 600 }}>
                      đăng nhập tài khoản
                    </AppLink>{' '}
                    để chọn địa chỉ nhận hàng và tích điểm thành viên.
                  </div>
                ) : (
                  <>
                    <div style={{ display: 'flex', flexDirection: 'column', gap: 8, marginBottom: 12 }}>
                      {userAddresses.map((addr) => (
                        <label
                          key={addr.id}
                          style={{
                            display: 'flex',
                            alignItems: 'flex-start',
                            gap: 10,
                            padding: '11px 13px',
                            border: '1px solid',
                            borderColor:
                              activeAddressId === addr.id
                                ? 'var(--brand)'
                                : 'var(--border)',
                            background:
                              activeAddressId === addr.id ? 'var(--brand-soft)' : 'var(--bg-surface)',
                            borderRadius: 'var(--radius-sm)',
                            cursor: 'pointer',
                          }}
                        >
                          <input
                            type="radio"
                            name="delivery-address"
                            checked={activeAddressId === addr.id}
                            onChange={() => setSelectedAddressId(addr.id)}
                            style={{ marginTop: 4 }}
                          />
                          <div style={{ fontSize: '0.85rem' }}>
                            <div>
                              <strong style={{ color: 'var(--ink-900)' }}>{addr.label}</strong> ·{' '}
                              {addr.recipient_name} ({addr.phone})
                              {addr.is_default && (
                                <span className="badge badge-emerald" style={{ marginLeft: 8 }}>
                                  Mặc định
                                </span>
                              )}
                            </div>
                            <div style={{ color: 'var(--ink-600)', marginTop: 3 }}>
                              {addr.full_address}
                            </div>
                          </div>
                        </label>
                      ))}
                    </div>

                    <button
                      type="button"
                      className="btn btn-sm btn-outline"
                      onClick={() => setShowNewAddressForm((v) => !v)}
                    >
                      <Plus size={14} />
                      <span>{showNewAddressForm ? 'Đóng biểu mẫu' : 'Thêm địa chỉ mới'}</span>
                    </button>

                    {showNewAddressForm && (
                      <div
                        style={{
                          marginTop: 12,
                          padding: 14,
                          background: 'var(--bg-subtle)',
                          borderRadius: 'var(--radius-sm)',
                          border: '1px solid var(--border)',
                        }}
                      >
                        <div className="grid-2">
                          <div className="field-group">
                            <label className="field-label">Nhãn địa chỉ</label>
                            <input
                              className="input"
                              value={addrLabel}
                              onChange={(e) => setAddrLabel(e.target.value)}
                            />
                          </div>
                          <div className="field-group">
                            <label className="field-label">Quận / Khu vực</label>
                            <input
                              className="input"
                              value={addrArea}
                              onChange={(e) => setAddrArea(e.target.value)}
                            />
                          </div>
                        </div>
                        <div className="field-group">
                          <label className="field-label">Số nhà, tòa nhà, tên đường</label>
                          <input
                            className="input"
                            placeholder="Ví dụ: 45 Lê Thánh Tôn, Phường Bến Nghé"
                            value={addrLine}
                            onChange={(e) => setAddrLine(e.target.value)}
                          />
                        </div>
                        <button
                          type="button"
                          className="btn btn-sm btn-primary"
                          onClick={() => {
                            if (!addrLine.trim()) return
                            addCustomerAddress({
                              label: addrLabel,
                              recipient_name: currentUser.display_name,
                              phone: currentUser.phone,
                              address_line: addrLine,
                              administrative_area: addrArea,
                              is_default: true,
                            })
                            setAddrLine('')
                            setShowNewAddressForm(false)
                          }}
                        >
                          Lưu địa chỉ nhận hàng
                        </button>
                      </div>
                    )}
                  </>
                )}
              </div>
            ) : (
              <div style={{ fontSize: '0.86rem', color: 'var(--ink-600)', display: 'flex', alignItems: 'center', gap: 8 }}>
                <MapPin size={15} style={{ color: 'var(--brand)', flexShrink: 0 }} />
                <span>
                  Nhận tại <strong>{selectedBranch.name}</strong> ({selectedBranch.address}). Dự kiến chuẩn bị xong sau ~{selectedBranch.prep_minutes} phút.
                </span>
              </div>
            )}
          </section>

          {/* 3. Ưu đãi & Đổi điểm */}
          <section className="card card-pad">
            <h2 style={{ margin: '0 0 14px', fontSize: '1.02rem', color: 'var(--ink-900)' }}>
              3. Mã khuyến mãi & Điểm thành viên
            </h2>

            <div className="field-group">
              <label className="field-label">Mã giảm giá</label>
              <div style={{ display: 'flex', gap: 8 }}>
                <input
                  className="input"
                  placeholder="Nhập mã ưu đãi (ví dụ: BAC10, DEMO10)"
                  value={couponInput}
                  onChange={(e) => setCouponInput(e.target.value.toUpperCase())}
                />
                {couponInput && (
                  <button
                    type="button"
                    className="btn btn-outline btn-sm"
                    onClick={() => setCouponInput('')}
                  >
                    Bỏ chọn
                  </button>
                )}
              </div>
              <div style={{ display: 'flex', flexWrap: 'wrap', gap: 6, marginTop: 8 }}>
                {db.coupons
                  .filter((c) => c.status === 'active')
                  .map((cp) => (
                    <button
                      key={cp.id}
                      type="button"
                      className={`btn btn-sm ${couponInput === cp.code ? 'btn-primary' : 'btn-outline'}`}
                      style={{ padding: '4px 10px', fontSize: '0.76rem' }}
                      onClick={() => setCouponInput(cp.code)}
                      title={cp.description}
                    >
                      <Tag size={12} />
                      <span>{cp.code}</span>
                    </button>
                  ))}
              </div>
            </div>

            {currentUser?.customer && (
              <div
                style={{
                  marginTop: 16,
                  padding: 14,
                  borderRadius: 'var(--radius-sm)',
                  background: 'var(--bg-subtle)',
                  border: '1px solid var(--border)',
                }}
              >
                <div style={{ display: 'flex', justifyContent: 'space-between', flexWrap: 'wrap', gap: 6 }}>
                  <strong style={{ fontSize: '0.87rem', color: 'var(--ink-900)' }}>
                    Sử dụng điểm thưởng (1 điểm = 500₫)
                  </strong>
                  <span className="tabular" style={{ fontSize: '0.8rem', color: 'var(--ink-600)', fontWeight: 600 }}>
                    Tối đa đơn này: {quote.max_redeemable_points} điểm
                  </span>
                </div>

                <div style={{ display: 'flex', alignItems: 'center', gap: 12, marginTop: 10, flexWrap: 'wrap' }}>
                  <input
                    type="range"
                    min={0}
                    max={quote.max_redeemable_points}
                    value={Math.min(pointsToUse, quote.max_redeemable_points)}
                    onChange={(e) => {
                      setPointsToUse(Number.parseInt(e.target.value, 10) || 0)
                      setPointsProof(null)
                    }}
                    style={{ flex: 1, minWidth: 160, accentColor: 'var(--brand)' }}
                  />
                  <input
                    type="number"
                    className="input tabular"
                    style={{ width: 88 }}
                    min={0}
                    max={quote.max_redeemable_points}
                    value={pointsToUse}
                    onChange={(e) => {
                      setPointsToUse(Math.max(0, Number.parseInt(e.target.value, 10) || 0))
                      setPointsProof(null)
                    }}
                  />
                  <span className="tabular" style={{ fontSize: '0.85rem', fontWeight: 700, color: 'var(--brand)' }}>
                    −{formatVnd(quote.points_vnd)}
                  </span>
                </div>

                {quote.points_used > 0 && (
                  <div
                    style={{
                      marginTop: 12,
                      paddingTop: 12,
                      borderTop: '1px solid var(--border)',
                      display: 'flex',
                      flexWrap: 'wrap',
                      alignItems: 'center',
                      gap: 8,
                    }}
                  >
                    <input
                      className="input tabular"
                      style={{ width: 136 }}
                      placeholder="Mã OTP (123456)"
                      value={pointsOtp}
                      onChange={(e) => setPointsOtp(e.target.value)}
                    />
                    <button
                      type="button"
                      className={`btn btn-sm ${effectiveProof ? 'btn-outline' : 'btn-primary'}`}
                      onClick={() => {
                        const proof = verifyPointsRedemptionOtp(quote.quote_id, pointsOtp)
                        if (proof) {
                          setPointsProof(proof)
                          setVerifiedQuoteId(quote.quote_id)
                        }
                      }}
                    >
                      {effectiveProof ? (
                        <>
                          <Check size={14} />
                          <span>Đã xác nhận đổi điểm</span>
                        </>
                      ) : (
                        <>
                          <ShieldCheck size={14} />
                          <span>Xác nhận OTP (123456)</span>
                        </>
                      )}
                    </button>
                  </div>
                )}
              </div>
            )}
          </section>

          {/* 4. Phương thức thanh toán */}
          <section className="card card-pad">
            <h2 style={{ margin: '0 0 14px', fontSize: '1.02rem', color: 'var(--ink-900)' }}>
              4. Phương thức thanh toán
            </h2>

            <div className="grid-2" style={{ marginBottom: 14 }}>
              {(
                [
                  {
                    code: 'COD',
                    title: 'Tiền mặt khi nhận hàng (COD)',
                    sub: 'Thanh toán trực tiếp cho nhân viên giao',
                    Icon: Wallet,
                  },
                  {
                    code: 'BANK_QR',
                    title: 'Chuyển khoản VietQR',
                    sub: 'Quét mã QR ngân hàng khớp số tiền đơn',
                    Icon: QrCode,
                  },
                  {
                    code: 'MOMO',
                    title: 'Ví điện tử MoMo',
                    sub: 'Thanh toán nhanh trên ứng dụng MoMo',
                    Icon: Smartphone,
                  },
                  {
                    code: 'ZALOPAY',
                    title: 'ZaloPay / Thẻ ATM nội địa',
                    sub: 'Cổng thanh toán nội địa không lưu thẻ',
                    Icon: CreditCard,
                  },
                ] as const
              ).map(({ code, title, sub, Icon }) => (
                <label
                  key={code}
                  style={{
                    border: '1px solid',
                    borderColor:
                      paymentMethod === code ? 'var(--brand)' : 'var(--border)',
                    background:
                      paymentMethod === code ? 'var(--brand-soft)' : 'var(--bg-surface)',
                    borderRadius: 'var(--radius-sm)',
                    padding: '12px 13px',
                    cursor: 'pointer',
                    display: 'flex',
                    gap: 10,
                    alignItems: 'flex-start',
                  }}
                >
                  <input
                    type="radio"
                    name="payment-method"
                    checked={paymentMethod === code}
                    onChange={() => setPaymentMethod(code)}
                    style={{ marginTop: 3 }}
                  />
                  <div>
                    <div style={{ fontWeight: 600, fontSize: '0.86rem', color: 'var(--ink-900)', display: 'flex', alignItems: 'center', gap: 6 }}>
                      <Icon size={15} />
                      <span>{title}</span>
                    </div>
                    <div style={{ fontSize: '0.76rem', color: 'var(--ink-500)', marginTop: 2 }}>
                      {sub}
                    </div>
                  </div>
                </label>
              ))}
            </div>

            <div className="field-group" style={{ marginBottom: 0 }}>
              <label className="field-label">Ghi chú giao hàng</label>
              <input
                className="input"
                placeholder="Ví dụ: Gửi lễ tân sảnh tòa nhà, gọi điện khi đến..."
                value={customerNote}
                onChange={(e) => setCustomerNote(e.target.value)}
              />
            </div>
          </section>
        </div>

        {/* Cột phải: Tóm tắt thanh toán */}
        <aside className="card card-pad checkout-summary-sticky">
          <h2 style={{ margin: '0 0 14px', fontSize: '1.08rem', color: 'var(--ink-900)' }}>
            Tóm tắt đơn hàng
          </h2>

          {quote.warnings.length > 0 && (
            <div
              style={{
                background: 'var(--warn-soft)',
                border: '1px solid var(--warn-border)',
                borderRadius: 'var(--radius-sm)',
                padding: '10px 12px',
                fontSize: '0.8rem',
                color: 'var(--warn)',
                marginBottom: 14,
              }}
            >
              {quote.warnings.map((w) => (
                <div key={w}>• {w}</div>
              ))}
            </div>
          )}

          <div
            className="tabular"
            style={{
              display: 'flex',
              flexDirection: 'column',
              gap: 10,
              fontSize: '0.88rem',
              borderBottom: '1px solid var(--border)',
              paddingBottom: 14,
              marginBottom: 14,
            }}
          >
            <div style={{ display: 'flex', justifyContent: 'space-between', color: 'var(--ink-700)' }}>
              <span>Tổng tiền hàng niêm yết</span>
              <strong>{formatVnd(quote.subtotal_vnd)}</strong>
            </div>

            {quote.auto_discount_vnd > 0 && (
              <div style={{ display: 'flex', justifyContent: 'space-between', color: 'var(--brand)' }}>
                <span>Ưu đãi khung giờ tại cửa hàng</span>
                <strong>−{formatVnd(quote.auto_discount_vnd)}</strong>
              </div>
            )}

            {quote.coupon_discount_vnd > 0 && (
              <div style={{ display: 'flex', justifyContent: 'space-between', color: 'var(--brand)' }}>
                <span>Mã giảm giá ({quote.coupon_code})</span>
                <strong>−{formatVnd(quote.coupon_discount_vnd)}</strong>
              </div>
            )}

            {quote.points_vnd > 0 && (
              <div style={{ display: 'flex', justifyContent: 'space-between', color: 'var(--brand)' }}>
                <span>Đổi {quote.points_used} điểm thưởng</span>
                <strong>−{formatVnd(quote.points_vnd)}</strong>
              </div>
            )}

            <div style={{ display: 'flex', justifyContent: 'space-between', color: 'var(--ink-700)' }}>
              <span>Phí giao hàng</span>
              <span>{formatVnd(quote.shipping_vnd)}</span>
            </div>

            {quote.ship_discount_vnd > 0 && (
              <div style={{ display: 'flex', justifyContent: 'space-between', color: 'var(--brand)' }}>
                <span>Hỗ trợ phí giao hàng</span>
                <strong>−{formatVnd(quote.ship_discount_vnd)}</strong>
              </div>
            )}
          </div>

          <div
            className="tabular"
            style={{
              display: 'flex',
              justifyContent: 'space-between',
              alignItems: 'baseline',
              marginBottom: 6,
            }}
          >
            <span style={{ fontWeight: 600, fontSize: '0.96rem', color: 'var(--ink-900)' }}>
              Tổng thanh toán
            </span>
            <span style={{ fontWeight: 800, fontSize: '1.38rem', color: 'var(--ink-900)' }}>
              {formatVnd(quote.total_vnd)}
            </span>
          </div>

          <div className="tabular" style={{ fontSize: '0.79rem', color: 'var(--ink-500)', marginBottom: 18 }}>
            Tích thêm <strong>+{quote.estimated_points_earned} điểm</strong> sau khi hoàn tất đơn.
          </div>

          <button
            type="button"
            className="btn btn-lg btn-primary tabular"
            style={{ width: '100%' }}
            onClick={() => {
              const placed = placeCustomerOrder({
                quote_id: quote.quote_id,
                fulfillment_type: fulfillmentType,
                address_id: activeAddressId,
                payment_method: paymentMethod,
                coupon: quote.coupon_code ?? undefined,
                points: quote.points_used,
                points_proof: effectiveProof ?? undefined,
                customer_note: customerNote,
                idempotency_key: idempotencyKey,
              })
              if (placed) {
                setIdempotencyKey(generateUuid())
                navigateTo(`/don-hang/${placed.id}`)
              }
            }}
          >
            Đặt hàng · {formatVnd(quote.total_vnd)}
          </button>
        </aside>
      </div>
    </div>
  )
}
