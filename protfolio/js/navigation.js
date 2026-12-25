const header = document.querySelector(".site-header");
const menuToggle = header.querySelector(".menu-toggle");
const nav = header.querySelector(".site-nav");
const links = Array.from(nav.querySelectorAll('a[href^="#"]'));
const sections = links.map(link => document.getElementById(link.hash.slice(1)));
const mobileMenu = matchMedia("(max-width: 42rem)");

header.classList.add("navigation-ready");

function closeMenu() {
  menuToggle.setAttribute("aria-expanded", "false");
  menuToggle.setAttribute("aria-label", "Open menu");
  header.classList.remove("menu-open");
}

menuToggle.addEventListener("click", () => {
  const open = menuToggle.getAttribute("aria-expanded") !== "true";
  menuToggle.setAttribute("aria-expanded", String(open));
  menuToggle.setAttribute("aria-label", open ? "Close menu" : "Open menu");
  header.classList.toggle("menu-open", open);
});

nav.addEventListener("click", event => {
  if (event.target.closest("a")) closeMenu();
});
document.addEventListener("keydown", event => {
  if (event.key === "Escape" && header.classList.contains("menu-open")) {
    closeMenu();
    menuToggle.focus();
  }
});
mobileMenu.addEventListener("change", closeMenu);

let ticking = false;
function updateActiveLink() {
  ticking = false;
  const threshold = header.getBoundingClientRect().height + innerHeight * 0.2;
  let activeIndex = -1;
  let closestTop = -Infinity;
  sections.forEach((section, index) => {
    if (!section) return;
    const top = section.getBoundingClientRect().top;
    if (top <= threshold && top > closestTop) {
      closestTop = top;
      activeIndex = index;
    }
  });
  links.forEach((link, index) => {
    if (index === activeIndex) link.setAttribute("aria-current", "location");
    else link.removeAttribute("aria-current");
  });
}
function scheduleUpdate() {
  if (!ticking) {
    ticking = true;
    requestAnimationFrame(updateActiveLink);
  }
}
window.addEventListener("scroll", scheduleUpdate, { passive: true });
window.addEventListener("resize", scheduleUpdate);
updateActiveLink();
