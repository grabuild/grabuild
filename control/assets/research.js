(function () {
  'use strict';

  const csrf = document.getElementById('researchForm').dataset.csrf || '';
  const endpoint = 'research-scan.php';
  const form = document.getElementById('researchForm');
  const input = document.getElementById('researchUrl');
  const startButton = document.getElementById('researchStart');
  const clearButton = document.getElementById('researchClear');
  const message = document.getElementById('researchMessage');
  const progress = document.getElementById('researchProgress');
  const progressText = document.getElementById('researchProgressText');
  const progressDetail = document.getElementById('researchProgressDetail');
  const progressBar = document.getElementById('researchProgressBar');
  const results = document.getElementById('researchResults');

  if (!form || !input || !startButton || !message || !progress || !results) {
    console.error('Website Research: required page elements are missing.');
    return;
  }

  function escapeHtml(value) {
    return String(value == null ? '' : value).replace(/[&<>"']/g, function (char) {
      return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[char];
    });
  }

  function showError(text) {
    message.textContent = text;
    message.className = 'research-message error';
  }

  function setProgress(done, queued, complete) {
    progress.style.display = 'block';
    progressText.textContent = complete ? 'Research completed' : 'Scanning website pages…';
    progressDetail.textContent = done + ' pages checked · ' + queued + ' pages waiting · maximum 50';
    progressBar.style.width = complete ? '100%' : Math.min(94, 8 + done * 1.7) + '%';
  }

  async function request(action, values) {
    const body = new URLSearchParams();
    body.set('action', action);
    body.set('csrf', csrf);
    Object.keys(values || {}).forEach(function (key) { body.set(key, values[key]); });

    const response = await fetch(endpoint, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
        'X-Requested-With': 'XMLHttpRequest'
      },
      body: body.toString()
    });

    const raw = await response.text();
    let data;
    try { data = JSON.parse(raw); }
    catch (error) {
      throw new Error('The scan endpoint returned an invalid response. Check the PHP error log.');
    }
    if (!response.ok || !data || data.ok !== true) {
      throw new Error(data && data.error ? data.error : 'The scan request failed (HTTP ' + response.status + ').');
    }
    return data;
  }

  function makeCard(title, rows) {
    return '<section class="research-result-card"><h3>' + escapeHtml(title) + '</h3>' +
      rows.map(function (row) {
        return '<p><b>' + escapeHtml(row[0]) + ':</b> ' + escapeHtml(row[1] || 'Not found') + '</p>';
      }).join('') + '</section>';
  }

  function renderReport(report) {
    const pages = Array.isArray(report.pages) ? report.pages : [];
    const home = pages.find(function (page) {
      try { return new URL(page.url).pathname === '/'; } catch (error) { return false; }
    }) || pages[0] || {};
    const contacts = report.contacts || {};
    const emails = contacts.emails || [];
    const phones = contacts.phones || [];
    const whatsapp = contacts.whatsapp || [];
    const social = contacts.social || [];
    const images = pages.reduce(function (all, page) { return all.concat(page.images || []); }, []);
    const missingAlt = images.filter(function (image) { return !String(image.alt || '').trim(); }).length;
    const issues = [];
    if (!home.title) issues.push('Homepage title is missing');
    if (!home.description) issues.push('Meta description is missing');
    if (!home.canonical) issues.push('Canonical URL is missing');
    if (!home.h1 || !home.h1.length) issues.push('Homepage H1 is missing');
    if (missingAlt) issues.push(missingAlt + ' images have no ALT text');
    if (!issues.length) issues.push('No major basic on-page issue detected');
    const keyword = (home.h1 && home.h1[0]) || home.title || 'Not enough evidence';
    const cms = home.cms && home.cms.label ? home.cms.label : 'Unknown / Not enough evidence';
    const businessName = (home.meta && (home.meta['og:site_name'] || home.meta['application-name'])) || new URL(report.url).hostname;
    const rows = [
      ['Business Name','Website','Email','Phone','Main Keyword','SEO Problem','CMS'],
      [businessName,report.url,emails.join('; '),phones.join('; '),keyword,issues.join('; '),cms]
    ];
    const pageRows = pages.map(function (page) {
      return '<tr><td>' + escapeHtml(page.url) + '</td><td>' + escapeHtml(page.status) +
        '</td><td>' + escapeHtml(page.title || 'Not found') + '</td><td>' +
        escapeHtml(page.load_ms || 0) + ' ms</td></tr>';
    }).join('');

    const scoreChecks = [
      !!home.title && home.title.length >= 30 && home.title.length <= 60,
      !!home.description && home.description.length >= 120 && home.description.length <= 160,
      !!home.h1 && home.h1.length === 1,
      !!home.canonical,
      images.length === 0 || missingAlt === 0
    ];
    const score = Math.round(scoreChecks.filter(Boolean).length / scoreChecks.length * 100);

    results.innerHTML =
      '<div class="research-result-head"><div><p class="eyebrow">COMPLETED WEBSITE REPORT</p><h2>' +
      escapeHtml(report.url) + '</h2><p class="muted">' + escapeHtml(report.created_at || '') +
      ' · ' + pages.length + ' pages checked</p></div><span class="research-pill">Scan complete</span></div>' +
      '<div class="research-save-row"><button type="button" class="research-save-button" id="researchSaveLead" data-report-id="' +
      escapeHtml(report.id) + '">＋ Add to Lead Database</button><span class="research-save-status" id="researchSaveStatus">Save this website as a prospect.</span></div>' +
      '<div class="research-copy-excel-row" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin:12px 0">' +
      '<button type="button" class="copy-contact-button" id="researchCopyExcel">Copy to Excel</button>' +
      '<span class="research-save-status" id="researchCopyExcelStatus">Copies the requested 7-column lead format.</span></div>' +
      '<div class="research-score ' + (score >= 80 ? 'good' : score >= 50 ? 'warn' : 'bad') +
      '"><div><strong>Basic SEO check score: ' + score + ' / 100</strong><small>Limited on-page checks; not a Google ranking score.</small></div></div>' +
      '<div class="research-result-grid">' +
      makeCard('01 · Website Information',[
        ['Business Name',businessName],['Website',report.url],['Website Title',home.title],
        ['Meta Description',home.description],['Pages Scanned',pages.length],['Robots.txt',report.robots]
      ]) +
      makeCard('02 · SEO Information',[
        ['Homepage H1',(home.h1 || []).join(' | ')],['Canonical URL',home.canonical],
        ['Primary Keyword (estimated)',keyword],['Keyword Difficulty','Unavailable without a keyword data provider'],
        ['Images',images.length],['Images Missing ALT',missingAlt],['Technical SEO Issues',issues.join('; ')]
      ]) +
      makeCard('03 · Business & Contact Information',[
        ['Email',emails.join('; ')],['Phone',phones.join('; ')],['WhatsApp',whatsapp.join('; ')],
        ['Social Profiles',social.join('; ')]
      ]) +
      makeCard('04 · Technology Information',[
        ['CMS / Website Platform',cms],
        ['Google Analytics 4',pages.some(function (page) { return page.technology && page.technology.ga4; }) ? 'Detected' : 'Not detected']
      ]) +
      '<section class="research-result-card research-result-wide"><h3>Scanned Pages</h3><div class="research-table-wrap"><table class="research-table"><thead><tr><th>Page URL</th><th>HTTP</th><th>Title</th><th>Load Time</th></tr></thead><tbody>' +
      pageRows + '</tbody></table></div></section>' +
      '<section class="research-result-card research-result-wide"><h3>Scan Notes</h3><p>Maximum 50 public pages. Sitemap and internal links are included where accessible.</p>' +
      (report.errors || []).map(function (item) {
        return '<p>' + escapeHtml(item.url) + ': ' + escapeHtml(item.error) + '</p>';
      }).join('') + '</section>';

    results.dataset.excelRows = JSON.stringify(rows);
    results.style.display = 'block';
    results.scrollIntoView({behavior:'smooth',block:'start'});
  }

  async function runScan(value) {
    startButton.disabled = true;
    startButton.textContent = 'Starting…';
    clearButton.disabled = true;
    message.textContent = '';
    message.className = 'research-message';
    results.style.display = 'none';
    progress.style.display = 'block';
    progressText.textContent = 'Starting website scan…';
    progressDetail.textContent = 'Connecting to the research scanner.';
    progressBar.style.width = '3%';

    try {
      const started = await request('start', {url:value});
      if (!started.id) throw new Error('The scanner did not return a scan ID.');
      let report = null;
      let rounds = 0;

      while (rounds < 150) {
        const step = await request('step', {id:started.id});
        rounds += 1;
        setProgress(Number(step.done || 0), Number(step.queued || 0), step.status === 'complete');
        if (step.status === 'complete') {
          report = step.report;
          break;
        }
      }

      if (!report) throw new Error('The scan is taking longer than expected. Please try again.');
      renderReport(report);
    } catch (error) {
      showError(error && error.message ? error.message : 'The website scan failed.');
    } finally {
      startButton.disabled = false;
      startButton.textContent = 'Start Research Scan';
      clearButton.disabled = false;
    }
  }

  form.addEventListener('submit', function (event) {
    event.preventDefault();
    const value = input.value.trim();
    if (!value) {
      showError('Enter a website address first.');
      input.focus();
      return;
    }
    runScan(value);
  });

  clearButton.addEventListener('click', function () {
    input.value = '';
    message.textContent = '';
    message.className = 'research-message';
    progress.style.display = 'none';
    progressBar.style.width = '0%';
    results.innerHTML = '';
    results.style.display = 'none';
    input.focus();
  });

  results.addEventListener('click', async function (event) {
    const excel = event.target.closest('#researchCopyExcel');
    if (excel) {
      try {
        const rows = JSON.parse(results.dataset.excelRows || '[]');
        const text = rows.map(function (row) { return row.join('\t'); }).join('\n');
        await navigator.clipboard.writeText(text);
        document.getElementById('researchCopyExcelStatus').textContent = 'Copied. Paste into Excel with Ctrl + V.';
      } catch (error) {
        document.getElementById('researchCopyExcelStatus').textContent = 'Copy failed. Please allow clipboard access.';
      }
      return;
    }

    const save = event.target.closest('#researchSaveLead');
    if (save && !save.disabled) {
      const status = document.getElementById('researchSaveStatus');
      save.disabled = true;
      save.textContent = 'Saving lead…';
      try {
        const result = await request('save_lead', {id:save.dataset.reportId});
        save.textContent = result.exists ? 'Already in Lead Database' : 'Added to Lead Database';
        status.textContent = result.message || 'Lead saved.';
      } catch (error) {
        save.disabled = false;
        save.textContent = '＋ Add to Lead Database';
        status.textContent = error.message || 'Could not save this lead.';
      }
    }
  });
})();
