// Lesson quiz: sends the chosen answers to the server for grading and shows the result.
// The page never has the correct answers; the server only says which answers were right.
const format = (text, ...values) => {
  let i = 0;
  return text.replace(/%(\d)\$d|%d/g, (_, n) => values[n ? Number(n) - 1 : i++]).replace('%%', '%');
};

document.querySelectorAll('[data-chemlab-quiz]').forEach((form) => {
  const t = JSON.parse(form.dataset.i18n);
  const questions = [...form.querySelectorAll('[data-question]')];
  const result = form.querySelector('.chemlab-quiz__result');
  const check = form.querySelector('.chemlab-quiz__check');
  const retry = form.querySelector('.chemlab-quiz__retry');

  const show = (lines, tone) => {
    result.hidden = false;
    result.className = `chemlab-quiz__result is-${tone}`;
    result.replaceChildren(...lines.map((line) => Object.assign(document.createElement('p'), { textContent: line })));
  };

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    const answers = questions.map((q) => {
      const chosen = q.querySelector('input:checked');
      return chosen ? Number(chosen.value) : -1;
    });
    if (answers.includes(-1)) {
      show([t.unanswered], 'warning');
      questions[answers.indexOf(-1)].querySelector('input').focus();
      return;
    }

    check.disabled = true;
    try {
      const response = await fetch(form.dataset.endpoint, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': form.dataset.nonce },
        body: JSON.stringify({ answers }),
      });
      if (!response.ok) throw new Error(String(response.status));
      const data = await response.json();

      data.results.forEach((right, i) => {
        questions[i].classList.toggle('is-right', right);
        questions[i].classList.toggle('is-wrong', !right);
        questions[i].querySelector('.chemlab-quiz__mark').textContent = right ? t.right : t.wrong;
      });
      questions.forEach((q) => q.querySelectorAll('input').forEach((input) => { input.disabled = true; }));

      const lines = [format(t.score, data.correct, data.total, data.score_percent)];
      if (!data.logged_in) lines.push(t.guest);
      else if (data.retaken) lines.push(t.retaken);
      else if (data.saved) lines.push(t.saved);
      else if (data.first_score !== null) lines.push(format(t.practice, data.first_score));
      show(lines, data.correct === data.total ? 'success' : 'info');

      check.hidden = true;
      retry.hidden = false;
    } catch {
      show([t.error], 'warning');
    } finally {
      check.disabled = false;
    }
  });

  // "Try again": clear the marks and answers (the browser clears the radio buttons).
  form.addEventListener('reset', () => {
    questions.forEach((q) => {
      q.classList.remove('is-right', 'is-wrong');
      q.querySelector('.chemlab-quiz__mark').textContent = '';
      q.querySelectorAll('input').forEach((input) => { input.disabled = false; });
    });
    result.hidden = true;
    check.hidden = false;
    retry.hidden = true;
    questions[0]?.querySelector('input')?.focus();
  });
});
