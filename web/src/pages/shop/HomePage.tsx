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
import { formatDateVn, formatVnd } from '../../utils/format'
import { AppLink, CategoryIcon, TierBadge } from '../../ui/atoms/Primitives'
import { ProductCard } from '../../ui/molecules/Controls'
import { ProductDetailModal } from '../../ui/organisms/ModalsAndDrawers'

function CategoryImage({ src, icon }: { src?: string; icon: string }) {
  return src ? <img src={src} loading="lazy" alt="" /> : <CategoryIcon name={icon} size={18} />
}
export function HomePage() {
  const { db, currentUser, selectedBranch, branchSkus, setIsBranchModalOpen } = useStore()
  const [detailId, setDetailId] = useState<string | null>(null)
  const detailSku = branchSkus.find((item) => String(item.id) === detailId) ?? null

  const heroBanner = db.banners.find((b) => b.placement === 'hero' && b.status === 'active')
  const promoSkus = branchSkus.filter((s) => s.price_vnd < s.default_price_vnd)
  const publishedPosts = db.posts.filter((p) => p.status === 'published').slice(0, 3)

  if (!selectedBranch.id)
    return (
      <main className="page-shell">
        <section className="card card-pad live-form">
          <h1>Chưa có cửa hàng đang hoạt động</h1>
          <p>Sản phẩm sẽ hiển thị khi có chi nhánh mở bán.</p>
          <AppLink className="btn btn-primary" to="/tai-khoan">
            Tài khoản
          </AppLink>
        </section>
      </main>
    )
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
            <div
              style={{
                display: 'flex',
                alignItems: 'center',
                gap: 8,
                marginBottom: 12,
                flexWrap: 'wrap',
              }}
            >
              <span className="badge badge-emerald">{heroBanner?.badge ?? 'FRESHMART 24/7'}</span>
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
              {heroBanner?.title ?? 'Sản phẩm tại cửa hàng'}
            </h1>
            <p style={{ margin: 0, color: 'var(--ink-600)', fontSize: '0.92rem', maxWidth: 560 }}>
              {heroBanner?.subtitle}
            </p>
          </div>

          {heroBanner?.image_path && (
            <img
              fetchPriority="high"
              src={heroBanner.image_path}
              alt={heroBanner.title}
              style={{ maxWidth: '100%', maxHeight: 220, objectFit: 'contain' }}
            />
          )}
          <div style={{ display: 'flex', flexWrap: 'wrap', gap: 10 }}>
            <AppLink
              to={
                heroBanner?.target_url && /^\/[a-z0-9-]+([/?].*)?$/.test(heroBanner.target_url)
                  ? heroBanner.target_url
                  : '/san-pham'
              }
              className="btn btn-lg btn-primary"
            >
              <ShoppingBag size={16} />
              <span>Mua sắm ngay</span>
            </AppLink>
          </div>
        </div>

        <div className="retail-hero-secondary">
          <div>
            <div
              style={{
                display: 'flex',
                justifyContent: 'space-between',
                alignItems: 'center',
                gap: 8,
                marginBottom: 10,
              }}
            >
              <span
                style={{
                  fontSize: '0.76rem',
                  fontWeight: 700,
                  color: 'var(--ink-500)',
                  textTransform: 'uppercase',
                  letterSpacing: '0.04em',
                }}
              >
                Quyền lợi thành viên
              </span>
              {currentUser?.customer?.membership?.tier && (
                <TierBadge tier={currentUser.customer.membership.tier.code} />
              )}
            </div>

            <h2 style={{ margin: '0 0 6px', fontSize: '1.12rem', color: 'var(--ink-900)' }}>
              {currentUser?.customer ? currentUser.display_name : 'Tích điểm toàn chuỗi FreshMart'}
            </h2>
            <p style={{ margin: 0, fontSize: '0.84rem', color: 'var(--ink-600)' }}>
              {currentUser?.customer
                ? `Số dư khả dụng: ${Math.max(0, currentUser.customer.loyalty.points_balance - currentUser.customer.loyalty.reserved_points)} điểm (đang giữ ${currentUser.customer.loyalty.reserved_points} điểm).`
                : 'Tích điểm khi mua sắm, dùng điểm để giảm giá cho đơn tiếp theo.'}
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
            <div
              style={{
                display: 'flex',
                alignItems: 'center',
                gap: 6,
                color: 'var(--ink-900)',
                fontWeight: 600,
              }}
            >
              <TicketPercent size={14} style={{ color: 'var(--brand)' }} />
              <span>Nhập mã ưu đãi khi thanh toán</span>
            </div>
            <div
              className="tabular"
              style={{ display: 'flex', alignItems: 'center', gap: 6, color: 'var(--ink-600)' }}
            >
              <Truck size={14} />
              <span>Phí giao {formatVnd(selectedBranch.fee_vnd)}</span>
            </div>
          </div>

          <div style={{ display: 'flex', gap: 8, flexWrap: 'wrap' }}>
            <AppLink to="/tai-khoan" className="btn btn-sm btn-outline">
              Ví điểm của tôi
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
      {db.banners
        .filter((b) => b.placement === 'promo_strip' && b.status === 'active')
        .map((b) => (
          <AppLink
            key={b.id}
            className="card card-pad live-row"
            to={/^\/[a-z0-9-]+([/?].*)?$/.test(b.target_url) ? b.target_url : '/san-pham?promo=1'}
          >
            {b.image_path && (
              <img
                width={86}
                height={54}
                style={{ objectFit: 'cover', borderRadius: 8 }}
                loading="lazy"
                src={b.image_path}
                alt=""
              />
            )}
            <strong>{b.title}</strong>
            <span>{b.subtitle}</span>
            <ArrowRight size={18} />
          </AppLink>
        ))}

      <section className="section-block">
        <div className="section-head">
          <div>
            <h2 className="section-title">Mua theo ngành hàng</h2>
            <p className="section-sub">
              Hàng có tại <strong>{selectedBranch.name}</strong>
            </p>
          </div>
          <AppLink to="/san-pham" className="btn btn-sm btn-outline">
            <span>Tất cả sản phẩm ({branchSkus.length})</span>
            <ArrowRight size={14} />
          </AppLink>
        </div>

        <div className="grid-categories">
          {db.categories.map((cat) => (
            <AppLink key={cat.id} to={`/san-pham?category=${cat.id}`} className="category-tile">
              <span className="category-icon-box">
                <CategoryImage
                  src={
                    branchSkus.find((s) => s.category_ids.includes(cat.id))?.product.images[0]
                      ?.file_path
                  }
                  icon={cat.icon}
                />
              </span>
              <div style={{ minWidth: 0 }}>
                <div style={{ fontWeight: 600, fontSize: '0.88rem', color: 'var(--ink-900)' }}>
                  {cat.name}
                </div>
                <div style={{ fontSize: '0.75rem', color: 'var(--ink-500)' }}>
                  {branchSkus.filter((s) => s.category_ids.includes(cat.id)).length} sản phẩm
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
                Áp dụng tự động theo khung giờ và có thể kết hợp thêm mã thành viên ở bước thanh
                toán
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
                onOpenDetail={(item) => setDetailId(String(item.id))}
              />
            ))}
          </div>
        </section>
      )}

      {/* Kệ hàng phổ biến */}
      <section className="section-block">
        <div className="section-head">
          <div>
            <h2 className="section-title">Sản phẩm tại cửa hàng</h2>
            <p className="section-sub">
              {branchSkus.length ? selectedBranch.name : 'Chưa có sản phẩm tại cửa hàng này.'}
            </p>
          </div>
        </div>

        <div className="grid-products">
          {branchSkus.slice(0, 8).map((sku) => (
            <ProductCard
              key={sku.id}
              sku={sku}
              onOpenDetail={(item) => setDetailId(String(item.id))}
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
              <div
                style={{ padding: 16, display: 'flex', flexDirection: 'column', gap: 8, flex: 1 }}
              >
                <div
                  style={{
                    display: 'flex',
                    justifyContent: 'space-between',
                    alignItems: 'center',
                    fontSize: '0.75rem',
                    color: 'var(--ink-500)',
                  }}
                >
                  <span className="badge badge-slate">{post.category.name}</span>
                  <span style={{ display: 'inline-flex', alignItems: 'center', gap: 4 }}>
                    <Calendar size={12} />
                    {formatDateVn(post.published_at)}
                  </span>
                </div>
                <h3
                  style={{
                    margin: 0,
                    fontSize: '0.97rem',
                    color: 'var(--ink-900)',
                    lineHeight: 1.4,
                  }}
                >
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

      <ProductDetailModal sku={detailSku} onClose={() => setDetailId(null)} />
    </div>
  )
}
