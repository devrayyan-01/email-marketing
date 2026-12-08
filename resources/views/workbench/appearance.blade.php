<div class="workbench-appearance" data-workbench-appearance data-open="false">
    <button class="workbench-appearance__trigger" type="button" aria-label="Appearance" aria-expanded="false" aria-controls="workbench-appearance-toolbar" title="Appearance">
        <span class="workbench-appearance__handle" aria-hidden="true"></span>
    </button>
    <div class="workbench-appearance__toolbar" id="workbench-appearance-toolbar" role="group" aria-label="Appearance controls" aria-hidden="true" inert>
        <button type="button" data-appearance-modes aria-label="Theme mode" aria-expanded="false" aria-controls="workbench-appearance-modes"><span aria-hidden="true">☀</span> Theme</button>
        <button type="button" data-appearance-colors aria-label="Theme colors" aria-expanded="false" aria-controls="workbench-appearance-colors"><span aria-hidden="true">◉</span> Colors</button>
    </div>
    <section class="workbench-appearance__modes" id="workbench-appearance-modes" aria-label="Theme mode" hidden>
        <p class="workbench-appearance__title">Theme</p>
        <div role="group" aria-label="Theme mode">
            <button type="button" data-appearance-mode="light" aria-pressed="false">Light</button>
            <button type="button" data-appearance-mode="dark" aria-pressed="false">Dark</button>
            <button type="button" data-appearance-mode="system" aria-pressed="false">Automatic</button>
        </div>
    </section>
    <section class="workbench-appearance__colors" id="workbench-appearance-colors" aria-label="Theme colors" hidden>
        <fieldset>
            <legend>Theme color</legend>
            @foreach (['cyan' => 'Cyan', 'savtech' => 'Savtech', 'orange' => 'Orange', 'pink' => 'Rose', 'violet' => 'Violet', 'blue' => 'Ocean', 'teal' => 'Teal', 'amber' => 'Amber', 'slate' => 'Slate', 'graphite' => 'Graphite'] as $id => $name)
                <button type="button" data-appearance-palette="{{ $id }}" aria-pressed="false"><span class="workbench-appearance__dot" aria-hidden="true"></span><span>{{ $name }}</span><span class="workbench-appearance__check" aria-hidden="true">✓</span></button>
            @endforeach
        </fieldset>
        <label for="workbench-custom-color">Custom color</label>
        <input id="workbench-custom-color" type="text" inputmode="text" maxlength="7" spellcheck="false" autocomplete="off" placeholder="#7535f9" data-appearance-custom>
        <div class="workbench-appearance__map" data-appearance-map role="slider" tabindex="0" aria-label="Custom color saturation and brightness" aria-valuemin="0" aria-valuemax="100" aria-valuenow="100"><span class="workbench-appearance__marker"></span></div>
        <label for="workbench-color-hue">Hue</label>
        <input id="workbench-color-hue" type="range" min="0" max="360" value="260" data-appearance-hue>
    </section>
    <p class="workbench-appearance__notice" role="status" hidden></p>
</div>
