function initBackToTop() {
  const button = document.querySelector('#back-to-top');

  if (!button) {
    return;
  }

  const SHOW_AFTER = 400;
  const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function updateButtonVisibility() {
    button.hidden = window.scrollY <= SHOW_AFTER;
  }

  function scrollToTop() {
    window.scrollTo({
      top: 0,
      behavior: prefersReducedMotion ? 'auto' : 'smooth',
    });

    const logo = document.querySelector('.logo');
    if (logo) {
      logo.focus({ preventScroll: true });
    }
  }

  button.addEventListener('click', scrollToTop);
  // с { passive: true } обещаем браузеру, что не будем отменять прокрутку (быстрее)
  window.addEventListener('scroll', updateButtonVisibility, { passive: true });
  updateButtonVisibility();
}

function initFloatingHeader() {
  const header = document.querySelector('.site-header');
  if (!header) {
    return;
  }

  const HIDE_AFTER = 200;
  let lastScrollY = window.scrollY;

  function onWindowScroll() {
    const currentScrollY = window.scrollY;
    const isScrollingDown = currentScrollY > lastScrollY;

    if (currentScrollY <= HIDE_AFTER) {
      header.classList.remove('site-header--hidden');
    } else if (isScrollingDown) {
      header.classList.add('site-header--hidden');
    } else {
      header.classList.remove('site-header--hidden');
    }

    lastScrollY = currentScrollY;
  }

  header.addEventListener('focusin', () => {
    header.classList.remove('site-header--hidden');
  });

  window.addEventListener('scroll', onWindowScroll, { passive: true });
}

function initPortfolioAutoplay() {
  const list = document.querySelector('.portfolio-list');
  const pauseButton = document.querySelector('#portfolio-pause');

  if (!list || !pauseButton) {
    return;
  }

  const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  if (prefersReducedMotion) {
    const scrollContainer = document.querySelector('.portfolio__scroll-container');
    if (scrollContainer) {
      scrollContainer.setAttribute('tabindex', '0');
    }
  }

  if (!prefersReducedMotion) {
    const originalCards = Array.from(list.children);
    originalCards.forEach((card) => {
      const clone = card.cloneNode(true);
      clone.setAttribute('aria-hidden', 'true');
      list.append(clone);
    });
  }

  pauseButton.addEventListener('click', () => {

    const willPause = pauseButton.getAttribute('aria-pressed') !== 'true';

    pauseButton.setAttribute('aria-pressed', String(willPause));
    list.classList.toggle('portfolio-list--paused', willPause);
  });
}

const REVIEWS_URL = 'api/reviews.php';

const fetchReviews = async () => {
  const response = await fetch(REVIEWS_URL);

  if (!response.ok) {
    throw new Error(`Сервер ответил ${response.status} ${response.statusText}`);
  }

  return response.json();
};

function initReviews() {
  const list = document.querySelector('[data-reviews-list]');
  const status = document.querySelector('[data-reviews-status]');
  const retry = document.querySelector('[data-reviews-retry]');
  const template = document.querySelector('#review-card-template');

  if (!list || !status || !retry || !template) {
    return;
  }

  const createReviewCard = (review) => {
    const card = template.content.firstElementChild.cloneNode(true);

    card.querySelector('.review-card__title').textContent = review.name;
    card.querySelector('.review-card__text').textContent = review.description;

    return card;
  };

  const loadReviews = async () => {
    list.setAttribute('aria-busy', 'true');
    status.textContent = 'Загружаем отзывы…';
    retry.hidden = true;

    try {
      const reviews = await fetchReviews();

      list.replaceChildren(...reviews.map(createReviewCard));

      status.textContent = reviews.length === 0 ? 'Отзывов пока нет' : '';
    } catch (error) {
      console.error('Не удалось загрузить отзывы:', error);
      status.textContent =
        'Не удалось загрузить отзывы. Проверьте соединение и попробуйте ещё раз.';
      retry.hidden = false;
    } finally {
      list.removeAttribute('aria-busy');
    }
  };

  retry.addEventListener('click', async () => {
    await loadReviews();

    if (retry.hidden) {
      const title = document.querySelector('#reviews-title');
      if (title) {
        title.setAttribute('tabindex', '-1');
        title.focus();
      }
    }
  });

  loadReviews();
}

const pluralize = (count, [one, few, many]) => {
    const lastTwo = count % 100;
    const last = count % 10;

    if (lastTwo >= 11 && lastTwo <= 14) {
        return many;
    }
    if (last === 1) {
        return one;
    }
    return last >= 2 && last <= 4 ? few : many;
};

const SYMBOL_FORMS = ['символ', 'символа', 'символов'];

const getErrorMessage = (field) => {
    const { validity } = field;
    if (validity.valid) return '';

    if (validity.valueMissing) {
        if (field.type === 'radio' || field.tagName === 'SELECT') {
            return 'Выберите один из вариантов';
        }
        return field.dataset.requiredMessage || 'Заполните это поле';
    }

    if (validity.typeMismatch && field.type === 'email') {
        return 'Введите email в формате name@example.com';
    }

    if (validity.tooShort) {
        return `Минимум ${field.minLength} ${pluralize(field.minLength, SYMBOL_FORMS)}, сейчас ${field.value.length}`;
    }

    if (validity.tooLong) {
        return `Максимум ${field.maxLength} ${pluralize(field.maxLength, SYMBOL_FORMS)}`;
    }

    if (validity.patternMismatch) {
        return field.dataset.patternMessage || 'Значение не подходит по формату';
    }

    if (validity.badInput) {
        return 'Введите число';
    }

    if (validity.rangeUnderflow) {
        return `Не меньше ${field.min}`;
    }

    if (validity.rangeOverflow) {
        return `Не больше ${field.max}`;
    }

    if (validity.stepMismatch) {
        return `Значение должно быть кратно ${field.step}`;
    }

    return field.validationMessage;
};

const validateField = (field) => {
    const message = getErrorMessage(field);
    const error = field.closest('[data-field]')?.querySelector('[data-error]');

    if (error) {
        error.textContent = message;
    }

    const targets = field.type === 'radio' ? field.form.elements[field.name] : [field];

    targets.forEach((target) => {
        if (message) {
            target.setAttribute('aria-invalid', 'true');
        } else {
            target.removeAttribute('aria-invalid');
        }
    });

    if (field.type === 'radio') {
        const group = field.closest('fieldset[data-field]');
        if (group) {
            if (message) group.setAttribute('aria-invalid', 'true');
            else group.removeAttribute('aria-invalid');
        }
    }

    return message === '';
};

const validateForm = (form) => {
    let firstInvalid = null;
    const checkedGroups = new Set();

    Array.from(form.elements).forEach((field) => {
        if (!field.willValidate) return;

        if (field.type === 'radio') {
            if (checkedGroups.has(field.name)) return;
            checkedGroups.add(field.name);
        }

        if (!validateField(field) && !firstInvalid) {
            firstInvalid = field;
        }
    });

    return firstInvalid;
};

const clearFormMessages = (form) => {
    form.querySelectorAll('[data-error]').forEach((error) => {
        error.textContent = '';
    });

    form.querySelectorAll('[aria-invalid]').forEach((field) => {
        field.removeAttribute('aria-invalid');
    });

    const status = form.querySelector('[data-form-status]');
    if (status) {
        status.textContent = '';
    }
};

const enableLiveValidation = (form) => {
    const revalidate = (event) => {
        const field = event.target;
        if (field.willValidate && field.getAttribute('aria-invalid') === 'true') {
            validateField(field);
        }
    };

    form.addEventListener('input', revalidate);
    form.addEventListener('change', revalidate);
};


const contactForm = document.querySelector('#contact-us-form');
const contactPreview = document.querySelector('[data-contact-preview]');
const contactJson = document.querySelector('[data-contact-json]');

if (contactForm && contactPreview && contactJson) {
    const shootDate = contactForm.elements.shootDate;
    const nameInput = contactForm.elements.name;
    const phoneInput = contactForm.elements.phone;
    const status = contactForm.querySelector('[data-form-status]');
    const submitButton = contactForm.querySelector('button[type="submit"]');

    let isSubmitting = false; // защита от двойной отправки

    const checkCustomRules = () => {
        nameInput.setCustomValidity('');
        if (nameInput.value !== '' && nameInput.value.trim().length < 2) {
            nameInput.setCustomValidity('Введите имя (минимум 2 символа без пробелов)');
        }

        phoneInput.setCustomValidity('');
        if (phoneInput.value !== '') {
            const digitCount = (phoneInput.value.match(/\d/g) || []).length;
            if (digitCount < 10) {
                phoneInput.setCustomValidity('В номере телефона должно быть минимум 10 цифр');
            }
        }
        shootDate.setCustomValidity('');
        if (shootDate.value) {
            const now = new Date();
            const y = now.getFullYear();
            const m = String(now.getMonth() + 1).padStart(2, '0');
            const d = String(now.getDate()).padStart(2, '0');
            const todayStr = `${y}-${m}-${d}`;

            if (shootDate.value < todayStr) {
                shootDate.setCustomValidity('Дата не может быть в прошлом');
            }
        }
    };

    const collectContact = () => {
        const formData = new FormData(contactForm);

        return {
            name: String(formData.get('name') || '').trim(),
            phone: String(formData.get('phone') || '').trim(),
            email: String(formData.get('email') || '').trim(),
            shootType: String(formData.get('shootType') || ''),
            shootDate: formData.get('shootDate') ? String(formData.get('shootDate')) : null,
            question: String(formData.get('question') || '').trim() || null,
            timezone: Intl.DateTimeFormat().resolvedOptions().timeZone,
        };
    };

    // Показать ошибки, которые вернул сервер (422)
    const showServerErrors = (errors) => {
        Object.entries(errors).forEach(([name, message]) => {
            const field = contactForm.elements[name];
            if (!field) {
                return;
            }

            const isRadioGroup =
                typeof RadioNodeList !== 'undefined' && field instanceof RadioNodeList;
            const first = isRadioGroup ? field[0] : field;

            const errorEl = first.closest('[data-field]')?.querySelector('[data-error]');
            if (errorEl) {
                errorEl.textContent = message;
            }

            const targets = isRadioGroup ? Array.from(field) : [field];
            targets.forEach((target) => target.setAttribute('aria-invalid', 'true'));
        });

        const firstInvalid = contactForm.querySelector('[aria-invalid="true"]');
        if (firstInvalid) {
            firstInvalid.focus();
        }
    };

    contactForm.addEventListener('input', checkCustomRules);
    contactForm.addEventListener('change', checkCustomRules);
    enableLiveValidation(contactForm);

    contactForm.addEventListener('submit', async (event) => {
        event.preventDefault();

        if (isSubmitting) {
            return; // второе нажатие во время отправки игнорируем
        }

        clearFormMessages(contactForm);
        checkCustomRules();

        const firstInvalid = validateForm(contactForm);

        if (firstInvalid) {
            contactPreview.hidden = true;
            firstInvalid.focus();
            return;
        }

        isSubmitting = true;
        submitButton.disabled = true;
        status.textContent = 'Отправляем заявку…';
        contactPreview.hidden = true;

        try {
            const response = await fetch('api/applications.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(collectContact()),
            });

            const payload = await response.json().catch(() => null);

            if (response.status === 201) {
                contactForm.reset();
                status.textContent = 'Заявка отправлена. Мы свяжемся с вами.';
                contactJson.textContent = JSON.stringify(payload, null, 2);
                contactPreview.hidden = false;
            } else if (response.status === 422 && payload && payload.errors) {
                showServerErrors(payload.errors);
                status.textContent = 'Проверьте выделенные поля.';
            } else {
                status.textContent =
                    'Не удалось отправить заявку. Данные остались в форме - попробуйте ещё раз.';
            }
        } catch (error) {
            console.error('Не удалось отправить заявку:', error);
            status.textContent =
                'Сеть недоступна. Данные остались в форме - попробуйте ещё раз.';
        } finally {
            isSubmitting = false;
            submitButton.disabled = false;
        }
    });

    contactForm.addEventListener('reset', () => {
        clearFormMessages(contactForm);
        contactPreview.hidden = true;
        contactJson.textContent = '';
    });
}

initBackToTop();
initFloatingHeader();
initPortfolioAutoplay();
initReviews();