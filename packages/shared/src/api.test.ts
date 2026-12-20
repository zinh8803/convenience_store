import { afterEach, describe, expect, it, vi } from "vitest";
import { api, ApiError, csrfToken } from "./api";
import { formatTime, formatVnd } from "./format";

afterEach(() => vi.unstubAllGlobals());
describe("HTTP contract", () => {
  it("accepts 204 without trying to decode JSON", async () => {
    const response = new Response(null, { status: 204 });
    const read = vi.spyOn(response, "json");
    vi.stubGlobal("fetch", vi.fn().mockResolvedValue(response));
    expect(await api("/sanctum/csrf-cookie")).toBeUndefined();
    expect(read).not.toHaveBeenCalled();
  });
  it("unwraps data and binds requests to the current host", async () => {
    const fetch = vi
      .fn()
      .mockResolvedValue(Response.json({ data: { id: "01" } }));
    vi.stubGlobal("fetch", fetch);
    expect(await api("/api/v1/me")).toEqual({ id: "01" });
    expect(fetch.mock.calls[0][1].credentials).toBe("same-origin");
  });
  it("retains error codes, field errors and request IDs", async () => {
    vi.stubGlobal(
      "fetch",
      vi.fn().mockResolvedValue(
        Response.json(
          {
            error: {
              code: "VALIDATION_FAILED",
              message: "Invalid",
              fields: { name: ["Required"] },
            },
            request_id: "rq_42",
          },
          { status: 422 },
        ),
      ),
    );
    await expect(api("/api/v1/me")).rejects.toMatchObject({
      status: 422,
      code: "VALIDATION_FAILED",
      requestId: "rq_42",
      fields: { name: ["Required"] },
    });
  });
  it("does not replay writes after CSRF errors", async () => {
    const fetch = vi.fn().mockResolvedValue(
      Response.json(
        {
          error: { code: "CSRF_MISMATCH", message: "Reload" },
          request_id: "rq_1",
        },
        { status: 419 },
      ),
    );
    vi.stubGlobal("fetch", fetch);
    await expect(
      api("/api/v1/orders", { method: "POST" }),
    ).rejects.toBeInstanceOf(ApiError);
    expect(fetch).toHaveBeenCalledTimes(1);
  });
  it("sends decoded CSRF cookie for writes", async () => {
    vi.stubGlobal("document", { cookie: "unrelated=a; XSRF-TOKEN=a%2Bb%3D" });
    const fetch = vi
      .fn()
      .mockResolvedValue(new Response(null, { status: 204 }));
    vi.stubGlobal("fetch", fetch);
    await api("/api/v1/orders", { method: "POST", body: "{}" });
    expect(fetch.mock.calls[0][1].headers.get("X-XSRF-TOKEN")).toBe("a+b=");
    expect(csrfToken("")).toBeUndefined();
  });
  it("reports HTML proxy failures with header request ID", async () => {
    vi.stubGlobal(
      "fetch",
      vi.fn().mockResolvedValue(
        new Response("<html>Bad Gateway</html>", {
          status: 502,
          headers: { "X-Request-Id": "rq_proxy" },
        }),
      ),
    );
    await expect(api("/api/v1/health")).rejects.toMatchObject({
      status: 502,
      requestId: "rq_proxy",
    });
  });
  it("refuses cross-origin paths", async () => {
    await expect(api("https://example.com/api/me")).rejects.toThrow(
      "same-origin",
    );
    await expect(api("//example.com/api/me")).rejects.toThrow("same-origin");
  });
  it("formats VND integers and displays UTC in Vietnam time", () => {
    expect(formatVnd(74000)).toContain("74.000");
    expect(formatTime("2026-12-17T06:00:00Z")).toContain("13:00");
  });
});
