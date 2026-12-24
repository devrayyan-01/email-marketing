(() => {
    const board = document.getElementById('lead-pipeline');
    if (!board) return;
    const arrows = document.querySelector('.pipeline-arrows');
    const update = () => {
        const max = board.scrollWidth - board.clientWidth;
        arrows.hidden = max <= 1;
        arrows.firstElementChild.disabled = board.scrollLeft <= 1;
        arrows.lastElementChild.disabled = board.scrollLeft >= max - 1;
    };
    const shift = direction => {
        const [a,b] = board.children;
        board.scrollBy({left:direction*(b.offsetLeft-a.offsetLeft)});
    };
    for (const button of arrows.children) button.onclick = () => shift(Number(button.dataset.shift));
    board.addEventListener('scroll',update,{passive:true});
    document.addEventListener('workspace:page-updated',update);
    new ResizeObserver(update).observe(board);
    update();

    const search = document.querySelector('.pipeline-toolbar input[type=search]');
    const suggestions = search.list;
    const addresses = [...board.querySelectorAll('.lead-pipeline-card a')];
    search.addEventListener('input', () => {
        const term = search.value.trim().toLowerCase();
        const matches = term ? addresses.filter(a => a.textContent.toLowerCase().includes(term)).slice(0,12) : [];
        suggestions.replaceChildren(...matches.map(a => new Option(a.title,a.title)));
    });
    search.addEventListener('change', () => {
        if ([...suggestions.options].some(item => item.value === search.value)) search.form.requestSubmit();
    });

    let active;
    let lastShift = 0;
    const reset = () => {
        board.querySelector('.is-target')?.classList.remove('is-target');
        active = null;
    };
    board.addEventListener('change', event => {
        if (event.target.matches('select[name=stage]')) event.target.form.requestSubmit();
    });
    board.addEventListener('dragstart', event => {
        active = event.target.closest('.lead-pipeline-card');
        if (active) {
            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('text/plain',active.querySelector('select').name);
        }
    });
    board.addEventListener('dragover', event => {
        if (!active) return;
        event.preventDefault();
        const bounds = board.getBoundingClientRect();
        const direction = event.clientX < bounds.left+26 ? -1 : event.clientX > bounds.right-26 ? 1 : 0;
        if (direction && Date.now()-lastShift > 500) {
            shift(direction);
            lastShift = Date.now();
        }
        const target = event.target.closest('[data-stage]');
        for (const lane of board.children) lane.classList.toggle('is-target',lane === target && !lane.contains(active));
    });
    board.addEventListener('dragend',reset);
    board.addEventListener('drop', event => {
        if (!active) return;
        event.preventDefault();
        const target = event.target.closest('[data-stage]');
        if (target && !target.contains(active)) {
            const select = active.querySelector('select');
            select.value = target.dataset.stage;
            select.form.requestSubmit();
        }
        reset();
    });
})();
