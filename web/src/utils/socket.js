import { io } from "socket.io-client";
import { ref } from "vue";

// Live "something changed" signals from the socket server (MCC/socket). The
// API signals after e.g. a new chat message; the page then refetches from the
// API as usual. Without VITE_SOCKET_URL the pages just poll as before.
const rawUrl = (import.meta.env.VITE_SOCKET_URL || "").trim();

// socket.io-client reads any path in the URL as a *namespace*, so
// "https://host/socket" or "https://host/socket.io" fails with
// "Invalid namespace". Only the origin goes to io(); a path prefix (from a
// reverse proxy, e.g. location /socket/) becomes the engine path instead:
//   https://host           -> wss://host/socket.io/
//   https://host/socket    -> wss://host/socket/socket.io/
//   https://host/socket.io -> wss://host/socket.io/   (suffix tolerated)
const parseSocketUrl = value => {
  if (!value || value.startsWith("__VITE_")) return null; // unset / placeholder not injected
  try {
    const parsed = new URL(value, window.location.origin);
    const prefix = parsed.pathname.replace(/\/+$/, "").replace(/\/socket\.io$/, "");

    return { origin: parsed.origin, path: `${prefix}/socket.io` };
  }
  catch {
    console.warn(`[socket] invalid VITE_SOCKET_URL "${value}", realtime disabled`);

    return null;
  }
};

const target = parseSocketUrl(rawUrl);

export const isRealtimeEnabled = Boolean(target);

// For the header indicator: "disabled" (no VITE_SOCKET_URL), "connecting",
// "connected" or "disconnected".
export const socketStatus = ref(isRealtimeEnabled ? "disconnected" : "disabled");

// With live signals, polling is only a safety net for a dropped connection.
export const REALTIME_FALLBACK_POLL_MS = 120 * 1000;

// One connection for the whole tab, open only while something listens
// (see useRealtimeEvent) — so logging out, which leaves those pages, closes it.
let socket = null;
let listeners = 0;

const getSocket = () => {
  if (!socket) {
    socket = io(target.origin, {
      path: target.path,
      transports: ["websocket"],
      autoConnect: false,

      // Read on every (re)connect, so the refreshed login token is used.
      auth: cb => cb({ token: localStorage.getItem("token") }),
    });

    // The server drops the connection when the login token expires.
    socket.on("disconnect", reason => {
      if (reason === "io server disconnect" && listeners > 0) socket.connect();
      socketStatus.value = socket.active ? "connecting" : "disconnected";
    });

    socket.on("connect", () => { socketStatus.value = "connected"; });

    // active = socket.io will retry by itself; otherwise it was refused (e.g. expired token).
    socket.on("connect_error", () => {
      socketStatus.value = socket.active ? "connecting" : "disconnected";
    });
    socket.io.on("reconnect_attempt", () => { socketStatus.value = "connecting"; });
  }

  return socket;
};

// A refused connection (expired token) doesn't retry by itself; this is
// called again on tab focus and on each fallback poll, after the API client
// has had a chance to refresh the token.
export const ensureConnected = () => {
  if (!isRealtimeEnabled || !listeners) return;
  const s = getSocket();
  if (!s.connected && !s.active && localStorage.getItem("token")) {
    socketStatus.value = "connecting";
    s.connect();
  }
};

export const acquireSocket = () => {
  listeners++;
  ensureConnected();

  return getSocket();
};

export const releaseSocket = () => {
  listeners = Math.max(0, listeners - 1);
  if (!listeners && socket) {
    socket.disconnect();
    socketStatus.value = "disconnected";
  }
};
