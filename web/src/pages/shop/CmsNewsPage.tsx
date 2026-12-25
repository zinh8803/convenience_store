import {
  ArrowLeft,
  ArrowRight,
  Calendar,
  ChevronRight,
  CornerDownRight,
  MessageSquare,
  Plus,
  User,
} from 'lucide-react'
import { useState } from 'react'
import { getVisiblePostComments } from '../../services/storeGateway'
import { useStore } from '../../state/storeContext'
import { formatDateTimeVn, formatDateVn, formatVnd, parseAvailableQty } from '../../utils/format'
import { AppLink, EmptyState } from '../../ui/atoms/Primitives'

export function CmsNewsPage({ slug }: { slug?: string }) {
  const {
    db,
    currentUser,
    selectedBranch,
    branchSkus,
    currentCart,
    setCartItemQuantity,
    mutate,
    submitPostComment,
  } = useStore()
  const [selectedCatId, setSelectedCatId] = useState<string>('all')
  function report(id: string) {
    const reason = window.prompt('Lý do báo cáo bình luận')
    if (reason?.trim())
      void mutate(
        'comments/' + id + '/report',
        { method: 'POST', body: { reason } },
        'Đã gửi báo cáo',
      )
  }
  const [commentText, setCommentText] = useState('')
  const [replyToId, setReplyToId] = useState<string | null>(null)

  const publishedPosts = db.posts.filter((p) => p.status === 'published')

  if (slug) {
    const post = publishedPosts.find((p) => p.slug === slug)
    if (!post && !db.newsReady)
      return (
        <div role="status" className="page-shell">
          Đang tải bài viết…
        </div>
      )
    if (!post) {
      return (
        <div className="page-shell">
          <EmptyState
            title="Bài viết không tồn tại hoặc đã ngừng hiển thị"
            description="Nội dung bạn tìm kiếm hiện không còn công khai trên hệ thống."
            action={
              <AppLink to="/tin-tuc" className="btn btn-primary btn-sm">
                <ArrowLeft size={14} />
                <span>Quay lại Tin tức & Ưu đãi</span>
              </AppLink>
            }
          />
        </div>
      )
    }

    const visibleComments = getVisiblePostComments(post, currentUser)
    const rootComments = visibleComments.filter((c) => c.parent_id === null)
    const paragraphs = post.content
      .split(/\n\s*\n/)
      .map((p) => p.trim())
      .filter((p) => p.length > 0)

    const relatedPosts = publishedPosts.filter((p) => p.id !== post.id).slice(0, 3)
    const featuredSkus = post.featured_variant_ids?.length
      ? post.featured_variant_ids.flatMap((id) =>
          branchSkus.filter((s) => String(s.id) === String(id) && s.is_active_at_branch !== false),
        )
      : branchSkus.slice(0, 3)

    return (
      <div className="page-shell">
        <nav className="breadcrumb" aria-label="Đường dẫn">
          <AppLink to="/">Trang chủ</AppLink>
          <ChevronRight size={13} />
          <AppLink to="/tin-tuc">Tin tức & Ưu đãi</AppLink>
          <ChevronRight size={13} />
          <span style={{ color: 'var(--ink-800)', fontWeight: 500 }}>{post.category.name}</span>
        </nav>

        <div className="article-layout">
          {/* Cột đọc bài viết chính — Căn lề trái chuẩn với Header 1200px */}
          <div style={{ display: 'flex', flexDirection: 'column', gap: 24, minWidth: 0 }}>
            <article className="card" style={{ overflow: 'hidden' }}>
              <img
                src={post.cover_path}
                alt={post.title}
                style={{
                  width: '100%',
                  aspectRatio: '21 / 9',
                  objectFit: 'cover',
                  borderBottom: '1px solid var(--border)',
                }}
              />
              <div style={{ padding: '26px 28px 30px' }}>
                <div
                  style={{
                    display: 'flex',
                    gap: 14,
                    alignItems: 'center',
                    marginBottom: 14,
                    flexWrap: 'wrap',
                    fontSize: '0.8rem',
                    color: 'var(--ink-500)',
                  }}
                >
                  <span className="badge badge-emerald">{post.category.name}</span>
                  <span style={{ display: 'inline-flex', alignItems: 'center', gap: 5 }}>
                    <Calendar size={13} />
                    {formatDateVn(post.published_at)}
                  </span>
                  <span style={{ display: 'inline-flex', alignItems: 'center', gap: 5 }}>
                    <User size={13} />
                    {post.author.name}
                  </span>
                </div>

                <h1
                  style={{
                    margin: '0 0 16px',
                    fontSize: 'clamp(1.38rem, 2.2vw, 1.72rem)',
                    fontWeight: 800,
                    color: 'var(--ink-900)',
                    lineHeight: 1.32,
                    letterSpacing: '-0.02em',
                  }}
                >
                  {post.title}
                </h1>

                <p
                  style={{
                    margin: '0 0 22px',
                    paddingLeft: 14,
                    borderLeft: '3px solid var(--brand)',
                    fontWeight: 500,
                    fontSize: '0.96rem',
                    color: 'var(--ink-700)',
                    lineHeight: 1.65,
                  }}
                >
                  {post.excerpt}
                </p>

                <div className="article-prose">
                  {paragraphs.map((paragraph, index) => (
                    <p key={index}>{paragraph}</p>
                  ))}
                </div>
              </div>
            </article>

            {/* Khu vực Bình luận 1 cấp */}
            <section className="card card-pad">
              <div style={{ display: 'flex', alignItems: 'center', gap: 8, marginBottom: 4 }}>
                <MessageSquare size={18} style={{ color: 'var(--brand)' }} />
                <h2 style={{ margin: 0, fontSize: '1.08rem', color: 'var(--ink-900)' }}>
                  Bình luận ({visibleComments.length})
                </h2>
              </div>
              <p style={{ margin: '0 0 18px', fontSize: '0.82rem', color: 'var(--ink-500)' }}>
                Bình luận mới sẽ được kiểm duyệt trước khi hiển thị công khai cho mọi khách hàng.
              </p>

              <div style={{ display: 'flex', flexDirection: 'column', gap: 12, marginBottom: 20 }}>
                {rootComments.length === 0 ? (
                  <div
                    style={{
                      padding: '18px 14px',
                      background: 'var(--bg-subtle)',
                      borderRadius: 'var(--radius-sm)',
                      fontSize: '0.86rem',
                      color: 'var(--ink-500)',
                    }}
                  >
                    Chưa có bình luận nào cho bài viết này.
                  </div>
                ) : (
                  rootComments.map((cm) => {
                    const replies = visibleComments.filter((r) => r.parent_id === cm.id)
                    return (
                      <div
                        key={cm.id}
                        style={{
                          border: '1px solid var(--border)',
                          borderRadius: 'var(--radius-sm)',
                          padding: '13px 15px',
                          background:
                            cm.status === 'pending' ? 'var(--warn-soft)' : 'var(--bg-surface)',
                        }}
                      >
                        <div
                          style={{
                            display: 'flex',
                            justifyContent: 'space-between',
                            alignItems: 'center',
                            gap: 8,
                            flexWrap: 'wrap',
                          }}
                        >
                          <strong style={{ fontSize: '0.87rem', color: 'var(--ink-900)' }}>
                            {cm.author_name}
                          </strong>
                          <div style={{ display: 'flex', gap: 6, alignItems: 'center' }}>
                            {cm.status === 'pending' && (
                              <span className="badge badge-amber">Chờ duyệt</span>
                            )}
                            {cm.status === 'hidden' && (
                              <span className="badge badge-red">Đã ẩn</span>
                            )}
                            <span style={{ fontSize: '0.75rem', color: 'var(--ink-400)' }}>
                              {formatDateTimeVn(cm.created_at)}
                            </span>
                          </div>
                        </div>

                        <p
                          style={{
                            margin: '7px 0 8px',
                            fontSize: '0.88rem',
                            color: 'var(--ink-800)',
                          }}
                        >
                          {cm.content}{' '}
                          {currentUser && (
                            <button className="btn btn-ghost btn-sm" onClick={() => report(cm.id)}>
                              Báo cáo
                            </button>
                          )}
                        </p>

                        {currentUser && (
                          <button
                            type="button"
                            className="btn btn-sm btn-ghost"
                            style={{ padding: '3px 8px', fontSize: '0.76rem' }}
                            onClick={() => setReplyToId(replyToId === cm.id ? null : cm.id)}
                          >
                            <CornerDownRight size={12} />
                            <span>{replyToId === cm.id ? 'Hủy trả lời' : 'Trả lời'}</span>
                          </button>
                        )}

                        {replies.length > 0 && (
                          <div
                            style={{
                              marginTop: 10,
                              paddingLeft: 14,
                              borderLeft: '2px solid var(--border-strong)',
                              display: 'flex',
                              flexDirection: 'column',
                              gap: 10,
                            }}
                          >
                            {replies.map((rep) => (
                              <div key={rep.id} style={{ fontSize: '0.84rem' }}>
                                <div style={{ display: 'flex', gap: 8, alignItems: 'center' }}>
                                  <strong style={{ color: 'var(--ink-900)' }}>
                                    {rep.author_name}
                                  </strong>
                                  {rep.status === 'pending' && (
                                    <span className="badge badge-amber">Chờ duyệt</span>
                                  )}
                                  <span style={{ fontSize: '0.74rem', color: 'var(--ink-400)' }}>
                                    {formatDateTimeVn(rep.created_at)}
                                  </span>
                                </div>
                                <div style={{ marginTop: 3, color: 'var(--ink-700)' }}>
                                  {rep.content}{' '}
                                  {currentUser && (
                                    <button
                                      className="btn btn-ghost btn-sm"
                                      onClick={() => report(rep.id)}
                                    >
                                      Báo cáo
                                    </button>
                                  )}
                                </div>
                              </div>
                            ))}
                          </div>
                        )}
                      </div>
                    )
                  })
                )}
              </div>

              {post.allow_comments && (
                <form
                  onSubmit={async (e) => {
                    e.preventDefault()
                    if (await submitPostComment(post.id, commentText, replyToId)) {
                      setCommentText('')
                      setReplyToId(null)
                    }
                  }}
                >
                  {replyToId && (
                    <div
                      style={{
                        fontSize: '0.8rem',
                        color: 'var(--brand)',
                        marginBottom: 6,
                        fontWeight: 600,
                      }}
                    >
                      Đang phản hồi bình luận #{replyToId}
                    </div>
                  )}
                  <div className="field-group">
                    <textarea
                      className="textarea"
                      rows={3}
                      placeholder={
                        currentUser
                          ? `Chia sẻ ý kiến của bạn (${currentUser.display_name})...`
                          : 'Vui lòng đăng nhập để gửi bình luận...'
                      }
                      value={commentText}
                      onChange={(e) => setCommentText(e.target.value)}
                    />
                  </div>
                  <button
                    disabled={!currentUser || commentText.trim().length < 2}
                    type="submit"
                    className="btn btn-primary btn-sm"
                  >
                    Gửi bình luận
                  </button>
                </form>
              )}
            </section>
          </div>

          {/* Cột phụ bên phải — Sản phẩm tại cửa hàng & Bài viết liên quan */}
          <aside
            style={{
              display: 'flex',
              flexDirection: 'column',
              gap: 18,
            }}
            className="checkout-summary-sticky"
          >
            <div className="card card-pad">
              <h3 style={{ margin: '0 0 4px', fontSize: '0.96rem', color: 'var(--ink-900)' }}>
                Đặt nhanh tại cửa hàng
              </h3>
              <p style={{ margin: '0 0 12px', fontSize: '0.78rem', color: 'var(--ink-500)' }}>
                {selectedBranch.name}
              </p>

              <div style={{ display: 'flex', flexDirection: 'column', gap: 10 }}>
                {!featuredSkus.length && <p>Sản phẩm trong bài chưa bán tại chi nhánh này.</p>}
                {featuredSkus.map((sku) => {
                  const avail = parseAvailableQty(sku.available_qty)
                  return (
                    <div
                      key={sku.id}
                      style={{
                        display: 'flex',
                        alignItems: 'center',
                        gap: 10,
                        paddingBottom: 10,
                        borderBottom: '1px solid var(--bg-subtle)',
                      }}
                    >
                      <img
                        src={sku.product.images[0]?.file_path}
                        alt={sku.name}
                        style={{
                          width: 52,
                          height: 52,
                          borderRadius: 6,
                          objectFit: 'cover',
                          background: '#f4f5f7',
                          flexShrink: 0,
                        }}
                      />
                      <div style={{ flex: 1, minWidth: 0 }}>
                        <div
                          style={{
                            fontSize: '0.82rem',
                            fontWeight: 600,
                            color: 'var(--ink-900)',
                            whiteSpace: 'nowrap',
                            overflow: 'hidden',
                            textOverflow: 'ellipsis',
                          }}
                        >
                          {sku.name}
                        </div>
                        <div
                          className="tabular"
                          style={{
                            fontSize: '0.81rem',
                            fontWeight: 700,
                            color: 'var(--brand)',
                            marginTop: 2,
                          }}
                        >
                          {formatVnd(sku.price_vnd)}
                        </div>
                      </div>
                      <button
                        type="button"
                        className="btn btn-sm btn-outline"
                        disabled={avail <= 0}
                        onClick={() =>
                          setCartItemQuantity(
                            sku.id,
                            Number(currentCart.items.find((i) => i.sku_id === sku.id)?.qty ?? 0) +
                              1,
                          )
                        }
                        aria-label={`Thêm ${sku.name}`}
                      >
                        <Plus size={13} />
                      </button>
                    </div>
                  )
                })}
              </div>

              <AppLink
                to="/san-pham"
                className="btn btn-sm btn-outline"
                style={{ width: '100%', marginTop: 10 }}
              >
                <span>Xem toàn bộ thực đơn</span>
                <ArrowRight size={13} />
              </AppLink>
            </div>

            <div className="card card-pad">
              <h3 style={{ margin: '0 0 12px', fontSize: '0.96rem', color: 'var(--ink-900)' }}>
                Bài viết khác
              </h3>
              <div style={{ display: 'flex', flexDirection: 'column', gap: 12 }}>
                {relatedPosts.map((rel) => (
                  <AppLink key={rel.id} to={`/tin-tuc/${rel.slug}`} style={{ display: 'block' }}>
                    <div style={{ fontSize: '0.74rem', color: 'var(--ink-500)', marginBottom: 3 }}>
                      {rel.category.name} · {formatDateVn(rel.published_at)}
                    </div>
                    <div
                      style={{
                        fontSize: '0.86rem',
                        fontWeight: 600,
                        color: 'var(--ink-900)',
                        lineHeight: 1.38,
                      }}
                    >
                      {rel.title}
                    </div>
                  </AppLink>
                ))}
              </div>
            </div>
          </aside>
        </div>
      </div>
    )
  }

  const filteredPosts =
    selectedCatId === 'all'
      ? publishedPosts
      : publishedPosts.filter((p) => p.category.id === selectedCatId)

  return (
    <div className="page-shell">
      <div className="section-head">
        <div>
          <h1 className="section-title">Tin tức & Cẩm nang ưu đãi</h1>
          <p className="section-sub">
            Cập nhật thực đơn theo mùa, hướng dẫn tích điểm thành viên và thông tin cửa hàng mới
          </p>
        </div>
      </div>

      <div style={{ display: 'flex', flexWrap: 'wrap', gap: 8, marginBottom: 20 }}>
        <button
          type="button"
          className={`btn btn-sm ${selectedCatId === 'all' ? 'btn-primary' : 'btn-outline'}`}
          onClick={() => setSelectedCatId('all')}
        >
          Tất cả chuyên mục
        </button>
        {db.postCategories.map((cat) => (
          <button
            key={cat.id}
            type="button"
            className={`btn btn-sm ${selectedCatId === cat.id ? 'btn-primary' : 'btn-outline'}`}
            onClick={() => setSelectedCatId(cat.id)}
          >
            {cat.name}
          </button>
        ))}
      </div>

      <div className="grid-3">
        {filteredPosts.map((post) => (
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
            <div style={{ padding: 18, display: 'flex', flexDirection: 'column', gap: 8, flex: 1 }}>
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
                <span>{formatDateVn(post.published_at)}</span>
              </div>
              <h2
                style={{
                  margin: 0,
                  fontSize: '1.02rem',
                  color: 'var(--ink-900)',
                  lineHeight: 1.38,
                }}
              >
                <AppLink to={`/tin-tuc/${post.slug}`}>{post.title}</AppLink>
              </h2>
              <p style={{ margin: 0, fontSize: '0.85rem', color: 'var(--ink-600)', flex: 1 }}>
                {post.excerpt}
              </p>
              <AppLink
                to={`/tin-tuc/${post.slug}`}
                className="btn btn-sm btn-outline"
                style={{ alignSelf: 'flex-start', marginTop: 6 }}
              >
                <span>Xem chi tiết</span>
                <ArrowRight size={13} />
              </AppLink>
            </div>
          </article>
        ))}
      </div>
    </div>
  )
}
