// Counts one view of this lesson per browser session (POST /chemlab/v1/lessons/{id}/view).
// sessionStorage is cleared when the tab or browser is closed, so a new session counts again.
(() => {
  const data = window.chemlabLessonView;
  if (!data || !data.endpoint) return;

  const key = `chemlab-viewed-${data.id}`;
  try {
    if (sessionStorage.getItem(key)) return;
    sessionStorage.setItem(key, "1");
  } catch {
    // Storage blocked (private mode settings): still count, at most once per page load.
  }

  fetch(data.endpoint, {
    method: "POST",
    credentials: "same-origin",
    headers: { "X-WP-Nonce": data.nonce || "" },
    keepalive: true,
  }).catch(() => {
    // A missed view is harmless; allow another try later in this session.
    try {
      sessionStorage.removeItem(key);
    } catch {}
  });
})();
