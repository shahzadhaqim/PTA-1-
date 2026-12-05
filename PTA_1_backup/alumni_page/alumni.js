document.addEventListener('DOMContentLoaded', () => {

  const alumniForm = document.querySelector('form.form-card');
  if (alumniForm) alumniForm.addEventListener('submit', event => {
    const mediaInputs = ['ojtImages', 'studyImages', 'workImages', 'ojtVideo']
      .map(id => document.getElementById(id))
      .filter(Boolean);
    const totalBytes = mediaInputs.reduce((sum, input) =>
      sum + [...(input.files || [])].reduce((fileSum, file) => fileSum + file.size, 0), 0);
    if (totalBytes > 35 * 1024 * 1024) {
      event.preventDefault();
      alert('Jumlah keseluruhan gambar dan video maksimum 35 MB bagi satu kali simpan. Kecilkan saiz fail, kemudian cuba lagi.');
    }
  });

  const profilePhotoInput = document.getElementById('profilePhotoInput');
  const profilePhotoPicker = document.querySelector('.profile-photo-picker');
  if (profilePhotoInput && profilePhotoPicker) {
    profilePhotoInput.addEventListener('change', async () => {
      const file = profilePhotoInput.files?.[0];
      if (!file) return;
      const payload = new FormData();
      payload.append('profile_image', file);
      try {
        const response = await fetch('upload_profile_image.php', { method: 'POST', body: payload });
        const result = await response.json();
        if (!response.ok || !result.success) throw new Error(result.message || 'Gambar profil gagal dimuat naik.');
        let image = profilePhotoPicker.querySelector('img');
        if (!image) {
          image = document.createElement('img');
          image.alt = 'Gambar profil';
          profilePhotoPicker.prepend(image);
        }
        image.src = result.path + '?t=' + Date.now();
        profilePhotoPicker.setAttribute('aria-label', 'Tukar gambar profil');
        const sidebarAvatar = document.querySelector('.sidebar-user .user-avatar');
        if (sidebarAvatar) sidebarAvatar.innerHTML = `<img src="${image.src}" alt="Gambar profil">`;
      } catch (error) {
        alert(error.message || 'Gambar profil gagal dimuat naik.');
      } finally {
        profilePhotoInput.value = '';
      }
    });
  }

  // 1. TUKAR PAPARAN BORANG PEKERJAAN (TOGGLE UI)
  const employmentInputs = document.querySelectorAll('input[name="employment"]');
  const jobSection = document.getElementById('jobSection');
  const workingCard = document.getElementById('workingCard');
  const notWorkingCard = document.getElementById('notWorkingCard');
  const studyingCard = document.getElementById('studyingCard');
  const studySection = document.getElementById('studySection');
  const studyProgram = document.getElementById('studyProgram');
  const institution = document.getElementById('institution');
  const syncStudyFields = () => {
    const studying = document.querySelector('input[name="employment"]:checked')?.value === 'studying';
    if (studyProgram) studyProgram.required = studying;
    if (institution) institution.required = studying;
  };
  syncStudyFields();

  employmentInputs.forEach(input => {
    input.addEventListener('change', function() {
      const working = this.value === 'working';
      const studying = this.value === 'studying';
      if (jobSection) jobSection.style.display = working ? 'block' : 'none';
      if (studySection) studySection.style.display = studying ? 'block' : 'none';
      workingCard?.classList.toggle('active', working);
      notWorkingCard?.classList.toggle('active', !working && !studying);
      studyingCard?.classList.toggle('active', studying);
      syncStudyFields();
    });
  });

  // 2. SMOOTH SCROLL KE BORANG
  const btnEdit = document.getElementById('btn-edit');
  const formWrapper = document.getElementById('formWrapper');
  
  if (btnEdit && formWrapper) {
    btnEdit.addEventListener('click', () => {
      formWrapper.scrollIntoView({ behavior: 'smooth' });
    });
  }

  // 3. SIDEBAR MENU — mobile toggle, active state dan anchor navigation
  const mobileMenu = document.getElementById('mobileMenu');
  const sidebarOverlay = document.getElementById('sidebarOverlay');
  const sidebarLinks = document.querySelectorAll('.nav-menu .menu-item a');

  const closeSidebar = () => {
    document.body.classList.remove('sidebar-open');
    if (mobileMenu) mobileMenu.setAttribute('aria-expanded', 'false');
  };

  if (mobileMenu) {
    mobileMenu.addEventListener('click', () => {
      const isOpen = document.body.classList.toggle('sidebar-open');
      mobileMenu.setAttribute('aria-expanded', String(isOpen));
    });
  }

  if (sidebarOverlay) sidebarOverlay.addEventListener('click', closeSidebar);

  sidebarLinks.forEach(link => {
    link.addEventListener('click', () => {
      sidebarLinks.forEach(item => item.closest('.menu-item')?.classList.remove('active'));
      link.closest('.menu-item')?.classList.add('active');
      closeSidebar();
    });
  });

  document.addEventListener('keydown', event => {
    if (event.key === 'Escape') closeSidebar();
  });

  // Gambar OJT dan pengajian menerima sehingga lima fail setiap bahagian.
  [
    { inputId: 'ojtImages', previewId: 'ojtImagesPreview', label: 'OJT' },
    { inputId: 'workImages', previewId: 'workImagesPreview', label: 'kerja' },
    { inputId: 'studyImages', previewId: 'studyImagesPreview', label: 'pengajian' }
  ].forEach(config => {
    const input = document.getElementById(config.inputId);
    const container = document.getElementById(config.previewId);
    let previewUrls = [];
    if (!input || !container) return;

    input.addEventListener('change', () => {
      container.replaceChildren();
      previewUrls.forEach(url => URL.revokeObjectURL(url));
      previewUrls = [];
      const files = [...(input.files || [])];
      if (!files.length) return;
      if (files.length > 5) {
        container.innerHTML = '<p class="upload-error">Maksimum 5 gambar bagi setiap bahagian.</p>';
        input.value = '';
        return;
      }
      const invalidFile = files.find(file => file.size > 25 * 1024 * 1024 || !['image/jpeg', 'image/png', 'image/webp'].includes(file.type));
      if (invalidFile) {
        container.innerHTML = `<p class="upload-error">${invalidFile.size > 25 * 1024 * 1024 ? 'Saiz gambar melebihi 25 MB.' : 'Format gambar tidak disokong. Gunakan JPG, PNG atau WEBP.'}</p>`;
        input.value = '';
        return;
      }
      const message = document.createElement('p');
      message.className = 'upload-selected';
      message.textContent = `${files.length} gambar ${config.label} dipilih (maksimum 5).`;
      container.appendChild(message);
      files.forEach(file => {
        const url = URL.createObjectURL(file);
        previewUrls.push(url);
        const preview = document.createElement('img');
        preview.src = url;
        preview.alt = `Pratonton gambar ${config.label}`;
        preview.className = 'ojt-local-preview';
        container.appendChild(preview);
      });
    });
  });

  // Pratonton video OJT.
  const videoInput = document.getElementById('ojtVideo');
  const videoPreview = document.getElementById('ojtVideoPreview');
  let videoPreviewUrl = '';
  if (videoInput && videoPreview) videoInput.addEventListener('change', () => {
    videoPreview.replaceChildren();
    if (videoPreviewUrl) URL.revokeObjectURL(videoPreviewUrl);
    const video = videoInput.files?.[0];
    if (!video) return;
    if (video.size > 25 * 1024 * 1024 || !['video/mp4', 'video/webm', 'video/quicktime'].includes(video.type)) {
      videoPreview.innerHTML = '<p class="upload-error">Video mestilah MP4, WEBM atau MOV dan maksimum 25 MB.</p>';
      videoInput.value = '';
      return;
    }
    videoPreviewUrl = URL.createObjectURL(video);
    const player = document.createElement('video');
    player.src = videoPreviewUrl;
    player.controls = true;
    player.className = 'ojt-local-preview';
    videoPreview.appendChild(player);
  });

  // 4. TOAST NOTIFICATION HILANG AUTOMATIK
  const toast = document.getElementById('toast');
  if (toast && toast.classList.contains('show')) {
    setTimeout(() => {
      toast.classList.remove('show');
    }, 3500);
  }

});
