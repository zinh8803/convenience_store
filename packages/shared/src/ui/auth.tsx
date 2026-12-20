import { useEffect, useState, type FormEvent } from "react";
import { api, ApiError } from "../api";
import type { Identity } from "../contracts";
import { formatTime } from "../format";
import { Button, Input } from "./atoms";

function phoneNumber(value: string) {
  const compact = value.replace(/[\s.-]/g, "");
  return compact.startsWith("0") ? `+84${compact.slice(1)}` : compact;
}

export function AuthForm({
  admin = false,
  onAuthenticated,
}: {
  admin?: boolean;
  onAuthenticated: (identity: Identity) => void;
}) {
  const [mode, setMode] = useState<"login" | "register" | "verify" | "reset">(
    "login",
  );
  const [phone, setPhone] = useState("");
  const [password, setPassword] = useState("");
  const [confirmation, setConfirmation] = useState("");
  const [name, setName] = useState("");
  const [otp, setOtp] = useState("");
  const [challenge, setChallenge] = useState("");
  const [busy, setBusy] = useState(false);
  const [message, setMessage] = useState("");
  const [error, setError] = useState("");
  const [unverified, setUnverified] = useState(false);
  const switchMode = (value: typeof mode) => {
    setMode(value);
    setError("");
    setMessage("");
    setPassword("");
    setConfirmation("");
    setOtp("");
    setChallenge("");
    setUnverified(false);
  };
  const requestChallenge = async (purpose: "verify" | "reset") => {
    await api("/sanctum/csrf-cookie");
    const result = await api<{ challenge_id: string }>(
      "/api/v1/auth/otp/challenge",
      {
        method: "POST",
        body: JSON.stringify({ phone: phoneNumber(phone), purpose }),
      },
    );
    setChallenge(result!.challenge_id);
    setMessage("Yêu cầu xác minh đã được ghi nhận. Mã có hiệu lực 5 phút.");
  };
  async function submit(event: FormEvent) {
    event.preventDefault();
    setBusy(true);
    setError("");
    setMessage("");
    try {
      await api("/sanctum/csrf-cookie");
      if (mode === "login") {
        const identity = await api<Identity>("/api/v1/auth/web/login", {
          method: "POST",
          body: JSON.stringify({
            phone: phoneNumber(phone),
            password,
            ...(admin ? { otp } : {}),
          }),
        });
        setPassword("");
        setOtp("");
        onAuthenticated(identity!);
      } else if (mode === "register") {
        const result = await api<{ challenge_id: string }>(
          "/api/v1/auth/register",
          {
            method: "POST",
            body: JSON.stringify({
              phone: phoneNumber(phone),
              display_name: name,
              password,
              password_confirmation: confirmation,
            }),
          },
        );
        setChallenge(result!.challenge_id);
        setMode("verify");
        setPassword("");
        setConfirmation("");
        setMessage("Xác minh số điện thoại để hoàn tất tạo tài khoản.");
      } else if (mode === "verify") {
        if (!challenge) {
          await requestChallenge("verify");
        } else {
          await api("/api/v1/auth/phone/verify", {
            method: "POST",
            body: JSON.stringify({ challenge_id: challenge, otp }),
          });
          switchMode("login");
          setMessage("Số điện thoại đã xác minh. Bạn có thể đăng nhập.");
        }
      } else if (!challenge) {
        await requestChallenge("reset");
      } else {
        await api("/api/v1/auth/password/reset", {
          method: "POST",
          body: JSON.stringify({
            challenge_id: challenge,
            otp,
            password,
            password_confirmation: confirmation,
          }),
        });
        switchMode("login");
        setMessage("Đã đặt lại mật khẩu và đăng xuất các thiết bị cũ.");
      }
    } catch (err) {
      setError(
        err instanceof ApiError
          ? `${err.message}${err.requestId ? ` (Mã tra cứu: ${err.requestId})` : ""}`
          : "Không kết nối được dịch vụ. Vui lòng thử lại.",
      );
      setUnverified(err instanceof ApiError && err.code === "PHONE_UNVERIFIED");
    } finally {
      setBusy(false);
    }
  }
  const hasPassword =
    mode === "login" ||
    mode === "register" ||
    (mode === "reset" && !!challenge);
  return (
    <section className="auth-form">
      <h2>
        {mode === "login"
          ? admin
            ? "Đăng nhập nhân viên"
            : "Chào bạn, ghé tiệm nhé!"
          : mode === "register"
            ? "Tạo tài khoản"
            : mode === "verify"
              ? "Xác minh số điện thoại"
              : "Khôi phục tài khoản"}
      </h2>
      <form onSubmit={submit}>
        {(!challenge || mode === "login") && (
          <label>
            Số điện thoại
            <Input
              type="tel"
              autoComplete="tel"
              value={phone}
              onChange={(e) => setPhone(e.target.value)}
              required
              placeholder="090… hoặc +8490…"
            />
          </label>
        )}
        {mode === "register" && (
          <label>
            Tên hiển thị
            <Input
              value={name}
              onChange={(e) => setName(e.target.value)}
              required
              maxLength={100}
              autoComplete="name"
            />
          </label>
        )}
        {hasPassword && (
          <label>
            {mode === "reset" ? "Mật khẩu mới (ít nhất 12 ký tự)" : "Mật khẩu"}
            <Input
              type="password"
              autoComplete={
                mode === "login" ? "current-password" : "new-password"
              }
              value={password}
              onChange={(e) => setPassword(e.target.value)}
              required
              minLength={mode === "login" ? 1 : 12}
              maxLength={72}
            />
          </label>
        )}
        {(mode === "register" || (mode === "reset" && !!challenge)) && (
          <label>
            Nhập lại mật khẩu
            <Input
              type="password"
              autoComplete="new-password"
              value={confirmation}
              onChange={(e) => setConfirmation(e.target.value)}
              required
              minLength={12}
              maxLength={72}
            />
          </label>
        )}
        {((admin && mode === "login") || !!challenge) && (
          <label>
            {admin && mode === "login"
              ? "Mã từ ứng dụng xác thực"
              : "Mã xác minh 6 số"}
            <Input
              inputMode="numeric"
              autoComplete="one-time-code"
              pattern="[0-9]{6}"
              maxLength={6}
              value={otp}
              onChange={(e) => setOtp(e.target.value)}
              required
            />
          </label>
        )}
        {error && (
          <p className="form-error" role="alert">
            {error}
          </p>
        )}
        {message && (
          <p className="form-message" role="status">
            {message}
          </p>
        )}
        <Button disabled={busy} type="submit">
          {busy
            ? "Đang xử lý…"
            : mode === "login"
              ? "Đăng nhập"
              : mode === "register"
                ? "Tạo tài khoản"
                : !challenge
                  ? "Yêu cầu mã xác minh"
                  : "Xác nhận"}
        </Button>
      </form>
      {unverified && (
        <Button className="text-button" onClick={() => switchMode("verify")}>
          Xác minh số điện thoại
        </Button>
      )}
      <div className="auth-links">
        {mode !== "login" && (
          <Button className="text-button" onClick={() => switchMode("login")}>
            Quay lại đăng nhập
          </Button>
        )}
        {mode === "login" && (
          <>
            <Button className="text-button" onClick={() => switchMode("reset")}>
              Quên mật khẩu?
            </Button>
            {!admin && (
              <Button
                className="text-button"
                onClick={() => switchMode("register")}
              >
                Đăng ký tài khoản
              </Button>
            )}
          </>
        )}
      </div>
      {challenge && (
        <div className="auth-note">
          <strong>Môi trường thử — chưa gửi SMS thật</strong>
          <span>Mã yêu cầu: {challenge}</span>
          <span>Người vận hành có thể lấy mã trong hộp thư thử riêng.</span>
        </div>
      )}
    </section>
  );
}

interface Session {
  id: string;
  audience: string;
  device_label: string;
  last_seen_at: string;
  expires_at: string;
  current: boolean;
}
export function SessionManager({
  identity,
  onLoggedOut,
}: {
  identity: Identity;
  onLoggedOut: () => void;
}) {
  const [sessions, setSessions] = useState<Session[]>([]);
  const [error, setError] = useState("");
  const [message, setMessage] = useState("");
  const [busy, setBusy] = useState(false);
  const [needsReauth, setNeedsReauth] = useState(false);
  const [password, setPassword] = useState("");
  const [otp, setOtp] = useState("");
  const load = async () => {
    try {
      setSessions((await api<Session[]>("/api/v1/auth/sessions")) ?? []);
    } catch (err) {
      handleError(err);
    }
  };
  const handleError = (err: unknown) => {
    if (err instanceof ApiError && err.code === "REAUTH_REQUIRED")
      setNeedsReauth(true);
    if (
      err instanceof ApiError &&
      err.status === 401 &&
      err.code !== "INVALID_CREDENTIALS"
    ) {
      onLoggedOut();
      return;
    }
    setError(
      err instanceof ApiError ? err.message : "Không thể kết nối dịch vụ.",
    );
  };
  useEffect(() => {
    void load();
  }, [identity.session_id]);
  const mutate = async (path: string, method: string, confirmation: string) => {
    if (!window.confirm(confirmation)) return;
    setBusy(true);
    setError("");
    setMessage("");
    try {
      await api(path, { method });
      if (path.endsWith("/logout") || path.endsWith("/logout-all"))
        onLoggedOut();
      else await load();
    } catch (err) {
      handleError(err);
    } finally {
      setBusy(false);
    }
  };
  const reauth = async (event: FormEvent) => {
    event.preventDefault();
    setBusy(true);
    setError("");
    try {
      await api("/api/v1/auth/reauth", {
        method: "POST",
        body: JSON.stringify({ password, ...(otp ? { otp } : {}) }),
      });
      setNeedsReauth(false);
      setPassword("");
      setOtp("");
      setMessage(
        "Đã xác thực lại trong 5 phút. Hãy chọn và xác nhận thao tác đăng xuất bạn muốn thực hiện.",
      );
    } catch (err) {
      handleError(err);
    } finally {
      setBusy(false);
    }
  };
  return (
    <section className="session-manager">
      <div className="section-heading">
        <div>
          <span className="eyebrow">TÀI KHOẢN CỦA BẠN</span>
          <h2>Xin chào, {identity.display_name}</h2>
        </div>
        <Button
          disabled={busy}
          onClick={() =>
            void mutate(
              "/api/v1/auth/logout",
              "POST",
              "Đăng xuất trên trình duyệt này?",
            )
          }
        >
          Đăng xuất
        </Button>
      </div>
      <h3>Thiết bị đang đăng nhập</h3>
      <p className="muted">
        Thu hồi quyền truy cập của thiết bị bạn không còn sử dụng.
      </p>
      {error && (
        <p role="alert" className="form-error">
          {error}
        </p>
      )}
      {message && (
        <p role="status" className="form-message">
          {message}
        </p>
      )}
      <div className="session-list">
        {sessions.map((session) => (
          <article key={session.id}>
            <div>
              <strong>{session.device_label}</strong>
              <small>
                {session.audience === "ADMIN_WEB" ? "Quản trị" : "Web khách"} ·{" "}
                {session.current
                  ? "Thiết bị hiện tại"
                  : `Hoạt động ${formatTime(session.last_seen_at)}`}
              </small>
            </div>
            {!session.current && (
              <Button
                disabled={busy}
                onClick={() =>
                  void mutate(
                    `/api/v1/auth/sessions/${session.id}`,
                    "DELETE",
                    `Đăng xuất thiết bị “${session.device_label}”? Phiên hiện tại vẫn được giữ.`,
                  )
                }
              >
                Đăng xuất máy này
              </Button>
            )}
          </article>
        ))}
      </div>
      <div className="session-actions">
        <Button
          disabled={busy}
          onClick={() =>
            void mutate(
              "/api/v1/auth/logout-others",
              "POST",
              `Đăng xuất ${Math.max(0, sessions.length - 1)} phiên khác trên toàn tài khoản, gồm cả phiên quản trị?`,
            )
          }
        >
          Đăng xuất các máy khác
        </Button>
        <Button
          disabled={busy}
          onClick={() =>
            void mutate(
              "/api/v1/auth/logout-all",
              "POST",
              "Đăng xuất tất cả thiết bị trên toàn tài khoản, gồm cả trình duyệt này và các phiên quản trị?",
            )
          }
        >
          Đăng xuất tất cả
        </Button>
        <Button
          disabled={busy}
          className="text-button"
          onClick={() => void load()}
        >
          Tải lại danh sách
        </Button>
      </div>
      {needsReauth && (
        <form className="reauth-form" onSubmit={reauth}>
          <h3>Xác thực lại</h3>
          <p>
            Nhập mật khẩu. Nếu có phiên nhân viên liên quan, cần thêm mã mới từ
            ứng dụng xác thực.
          </p>
          <label>
            Mật khẩu
            <Input
              type="password"
              required
              autoComplete="current-password"
              value={password}
              onChange={(e) => setPassword(e.target.value)}
            />
          </label>
          <label>
            Mã xác thực nhân viên
            <Input
              inputMode="numeric"
              pattern="[0-9]{6}"
              maxLength={6}
              value={otp}
              onChange={(e) => setOtp(e.target.value)}
            />
          </label>
          <Button disabled={busy}>Xác thực lại</Button>
        </form>
      )}
    </section>
  );
}

export function AccountPage() {
  const [identity, setIdentity] = useState<Identity>();
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState("");
  const load = async () => {
    setLoading(true);
    setError("");
    try {
      setIdentity(await api<Identity>("/api/v1/me"));
    } catch (err) {
      if (!(err instanceof ApiError && [401, 403].includes(err.status)))
        setError("Không thể kiểm tra tài khoản. Vui lòng thử lại.");
    } finally {
      setLoading(false);
    }
  };
  useEffect(() => {
    void load();
  }, []);
  if (loading) return <div role="status">Đang kiểm tra tài khoản…</div>;
  if (error)
    return (
      <div role="alert">
        {error}
        <Button onClick={() => void load()}>Thử lại</Button>
      </div>
    );
  return identity ? (
    <SessionManager
      identity={identity}
      onLoggedOut={() => setIdentity(undefined)}
    />
  ) : (
    <div className="auth-panel">
      <AuthForm onAuthenticated={setIdentity} />
    </div>
  );
}
