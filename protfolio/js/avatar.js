import * as THREE from "three";

// Put your GLB in assets/models/ and set this to "./assets/models/avatar.glb".
const MODEL_URL = "";

export function initAvatar() {
  const desktop = matchMedia("(min-width: 769px)");
  let started = false;
  function start() {
    if (!desktop.matches || started) return;
    started = true;
    createAvatar(desktop);
  }
  desktop.addEventListener("change", start);
  start();
}

async function createAvatar(desktop) {
  const canvas = document.querySelector("#hero-canvas");
  const hero = canvas.closest(".hero");
  const image = hero.querySelector(".hero-portrait");
  await image.decode();
  if (!desktop.matches) {
    const resume = () => {
      if (desktop.matches) {
        desktop.removeEventListener("change", resume);
        createAvatar(desktop);
      }
    };
    desktop.addEventListener("change", resume);
    return;
  }

  let renderer;
  try {
    renderer = new THREE.WebGLRenderer({ canvas, alpha: true, antialias: true });
  } catch {
    return; // The HTML portrait is already visible.
  }
  renderer.setPixelRatio(Math.min(devicePixelRatio, 2));
  const scene = new THREE.Scene();
  const camera = new THREE.PerspectiveCamera(32, 1, 0.1, 20);
  camera.position.z = 1 / Math.tan(THREE.MathUtils.degToRad(camera.fov / 2));

  const texture = new THREE.Texture(image);
  texture.colorSpace = THREE.SRGBColorSpace;
  texture.needsUpdate = true;
  const portrait = new THREE.Mesh(
    new THREE.PlaneGeometry(1, 1),
    new THREE.MeshBasicMaterial({ map: texture, transparent: true, toneMapped: false })
  );
  const pivot = new THREE.Group();
  pivot.add(portrait);
  scene.add(pivot);
  let fittedModel;

  function render() {
    if (!desktop.matches) return;
    renderer.render(scene, camera);
    if (!renderer.getContext().isContextLost()) canvas.dataset.ready = "true";
  }
  function resize() {
    const { width, height } = canvas.getBoundingClientRect();
    if (!width || !height) return;
    camera.aspect = width / height;
    camera.updateProjectionMatrix();
    renderer.setSize(width, height, false);
    const imageAspect = image.naturalWidth / image.naturalHeight;
    const planeHeight = 2 * Math.min(1, camera.aspect / imageAspect);
    portrait.scale.set(planeHeight * imageAspect, planeHeight, 1);
    fittedModel?.scale.setScalar(1.72 * Math.min(1, camera.aspect));
    render();
  }
  new ResizeObserver(resize).observe(canvas);
  canvas.addEventListener("webglcontextlost", () => delete canvas.dataset.ready);
  canvas.addEventListener("webglcontextrestored", resize);
  resize();

  const reduced = matchMedia("(prefers-reduced-motion: reduce)");
  const target = new THREE.Vector2();
  const look = new THREE.Vector2();
  let pending = 0;
  let previous = 0;
  function frame(now) {
    pending = 0;
    if (!desktop.matches) return;
    const dt = Math.min((now - previous) / 1000, 0.05);
    previous = now;
    look.lerp(target, 1 - Math.exp(-9 * dt));
    if (look.distanceToSquared(target) < 0.000001) look.copy(target);
    pivot.rotation.set(0.085 * look.y, 0.12 * look.x, 0);
    pivot.position.set(0.017 * look.x, -0.012 * look.y, 0);
    render();
    if (!look.equals(target)) pending = requestAnimationFrame(frame);
  }
  function aim(x, y) {
    target.set(x, y);
    if (!pending) pending = requestAnimationFrame(frame);
  }
  hero.addEventListener("pointermove", event => {
    if (!desktop.matches || reduced.matches || event.pointerType === "touch") return;
    const rect = hero.getBoundingClientRect();
    aim((event.clientX - rect.left) / rect.width * 2 - 1,
        (event.clientY - rect.top) / rect.height * 2 - 1);
  });
  hero.addEventListener("pointerleave", () => aim(0, 0));
  reduced.addEventListener("change", () => {
    look.set(0, 0);
    aim(0, 0);
  });
  desktop.addEventListener("change", () => {
    if (!desktop.matches) {
      cancelAnimationFrame(pending);
      pending = 0;
      delete canvas.dataset.ready;
    } else {
      resize();
    }
  });

  if (!MODEL_URL) return;
  try {
    const { GLTFLoader } = await import("three/addons/loaders/GLTFLoader.js");
    const { scene: model } = await new GLTFLoader().loadAsync(MODEL_URL);
    const bounds = new THREE.Box3().setFromObject(model);
    const size = bounds.getSize(new THREE.Vector3());
    const extent = Math.max(size.x, size.y, size.z);
    if (!extent || !Number.isFinite(extent)) return;
    model.position.sub(bounds.getCenter(new THREE.Vector3())).divideScalar(extent);
    model.scale.divideScalar(extent);
    fittedModel = new THREE.Group();
    fittedModel.add(model);
    pivot.remove(portrait);
    pivot.add(fittedModel);
    const key = new THREE.DirectionalLight(0xffffff, 2.5);
    key.position.set(2, 4, 3);
    scene.add(key, new THREE.HemisphereLight(0xffffff, 0x776589, 2));
    texture.dispose();
    portrait.geometry.dispose();
    portrait.material.dispose();
    resize();
  } catch (error) {
    console.warn("Could not load the avatar model", error);
  }
}
