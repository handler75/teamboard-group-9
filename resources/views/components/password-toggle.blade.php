@props(['for'])

<button class="btn btn-outline-secondary password-visibility-toggle"
        type="button"
        data-password-toggle
        aria-controls="{{ $for }}"
        aria-label="Show password"
        title="Show password"
        aria-pressed="false"
        hidden>
    <x-ui-icon name="eye" class="password-toggle-icon" data-password-icon="show" />
    <x-ui-icon name="eye-off" class="password-toggle-icon" data-password-icon="hide" hidden />
</button>
