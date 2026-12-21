// The system config (GET /config) is cached in localStorage and read at
// module-load time (themeConfig.js), so a corrupt value — e.g. the literal
// string "undefined", or an HTML error page that was cached — would crash the
// whole app before it renders. Every read goes through here instead: a bad
// value is discarded and the next getConfig() call re-caches a good one.
export const readCachedConfig = () => {
  try {
    const parsed = JSON.parse(localStorage.getItem("config") ?? "null");
    if (parsed && typeof parsed === "object" && !Array.isArray(parsed)) return parsed;
  } catch {
    /* fall through */
  }
  try {
    localStorage.removeItem("config");
  } catch {
    /* storage unavailable — ignore */
  }
  return {};
};
