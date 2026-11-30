declare namespace Joomla {
    namespace Text {
        function _(key: string, def?: string): string;

        function load(object: Record<string, string>): void;
    }

    function renderMessages(messages: Record<string, string[]>): void;

    function removeMessages(): void;

    function getOptions<T = any>(key: string, defaultValue?: T): T;

    function request(options: {
        url: string;
        method?: 'GET' | 'POST' | 'PUT' | 'DELETE';
        data?: string | FormData | Record<string, any>;
        headers?: Record<string, string>;
        onSuccess?: (response: string, xhr: XMLHttpRequest) => void;
        onError?: (xhr: XMLHttpRequest) => void;
        onComplete?: (xhr: XMLHttpRequest) => void;
    }): XMLHttpRequest;

    function submitbutton(task: string, form?: HTMLFormElement, validate?: boolean): void;

    function submitform(task?: string, form?: HTMLFormElement, validate?: boolean): void;

    function checkAll(checkbox: HTMLInputElement, stub?: string): void;

    function isChecked(isitchecked: boolean, form?: HTMLFormElement): void;

    namespace Modal {
        function getCurrent(): HTMLElement | null;

        function setCurrent(modal: HTMLElement): void;
    }
}

interface Window {
    Joomla: typeof Joomla;
}
