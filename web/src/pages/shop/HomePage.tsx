import { useState } from 'react'
import { useStore } from '../../state/storeContext'
import type { StorefrontSku } from '../../types/domain'
import { formatDateVn, formatVnd } from '../../utils/format'
import { navigateTo } from '../../utils/router'
import { AppLink, TierBadge } from '../../ui/atoms/Primitives'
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

  const loadSpecSampleCart74k = () => {
    clearCurrentCart()
    window.setTimeout(() => {
      setCartItemQuantity('120', 2, 'Hâm nóng kỹ theo đơn mẫu trang 10')
      setCartItemQuantity('121', 2, 'Ướp lạnh sẵn')
      pushToast(
        'success',
        'Đã nạp Giỏ hàng mẫu (2 Cơm Teriyaki + 2 Nước 500ml)',
        'Chuyển tới Thanh toán để áp mã BAC10 + đổi 16 điểm ra đúng 74.000đ!',
      )
      navigateTo('/thanh-toan')
    }, 30)
  }

  return (
    <div className="container">
      {!selectedBranch.online_enabled && (
        <div
          className="card card-pad"
          style={{
            marginTop: 16,
            background: 'var(--amber-50)',
            borderColor: 'var(--amber-500)',
            display: 'flex',
            flexWrap: 'wrap',
            alignItems: 'center',
            justifyContent: 'space-between',
            gap: 10,
          }}
        >
          <div>
            <strong style={{ color: 'var(--amber-700)' }}>
              ⚠️ {selectedBranch.name} hiện tạm ngưng nhận đơn trực tuyến
            </strong>
            <div style={{ fontSize: '0.85rem', color: 'var(--slate-700)' }}>
              {selectedBranch.pause_reason ?? 'Bạn vẫn có thể xem bảng giá hoặc đổi sang chi nhánh gần nhất đang mở.'}
            </div>
          </div>
          <button
            type="button"
            className="btn btn-sm btn-amber"
            onClick={() => setIsBranchModalOpen(true)}
          >
            Đổi cửa hàng khác
          </button>
        </div>
      )}

      {/* Hero Section */}
      <section className="hero-grid">
        <div className="hero-main">
          <div>
            <span
              className="badge"
              style={{
                background: 'rgba(255,255,255,0.2)',
                color: '#fff',
                marginBottom: 10,
              }}
            >
              ⚡ {heroBanner?.badge ?? 'FRESHMART 24/7'} • Đang phục vụ từ {selectedBranch.code}
            </span>
            <h1
              style={{
                margin: '0 0 10px',
                fontSize: 'clamp(1.45rem, 2.5vw, 2.05rem)',
                lineHeight: 1.22,
                color: '#fff',
              }}
            >
              {heroBanner?.title ?? 'Đồ ăn nóng hổi & Tiện ích 24/7 giao tận nơi chỉ 18 phút'}
            </h1>
            <p style={{ margin: 0, opacity: 0.92, fontSize: '0.94rem', maxWidth: 560 }}>
              {heroBanner?.subtitle}
            </p>
          </div>

          <div style={{ display: 'flex', flexWrap: 'wrap', gap: 10 }}>
            <AppLink to="/san-pham" className="btn btn-lg btn-amber">
              🍱 Đặt món ngay
            </AppLink>
            <button
              type="button"
              className="btn btn-lg"
              style={{
                background: 'rgba(255,255,255,0.16)',
                color: '#fff',
                borderColor: 'rgba(255,255,255,0.3)',
              }}
              onClick={loadSpecSampleCart74k}
            >
              ✨ Thử ngay Đơn mẫu 74.000đ (Đặc tả)
            </button>
          </div>
        </div>

        <div className="hero-side">
          <div>
            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', gap: 8 }}>
              <span
                className="badge"
                style={{ background: 'rgba(255,255,255,0.2)', color: '#fff' }}
              >
                CRM & LOYALTY TOÀN CHUỖI
              </span>
              {currentUser?.customer && (
                <TierBadge tier={currentUser.customer.membership.tier.code} />
              )}
            </div>
            <h2 style={{ margin: '10px 0 6px', fontSize: '1.25rem', color: '#fff' }}>
              {currentUser?.customer
                ? `Xin chào, ${currentUser.display_name}!`
                : 'Tích điểm tới 3% • 1 điểm = 500 ₫'}
            </h2>
            <p style={{ margin: 0, fontSize: '0.86rem', opacity: 0.92 }}>
              {currentUser?.customer
                ? `Ví điểm khả dụng: ${Math.max(0, currentUser.customer.loyalty.points_balance - currentUser.customer.loyalty.reserved_points)} điểm (đang giữ ${currentUser.customer.loyalty.reserved_points} điểm). Mã hạng Bạc: BAC10.`
                : 'Dùng chung hồ sơ thành viên Đồng / Bạc / Vàng trên Web, App và tại quầy POS toàn chuỗi.'}
            </p>
          </div>

          <div
            style={{
              background: 'rgba(0,0,0,0.2)',
              borderRadius: 12,
              padding: '10px 12px',
              fontSize: '0.81rem',
            }}
          >
            <div>🏪 {selectedBranch.name}</div>
            <div style={{ opacity: 0.9, marginTop: 2 }}>
              Phí giao {formatVnd(selectedBranch.fee_vnd)} (Giảm 5.000đ đơn từ 60.000đ) • Tối thiểu{' '}
              {formatVnd(selectedBranch.min_order_vnd)}
            </div>
          </div>

          <div style={{ display: 'flex', gap: 8, flexWrap: 'wrap' }}>
            <AppLink
              to="/tai-khoan"
              className="btn btn-sm"
              style={{ background: '#fff', color: '#78350f' }}
            >
              Ví điểm & Thiết bị
            </AppLink>
            <button
              type="button"
              className="btn btn-sm"
              style={{
                background: 'rgba(255,255,255,0.16)',
                color: '#fff',
                borderColor: 'rgba(255,255,255,0.28)',
              }}
              onClick={() => setIsBranchModalOpen(true)}
            >
              Đổi chi nhánh (Thử T02)
            </button>
          </div>
        </div>
      </section>

      {/* Danh mục ngành hàng */}
      <section className="section-block">
        <div className="section-head">
          <div>
            <h2 className="section-title">Danh mục tiện lợi 24/7</h2>
            <p className="section-sub">
              Tồn kho thực tế và giá hiển thị theo <strong>{selectedBranch.name}</strong>
            </p>
          </div>
          <AppLink to="/san-pham" className="btn btn-sm btn-outline">
            Xem toàn bộ ({branchSkus.length} SKU) →
          </AppLink>
        </div>

        <div
          style={{
            display: 'grid',
            gridTemplateColumns: 'repeat(auto-fit, minmax(180px, 1fr))',
            gap: 12,
          }}
        >
          {db.categories.map((cat) => (
            <AppLink
              key={cat.id}
              to={`/san-pham?category=${cat.id}`}
              className="card"
              style={{
                padding: '14px 16px',
                display: 'flex',
                alignItems: 'center',
                gap: 12,
              }}
            >
              <span style={{ fontSize: '1.75rem' }}>{cat.icon}</span>
              <div>
                <div style={{ fontWeight: 700, fontSize: '0.9rem', color: 'var(--slate-900)' }}>
                  {cat.name}
                </div>
                <div style={{ fontSize: '0.76rem', color: 'var(--slate-500)' }}>
                  {cat.children ? `${cat.children.length} nhóm con` : 'Sẵn hàng tại quầy'}
                </div>
              </div>
            </AppLink>
          ))}
        </div>
      </section>

      {/* Ưu đãi theo giờ & Khuyến mãi tại cửa hàng */}
      {promoSkus.length > 0 && (
        <section className="section-block">
          <div className="section-head">
            <div>
              <h2 className="section-title">🔥 Ưu đãi Giờ vàng & Giá tốt tại chi nhánh</h2>
              <p className="section-sub">
                Tự động áp mức giảm tốt nhất theo dòng, cộng dồn thêm mã thành viên khi thanh toán
              </p>
            </div>
            <AppLink to="/san-pham?promo=1" className="btn btn-sm btn-outline">
              Lọc món đang giảm →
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

      {/* Kệ hàng phổ biến tại chi nhánh */}
      <section className="section-block">
        <div className="section-head">
          <div>
            <h2 className="section-title">Kệ hàng nổi bật hôm nay</h2>
            <p className="section-sub">
              Kiểm soát hạn dùng theo lô FEFO • Quy cách bán nguyên đơn vị rõ ràng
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

      {/* Tin tức CMS & Hệ thống cửa hàng */}
      <section className="section-block">
        <div className="section-head">
          <div>
            <h2 className="section-title">Bản tin FreshMart & Cẩm nang ưu đãi</h2>
            <p className="section-sub">
              Quản trị nội dung động từ phân hệ CMS • Hỗ trợ bình luận & kiểm duyệt 1 cấp
            </p>
          </div>
          <AppLink to="/tin-tuc" className="btn btn-sm btn-outline">
            Tất cả bài viết →
          </AppLink>
        </div>

        <div className="grid-3">
          {publishedPosts.map((post) => (
            <article key={post.id} className="card" style={{ overflow: 'hidden', display: 'flex', flexDirection: 'column' }}>
              <img
                src={post.cover_path}
                alt={post.title}
                style={{ width: '100%', aspectRatio: '16 / 9', objectFit: 'cover' }}
              />
              <div style={{ padding: 15, display: 'flex', flexDirection: 'column', gap: 8, flex: 1 }}>
                <div style={{ display: 'flex', justifyContent: 'space-between', fontSize: '0.75rem', color: 'var(--slate-500)' }}>
                  <span className="badge badge-emerald">{post.category.name}</span>
                  <span>{formatDateVn(post.published_at)}</span>
                </div>
                <h3 style={{ margin: 0, fontSize: '0.98rem', color: 'var(--slate-900)' }}>
                  <AppLink to={`/tin-tuc/${post.slug}`}>{post.title}</AppLink>
                </h3>
                <p style={{ margin: 0, fontSize: '0.84rem', color: 'var(--slate-600)', flex: 1 }}>
                  {post.excerpt}
                </p>
                <AppLink
                  to={`/tin-tuc/${post.slug}`}
                  style={{ fontSize: '0.84rem', fontWeight: 700, color: 'var(--emerald-700)' }}
                >
                  Đọc chi tiết & bình luận ({post.comments.filter((c) => c.status === 'approved').length}) →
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
