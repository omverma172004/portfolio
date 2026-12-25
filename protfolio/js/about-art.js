import * as THREE from "three";
import { RoundedBoxGeometry } from "three/addons/geometries/RoundedBoxGeometry.js";
import { RoomEnvironment } from "three/addons/environments/RoomEnvironment.js";
import { gsap } from "gsap";
import { ScrollTrigger } from "gsap/ScrollTrigger";

gsap.registerPlugin(ScrollTrigger);

function starGeometry() {
  const shape = new THREE.Shape();
  for (let i = 0; i < 10; i++) {
    const angle = Math.PI / 2 + i * Math.PI / 5;
    const radius = i % 2 ? 0.34 : 0.75;
    const x = Math.cos(angle) * radius;
    const y = Math.sin(angle) * radius;
    if (i === 0) shape.moveTo(x, y);
    else shape.lineTo(x, y);
  }
  shape.closePath();
  return new THREE.ExtrudeGeometry(shape, {
    depth: 0.18,
    bevelEnabled: true,
    bevelThickness: 0.1,
    bevelSize: 0.08,
    bevelSegments: 3,
    curveSegments: 8
  }).center();
}

function createScene(section, canvas, desktop) {
  let renderer;
  try {
    renderer = new THREE.WebGLRenderer({ canvas, alpha: true, antialias: true, powerPreference: "low-power" });
  } catch {
    return;
  }
  renderer.setPixelRatio(Math.min(window.devicePixelRatio, 1.5));
  const scene = new THREE.Scene();
  const camera = new THREE.OrthographicCamera(-3, 3, 3, -3, 0.1, 20);
  camera.position.z = 8;
  const environment = new RoomEnvironment();
  const generator = new THREE.PMREMGenerator(renderer);
  scene.environment = generator.fromScene(environment, 0.04).texture;
  environment.dispose();
  generator.dispose();
  scene.add(new THREE.HemisphereLight(0xffffff, 0x39234c, 1.8));
  const light = new THREE.DirectionalLight(0xffffff, 2.5);
  light.position.set(-3, 5, 6);
  scene.add(light);

  const chrome = new THREE.MeshPhysicalMaterial({
    color: 0xf5f6ff, metalness: 1, roughness: 0.14, clearcoat: 1, clearcoatRoughness: 0.12
  });
  const blue = new THREE.MeshPhysicalMaterial({
    color: 0x266fff, metalness: 0.65, roughness: 0.18, clearcoat: 1, clearcoatRoughness: 0.1
  });
  const purple = new THREE.MeshPhysicalMaterial({
    color: 0x9b53dc, metalness: 0.65, roughness: 0.2, clearcoat: 1, clearcoatRoughness: 0.12
  });
  const star = new THREE.Mesh(starGeometry(), chrome);
  const cube = new THREE.Mesh(new RoundedBoxGeometry(1, 1, 1, 4, 0.14), blue);
  const flower = new THREE.Group();
  const petalGeometry = new THREE.SphereGeometry(0.32, 20, 14);
  for (let i = 0; i < 6; i++) {
    const angle = i * Math.PI / 3;
    const petal = new THREE.Mesh(petalGeometry, purple);
    petal.position.set(Math.cos(angle) * 0.45, Math.sin(angle) * 0.45, 0);
    petal.scale.set(1.25, 0.8, 0.7);
    petal.rotation.z = angle;
    flower.add(petal);
  }
  flower.add(new THREE.Mesh(new THREE.SphereGeometry(0.23, 20, 14), chrome));
  scene.add(star, cube, flower);

  const objects = [star, cube, flower];
  const motion = matchMedia("(prefers-reduced-motion: reduce)");
  const target = new THREE.Vector2();
  const pointer = new THREE.Vector2();
  const scroll = { progress: 0 };
  let frame = 0;
  let visible = false;
  let previous = 0;
  let elapsed = 0;

  gsap.to(scroll, {
    progress: 1,
    ease: "none",
    scrollTrigger: { trigger: section, start: "top bottom", end: "bottom top", scrub: true }
  });

  function draw(delta = 0) {
    elapsed += delta;
    pointer.lerp(target, 1 - Math.exp(-4 * delta));
    const scrollOffset = motion.matches ? 0 : (scroll.progress - 0.5);
    const positions = [
      [-0.73, 0.58],
      [-0.68, -0.61],
      [0.72, 0.52]
    ];
    objects.forEach((object, index) => {
      const phase = elapsed * 0.6 + index * 2;
      object.position.set(
        camera.right * positions[index][0] + pointer.x * 0.13,
        camera.top * positions[index][1] + Math.sin(phase) * 0.08 + scrollOffset * (0.25 + index * 0.08),
        0
      );
      object.rotation.set(0.18 + pointer.y * 0.12, 0.25 + elapsed * 0.18 + pointer.x * 0.16, Math.sin(phase) * 0.1);
    });
    renderer.render(scene, camera);
    if (!renderer.getContext().isContextLost()) canvas.dataset.ready = "true";
  }

  function loop(now) {
    const delta = Math.min((now - previous) / 1000, 0.05);
    previous = now;
    draw(delta);
    frame = requestAnimationFrame(loop);
  }
  function sync() {
    cancelAnimationFrame(frame);
    if (!desktop.matches || !visible || document.hidden) return;
    if (motion.matches) {
      pointer.set(0, 0);
      target.set(0, 0);
      elapsed = 0;
    }
    draw();
    previous = performance.now();
    if (!motion.matches) frame = requestAnimationFrame(loop);
  }
  function resize() {
    const { width, height } = canvas.getBoundingClientRect();
    if (!width || !height) return;
    const aspect = width / height;
    camera.top = 2.7;
    camera.bottom = -camera.top;
    camera.right = camera.top * aspect;
    camera.left = -camera.right;
    camera.updateProjectionMatrix();
    renderer.setSize(width, height, false);
    sync();
  }
  new ResizeObserver(resize).observe(canvas);
  new IntersectionObserver(([entry]) => {
    visible = entry.isIntersecting;
    sync();
  }).observe(section);
  section.addEventListener("pointermove", event => {
    if (!desktop.matches || motion.matches || event.pointerType === "touch") return;
    const rect = section.getBoundingClientRect();
    target.set((event.clientX - rect.left) / rect.width * 2 - 1, 1 - (event.clientY - rect.top) / rect.height * 2);
  });
  section.addEventListener("pointerleave", () => target.set(0, 0));
  document.addEventListener("visibilitychange", sync);
  motion.addEventListener("change", sync);
  desktop.addEventListener("change", sync);
  canvas.addEventListener("webglcontextlost", () => {
    cancelAnimationFrame(frame);
    delete canvas.dataset.ready;
  });
  canvas.addEventListener("webglcontextrestored", sync);
  resize();
}

export function initAboutArt() {
  const section = document.querySelector("#about");
  const canvas = section?.querySelector("#about-canvas");
  if (!canvas) return;
  const desktop = matchMedia("(min-width: 769px)");
  let started = false;
  const observer = new IntersectionObserver(([entry]) => {
    if (!entry.isIntersecting || !desktop.matches) return;
    observer.disconnect();
    createScene(section, canvas, desktop);
  }, { rootMargin: "150px" });
  function start() {
    if (!desktop.matches || started) return;
    started = true;
    observer.observe(section);
  }
  desktop.addEventListener("change", start);
  start();
}
