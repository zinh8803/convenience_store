import { useState } from 'react'
import { getVisiblePostComments } from '../../services/storeGateway'
import { useStore } from '../../state/storeContext'
import { formatDateTimeVn, formatDateVn } from '../../utils/format'
import { AppLink, EmptyState } from '../../ui/atoms/Primitives'

export function CmsNewsPage({ slug }: { slug?: string }) {
  const { db, currentUser, submitPostComment } = useStore()
  const [selectedCatId, setSelectedCatId] = useState<string>('all')
  const [commentText, setCommentText] = useState('')
  const [replyToId, setReplyToId] = useState<string | null>(null)

  const publishedPosts = db.posts.filter((p) => p.status === 'published')

  if (slug) {
    const post = publishedPosts.find((p) => p.slug === slug)
    if (!post) {
      return (
        <div className="container section-block">
          <EmptyState
            icon="📰"
            title="Bài viết không tồn tại hoặc đã được gỡ"
            description="Theo quy tắc CMS, bài viết chưa xuất bản hoặc vừa bị gỡ sẽ ẩn ngay lập tức khỏi kênh công khai."
            action={
              <AppLink to="/tin-tuc" className="btn btn-primary btn-sm">
                Quay lại Bản tin FreshMart
              </AppLink>
            }
          />
        </div>
      )
    }

    const visibleComments = getVisiblePostComments(post, currentUser)
    const rootComments = visibleComments.filter((c) => c.parent_id === null)

    return (
      <div className="container section-block" style={{ maxWidth: 880 }}>
        <div style={{ marginBottom: 14 }}>
          <AppLink
            to="/tin-tuc"
            style={{ fontSize: '0.86rem', color: 'var(--emerald-700)', fontWeight: 700 }}
          >
            ← Quay lại danh sách tin tức
          </AppLink>
        </div>

        <article className="card" style={{ overflow: 'hidden', marginBottom: 22 }}>
          <img
            src={post.cover_path}
            alt={post.title}
            style={{ width: '100%', maxHeight: 300, objectFit: 'cover' }}
          />
          <div className="card-pad" style={{ padding: '24px 26px' }}>
            <div style={{ display: 'flex', gap: 10, alignItems: 'center', marginBottom: 10, flexWrap: 'wrap' }}>
              <span className="badge badge-emerald">{post.category.name}</span>
              <span style={{ fontSize: '0.82rem', color: 'var(--slate-500)' }}>
                Đăng ngày {formatDateVn(post.published_at)} • Tác giả: {post.author.name}
              </span>
            </div>

            <h1 style={{ margin: '0 0 14px', fontSize: '1.6rem', color: 'var(--slate-900)', lineHeight: 1.3 }}>
              {post.title}
            </h1>

            <p style={{ fontWeight: 600, color: 'var(--slate-700)', marginBottom: 16 }}>
              {post.excerpt}
            </p>

            <div style={{ display: 'flex', flexDirection: 'column', gap: 12, color: 'var(--slate-700)', whiteSpace: 'pre-line' }}>
              {post.content}
            </div>
          </div>
        </article>

        {/* Khu vực Bình luận 1 cấp & Kiểm duyệt (T01) */}
        <section className="card card-pad">
          <h2 style={{ margin: '0 0 6px', fontSize: '1.16rem', color: 'var(--slate-900)' }}>
            💬 Bình luận & Hỏi đáp ({visibleComments.length})
          </h2>
          <p style={{ margin: '0 0 16px', fontSize: '0.82rem', color: 'var(--slate-500)' }}>
            Bình luận được hiển thị dưới dạng văn bản thuần an toàn (chống XSS). Bình luận mới ở trạng thái chờ duyệt chỉ hiển thị với chính tác giả và người kiểm duyệt.
          </p>

          <div style={{ display: 'flex', flexDirection: 'column', gap: 12, marginBottom: 20 }}>
            {rootComments.length === 0 ? (
              <div style={{ fontSize: '0.88rem', color: 'var(--slate-500)' }}>
                Chưa có bình luận công khai nào. Hãy là người đầu tiên chia sẻ cảm nhận!
              </div>
            ) : (
              rootComments.map((cm) => {
                const replies = visibleComments.filter((r) => r.parent_id === cm.id)
                return (
                  <div
                    key={cm.id}
                    style={{
                      border: '1px solid var(--slate-200)',
                      borderRadius: 10,
                      padding: 12,
                      background: cm.status === 'pending' ? 'var(--amber-50)' : '#fff',
                    }}
                  >
                    <div style={{ display: 'flex', justifyContent: 'space-between', gap: 8, flexWrap: 'wrap' }}>
                      <strong style={{ fontSize: '0.88rem', color: 'var(--slate-900)' }}>
                        {cm.author_name}
                      </strong>
                      <div style={{ display: 'flex', gap: 6, alignItems: 'center' }}>
                        {cm.status === 'pending' && (
                          <span className="badge badge-amber">Đang chờ duyệt (Chỉ bạn thấy)</span>
                        )}
                        {cm.status === 'hidden' && (
                          <span className="badge badge-red">Đã ẩn bởi kiểm duyệt</span>
                        )}
                        <span style={{ fontSize: '0.76rem', color: 'var(--slate-500)' }}>
                          {formatDateTimeVn(cm.created_at)}
                        </span>
                      </div>
                    </div>
                    <p style={{ margin: '6px 0 8px', fontSize: '0.88rem', color: 'var(--slate-800)' }}>
                      {cm.content}
                    </p>
                    {currentUser && (
                      <button
                        type="button"
                        className="btn btn-sm btn-outline"
                        style={{ padding: '3px 9px', fontSize: '0.75rem' }}
                        onClick={() => setReplyToId(replyToId === cm.id ? null : cm.id)}
                      >
                        {replyToId === cm.id ? 'Hủy trả lời' : '↩ Trả lời'}
                      </button>
                    )}

                    {replies.length > 0 && (
                      <div
                        style={{
                          marginTop: 10,
                          paddingLeft: 14,
                          borderLeft: '3px solid var(--emerald-500)',
                          display: 'flex',
                          flexDirection: 'column',
                          gap: 8,
                        }}
                      >
                        {replies.map((rep) => (
                          <div key={rep.id} style={{ fontSize: '0.85rem' }}>
                            <div style={{ display: 'flex', gap: 8, alignItems: 'center' }}>
                              <strong>{rep.author_name}</strong>
                              {rep.status === 'pending' && (
                                <span className="badge badge-amber">Chờ duyệt</span>
                              )}
                              <span style={{ fontSize: '0.74rem', color: 'var(--slate-500)' }}>
                                {formatDateTimeVn(rep.created_at)}
                              </span>
                            </div>
                            <div style={{ marginTop: 2 }}>{rep.content}</div>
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
              onSubmit={(e) => {
                e.preventDefault()
                if (submitPostComment(post.id, commentText, replyToId)) {
                  setCommentText('')
                  setReplyToId(null)
                }
              }}
            >
              {replyToId && (
                <div style={{ fontSize: '0.8rem', color: 'var(--emerald-700)', marginBottom: 6, fontWeight: 600 }}>
                  ↩ Đang trả lời bình luận #{replyToId} (tối đa 1 cấp)
                </div>
              )}
              <div className="field-group">
                <textarea
                  className="textarea"
                  rows={3}
                  placeholder={
                    currentUser
                      ? `Viết bình luận với tên ${currentUser.display_name}...`
                      : 'Vui lòng đăng nhập để gửi bình luận...'
                  }
                  value={commentText}
                  onChange={(e) => setCommentText(e.target.value)}
                />
              </div>
              <button type="submit" className="btn btn-primary btn-sm">
                Gửi bình luận (Kèm Idempotency-Key)
              </button>
            </form>
          )}
        </section>
      </div>
    )
  }

  const filteredPosts =
    selectedCatId === 'all'
      ? publishedPosts
      : publishedPosts.filter((p) => p.category.id === selectedCatId)

  return (
    <div className="container section-block">
      <div className="section-head">
        <div>
          <h1 className="section-title">Tin tức, Thực đơn mới & Cẩm nang ưu đãi</h1>
          <p className="section-sub">
            Nội dung đồng bộ giữa Web khách hàng, Ứng dụng di động và Cổng quản trị CMS
          </p>
        </div>
      </div>

      <div style={{ display: 'flex', flexWrap: 'wrap', gap: 8, marginBottom: 18 }}>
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
            <img
              src={post.cover_path}
              alt={post.title}
              style={{ width: '100%', aspectRatio: '16 / 9', objectFit: 'cover' }}
            />
            <div style={{ padding: 16, display: 'flex', flexDirection: 'column', gap: 8, flex: 1 }}>
              <div style={{ display: 'flex', justifyContent: 'space-between', fontSize: '0.76rem', color: 'var(--slate-500)' }}>
                <span className="badge badge-emerald">{post.category.name}</span>
                <span>{formatDateVn(post.published_at)}</span>
              </div>
              <h2 style={{ margin: 0, fontSize: '1.04rem', color: 'var(--slate-900)' }}>
                <AppLink to={`/tin-tuc/${post.slug}`}>{post.title}</AppLink>
              </h2>
              <p style={{ margin: 0, fontSize: '0.86rem', color: 'var(--slate-600)', flex: 1 }}>
                {post.excerpt}
              </p>
              <AppLink
                to={`/tin-tuc/${post.slug}`}
                className="btn btn-sm btn-outline"
                style={{ alignSelf: 'flex-start', marginTop: 4 }}
              >
                Đọc bài viết →
              </AppLink>
            </div>
          </article>
        ))}
      </div>
    </div>
  )
}
