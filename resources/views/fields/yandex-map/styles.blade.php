<style>
    .yandex-balloon {
        font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        line-height: 1.5;
    }

    /* Балун — наследование темы палитры (светлая/тёмная под любую палитру) */
    .balloon-header {
        color: var(--color-base-text);
        font-size: 16px;
        font-weight: 600;
    }

    .balloon-address, .balloon-phone, .balloon-email, .balloon-website {
        color: var(--color-base-text);
        font-size: 14px;
        opacity: 0.95;
    }

    .balloon-body {
        color: var(--color-base-text);
        font-size: 14px;
        line-height: 1.4;
        border-top: 1px solid var(--color-base-stroke);
        opacity: 0.9;
    }

    .balloon-coords {
        color: var(--color-base-text);
        font-size: 12px;
        border-top: 1px solid var(--color-base-stroke);
        opacity: 0.8;
    }

    .balloon-link {
        color: var(--color-primary);
        text-decoration: underline;
    }

    .balloon-link:hover {
        color: var(--color-primary);
        opacity: 0.9;
    }

    /* Контейнер балуна Яндекс.Карт — подложка под контент */
    [class*="balloon__content"] {
        background-color: var(--color-base) !important;
        border-color: var(--color-base-stroke) !important;
    }

    [class*="balloon__tail"] {
        background-color: var(--color-base) !important;
    }

    .yandex-map-field .form-group {
        margin-bottom: 0.75rem;
    }

    .yandex-map-field .form-input,
    .yandex-map-field .form-textarea,
    .yandex-map-field .form-select {
        padding: 0.375rem 0.75rem;
        font-size: 0.875rem;
    }

    .yandex-map-field .form-label {
        font-size: 0.75rem;
        margin-bottom: 0.25rem;
    }

    .yandex-map-field .form-color {
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }
    .yandex-map-field .form-color .form-color-thumb {
        position: static;
        transform: none;
        flex-shrink: 0;
        width: 2rem;
        height: 2rem;
    }
    .yandex-map-field .form-color .form-color-thumb input[type="color"] {
        position: static;
        width: 2rem;
        height: 2rem;
        padding: 2px;
        border: 1px solid var(--color-base-stroke);
        border-radius: 0.25rem;
        cursor: pointer;
    }
    .yandex-map-field .form-color input[type="text"] {
        flex: 1;
        min-width: 0;
        padding-left: 0.75rem !important;
    }

    /* Наследование темы палитры — поля формы (любая палитра: SpringPalette, PurplePalette и т.д.) */
    .yandex-map-field .form-input,
    .yandex-map-field .form-textarea,
    .yandex-map-field .form-select,
    .yandex-map-field .form-file-upload {
        background-color: var(--ms-form-default-bg-color, var(--color-base));
        color: var(--ms-form-default-color, var(--color-base-text));
        border-color: var(--ms-form-default-border-color, var(--color-base-stroke));
    }
    .yandex-map-field .form-input::placeholder,
    .yandex-map-field .form-textarea::placeholder {
        color: var(--ms-form-default-placeholder-color);
    }
    .yandex-map-field .form-file-upload::file-selector-button,
    .yandex-map-field .form-file-upload::-webkit-file-selector-button {
        background-color: var(--ms-file-upload-button-bg-color, var(--ms-form-default-border-color, var(--color-base-stroke)));
        color: var(--ms-file-upload-button-color, var(--ms-form-default-color, var(--color-base-text)));
        border-color: inherit;
    }
    .yandex-map-field .dropzone {
        background-color: var(--color-base-50);
        border-color: var(--ms-dropzone-border-color, var(--color-base-stroke));
    }
    .yandex-map-field .dropzone-item,
    .yandex-map-field .dropzone-item.dropzone-item-file {
        background-color: var(--ms-dropzone-file-bg-color, var(--color-base-100));
        border-color: var(--color-base-stroke);
    }

    /* Индекс — карточка наследует тему палитры */
    .yandex-map-index .yandex-map-index-card {
        background-color: var(--ms-box-bg-color, var(--color-base));
        border-color: var(--ms-box-border-color, var(--color-base-stroke));
        color: var(--ms-box-color, var(--color-base-text));
    }
</style>
