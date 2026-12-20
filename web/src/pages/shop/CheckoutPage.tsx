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
      <div className="container section-block">
        <EmptyState
          icon="🛒"
          title="Giỏ hàng tại chi nhánh hiện tại đang trống"
          description="Hãy chọn món nóng hổi hoặc đồ uống tiện lợi trước khi tiến hành nhận báo giá và đặt đơn."
          action={
            <div style={{ display: 'flex', justifyContent: 'center', gap: 10 }}>
              <AppLink to="/san-pham" className="btn btn-primary btn-sm">
                Chọn sản phẩm ngay
              </AppLink>
              <AppLink to="/don-hang" className="btn btn-outline btn-sm">
                Xem đơn hàng đã đặt
              </AppLink>
            </div>
          }
        />
      </div>
    )
  }

  return (
    <div className="container section-block">
      <div className="section-head">
        <div>
          <h1 className="section-title">Giỏ hàng, Báo giá (Quote) & Thanh toán</h1>
          <p className="section-sub">
            Chi nhánh phục vụ: <strong>{selectedBranch.name}</strong> • Phiên bản giỏ{' '}
            <code>v{currentCart.version}</code> • Mã báo giá <code>{quote.quote_id}</code>
          </p>
        </div>
        <button
          type="button"
          className="btn btn-sm btn-danger"
          onClick={clearCurrentCart}
        >
          Làm trống giỏ
        </button>
      </div>

      <div className="checkout-layout">
        {/* Cột trái: Danh sách món, Nhận hàng, Ưu đãi & Thanh toán */}
        <div style={{ display: 'flex', flexDirection: 'column', gap: 16 }}>
          {/* 1. Các dòng hàng trong giỏ */}
          <section className="card card-pad">
            <h2 style={{ margin: '0 0 12px', fontSize: '1.08rem', color: 'var(--slate-900)' }}>
              1. Kiểm tra món & ghi chú chế biến ({currentCart.items.length} dòng)
            </h2>

            <div style={{ display: 'flex', flexDirection: 'column', gap: 12 }}>
              {currentCart.items.map((item) => {
                const qty = Number.parseInt(item.qty, 10) || 1
                const hasAutoPromo = item.list_unit_vnd > item.unit_vnd
                return (
                  <div
                    key={item.id}
                    style={{
                      border: '1px solid var(--slate-200)',
                      borderRadius: 10,
                      padding: 12,
                      display: 'flex',
                      gap: 12,
                      flexWrap: 'wrap',
                    }}
                  >
                    <img
                      src={item.image_url}
                      alt={item.name}
                      style={{ width: 68, height: 68, borderRadius: 8, objectFit: 'cover' }}
                    />
                    <div style={{ flex: 1, minWidth: 200 }}>
                      <div style={{ fontWeight: 700, color: 'var(--slate-900)' }}>
                        {item.name}
                      </div>
                      <div style={{ fontSize: '0.8rem', color: 'var(--slate-500)', margin: '2px 0 6px' }}>
                        SKU: {item.sku} • Tồn bán được: {item.available_qty} {item.unit_name}
                      </div>
                      <input
                        className="input"
                        style={{ padding: '5px 9px', fontSize: '0.81rem' }}
                        placeholder="Ghi chú chế biến cho cửa hàng (VD: Hâm nóng, tách đá...)"
                        value={item.note}
                        onChange={(e) => updateCartItemNote(item.sku_id, e.target.value)}
                      />
                    </div>

                    <div
                      style={{
                        display: 'flex',
                        flexDirection: 'column',
                        alignItems: 'flex-end',
                        justifyContent: 'space-between',
                        gap: 6,
                      }}
                    >
                      <div style={{ textAlign: 'right' }}>
                        <strong style={{ color: 'var(--emerald-700)', fontSize: '0.96rem' }}>
                          {formatVnd(item.line_subtotal_vnd)}
                        </strong>
                        {hasAutoPromo && (
                          <div
                            style={{
                              fontSize: '0.76rem',
                              color: 'var(--slate-400)',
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

          {/* 2. Hình thức nhận hàng & Sổ địa chỉ */}
          <section className="card card-pad">
            <h2 style={{ margin: '0 0 12px', fontSize: '1.08rem', color: 'var(--slate-900)' }}>
              2. Hình thức nhận hàng & Địa chỉ
            </h2>

            <div style={{ display: 'flex', gap: 10, marginBottom: 14, flexWrap: 'wrap' }}>
              <button
                type="button"
                className={`btn btn-sm ${fulfillmentType === 'delivery' ? 'btn-primary' : 'btn-outline'}`}
                onClick={() => setFulfillmentType('delivery')}
              >
                🛵 Giao tận nơi (Shipper nội bộ chi nhánh)
              </button>
              <button
                type="button"
                className={`btn btn-sm ${fulfillmentType === 'pickup' ? 'btn-primary' : 'btn-outline'}`}
                onClick={() => setFulfillmentType('pickup')}
              >
                🏪 Tự ghé lấy tại quầy (Miễn phí giao)
              </button>
            </div>

            {fulfillmentType === 'delivery' ? (
              <div>
                {!currentUser ? (
                  <div style={{ fontSize: '0.86rem', color: 'var(--amber-700)' }}>
                    ⚠️ Vui lòng <AppLink to="/tai-khoan" style={{ textDecoration: 'underline', fontWeight: 700 }}>đăng nhập</AppLink> hoặc chọn tài khoản khách mẫu trên thanh Demo để chọn sổ địa chỉ giao hàng.
                  </div>
                ) : (
                  <>
                    <div style={{ display: 'flex', flexDirection: 'column', gap: 8, marginBottom: 10 }}>
                      {userAddresses.map((addr) => (
                        <label
                          key={addr.id}
                          style={{
                            display: 'flex',
                            alignItems: 'flex-start',
                            gap: 10,
                            padding: 10,
                            border: '1px solid',
                            borderColor:
                              activeAddressId === addr.id
                                ? 'var(--emerald-600)'
                                : 'var(--slate-200)',
                            background:
                              activeAddressId === addr.id ? 'var(--emerald-50)' : '#fff',
                            borderRadius: 10,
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
                              <strong>{addr.label}</strong> • {addr.recipient_name} ({addr.phone})
                              {addr.is_default && (
                                <span className="badge badge-emerald" style={{ marginLeft: 6 }}>
                                  Mặc định
                                </span>
                              )}
                            </div>
                            <div style={{ color: 'var(--slate-600)', marginTop: 2 }}>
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
                      {showNewAddressForm ? 'Đóng form địa chỉ' : '+ Thêm địa chỉ giao mới'}
                    </button>

                    {showNewAddressForm && (
                      <div
                        style={{
                          marginTop: 12,
                          padding: 12,
                          background: 'var(--slate-50)',
                          borderRadius: 10,
                          border: '1px solid var(--slate-200)',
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
                            placeholder="VD: 45 Lê Thánh Tôn, Phường Bến Nghé"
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
                          Lưu địa chỉ
                        </button>
                      </div>
                    )}
                  </>
                )}
              </div>
            ) : (
              <div style={{ fontSize: '0.86rem', color: 'var(--slate-600)' }}>
                📍 Nhận trực tiếp tại quầy: <strong>{selectedBranch.name}</strong> ({selectedBranch.address}). Dự kiến có món sau ~{selectedBranch.prep_minutes} phút.
              </div>
            )}
          </section>

          {/* 3. Mã giảm giá & Đổi điểm thành viên có xác thực OTP */}
          <section className="card card-pad">
            <h2 style={{ margin: '0 0 12px', fontSize: '1.08rem', color: 'var(--slate-900)' }}>
              3. Mã ưu đãi (Coupon) & Đổi điểm thành viên
            </h2>

            <div className="field-group">
              <label className="field-label">Nhập mã giảm giá (tối đa 01 mã / đơn):</label>
              <div style={{ display: 'flex', gap: 8 }}>
                <input
                  className="input"
                  placeholder="VD: BAC10, VANG15, DEMO10, WELCOME20"
                  value={couponInput}
                  onChange={(e) => setCouponInput(e.target.value.toUpperCase())}
                />
                {couponInput && (
                  <button
                    type="button"
                    className="btn btn-outline btn-sm"
                    onClick={() => setCouponInput('')}
                  >
                    Bỏ mã
                  </button>
                )}
              </div>
              <div style={{ display: 'flex', flexWrap: 'wrap', gap: 6, marginTop: 6 }}>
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
                      🏷️ {cp.code}
                    </button>
                  ))}
              </div>
            </div>

            {currentUser?.customer && (
              <div
                style={{
                  marginTop: 14,
                  padding: 12,
                  borderRadius: 10,
                  background: 'var(--amber-50)',
                  border: '1px solid var(--amber-100)',
                }}
              >
                <div style={{ display: 'flex', justifyContent: 'space-between', flexWrap: 'wrap', gap: 6 }}>
                  <strong style={{ fontSize: '0.88rem', color: 'var(--slate-900)' }}>
                    🎁 Đổi điểm FreshMart (1 điểm = 500 ₫ • Tối đa 20% tiền hàng sau giảm)
                  </strong>
                  <span style={{ fontSize: '0.8rem', color: 'var(--amber-700)', fontWeight: 700 }}>
                    Trần đơn này: {quote.max_redeemable_points} điểm
                  </span>
                </div>

                <div style={{ display: 'flex', alignItems: 'center', gap: 12, marginTop: 8, flexWrap: 'wrap' }}>
                  <input
                    type="range"
                    min={0}
                    max={quote.max_redeemable_points}
                    value={Math.min(pointsToUse, quote.max_redeemable_points)}
                    onChange={(e) => {
                      setPointsToUse(Number.parseInt(e.target.value, 10) || 0)
                      setPointsProof(null)
                    }}
                    style={{ flex: 1, minWidth: 160 }}
                  />
                  <input
                    type="number"
                    className="input"
                    style={{ width: 90 }}
                    min={0}
                    max={quote.max_redeemable_points}
                    value={pointsToUse}
                    onChange={(e) => {
                      setPointsToUse(Math.max(0, Number.parseInt(e.target.value, 10) || 0))
                      setPointsProof(null)
                    }}
                  />
                  <span style={{ fontSize: '0.84rem', fontWeight: 700 }}>
                    = −{formatVnd(quote.points_vnd)}
                  </span>
                </div>

                {quote.points_used > 0 && (
                  <div
                    style={{
                      marginTop: 10,
                      display: 'flex',
                      flexWrap: 'wrap',
                      alignItems: 'center',
                      gap: 8,
                    }}
                  >
                    <input
                      className="input"
                      style={{ width: 140 }}
                      placeholder="OTP điểm (123456)"
                      value={pointsOtp}
                      onChange={(e) => setPointsOtp(e.target.value)}
                    />
                    <button
                      type="button"
                      className="btn btn-sm btn-amber"
                      onClick={() => {
                        const proof = verifyPointsRedemptionOtp(quote.quote_id, pointsOtp)
                        if (proof) {
                          setPointsProof(proof)
                          setVerifiedQuoteId(quote.quote_id)
                        }
                      }}
                    >
                      {effectiveProof ? '✓ Đã cấp points_proof' : 'Xác thực OTP đổi điểm (123456)'}
                    </button>
                    <span style={{ fontSize: '0.76rem', color: 'var(--slate-600)' }}>
                      POST /api/v1/me/points/verify
                    </span>
                  </div>
                )}
              </div>
            )}
          </section>

          {/* 4. Phương thức thanh toán & Ghi chú giao */}
          <section className="card card-pad">
            <h2 style={{ margin: '0 0 12px', fontSize: '1.08rem', color: 'var(--slate-900)' }}>
              4. Phương thức thanh toán
            </h2>

            <div className="grid-2" style={{ marginBottom: 12 }}>
              {(
                [
                  { code: 'COD', title: '💵 Tiền mặt khi nhận hàng (COD)', sub: 'Shipper thu đúng số phải trả khi giao' },
                  { code: 'BANK_QR', title: '🏦 Chuyển khoản VietQR động', sub: 'Xác nhận tự động theo mã tham chiếu đơn' },
                  { code: 'MOMO', title: '📱 Ví điện tử MoMo (Sandbox)', sub: 'Chuyển hướng cổng thanh toán thử nghiệm' },
                  { code: 'ZALOPAY', title: '💳 Ví ZaloPay / Thẻ nội địa', sub: 'Xác thực webhook 1 lần chống thu lặp' },
                ] as const
              ).map((pm) => (
                <label
                  key={pm.code}
                  style={{
                    border: '1px solid',
                    borderColor:
                      paymentMethod === pm.code ? 'var(--emerald-600)' : 'var(--slate-200)',
                    background:
                      paymentMethod === pm.code ? 'var(--emerald-50)' : '#fff',
                    borderRadius: 10,
                    padding: 11,
                    cursor: 'pointer',
                    display: 'flex',
                    gap: 8,
                    alignItems: 'flex-start',
                  }}
                >
                  <input
                    type="radio"
                    name="payment-method"
                    checked={paymentMethod === pm.code}
                    onChange={() => setPaymentMethod(pm.code)}
                    style={{ marginTop: 4 }}
                  />
                  <div>
                    <div style={{ fontWeight: 700, fontSize: '0.86rem' }}>{pm.title}</div>
                    <div style={{ fontSize: '0.76rem', color: 'var(--slate-500)' }}>{pm.sub}</div>
                  </div>
                </label>
              ))}
            </div>

            <div className="field-group" style={{ marginBottom: 0 }}>
              <label className="field-label">Ghi chú giao nhận cho Shipper:</label>
              <input
                className="input"
                placeholder="VD: Giao tại quầy lễ tân tầng trệt, gọi điện khi tới..."
                value={customerNote}
                onChange={(e) => setCustomerNote(e.target.value)}
              />
            </div>
          </section>
        </div>

        {/* Cột phải: Bảng tính Báo giá (Quote) chuẩn trang 10 & 12 đặc tả */}
        <aside className="card card-pad" style={{ position: 'sticky', top: 116 }}>
          <h2 style={{ margin: '0 0 4px', fontSize: '1.14rem', color: 'var(--slate-900)' }}>
            Chi tiết Báo giá (Server Quote)
          </h2>
          <div style={{ fontSize: '0.76rem', color: 'var(--slate-500)', marginBottom: 14 }}>
            Tính bằng VND nguyên theo thứ tự: Giá niêm yết → Giờ vàng → Mã khách → Đổi điểm → Phí giao.
          </div>

          {quote.warnings.length > 0 && (
            <div
              style={{
                background: 'var(--amber-50)',
                border: '1px solid var(--amber-500)',
                borderRadius: 9,
                padding: 10,
                fontSize: '0.8rem',
                color: 'var(--amber-700)',
                marginBottom: 12,
              }}
            >
              {quote.warnings.map((w) => (
                <div key={w}>• {w}</div>
              ))}
            </div>
          )}

          <div
            style={{
              display: 'flex',
              flexDirection: 'column',
              gap: 9,
              fontSize: '0.89rem',
              borderBottom: '1px dashed var(--slate-300)',
              paddingBottom: 12,
              marginBottom: 12,
            }}
          >
            <div style={{ display: 'flex', justifyContent: 'space-between' }}>
              <span>Tổng giá niêm yết</span>
              <strong>{formatVnd(quote.subtotal_vnd)}</strong>
            </div>

            {quote.auto_discount_vnd > 0 && (
              <div style={{ display: 'flex', justifyContent: 'space-between', color: 'var(--emerald-700)' }}>
                <span>Giảm tự động theo giờ vàng</span>
                <strong>−{formatVnd(quote.auto_discount_vnd)}</strong>
              </div>
            )}

            {quote.coupon_discount_vnd > 0 && (
              <div style={{ display: 'flex', justifyContent: 'space-between', color: 'var(--emerald-700)' }}>
                <span>Mã giảm giá ({quote.coupon_code})</span>
                <strong>−{formatVnd(quote.coupon_discount_vnd)}</strong>
              </div>
            )}

            {quote.points_vnd > 0 && (
              <div style={{ display: 'flex', justifyContent: 'space-between', color: 'var(--amber-700)' }}>
                <span>Đổi {quote.points_used} điểm thưởng</span>
                <strong>−{formatVnd(quote.points_vnd)}</strong>
              </div>
            )}

            <div style={{ display: 'flex', justifyContent: 'space-between' }}>
              <span>Phí giao hàng gốc</span>
              <span>{formatVnd(quote.shipping_vnd)}</span>
            </div>

            {quote.ship_discount_vnd > 0 && (
              <div style={{ display: 'flex', justifyContent: 'space-between', color: 'var(--emerald-700)' }}>
                <span>Hỗ trợ phí giao hàng</span>
                <strong>−{formatVnd(quote.ship_discount_vnd)}</strong>
              </div>
            )}
          </div>

          <div
            style={{
              display: 'flex',
              justifyContent: 'space-between',
              alignItems: 'baseline',
              marginBottom: 6,
            }}
          >
            <span style={{ fontWeight: 700, fontSize: '1rem', color: 'var(--slate-900)' }}>
              Khách phải trả
            </span>
            <span style={{ fontWeight: 800, fontSize: '1.42rem', color: 'var(--emerald-700)' }}>
              {formatVnd(quote.total_vnd)}
            </span>
          </div>

          <div style={{ fontSize: '0.79rem', color: 'var(--slate-500)', marginBottom: 14 }}>
            ✨ Dự kiến tích thêm <strong>+{quote.estimated_points_earned} điểm</strong> khi đơn hoàn tất.
          </div>

          <div
            style={{
              background: 'var(--slate-50)',
              border: '1px solid var(--slate-200)',
              borderRadius: 8,
              padding: '8px 10px',
              fontSize: '0.74rem',
              color: 'var(--slate-600)',
              marginBottom: 14,
            }}
          >
            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
              <strong>Idempotency-Key (Chống lặp A09):</strong>
              <button
                type="button"
                onClick={() => setIdempotencyKey(generateUuid())}
                style={{
                  border: 'none',
                  background: 'transparent',
                  color: 'var(--blue-600)',
                  fontSize: '0.74rem',
                  fontWeight: 700,
                  padding: 0,
                }}
              >
                Sinh khóa mới
              </button>
            </div>
            <code style={{ fontSize: '0.71rem', wordBreak: 'break-all' }}>{idempotencyKey}</code>
          </div>

          <button
            type="button"
            className="btn btn-lg btn-primary"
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
            Xác nhận đặt đơn • {formatVnd(quote.total_vnd)}
          </button>
        </aside>
      </div>
    </div>
  )
}
