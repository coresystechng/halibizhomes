(() => {
  const form = document.getElementById('flexown-eligibility-form');
  const status = document.getElementById('eligibility-form-status');
  const submit = form.querySelector('[type="submit"]');
  const token = form.elements.submission_token;
  const fieldErrors = new Map();
  let submitting = false;
  let submitted = false;

  function showStatus(message, variant) {
    status.className = 'alert alert-' + variant;
    status.textContent = message;
    status.hidden = !message;
  }

  function clearFieldError(field) {
    const feedback = fieldErrors.get(field);
    if (!feedback) return;
    field.classList.remove('is-invalid');
    field.removeAttribute('aria-invalid');
    const descriptions = (field.getAttribute('aria-describedby') || '').split(' ').filter(id => id && id !== feedback.id);
    if (descriptions.length) {
      field.setAttribute('aria-describedby', descriptions.join(' '));
    } else {
      field.removeAttribute('aria-describedby');
    }
    feedback.remove();
    fieldErrors.delete(field);
  }

  function showFieldErrors(errors) {
    for (const [name, message] of Object.entries(errors)) {
      const field = form.elements.namedItem(name);
      if (!(field instanceof HTMLElement) || !field.id) continue;
      const feedback = document.createElement('div');
      feedback.className = 'invalid-feedback';
      feedback.id = field.id + '-error';
      feedback.textContent = message;
      field.classList.add('is-invalid');
      field.setAttribute('aria-invalid', 'true');
      const description = field.getAttribute('aria-describedby');
      field.setAttribute('aria-describedby', description ? description + ' ' + feedback.id : feedback.id);
      if (field.type === 'checkbox') {
        field.parentElement.append(feedback);
      } else {
        field.after(feedback);
      }
      fieldErrors.set(field, feedback);
    }
    fieldErrors.keys().next().value?.focus();
  }

  async function loadFormToken() {
    token.value = '';
    const response = await fetch(form.action, { headers: { Accept: 'application/json' } });
    const data = await response.json();
    if (!response.ok) throw new Error('Could not check availability');
    if (data.enabled === true && typeof data.token === 'string') token.value = data.token;
    return token.value !== '';
  }

  form.addEventListener('input', event => clearFieldError(event.target));
  form.addEventListener('submit', async event => {
    event.preventDefault();
    if (submitting || submitted || !token.value) return;

    submitting = true;
    submit.disabled = true;
    for (const field of fieldErrors.keys()) clearFieldError(field);
    showStatus('Submitting your eligibility form…', 'info');
    try {
      const response = await fetch(form.action, {
        method: 'POST',
        body: new FormData(form),
        headers: { Accept: 'application/json' }
      });
      const data = await response.json();

      if (response.ok && typeof data.reference === 'string') {
        submitted = true;
        form.reset();
        showStatus('We received your eligibility form. Your reference is ' + data.reference + '. The Halibiz team will review your details and contact you with the outcome.', 'success');
        const dialog = document.getElementById('flexown-submission-success');
        document.getElementById('flexown-success-reference').textContent = data.reference;
        if (window.bootstrap?.Modal) {
          dialog.addEventListener('hidden.bs.modal', () => status.focus(), { once: true });
          window.bootstrap.Modal.getOrCreateInstance(dialog).show();
        } else {
          status.focus();
        }
      } else if (response.status === 422 && data.errors) {
        showStatus(data.message, 'danger');
        showFieldErrors(data.errors);
      } else if (response.status === 409) {
        const ready = await loadFormToken();
        showStatus(ready ? 'Your session was refreshed. Please submit again.' : 'Online eligibility submissions are currently closed.', 'warning');
        status.focus();
      } else {
        showStatus(data.message || 'We could not submit your form. Please try again.', 'warning');
        status.focus();
      }
    } catch {
      showStatus('We could not submit your form. Your entries are still here. Please try again.', 'warning');
      status.focus();
    } finally {
      submitting = false;
      submit.disabled = submitted || !token.value;
    }
  });

  loadFormToken().then(ready => {
    submit.disabled = !ready;
    showStatus(ready ? '' : 'Online eligibility submissions are currently closed.', 'warning');
  }).catch(() => {
    showStatus('The eligibility form is temporarily unavailable. Please try again later.', 'warning');
  });
})();

(() => {
  const form = document.getElementById('flexown-joint-venture-form');
  if (!form) return;

  const status = document.getElementById('flexown-jv-status');
  const submit = form.querySelector('button[type="submit"]');
  const submissionKey = form.elements.namedItem('submission_key');
  const successMessage = 'Thanks for your interest in Flexown. The Halibiz team has received your joint venture enquiry.';
  const errorMessage = 'We could not send your enquiry. Check your details or try again.';

  function showMessage(message, variant) {
    status.className = 'alert alert-' + variant;
    status.textContent = message;
    status.hidden = false;
  }

  function confirmSubmission(reference) {
    const validReference = typeof reference === 'string' && /^JV-(?:[0-9A-F]{12}|L[0-9A-F]{8})$/.test(reference);
    showMessage(validReference ? successMessage + ' Your reference is ' + reference + '.' : successMessage, 'success');
  }

  function refreshSubmissionKey() {
    if (submissionKey && window.crypto?.getRandomValues) {
      const bytes = window.crypto.getRandomValues(new Uint8Array(16));
      submissionKey.value = Array.from(bytes, byte => byte.toString(16).padStart(2, '0')).join('');
    }
  }

  refreshSubmissionKey();
  const params = new URLSearchParams(window.location.search);
  const result = params.get('joint_venture');
  if (result === 'success' || result === 'error') {
    if (result === 'success') {
      confirmSubmission(params.get('reference'));
    } else {
      showMessage(errorMessage, 'warning');
    }
    const dialog = document.getElementById('flexown-joint-venture-modal');
    if (dialog && window.bootstrap?.Modal) {
      dialog.addEventListener('shown.bs.modal', () => status.focus(), { once: true });
      window.bootstrap.Modal.getOrCreateInstance(dialog).show();
    }
  }

  form.addEventListener('submit', async event => {
    event.preventDefault();
    if (submit.disabled) return;

    submit.disabled = true;
    showMessage('Sending your enquiry…', 'info');
    try {
      const response = await fetch(form.action, {
        method: 'POST',
        body: new FormData(form),
        headers: { Accept: 'application/json' }
      });
      const result = await response.json();
      if (response.ok && result.success === true) {
        form.reset();
        refreshSubmissionKey();
        confirmSubmission(result.reference);
      } else {
        showMessage(result.message || errorMessage, 'warning');
      }
    } catch {
      showMessage(errorMessage, 'warning');
    } finally {
      submit.disabled = false;
      status.focus();
    }
  });
})();
