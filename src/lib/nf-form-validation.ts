/** Ninja Forms validation behavior (probed on https://spibali.id/pendaftaran/). */

const MSG_REQUIRED = 'This is a required field.';
const MSG_EMAIL = 'Please enter a valid email address!';
const MSG_FORM = 'Please correct errors before submitting this form.';

type FieldResult = { valid: boolean; message?: string; errorClass?: string };

function getControl(wrap: HTMLElement): HTMLInputElement | HTMLSelectElement | null {
  const name = wrap.dataset.fieldName;
  if (name) {
    const named = wrap.querySelector<HTMLInputElement | HTMLSelectElement>(
      `[name="${CSS.escape(name)}"]`,
    );
    if (named) return named;
  }
  return wrap.querySelector('.ninja-forms-field');
}

function focusField(wrap: HTMLElement) {
  const alt = wrap.querySelector<HTMLInputElement>('.pikaday__container input[type="text"]');
  (alt ?? getControl(wrap))?.focus();
}

function validateWrap(wrap: HTMLElement): FieldResult {
  const control = getControl(wrap);
  if (!control) return { valid: true };

  const value = control.value.trim();

  if (control.hasAttribute('required')) {
    if (!value) {
      return { valid: false, message: MSG_REQUIRED, errorClass: 'nf-error-required-error' };
    }
  }

  if (control instanceof HTMLInputElement && control.type === 'email' && value) {
    if (!control.validity.valid) {
      return { valid: false, message: MSG_EMAIL, errorClass: 'nf-error-invalid-email' };
    }
  }

  return { valid: true };
}

function setFieldError(wrap: HTMLElement, result: FieldResult) {
  const nfField = wrap.closest('.nf-field') as HTMLElement | null;
  const errWrap = nfField?.querySelector('.nf-error-wrap') as HTMLElement | null;
  const control = getControl(wrap);

  if (result.valid) {
    wrap.classList.remove('nf-fail', 'nf-error');
    const clearTargets = [
      control,
      wrap.querySelector<HTMLInputElement>('.pikaday__container input[type="text"]'),
    ].filter(Boolean) as HTMLElement[];
    for (const target of clearTargets) {
      target.removeAttribute('aria-invalid');
      target.removeAttribute('aria-describedby');
    }
    if (errWrap) {
      errWrap.replaceChildren();
      errWrap.hidden = true;
    }
    return;
  }

  wrap.classList.add('nf-fail', 'nf-error');
  const errId = errWrap?.id;
  const ariaTargets = [
    getControl(wrap),
    wrap.querySelector<HTMLInputElement>('.pikaday__container input[type="text"]'),
  ].filter(Boolean) as HTMLElement[];
  for (const target of ariaTargets) {
    target.setAttribute('aria-invalid', 'true');
    if (errId) target.setAttribute('aria-describedby', errId);
  }
  if (errWrap && result.message && result.errorClass) {
    errWrap.hidden = false;
    errWrap.replaceChildren();
    const msg = document.createElement('div');
    msg.className = `nf-error-msg ${result.errorClass}`;
    msg.setAttribute('aria-live', 'assertive');
    msg.textContent = result.message;
    errWrap.append(msg);
  }
}

function setFormError(form: HTMLFormElement, show: boolean) {
  const el = form.querySelector('.nf-form-errors') as HTMLElement | null;
  if (!el) return;
  if (show) {
    el.hidden = false;
    el.replaceChildren();
    const msg = document.createElement('div');
    msg.className = 'nf-error-msg nf-error-field-errors';
    msg.textContent = MSG_FORM;
    el.append(msg);
  } else {
    el.hidden = true;
    el.replaceChildren();
  }
}

export function initNfFormValidation(
  form: HTMLFormElement,
  onValid: () => void | Promise<void>,
) {
  const wraps = () => Array.from(form.querySelectorAll<HTMLElement>('.field-wrap'));

  for (const wrap of wraps()) {
    const control = getControl(wrap);
    if (!control) continue;
    const validate = () => setFieldError(wrap, validateWrap(wrap));
    control.addEventListener('input', validate);
    control.addEventListener('change', validate);
    control.addEventListener('blur', validate);
    const altDate = wrap.querySelector<HTMLInputElement>('.pikaday__container input[type="text"]');
    if (altDate) {
      altDate.addEventListener('input', validate);
      altDate.addEventListener('change', validate);
      altDate.addEventListener('blur', validate);
    }
  }

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    setFormError(form, false);

    let firstInvalid: HTMLElement | null = null;
    for (const wrap of wraps()) {
      const result = validateWrap(wrap);
      setFieldError(wrap, result);
      if (!result.valid && !firstInvalid) firstInvalid = wrap;
    }

    if (firstInvalid) {
      setFormError(form, true);
      firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
      focusField(firstInvalid);
      return;
    }

    await onValid();
  });
}
