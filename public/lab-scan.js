(() => {
  const form = document.getElementById('scan-form');
  const input = document.getElementById('scan-code');
  if (!form || !input) return;

  const normalize = () => { input.value = input.value.trim().toUpperCase(); };
  input.addEventListener('blur', normalize);
  form.addEventListener('submit', () => {
    normalize();
    if (!input.value) { input.focus(); return false; }
  });

  const toggle = document.getElementById('camera-toggle');
  const box = document.getElementById('camera-box');
  const video = document.getElementById('camera-video');
  const status = document.getElementById('camera-status');
  let stream = null;
  let timer = null;
  let busy = false;

  async function stopCamera() {
    busy = false;
    if (timer) { clearInterval(timer); timer = null; }
    if (stream) { stream.getTracks().forEach((t) => t.stop()); stream = null; }
    video.srcObject = null;
    box.hidden = true;
    toggle.innerHTML = '<i data-lucide="camera" aria-hidden="true"></i>Mulai kamera';
    if (window.lucide) lucide.createIcons();
  }

  async function startCamera() {
    if (!('BarcodeDetector' in window)) {
      status.textContent = 'Browser ini belum mendukung scan kamera. Gunakan scanner USB atau ketik kode.';
      box.hidden = false;
      return;
    }
    try {
      stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' } }, audio: false });
      video.srcObject = stream;
      await video.play();
      box.hidden = false;
      status.textContent = 'Arahkan kamera ke barcode label...';
      toggle.innerHTML = '<i data-lucide="camera-off" aria-hidden="true"></i>Hentikan kamera';
      if (window.lucide) lucide.createIcons();
      const detector = new BarcodeDetector({ formats: ['code_128', 'code_39', 'ean_13', 'qr_code'] });
      timer = setInterval(async () => {
        if (busy || video.readyState < 2) return;
        busy = true;
        try {
          const codes = await detector.detect(video);
          const hit = codes.find((c) => c.rawValue);
          if (hit) {
            input.value = String(hit.rawValue).trim().toUpperCase();
            status.textContent = 'Barcode terbaca: ' + input.value;
            await stopCamera();
            form.submit();
            return;
          }
        } catch (e) { /* ignore frame errors */ }
        busy = false;
      }, 350);
    } catch (e) {
      box.hidden = false;
      status.textContent = 'Kamera tidak bisa diakses. Izinkan akses kamera atau gunakan scanner USB.';
    }
  }

  toggle?.addEventListener('click', async () => {
    if (stream) { await stopCamera(); } else { await startCamera(); }
  });
  window.addEventListener('beforeunload', stopCamera);
})();
