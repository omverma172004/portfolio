import { gsap } from "gsap";

// Replace these example projects with your own details and image paths.
const projects = [
  { title: "Night Shift", tech: "Three.js · GSAP · JavaScript", liveUrl: "", githubUrl: "",
    image1: "./assets/images/projects/night-shift.png", image2: "./assets/images/projects/forma-studio.png" },
  { title: "Forma Studio", tech: "HTML · CSS · JavaScript", liveUrl: "", githubUrl: "",
    image1: "./assets/images/projects/forma-studio.png", image2: "./assets/images/projects/index-notes.png" },
  { title: "Index Notes", tech: "PHP · MySQL · JavaScript", liveUrl: "", githubUrl: "",
    image1: "./assets/images/projects/index-notes.png", image2: "./assets/images/projects/night-shift.png" }
];

const section = document.querySelector("#projects");
const stack = section.querySelector(".project-stack");
const template = section.querySelector("#project-template");

function projectLink(label, value) {
  let url = null;
  try {
    if (value) {
      const parsed = new URL(value, document.baseURI);
      if (["http:", "https:"].includes(parsed.protocol)) url = parsed.href;
    }
  } catch {}
  const element = document.createElement(url ? "a" : "button");
  element.textContent = label;
  if (url) element.href = url;
  else {
    element.type = "button";
    element.disabled = true;
    element.title = "Link coming soon";
  }
  return element;
}

const cards = projects.map((project, index) => {
  const card = template.content.firstElementChild.cloneNode(true);
  card.style.setProperty("--card-index", index);
  card.querySelector(".project-number").textContent = String(index + 1).padStart(2, "0");
  card.querySelector(".project-name").textContent = project.title;
  card.querySelector(".project-tech").textContent = project.tech;
  card.querySelector(".project-actions").append(
    projectLink("LIVE PROJECT", project.liveUrl), projectLink("GITHUB", project.githubUrl)
  );
  card.querySelectorAll(".project-images img").forEach((image, imageIndex) => {
    image.src = imageIndex ? project.image2 : project.image1;
    image.alt = project.title + " project preview " + (imageIndex + 1);
  });
  stack.append(card);
  return card;
});

// Called by main.js inside its reduced-motion-aware animation context.
export function pinProjects(ScrollTrigger) {
  gsap.from(".projects-title span", {
    yPercent: 110, duration: .8, ease: "power3.out", clearProps: "transform",
    scrollTrigger: { trigger: section, start: "top 85%", once: true }
  });
  const animations = [];
  cards.slice(1).forEach((card, index) => {
    const previous = cards[index];
    const timeline = gsap.timeline({
      scrollTrigger: {
        trigger: card,
        start: "top bottom",
        end: () => "top " + (parseFloat(getComputedStyle(card).top) || 0),
        scrub: true,
        invalidateOnRefresh: true
      }
    });
    timeline.to(previous, { scale: .95, filter: "brightness(.65)", ease: "none" }, 0)
      .to(previous.querySelector(".project-images"), { opacity: 0, ease: "none" }, 0)
      .fromTo(card, { "--echo-opacity": .2 }, { "--echo-opacity": 0, ease: "none" }, 0);
    animations.push(timeline);
  });
  return () => animations.forEach(animation => {
    animation.scrollTrigger.kill();
    animation.kill();
  });
}
