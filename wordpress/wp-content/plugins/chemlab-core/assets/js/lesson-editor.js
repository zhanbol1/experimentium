// Lesson form: repeatable rows, file picker for materials, and the quiz question list.
(() => {
  const config = window.chemlabLessonEditor || {};
  let next = Date.now();

  // Each cloned row/question needs a unique index so its fields don't overwrite another one's.
  const cloneTemplate = (container, list) => {
    const html = container.querySelector(':scope > template').innerHTML.replaceAll('__i__', String(next++));
    list.insertAdjacentHTML('beforeend', html);
    return list.lastElementChild;
  };

  // --- Quiz -----------------------------------------------------------------
  const quiz = document.querySelector('[data-chemlab-quiz]');
  const refreshQuiz = () => {
    if (!quiz) return;
    const questions = quiz.querySelectorAll('.chemlab-quiz__list > .chemlab-question');
    questions.forEach((q, i) => {
      q.querySelector('legend').textContent = (config.question || 'Question %d').replace('%d', i + 1);
      // Keep at least one question on screen.
      q.querySelector('[data-chemlab-remove-question]').hidden = questions.length === 1;
    });
    const full = questions.length >= (config.maxQuestions || 30);
    quiz.querySelector('[data-chemlab-add-question]').disabled = full;
    quiz.querySelector('.chemlab-quiz__count').textContent =
      `${questions.length} / ${config.maxQuestions || 30}` + (full ? ` — ${config.maxReached || ''}` : '');
  };

  // --- Materials: show the file picker or the PhET link depending on the type ---
  const syncMaterial = (row) => {
    row.dataset.chemlabMaterial = row.querySelector('[data-chemlab-material-type]').value;
  };

  const chooseFile = (row) => {
    const frame = wp.media({
      title: config.chooseFile,
      button: { text: config.useFile },
      library: { type: config.fileMimes },
      multiple: false,
    });
    frame.on('select', () => {
      const file = frame.state().get('selection').first().toJSON();
      row.querySelector('[data-chemlab-file-id]').value = file.id;
      row.querySelector('[data-chemlab-file-name]').textContent = file.filename;
      const title = row.querySelector('input[name$="[title]"]');
      if (title.value === '') title.value = file.title;
    });
    frame.open();
  };

  document.addEventListener('change', (event) => {
    if (event.target.matches('[data-chemlab-material-type]')) {
      syncMaterial(event.target.closest('.chemlab-row'));
    }
  });

  document.addEventListener('click', (event) => {
    const target = event.target;

    const add = target.closest('[data-chemlab-add]');
    if (add) {
      const rows = add.closest('[data-chemlab-rows]');
      const row = cloneTemplate(rows, rows.querySelector('.chemlab-rows__list'));
      row.querySelector('input[type="text"]')?.focus();
      return;
    }

    const remove = target.closest('[data-chemlab-remove]');
    if (remove) {
      const rows = remove.closest('[data-chemlab-rows]');
      remove.closest('.chemlab-row').remove();
      rows.querySelector('[data-chemlab-add]').focus();
      return;
    }

    const choose = target.closest('[data-chemlab-choose-file]');
    if (choose) {
      chooseFile(choose.closest('.chemlab-row'));
      return;
    }

    if (target.closest('[data-chemlab-add-question]')) {
      const question = cloneTemplate(quiz, quiz.querySelector('.chemlab-quiz__list'));
      refreshQuiz();
      question.querySelector('input[type="text"]').focus();
      return;
    }

    const removeQuestion = target.closest('[data-chemlab-remove-question]');
    if (removeQuestion) {
      removeQuestion.closest('.chemlab-question').remove();
      refreshQuiz();
      quiz.querySelector('[data-chemlab-add-question]').focus();
    }
  });

  refreshQuiz();
})();
