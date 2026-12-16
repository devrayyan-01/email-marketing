(() => {
    'use strict';
    const form = document.querySelector('.signup-builder');
    const one = selector => form.querySelector(selector);
    const all = selector => form.querySelectorAll(selector);
    const canvas = one('.signup-canvas');
    const sheet = one('.signup-sheet');
    const fields = form.elements;
    const block = type => ({type, align:'left', motion:'', speed:'', delay:'',
        text:({heading:'New heading',text:'Write your message here.'})[type] || ''});
    const design = fields.design.value ? JSON.parse(fields.design.value) : {
        background:'#f0f3f1', accent:'#155343', button:'Subscribe', blocks:[block('intro'), block('fields')]
    };
    const blocks = design.blocks;
    let selected = 0;
    let dragging;
    let preview = false;

    function element(tag, text) {
        const node = document.createElement(tag);
        node.textContent = text;
        return node;
    }
    function renderBlock(item, index) {
        const node = document.createElement('div');
        node.className = 'signup-block';
        node.style.textAlign = item.align;
        if (item.type === 'intro') {
            node.append(element('strong', fields.from_name.value || 'Newsletter'),
                element('h1', fields.headline.value || 'Join our newsletter'),
                element('p', fields.description.value));
        } else if (item.type === 'fields') {
            const group = document.querySelector('#signup-fields').content.cloneNode(true);
            group.querySelector('span').textContent = fields.consent_text.value || 'I agree to receive email updates.';
            group.querySelector('button').textContent = design.button;
            node.append(group);
        } else if (item.type === 'image') {
            if (item.text.startsWith('https://')) {
                const image = new Image();
                image.referrerPolicy = 'no-referrer';
                image.alt = '';
                image.src = item.text;
                node.append(image);
            } else node.append(element('p','Image URL'));
        } else {
            node.append(element(({heading:'h2',text:'p',divider:'hr'})[item.type], item.text));
        }
        const target = item.type === 'heading' ? node.firstChild : node;
        if (preview) {
            for (const key of ['motion','speed','delay']) target.setAttribute('data-wb-'+key,item[key] || '');
        }
        if (!preview) {
            node.dataset.index = index;
            node.draggable = true;
            node.tabIndex = 0;
            node.setAttribute('role','button');
            node.setAttribute('aria-pressed',String(selected === index));
        }
        return node;
    }
    function render() {
        fields.design.value = JSON.stringify(design);
        canvas.style.backgroundColor = design.background;
        canvas.style.setProperty('--signup-accent',design.accent);
        const [r,g,b] = design.accent.slice(1).match(/../g).map(hex => (parseInt(hex,16)/255)**2.2);
        canvas.style.setProperty('--signup-ink',.2126*r+.7152*g+.0722*b > .18 ? '#000' : '#fff');
        sheet.replaceChildren(...blocks.map(renderBlock));
    }
    function select(index, focus = false) {
        selected = index;
        const item = blocks[index];
        one('[data-selected]').textContent = ({intro:'Header',fields:'Signup fields',heading:'Heading',text:'Text',image:'Image',divider:'Divider'})[item.type];
        one('[data-block-text]').hidden = !['heading','text'].includes(item.type);
        one('[data-block-image]').hidden = item.type !== 'image';
        one('[data-image]').value = item.type === 'image' ? item.text : '';
        one('[data-text]').value = item.text;
        one('[data-align]').value = item.align;
        for (const key of ['motion','speed','delay']) one('[data-attribute=data-wb-'+key+']').value = item[key] || '';
        one('[data-move=up]').disabled = index === 0;
        one('[data-move=down]').disabled = index === blocks.length - 1;
        one('[data-move=remove]').disabled = ['intro','fields'].includes(item.type);
        render();
        if (focus) {
            sheet.children[index].scrollIntoView({block:'nearest'});
            one('[data-settings]').scrollIntoView({block:'nearest'});
        }
    }
    function insert(type, index) {
        if (blocks.length >= 30) {
            one('[data-editor-status]').textContent = 'Maximum 30 blocks.';
            return;
        }
        blocks.splice(index,0,block(type));
        select(index,true);
        document.dispatchEvent(new Event('workspace:design-edited'));
    }
    function move(from, to) {
        const [item] = blocks.splice(from,1);
        if (to !== null) blocks.splice(to,0,item);
        select(to ?? Math.min(from,blocks.length-1),true);
        document.dispatchEvent(new Event('workspace:design-edited'));
    }
    for (const input of all('[data-page]')) input.value = design[input.dataset.page];
    form.addEventListener('input',event => {
        const input = event.target;
        const item = blocks[selected];
        if (input.dataset.page) design[input.dataset.page] = input.value;
        if (input.matches('[data-text],[data-image]')) item.text = input.value;
        if (input.matches('[data-align]')) item.align = input.value;
        if (input.dataset.attribute) item[input.dataset.attribute.replace('data-wb-','')] = input.value;
        render();
        if (input.dataset.attribute) one('[data-replay]').click();
    });
    function togglePreview(active) {
        preview = active;
        form.classList.toggle('is-preview',active);
        one('[data-preview]').setAttribute('aria-pressed',String(active));
        one('[data-preview]').textContent = active ? 'Back to editing' : 'Preview';
        render();
    }
    form.addEventListener('invalid', () => { if (preview) togglePreview(false); },true);
    form.addEventListener('submit', event => {
        const missing = blocks.findIndex(item => item.type === 'image' && !item.text.startsWith('https://'));
        if (missing < 0) return;
        event.preventDefault();
        togglePreview(false);
        select(missing,true);
        one('[data-editor-status]').textContent = 'Enter an HTTPS image URL or remove the empty image.';
        one('[data-image]').focus();
    });
    form.addEventListener('click', event => {
        const target = event.target.closest('[data-index],button');
        if (!target) return;
        const data = target.dataset;
        if (data.new) insert(data.new, Math.min(selected+1,blocks.length));
        if ('index' in data) {
            select(Number(data.index),true);
            sheet.children[selected].focus({preventScroll:true});
        }
        if (data.move) move(selected, data.move === 'remove' ? null : selected + (data.move === 'up' ? -1 : 1));
        if ('replay' in data) {
            const node = sheet.children[selected];
            for (const key of ['motion','speed','delay']) node.setAttribute('data-wb-'+key,blocks[selected][key] || '');
            for (const animation of node.getAnimations()) {
                animation.cancel();
                animation.play();
            }
            node.scrollIntoView({block:'nearest'});
        }
        if ('preview' in data) togglePreview(!preview);
        if (data.device) {
            canvas.style.maxWidth = {Desktop:'100%',Tablet:'520px',Phone:'320px'}[data.device];
            for (const button of all('[data-device]')) button.setAttribute('aria-pressed',String(target === button));
        }
    });
    sheet.addEventListener('keydown', event => {
        if (['Enter',' '].includes(event.key)) {event.preventDefault();event.target.click();}
    });
    form.addEventListener('dragstart',event => {
        dragging = event.target.closest('[data-index],[data-new]')?.dataset;
        if (dragging) event.dataTransfer.setData('text/plain',dragging.new || dragging.index);
    });
    form.addEventListener('dragend',()=>{dragging=null;});
    canvas.addEventListener('dragover',event=>{if (dragging) event.preventDefault();});
    canvas.addEventListener('drop',event=>{
        event.preventDefault();
        if (!dragging) return;
        const to = [...sheet.children].findIndex(child=>{
            const rect=child.getBoundingClientRect();
            return event.clientY < rect.top+rect.height/2;
        });
        const index = to < 0 ? blocks.length : to;
        if (dragging.new) insert(dragging.new,index);
        else move(Number(dragging.index),index - (Number(dragging.index)<index ? 1 : 0));
        dragging = null;
    });
    select(0);
})();
