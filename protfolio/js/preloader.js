// The intro can finish even if an external font or animation library is slow.
(() => {
  const loader = document.querySelector(".preloader");
  const motion = matchMedia("(prefers-reduced-motion: reduce)");
  if (motion.matches || typeof loader.showModal !== "function") return;

  const count = loader.querySelector("#load-count");
  const portrait = document.querySelector(".hero-portrait");
  let assetsReady = false;
  Promise.allSettled([portrait.decode(), document.fonts.ready]).then(() => {
    assetsReady = true;
  });

  loader.showModal();
  const start = performance.now();
  let finishStart;
  let frame;
  let exit;

  function dismiss() {
    cancelAnimationFrame(frame);
    if (loader.open) loader.close();
    exit?.cancel();
    motion.removeEventListener("change", dismiss);
  }

  function tick(now) {
    if (!loader.open) return;
    const elapsed = now - start;
    let value = Math.min(90, Math.floor(90 * elapsed / 900));
    if (elapsed >= 900 && (assetsReady || elapsed >= 2400)) {
      finishStart ??= now;
      value = Math.min(100, 90 + Math.floor((now - finishStart) / 18));
    }
    count.textContent = String(value);
    loader.style.setProperty("--progress", value / 100);
    if (value < 100) {
      frame = requestAnimationFrame(tick);
      return;
    }
    exit = loader.animate(
      [{ transform: "translateY(0)" }, { transform: "translateY(-100%)" }],
      { delay: 140, duration: 600, easing: "cubic-bezier(.76,0,.24,1)", fill: "forwards" }
    );
    exit.onfinish = dismiss;
  }

  loader.addEventListener("close", dismiss, { once: true });
  motion.addEventListener("change", dismiss);
  frame = requestAnimationFrame(tick);
})();
