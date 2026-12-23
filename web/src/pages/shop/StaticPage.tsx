import { useState, useEffect } from 'react'
import { request, message } from '../../data/storeData'
export function StaticPage({ slug }: { slug: string }) {
  const [page, setPage] = useState<{ title: string; content: string }>()
  useEffect(() => {
    let active = true
    request<{ title: string; content: string }>('pages/' + encodeURIComponent(slug))
      .then((r) => {
        if (active) setPage(r)
      })
      .catch((e) => {
        if (active) setPage({ title: 'Không tải được trang', content: message(e) })
      })
    return () => {
      active = false
    }
  }, [slug])
  return (
    <main className="page-shell">
      <h1>{page?.title ?? 'Đang tải…'}</h1>
      <p style={{ whiteSpace: 'pre-line' }}>{page?.content}</p>
    </main>
  )
}
