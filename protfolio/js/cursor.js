const pointer = matchMedia("(hover: hover) and (pointer: fine) and (prefers-reduced-motion: no-preference)");
let disposeCursor = () => {};

function updateCursor() {
  disposeCursor();
  if (!pointer.matches) return;
  const cursor = document.createElement("div");
  cursor.className = "custom-cursor";
  cursor.setAttribute("aria-hidden", "true");
  document.body.append(cursor);
  document.documentElement.classList.add("has-custom-cursor");
  function move(event) {
    cursor.style.transform = `translate(${event.clientX}px, ${event.clientY}px) translate(-50%, -50%)`;
    const interactive = event.target.closest("a, button:not(:disabled)");
    cursor.classList.toggle("is-hovering", Boolean(interactive));
    cursor.classList.toggle("is-visible", !event.target.closest("input, textarea, select, [contenteditable]"));
  }
  function hide() { cursor.classList.remove("is-visible"); }
  document.addEventListener("pointermove", move);
  document.addEventListener("pointerout", eventOut);
  window.addEventListener("blur", hide);
  function eventOut(event) { if (!event.relatedTarget) hide(); }
  disposeCursor = () => {
    document.removeEventListener("pointermove", move);
    document.removeEventListener("pointerout", eventOut);
    window.removeEventListener("blur", hide);
    document.documentElement.classList.remove("has-custom-cursor");
    cursor.remove();
  };
}

pointer.addEventListener("change", updateCursor);
updateCursor();
