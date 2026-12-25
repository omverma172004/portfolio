import { gsap } from "gsap";
import { ScrollTrigger } from "gsap/ScrollTrigger";
import Lenis from "lenis";
import { pinProjects } from "./projects.js";

gsap.registerPlugin(ScrollTrigger);

const motion = gsap.matchMedia();
motion.add("(prefers-reduced-motion: no-preference)", () => {
  const title = document.querySelector("#hero-title");
  const heading = title.textContent.trim();
  title.setAttribute("aria-label", heading);
  title.replaceChildren();

  for (const word of heading.split(/\s+/)) {
    const group = document.createElement("span");
    group.className = "hero-word";
    group.setAttribute("aria-hidden", "true");
    for (const character of word) {
      const letter = document.createElement("span");
      letter.className = "hero-letter";
      letter.textContent = character;
      group.append(letter);
    }
    if (title.childNodes.length) title.append(" ");
    title.append(group);
  }

  const loader = document.querySelector(".preloader");
  const reveal = gsap.timeline({ paused: loader.open });
  reveal.from(title.querySelectorAll(".hero-letter"), {
    yPercent: 100, opacity: 0, duration: 0.6, stagger: 0.035,
    ease: "power3.out", clearProps: "transform,opacity"
  }).from(".hero-face-motion", {
    scale: 0.65, opacity: 0, duration: 0.8,
    ease: "back.out(1.3)", clearProps: "transform,opacity"
  }, "-=0.15");
  const playReveal = () => reveal.play();
  if (loader.open) loader.addEventListener("close", playReveal, { once: true });

  const desktopHero = gsap.matchMedia();
  desktopHero.add("(min-width: 769px)", () => {
    const hero = document.querySelector("#home");
    const face = document.querySelector(".hero-face-motion");
    const moveX = gsap.quickTo(face, "rotationY", { duration: 0.6, ease: "power2.out" });
    const moveY = gsap.quickTo(face, "rotationX", { duration: 0.6, ease: "power2.out" });
    const shiftX = gsap.quickTo(face, "x", { duration: 0.6, ease: "power2.out" });
    const float = gsap.to(face, { y: -12, duration: 2.4, ease: "sine.inOut", repeat: -1, yoyo: true });
    const onMove = event => {
      const rect = hero.getBoundingClientRect();
      moveX(((event.clientX - rect.left) / rect.width - 0.5) * 8);
      moveY(((event.clientY - rect.top) / rect.height - 0.5) * -6);
      shiftX(((event.clientX - rect.left) / rect.width - 0.5) * 18);
    };
    const onLeave = () => { moveX(0); moveY(0); shiftX(0); };
    hero.addEventListener("pointermove", onMove);
    hero.addEventListener("pointerleave", onLeave);
    const scroll = gsap.timeline({
      scrollTrigger: { trigger: hero, start: "top top", end: "+=120%", pin: true, scrub: true }
    });
    scroll.to(".hero-heading, .hero-bottom", { y: -160, opacity: 0, ease: "none" }, 0)
      .to(".hero-echo", { opacity: 0.18, duration: 0.15, stagger: 0.04 }, 0)
      .to(".echo-one", { y: 35, ease: "none" }, 0)
      .to(".echo-two", { y: 70, ease: "none" }, 0)
      .to(".hero-face-scroll", { scale: 1.5, y: 30, ease: "none" }, 0)
      .to(".hero-face-scroll", { opacity: 0, duration: 0.12, ease: "none" }, 0.38);
    return () => {
      hero.removeEventListener("pointermove", onMove);
      hero.removeEventListener("pointerleave", onLeave);
      float.kill();
      scroll.scrollTrigger.kill();
      scroll.kill();
    };
  });

  gsap.from(".collage-tile", {
    opacity: 0, scale: 0.88, duration: 0.7, stagger: 0.08,
    ease: "power2.out", clearProps: "opacity,transform",
    scrollTrigger: { trigger: ".collage", start: "top 85%", once: true }
  });
  gsap.utils.toArray(".collage-row").forEach((row, index) => {
    gsap.fromTo(row, { xPercent: index ? 2 : -2 }, {
      xPercent: index ? -2 : 2,
      ease: "none",
      scrollTrigger: { trigger: ".collage", start: "top bottom", end: "bottom top", scrub: true }
    });
  });

  gsap.from("#about-title span", {
    yPercent: 110,
    duration: 0.8,
    stagger: 0.12,
    ease: "power3.out",
    clearProps: "transform",
    scrollTrigger: { trigger: "#about-title", start: "top 90%", once: true }
  });
  gsap.from(".about-heart", {
    opacity: 0,
    scale: 0.6,
    duration: 0.8,
    ease: "power2.out",
    clearProps: "transform,opacity",
    scrollTrigger: { trigger: ".about-bio", start: "top 85%", once: true }
  });

  // Keep About in place while the white Services panel scrolls over it.
  const about = document.querySelector("#about");
  ScrollTrigger.create({
    trigger: about,
    start: () => about.offsetHeight > window.innerHeight ? "bottom bottom" : "top top",
    endTrigger: "#services",
    end: "top top",
    pin: true,
    pinSpacing: false
  });

  gsap.from(".services-title", {
    color: "#b8c0c7",
    ease: "none",
    scrollTrigger: { trigger: "#services", start: "top 90%", end: "top 30%", scrub: true }
  });
  ScrollTrigger.batch(".service-row", {
    start: "top 90%",
    once: true,
    onEnter: batch => {
      gsap.from(batch, { y: 30, opacity: 0, duration: 0.65, stagger: 0.12, ease: "power2.out", clearProps: "transform,opacity" });
      gsap.from(batch.map(row => row.querySelector(".service-number span")), {
        yPercent: 110, duration: 0.75, stagger: 0.12, ease: "power3.out", clearProps: "transform"
      });
    }
  });

  const testimonials = document.querySelector(".testimonials");
  ScrollTrigger.create({
    trigger: testimonials,
    start: () => testimonials.offsetHeight > window.innerHeight ? "bottom bottom" : "top top",
    endTrigger: "#contact",
    end: "top top",
    pin: true,
    pinSpacing: false
  });

  gsap.from(".pattern-tile", {
    y: 35, opacity: 0, duration: 0.6, stagger: 0.045,
    ease: "power2.out", clearProps: "transform,opacity",
    scrollTrigger: { trigger: ".footer-pattern", start: "top 92%", once: true }
  });

  const contact = document.querySelector("#contact");
  ScrollTrigger.create({
    trigger: contact,
    start: () => contact.offsetHeight > window.innerHeight ? "bottom bottom" : "top top",
    endTrigger: "#footer",
    end: "top top",
    pin: true,
    pinSpacing: false
  });

  const lenis = new Lenis({ autoRaf: false, anchors: true });
  const releaseProjects = pinProjects(ScrollTrigger, lenis);

  // GSAP supplies seconds. Lenis expects milliseconds.
  const tick = (seconds) => lenis.raf(seconds * 1000);
  lenis.on("scroll", ScrollTrigger.update);
  gsap.ticker.lagSmoothing(0);
  gsap.ticker.add(tick);

  return () => {
    desktopHero.revert();
    releaseProjects();
    loader.removeEventListener("close", playReveal);
    gsap.ticker.remove(tick);
    lenis.destroy();
    title.textContent = heading;
    title.removeAttribute("aria-label");
  };
});

// Delay Three.js and each scene until its section approaches the viewport.
const desktop3d = matchMedia("(min-width: 769px)");
const scenes = new Map([
  [document.querySelector("#about"), {
    near: false,
    load: () => import("./about-art.js").then(({ initAboutArt }) => initAboutArt())
  }],
  [document.querySelector("#contact"), {
    near: false,
    load: () => import("./contact-art.js").then(({ initContactArt }) => initContactArt())
  }]
]);

function loadScene(scene) {
  if (!desktop3d.matches || !scene.near || scene.started) return;
  scene.started = true;
  scene.load().catch(error => {
    scene.started = false;
    console.warn("Could not load the 3D scene.", error);
  });
}

const sceneObserver = new IntersectionObserver(entries => {
  for (const entry of entries) {
    const scene = scenes.get(entry.target);
    scene.near = entry.isIntersecting;
    loadScene(scene);
  }
}, { rootMargin: "250px" });

for (const element of scenes.keys()) {
  if (element) sceneObserver.observe(element);
}
desktop3d.addEventListener("change", () => {
  for (const scene of scenes.values()) loadScene(scene);
});
