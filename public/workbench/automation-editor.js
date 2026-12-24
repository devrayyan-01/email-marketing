(() => {
  'use strict';
  const form = document.getElementById('automation-editor');
  if (!form) return;
  const options = JSON.parse(document.getElementById('automation-options').textContent);
  const source = document.getElementById('automation-definition');
  const flow = document.getElementById('ae-flow');
  const viewport = document.querySelector('.ae-flow-scroll');
  const zoomLevel = document.getElementById('ae-zoom-level');
  const fields = document.getElementById('ae-inspector-fields');
  const title = document.getElementById('ae-inspector-title');
  const dialog = document.getElementById('ae-step-dialog');
  const remove = document.getElementById('ae-remove');
  const status = document.getElementById('ae-status');
  const types = {send:['Send email','fa-envelope'],wait:['Wait','fa-clock'],until:['Wait until','fa-calendar'],if:['Decision','fa-code-branch'],add_tag:['Add tag','fa-tag'],remove_tag:['Remove tag','fa-tag'],notify:['Notify team','fa-bell'],approval:['Approval','fa-check-circle'],assign:['Assign sales owner','fa-user'],stop:['Stop path','fa-stop-circle']};
  const conditions = {replied:'Contact replied',opened:'Email opened',clicked:'Link clicked',signup:'Signed up',purchase:'Purchased',visited:'Visited site',unsubscribed:'Unsubscribed',complaint:'Reported spam',tag_added:'Tag added',tag_removed:'Tag removed',listed:'On list',eligible:'Eligible to receive'};
  let nodes;
  try { nodes = JSON.parse(source.value); if (!Array.isArray(nodes)) nodes = []; } catch (_) { nodes = []; }
  let editing = null;
  const settings = document.getElementById('ae-settings');
  const controls = document.getElementById('ae-controls');
  function showSettings(open) {
    controls.hidden = !open;
    settings.setAttribute('aria-expanded', String(open));
  }
  settings.addEventListener('click', () => showSettings(controls.hidden));
  controls.addEventListener('invalid', () => showSettings(true), true);
  if (form.querySelector('[role=alert]')) showSettings(true);
  let zoom = 1;
  let centered = false;
  const centerFlow = () => {
    const root = flow.querySelector('.ae-root');
    if (!root) return;
    const rootBox = root.getBoundingClientRect();
    const viewBox = viewport.getBoundingClientRect();
    viewport.scrollLeft += rootBox.left + rootBox.width / 2 - viewBox.left - viewport.clientWidth / 2;
    centered = true;
  };
  const setZoom = value => {
    zoom = Math.max(.5, Math.min(1.5, Math.round(value * 10) / 10));
    flow.style.zoom = String(zoom);
    zoomLevel.value = `${Math.round(zoom * 100)}%`;
    document.getElementById('ae-zoom-out').disabled = zoom <= .5;
    document.getElementById('ae-zoom-in').disabled = zoom >= 1.5;
    requestAnimationFrame(centerFlow);
  };
  const key = path => JSON.stringify(path);
  const parse = value => JSON.parse(value);
  const locate = path => { let list = nodes; for (let i = 0; i < path.length - 1; i += 2) list = list[path[i]][path[i + 1]]; return {list,index:path[path.length - 1]}; };
  const get = path => { const at = locate(path); return at.list[at.index]; };
  const sync = () => { source.value = JSON.stringify(nodes); };
  const announce = message => { status.textContent = message; };
  const el = (tag, cls, text) => { const node = document.createElement(tag); if (cls) node.className = cls; if (text !== undefined) node.textContent = text; return node; };
  const option = (value, label) => { const item = document.createElement('option'); item.value = value; item.textContent = label; return item; };
  const select = (name, label, values, current, placeholder) => { const wrap = el('label','ae-field',label); const control = el('select'); control.name = name; if (placeholder) control.append(option('',placeholder)); values.forEach(v => control.append(option(v.id,v.name))); control.value = current == null ? '' : String(current); wrap.append(control); return wrap; };
  const tagField = value => { const wrap = input('tag_id','Tag',value); const control = wrap.querySelector('input'); control.setAttribute('list','ae-tag-options'); control.placeholder = 'Choose or enter a tag'; const list = el('datalist'); list.id = 'ae-tag-options'; options.tags.forEach(tag => list.append(option(tag.name,tag.name))); wrap.append(list); return wrap; };
  const input = (name, label, value, type = 'text') => { const wrap = el('label','ae-field',label); const control = el('input'); control.name = name; control.type = type; control.value = value ?? ''; if (type === 'number') { control.min = '1'; control.step = '1'; } wrap.append(control); return wrap; };
  const choose = (name, label, dictionary, current) => select(name,label,Object.entries(dictionary).map(([id,name])=>({id,name})),current);
  const newNode = type => ({send:{type,campaign_id:null},wait:{type,minutes:1440,working_days:false},until:{type,at:''},if:{type,condition:'replied',yes:[],no:[]},add_tag:{type,tag_id:null},remove_tag:{type,tag_id:null},notify:{type,text:''},approval:{type},assign:{type,user_id:null},stop:{type}})[type];
  const summary = node => {
    if (node.type === 'send') { const item = options.campaigns.find(x => String(x.id) === String(node.campaign_id)); return item ? item.name : 'Choose a campaign'; }
    if (node.type === 'wait') { const days = node.minutes / 1440; return Number.isInteger(days) ? `Wait ${days} ${days === 1 ? 'day' : 'days'}` : `Wait ${node.minutes || 0} minutes`; }
    if (node.type === 'until') return node.at ? `Until ${node.at.replace('T',' ')} UTC` : 'Choose date and time';
    if (node.type === 'if') return conditions[node.condition] || 'Choose a condition';
    if (node.type === 'add_tag' || node.type === 'remove_tag') return node.tag_id || 'Choose a tag';
    if (node.type === 'notify') return node.text || 'Write a team notification';
    if (node.type === 'approval') return 'Pause for approval';
    return 'End this path';
  };
  const insertion = path => { const slot = el('div','ae-insertion'); const button = el('button','ae-add','+ Add step'); button.type = 'button'; button.setAttribute('aria-label','Add step here'); button.dataset.insert = key(path); slot.append(button); return slot; };
  const sequence = (list, prefix = []) => {
    const stack = el('div','ae-stack');
    list.forEach((node,i) => {
      const path = [...prefix,i]; stack.append(insertion(path));
      const card = el('button',`ae-node ae-node-${node.type}`); card.type = 'button'; card.dataset.path = key(path); card.setAttribute('aria-haspopup','dialog'); card.setAttribute('aria-label',`${types[node.type]?.[0] || 'Step'}: ${summary(node)}. Edit step`);
      const icon = el('span','ae-node-icon'); const glyph = el('i',`fas ${types[node.type]?.[1] || 'fa-circle'}`); glyph.setAttribute('aria-hidden','true'); icon.append(glyph);
      const copy = el('span','ae-node-copy'); copy.append(el('strong','',types[node.type]?.[0] || 'Step'),el('small','',summary(node)));
      card.append(icon,copy,el('i','fas fa-chevron-right ae-node-chevron')); stack.append(card);
      if (node.type === 'if') { const branch = el('div','ae-branches'); for (const side of ['yes','no']) { const arm = el('div',`ae-branch ae-branch-${side}`); arm.append(el('span','ae-branch-label',side === 'yes' ? 'YES' : 'NO'),sequence(Array.isArray(node[side]) ? node[side] : [],[...path,side])); branch.append(arm); } stack.append(branch); }
    });
    stack.append(insertion([...prefix,list.length])); return stack;
  };
  const start = document.getElementById('ae-start');
  const tagInput = document.getElementById('ae-start-tag');
  const existing = document.getElementById('ae-existing');
  function syncStart() {
    const listed = start.value === 'listed';
    const tagged = ['tag_added','tag_removed'].includes(start.value);
    existing.hidden = !listed;
    tagInput.required = tagged;
    tagInput.disabled = !tagged;
    document.getElementById('ae-tag-field').hidden = !tagged;
    document.getElementById('ae-event-note').hidden = listed;
  }
  syncStart();
  const renderFlow = () => {
    document.getElementById('ae-steps').replaceChildren(sequence(nodes));
    if (!centered) requestAnimationFrame(centerFlow);
  };
  const renderInspector = () => {
    const {node} = editing;
    fields.replaceChildren();
    title.textContent = types[node.type]?.[0] || 'Step';
    remove.hidden = editing.adding;
    if (node.type === 'send') fields.append(select('campaign_id','Email campaign',options.campaigns,node.campaign_id,'Choose a campaign'));
    if (node.type === 'wait') { const unit = node.minutes % 1440 === 0 ? 'days' : node.minutes % 60 === 0 ? 'hours' : 'minutes'; const value = unit === 'days' ? node.minutes / 1440 : unit === 'hours' ? node.minutes / 60 : node.minutes; fields.append(input('duration','Duration',value,'number'),choose('unit','Unit',{minutes:'Minutes',hours:'Hours',days:'Days'},unit),choose('working_days','Count only working time',{false:'No',true:'Yes'},String(!!node.working_days))); }
    if (node.type === 'until') { fields.append(input('at','Date and time (UTC)',node.at,'datetime-local')); fields.append(el('p','ae-help','Contacts wait until this UTC time before continuing.')); }
    if (node.type === 'if') { fields.append(choose('condition','If…',conditions,node.condition)); if (['tag_added','tag_removed'].includes(node.condition)) fields.append(tagField(node.tag_id)); fields.append(el('p','ae-help','Each contact follows Yes or No. Both paths rejoin after this decision unless a Stop step ends that path.')); }
    if (node.type === 'add_tag' || node.type === 'remove_tag') fields.append(tagField(node.tag_id));
    if (node.type === 'notify') { const wrap = el('label','ae-field','Message for your team'); const area = el('textarea'); area.name = 'text'; area.rows = 4; area.maxLength = 240; area.value = node.text || ''; wrap.append(area); fields.append(wrap); }
    if (node.type === 'approval') fields.append(el('p','ae-help','This path pauses until a team member approves it.'));
    if (node.type === 'assign') fields.append(select('user_id','Sales owner',options.members,node.user_id,'Choose a team member'));
    if (node.type === 'stop') fields.append(el('p','ae-help','Contacts on this path leave the automation here.'));
  };
  const render = () => { sync(); renderFlow(); };
  function editStep(path, type) {
    // Stage changes until Done so closing the dialog leaves the journey untouched.
    editing = {path, adding: Boolean(type), node: type ? newNode(type) : {...get(path)}};
    renderInspector();
    dialog.returnValue = 'cancel';
    dialog.showModal();
    fields.querySelector('input, select, textarea')?.focus();
  }
  dialog.querySelector('.wb-form-close').addEventListener('click', () => dialog.close('cancel'));
  dialog.addEventListener('close', () => {
    const {path, adding, node} = editing;
    editing = null;
    const action = dialog.returnValue;
    if (action === 'apply' || action === 'remove') {
      const {list, index} = locate(path);
      if (action === 'remove') list.splice(index, 1);
      else list.splice(index, adding ? 0 : 1, node);
      render();
      announce(action === 'remove' ? 'Step removed' : adding ? 'Step added' : 'Step updated');
    }
    const selector = action === 'remove' || (adding && action !== 'apply') ? '[data-insert]' : '[data-path]';
    const target = [...flow.querySelectorAll(selector)].find(item => (item.dataset.path || item.dataset.insert) === key(path));
    target?.focus();
  });
  flow.addEventListener('click', event => {
    const add = event.target.closest('[data-insert]');
    if (add) {
      const path = parse(add.dataset.insert);
      const menu = el('div','ae-picker');
      menu.setAttribute('role','group');
      menu.setAttribute('aria-label','Choose a step');
      Object.entries(types).forEach(([type,data]) => {
        const button = el('button','',data[0]);
        button.type = 'button';
        button.addEventListener('click', () => {
          menu.remove();
          editStep(path, type);
        });
        menu.append(button);
      });
      flow.querySelector('.ae-picker')?.remove();
      add.parentElement.append(menu);
      menu.querySelector('button')?.focus();
      return;
    }
    const card = event.target.closest('[data-path]');
    if (card) editStep(parse(card.dataset.path));
  });
  fields.addEventListener('input', event => {
    const control = event.target;
    if (!editing || !control.name) return;
    const node = editing.node;
    if (control.name === 'duration' || control.name === 'unit') {
      const duration = Number(fields.querySelector('[name=duration]').value);
      const unit = fields.querySelector('[name=unit]').value;
      node.minutes = Math.max(1,Math.round(duration * ({minutes:1,hours:60,days:1440}[unit] || 1)));
    } else if (control.name === 'campaign_id') {
      node.campaign_id = control.value ? Number(control.value) : null;
    } else if (control.name === 'user_id') {
      node.user_id = control.value ? Number(control.value) : null;
    } else if (control.name === 'working_days') {
      node.working_days = control.value === 'true';
    } else if (control.name === 'tag_id') {
      node.tag_id = control.value.trim();
    } else {
      node[control.name] = control.value;
    }
    if (control.name === 'condition') {
      if (!['tag_added','tag_removed'].includes(control.value)) delete node.tag_id;
      renderInspector();
      fields.querySelector('[name=condition]').focus();
    }
  });
  start.addEventListener('change', syncStart);
  const menu = document.querySelector('.ae-template-menu');
  const initial = source.value;
  const allowReplace = () => !nodes.length || (form.dataset.fresh === '1' && source.value === initial)
      || window.confirm('Replace the current steps? Unsaved changes to these steps will be lost.');
  document.getElementById('ae-blank').addEventListener('click', () => {
    if (!allowReplace()) return;
    nodes = [];
    centered = false;
    render();
    menu.open = false;
    viewport.scrollTop = 0;
    flow.querySelector('.ae-add').focus({preventScroll:true});
    announce('Blank journey. Add your first step.');
  });
  const expand = document.getElementById('ae-expand');
  function fullscreen(enabled) {
    form.classList.toggle('ae-expanded', enabled);
    expand.setAttribute('aria-pressed', String(enabled));
    expand.title = enabled ? 'Exit full screen' : 'Full screen';
    expand.setAttribute('aria-label', expand.title);
    expand.querySelector('i').className = enabled ? 'fas fa-compress' : 'fas fa-expand';
  }
  expand.addEventListener('click', () => fullscreen(!form.classList.contains('ae-expanded')));
  document.getElementById('ae-dismiss').onclick = () => { showSettings(false); settings.focus(); };
  document.addEventListener('keydown', event => {
    if (event.key !== 'Escape' || document.querySelector('dialog[open]')) return;
    if (menu.open) menu.open = false;
    else if (!controls.hidden) showSettings(false);
    else if (flow.querySelector('.ae-picker')) flow.querySelector('.ae-picker').remove();
    else fullscreen(false);
  });
  document.addEventListener('pointerdown', event => {
    if (!menu.contains(event.target)) menu.open = false;
    if (!controls.contains(event.target) && !settings.contains(event.target)) showSettings(false);
  });
  let drag = null;
  viewport.addEventListener('pointerdown', event => {
    if (event.pointerType === 'touch' || event.button !== 0 ||
        event.target.closest('button, input, select, label, a, .ae-root, .ae-picker')) return;
    if (event.offsetX >= viewport.clientWidth && event.target === viewport) return;
    event.preventDefault();
    viewport.setPointerCapture(event.pointerId);
    drag = {x: event.clientX + viewport.scrollLeft, y: event.clientY + viewport.scrollTop};
    viewport.classList.add('is-panning');
  });
  viewport.addEventListener('pointermove', event => {
    if (!drag || !viewport.hasPointerCapture(event.pointerId)) return;
    viewport.scrollTo(drag.x - event.clientX, drag.y - event.clientY);
  });
  viewport.addEventListener('lostpointercapture', () => {
    drag = null;
    viewport.classList.remove('is-panning');
  });
  document.getElementById('ae-load-template').addEventListener('click', () => { const id = document.getElementById('ae-template').value; const template = options.templates.find(x => String(x.id) === id); if (!template || !allowReplace()) return;
    if (!start.disabled) {
      start.value = template.event;
      tagInput.value = template.tag || '';
      existing.querySelector('input[type=checkbox]').checked = template.existing;
      syncStart();
    }
    nodes = structuredClone(template.definition || []); centered = false; render(); viewport.scrollTop = 0; document.querySelector('.ae-template-menu').open = false; announce(`Loaded ${template.name}`); });
  document.getElementById('ae-zoom-out').addEventListener('click', () => setZoom(zoom - .1));
  document.getElementById('ae-zoom-in').addEventListener('click', () => setZoom(zoom + .1));
  document.getElementById('ae-center').addEventListener('click', () => { centerFlow(); viewport.scrollTop = 0; });
  if ('ResizeObserver' in window) { let width = 0; new ResizeObserver(entries => { const next = entries[0].contentRect.width; if (Math.abs(next - width) > 1) { width = next; requestAnimationFrame(centerFlow); } }).observe(viewport); }
  else window.addEventListener('resize', () => requestAnimationFrame(centerFlow));
  const saveTemplate = document.getElementById('ae-save-template');
  const list = document.getElementById('ae-list');
  saveTemplate.addEventListener('click', () => {
    const required = list.required;
    list.required = false;
    document.getElementById('automation-intent').value = 'template';
    try { form.requestSubmit(); }
    finally {
      list.required = required;
      document.getElementById('automation-intent').value = 'save';
    }
  });
  form.addEventListener('submit', event => {
    sync();
    if (document.getElementById('automation-intent').value !== 'template' && !list.value) {
      event.preventDefault();
      list.focus();
    }
  });
  document.addEventListener('click', event => { if (!event.target.closest('.ae-insertion')) document.querySelectorAll('.ae-picker').forEach(x=>x.remove()); });
  render();
})();
