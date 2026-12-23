(() => {
  const panel = document.querySelector('.ae-readiness');
  if (!panel) return;
  const form = panel.closest('form');
  const result = panel.querySelector('[data-readiness-result]');
  const button = panel.querySelector('[data-readiness-run]');
  let checkedSelection = null;
  const selection = () => { const data = new FormData(form); return JSON.stringify([...data.entries()].filter(([name]) => !['_token','_method','schedule','scheduled_at','behaviour'].includes(name))); };
  const row = (name,value) => { const item = document.createElement('div'); item.className = 'ae-readiness-row'; const label = document.createElement('span'); label.textContent = name; const detail = document.createElement('strong'); detail.textContent = value ?? 'Not measurable from current selection'; item.append(label,detail); return item; };
  button.addEventListener('click', async () => {
    button.disabled = true; result.textContent = 'Checking…';
    try {
      const key = selection();
      const data = new FormData(form);
      data.delete('_method');
      const response = await fetch(panel.dataset.readinessUrl,{method:'POST',body:data,headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'}});
      const report = await response.json();
      if (!response.ok) throw new Error(Object.values(report.errors || {}).flat().join(' ') || report.message || 'Unable to check this selection.');
      if (selection() !== key) throw new Error('Selection changed. Check again.');
      checkedSelection = key;
      const block = (heading,rows) => { const section = document.createElement('section'); const title = document.createElement('h4'); title.textContent = heading; section.append(title,...rows.map(([label,value])=>row(label,value))); return section; };
      const a = report.audience, m = report.mailbox, d = report.domain, c = report.content;
      result.replaceChildren(
        block('Audience',[['Selected',a.selected],['Already received this campaign',a.previously_sent],['Repeated selections excluded',a.duplicates_excluded],['Manual exclusions',a.manually_excluded],['Invalid addresses',a.invalid],['Opt-outs',a.opt_outs],['Eligible now',a.eligible]]),
        block('Sending',[['Mailbox',m.state.replaceAll('_',' ')],['Delivery mode',report.delivery.mode],['Server policy permits mode',report.delivery.allowed_by_server_policy ? 'Yes' : 'No'],['Daily limit',m.daily_limit],['Already sent today',m.daily_used],['Remaining today',m.remaining_today],['Estimated sending days at current limits',m.estimated_days],['Active sending time',m.estimated_minutes == null ? null : `${m.estimated_minutes} minutes at configured rate`]]),
        block('Domain authentication',[['SPF',d.spf],['DKIM',d.dkim],['DMARC',d.dmarc],['Last checked',d.checked_at || 'Never checked']]),
        block('Content',[['Subject',c.subject_present ? 'Present' : 'Missing'],['Body',c.body_present ? 'Present' : 'Missing'],['Links reviewed',c.links_checked],['Unsafe links',c.unsafe_links],['Broken links',c.broken_links],['Content risk indicators',c.spam_risk]])
      );
      const note = document.createElement('p'); note.className = 'ae-readiness-note'; note.textContent = report.note; result.append(note);
    } catch (error) { result.textContent = error.message; }
    finally { button.disabled = false; }
  });
  form.addEventListener('submit', event => { if (checkedSelection === selection()) return; event.preventDefault(); button.click(); button.focus(); });
  form.addEventListener('change', event => { if (event.target.closest('.ae-readiness')) return; checkedSelection = null; result.textContent = 'Selection changed. Check readiness before sending.'; });
})();
