// Experiments library: applies filters and sort as soon as they change, and keeps the
// address short and shareable (?grade=10,11&topic=heat-effect&sort=popular).
// Without JS the same form still works through its "Apply filters" button.
(() => {
  const form = document.querySelector("[data-chemlab-library]");
  if (!form) return;

  form.classList.add("is-enhanced");

  const go = () => {
    const parts = [];
    for (const name of ["grade", "material", "topic"]) {
      const values = [...form.querySelectorAll(`input[name="${name}[]"]:checked`)].map((box) =>
        encodeURIComponent(box.value)
      );
      if (values.length) parts.push(`${name}=${values.join(",")}`);
    }
    const search = form.elements.s.value.trim();
    if (search) parts.push(`s=${encodeURIComponent(search)}`);
    const sort = form.elements.sort.value;
    if (sort && sort !== "newest") parts.push(`sort=${encodeURIComponent(sort)}`);

    const base = form.getAttribute("action");
    window.location.assign(parts.length ? `${base}?${parts.join("&")}` : base);
  };

  form.addEventListener("submit", (event) => {
    event.preventDefault();
    go();
  });

  form.addEventListener("change", (event) => {
    if (event.target.matches('input[type="checkbox"], select')) go();
  });

  // On phones the filters start folded, unless some are already active.
  const filters = form.querySelector("[data-chemlab-filters]");
  if (filters && window.matchMedia("(max-width: 900px)").matches) {
    filters.open = !!form.querySelector('input[type="checkbox"]:checked');
  }
})();
