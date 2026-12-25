import React, { useEffect, useEffectEvent, useState, useRef } from 'react'
import {
  Text,
  View,
  TextInput,
  Pressable,
  StyleSheet,
  ScrollView,
  Platform,
  Linking,
  ActivityIndicator,
  RefreshControl,
} from 'react-native'
import { SafeAreaProvider, SafeAreaView } from 'react-native-safe-area-context'
import { StatusBar } from 'expo-status-bar'
import * as Picker from 'expo-image-picker'
import {
  api,
  save,
  restore,
  mark,
  reconcile,
  RequestError,
  type Session,
  type Job,
  type Duty,
} from './client'

const money = (n: number) => n.toLocaleString('vi-VN') + ' ₫'
const labels: Record<string, string> = {
  offered: 'Chờ nhận',
  assigned: 'Chờ quầy bàn giao',
  picked_up: 'Đang giao',
  review: 'Chờ duyệt ảnh',
  delivered: 'Đã giao',
  failed: 'Chờ điều phối',
  returning: 'Mang về quầy',
  returned: 'Đã trả',
  cancelled: 'Đã hủy',
  short: 'Nhận thiếu',
  settled: 'Đã đối soát',
  collected: 'Chờ nộp',
}
type Run = (fn: () => Promise<void>) => void
function Btn({
  title,
  onPress,
  light = false,
}: {
  title: string
  onPress: () => void
  light?: boolean
}) {
  return (
    <Pressable
      accessibilityRole="button"
      onPress={onPress}
      style={({ pressed }) => [s.btn, light && s.light, pressed && { opacity: 0.65 }]}
    >
      <Text style={{ color: light ? '#125842' : 'white', fontWeight: '700' }}>{title}</Text>
    </Pressable>
  )
}
function Field({
  label,
  value,
  set,
  secret,
  numeric,
}: {
  label: string
  value: string
  set: (v: string) => void
  secret?: boolean
  numeric?: boolean
}) {
  return (
    <TextInput
      style={s.input}
      accessibilityLabel={label}
      placeholder={label}
      placeholderTextColor="#60746e"
      value={value}
      onChangeText={set}
      autoCapitalize="none"
      autoCorrect={false}
      secureTextEntry={secret}
      keyboardType={numeric ? 'number-pad' : 'default'}
    />
  )
}
function SignIn({ run, done }: { run: Run; done: (v: Session) => Promise<void> }) {
  const [branch, setBranch] = useState('FM01'),
    [email, setEmail] = useState(''),
    [password, setPassword] = useState(''),
    [otp, setOtp] = useState('')
  const [challenge, setChallenge] = useState<{ challenge: string; local_code?: string }>()
  return (
    <View style={s.card}>
      <Text style={s.title}>{challenge ? 'Xác nhận thiết bị' : 'Đăng nhập nhân viên'}</Text>
      {challenge ? (
        <>
          <Text>
            {challenge.local_code
              ? 'Mã thử cục bộ · ' + challenge.local_code
              : 'Nhập mã được gửi tới email của bạn trong 5 phút.'}
          </Text>
          <Field label="Mã xác nhận" value={otp} set={setOtp} numeric />
          <Btn
            title="Đăng nhập"
            onPress={() =>
              run(async () => {
                const session = await api<Session>(
                  'shipper/login',
                  { otp, challenge: challenge.challenge, device: Platform.OS + ' · FreshMart' },
                  false,
                )
                setOtp('')
                await done(session)
              })
            }
          />
          <Btn
            light
            title="Quay lại"
            onPress={() => {
              setChallenge(undefined)
              setOtp('')
            }}
          />
        </>
      ) : (
        <>
          <Text>Chọn đúng chi nhánh được phân công.</Text>
          <Field label="Mã chi nhánh" value={branch} set={setBranch} />
          <Field label="Email nhân viên" value={email} set={setEmail} />
          <Field label="Mật khẩu" value={password} set={setPassword} secret />
          <Btn
            title="Lấy mã vào ca"
            onPress={() =>
              run(async () => {
                setChallenge(
                  await api(
                    'shipper/challenge',
                    { branch: branch.trim().toUpperCase(), email: email.trim(), password },
                    false,
                  ),
                )
                setPassword('')
              })
            }
          />
        </>
      )}
    </View>
  )
}
function Card({
  job,
  submit,
}: {
  job: Job
  submit: (j: Job, action: string, body: object) => void
}) {
  const [note, setNote] = useState(''),
    [amount, setAmount] = useState(''),
    [otp, setOtp] = useState(''),
    [reason, setReason] = useState('unreachable')
  const [photo, setPhoto] = useState<Picker.ImagePickerAsset>()
  const [error, setError] = useState('')
  const pick = async (camera: boolean) => {
    try {
      if (camera && !(await Picker.requestCameraPermissionsAsync()).granted) {
        setError('Cần cho phép dùng máy ảnh.')
        return
      }
      const result = await (camera ? Picker.launchCameraAsync : Picker.launchImageLibraryAsync)({
        mediaTypes: ['images'],
        quality: 0.65,
      })
      if (!result.canceled) {
        setOtp('')
        setPhoto(result.assets[0])
        setError('')
      }
    } catch {
      setError('Không thể mở ảnh. Hãy kiểm tra quyền thiết bị.')
    }
  }
  function complete() {
    if (job.cod && (!/^\d+$/.test(amount) || Number(amount) !== job.cod)) {
      setError('Kiểm tra lại đúng số tiền đã thu.')
      return
    }
    const data = new FormData()
    data.append('collected_vnd', String(job.cod))
    if (photo) {
      if (photo.file) data.append('proof', photo.file)
      else
        data.append('proof', {
          uri: photo.uri,
          name: photo.fileName || 'proof.jpg',
          type: photo.mimeType || 'image/jpeg',
        } as unknown as Blob)
    } else {
      if (!/^\d{6}$/.test(otp)) {
        setError('Nhập 6 số hoặc chọn ảnh để quầy duyệt.')
        return
      }
      data.append('delivery_otp', otp)
    }
    setOtp('')
    setError('')
    submit(job, 'complete', data)
  }
  return (
    <View style={s.card}>
      <View style={s.row}>
        <Text style={s.badge}>{labels[job.status]}</Text>
        <Text style={s.sub}>{job.code}</Text>
      </View>
      <Text style={s.title}>
        {job.area || 'Chưa có khu vực'} {job.km != null ? '· ~' + job.km + ' km' : ''}
      </Text>
      {job.address && (
        <Text>
          {job.recipient} · {job.address}
        </Text>
      )}
      {job.phone && (
        <Btn
          title={'Gọi ' + job.phone}
          light
          onPress={() => void Linking.openURL('tel:' + job.phone)}
        />
      )}
      {job.scheduled_at && (
        <Text>Hẹn giao · {new Date(job.scheduled_at).toLocaleString('vi-VN')}</Text>
      )}
      <Text style={s.sub}>
        {job.cod ? 'COD · ' + money(job.cod) : 'Đã trả trước · Không thu tiền'}
      </Text>
      {job.status === 'offered' && (
        <Btn title="Nhận chuyến" onPress={() => submit(job, 'claim', {})} />
      )}
      {job.status === 'picked_up' && (
        <>
          {job.cod > 0 && <Field label="Tiền đã thu (đ)" numeric value={amount} set={setAmount} />}
          {photo ? (
            <Btn title="Đã chọn ảnh · Bỏ ảnh" light onPress={() => setPhoto(undefined)} />
          ) : (
            <>
              <Field label="Mã khách đọc khi nhận hàng" value={otp} set={setOtp} numeric />
              <View style={s.row}>
                {Platform.OS !== 'web' && (
                  <Btn title="Chụp ảnh" light onPress={() => void pick(true)} />
                )}
                <Btn title="Chọn ảnh thay mã" light onPress={() => void pick(false)} />
              </View>
            </>
          )}
          <Btn title={photo ? 'Gửi ảnh để quầy duyệt' : 'Xác nhận đã giao'} onPress={complete} />
          <Text style={s.sub}>Báo sự cố</Text>
          <View style={s.row}>
            {Object.entries({
              unreachable: 'Không liên lạc',
              refused: 'Từ chối',
              damaged: 'Hư hỏng',
              other: 'Khác',
            }).map(([v, t]) => (
              <Btn key={v} title={t} light={reason !== v} onPress={() => setReason(v)} />
            ))}
          </View>
        </>
      )}
      {['assigned', 'picked_up'].includes(job.status) && (
        <>
          <Field label="Lý do hoặc ghi chú sự cố" value={note} set={setNote} />
          <Btn
            light
            title={job.status === 'assigned' ? 'Trả nhiệm vụ' : 'Báo điều phối'}
            onPress={() =>
              note.trim()
                ? submit(job, job.status === 'assigned' ? 'release' : 'issues', { note, reason })
                : setError('Cần ghi rõ lý do.')
            }
          />
        </>
      )}
      {!!error && <Text style={s.warn}>{error}</Text>}
    </View>
  )
}
export default function App() {
  const [user, setUser] = useState<Session | null>(null),
    [jobs, setJobs] = useState<Job[]>([]),
    [duty, setDuty] = useState<Duty>()
  const [busy, setBusy] = useState(false),
    [msg, setMsg] = useState(''),
    [tab, setTab] = useState('Chuyến của tôi')
  const lock = useRef(false)
  const [uncertain, setUncertain] = useState(false)
  const run: Run = async (fn) => {
    if (lock.current) return
    lock.current = true
    setBusy(true)
    setMsg('')
    try {
      await fn()
    } catch (e) {
      if (e instanceof RequestError) {
        if (e.status === 401 || e.status === 403) {
          await clear()
        }
        setMsg(e.message)
      } else
        setMsg(
          'Chưa kết nối được. Kéo xuống để đối chiếu trước khi tiếp tục. Không thu tiền lần nữa.',
        )
    } finally {
      setBusy(false)
      lock.current = false
    }
  }
  async function clear() {
    await save(null)
    setUser(null)
    setJobs([])
    setDuty(undefined)
  }
  async function load() {
    const result = await api<Duty>('shipper/shift')
    setDuty(result)
    setJobs(result.shift ? await api<Job[]>('deliveries') : [])
    if (result.shift) {
      setMsg(await reconcile())
      setUncertain(false)
    }
  }
  const boot = useEffectEvent(() => {
    run(async () => {
      const u = await restore()
      if (u) {
        setUser(u)
        await load()
      }
    })
  })
  useEffect(() => {
    const timer = setTimeout(() => boot(), 0)
    return () => clearTimeout(timer)
  }, [])
  function change(action: string) {
    run(async () => {
      await api('shipper/shift', { action })
      if (action === 'end') await clear()
      else {
        await load()
        if (action === 'ready') setTab('Chờ nhận')
      }
    })
  }
  function submit(j: Job, action: string, body: object) {
    run(async () => {
      if (uncertain) {
        await load()
        return
      }
      const key = Date.now() + '-' + Math.random().toString(36).slice(2)
      const info = { version: j.version, key }
      if (body instanceof FormData) {
        body.append('key', key)
        body.append('version', String(j.version))
      }
      await mark({ ...info, staff: user!.staff_id, id: j.id, action })
      try {
        await api(
          'deliveries/' + j.id + '/' + action,
          body instanceof FormData ? body : { ...info, ...body },
        )
        await mark(null)
      } catch (e) {
        if (e instanceof RequestError && e.status < 500) {
          await mark(null)
          await load()
        } else setUncertain(true)
        throw e
      }
      setTab('Chuyến của tôi')
      await load()
    })
  }
  const shift = duty?.shift,
    ready = shift?.state === 'ready',
    cash = duty?.collections || []
  const visible = jobs.filter((j) => (j.status === 'offered') === (tab === 'Chờ nhận'))
  return (
    <SafeAreaProvider>
      <SafeAreaView style={{ flex: 1, backgroundColor: '#eff5f1' }}>
        <StatusBar style="dark" />
        <ScrollView
          pointerEvents={busy ? 'none' : 'auto'}
          keyboardShouldPersistTaps="handled"
          refreshControl={
            <RefreshControl
              refreshing={busy}
              onRefresh={() => {
                if (user) run(load)
              }}
            />
          }
          contentContainerStyle={s.main}
        >
          <View style={[s.card, { backgroundColor: '#103e35', padding: 22 }]}>
            <Text style={{ color: '#b6ed92', letterSpacing: 2, fontWeight: '800' }}>
              FRESHMART / GIAO HÀNG
            </Text>
            <Text style={{ fontSize: 27, fontWeight: '800', color: 'white' }}>
              {user
                ? user.branch + ' · ' + (!shift ? 'Ngoài ca' : ready ? 'Sẵn sàng' : 'Tạm dừng')
                : 'Bắt đầu hành trình'}
            </Text>
            <Text style={{ color: '#e0f4e9' }}>
              {user ? user.name : 'Nhận chuyến và bàn giao COD tại chi nhánh'}
            </Text>
            {shift && (
              <Text style={{ color: 'white' }}>
                Ca #{shift.id} · Chờ nộp{' '}
                {money(
                  cash.filter((c) => c.status === 'collected').reduce((v, c) => v + c.amount, 0),
                )}
              </Text>
            )}
          </View>
          {busy && <ActivityIndicator color="#11634c" />}
          {!!msg && (
            <Text accessibilityRole="alert" style={s.warn}>
              {msg}
            </Text>
          )}
          {!user ? (
            <SignIn
              run={run}
              done={async (u) => {
                await save(u)
                setUser(u)
                await load()
              }}
            />
          ) : (
            <>
              <View style={s.row}>
                <Btn
                  title={!shift ? 'Vào ca' : ready ? 'Tạm dừng' : 'Sẵn sàng'}
                  onPress={() => change(!shift ? 'start' : ready ? 'pause' : 'ready')}
                />
                <Btn light title="Đồng bộ" onPress={() => run(load)} />
                {shift && <Btn light title="Kết ca" onPress={() => change('end')} />}
              </View>
              {shift && (
                <>
                  <View style={s.row}>
                    {['Chuyến của tôi', 'Chờ nhận', 'COD'].map((t) => (
                      <Btn
                        key={t}
                        light={t !== tab}
                        title={t}
                        onPress={() => {
                          setTab(t)
                          run(load)
                        }}
                      />
                    ))}
                  </View>
                  {tab === 'COD' ? (
                    <View style={s.card}>
                      <Text style={s.title}>Đối soát ca #{shift.id}</Text>
                      {!cash.length && <Text>Chưa có khoản thu</Text>}
                      {cash.map((c) => (
                        <Text key={c.id}>
                          #{c.delivery_id} · {money(c.amount)} · {labels[c.status]}
                          {c.received != null ? ' · Quầy nhận ' + money(c.received) : ''}
                        </Text>
                      ))}
                    </View>
                  ) : (
                    <>
                      {!visible.length && (
                        <View style={s.card}>
                          <Text>
                            {tab === 'Chờ nhận' && !ready
                              ? 'Chọn Sẵn sàng để nhận chuyến mới.'
                              : 'Chưa có chuyến. Đồng bộ để cập nhật.'}
                          </Text>
                        </View>
                      )}
                      {visible.map((j) => (
                        <Card key={j.id + '-' + j.version} job={j} submit={submit} />
                      ))}
                    </>
                  )}
                </>
              )}
              {Platform.OS !== 'web' && (
                <View style={s.row}>
                  <Btn
                    light
                    title="Bật thông báo"
                    onPress={() =>
                      run(async () => {
                        const push = await import('expo-notifications')
                        if (!(await push.requestPermissionsAsync()).granted)
                          throw new RequestError('Chưa cấp quyền thông báo', 400)
                        const token = (await push.getDevicePushTokenAsync()).data
                        await api('shipper/device', { platform: Platform.OS, token })
                        setMsg('Đã đăng ký thiết bị')
                      })
                    }
                  />
                  <Btn
                    light
                    title="Tắt thông báo"
                    onPress={() =>
                      run(async () => {
                        await api('shipper/device', { platform: Platform.OS })
                        setMsg('Đã tắt thông báo')
                      })
                    }
                  />
                </View>
              )}
              <Btn
                light
                title="Đăng xuất thiết bị"
                onPress={() =>
                  run(async () => {
                    await api('shipper/logout', {})
                    await clear()
                  })
                }
              />
            </>
          )}
        </ScrollView>
      </SafeAreaView>
    </SafeAreaProvider>
  )
}
const s = StyleSheet.create({
  main: {
    width: '100%',
    maxWidth: 580,
    alignSelf: 'center',
    padding: 16,
    gap: 14,
    paddingBottom: 56,
  },
  card: { backgroundColor: 'white', borderRadius: 20, padding: 18, gap: 14 },
  title: { fontSize: 21, fontWeight: '800', color: '#113f34' },
  sub: { fontSize: 15, fontWeight: '700', color: '#28584b' },
  row: { flexDirection: 'row', flexWrap: 'wrap', alignItems: 'center', gap: 8 },
  btn: {
    minHeight: 46,
    borderRadius: 14,
    paddingHorizontal: 14,
    backgroundColor: '#087453',
    alignItems: 'center',
    justifyContent: 'center',
  },
  light: { backgroundColor: '#daeae1' },
  badge: {
    color: '#175640',
    backgroundColor: '#d9f6b7',
    padding: 9,
    borderRadius: 12,
    fontWeight: '700',
  },
  input: {
    borderWidth: 1,
    borderColor: '#c7d9d0',
    padding: 14,
    borderRadius: 12,
    fontSize: 16,
    color: '#12372e',
  },
  warn: { color: '#84381d', padding: 12, borderRadius: 12, backgroundColor: '#ffeddf' },
})
