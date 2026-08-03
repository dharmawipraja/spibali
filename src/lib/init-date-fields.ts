import flatpickr from 'flatpickr';
import 'flatpickr/dist/flatpickr.min.css';

/** Matches live Ninja Forms Flatpickr on /pendaftaran/ (d/m/Y, altInput, allowInput). */
export function initDateFields(root: ParentNode = document) {
  root.querySelectorAll<HTMLInputElement>('[data-flatpickr]').forEach((el) => {
    if (el._flatpickr) return;

    flatpickr(el, {
      dateFormat: 'd/m/Y',
      altInput: true,
      altFormat: 'd/m/Y',
      allowInput: true,
      disableMobile: true,
      altInputClass:
        'ninja-forms-field nf-element datepicker pikaday__display pikaday__display--pikaday form-control input',
      onChange(_dates, _str, instance) {
        instance.input.dispatchEvent(new Event('change', { bubbles: true }));
      },
    });
  });
}

/** Visible Flatpickr alt input for focus / display (hidden input holds form value). */
export function getDateAltInput(wrap: HTMLElement): HTMLInputElement | null {
  return wrap.querySelector('.pikaday__container input[type="text"]');
}
