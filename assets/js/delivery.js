/**
 * VoltKart - Delivery Partner 4-Digit OTP PIN Box UX & AJAX Verification
 */
(() => {
  document.querySelectorAll('[data-otp-form]').forEach((form) => {
    const orderId = Number(form.dataset.otpForm);
    const boxes = Array.from(form.querySelectorAll('.pin-box'));
    const feedback = form.querySelector('.otp-feedback');
    const submitBtn = form.querySelector('button[type="submit"]');

    boxes.forEach((box, idx) => {
      box.addEventListener('input', () => {
        box.value = box.value.replace(/\D/g, '').slice(0, 1);
        if (box.value && idx < boxes.length - 1) {
          boxes[idx + 1].focus();
        }
      });

      box.addEventListener('keydown', (e) => {
        if (e.key === 'Backspace' && !box.value && idx > 0) {
          boxes[idx - 1].focus();
        }
      });

      box.addEventListener('paste', (e) => {
        const text = (e.clipboardData?.getData('text') || '').replace(/\D/g, '').slice(0, 4);
        if (text.length) {
          e.preventDefault();
          text.split('').forEach((ch, i) => {
            if (boxes[i]) boxes[i].value = ch;
          });
          boxes[Math.min(text.length, boxes.length - 1)]?.focus();
        }
      });
    });

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const otp = boxes.map((b) => b.value).join('');
      if (otp.length !== 4) {
        feedback.hidden = false;
        feedback.className = 'otp-feedback text-danger';
        feedback.textContent = 'Please enter all 4 digits of the student’s OTP.';
        return;
      }

      submitBtn.disabled = true;
      submitBtn.textContent = 'Checking…';
      feedback.hidden = true;

      const res = await window.vkFetch('api/delivery_verify.php', {
        method: 'POST',
        body: { order_id: orderId, otp },
      });

      submitBtn.disabled = false;
      submitBtn.textContent = 'Verify & Deliver';

      if (res.ok) {
        window.vkToast(res.message, 'success');
        feedback.hidden = false;
        feedback.className = 'otp-feedback text-success';
        feedback.textContent = '✓ ' + res.message;
        setTimeout(() => location.reload(), 850);
      } else {
        window.vkToast(res.error || 'OTP verification failed.', 'error');
        feedback.hidden = false;
        feedback.className = 'otp-feedback text-danger';
        feedback.textContent = '✕ ' + (res.error || 'Invalid OTP.');
        boxes.forEach((b) => { b.value = ''; });
        boxes[0]?.focus();
      }
    });
  });
})();
