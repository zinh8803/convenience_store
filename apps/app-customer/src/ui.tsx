import {
  createContext,
  useContext,
  useState,
  useEffect,
  useEffectEvent,
  type ReactNode,
} from 'react'
import {
  Pressable,
  Text,
  TextInput,
  StyleSheet,
  View,
  ScrollView,
  RefreshControl,
  ActivityIndicator,
} from 'react-native'
import { api, all, type Me, type StorefrontBranch, type Cart } from './api'
export const money = (v: number) => Number(v || 0).toLocaleString('vi-VN') + ' ₫'
export const when = (v: string) =>
  new Date(v).toLocaleString('vi-VN', { timeZone: 'Asia/Ho_Chi_Minh' })
export const states: Record<string, string> = {
  pending: 'Chờ xác nhận',
  confirmed: 'Đã xác nhận',
  preparing: 'Đang soạn',
  completed: 'Hoàn tất',
  cancelled: 'Đã hủy',
  offered: 'Đang tìm người giao',
  assigned: 'Đã có người giao',
  picked_up: 'Đang giao',
  failed: 'Giao gặp sự cố',
  review: 'Đang duyệt ảnh',
  delivered: 'Đã giao',
  returning: 'Đang trả về',
  returned: 'Đã trả',
  requested: 'Đã yêu cầu',
  approved: 'Đã duyệt',
  rejected: 'Từ chối',
  refunded: 'Đã hoàn tiền',
  succeeded: 'Thành công',
  paid: 'Đã thanh toán',
  unpaid: 'Chưa thanh toán',
}
export const label = (v: string) => states[v] || v
export const error = (e: unknown) => (e instanceof Error ? e.message : 'Không thể xử lý yêu cầu')
type Store = {
  me: Me | null
  setMe: (m: Me | null) => void
  branch?: StorefrontBranch
  choose: (b: StorefrontBranch) => void
  branches: StorefrontBranch[]
  cart?: Cart
  setCart: (c: Cart) => void
  tick: number
  reload: () => void
  run: (fn: () => Promise<void>) => void
  notify: (v: string) => void
  busy: boolean
}
export const Context = createContext<Store | null>(null)
export function useStore() {
  return useContext(Context)!
}
export function useData<T>(path: string, collection = false, interval = 0) {
  const { tick, notify } = useStore()
  const [result, set] = useState<{ path: string; value: T }>()
  const fail = useEffectEvent((e: unknown) => notify(error(e)))
  useEffect(() => {
    if (!path) return
    let active = true,
      working = false
    async function fetchNow() {
      if (working) return
      working = true
      try {
        const value = collection ? ((await all(path)) as T) : await api<T>(path)
        if (active) set({ path, value })
      } catch (e) {
        if (active) {
          set(undefined)
          fail(e)
        }
      } finally {
        working = false
      }
    }
    void fetchNow()
    const timer = interval ? setInterval(fetchNow, interval) : undefined
    return () => {
      active = false
      clearInterval(timer)
    }
  }, [path, tick, collection, interval])
  return result?.path === path ? result.value : undefined
}
export function Page({
  title,
  children,
  sub,
}: {
  title: string
  children: ReactNode
  sub?: string
}) {
  const { reload, busy } = useStore()
  return (
    <ScrollView
      keyboardShouldPersistTaps="handled"
      refreshControl={<RefreshControl refreshing={busy} onRefresh={reload} />}
      contentContainerStyle={s.page}
    >
      <Text style={s.title}>{title}</Text>
      {sub && <Text style={s.muted}>{sub}</Text>}
      {children}
    </ScrollView>
  )
}
export function Card({ children }: { children: ReactNode }) {
  return <View style={s.card}>{children}</View>
}
export function Row({ children }: { children: ReactNode }) {
  return <View style={s.row}>{children}</View>
}
export function Btn({
  text,
  press,
  quiet = false,
  disabled = false,
}: {
  text: string
  press: () => void
  quiet?: boolean
  disabled?: boolean
}) {
  return (
    <Pressable
      accessibilityRole="button"
      disabled={disabled}
      onPress={press}
      style={({ pressed }) => [
        s.button,
        quiet && s.light,
        (pressed || disabled) && { opacity: 0.48 },
      ]}
    >
      <Text style={{ color: quiet ? '#16533c' : 'white', fontWeight: '700', textAlign: 'center' }}>
        {text}
      </Text>
    </Pressable>
  )
}
export function Field({
  name,
  value,
  set,
  secret = false,
  num = false,
}: {
  name: string
  value: string
  set: (v: string) => void
  secret?: boolean
  num?: boolean
}) {
  return (
    <TextInput
      style={s.input}
      accessibilityLabel={name}
      placeholder={name}
      placeholderTextColor="#64756c"
      autoCorrect={false}
      autoCapitalize="none"
      keyboardType={num ? 'decimal-pad' : 'default'}
      value={value}
      onChangeText={set}
      secureTextEntry={secret}
    />
  )
}
export function Empty({ loading, text }: { loading: boolean; text: string }) {
  return loading ? (
    <ActivityIndicator color="#136346" />
  ) : (
    <Card>
      <Text style={s.muted}>{text}</Text>
    </Card>
  )
}
export const s = StyleSheet.create({
  page: {
    padding: 16,
    gap: 13,
    width: '100%',
    maxWidth: 760,
    alignSelf: 'center',
    paddingBottom: 48,
  },
  card: {
    borderWidth: 1,
    borderColor: '#e3e8df',
    backgroundColor: '#fff',
    borderRadius: 19,
    padding: 16,
    gap: 11,
  },
  title: { fontSize: 26, color: '#103d32', fontWeight: '800', letterSpacing: -0.6 },
  h: { fontSize: 17, color: '#173b31', fontWeight: '700' },
  price: { fontSize: 19, color: '#b44318', fontWeight: '800' },
  muted: { color: '#53695e', lineHeight: 21, fontSize: 14 },
  small: { fontSize: 12, color: '#50695c', fontWeight: '600' },
  row: { flexDirection: 'row', alignItems: 'center', gap: 8, flexWrap: 'wrap' },
  button: {
    backgroundColor: '#126344',
    paddingHorizontal: 14,
    paddingVertical: 12,
    minHeight: 44,
    borderRadius: 13,
    justifyContent: 'center',
  },
  light: { backgroundColor: '#e7f2e9' },
  input: {
    borderRadius: 12,
    borderWidth: 1,
    borderColor: '#cbd9ce',
    padding: 13,
    minHeight: 47,
    fontSize: 16,
    color: '#11362c',
    backgroundColor: '#fff',
  },
  hero: { padding: 20, borderRadius: 21, gap: 10, backgroundColor: '#144937' },
  badge: { color: '#d3f5a1', fontSize: 12, fontWeight: '800', letterSpacing: 1.4 },
})
