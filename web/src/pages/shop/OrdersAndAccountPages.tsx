import { RefreshCw, RotateCcw, Truck, X } from 'lucide-react'
import { useState } from 'react'
import { remainingQty } from '../../services/orderRules'
import { useStore } from '../../state/storeContext'
import type { CustomerOrder } from '../../types/domain'
import { formatDateTimeVn, formatVnd } from '../../utils/format'
import { AppLink, EmptyState, OrderStateBadge } from '../../ui/atoms/Primitives'

const paymentLabel = (method: CustomerOrder['payment_method']) =>
  ({
    LOCAL: 'Giả lập',
    MOMO: 'MoMo · Mô phỏng',
    ZALOPAY: 'ZaloPay · Mô phỏng',
    BANK_SANDBOX: 'Ngân hàng · Mô phỏng',
    CARD_SANDBOX: 'Thẻ · Mô phỏng',
    BANK_QR: 'Chuyển khoản',
    COD: 'Khi nhận hàng',
  })[method]

export function OrdersPage({ orderId }: { orderId?: string }) {
  const {
    db,
    currentUser,
    cancelCustomerOrder,
    reorderPastOrder,
    submitReturnRequest,
    pushToast,
    mutate,
  } = useStore()
  const [returnTarget, setReturnTarget] = useState<CustomerOrder | null>(null)
  const [proof, setProof] = useState<File>()
  const [returnReason, setReturnReason] = useState('')

  const myOrders = currentUser?.customer
    ? db.orders.filter((o) => o.customer_id === currentUser.customer?.id)
    : db.orders

  const selectedOrder = orderId
    ? (db.orders.find((o) => o.id === orderId) ?? null)
    : (myOrders[0] ?? null)

  if (myOrders.length === 0) {
    return (
      <div className="page-shell">
        <EmptyState
          title="Chưa có đơn hàng nào"
          description="Lịch sử đặt hàng và trạng thái giao nhận của bạn sẽ hiển thị tại đây."
          action={
            <AppLink to="/san-pham" className="btn btn-primary btn-sm">
              Khám phá sản phẩm
            </AppLink>
          }
        />
      </div>
    )
  }

  return (
    <div className="page-shell">
      <div className="section-head">
        <div>
          <h1 className="section-title">Đơn hàng của tôi</h1>
          <p className="section-sub">
            Theo dõi trạng thái chuẩn bị món, thông tin nhân viên giao và yêu cầu đổi trả sau mua
          </p>
        </div>
      </div>

      <div className="orders-layout">
        {/* Cột trái: Danh sách đơn */}
        <div style={{ display: 'flex', flexDirection: 'column', gap: 10 }}>
          {myOrders.map((ord) => {
            const active = selectedOrder?.id === ord.id
            return (
              <AppLink
                key={ord.id}
                to={`/don-hang/${ord.id}`}
                className="card"
                style={{
                  padding: '14px 16px',
                  borderColor: active ? 'var(--brand)' : 'var(--border)',
                  background: active ? 'var(--brand-soft)' : 'var(--bg-surface)',
                }}
              >
                <div
                  style={{
                    display: 'flex',
                    justifyContent: 'space-between',
                    gap: 8,
                    flexWrap: 'wrap',
                    alignItems: 'center',
                  }}
                >
                  <strong
                    className="tabular"
                    style={{ color: 'var(--ink-900)', fontSize: '0.9rem' }}
                  >
                    #{ord.number}
                  </strong>
                  <OrderStateBadge state={ord.state} />
                </div>
                <div style={{ fontSize: '0.8rem', color: 'var(--ink-500)', marginTop: 4 }}>
                  {ord.branch_name} · {formatDateTimeVn(ord.placed_at)}
                </div>
                <div
                  className="tabular"
                  style={{
                    display: 'flex',
                    justifyContent: 'space-between',
                    marginTop: 8,
                    fontSize: '0.86rem',
                  }}
                >
                  <span style={{ color: 'var(--ink-600)' }}>
                    {ord.items.length} sản phẩm · {paymentLabel(ord.payment_method)}
                  </span>
                  <strong style={{ color: 'var(--ink-900)' }}>{formatVnd(ord.total_vnd)}</strong>
                </div>
              </AppLink>
            )
          })}
        </div>

        {/* Cột phải: Chi tiết đơn */}
        {selectedOrder && (
          <div
            className="card card-pad"
            style={{ display: 'flex', flexDirection: 'column', gap: 16 }}
          >
            <div
              style={{
                display: 'flex',
                justifyContent: 'space-between',
                alignItems: 'flex-start',
                flexWrap: 'wrap',
                gap: 8,
              }}
            >
              <div>
                <h2
                  className="tabular"
                  style={{ margin: 0, fontSize: '1.14rem', color: 'var(--ink-900)' }}
                >
                  Đơn hàng #{selectedOrder.number}
                </h2>
                <div style={{ fontSize: '0.81rem', color: 'var(--ink-500)', marginTop: 2 }}>
                  {selectedOrder.branch_name} · Đặt lúc {formatDateTimeVn(selectedOrder.placed_at)}
                </div>
              </div>
              <OrderStateBadge state={selectedOrder.state} />
            </div>

            {selectedOrder.delivery && (
              <div
                className="tabular"
                style={{
                  background: 'var(--brand-soft)',
                  border: '1px solid var(--brand-border)',
                  borderRadius: 'var(--radius-sm)',
                  padding: '12px 14px',
                  fontSize: '0.84rem',
                }}
              >
                <div
                  style={{
                    fontWeight: 600,
                    color: 'var(--brand)',
                    display: 'flex',
                    alignItems: 'center',
                    gap: 6,
                  }}
                >
                  <Truck size={15} />
                  <div>
                    Giao hàng ·{' '}
                    {(
                      {
                        offered: 'Đang tìm người giao',
                        assigned: 'Đã nhận chuyến',
                        picked_up: 'Đang giao',
                        delivered: 'Đã giao',
                        review: 'Chờ xác minh',
                        returning: 'Đang trả về',
                        returned: 'Đã trả hàng',
                        failed: 'Giao gặp sự cố',
                        pending: 'Chờ chuẩn bị',
                        cancelled: 'Đã hủy',
                      } as Record<string, string>
                    )[selectedOrder.delivery.status] ?? selectedOrder.delivery.status}
                    {selectedOrder.delivery.delivery_otp && (
                      <p>
                        <strong>Mã nhận hàng {selectedOrder.delivery.delivery_otp}</strong> · Chỉ
                        đọc mã khi đã nhận đủ hàng. Tải lại để xem mã mới nếu hết hạn.
                      </p>
                    )}
                  </div>
                </div>
              </div>
            )}

            <div>
              <strong
                style={{
                  fontSize: '0.86rem',
                  color: 'var(--ink-900)',
                  display: 'block',
                  marginBottom: 8,
                }}
              >
                Sản phẩm trong đơn
              </strong>
              <div style={{ display: 'flex', flexDirection: 'column' }}>
                {selectedOrder.items.map((item) => (
                  <div
                    key={item.id}
                    className="tabular"
                    style={{
                      display: 'flex',
                      justifyContent: 'space-between',
                      fontSize: '0.86rem',
                      padding: '9px 0',
                      borderBottom: '1px solid var(--bg-subtle)',
                    }}
                  >
                    <div>
                      <span style={{ fontWeight: 600, color: 'var(--ink-900)' }}>{item.name}</span>{' '}
                      × {Number(item.qty)} {item.unit.toLowerCase()}{' '}
                      {item.note && ' · ' + item.note}
                      {item.returned_qty > 0 && (
                        <span className="badge badge-amber" style={{ marginLeft: 8 }}>
                          Đã yêu cầu trả {item.returned_qty}
                        </span>
                      )}
                      {item.discount_vnd > 0 && (
                        <div style={{ fontSize: '0.76rem', color: 'var(--brand)', marginTop: 2 }}>
                          Đã giảm ưu đãi & điểm: −{formatVnd(item.discount_vnd)}
                        </div>
                      )}
                    </div>
                    <strong style={{ color: 'var(--ink-900)' }}>
                      {formatVnd(item.line_total_vnd)}
                    </strong>
                  </div>
                ))}
              </div>
            </div>

            <div
              className="tabular"
              style={{
                background: 'var(--bg-subtle)',
                padding: '12px 14px',
                borderRadius: 'var(--radius-sm)',
                fontSize: '0.85rem',
                display: 'flex',
                flexDirection: 'column',
                gap: 5,
              }}
            >
              <div style={{ display: 'flex', justifyContent: 'space-between' }}>
                <span style={{ color: 'var(--ink-600)' }}>Tổng tiền hàng niêm yết</span>
                <span>{formatVnd(selectedOrder.subtotal_vnd)}</span>
              </div>
              <div
                style={{ display: 'flex', justifyContent: 'space-between', color: 'var(--brand)' }}
              >
                <span>Giảm giá</span>
                <span>−{formatVnd(selectedOrder.discount_total_vnd)}</span>
              </div>
              <div style={{ display: 'flex', justifyContent: 'space-between' }}>
                <span style={{ color: 'var(--ink-600)' }}>Phí giao hàng</span>
                <span>{formatVnd(selectedOrder.shipping_fee_vnd)}</span>
              </div>
              <div
                style={{
                  display: 'flex',
                  justifyContent: 'space-between',
                  fontWeight: 700,
                  fontSize: '0.98rem',
                  color: 'var(--ink-900)',
                  marginTop: 4,
                  paddingTop: 6,
                  borderTop: '1px solid var(--border)',
                }}
              >
                <span>
                  Tổng thanh toán (
                  {paymentLabel(selectedOrder.payment_method)}{' '}
                  · {selectedOrder.payment_status === 'paid' ? 'Đã thu' : 'Chưa thu'})
                </span>
                <span>{formatVnd(selectedOrder.total_vnd)}</span>
              </div>
            </div>

            <div>
              <strong
                style={{
                  fontSize: '0.86rem',
                  color: 'var(--ink-900)',
                  display: 'block',
                  marginBottom: 10,
                }}
              >
                Tiến trình xử lý
              </strong>
              <div
                style={{
                  borderLeft: '2px solid var(--border-strong)',
                  paddingLeft: 14,
                  display: 'flex',
                  flexDirection: 'column',
                  gap: 12,
                }}
              >
                {selectedOrder.timeline.map((ev) => (
                  <div key={ev.id} style={{ fontSize: '0.82rem' }}>
                    <div style={{ display: 'flex', justifyContent: 'space-between', gap: 8 }}>
                      <strong style={{ color: 'var(--ink-900)' }}>
                        <OrderStateBadge state={ev.state} />
                      </strong>
                      <span className="tabular" style={{ color: 'var(--ink-400)' }}>
                        {formatDateTimeVn(ev.created_at)}
                      </span>
                    </div>
                    <div style={{ color: 'var(--ink-700)', marginTop: 2 }}>{ev.note}</div>
                    <div style={{ fontSize: '0.75rem', color: 'var(--ink-400)', marginTop: 1 }}>
                      {ev.actor_name}
                    </div>
                  </div>
                ))}
              </div>
            </div>

            {selectedOrder.packed_at && (
              <p>Đã đóng gói lúc {formatDateTimeVn(selectedOrder.packed_at)}</p>
            )}
            {selectedOrder.refunds?.map((refund) => (
              <p key={refund.id}>
                <strong>Hoàn tiền #{refund.id} · {formatVnd(Number(refund.amount))}</strong>{' '}
                {refund.status === 'succeeded'
                  ? 'Đã hoàn'
                  : refund.status === 'pending' ? 'Đang xử lý' : 'Chưa hoàn thành'}
                {refund.completed_at && ' · ' + formatDateTimeVn(refund.completed_at)}
              </p>
            ))}
            {selectedOrder.return_cases?.map((c) => (
              <p key={c.return_number}>
                {c.return_number} · {c.reason} ·{' '}
                {(
                  {
                    requested: 'Chờ duyệt',
                    completed: 'Đã nhận hàng trả',
                    rejected: 'Đã từ chối',
                  } as Record<string, string>
                )[c.status] ?? c.status}
              </p>
            ))}
            <section className="card card-pad">
              <strong>Hỗ trợ đơn hàng</strong>
              {selectedOrder.support_requests?.map((q) => (
                <div key={q.id}>
                  <p>{q.message}</p>
                  <p>{q.reply ? 'Cửa hàng trả lời · ' + q.reply : 'Đang chờ cửa hàng trả lời'}</p>
                </div>
              ))}
              {!selectedOrder.support_requests?.some((q) => !q.reply) && (
                <form
                  className="live-form"
                  onSubmit={async (e) => {
                    e.preventDefault()
                    const form = e.currentTarget
                    if (
                      await mutate(
                        'orders/' + selectedOrder.id + '/support',
                        { method: 'POST', body: { message: new FormData(form).get('message') } },
                        'Đã gửi yêu cầu hỗ trợ',
                      )
                    )
                      form.reset()
                  }}
                >
                  <textarea
                    aria-label="Nội dung hỗ trợ"
                    name="message"
                    required
                    maxLength={500}
                    className="textarea"
                    placeholder="Bạn cần cửa hàng hỗ trợ điều gì?"
                  />
                  <button className="btn btn-outline">Gửi yêu cầu hỗ trợ</button>
                </form>
              )}
            </section>
            <div style={{ display: 'flex', flexWrap: 'wrap', gap: 8, paddingTop: 4 }}>
              <button
                type="button"
                className="btn btn-sm btn-primary"
                onClick={() => reorderPastOrder(selectedOrder.id)}
              >
                <RefreshCw size={13} />
                <span>Đặt lại đơn này</span>
              </button>

              {(selectedOrder.state === 'PENDING_PAYMENT' || selectedOrder.state === 'PLACED') && (
                <button
                  type="button"
                  className="btn btn-sm btn-danger"
                  onClick={() =>
                    cancelCustomerOrder(
                      selectedOrder.id,
                      'Khách yêu cầu hủy trước khi cửa hàng xác nhận',
                    )
                  }
                >
                  Hủy đơn hàng
                </button>
              )}

              {selectedOrder.state === 'COMPLETED' && (
                <button
                  type="button"
                  className="btn btn-sm btn-outline"
                  onClick={() => {
                    setReturnReason('')
                    setProof(undefined)
                    setReturnTarget(selectedOrder)
                  }}
                >
                  <RotateCcw size={13} />
                  <span>Yêu cầu đổi / trả hàng</span>
                </button>
              )}
            </div>
          </div>
        )}
      </div>

      {returnTarget && (
        <div className="overlay-backdrop" onClick={() => setReturnTarget(null)}>
          <form
            className="modal-panel"
            onClick={(e) => e.stopPropagation()}
            onSubmit={async (e) => {
              e.preventDefault()
              const form = new FormData(e.currentTarget)
              const lines = returnTarget.items
                .map((item) => ({ orderItemId: item.id, qty: Number(form.get(item.id)) }))
                .filter((line) => line.qty > 0)
              if (!lines.length) {
                pushToast('error', 'Hãy chọn ít nhất một mặt hàng để trả.')
                return
              }
              if (
                await submitReturnRequest({
                  orderId: returnTarget.id,
                  proof,
                  reason: returnReason,
                  lines,
                })
              )
                setReturnTarget(null)
            }}
          >
            <div
              style={{
                display: 'flex',
                justifyContent: 'space-between',
                alignItems: 'center',
                marginBottom: 8,
              }}
            >
              <h2 style={{ margin: 0, fontSize: '1.12rem', color: 'var(--ink-900)' }}>
                Yêu cầu trả hàng · #{returnTarget.number}
              </h2>
              <button
                type="button"
                className="btn btn-sm btn-ghost"
                onClick={() => setReturnTarget(null)}
              >
                <X size={16} />
              </button>
            </div>
            <p style={{ margin: '0 0 16px', fontSize: '0.84rem', color: 'var(--ink-600)' }}>
              Số tiền hoàn lại được tính theo đơn giá thực trả trên từng mặt hàng sau khi trừ ưu
              đãi.
            </p>

            <div style={{ display: 'flex', flexDirection: 'column', gap: 10, marginBottom: 14 }}>
              {returnTarget.items.map((item) => {
                const bought = Number(item.qty) || 0
                const remain = remainingQty(item, returnTarget.id, [])
                return (
                  <div
                    key={item.id}
                    className="tabular"
                    style={{
                      display: 'flex',
                      justifyContent: 'space-between',
                      alignItems: 'center',
                      gap: 12,
                      padding: '10px 12px',
                      border: '1px solid var(--border)',
                      borderRadius: 'var(--radius-sm)',
                    }}
                  >
                    <div style={{ fontSize: '0.85rem' }}>
                      <strong style={{ color: 'var(--ink-900)' }}>{item.name}</strong>
                      <div style={{ color: 'var(--ink-500)', fontSize: '0.78rem', marginTop: 2 }}>
                        Đã mua: {bought} · Có thể trả: {remain} · Thành tiền:{' '}
                        {formatVnd(item.line_total_vnd)}
                      </div>
                    </div>
                    <input
                      type="number"
                      className="input tabular"
                      style={{ width: 76 }}
                      min={0}
                      max={remain}
                      name={item.id}
                      aria-label={'Số lượng trả ' + item.name}
                      step={item.allows_fraction ? 0.001 : 1}
                      defaultValue={Math.min(1, remain)}
                    />
                  </div>
                )
              })}
            </div>

            <div className="field-group">
              <label className="field-label">
                Ảnh bằng chứng (tùy chọn, tối đa 5 MB)
                <input
                  className="input"
                  type="file"
                  accept="image/png,image/jpeg,image/webp"
                  onChange={(e) => setProof(e.target.files?.[0])}
                />
              </label>
              <label className="field-label">Lý do trả hàng</label>
              <input
                className="input"
                required
                value={returnReason}
                onChange={(e) => setReturnReason(e.target.value)}
              />
            </div>

            <div style={{ display: 'flex', justifyContent: 'flex-end', gap: 10 }}>
              <button
                type="button"
                className="btn btn-outline"
                onClick={() => setReturnTarget(null)}
              >
                Hủy bỏ
              </button>
              <button type="submit" className="btn btn-primary">
                Gửi yêu cầu trả hàng
              </button>
            </div>
          </form>
        </div>
      )}
    </div>
  )
}
