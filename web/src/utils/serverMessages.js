import { useTranslateStore } from "@/stores/translate";

// The API answers in English. Known messages are shown in the user's
// language through these translation keys (server_messages.*); ":1", ":2" …
// in a translation are the numbers / names taken from the message. A message
// that isn't listed is shown as it came.
const RULES = [
  // Files / uploads
  [/^The upload is incomplete — please try again\.$/, "upload_incomplete"],
  [/^The file may not be greater than (\d+) kilobytes\.$/, "file_too_large_kb"],
  [/^The (.+) field must be a file of type: (.+)\.$/, "file_type"],
  [/^Something went wrong\.$/, "something_wrong"],
  // Laravel's own validation messages (shown under the field, so the field's
  // name is left out). Kept last: the messages above are more specific.
  [/^The .+ field is required\.$/, "v_required"],
  [/^The .+ field is required when .+\.$/, "v_required"],
  [/^The .+ has already been taken\.$/, "v_unique"],
  [/^The selected .+ is invalid\.$/, "v_invalid"],
  [/^The .+ field must not be greater than (\d+) characters\.$/, "v_max_chars"],
  [/^The .+ field must not be greater than (\d+) kilobytes\.$/, "v_max_kb"],
  [/^The .+ field must not be greater than (\d+)\.$/, "v_max_number"],
  [/^The .+ field must be at least (\d+) characters\.$/, "v_min_chars"],
  [/^The .+ field must be at least (\d+)\.$/, "v_min_number"],
  [/^The .+ field must be a valid date\.$/, "v_date"],
  [/^The .+ field must be a date after or equal to (.+)\.$/, "v_date_after_or_equal"],
  [/^The .+ field must be a date before or equal to (.+)\.$/, "v_date_before_or_equal"],
  [/^The .+ field must be a valid email address\.$/, "v_email"],
  [/^The .+ field must be an integer\.$/, "v_integer"],
  [/^The .+ field must be a number\.$/, "v_number"],
  [/^The .+ field must be an image\.$/, "v_image"],
  [/^The .+ field must be true or false\.$/, "v_boolean"],
  [/^The .+ field must only contain letters, numbers, dashes, and underscores\.$/, "v_alpha_dash"],
  [/^The .+ field format is invalid\.$/, "v_format"],
];

export const translateServerMessage = (message) => {
  if (!message || typeof message !== "string") return message;
  const t = useTranslateStore();
  for (const [pattern, key] of RULES) {
    const match = message.match(pattern);
    if (!match) continue;
    const text = t.t(`server_messages.${key}`, "");
    if (!text) return message;
    return match.slice(1).reduce((out, value, i) => out.replaceAll(`:${i + 1}`, value), text);
  }
  return message;
};

// Translate an API error body in place: `error`, `message` and every
// validation message under `errors` — so forms showing them get them too.
export const translateErrorBody = (data) => {
  if (!data || typeof data !== "object") return data;
  if (typeof data.error === "string") data.error = translateServerMessage(data.error);
  if (typeof data.message === "string") data.message = translateServerMessage(data.message);
  if (data.errors && typeof data.errors === "object") {
    for (const field of Object.keys(data.errors)) {
      const value = data.errors[field];
      data.errors[field] = Array.isArray(value) ? value.map(translateServerMessage) : translateServerMessage(value);
    }
  }
  return data;
};
