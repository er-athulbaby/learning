// Resize the photo in the browser, upload it, wait for marking, then reload.
document.querySelectorAll('form[data-photo-upload]').forEach((form) => {
  form.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    const status = form.querySelector('.upload-status');
    const button = form.querySelector('button');
    const file = form.photo.files[0];
    if (!file) { status.textContent = 'Choose or take a photo first.'; return; }
    button.disabled = true;
    status.textContent = 'Preparing photo…';
    try {
      let blob;
      try {
        blob = await resizeToJpeg(file, 1600);
      } catch (err) {
        if (['image/jpeg', 'image/png'].includes(file.type) && file.size <= 5 * 1024 * 1024) blob = file;
        else throw new Error('Could not read this photo. Try taking it again as a normal photo (JPEG).');
      }
      const body = new FormData(form);
      body.set('photo', blob, 'answer.jpg');
      status.textContent = 'Marking your answer… this can take up to a minute. Keep this page open.';
      const res = await fetch(form.action, { method: 'POST', body });
      if (res.redirected) throw new Error('You were logged out. Log in again, then send your photo again.');
      if (res.status === 400) throw new Error('This page expired. Reload the page and try again.');
      const data = await res.json().catch(() => ({ ok: false, error: 'Server error. Please try again.' }));
      if (!data.ok) throw new Error(data.error || 'Something went wrong.');
      location.reload();
    } catch (e) {
      status.textContent = e.message;
      button.disabled = false;
    }
  });
});

async function resizeToJpeg(file, maxSide) {
  const bmp = await createImageBitmap(file, { imageOrientation: 'from-image' });
  const scale = Math.min(1, maxSide / Math.max(bmp.width, bmp.height));
  const canvas = document.createElement('canvas');
  canvas.width = Math.round(bmp.width * scale);
  canvas.height = Math.round(bmp.height * scale);
  const ctx = canvas.getContext('2d');
  ctx.fillStyle = '#fff';
  ctx.fillRect(0, 0, canvas.width, canvas.height);
  ctx.drawImage(bmp, 0, 0, canvas.width, canvas.height);
  return new Promise((resolve, reject) =>
    canvas.toBlob((b) => (b ? resolve(b) : reject(new Error('Could not read the photo.'))), 'image/jpeg', 0.85));
}
