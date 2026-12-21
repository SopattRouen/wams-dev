// 189500 → "One hundred eighty-nine thousand five hundred"
export const amountInWords = (value) => {
  const n = Math.floor(Number(value) || 0);
  if (n === 0) return "Zero";
  const ones = ["", "one", "two", "three", "four", "five", "six", "seven", "eight", "nine", "ten", "eleven", "twelve",
    "thirteen", "fourteen", "fifteen", "sixteen", "seventeen", "eighteen", "nineteen"];
  const tens = ["", "", "twenty", "thirty", "forty", "fifty", "sixty", "seventy", "eighty", "ninety"];
  const below1000 = (x) => {
    const parts = [];
    if (x >= 100) {
      parts.push(`${ones[Math.floor(x / 100)]} hundred`);
      x %= 100;
    }
    if (x >= 20) {
      parts.push(tens[Math.floor(x / 10)] + (x % 10 ? `-${ones[x % 10]}` : ""));
    } else if (x > 0) {
      parts.push(ones[x]);
    }
    return parts.join(" ");
  };
  const scales = [[1e9, "billion"], [1e6, "million"], [1e3, "thousand"], [1, ""]];
  let rest = n;
  const words = [];
  for (const [size, name] of scales) {
    const chunk = Math.floor(rest / size);
    if (chunk) {
      words.push(`${below1000(chunk)}${name ? ` ${name}` : ""}`);
      rest %= size;
    }
  }
  const text = words.join(" ");
  return text.charAt(0).toUpperCase() + text.slice(1);
};