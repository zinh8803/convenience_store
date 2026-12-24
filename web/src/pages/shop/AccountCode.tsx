import { useState } from 'react'
import { message, request } from '../../data/storeData'
import { useStore } from '../../state/storeContext'

export function AccountCode({ channel }: { channel: 'email' | 'phone' | 'recovery' }) {
  const [waiting, setWaiting] = useState(false)
  const [busy, lock] = useState(false)
  const [feedback, show] = useState('')
  const { mutate } = useStore()
  const recovery = channel === 'recovery'
  const label = recovery
    ? 'Quên mật khẩu?'
    : channel === 'email'
      ? 'Xác minh email'
      : 'Xác minh số điện thoại'
  async function send(body: Record<string, FormDataEntryValue>) {
    const path = recovery ? 'auth/recover' : 'me/verify'
    const result = await request<{ message: string }>(path, {
      method: 'POST',
      body: recovery ? { identifier: body.identifier } : { channel },
    })
    setWaiting(true)
    show(result.message)
  }
  return (
    <details>
      <summary>{label}</summary>
      <form
        className="live-form"
        onSubmit={async (e) => {
          e.preventDefault()
          const form = e.currentTarget
          const body = Object.fromEntries(new FormData(form))
          if (recovery) {
            body.identifier = body.recovery_identifier
            delete body.recovery_identifier
          }
          if (busy) return
          lock(true)
          show('')
          try {
            if (!waiting) await send(body)
            else if (recovery) {
              const result = await request<{ message: string }>('auth/reset', {
                method: 'POST',
                body,
              })
              form.reset()
              setWaiting(false)
              show(result.message)
            } else if (
              await mutate(
                'me/verify',
                { method: 'POST', body: { channel, otp: body.otp } },
                'Đã xác minh',
              )
            ) {
              setWaiting(false)
            }
          } catch (err) {
            show(message(err))
          } finally {
            lock(false)
          }
        }}
      >
        {recovery && (
          <>
            <p>Nhập email hoặc số điện thoại đăng nhập. Mã được gửi đến liên hệ đã xác minh.</p>
            <input
              name="recovery_identifier"
              required
              className="input"
              autoComplete="username"
              readOnly={waiting}
              placeholder="Email hoặc số điện thoại"
            />
          </>
        )}
        {waiting && (
          <>
            <input
              className="input"
              name="otp"
              autoComplete="one-time-code"
              inputMode="numeric"
              pattern="[0-9]{6}"
              required
              placeholder="Mã xác nhận 6 chữ số"
            />
            {recovery && (
              <>
                <input
                  className="input"
                  type="password"
                  autoComplete="new-password"
                  name="password"
                  minLength={8}
                  maxLength={128}
                  required
                  placeholder="Mật khẩu mới"
                />
                <input
                  className="input"
                  type="password"
                  autoComplete="new-password"
                  name="password_confirmation"
                  minLength={8}
                  maxLength={128}
                  required
                  placeholder="Nhập lại mật khẩu mới"
                />
              </>
            )}
          </>
        )}
        {feedback && <p role="status">{feedback}</p>}
        <button className="btn btn-primary" disabled={busy}>
          {waiting ? (recovery ? 'Đặt lại mật khẩu' : 'Xác nhận mã') : 'Gửi mã xác nhận'}
        </button>
        {waiting && (
          <button
            className="btn btn-outline"
            disabled={busy}
            type="button"
            onClick={() => {
              setWaiting(false)
              show('')
            }}
          >
            Yêu cầu mã mới
          </button>
        )}
      </form>
    </details>
  )
}
