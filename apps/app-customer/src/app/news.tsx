import { useState } from 'react'
import { Text } from 'react-native'
import { api } from '../api'
import { Page, Card, Btn, Field, Empty, useData, useStore, s } from '../ui'
type Post = {
  id: string
  title: string
  slug: string
  excerpt?: string
  content: string
  comments?: { id: string; content: string }[]
}
export default function News() {
  const { run, notify, me } = useStore()
  const list = useData<Post[]>('posts', true)
  const [slug, set] = useState(''),
    [text, edit] = useState('')
  const article = useData<Post>(slug ? 'posts/' + encodeURIComponent(slug) : '')
  return (
    <Page title="Tin cửa hàng">
      {slug ? (
        <>
          <Btn quiet text="Quay lại tin" press={() => set('')} />
          {article && (
            <Card>
              <Text style={s.h}>{article.title}</Text>
              <Text style={s.muted}>{article.content.replace(/<[^>]+>/g, ' ')}</Text>
              <Text style={s.h}>Bình luận</Text>
              {article.comments?.map((c) => (
                <Text key={c.id}>{c.content}</Text>
              ))}
              {me ? (
                <>
                  <Field name="Viết bình luận" value={text} set={edit} />
                  <Btn
                    text="Gửi bình luận"
                    disabled={!text.trim()}
                    press={() =>
                      run(async () => {
                        await api('posts/' + article.id + '/comments', 'POST', { content: text })
                        edit('')
                        notify('Bình luận đang chờ duyệt.')
                      })
                    }
                  />
                </>
              ) : (
                <Text>Đăng nhập để bình luận.</Text>
              )}
            </Card>
          )}
        </>
      ) : (
        <>
          {!list?.length && <Empty loading={!list} text="Chưa có bài viết" />}
          {list?.map((post) => (
            <Card key={post.id}>
              <Text style={s.h}>{post.title}</Text>
              {!!post.excerpt && <Text>{post.excerpt}</Text>}
              <Btn
                quiet
                text="Đọc bài"
                press={() => {
                  edit('')
                  set(post.slug)
                }}
              />
            </Card>
          ))}
        </>
      )}
    </Page>
  )
}
