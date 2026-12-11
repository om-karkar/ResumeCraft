/* Dashboard: click a resume to see the full resume (rendered from the real PDF) */
(function () {
  pdfjsLib.GlobalWorkerOptions.workerSrc = 'js/vendor/pdf.worker.min.js';
  const $ = id => document.getElementById(id);
  let cur = null, token = 0;
  async function photo(d) {
    if (!d.resume_photo) return null;
    try {
      const blob = await (await fetch(d.resume_photo)).blob();
      return await new Promise(r => { const f = new FileReader(); f.onload = () => r(f.result); f.readAsDataURL(blob); });
    } catch (e) { return null; }
  }
  async function open(id) {
    const d = window.RC_RESUMES[id]; if (!d) return;
    cur = { id, d, photo: null };
    const my = ++token;
    $('rvTitle').textContent = d.full_name ? d.full_name + "'s Resume" : 'Resume';
    $('rvEdit').href = 'resume-edit.php?id=' + id;
    $('rvPages').innerHTML = '<div class="rv-load">Loading resume…</div>';
    $('rvModal').hidden = false; document.body.style.overflow = 'hidden';
    try {
      cur.photo = await photo(d);
      const bytes = await new Promise(res => RCResume.create(d, cur.photo).getBuffer(res));
      const pdf = await pdfjsLib.getDocument({ data: bytes }).promise;
      const frag = document.createDocumentFragment();
      const w = Math.min($('rvPages').clientWidth - 36, 794), dpr = Math.min(window.devicePixelRatio || 1, 2.5);
      for (let n = 1; n <= pdf.numPages; n++) {
        const pg = await pdf.getPage(n), s = (w / pg.getViewport({ scale: 1 }).width) * dpr, vp = pg.getViewport({ scale: s });
        const c = document.createElement('canvas'); c.width = Math.floor(vp.width); c.height = Math.floor(vp.height);
        await pg.render({ canvasContext: c.getContext('2d'), viewport: vp }).promise; frag.appendChild(c);
      }
      if (my === token) $('rvPages').replaceChildren(frag);
    } catch (e) { console.error(e); if (my === token) $('rvPages').innerHTML = '<div class="rv-load">Could not load this resume.</div>'; }
  }
  function close() { token++; $('rvModal').hidden = true; document.body.style.overflow = ''; }
  document.querySelectorAll('[data-open]').forEach(el => el.addEventListener('click', () => open(el.dataset.open)));
  $('rvClose').addEventListener('click', close);
  $('rvModal').addEventListener('click', e => { if (e.target === $('rvModal')) close(); });
  document.addEventListener('keydown', e => { if (e.key === 'Escape' && !$('rvModal').hidden) close(); });
  $('rvDl').addEventListener('click', () => { if (!cur) return; RCResume.create(cur.d, cur.photo).download(RCResume.fileName(cur.d)); setTimeout(() => rcAlert('Download started!', 'Your resume PDF is being downloaded.', 'success'), 350); });
})();
