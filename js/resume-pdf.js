/* Builds the resume PDF (pdfmake). Layout follows the reference resume: A4, centred header,
   ruled section headings, justified bullets. Colours: black text + blue accents.
   Nothing but the user's own details is ever written into the PDF. */
(function () {
  const BLUE = '#1a4fb8';
  const BLACK = '#111111';
  const FS = 10;           // body size (pt)
  const M = 30;             // side margin (pt)

  const SVG = {
    mail: '<svg viewBox="0 0 16 16" xmlns="http://www.w3.org/2000/svg"><path fill="' + BLUE + '" d="M1 3h14v1.3L8 9.2 1 4.3z M1 6.2l7 4.9 7-4.9V13H1z"/></svg>',
    phone: '<svg viewBox="0 0 16 16" xmlns="http://www.w3.org/2000/svg"><path fill="' + BLUE + '" d="M5 1h6c.6 0 1 .4 1 1v12c0 .6-.4 1-1 1H5c-.6 0-1-.4-1-1V2c0-.6.4-1 1-1zm.3 2v8.4h5.4V3zm2.7 9.2a.7.7 0 100 1.4.7.7 0 000-1.4z"/></svg>',
    github: '<svg viewBox="0 0 16 16" xmlns="http://www.w3.org/2000/svg"><path fill="' + BLUE + '" d="M8 0C3.58 0 0 3.58 0 8c0 3.54 2.29 6.53 5.47 7.59.4.07.55-.17.55-.38 0-.19-.01-.82-.01-1.49-2.01.37-2.53-.49-2.69-.94-.09-.23-.48-.94-.82-1.13-.28-.15-.68-.52-.01-.53.63-.01 1.08.58 1.23.82.72 1.21 1.87.87 2.33.66.07-.52.28-.87.51-1.07-1.78-.2-3.64-.89-3.64-3.95 0-.87.31-1.59.82-2.15-.08-.2-.36-1.02.08-2.12 0 0 .67-.21 2.2.82.64-.18 1.32-.27 2-.27.68 0 1.36.09 2 .27 1.53-1.04 2.2-.82 2.2-.82.44 1.1.16 1.92.08 2.12.51.56.82 1.27.82 2.15 0 3.07-1.87 3.75-3.65 3.95.29.25.54.73.54 1.48 0 1.07-.01 1.93-.01 2.2 0 .21.15.46.55.38A8.013 8.013 0 0016 8c0-4.42-3.58-8-8-8z"/></svg>',
    linkedin: '<svg viewBox="0 0 16 16" xmlns="http://www.w3.org/2000/svg"><rect width="16" height="16" rx="2.5" fill="' + BLUE + '"/><rect x="2.6" y="6" width="2.2" height="7" fill="#fff"/><circle cx="3.7" cy="3.9" r="1.3" fill="#fff"/><path fill="#fff" d="M6.6 6h2.1v1c.4-.7 1.1-1.2 2.1-1.2 2 0 2.6 1.3 2.6 3.1V13h-2.2V9.4c0-.9-.2-1.6-1.1-1.6-.9 0-1.3.7-1.3 1.6V13H6.6z"/></svg>'
  };

  const clean = v => (v == null ? '' : String(v)).trim();
  const lines = v => clean(v).split(/\r?\n/).map(s => s.trim()).filter(Boolean);
  const shortUrl = u => clean(u).replace(/^https?:\/\//i, '').replace(/^www\./i, '').replace(/\/+$/, '');

  const bullet = (content) => ({
    margin: [14, 0, 0, 2.4],
    columnGap: 4,
    columns: [
      { width: 7, text: '•', fontSize: FS, alignment: 'center' },
      { width: '*', text: content, alignment: 'justify' }
    ]
  });

  const sideBySide = (left, right) => ({
    columns: [
      { width: '*', text: left },
      { width: 'auto', text: right }
    ]
  });

  function heading(title, first) {
    return [
      { text: title, fontSize: 14, margin: [0, first ? 0 : 12, 0, 0], lineHeight: 1.0 },
      { canvas: [{ type: 'line', x1: 0, y1: 0, x2: 595.28 - M * 2, y2: 0, lineWidth: 0.7, lineColor: BLACK }], margin: [0, 1.5, 0, 3.5] }
    ];
  }

  /* groups: array of {head:[nodes], rest:[nodes]}. The heading stays with the first group's head. */
  function section(title, groups, isFirst) {
    const out = [];
    groups.forEach((g, i) => {
      const head = (i === 0 ? heading(title, isFirst) : []).concat(g.head);
      out.push({ stack: head, unbreakable: true });
      g.rest.forEach(n => out.push(n));
    });
    return out;
  }

  function buildContent(d, photoUrl) {
    const content = [];
    const name = clean(d.full_name) || 'Your Name';

    /* ---------- header ---------- */
    const row1 = [], row2 = [];
    const addItem = (arr, icon, text, link) => {
      if (!text) return;
      if (arr.length) arr.push({ width: 'auto', text: '|', fontSize: FS, color: '#555555', margin: [5, 0, 5, 0] });
      arr.push({ width: 11, svg: SVG[icon], margin: [0, 0.4, 3, 0], fit: [9, 9] });
      arr.push({ width: 'auto', text: text, fontSize: FS, color: BLUE, link: link, decoration: 'underline', decorationColor: BLUE });
    };
    const email = clean(d.contact_email), phone = clean(d.phone);
    addItem(row1, 'mail', email, email ? 'mailto:' + email : null);
    addItem(row1, 'phone', phone, null);
    addItem(row2, 'github', shortUrl(d.github), clean(d.github));
    addItem(row2, 'linkedin', shortUrl(d.linkedin), clean(d.linkedin));

    const centre = (items) => ({
      margin: [0, 0, 0, 1.5],
      columns: [{ width: '*', text: '' }].concat(items, [{ width: '*', text: '' }])
    });
    const headerStack = [
      { text: name, fontSize: 24, alignment: 'center', color: BLUE, margin: [0, 0, 0, 5], lineHeight: 1.0 }
    ];
    if (row1.length) headerStack.push(centre(row1));
    if (row2.length) headerStack.push(centre(row2));

    if (photoUrl) {
      content.push({
        columns: [
          { width: 62, text: '' },
          { width: '*', stack: headerStack },
          { width: 62, image: photoUrl, fit: [62, 78], alignment: 'right' }
        ],
        margin: [0, 0, 0, 2]
      });
    } else {
      content.push({ stack: headerStack, margin: [0, 0, 0, 2] });
    }

    let first = true;
    const add = (nodes) => { if (nodes.length) { nodes.forEach(n => content.push(n)); first = false; } };

    /* ---------- summary ---------- */
    const summary = clean(d.summary);
    if (summary) {
      add(section('Summary', [{
        head: [{ text: summary.replace(/\s*\n\s*/g, ' '), alignment: 'justify', fontSize: FS }],
        rest: []
      }], first));
    }

    /* ---------- skills ---------- */
    const skills = (d.skills || []).filter(s => clean(s.label) && clean(s.items));
    if (skills.length) {
      const groups = skills.map((s, i) => ({
        head: [{
          margin: [0, 0, 0, 3],
          alignment: 'justify',
          text: [{ text: clean(s.label) + ': ', bold: true }, { text: clean(s.items) }]
        }],
        rest: []
      }));
      add(section('Skills', groups, first));
    }

    /* ---------- work experience ---------- */
    const exp = (d.experience || []).filter(e => clean(e.company) || clean(e.role));
    if (exp.length) {
      const groups = exp.map((e, i) => {
        const pts = lines(e.points);
        const tech = clean(e.tech);
        const items = pts.map(bullet);
        if (tech) items.push(bullet(tech));
        const company = clean(e.company) + (clean(e.location) ? ', ' + clean(e.location) : '');
        const dates = [clean(e.start), clean(e.end)].filter(Boolean).join(' - ');
        const head = [{
          margin: [0, i ? 5 : 0, 0, 0],
          columns: [
            { width: '*', text: company, bold: true },
            { width: 'auto', text: dates, color: BLUE }
          ]
        }];
        if (clean(e.role)) head.push({ text: clean(e.role), bold: true, italics: true, color: BLUE, margin: [0, 2, 0, 2.6] });
        if (items.length) head.push(items.shift());
        return { head: head, rest: items };
      });
      add(section('Work Experience', groups, first));
    }

    /* ---------- education ---------- */
    const edu = (d.education || []).filter(e => clean(e.institution) || clean(e.degree));
    if (edu.length) {
      const groups = edu.map((e, i) => {
        const dates = [clean(e.start), clean(e.end)].filter(Boolean).join(' - ');
        const head = [{
          margin: [0, i ? 5 : 0, 0, 0],
          columns: [
            { width: '*', text: clean(e.institution), bold: true },
            { width: 'auto', text: dates, color: BLUE }
          ]
        }];
        if (clean(e.degree) || clean(e.grade)) {
          head.push({
            margin: [0, 0.6, 0, 1.4],
            columns: [
              { width: '*', text: clean(e.degree), color: BLUE },
              { width: 'auto', text: clean(e.grade), color: BLUE, bold: true, italics: true }
            ]
          });
        }
        const rest = [];
        const cw = clean(e.coursework);
        if (cw) rest.push({ text: 'Relevant Coursework: ' + cw, alignment: 'justify', margin: [0, 0, 0, 1] });
        return { head: head, rest: rest };
      });
      add(section('Education', groups, first));
    }

    /* ---------- projects ---------- */
    const projects = (d.projects || []).filter(p => clean(p.title));
    if (projects.length) {
      const groups = projects.map(p => {
        const label = clean(p.title) + (clean(p.year) ? ' (' + clean(p.year) + ')' : '') + ':';
        const runs = [{ text: label + ' ', bold: true }];
        const desc = clean(p.description).replace(/\s*\n\s*/g, ' ');
        if (desc) runs.push({ text: desc + ' ' });
        if (clean(p.tech)) runs.push({ text: clean(p.tech) });
        return { head: [bullet(runs)], rest: [] };
      });
      add(section('Project Work', groups, first));
    }

    /* ---------- awards & certificates ---------- */
    const awards = lines(d.awards);
    if (awards.length) {
      const groups = awards.map(a => {
        const m = a.match(/^([^:]{2,70}):\s+(.+)$/);
        const runs = m ? [{ text: m[1] + ': ', bold: true }, { text: m[2] }] : [{ text: a }];
        return { head: [bullet(runs)], rest: [] };
      });
      add(section('Awards and Certificates', groups, first));
    }
    return content;
  }

  window.RCResume = {
    docDefinition(d, photoUrl) {
      return {
        info: { title: (clean(d.full_name) || 'Resume') + ' - Resume' },
        pageSize: 'A4',
        pageMargins: [M, 30, M, 30],
        defaultStyle: { font: 'LiberationSans', fontSize: FS, color: BLACK, lineHeight: 1.07 },
        content: buildContent(d, photoUrl)
      };
    },
    create(d, photoUrl) { return window.pdfMake.createPdf(this.docDefinition(d, photoUrl)); },
    fileName(d) {
      const base = clean(d.full_name).replace(/[^\p{L}\p{N} _-]+/gu, '').replace(/\s+/g, '_') || 'Resume';
      return base + '_Resume.pdf';
    }
  };
})();
