(() => {
  const root = document.querySelector("[data-chemlab-tabs]");
  if (!root) return;

  const buttons = [...root.querySelectorAll("[data-tab]")];
  const panels = [...root.querySelectorAll("[data-panel]")];

  const activate = (name) => {
    buttons.forEach((btn) => {
      const on = btn.getAttribute("data-tab") === name;
      btn.classList.toggle("is-active", on);
      btn.setAttribute("aria-selected", on ? "true" : "false");
    });
    panels.forEach((panel) => {
      panel.hidden = panel.getAttribute("data-panel") !== name;
    });
  };

  buttons.forEach((btn) => {
    btn.addEventListener("click", () => activate(btn.getAttribute("data-tab")));
  });

  const video = document.querySelector("[data-chemlab-video]");
  if (video) {
    const iframe = video.querySelector("iframe");
    const langButtons = [...video.querySelectorAll("[data-lang]")];
    langButtons.forEach((btn) => {
      btn.addEventListener("click", () => {
        if (!iframe) return;
        const lang = btn.getAttribute("data-lang");
        const id = iframe.getAttribute(`data-${lang}`);
        if (!id) return;
        iframe.src = `https://www.youtube-nocookie.com/embed/${encodeURIComponent(id)}`;
        langButtons.forEach((b) => b.classList.toggle("is-active", b === btn));
      });
    });
  }
})();
