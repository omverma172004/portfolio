const testimonials = [
  { photo: "./assets/images/testimonial-placeholder.png", name: "[NAME 1]", role: "[ROLE]", review: "[ADD REVIEW]" },
  { photo: "./assets/images/testimonial-placeholder.png", name: "[NAME 2]", role: "[ROLE]", review: "[ADD REVIEW]" },
  { photo: "./assets/images/testimonial-placeholder.png", name: "[NAME 3]", role: "[ROLE]", review: "[ADD REVIEW]" },
  { photo: "./assets/images/testimonial-placeholder.png", name: "[NAME 4]", role: "[ROLE]", review: "[ADD REVIEW]" },
  { photo: "./assets/images/testimonial-placeholder.png", name: "[NAME 5]", role: "[ROLE]", review: "[ADD REVIEW]" },
  { photo: "./assets/images/testimonial-placeholder.png", name: "[NAME 6]", role: "[ROLE]", review: "[ADD REVIEW]" }
];

function makeSet(items, duplicate) {
  const set = document.createElement("div");
  set.className = "testimonial-set";
  if (duplicate) set.setAttribute("aria-hidden", "true");
  for (const item of items) {
    const card = document.createElement("article");
    card.className = "testimonial-card";
    const photo = document.createElement("img");
    photo.src = item.photo;
    photo.alt = "";
    photo.width = 56;
    photo.height = 56;
    photo.loading = "lazy";
    const content = document.createElement("div");
    const review = document.createElement("blockquote");
    review.textContent = "“" + item.review + "”";
    const credit = document.createElement("p");
    credit.textContent = item.name + ", " + item.role;
    content.append(review, credit);
    card.append(photo, content);
    set.append(card);
  }
  return set;
}

document.querySelectorAll(".testimonial-track").forEach((track, index) => {
  const items = index ? [...testimonials].reverse() : testimonials;
  track.append(makeSet(items, false), makeSet(items, true));
});

const section = document.querySelector(".testimonials");
const emoji = document.querySelector(".testimonial-emoji");
const reduced = matchMedia("(prefers-reduced-motion: reduce)");
let scheduled = false;
function updateEmoji() {
  scheduled = false;
  if (reduced.matches) { emoji.textContent = "😍"; return; }
  const rect = section.getBoundingClientRect();
  emoji.textContent = rect.top < window.innerHeight * .2 ? "😲" : "😍";
}
function scheduleEmoji() {
  if (!scheduled) {
    scheduled = true;
    requestAnimationFrame(updateEmoji);
  }
}
window.addEventListener("scroll", scheduleEmoji, { passive: true });
window.addEventListener("resize", scheduleEmoji);
reduced.addEventListener("change", scheduleEmoji);
updateEmoji();
