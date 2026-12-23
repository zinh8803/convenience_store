import { useEffect, useEffectEvent, useState, useRef } from 'react'
import { Slot, router, usePathname } from 'expo-router'
import { SafeAreaView } from 'react-native-safe-area-context'
import { StatusBar } from 'expo-status-bar'
import { ActivityIndicator, AppState, Platform, Pressable, Text, View } from 'react-native'
import {
  api,
  all,
  start,
  onExpired,
  recover,
  type StorefrontBranch,
  type Cart,
  type Me,
} from '../api'
import { Context, error, s } from '../ui'
const tabs = [
  ['/', 'Mua sắm'],
  ['/news', 'Tin tức'],
  ['/cart', 'Giỏ'],
  ['/orders', 'Đơn'],
  ['/account', 'Cá nhân'],
] as const
export default function Layout() {
  const [me, setMe] = useState<Me | null>(null),
    [branches, setBranches] = useState<StorefrontBranch[]>([]),
    [choice, choose] = useState<StorefrontBranch>()
  const branch = choice ?? branches[0]
  const [cart, setCart] = useState<Cart>(),
    [tick, setTick] = useState(0),
    [busy, setBusy] = useState(false),
    [msg, notify] = useState(''),
    [cover, hide] = useState(true)
  const path = usePathname()
  const branchId = branch?.id
  const [offline, setOffline] = useState(false)
  const lock = useRef(false),
    stamp = useRef(0)
  function reload() {
    setTick((t) => t + 1)
  }
  async function run(task: () => Promise<void>) {
    if (lock.current) return
    lock.current = true
    setBusy(true)
    notify('')
    try {
      await task()
    } catch (e) {
      notify(error(e))
    } finally {
      setBusy(false)
      lock.current = false
    }
  }
  const reset = useEffectEvent(() => {
    stamp.current++
    setMe(null)
    choose(undefined)
    setCart(undefined)
    notify('')
  })
  async function wake(initial = false) {
    const key = ++stamp.current
    hide(true)
    setOffline(false)
    try {
      const valid = initial ? await start() : !!me
      if (valid) {
        const user = await api<Me>('me')
        if (stamp.current !== key) return
        setMe(user)
        const id = await recover(user.user_id)
        if (id && key === stamp.current) {
          router.replace({ pathname: '/orders', params: { id } })
          notify('Đã tìm thấy đơn vừa đặt.')
        }
      }
      if (key === stamp.current) reload()
    } catch (e) {
      if (key === stamp.current) {
        setOffline(true)
        return
      }
      notify(error(e))
    }
    if (AppState.currentState !== 'background') hide(false)
  }
  const activate = useEffectEvent(wake)
  useEffect(() => {
    onExpired(() => reset())
    const timer = setTimeout(() => void activate(true), 0)
    const sub = AppState.addEventListener('change', (status) => {
      if (status === 'active') void activate()
      else {
        stamp.current++
        hide(true)
      }
    })
    return () => {
      clearTimeout(timer)
      sub.remove()
      onExpired(() => {})
    }
  }, [])
  useEffect(() => {
    if (Platform.OS === 'web' || !me) return
    let active = true,
      dispose: (() => void) | undefined
    void import('expo-notifications')
      .then((push) => {
        if (!active) return
        const listener = push.addNotificationResponseReceivedListener(() => {
          router.replace('/account')
          notify('Kiểm tra hộp thư của bạn để mở thông báo.')
        })
        dispose = () => listener.remove()
      })
      .catch(() => {})
    return () => {
      active = false
      dispose?.()
    }
  }, [me])
  useEffect(() => {
    let active = true
    all<StorefrontBranch>('branches')
      .then((rows) => {
        if (active) setBranches(rows)
      })
      .catch((e) => {
        if (active) notify(error(e))
      })
    return () => {
      active = false
    }
  }, [tick])
  useEffect(() => {
    if (!me || !branchId) return
    let active = true
    api<Cart>('carts', 'POST', { branch_id: branchId })
      .then((next) => {
        if (active)
          setCart((old) => (old?.id === next.id && old.version > next.version ? old : next))
      })
      .catch((e) => {
        if (active) notify(error(e))
      })
    return () => {
      active = false
    }
  }, [branchId, me, tick])
  const selected = cart?.branch_id === branch?.id && me ? cart : undefined
  return (
    <SafeAreaView style={{ flex: 1, backgroundColor: '#f6f7ef' }}>
      <StatusBar style="dark" />
      <Context.Provider
        value={{
          me,
          setMe,
          branches,
          branch,
          choose,
          cart: selected,
          setCart,
          tick,
          reload,
          run,
          notify,
          busy,
        }}
      >
        <View
          style={{ flex: 1, opacity: cover ? 0 : 1 }}
          pointerEvents={cover || busy ? 'none' : 'auto'}
          accessibilityElementsHidden={cover}
        >
          <View
            style={[
              s.row,
              {
                paddingHorizontal: 18,
                paddingVertical: 12,
                justifyContent: 'space-between',
                backgroundColor: '#fff',
              },
            ]}
          >
            <Text style={{ fontSize: 21, fontWeight: '900', color: '#125439' }}>
              fresh<Text style={{ color: '#ce541e' }}>mart</Text>
            </Text>
            {busy && <ActivityIndicator />}
            <Pressable
              accessibilityRole="button"
              onPress={() => {
                notify('')
                void wake()
              }}
            >
              <Text style={s.small}>{branch?.code} ↻ Đồng bộ</Text>
            </Pressable>
          </View>
          {!!msg && (
            <Pressable
              onPress={() => notify('')}
              style={{ padding: 13, backgroundColor: '#ffe8cb' }}
            >
              <Text accessibilityRole="alert" style={{ color: '#713614' }}>
                {msg} ×
              </Text>
            </Pressable>
          )}
          <View style={{ flex: 1 }} key={me?.session_id ?? 'guest'}>
            <Slot />
          </View>
          <View
            style={{
              flexDirection: 'row',
              backgroundColor: 'white',
              borderTopWidth: 1,
              borderColor: '#dee8df',
            }}
          >
            {tabs.map(([url, name]) => (
              <Pressable
                key={url}
                accessibilityRole="button"
                onPress={() => {
                  notify('')
                  router.replace(url)
                  reload()
                }}
                style={{
                  flex: 1,
                  alignItems: 'center',
                  paddingVertical: 17,
                  borderTopWidth: 3,
                  borderColor: path === url ? '#18603a' : 'transparent',
                }}
              >
                <Text
                  style={{
                    fontSize: 13,
                    color: path === url ? '#126344' : '#56695c',
                    fontWeight: '700',
                  }}
                >
                  {name}
                  {url === '/cart' && selected?.items.length ? ' · ' + selected.items.length : ''}
                </Text>
              </Pressable>
            ))}
          </View>
        </View>
      </Context.Provider>
      {cover && (
        <View style={{ position: 'absolute', top: '45%', alignSelf: 'center' }}>
          {offline ? (
            <Pressable accessibilityRole="button" style={s.button} onPress={() => void wake(!me)}>
              <Text style={{ color: 'white' }}>Kiểm tra lại kết nối</Text>
            </Pressable>
          ) : (
            <ActivityIndicator />
          )}
        </View>
      )}
    </SafeAreaView>
  )
}
