document.addEventListener("DOMContentLoaded", () => {
  const cursor = document.createElement('div');
  cursor.classList.add('cursor');
  document.body.appendChild(cursor);

  let mouseX = 0, mouseY = 0, posX = 0, posY = 0;

  document.addEventListener('mousemove', e => {
    mouseX = e.clientX;
    mouseY = e.clientY;

    const trail = document.createElement('div');
    trail.classList.add('trail');
    trail.style.left = `${mouseX}px`;
    trail.style.top = `${mouseY}px`;
    document.body.appendChild(trail);

    const driftX = (Math.random() - 0.5) * 20;
    const driftY = (Math.random() - 0.5) * 20;
    setTimeout(() => {
      trail.style.opacity = '0';
      trail.style.transform = `translate(${driftX}px, ${driftY}px) scale(0.5)`;
      setTimeout(() => trail.remove(), 400);
    }, 40);
  });

  function animate() {
    posX += (mouseX - posX) * 0.15;
    posY += (mouseY - posY) * 0.15;
    cursor.style.transform = `translate(${posX}px, ${posY}px)`;
    requestAnimationFrame(animate);
  }
  animate();
});
