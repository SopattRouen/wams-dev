// Today's date (Y-m-d) on the user's clock. toISOString() is UTC, which in
// Cambodia (UTC+7) is still yesterday until 7 a.m.
export const localToday = (date = new Date()) => {
  const pad = (n) => String(n).padStart(2, "0");

  return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
};
