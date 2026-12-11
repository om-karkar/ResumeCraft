/* ResumeCraft – step wizard, live PDF preview and PDF download */
(function () {
  const $ = id => document.getElementById(id);
  const BOOT = window.RC_BOOT;
  const TOTAL = 8;
  const state = {
    id: BOOT.id,
    step: BOOT.step || 1,
    reached: BOOT.id ? TOTAL : 1,
    data: Object.assign({ education: [], experience: [], skills: [], projects: [], summary: '', awards: '' }, BOOT.data),
    photoFile: null,
    removePhoto: false,
    photoDataUrl: null,      // data-url used inside the PDF
    saving: false
  };
  ['education', 'experience', 'skills', 'projects'].forEach(k => { if (!Array.isArray(state.data[k])) state.data[k] = []; });
  if (!state.data.skills.length) state.data.skills = [{ label: 'Languages', items: '' }, { label: 'Technologies & Tools', items: '' }];
  if (!state.data.education.length) state.data.education = [{}];
  if (!state.data.experience.length) state.data.experience = [{}];
  if (!state.data.projects.length) state.data.projects = [{}];

  /* ---------- entry templates ---------- */
  const TPL = {
    education: {
      title: 'Education', fields: [
        ['institution', 'Institution / University *', 'input', 'full', 'e.g. BITS Hyderabad'],
        ['degree', 'Degree / Course *', 'input', 'full', 'e.g. B.E. in Computer Science and Engineering'],
        ['start', 'Start date', 'input', '', 'Aug 2013'],
        ['end', 'End date', 'input', '', 'Jun 2017'],
        ['grade', 'CGPA / Percentage', 'input', 'full', 'CGPA: 7.96/10'],
        ['coursework', 'Relevant coursework (optional)', 'textarea', 'full', 'Data Structures, Databases, Operating Systems…']
      ]
    },
    experience: {
      title: 'Experience', fields: [
        ['company', 'Company *', 'input', '', 'e.g. Adobe'],
        ['location', 'Location', 'input', '', 'e.g. Bangalore'],
        ['role', 'Job title *', 'input', 'full', 'e.g. Computer Scientist'],
        ['start', 'Start date', 'input', '', 'Mar 2021'],
        ['end', 'End date', 'input', '', 'Present'],
        ['points', 'Achievements – one per line', 'textarea', 'full', 'Led the migration of … reducing costs by 40%\nBuilt a service that …', 6],
        ['tech', 'Technologies used (optional)', 'input', 'full', 'Java, Python, AWS, Docker']
      ]
    },
    skills: {
      title: 'Skill group', fields: [
        ['label', 'Group name *', 'input', 'full', 'e.g. Languages'],
        ['items', 'Skills (comma separated) *', 'textarea', 'full', 'C/C++, Java, Python, JavaScript, SQL', 3]
      ]
    },
    projects: {
      title: 'Project', fields: [
        ['title', 'Project name *', 'input', '', 'e.g. Word Lookup Dictionary'],
        ['year', 'Year', 'input', '', '2024'],
        ['description', 'Description', 'textarea', 'full', 'What you built and how…', 4],
        ['tech', 'Technologies used (optional)', 'input', 'full', 'Python, BeautifulSoup']
      ]
    }
  };

  const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  function renderList(key) {
    const t = TPL[key], box = $('list-' + key);
    box.innerHTML = state.data[key].map((row, i) => {
      const fields = t.fields.map(f => {
        const [k, label, type, cls, ph, rows] = f;
        const v = esc(row[k] || '');
        const control = type === 'textarea'
          ? '<textarea data-list="' + key + '" data-i="' + i + '" data-k="' + k + '" rows="' + (rows || 3) + '" placeholder="' + esc(ph) + '">' + v + '</textarea>'
          : '<input data-list="' + key + '" data-i="' + i + '" data-k="' + k + '" placeholder="' + esc(ph) + '" value="' + v + '">';
        return '<label class="field ' + cls + '"><span>' + esc(label) + '</span>' + control + '</label>';
      }).join('');
      const del = state.data[key].length > 1 || key === 'skills' ? '<button type="button" class="remove-btn" data-remove="' + key + '" data-i="' + i + '" aria-label="Remove">✕</button>' : '';
      return '<div class="entry-card pop-in"><div class="entry-head"><b>' + esc(t.title) + ' ' + (i + 1) + '</b>' + del + '</div><div class="form-grid">' + fields + '</div></div>';
    }).join('');
  }

  /* ---------- simple fields ---------- */
  const simple = ['full_name', 'phone', 'contact_email', 'linkedin', 'github', 'summary', 'awards'];
  simple.forEach(id => {
    $(id).value = state.data[id] || '';
    $(id).addEventListener('input', () => { state.data[id] = $(id).value; if (id === 'summary') $('sumCount').textContent = $(id).value.length + ' / 1200'; schedulePreview(); });
  });
  $('sumCount').textContent = ($('summary').value.length) + ' / 1200';
  ['education', 'experience', 'skills', 'projects'].forEach(renderList);

  document.addEventListener('input', e => {
    const el = e.target;
    if (el.dataset && el.dataset.list) {
      state.data[el.dataset.list][+el.dataset.i][el.dataset.k] = el.value;
      schedulePreview();
    }
  });
  document.addEventListener('click', e => {
    const add = e.target.closest('[data-add]');
    if (add) { const k = add.dataset.add; state.data[k].push(k === 'skills' ? { label: '', items: '' } : {}); renderList(k); const cards = $('list-' + k).querySelectorAll('.entry-card'); cards[cards.length - 1].scrollIntoView({ behavior: 'smooth', block: 'center' }); return; }
    const rm = e.target.closest('[data-remove]');
    if (rm) {
      const k = rm.dataset.remove, i = +rm.dataset.i;
      rcConfirm('Remove this entry?', 'The details in this block will be deleted.', 'Yes, remove', { icon: 'warning', confirmButtonColor: '#d4485b' }).then(ok => {
        if (!ok) return;
        state.data[k].splice(i, 1);
        if (!state.data[k].length && k !== 'skills') state.data[k].push({});
        renderList(k); schedulePreview();
      });
    }
  });

  /* ---------- photo ---------- */
  function showRemove() {
    const has = !!(state.photoFile || (state.data.resume_photo && !state.removePhoto));
    $('removePhoto').hidden = !has;
    const img = $('photoImg'), src = state.photoDataUrl || (!state.removePhoto && state.data.resume_photo) || '';
    if (has && src) { img.src = src; img.hidden = false; $('photoThumb').classList.add('has'); } else { img.hidden = true; img.removeAttribute('src'); $('photoThumb').classList.remove('has'); }
    $('photoName').textContent = state.photoFile ? state.photoFile.name : (has ? 'Saved photo' : 'No photo selected');
    $('uploadBtn').textContent = has ? '⟳ Change photo' : '⬆ Choose photo';
  }
  showRemove();
  $('resume_photo').addEventListener('change', e => {
    const f = e.target.files[0]; if (!f) return;
    if (f.size > 3 * 1024 * 1024) { rcAlert('Photo too large', 'Please choose an image smaller than 3 MB.', 'warning'); e.target.value = ''; return; }
    if (!/^image\/(jpeg|png|webp)$/.test(f.type)) { rcAlert('Wrong file type', 'Please choose a JPG, PNG or WEBP image.', 'warning'); e.target.value = ''; return; }
    const r = new FileReader();
    r.onload = ev => { state.photoFile = f; state.removePhoto = false; state.photoDataUrl = ev.target.result; showRemove(); schedulePreview(); };
    r.readAsDataURL(f);
  });
  $('removePhoto').addEventListener('click', () => {
    state.photoFile = null; state.photoDataUrl = null; state.removePhoto = true; $('resume_photo').value = ''; showRemove(); schedulePreview();
  });

  async function photoForPdf() {
    if (state.photoDataUrl) return state.photoDataUrl;
    if (state.removePhoto || !state.data.resume_photo) return null;
    try {
      const blob = await (await fetch(state.data.resume_photo, { cache: 'no-store' })).blob();
      state.photoDataUrl = await new Promise(res => { const r = new FileReader(); r.onload = () => res(r.result); r.readAsDataURL(blob); });
      return state.photoDataUrl;
    } catch (e) { return null; }
  }

  /* ---------- PDF preview (pdf.js renders the real PDF) ---------- */
  pdfjsLib.GlobalWorkerOptions.workerSrc = 'js/vendor/pdf.worker.min.js';
  let pvTimer = null, pvToken = 0;
  function schedulePreview() { clearTimeout(pvTimer); pvTimer = setTimeout(renderPreview, 350); }

  function pdfBytes() {
    return photoForPdf().then(photo => new Promise(res => RCResume.create(state.data, photo).getBuffer(b => res(b))));
  }

  async function renderPreview() {
    const my = ++pvToken;
    try {
      const bytes = await pdfBytes();
      const pdf = await pdfjsLib.getDocument({ data: bytes }).promise;
      const box = $('pvPages');
      const width = Math.max(box.clientWidth, 260);
      const dpr = Math.min(window.devicePixelRatio || 1, 2.5);
      const frag = document.createDocumentFragment();
      for (let n = 1; n <= pdf.numPages; n++) {
        const page = await pdf.getPage(n);
        const base = page.getViewport({ scale: 1 });
        const scale = (width / base.width) * dpr;
        const vp = page.getViewport({ scale });
        const c = document.createElement('canvas');
        c.width = Math.floor(vp.width); c.height = Math.floor(vp.height);
        c.style.width = '100%'; c.className = 'pv-canvas';
        await page.render({ canvasContext: c.getContext('2d'), viewport: vp }).promise;
        frag.appendChild(c);
        if (my !== pvToken) return;
      }
      if (my !== pvToken) return;
      box.replaceChildren(frag);
      $('pageTag').textContent = 'A4 · ' + pdf.numPages + (pdf.numPages > 1 ? ' pages' : ' page');
    } catch (err) {
      console.error(err);
      if (my === pvToken) $('pvPages').innerHTML = '<div class="pv-loading">Preview could not be generated.</div>';
    }
  }

  /* ---------- steps ---------- */
  function goto(n) {
    n = Math.max(1, Math.min(TOTAL, n));
    state.step = n;
    state.reached = Math.max(state.reached, n);
    document.querySelectorAll('.panel').forEach(p => { p.hidden = +p.dataset.panel !== n; if (+p.dataset.panel === n) { p.classList.remove('slide'); void p.offsetWidth; p.classList.add('slide'); } });
    document.querySelectorAll('#stepsTrack .step').forEach(s => {
      const k = +s.dataset.step;
      s.classList.toggle('active', k === n);
      s.classList.toggle('done', k < n);
      s.disabled = k > state.reached;
      s.querySelector('.step-number').textContent = (k < n) ? '✓' : k;
    });
    $('progLabel').textContent = 'Step ' + n + ' of ' + TOTAL;
    $('progPct').textContent = Math.round(((n - 1) / (TOTAL - 1)) * 100) + '% complete';
    $('progBar').style.width = (n / TOTAL * 100) + '%';
    $('backBtn').style.visibility = n === 1 ? 'hidden' : 'visible';
    $('navActions').style.display = n === TOTAL ? 'none' : '';
    $('nextBtn').textContent = n === TOTAL - 1 ? 'Save & Finish →' : 'Save & Continue →';
    const u = new URL(location.href); if (state.id) u.searchParams.set('id', state.id); u.searchParams.set('step', n); history.replaceState(null, '', u);
    window.scrollTo({ top: document.querySelector('.steps-card').offsetTop - 110, behavior: 'smooth' });
  }

  function isEmpty(o) { return !Object.values(o).some(v => String(v || '').trim() !== ''); }
  function validate(n) {
    const d = state.data;
    const bad = (title, text) => { rcAlert(title, text, 'warning'); return false; };
    if (n === 1) {
      if (!d.full_name.trim()) return bad('Name required', 'Please enter your full name.');
      if (!d.phone.trim()) return bad('Phone required', 'Please enter your phone number.');
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test((d.contact_email || '').trim())) return bad('Invalid email', 'Please enter a valid email address.');
    }
    const need = { 3: ['education', { institution: 'institution', degree: 'degree / course' }], 4: ['experience', { company: 'company', role: 'job title' }],
                   5: ['skills', { label: 'group name', items: 'skills' }], 6: ['projects', { title: 'project name' }] }[n];
    if (need) {
      const [key, req] = need;
      for (const row of d[key]) {
        if (isEmpty(row)) continue;
        for (const f in req) if (!String(row[f] || '').trim()) return bad('Details missing', 'Please fill in the ' + req[f] + ' for each ' + TPL[key].title.toLowerCase() + ' you add, or remove the empty block.');
      }
    }
    return true;
  }
  function compact() {
    ['education', 'experience', 'skills', 'projects'].forEach(k => { state.data[k] = state.data[k].filter(r => !isEmpty(r)); });
  }

  async function save() {
    compact();
    const fd = new FormData();
    fd.append('id', state.id);
    fd.append('payload', JSON.stringify(state.data));
    if (state.photoFile) fd.append('resume_photo', state.photoFile);
    if (state.removePhoto) fd.append('remove_photo', '1');
    let res;
    try { res = await fetch('actions/resume-save.action.php', { method: 'POST', body: fd, credentials: 'same-origin' }); }
    catch (e) { await rcAlert('Connection problem', 'Could not reach the server. Please try again.', 'error'); return false; }
    let j = null; try { j = await res.json(); } catch (e) { }
    if (!j || !j.ok) {
      if (j && j.login) { await rcAlert('Session expired', j.message, 'warning'); location.href = 'login.php'; return false; }
      await rcAlert('Could not save', (j && j.message) || 'Something went wrong. Please try again.', 'error');
      if (j && j.step) goto(j.step);
      return false;
    }
    state.id = j.id; state.data.resume_photo = j.photo || ''; state.photoFile = null; state.removePhoto = false;
    $('resume_photo').value = ''; showRemove();
    ['education', 'experience', 'projects'].forEach(k => { if (!state.data[k].length) state.data[k] = [{}]; renderList(k); });
    renderList('skills');
    return true;
  }

  $('nextBtn').addEventListener('click', async () => {
    if (state.step >= TOTAL || state.saving || !validate(state.step)) return;
    state.saving = true; $('nextBtn').disabled = true;
    const ok = await save();
    state.saving = false; $('nextBtn').disabled = false;
    if (!ok) return;
    await rcToast(state.step === TOTAL - 1 ? 'Resume saved!' : 'Step ' + state.step + ' saved!', 'success');
    goto(state.step + 1);
    schedulePreview();
  });
  $('backBtn').addEventListener('click', () => goto(Math.max(1, state.step - 1)));
  document.querySelectorAll('#stepsTrack .step').forEach(s => s.addEventListener('click', () => { if (!s.disabled) goto(+s.dataset.step); }));

  /* ---------- download ---------- */
  $('downloadBtn').addEventListener('click', async () => {
    const btn = $('downloadBtn'); btn.disabled = true;
    try {
      const photo = await photoForPdf();
      RCResume.create(state.data, photo).download(RCResume.fileName(state.data));
      setTimeout(() => rcAlert('Download started!', 'Your resume PDF is being downloaded.', 'success'), 350);
    } catch (e) { rcAlert('Download failed', 'Could not create the PDF. Please try again.', 'error'); }
    btn.disabled = false;
  });

  goto(state.step);
  renderPreview();
  window.addEventListener('resize', () => schedulePreview());
})();
