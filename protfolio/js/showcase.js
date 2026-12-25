document.querySelectorAll(".collage-tile img, .logo-list img").forEach(image => {
  const hideBroken = () => { image.hidden = true; };
  image.addEventListener("error", hideBroken, { once: true });
  if (image.complete && image.naturalWidth === 0) hideBroken();
});
