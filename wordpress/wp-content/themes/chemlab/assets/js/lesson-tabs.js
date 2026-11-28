(() => {
  const root = document.querySelector("[data-chemlab-tabs]");
  if (root) {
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
  }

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

  const quizRoot = document.querySelector("[data-chemlab-quiz]");
  if (!quizRoot) return;

  const form = quizRoot.querySelector(".chemlab-quiz__form");
  const resultBox = quizRoot.querySelector("[data-quiz-result]");
  const scoreEl = quizRoot.querySelector("[data-quiz-score]");
  const detailEl = quizRoot.querySelector("[data-quiz-detail]");
  const retryBtn = quizRoot.querySelector("[data-quiz-retry]");
  const restUrl = quizRoot.getAttribute("data-rest-url");
  const nonce = quizRoot.getAttribute("data-nonce");

  if (!form || !restUrl) return;

  form.addEventListener("submit", async (event) => {
    event.preventDefault();

    const questionBlocks = [...form.querySelectorAll("[data-question-index]")];
    const answers = questionBlocks.map((block) => {
      const selected = block.querySelector('input[type="radio"]:checked');
      return selected ? Number(selected.value) : null;
    });

    if (answers.some((a) => a === null)) {
      form.reportValidity();
      return;
    }

    const submitBtn = form.querySelector(".chemlab-quiz__submit");
    if (submitBtn) {
      submitBtn.disabled = true;
      submitBtn.textContent = "Checking…";
    }

    try {
      const response = await fetch(restUrl, {
        method: "POST",
        credentials: "same-origin",
        headers: {
          "Content-Type": "application/json",
          "X-WP-Nonce": nonce || "",
        },
        body: JSON.stringify({ answers }),
      });

      const data = await response.json();
      if (!response.ok) {
        throw new Error(data?.message || "Could not grade quiz");
      }

      const percent = data.score_percent ?? 0;
      const correct = data.correct ?? 0;
      const total = data.total ?? answers.length;

      if (scoreEl) {
        scoreEl.textContent = `Your grade: ${percent}%`;
      }
      if (detailEl) {
        detailEl.textContent = `You got ${correct} out of ${total} correct.`;
      }

      const results = Array.isArray(data.results) ? data.results : [];
      questionBlocks.forEach((block, i) => {
        block.classList.remove("is-correct", "is-wrong");
        if (results[i] === true) block.classList.add("is-correct");
        if (results[i] === false) block.classList.add("is-wrong");
      });

      form.hidden = true;
      if (resultBox) resultBox.hidden = false;
    } catch (error) {
      alert(error.message || "Quiz grading failed.");
    } finally {
      if (submitBtn) {
        submitBtn.disabled = false;
        submitBtn.textContent = "Check answers";
      }
    }
  });

  retryBtn?.addEventListener("click", () => {
    form.reset();
    form.hidden = false;
    if (resultBox) resultBox.hidden = true;
    form.querySelectorAll(".chemlab-quiz__question").forEach((block) => {
      block.classList.remove("is-correct", "is-wrong");
    });
  });
})();
