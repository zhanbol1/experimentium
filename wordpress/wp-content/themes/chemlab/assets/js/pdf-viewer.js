// PDF slide viewer for lesson materials: one page at a time, with previous/next,
// zoom, full screen and download. Rendering is done by PDF.js (assets/vendor/pdfjs).
import * as pdfjsLib from '../vendor/pdfjs/pdf.min.mjs';

pdfjsLib.GlobalWorkerOptions.workerSrc = new URL('../vendor/pdfjs/pdf.worker.min.mjs', import.meta.url).href;

const ZOOM_STEPS = [0.5, 0.75, 1, 1.25, 1.5, 2, 3];

class PdfViewer {
  constructor(root) {
    this.root = root;
    this.stage = root.querySelector('.chemlab-pdf__stage');
    this.canvas = root.querySelector('canvas');
    this.pageLabel = root.querySelector('[data-page]');
    this.pagesLabel = root.querySelector('[data-pages]');
    this.zoomLabel = root.querySelector('[data-zoom]');
    this.status = root.querySelector('.chemlab-pdf__status');
    this.page = 1;
    this.zoom = 1;
    this.task = null;
    this.load(root.dataset.src);
    this.bind();
  }

  async load(src) {
    try {
      this.pdf = await pdfjsLib.getDocument({ url: src }).promise;
      this.pagesLabel.textContent = this.pdf.numPages;
      this.status.hidden = true;
      this.render();
    } catch (error) {
      this.status.textContent = this.root.dataset.error;
      this.status.hidden = false;
    }
  }

  bind() {
    this.root.addEventListener('click', (event) => {
      const button = event.target.closest('[data-act]');
      if (!button || !this.pdf) return;
      const act = button.dataset.act;
      if (act === 'prev') this.go(this.page - 1);
      if (act === 'next') this.go(this.page + 1);
      if (act === 'zoom-in') this.setZoom(1);
      if (act === 'zoom-out') this.setZoom(-1);
      if (act === 'fullscreen') this.toggleFullscreen();
    });

    // Arrow keys work while the viewer (or one of its buttons) has focus.
    this.root.addEventListener('keydown', (event) => {
      if (!this.pdf) return;
      if (event.key === 'ArrowRight' || event.key === 'PageDown') this.go(this.page + 1);
      else if (event.key === 'ArrowLeft' || event.key === 'PageUp') this.go(this.page - 1);
      else if (event.key === 'Home') this.go(1);
      else if (event.key === 'End') this.go(this.pdf.numPages);
      else return;
      event.preventDefault();
    });

    document.addEventListener('fullscreenchange', () => {
      this.root.classList.toggle('is-fullscreen', document.fullscreenElement === this.root);
      this.render();
    });

    // Re-render when the available width changes (window resize, sidebar, rotation).
    let width = 0;
    new ResizeObserver(([entry]) => {
      const next = Math.round(entry.contentRect.width);
      if (next !== width && this.pdf) {
        width = next;
        this.render();
      }
    }).observe(this.stage);
  }

  go(page) {
    const next = Math.min(Math.max(page, 1), this.pdf.numPages);
    if (next === this.page) return;
    this.page = next;
    this.render();
  }

  setZoom(direction) {
    const index = ZOOM_STEPS.indexOf(this.zoom) + direction;
    if (index < 0 || index >= ZOOM_STEPS.length) return;
    this.zoom = ZOOM_STEPS[index];
    this.render();
  }

  toggleFullscreen() {
    if (document.fullscreenElement) document.exitFullscreen();
    else this.root.requestFullscreen?.();
  }

  async render() {
    const page = await this.pdf.getPage(this.page);
    const base = page.getViewport({ scale: 1 });

    // At 100% the page fits the stage: its width, and in full screen also its height.
    const style = getComputedStyle(this.stage);
    const width = this.stage.clientWidth - parseFloat(style.paddingLeft) - parseFloat(style.paddingRight);
    // A viewer in a hidden lesson tab has no width yet; the ResizeObserver renders it once shown.
    if (width <= 0) return;
    let fit = width / base.width;
    if (this.root.classList.contains('is-fullscreen')) {
      const height = this.stage.clientHeight - parseFloat(style.paddingTop) - parseFloat(style.paddingBottom);
      fit = Math.min(fit, height / base.height);
    }
    const viewport = page.getViewport({ scale: fit * this.zoom });
    const ratio = window.devicePixelRatio || 1;

    this.task?.cancel();
    this.canvas.width = Math.floor(viewport.width * ratio);
    this.canvas.height = Math.floor(viewport.height * ratio);
    this.canvas.style.width = `${Math.floor(viewport.width)}px`;
    this.canvas.style.height = `${Math.floor(viewport.height)}px`;

    this.task = page.render({
      canvasContext: this.canvas.getContext('2d'),
      viewport,
      transform: ratio !== 1 ? [ratio, 0, 0, ratio, 0, 0] : null,
    });
    try {
      await this.task.promise;
    } catch (error) {
      if (error?.name !== 'RenderingCancelledException') throw error;
    }

    this.pageLabel.textContent = this.page;
    this.zoomLabel.textContent = `${Math.round(this.zoom * 100)}%`;
    this.root.querySelector('[data-act="prev"]').disabled = this.page === 1;
    this.root.querySelector('[data-act="next"]').disabled = this.page === this.pdf.numPages;
    this.root.querySelector('[data-act="zoom-out"]').disabled = this.zoom === ZOOM_STEPS[0];
    this.root.querySelector('[data-act="zoom-in"]').disabled = this.zoom === ZOOM_STEPS.at(-1);
  }
}

document.querySelectorAll('[data-chemlab-pdf]').forEach((root) => new PdfViewer(root));
