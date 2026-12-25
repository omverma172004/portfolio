const drawer = document.querySelector(".admin-drawer");
const mobile = matchMedia("(max-width: 48rem)");
if (drawer) {
  function syncDrawer() { drawer.open = !mobile.matches; }
  syncDrawer();
  mobile.addEventListener("change", syncDrawer);
  drawer.addEventListener("keydown", event => {
    if (event.key === "Escape" && mobile.matches && drawer.open) {
      drawer.open = false;
      drawer.querySelector("summary").focus();
    }
  });
}

const count = document.querySelector(".stat strong");
if (count && !matchMedia("(prefers-reduced-motion: reduce)").matches) {
  const text = count.textContent.trim();
  const value = Number(text);
  if (/^\d+$/.test(text) && Number.isSafeInteger(value) && value > 0) {
    const start = performance.now();
    function tick(now) {
      const progress = Math.min((now - start) / 900, 1);
      count.textContent = String(Math.round(value * (1 - Math.pow(1 - progress, 3))));
      if (progress < 1) requestAnimationFrame(tick);
    }
    requestAnimationFrame(tick);
  }
}
