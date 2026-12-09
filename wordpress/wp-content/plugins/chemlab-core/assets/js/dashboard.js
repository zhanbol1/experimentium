// Teacher and student dashboards: the buttons call the groups REST API, then the page reloads
// to show the result. Opening lists and forms, and the student's results filter, stay in the page.
const root = document.querySelector('[data-chemlab-dashboard]');

// The invite code from a pasted link (…/join/7KQ2-XM/ or ?chemlab_join=7KQ2-XM) or a bare code.
const inviteCode = (text) => {
  const value = text.trim();
  const match = value.match(/\/join\/([A-Za-z0-9-]{4,10})\/?(?:[?#].*)?$/)
    || value.match(/[?&]chemlab_join=([A-Za-z0-9-]{4,10})/)
    || value.match(/^([A-Za-z0-9-]{4,10})$/);
  return match ? match[1].toUpperCase() : '';
};

if (root) {
  const t = JSON.parse(root.dataset.i18n);
  const status = root.querySelector('.chemlab-dash__status');

  const say = (message, tone = 'error') => {
    status.textContent = message;
    status.className = `chemlab-dash__status is-${tone}`;
    status.hidden = false;
  };

  const api = async (method, path, body) => {
    const response = await fetch(root.dataset.api + path, {
      method,
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': root.dataset.nonce },
      body: body ? JSON.stringify(body) : undefined,
    });
    const data = await response.json().catch(() => ({}));
    if (!response.ok) throw new Error(data.message || t.error);
    return data;
  };

  // Runs a change, then reloads; on failure shows the server's message and re-enables the control.
  const run = async (control, work) => {
    control.disabled = true;
    try {
      await work();
      window.location.reload();
    } catch (error) {
      say(error.message);
      control.disabled = false;
    }
  };

  // Which students' quiz lists are open, so they stay open after a change reloads the page.
  const OPEN_KEY = 'chemlab-open-quiz-lists';
  const openLists = () => {
    try { return JSON.parse(sessionStorage.getItem(OPEN_KEY) || '[]'); } catch { return []; }
  };
  const showList = (button, open) => {
    button.setAttribute('aria-expanded', String(open));
    document.getElementById(button.getAttribute('aria-controls')).hidden = !open;
  };
  root.querySelectorAll('[data-action="toggle-quizzes"]').forEach((button) => {
    if (openLists().includes(button.getAttribute('aria-controls'))) showList(button, true);
  });

  root.addEventListener('click', (event) => {
    const button = event.target.closest('button[data-action]');
    if (!button) return;
    const { action, group, user, item, quiz } = button.dataset;

    // A student's quiz list under their row: only shown or hidden, nothing is sent.
    if (action === 'toggle-quizzes') {
      const id = button.getAttribute('aria-controls');
      const open = button.getAttribute('aria-expanded') !== 'true';
      showList(button, open);
      try {
        const ids = openLists().filter((x) => x !== id);
        sessionStorage.setItem(OPEN_KEY, JSON.stringify(open ? [...ids, id] : ids));
      } catch { /* Storage blocked: lists just close after a reload. */ }
      return;
    }

    // The comment form under a quiz: only shown or hidden until it's saved.
    if (action === 'toggle-comment') {
      const form = document.getElementById(button.getAttribute('aria-controls'));
      const open = button.getAttribute('aria-expanded') !== 'true';
      button.setAttribute('aria-expanded', String(open));
      form.hidden = !open;
      if (open) form.querySelector('textarea').focus();
      return;
    }
    if (action === 'retake') {
      run(button, () => api('POST', `/groups/${group}/members/${user}/quizzes/${quiz}/retake`, { allow: button.dataset.allow === '1' }));
    }
    if (action === 'delete-comment' && window.confirm(t.confirmDelete)) {
      run(button, () => api('POST', `/groups/${group}/members/${user}/quizzes/${quiz}/comment`, { comment: '' }));
    }

    if (action === 'copy-link') {
      const field = root.querySelector('[data-invite-url]');
      navigator.clipboard?.writeText(field.value).then(() => say(t.copied, 'ok'), () => {
        field.select(); // Clipboard blocked: select the text so it can be copied by hand.
      });
      return;
    }
    if (action === 'accept' || action === 'decline') {
      run(button, () => api('POST', `/groups/${group}/members/${user}`, { action }));
    }
    if (action === 'remove-member' && window.confirm(t.confirmRemove)) {
      run(button, () => api('DELETE', `/groups/${group}/members/${user}`));
    }
    if (action === 'remove-item' && window.confirm(t.confirmItem)) {
      run(button, () => api('DELETE', `/groups/${group}/items/${item}`));
    }
    if (action === 'regenerate' && window.confirm(t.confirmNew)) {
      run(button, () => api('POST', `/groups/${group}/invite/regenerate`));
    }
  });

  root.addEventListener('change', (event) => {
    const toggle = event.target.closest('input[data-action="toggle-invite"]');
    if (toggle) run(toggle, () => api('PATCH', `/groups/${toggle.dataset.group}`, { invite_active: toggle.checked }));

    // Student's "My results" filter: all, or one group. Rows list their groups in data-groups.
    const filter = event.target.closest('select[data-filter="results"]');
    if (filter) {
      let shown = 0;
      root.querySelectorAll('[data-results] tbody tr').forEach((row) => {
        const visible = filter.value === 'all' || row.dataset.groups.split(' ').includes(filter.value);
        row.hidden = !visible;
        if (visible) shown += 1;
      });
      root.querySelector('[data-results-empty]').hidden = shown > 0;
    }
  });

  root.addEventListener('submit', async (event) => {
    const form = event.target.closest('form[data-form]');
    if (!form) return;
    event.preventDefault();
    const button = form.querySelector('button[type="submit"]');

    if (form.dataset.form === 'create-group') {
      button.disabled = true;
      try {
        const group = await api('POST', '/groups', { name: form.elements.name.value.trim() });
        window.location.href = root.dataset.groupUrl.replace('999999', group.id); // Open the new group.
      } catch (error) {
        say(error.message);
        button.disabled = false;
      }
    }
    if (form.dataset.form === 'join-group') {
      const code = inviteCode(form.elements.link.value);
      if (!code) {
        say(t.badLink);
        form.elements.link.focus();
        return;
      }
      run(button, () => api('POST', `/join/${encodeURIComponent(code)}`));
    }
    if (form.dataset.form === 'comment') {
      const { group, user, quiz } = form.dataset;
      run(button, () => api('POST', `/groups/${group}/members/${user}/quizzes/${quiz}/comment`, { comment: form.elements.comment.value.trim() }));
    }
    if (form.dataset.form === 'add-lesson') {
      run(button, () => api('POST', `/groups/${form.dataset.group}/items`, { lesson_id: Number(form.elements.lesson_id.value) }));
    }
  });
}
