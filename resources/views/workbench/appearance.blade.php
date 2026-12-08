<div class="workbench-appearance" data-workbench-appearance data-open="false">
    <button class="workbench-appearance__trigger" type="button" aria-label="Appearance" aria-expanded="false" aria-controls="workbench-appearance-toolbar" title="Appearance">
        <span class="workbench-appearance__handle" aria-hidden="true"></span>
    </button>
    <div class="workbench-appearance__toolbar" id="workbench-appearance-toolbar" role="group" aria-label="Appearance controls" aria-hidden="true" inert>
        <button type="button" data-appearance-mode="light" aria-label="Light theme" aria-pressed="false"><span aria-hidden="true">☀</span><span class="workbench-appearance__label">Light</span></button>
        <button type="button" data-appearance-mode="dark" aria-label="Dark theme" aria-pressed="false"><span aria-hidden="true">☾</span><span class="workbench-appearance__label">Dark</span></button>
        <button type="button" data-appearance-colors aria-label="Theme color" aria-expanded="false" aria-controls="workbench-appearance-colors"><span aria-hidden="true">◉</span><span class="workbench-appearance__label">Color</span></button>
    </div>
    <section class="workbench-appearance__colors" id="workbench-appearance-colors" aria-label="Theme colors" hidden>
        <fieldset>
            <legend>Theme color</legend>
            @foreach (['cyan' => 'Cyan', 'pink' => 'Pink', 'blue' => 'Blue', 'violet' => 'Violet', 'teal' => 'Teal', 'graphite' => 'Graphite'] as $id => $name)
                <button type="button" data-appearance-palette="{{ $id }}" aria-pressed="false"><span class="workbench-appearance__dot" aria-hidden="true"></span><span>{{ $name }}</span><span class="workbench-appearance__check" aria-hidden="true">✓</span></button>
            @endforeach
            <div class="workbench-appearance__custom" data-appearance-custom-row data-selected="false">
                <span class="workbench-appearance__custom-ball"><input type="color" data-appearance-custom aria-label="Custom main color" value="#e6007e"></span>
                <button type="button" data-appearance-palette="custom" aria-pressed="false">Custom color<span class="workbench-appearance__check" aria-hidden="true">✓</span></button>
            </div>
        </fieldset>
    </section>
    <p class="workbench-appearance__notice" role="status" hidden></p>
</div>
