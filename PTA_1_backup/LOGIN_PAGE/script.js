(() => {
  const roleCopy = {
    admin: { title: 'Akses penuh', description: 'Urus rekod dan operasi sistem alumni.' },
    alumni: { title: 'Profil peribadi', description: 'Kemas kini dan lihat maklumat profil anda sendiri.' },
    pensyarah: { title: 'Paparan sahaja', description: 'Semak maklumat alumni mengikut akses pensyarah.' }
  };

  const card = document.getElementById('loginCard');
  const roleSelector = document.querySelector('.role-selector');
  const roleField = document.getElementById('selectedRole');
  const description = document.getElementById('roleDescription');
  const loginForm = document.getElementById('loginForm');
  const pinGroup = document.getElementById('pinGroup');
  const pinInputs = Array.from(document.querySelectorAll('.pin-input'));
  const pinValue = document.getElementById('pinValue');
  const errorMessage = document.getElementById('formError');
  const visibilityButton = document.getElementById('togglePinVisibility');
  const signupView = document.getElementById('signupView');
  const signupToggle = document.getElementById('signupToggle');
  const signupPrompt = document.getElementById('signupPrompt');
  const loginTitle = document.getElementById('loginTitle');
  const cardKicker = document.querySelector('.card-kicker');

  function selectRole(role, updateAddress = true) {
    if (!roleCopy[role]) return;
    const index = ['admin', 'alumni', 'pensyarah'].indexOf(role);
    roleSelector.style.setProperty('--role-index', index);
    roleField.value = role;
    document.body.dataset.role = role;
    document.querySelectorAll('.role-tab').forEach(tab => {
      const active = tab.dataset.role === role;
      tab.setAttribute('aria-selected', String(active));
      tab.tabIndex = active ? 0 : -1;
    });
    description.innerHTML = `<strong>${roleCopy[role].title}</strong><span>${roleCopy[role].description}</span>`;
    if (updateAddress) {
      const url = new URL(window.location.href);
      url.searchParams.set('role', role);
      url.searchParams.delete('error');
      window.history.replaceState({}, '', url);
    }
    loginForm.classList.remove('has-error');
    errorMessage.hidden = true;
  }

  document.querySelectorAll('.role-tab').forEach(tab => {
    tab.addEventListener('click', () => selectRole(tab.dataset.role));
    tab.addEventListener('keydown', event => {
      if (!['ArrowLeft', 'ArrowRight'].includes(event.key)) return;
      event.preventDefault();
      const roles = ['admin', 'alumni', 'pensyarah'];
      const current = roles.indexOf(roleField.value);
      const offset = event.key === 'ArrowRight' ? 1 : -1;
      const nextRole = roles[(current + offset + roles.length) % roles.length];
      selectRole(nextRole);
      document.querySelector(`.role-tab[data-role="${nextRole}"]`).focus();
    });
  });

  function syncPin() {
    pinValue.value = pinInputs.map(input => input.value).join('');
  }

  pinInputs.forEach((input, index) => {
    input.addEventListener('input', () => {
      const entered = input.value.replace(/\D/g, '');
      input.value = entered.slice(0, 1);
      if (entered.length > 1) {
        entered.slice(1).split('').forEach((digit, offset) => {
          const target = pinInputs[index + offset + 1];
          if (target) target.value = digit;
        });
      }
      syncPin();
      if (entered.length > 1) pinInputs[Math.min(index + entered.length, pinInputs.length - 1)].focus();
      else if (input.value && pinInputs[index + 1]) pinInputs[index + 1].focus();
      loginForm.classList.remove('has-error');
      pinGroup.classList.remove('shake');
      errorMessage.hidden = true;
    });
    input.addEventListener('keydown', event => {
      if (event.key === 'Backspace' && input.value === '' && pinInputs[index - 1]) pinInputs[index - 1].focus();
      if (event.key === 'ArrowLeft' && pinInputs[index - 1]) pinInputs[index - 1].focus();
      if (event.key === 'ArrowRight' && pinInputs[index + 1]) pinInputs[index + 1].focus();
    });
    input.addEventListener('paste', event => {
      const digits = event.clipboardData?.getData('text').replace(/\D/g, '').slice(0, 4);
      if (!digits) return;
      event.preventDefault();
      digits.split('').forEach((digit, digitIndex) => { if (pinInputs[digitIndex]) pinInputs[digitIndex].value = digit; });
      syncPin();
      pinInputs[Math.min(digits.length, 3)].focus();
    });
  });

  visibilityButton.addEventListener('click', () => {
    const shouldShow = visibilityButton.getAttribute('aria-pressed') !== 'true';
    visibilityButton.setAttribute('aria-pressed', String(shouldShow));
    visibilityButton.setAttribute('aria-label', shouldShow ? 'Sorok PIN' : 'Paparkan PIN');
    pinInputs.forEach(input => { input.type = shouldShow ? 'text' : 'password'; });
  });

  loginForm.addEventListener('submit', event => {
    syncPin();
    const identifier = document.getElementById('identifier');
    if (!identifier.value.trim() || pinValue.value.length !== 4) {
      event.preventDefault();
      loginForm.classList.add('has-error');
      errorMessage.textContent = !identifier.value.trim() ? 'Masukkan ID pengguna atau emel anda.' : 'Masukkan semua 4 digit PIN.';
      errorMessage.hidden = false;
      if (!identifier.value.trim()) identifier.focus();
      else pinInputs.find(input => !input.value)?.focus();
    }
  });

  document.getElementById('identifier').addEventListener('input', () => {
    loginForm.classList.remove('has-error');
    errorMessage.hidden = true;
  });

  signupToggle.addEventListener('click', () => {
    const showingSignup = signupView.hidden;
    signupView.hidden = !showingSignup;
    loginForm.hidden = showingSignup;
    card.classList.toggle('is-signup', showingSignup);
    signupPrompt.textContent = showingSignup ? 'Sudah ada akaun?' : 'Belum ada akaun Alumni?';
    signupToggle.setAttribute('aria-label', showingSignup ? 'Kembali ke log masuk' : 'Daftar akaun Alumni');
    if (showingSignup) {
      loginTitle.textContent = 'Bina akaun alumni';
      cardKicker.textContent = 'PENDAFTARAN AKAUN';
      selectRole('alumni');
      document.getElementById('signup-name').focus();
    } else {
      loginTitle.textContent = 'Log masuk akaun';
      cardKicker.textContent = 'SELAMAT DATANG';
      document.getElementById('identifier').focus();
    }
  });

  const revealItems = document.querySelectorAll('.reveal');
  document.querySelectorAll('.role-tab').forEach(tab => { tab.tabIndex = tab.dataset.role === roleField.value ? 0 : -1; });
  if ('IntersectionObserver' in window) {
    const revealObserver = new IntersectionObserver(entries => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          revealObserver.unobserve(entry.target);
        }
      });
    }, { threshold: 0.16, rootMargin: '0px 0px -35px 0px' });
    revealItems.forEach(item => revealObserver.observe(item));
  } else revealItems.forEach(item => item.classList.add('is-visible'));

  requestAnimationFrame(() => {
    document.querySelectorAll('.hero-section .reveal').forEach(item => item.classList.add('is-visible'));
  });

  const parallaxItems = document.querySelectorAll('[data-parallax]');
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (!reduceMotion && window.matchMedia('(pointer:fine)').matches) {
    let frame = 0;
    document.addEventListener('pointermove', event => {
      if (frame) cancelAnimationFrame(frame);
      frame = requestAnimationFrame(() => {
        const x = (event.clientX / window.innerWidth - .5) * 2;
        const y = (event.clientY / window.innerHeight - .5) * 2;
        parallaxItems.forEach(item => {
          const strength = Number(item.dataset.parallax || 0);
          item.style.setProperty('--px', `${x * strength * 100}px`);
          item.style.setProperty('--py', `${y * strength * 100}px`);
        });
      });
    }, { passive: true });

    card.addEventListener('pointermove', event => {
      if (event.pointerType !== 'mouse') return;
      const bounds = card.getBoundingClientRect();
      const x = event.clientX - bounds.left;
      const y = event.clientY - bounds.top;
      const rotateY = ((x / bounds.width) - .5) * 2.2;
      const rotateX = ((y / bounds.height) - .5) * -2.2;
      card.style.setProperty('--spot-x', `${x}px`);
      card.style.setProperty('--spot-y', `${y}px`);
      card.style.setProperty('--tilt-x', `${rotateX}deg`);
      card.style.setProperty('--tilt-y', `${rotateY}deg`);
    });
    card.addEventListener('pointerleave', () => {
      card.style.setProperty('--tilt-x', '0deg');
      card.style.setProperty('--tilt-y', '0deg');
    });
  }
})();
