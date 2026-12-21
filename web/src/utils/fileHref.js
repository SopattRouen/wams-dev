// Resolve a stored file reference to a usable URL.
//
// Dynamic-form file fields come back from the API as an absolute URL with a
// 15-minute ?token= (private storage). Older references — and profile /
// payment images — are still relative paths on the public disk and need
// VITE_FILE_URL prepended.
export const fileHref = (ref) => {
  if (!ref) return "";
  // Absolute URLs, and local previews (blob: / data:) of a picked file.
  return /^(https?:\/\/|blob:|data:)/i.test(ref)
    ? ref
    : `${import.meta.env.VITE_FILE_URL}${ref}`;
};

// True when the reference points at an image — checks the file extension on
// a plain path or on the URL's own path segment.
export const isImageRef = (ref) => {
  if (!ref) return false;
  const imageExt = /\.(png|jpe?g|gif|webp|svg|avif)$/i;
  try {
    return imageExt.test(new URL(ref, "http://x").pathname);
  } catch {
    return imageExt.test(ref);
  }
};

// The photo to show for a user: their profile photo
// (user_information.profile_url — a member's portrait, possibly a token URL
// for an imported old-system photo), else the account avatar. The API sends
// it as user.information.profile_url wherever a user's avatar is shown.
export const userPhoto = (user) => {
  const ref = user?.information?.profile_url || user?.avatar;

  return ref ? fileHref(ref) : "";
};

// Initials for a person without a photo: "ROEUN SOPHAT" → "RS",
// "roeunsophat" → "RO". A Khmer-only name gives its first letter (Khmer
// letters reshape when two stand side by side); an English name, when the
// record has one, is preferred.
export const userInitials = (user) => {
  const latin = (v) => /^[\x00-\x7F]+$/.test(v || "");
  const candidates = [user?.name, user?.full_name, user?.first_name, user?.full_name_en, user?.name_en, user?.email]
    .map((v) => String(v || "").trim())
    .filter(Boolean);
  const name = candidates.find(latin) || candidates[0] || "";
  if (!name) return "?";
  if (!latin(name)) return Array.from(name)[0];
  const words = name.split(/\s+/).filter(Boolean);
  const letters = words.length > 1 ? words[0][0] + words[1][0] : words[0].slice(0, 2);

  return letters.toUpperCase();
};
