import {
  AlertTriangle,
  ArrowRight,
  Calendar,
  MapPin,
  ShoppingBag,
  TicketPercent,
  Truck,
} from 'lucide-react'
import { useState } from 'react'
import { useStore } from '../../state/storeContext'
import type { StorefrontSku } from '../../types/domain'
import { formatDateVn, formatVnd } from '../../utils/format'
import { navigateTo } from '../../utils/router'
import { AppLink, CategoryIcon, TierBadge } from '../../ui/atoms/Primitives'
import { ProductCard } from '../../ui/molecules/Controls'
import { ProductDetailModal } from '../../ui/organisms/ModalsAndDrawers'

export function HomePage() {
  const {
    db,
    currentUser,
    selectedBranch,
    branchSkus,
    setIsBranchModalOpen,
    setCartItemQuantity,
    clearCurrentCart,
    pushToast,
  } = useStore()
  const [detailSku, setDetailSku] = useState<StorefrontSku | null>(null)

  const heroBanner =
    db.banners.find((b) => b.placement === 'hero' && b.status === 'active') ??
    db.banners[0]
  const promoSkus = branchSkus.filter((s) => s.price_vnd < s.default_price_vnd)
  const publishedPosts = db.posts
    .filter((p) => p.status === 'published')
    .slice(0, 3)

  const loadLunchComboPreset = () => {
    clearCurrentCart()
    window.setTimeout(() => {
      setCartItemQuantity('120', 2, 'Hâm nóng kỹ')
      setCartItemQuantity('121', 2, 'Ướp lạnh sẵn')
      pushToast(
        'success',
        'Đã thêm Combo Bữa Trưa vào giỏ',
        '2 Cơm gà Teriyaki + 2 Nước khoáng 500ml. Áp thêm mã BAC10 khi thanh toán.',
      )
      navigateTo('/thanh-toan')
    }, 30)
  }

  return (
    <div className="container" style={{ paddingBottom: 40 }}>
      {!selectedBranch.online_enabled && (
        <div
          className="card"
          style={{
            marginTop: 18,
            padding: '13px 16px',
            background: 'var(--warn-soft)',
            borderColor: 'var(--warn-border)',
            display: 'flex',
            flexWrap: 'wrap',
            alignItems: 'center',
            justifyContent: 'space-between',
            gap: 12,
          }}
        >
          <div style={{ display: 'flex', alignItems: 'center', gap: 10 }}>
            <AlertTriangle size={18} style={{ color: 'var(--warn)', flexShrink: 0 }} />
            <div>
              <strong style={{ color: 'var(--ink-900)', fontSize: '0.88rem' }}>
                {selectedBranch.name} tạm ngưng nhận đơn trực tuyến
              </strong>
              <div style={{ fontSize: '0.81rem', color: 'var(--ink-600)' }}>
                {selectedBranch.pause_reason ?? 'Vui lòng chọn cửa hàng gần nhất đang hoạt động.'}
              </div>
            </div>
          </div>
          <button
            type="button"
            className="btn btn-sm btn-outline"
            onClick={() => setIsBranchModalOpen(true)}
          >
            Chọn cửa hàng khác
          </button>
        </div>
      )}

      {/* Editorial & Grounded Retail Hero */}
      <section className="retail-hero">
        <div className="retail-hero-primary">
          <div>
            <div style={{ display: 'flex', alignItems: 'center', gap: 8, marginBottom: 12, flexWrap: 'wrap' }}>
              <span className="badge badge-emerald">
                {heroBanner?.badge ?? 'ƯU ĐÃI BỮA TRƯA'}
              </span>
              <span style={{ fontSize: '0.8rem', color: 'var(--ink-600)', fontWeight: 500 }}>
                Phục vụ từ {selectedBranch.name}
              </span>
            </div>

            <h1
              style={{
                margin: '0 0 10px',
                fontSize: 'clamp(1.45rem, 2.4vw, 1.95rem)',
                fontWeight: 800,
                lineHeight: 1.24,
                letterSpacing: '-0.025em',
                color: 'var(--ink-900)',
              }}
            >
              {heroBanner?.title ?? 'Bữa trưa nóng hổi & nhu yếu phẩm 24/7 giao tận nơi'}
            </h1>
            <p style={{ margin: 0, color: 'var(--ink-600)', fontSize: '0.92rem', maxWidth: 560 }}>
              {heroBanner?.subtitle}
            </p>
          </div>

          <div style={{ display: 'flex', flexWrap: 'wrap', gap: 10 }}>
            <AppLink to="/san-pham" className="btn btn-lg btn-primary">
              <ShoppingBag size={16} />
              <span>Xem thực đơn hôm nay</span>
            </AppLink>
            <button
              type="button"
              className="btn btn-lg btn-outline"
              onClick={loadLunchComboPreset}
            >
              <span>Đặt nhanh Combo Trưa 74.000₫</span>
              <ArrowRight size={15} />
            </button>
          </div>

          <div className="hero-metrics">
            <div>
              <div style={{ fontWeight: 700, fontSize: '0.9rem', color: 'var(--ink-900)' }}>
                18–25 phút
              </div>
              <div style={{ fontSize: '0.77rem', color: 'var(--ink-600)' }}>
                Giao nội bộ từ chi nhánh
              </div>
            </div>
            <div>
              <div style={{ fontWeight: 700, fontSize: '0.9rem', color: 'var(--ink-900)' }}>
                Chuẩn lô FEFO
              </div>
              <div style={{ fontSize: '0.77rem', color: 'var(--ink-600)' }}>
                Kiểm soát hạn dùng tự động
              </div>
            </div>
            <div>
              <div style={{ fontWeight: 700, fontSize: '0.9rem', color: 'var(--ink-900)' }}>
                1 điểm = 500₫
              </div>
              <div style={{ fontSize: '0.77rem', color: 'var(--ink-600)' }}>
                Tích & trừ trực tiếp trên đơn
              </div>
            </div>
          </div>
        </div>

        <div className="retail-hero-secondary">
          <div>
            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', gap: 8, marginBottom: 10 }}>
              <span style={{ fontSize: '0.76rem', fontWeight: 700, color: 'var(--ink-500)', textTransform: 'uppercase', letterSpacing: '0.04em' }}>
                Quyền lợi thành viên
              </span>
              {currentUser?.customer && (
                <TierBadge tier={currentUser.customer.membership.tier.code} />
              )}
            </div>

            <h2 style={{ margin: '0 0 6px', fontSize: '1.12rem', color: 'var(--ink-900)' }}>
              {currentUser?.customer
                ? currentUser.display_name
                : 'Tích điểm toàn chuỗi FreshMart'}
            </h2>
            <p style={{ margin: 0, fontSize: '0.84rem', color: 'var(--ink-600)' }}>
              {currentUser?.customer
                ? `Số dư khả dụng: ${Math.max(0, currentUser.customer.loyalty.points_balance - currentUser.customer.loyalty.reserved_points)} điểm (đang giữ ${currentUser.customer.loyalty.reserved_points} điểm).`
                : 'Đồng bộ điểm thưởng và hạng Đồng / Bạc / Vàng khi mua trên Web, App hoặc tại quầy.'}
            </p>
          </div>

          <div
            style={{
              background: 'var(--bg-subtle)',
              border: '1px solid var(--border)',
              borderRadius: 'var(--radius-sm)',
              padding: '11px 13px',
              fontSize: '0.81rem',
              display: 'flex',
              flexDirection: 'column',
              gap: 6,
            }}
          >
            <div style={{ display: 'flex', alignItems: 'center', gap: 6, color: 'var(--ink-900)', fontWeight: 600 }}>
              <TicketPercent size={14} style={{ color: 'var(--brand)' }} />
              <span>Mã ưu đãi tháng này: BAC10 · DEMO10</span>
            </div>
            <div className="tabular" style={{ display: 'flex', alignItems: 'center', gap: 6, color: 'var(--ink-600)' }}>
              <Truck size={14} />
              <span>
                Phí giao {formatVnd(selectedBranch.fee_vnd)} (hỗ trợ 5.000₫ cho đơn từ 60.000₫)
              </span>
            </div>
          </div>

          <div style={{ display: 'flex', gap: 8, flexWrap: 'wrap' }}>
            <AppLink to="/tai-khoan" className="btn btn-sm btn-outline">
              Ví điểm & Sổ địa chỉ
            </AppLink>
            <button
              type="button"
              className="btn btn-sm btn-ghost"
              onClick={() => setIsBranchModalOpen(true)}
            >
              <MapPin size={13} />
              <span>Đổi chi nhánh</span>
            </button>
          </div>
        </div>
      </section>

      {/* Danh mục ngành hàng */}
      <section className="section-block">
        <div className="section-head">
          <div>
            <h2 className="section-title">Ngành hàng phục vụ 24/7</h2>
            <p className="section-sub">
              Hiển thị tồn kho bán được tại <strong>{selectedBranch.name}</strong>
            </p>
          </div>
          <AppLink to="/san-pham" className="btn btn-sm btn-outline">
            <span>Tất cả sản phẩm ({branchSkus.length})</span>
            <ArrowRight size={14} />
          </AppLink>
        </div>

        <div className="grid-categories">
          {db.categories.map((cat) => (
            <AppLink
              key={cat.id}
              to={`/san-pham?category=${cat.id}`}
              className="category-tile"
            >
              <span className="category-icon-box">
                <CategoryIcon name={cat.icon} size={18} />
              </span>
              <div style={{ minWidth: 0 }}>
                <div style={{ fontWeight: 600, fontSize: '0.88rem', color: 'var(--ink-900)' }}>
                  {cat.name}
                </div>
                <div style={{ fontSize: '0.75rem', color: 'var(--ink-500)' }}>
                  {cat.children ? `${cat.children.length} nhóm hàng` : 'Sẵn sàng giao'}
                </div>
              </div>
            </AppLink>
          ))}
        </div>
      </section>

      {/* Ưu đãi theo khung giờ */}
      {promoSkus.length > 0 && (
        <section className="section-block">
          <div className="section-head">
            <div>
              <h2 className="section-title">Giá ưu đãi tại cửa hàng</h2>
              <p className="section-sub">
                Áp dụng tự động theo khung giờ và có thể kết hợp thêm mã thành viên ở bước thanh toán
              </p>
            </div>
            <AppLink to="/san-pham?promo=1" className="btn btn-sm btn-outline">
              <span>Xem các món đang giảm</span>
              <ArrowRight size={14} />
            </AppLink>
          </div>

          <div className="grid-products">
            {promoSkus.slice(0, 4).map((sku) => (
              <ProductCard
                key={sku.id}
                sku={sku}
                onOpenDetail={(item) => setDetailSku(item)}
              />
            ))}
          </div>
        </section>
      )}

      {/* Kệ hàng phổ biến */}
      <section className="section-block">
        <div className="section-head">
          <div>
            <h2 className="section-title">Gợi ý mua nhiều hôm nay</h2>
            <p className="section-sub">
              Món ăn chế biến mới mỗi sáng, đồ uống lạnh và nhu yếu phẩm đóng gói nguyên đơn vị
            </p>
          </div>
        </div>

        <div className="grid-products">
          {branchSkus.slice(0, 8).map((sku) => (
            <ProductCard
              key={sku.id}
              sku={sku}
              onOpenDetail={(item) => setDetailSku(item)}
            />
          ))}
        </div>
      </section>

      {/* Tin tức & Cẩm nang */}
      <section className="section-block" style={{ marginBottom: 12 }}>
        <div className="section-head">
          <div>
            <h2 className="section-title">Tin tức & Cẩm nang mua sắm</h2>
            <p className="section-sub">
              Thông tin thực đơn mới, chương trình thành viên và tiêu chuẩn an toàn thực phẩm
            </p>
          </div>
          <AppLink to="/tin-tuc" className="btn btn-sm btn-outline">
            <span>Xem tất cả bài viết</span>
            <ArrowRight size={14} />
          </AppLink>
        </div>

        <div className="grid-3">
          {publishedPosts.map((post) => (
            <article
              key={post.id}
              className="card"
              style={{ overflow: 'hidden', display: 'flex', flexDirection: 'column' }}
            >
              <AppLink to={`/tin-tuc/${post.slug}`}>
                <img
                  src={post.cover_path}
                  alt={post.title}
                  style={{
                    width: '100%',
                    aspectRatio: '16 / 9',
                    objectFit: 'cover',
                    borderBottom: '1px solid var(--border)',
                  }}
                />
              </AppLink>
              <div style={{ padding: 16, display: 'flex', flexDirection: 'column', gap: 8, flex: 1 }}>
                <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', fontSize: '0.75rem', color: 'var(--ink-500)' }}>
                  <span className="badge badge-slate">{post.category.name}</span>
                  <span style={{ display: 'inline-flex', alignItems: 'center', gap: 4 }}>
                    <Calendar size={12} />
                    {formatDateVn(post.published_at)}
                  </span>
                </div>
                <h3 style={{ margin: 0, fontSize: '0.97rem', color: 'var(--ink-900)', lineHeight: 1.4 }}>
                  <AppLink to={`/tin-tuc/${post.slug}`}>{post.title}</AppLink>
                </h3>
                <p style={{ margin: 0, fontSize: '0.84rem', color: 'var(--ink-600)', flex: 1 }}>
                  {post.excerpt}
                </p>
                <AppLink
                  to={`/tin-tuc/${post.slug}`}
                  style={{
                    fontSize: '0.83rem',
                    fontWeight: 600,
                    color: 'var(--brand)',
                    display: 'inline-flex',
                    alignItems: 'center',
                    gap: 4,
                    marginTop: 4,
                  }}
                >
                  <span>Đọc bài viết</span>
                  <ArrowRight size={13} />
                </AppLink>
              </div>
            </article>
          ))}
        </div>
      </section>

      <ProductDetailModal sku={detailSku} onClose={() => setDetailSku(null)} />
    </div>
  )
}
