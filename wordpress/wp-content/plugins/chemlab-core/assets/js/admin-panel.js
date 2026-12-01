// Admin panel: filters the lessons table by search text and grade, without reloading the page.
const root = document.querySelector('[data-chemlab-admin-panel]');

if (root) {
  const t = JSON.parse(root.dataset.i18n);
  const search = root.querySelector('[data-filter="search"]');
  const grade = root.querySelector('[data-filter="grade"]');
  const rows = [...root.querySelectorAll('tr[data-row]')];
  const noMatch = root.querySelector('tr[data-no-match]');
  const count = root.querySelector('[data-count]');

  const apply = () => {
    const words = search.value.trim().toLowerCase().split(/\s+/).filter(Boolean);
    const wanted = grade.value;
    let shown = 0;

    rows.forEach((row) => {
      const match = (!wanted || row.dataset.grade === wanted)
        && words.every((word) => row.dataset.search.includes(word));
      row.hidden = !match;
      if (match) shown += 1;
    });

    if (noMatch) noMatch.hidden = shown > 0 || rows.length === 0;
    count.textContent = (shown === 1 ? t.one : t.count).replace('%d', shown);
  };

  search.addEventListener('input', apply);
  grade.addEventListener('change', apply);
}
