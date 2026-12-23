import { useState } from 'react'
import { Image } from 'expo-image'
import { Text, View, ScrollView } from 'react-native'
import { router } from 'expo-router'
import { api, origin, type Cart, type StorefrontSku } from '../api'
import { Btn, Field, Page, Row, Empty, useStore, s, money, useData } from '../ui'
export default function Shop() {
  const { me, branch, branches, choose, cart, setCart, run, notify, reload } = useStore()
  const skus = useData<StorefrontSku[]>(branch ? 'branches/' + branch.id + '/skus' : '', true)
  const [term, search] = useState(''),
    [group, filter] = useState(''),
    [detail, open] = useState('')
  const groups = [...new Set(skus?.map((p) => p.category_name).filter(Boolean))]
  const items = skus?.filter(
    (p) =>
      (!group || group === p.category_name) &&
      [p.name, p.sku, p.brand_name, p.barcode]
        .join(' ')
        .toLocaleLowerCase()
        .includes(term.trim().toLocaleLowerCase()),
  )
  function add(p: StorefrontSku) {
    if (!me) {
      router.push('/account')
      return
    }
    if (!cart) return
    const line = cart.items.find((l) => String(l.sku_id) === String(p.id))
    run(async () => {
      try {
        setCart(
          await api<Cart>('carts/' + cart.id + '/items/' + p.id, 'PUT', {
            quantity: Number(line?.qty || 0) + 1,
            note: line?.note,
            version: cart.version,
          }),
        )
        notify('Đã thêm ' + p.name)
      } catch (e) {
        reload()
        throw e
      }
    })
  }
  return (
    <Page title="Cửa hàng của bạn">
      <View style={s.hero}>
        <Text style={s.badge}>CHỌN NƠI MUA HÀNG</Text>
        <Text style={[s.h, { color: 'white', fontSize: 21 }]}>
          {branch?.name ?? 'Đang tìm cửa hàng…'}
        </Text>
        <Text style={{ color: '#def2de' }}>{branch?.address}</Text>
        <Row>
          {branches.map((b) => (
            <Btn
              quiet={branch?.id !== b.id}
              text={b.code}
              key={b.id}
              press={() => {
                choose(b)
                filter('')
                open('')
                search('')
                notify('Mỗi cửa hàng có giỏ riêng.')
              }}
            />
          ))}
        </Row>
      </View>
      <Field name="Tìm sản phẩm, SKU hoặc mã vạch" value={term} set={search} />
      <ScrollView
        horizontal
        showsHorizontalScrollIndicator={false}
        contentContainerStyle={{ gap: 8 }}
      >
        {['', ...groups].map((g) => (
          <Btn quiet={group !== g} key={g} text={g || 'Tất cả'} press={() => filter(g)} />
        ))}
      </ScrollView>
      {!items?.length && <Empty loading={!items} text="Không tìm thấy sản phẩm." />}
      <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 10 }}>
        {items?.map((p, i) => {
          const file = p.product?.images?.[0]?.file_path
          const storefront = process.env.EXPO_PUBLIC_STOREFRONT_URL || 'http://127.0.0.1:5173'
          const url = file?.startsWith('/sample/')
            ? storefront.replace(/\/$/, '') + file
            : file?.startsWith('/')
              ? origin + file
              : file
          return (
            <View key={p.id} style={[s.card, { flexGrow: 1, flexBasis: '45%', padding: 12 }]}>
              {url ? (
                <Image
                  accessibilityLabel={p.name}
                  contentFit="contain"
                  source={{ uri: url }}
                  style={{ width: '100%', height: 112, borderRadius: 12 }}
                />
              ) : (
                <View
                  style={{
                    backgroundColor: ['#fbebd5', '#d9eddf', '#e6eaf8'][i % 3],
                    padding: 14,
                    borderRadius: 12,
                  }}
                >
                  <Text style={s.small}>{p.category_name || p.sku}</Text>
                </View>
              )}
              <Text style={s.h} onPress={() => open(detail === p.id ? '' : p.id)}>
                {p.name}
              </Text>
              <Text style={s.price}>{money(p.price_vnd)}</Text>
              <Text style={s.small}>
                Còn {Number(p.available_qty)} {p.unit?.name}
              </Text>
              {detail === p.id && (
                <Text style={s.muted}>
                  {[
                    p.brand_name,
                    p.product?.description,
                    p.sku,
                    ...Object.values(p.specifications ?? {}),
                  ]
                    .filter(Boolean)
                    .join(' · ')}
                </Text>
              )}
              <View style={{ flex: 1 }} />
              <Btn
                text={
                  Number(p.available_qty) <= 0 ? 'Hết hàng' : me ? 'Thêm vào giỏ' : 'Đăng nhập mua'
                }
                disabled={Number(p.available_qty) <= 0 || (!!me && !cart)}
                press={() => add(p)}
              />
            </View>
          )
        })}
      </View>
    </Page>
  )
}
