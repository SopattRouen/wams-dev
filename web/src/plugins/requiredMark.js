// Every field whose rules include a "required" rule gets a red * after its
// label, app-wide, with no change in the forms. A rule counts as required
// when it is requiredValidator or is flagged `isRequired = true`.
// The mark is a data attribute (not a class) so Vue's own class updates on
// the field don't remove it; the * itself is drawn in styles.scss.
const isRequired = (rules) =>
  Array.isArray(rules) && rules.some((r) => typeof r === "function" && r.isRequired === true);

const mark = (vm) => {
  const el = vm.$el;
  if (!el || el.nodeType !== 1 || !vm.$props || !("rules" in vm.$props)) return;
  if (isRequired(vm.$props.rules)) el.setAttribute("data-required", "");
  else el.removeAttribute("data-required");
};

export default function (app) {
  app.mixin({
    mounted() {
      mark(this);
    },
    updated() {
      mark(this);
    },
  });
}
