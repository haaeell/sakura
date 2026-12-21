(() => {
  if (typeof JsBarcode === 'undefined') return;
  document.querySelectorAll('svg.barcode[data-code]').forEach((el) => {
    const code = el.dataset.code || '';
    if (!code) return;
    try {
      JsBarcode(el, code, {
        format: 'CODE128',
        displayValue: false,
        lineColor: '#171B33',
        width: 2,
        height: 56,
        margin: 0,
      });
    } catch (e) {
      const box = el.closest('.barcode-box');
      if (box) box.innerHTML = '<div style="font:700 14px ui-monospace,monospace;letter-spacing:.08em;color:#171B33;padding:18px 0">' + code.replace(/</g,'&lt;') + '</div>';
    }
  });
})();
