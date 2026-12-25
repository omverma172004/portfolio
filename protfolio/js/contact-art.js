import * as THREE from "three";
import { RoomEnvironment } from "three/addons/environments/RoomEnvironment.js";

export function initContactArt() {
  const section = document.querySelector("#contact");
  const canvas = section.querySelector("#contact-art");
  const desktop = matchMedia("(min-width: 769px)");
  const motion = matchMedia("(prefers-reduced-motion: reduce)");
  let renderer;
  try { renderer = new THREE.WebGLRenderer({ canvas, alpha: true, antialias: true }); }
  catch { return; }
  renderer.setPixelRatio(Math.min(devicePixelRatio, 1.5));
  const scene = new THREE.Scene();
  const camera = new THREE.OrthographicCamera(-4, 4, 3, -3, .1, 30);
  camera.position.z = 10;
  const environment = new RoomEnvironment();
  const generator = new THREE.PMREMGenerator(renderer);
  scene.environment = generator.fromScene(environment, .04).texture;
  environment.dispose();
  generator.dispose();
  const purple = new THREE.MeshPhysicalMaterial({ color: 0x8d45df, metalness: .65, roughness: .19, clearcoat: 1 });
  const green = new THREE.MeshPhysicalMaterial({ color: 0xc3ef36, metalness: .6, roughness: .18, clearcoat: 1 });
  const twist = new THREE.Mesh(new THREE.TorusKnotGeometry(.6, .19, 96, 12), purple);
  const bolt = new THREE.Shape();
  bolt.moveTo(.1, .9); bolt.lineTo(-.55, -.05); bolt.lineTo(-.05, -.05);
  bolt.lineTo(-.2, -.9); bolt.lineTo(.6, .2); bolt.lineTo(.1, .2); bolt.closePath();
  const lightning = new THREE.Mesh(new THREE.ExtrudeGeometry(bolt, { depth: .14, bevelEnabled: true, bevelThickness: .08, bevelSize: .07, bevelSegments: 3 }).center(), green);
  scene.add(twist, lightning, new THREE.HemisphereLight(0xffffff, 0x637459, 1.5));
  const light = new THREE.DirectionalLight(0xffffff, 2);
  light.position.set(-3, 4, 6);
  scene.add(light);
  const target = new THREE.Vector2();
  const pointer = new THREE.Vector2();
  let visible = false, frame = 0, previous = 0, elapsed = 0;
  function draw(delta = 0) {
    elapsed += delta;
    pointer.lerp(target, 1 - Math.exp(-4 * delta));
    twist.position.set(-camera.right * .9 + pointer.x * .1, -camera.top * .65 + Math.sin(elapsed) * .08, 0);
    lightning.position.set(camera.right * .84 + pointer.x * .12, camera.top * .75 + Math.sin(elapsed * .8) * .07, 0);
    twist.rotation.set(.4 + pointer.y * .1, elapsed * .25, .3);
    lightning.rotation.set(.15, elapsed * .2 + pointer.x * .1, -.18);
    renderer.render(scene, camera);
  }
  function loop(now) {
    draw(Math.min((now - previous) / 1000, .05));
    previous = now;
    frame = requestAnimationFrame(loop);
  }
  function sync() {
    cancelAnimationFrame(frame);
    if (!visible || document.hidden || !desktop.matches) return;
    if (motion.matches) { elapsed = 0; target.set(0, 0); pointer.set(0, 0); }
    draw();
    previous = performance.now();
    if (!motion.matches) frame = requestAnimationFrame(loop);
  }
  new ResizeObserver(() => {
    const { width, height } = canvas.getBoundingClientRect();
    if (!width || !height) return;
    camera.left = -3 * width / height; camera.right = -camera.left;
    camera.updateProjectionMatrix();
    renderer.setSize(width, height, false);
    sync();
  }).observe(canvas);
  new IntersectionObserver(([entry]) => { visible = entry.isIntersecting; sync(); }).observe(section);
  section.addEventListener("pointermove", event => {
    if (motion.matches || !desktop.matches || event.pointerType === "touch") return;
    const rect = section.getBoundingClientRect();
    target.set((event.clientX - rect.left) / rect.width * 2 - 1, 1 - (event.clientY - rect.top) / rect.height * 2);
  });
  section.addEventListener("pointerleave", () => target.set(0, 0));
  desktop.addEventListener("change", sync);
  motion.addEventListener("change", sync);
  document.addEventListener("visibilitychange", sync);
}
