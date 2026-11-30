// Lesson page: big material tabs (Video / Presentations / Simulators / Quiz) and the RU/KY video switch.
// Tabs follow the WAI-ARIA tabs pattern: arrow keys, Home and End move between them.
// The open tab is kept in the address (#quiz), so a link or a reload opens the same tab.
(() => {
  const root = document.querySelector("[data-chemlab-tabs]");
  if (root) {
    const tabs = [...root.querySelectorAll('[role="tab"]')];
    const panels = [...root.querySelectorAll("[data-panel]")];
    const names = tabs.map((tab) => tab.dataset.tab);

    const activate = (name, { focus = false, remember = true } = {}) => {
      if (!names.includes(name)) return false;
      tabs.forEach((tab) => {
        const on = tab.dataset.tab === name;
        tab.classList.toggle("is-active", on);
        tab.setAttribute("aria-selected", on ? "true" : "false");
        tab.tabIndex = on ? 0 : -1;
        if (on && focus) tab.focus();
      });
      panels.forEach((panel) => {
        panel.hidden = panel.dataset.panel !== name;
      });
      if (remember) history.replaceState(null, "", `#${name}`);
      return true;
    };

    tabs.forEach((tab, index) => {
      tab.addEventListener("click", () => activate(tab.dataset.tab));
      tab.addEventListener("keydown", (event) => {
        const last = tabs.length - 1;
        const target = {
          ArrowRight: index === last ? 0 : index + 1,
          ArrowLeft: index === 0 ? last : index - 1,
          Home: 0,
          End: last,
        }[event.key];
        if (target === undefined) return;
        event.preventDefault();
        activate(tabs[target].dataset.tab, { focus: true });
      });
    });

    // Links such as "Take the quiz" open another tab and bring it into view.
    root.addEventListener("click", (event) => {
      const link = event.target.closest("[data-goto]");
      if (!link) return;
      event.preventDefault();
      if (activate(link.dataset.goto)) {
        const tab = tabs.find((t) => t.dataset.tab === link.dataset.goto);
        tab.focus({ preventScroll: true });
        root.scrollIntoView({ behavior: "smooth", block: "start" });
      }
    });

    const fromHash = () => activate(location.hash.slice(1), { remember: false });
    fromHash();
    window.addEventListener("hashchange", fromHash);
  }

  const video = document.querySelector("[data-chemlab-video]");
  if (video) {
    const iframe = video.querySelector("iframe");
    const langButtons = [...video.querySelectorAll("[data-lang]")];
    langButtons.forEach((btn) => {
      btn.addEventListener("click", () => {
        if (!iframe) return;
        const id = iframe.getAttribute(`data-${btn.dataset.lang}`);
        if (!id) return;
        iframe.src = `https://www.youtube-nocookie.com/embed/${encodeURIComponent(id)}`;
        langButtons.forEach((b) => {
          b.classList.toggle("is-active", b === btn);
          b.setAttribute("aria-pressed", b === btn ? "true" : "false");
        });
      });
    });
  }
})();
