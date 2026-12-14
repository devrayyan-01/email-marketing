(() => {
    'use strict';
    const form = document.querySelector('#template-builder');
    if (!form) return;
    const source = form.querySelector('#tb-source');
    const stage = form.querySelector('.tb-stage');
    const preview = stage.querySelector('iframe');
    const status = form.querySelector('[data-editor-status]');
    const initial = source.value;
    let edited = false;
    let ready = false;
    let uploading = false;
    const starter = '<div style="background-color:#ffffff;color:#252433;font:16px/1.6 Arial,sans-serif;padding:32px"><h1 style="font-size:30px;line-height:1.2">Your headline</h1><p>{{content}}</p></div>';
    form.addEventListener('submit', event => {
        if (!ready || uploading) {
            event.preventDefault();
            status.textContent = uploading ? 'Uploading image…' : 'The editor is loading. Try saving again in a moment.';
            return;
        }
        source.value = exportHtml();
    });
    const editor = grapesjs.init({
        container:'#gjs', height:'100%', storageManager:false, panels:{defaults:[]},
        components:initial || starter, blockManager:{appendTo:'#tb-blocks', appendOnClick:true},
        deviceManager:{devices:[{name:'Desktop',width:''},{name:'Tablet',width:'520px'},{name:'Phone',width:'320px'}]},
        plugins:['grapesjs-preset-newsletter'],
        pluginsOpts:{'grapesjs-preset-newsletter':{blocks:[],showBlocksOnLoad:false,showStylesOnChange:false,updateStyleManager:false,useCustomTheme:false}},
        assetManager:{upload:form.dataset.upload,uploadName:'files',headers:{'X-CSRF-TOKEN':form.elements._token.value}},
    });
    function exportHtml() {
        if (initial && !edited) return initial;
        const content = editor.runCommand('gjs-get-inlined-html') || editor.getHtml();
        if (!/<html[\s>]/i.test(initial)) return content;
        const original = new DOMParser().parseFromString(initial, 'text/html');
        original.body.innerHTML = content;
        return '<!doctype html>' + original.documentElement.outerHTML;
    }
    const blocks = editor.BlockManager;
    for (let count = 1; count <= 4; count++) {
        const cells = Array.from({length:count}, () => '<td style="padding:12px;vertical-align:top;width:'+100/count+'%"><p>Text</p></td>').join('');
        blocks.add('layout-'+count,{label:count+' column'+(count===1?'':'s'),category:'Layout',
            media:'<span class="tb-columns">'+'<i></i>'.repeat(count)+'</span>',
            content:'<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tbody><tr>'+cells+'</tr></tbody></table>'});
    }
    for (const [label, icon, html] of [
        ['Title','heading','<h2 style="margin:0;padding:12px">Your heading</h2>'],
        ['Text','align-left','<p style="padding:12px">Your message</p>'],
        ['Image','image','<img alt="Choose an image" style="display:block;width:100%;min-height:48px">'],
        ['Button','link','<a href="https://" style="display:inline-block;background:#303040;color:white;padding:10px 20px;border-radius:6px">Read more</a>'],
        ['Divider','minus','<hr style="border:0;border-top:1px solid #dddddd">'],
        ['Content','envelope-open-text','<p>{{content}}</p>'],
    ]) blocks.add(label.toLowerCase(),{label,category:'Blocks',media:'<i class="fas fa-'+icon+'"></i>',content:html});
    const fields = form.querySelector('.tb-inspector fieldset');
    function syncInspector() {
        const component = editor.getSelected();
        fields.disabled = !component;
        form.querySelector('[data-selection-hint]').hidden = !!component;
        form.querySelector('[data-inspector-title]').textContent = component?.getName() || 'Block settings';
        for (const label of fields.querySelectorAll('[data-image-field]')) label.hidden = !component?.is('image');
        fields.querySelector('[data-link-field]').hidden = component?.get('tagName') !== 'a';
        for (const field of fields.querySelectorAll('[data-style],[data-attribute]')) {
            field.value = (field.dataset.style ? component?.getStyle()[field.dataset.style] : component?.getAttributes()[field.dataset.attribute]) || '';
        }
    }
    fields.addEventListener('change', async event => {
        const field = event.target;
        const component = editor.getSelected();
        if (!component) return;
        if (field.dataset.attribute === 'src') {
            component.set('src', field.value.trim());
        } else if (field.dataset.attribute) {
            component.addAttributes({[field.dataset.attribute]:field.value.trim()});
        }
        if (field.dataset.style) {
            const value = field.value.trim();
            if (!value) component.removeStyle(field.dataset.style);
            else if (CSS.supports(field.dataset.style,value)) component.addStyle({[field.dataset.style]:value});
            else { status.textContent = 'Enter a valid CSS value, such as 12px.'; return; }
        }
        status.textContent = '';
        if (field.matches('[data-image-upload]') && field.files.length) {
            uploading = true;
            field.disabled = true;
            status.textContent = 'Uploading image…';
            const data = new FormData();
            data.append('files[]',field.files[0]);
            try {
                const response = await fetch(form.dataset.upload,{method:'POST',headers:{Accept:'application/json','X-CSRF-TOKEN':form.elements._token.value},body:data});
                if (!response.ok) throw new Error();
                const asset = (await response.json()).data[0];
                editor.AssetManager.add(asset);
                component.set('src', asset.src);
                edited = true;
                syncInspector();
                status.textContent = '';
            } catch { status.textContent = 'Upload failed. Choose a JPG, PNG, GIF or WebP under 5 MB.'; }
            uploading = false;
            field.disabled = false;
            field.value = '';
        }
    });
    editor.on('component:selected component:deselected',syncInspector);
    editor.on('load',() => {
        ready = true;
        // The library is rendered before the canvas can accept an insert.
        const library = form.querySelector('#tb-blocks');
        library.inert = false;
        library.setAttribute('aria-busy', 'false');
        for (const block of form.querySelectorAll('.gjs-block')) {
            block.tabIndex = 0;
            block.setAttribute('role','button');
            block.addEventListener('keydown',event => {
                if (['Enter',' '].includes(event.key)) {event.preventDefault();block.click();}
            });
        }
        editor.on('update',() => {
            edited = true;
            form.querySelector('[data-command=undo]').disabled = !editor.UndoManager.hasUndo();
            form.querySelector('[data-command=redo]').disabled = !editor.UndoManager.hasRedo();
            document.dispatchEvent(new Event('workspace:design-edited'));
        });
    });
    form.querySelector('#tb-search').addEventListener('input',event => {
        const term = event.target.value.trim().toLowerCase();
        let matches = 0;
        for (const block of form.querySelectorAll('.gjs-block')) {
            block.hidden = !block.textContent.toLowerCase().includes(term);
            if (!block.hidden) matches++;
        }
        form.querySelector('[data-no-blocks]').hidden = matches > 0;
    });
    form.addEventListener('click',event => {
        const button = event.target.closest('button');
        if (!button) return;
        if (button.dataset.command) editor.UndoManager[button.dataset.command]();
        if (button.dataset.device) {
            editor.setDevice(button.dataset.device);
            for (const item of form.querySelectorAll('[data-device]')) item.setAttribute('aria-pressed',String(item===button));
            preview.style.maxWidth = {Desktop:'100%',Tablet:'520px',Phone:'320px'}[button.dataset.device];
        }
        if (button.hasAttribute('data-preview')) {
            const active = preview.hidden;
            if (active) preview.srcdoc = '<meta http-equiv="Content-Security-Policy" content="default-src \'none\'; img-src https: data:; style-src \'unsafe-inline\'">' + exportHtml();
            preview.hidden = !active;
            form.classList.toggle('is-preview',active);
            button.setAttribute('aria-pressed',String(active));
            button.textContent = active ? 'Back to editing' : 'Preview';
        }
    });
})();
