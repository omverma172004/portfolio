import * as THREE from "three";

export function initTestimonialEmoji() {
  const desktop = matchMedia("(min-width: 769px)");
  let started = false;
  function start() {
    if (!desktop.matches || started) return;
    started = true;
    createEmoji(desktop);
  }
  desktop.addEventListener("change", start);
  start();
}

function createEmoji(desktop) {
  const canvas = document.querySelector("#testimonial-emoji");
  let renderer;
  try {
    renderer = new THREE.WebGLRenderer({ canvas, alpha: true, antialias: true });
  } catch {
    return;
  }
  renderer.setPixelRatio(Math.min(devicePixelRatio, 1.5));
  const scene = new THREE.Scene();
  const camera = new THREE.PerspectiveCamera(35, 1, 0.1, 20);
  camera.position.z = 5;
  const face = new THREE.Group();
  scene.add(face);
  const shell = new THREE.Mesh(
    new THREE.SphereGeometry(1, 32, 24),
    new THREE.MeshPhysicalMaterial({ color: 0xdba3fa, roughness: 0.22, metalness: 0.18, clearcoat: 1 })
  );
  face.add(shell);
  const dark = new THREE.MeshStandardMaterial({ color: 0x292039, roughness: 0.3 });
  for (const x of [-0.32, 0.32]) {
    const eye = new THREE.Mesh(new THREE.SphereGeometry(0.1, 16, 12), dark);
    eye.position.set(x, 0.16, 0.92);
    eye.scale.y = 1.3;
    face.add(eye);
  }
  const smile = new THREE.QuadraticBezierCurve3(
    new THREE.Vector3(-0.35, -0.23, 0.88),
    new THREE.Vector3(0, -0.6, 1.03),
    new THREE.Vector3(0.35, -0.23, 0.88)
  );
  face.add(new THREE.Mesh(new THREE.TubeGeometry(smile, 24, 0.045, 8, false), dark));
  scene.add(new THREE.HemisphereLight(0xffffff, 0x5c417c, 2));
  const light = new THREE.DirectionalLight(0xffffff, 3);
  light.position.set(-3, 4, 5);
  scene.add(light);
  const motion = matchMedia("(prefers-reduced-motion: reduce)");
  let visible = false;
  let frame = 0;
  function draw(time = 0) {
    face.rotation.z = motion.matches ? -0.1 : -0.1 + Math.sin(time * 0.001) * 0.1;
    face.position.y = motion.matches ? 0 : Math.sin(time * 0.0015) * 0.08;
    renderer.render(scene, camera);
    if (visible && !document.hidden && !motion.matches) frame = requestAnimationFrame(draw);
  }
  function sync() {
    cancelAnimationFrame(frame);
    if (desktop.matches && visible && !document.hidden) draw();
  }
  new ResizeObserver(() => {
    const { width, height } = canvas.getBoundingClientRect();
    if (!width || !height) return;
    camera.aspect = width / height;
    camera.updateProjectionMatrix();
    renderer.setSize(width, height, false);
    sync();
  }).observe(canvas);
  new IntersectionObserver(([entry]) => {
    visible = entry.isIntersecting;
    sync();
  }).observe(canvas);
  document.addEventListener("visibilitychange", sync);
  motion.addEventListener("change", sync);
  desktop.addEventListener("change", sync);
}
