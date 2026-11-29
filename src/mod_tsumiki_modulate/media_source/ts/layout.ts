declare var dragula: any;

document.addEventListener('DOMContentLoaded', function () {
    // initialize layout container
    const mirrorContainer = document.createElement('form');
    mirrorContainer.setAttribute('id', 'tsumiki-modulate-mirror');
    document.body.appendChild(mirrorContainer);

    initializeModules();
    inializeLayouts();

    function initializeModules(modulesContainer: Element | null = null): void {
        const modules = (modulesContainer ?? document).querySelectorAll('[data-tsumiki-modulate]');
        modules.forEach(module => {
            module.parentElement!.classList.add('tsumiki-modulate-container');
            const moduleBody = module.children[0];
            if (moduleBody.classList.contains('jmodedit')) {
                return;
            }
            moduleBody.querySelectorAll('*').forEach(el => {
                el.setAttribute('tabindex', '-1');
                el.setAttribute('disabled', 'disabled');
            });
            const stateUI = module.querySelector('.tsumiki-modulate-state');
            if (stateUI) {
                moduleBody.prepend(stateUI);
            }
            moduleBody.setAttribute('data-tsumiki-modulate', module.getAttribute('data-tsumiki-modulate') ?? '');
            moduleBody.classList.add(...module.classList);
            [...module.children].forEach((children) => {
                module.before(children);
            });
            module.remove();
        });
    }

    function inializeLayouts(modulesContainer: Element | null = null): void {
        const containers = modulesContainer ? [modulesContainer] : document.querySelectorAll('.tsumiki-modulate-container');
        // initialize save button
        const saveButton = document.querySelector('#tsumiki-modulate-save');
        saveButton!.addEventListener('click', () => {
            const form = saveButton!.closest('form.save-buttons') as HTMLFormElement;
            let ordering: string[] = [];
            let visibled: string[] = [];
            let disabled: string[] = [];
            containers.forEach((container) => {
                container.querySelectorAll('[data-tsumiki-modulate]').forEach(el => {
                    const moduleId = el.getAttribute('data-tsumiki-modulate') ?? '';
                    if (!el.classList.contains('disallow-ordering')) {
                        ordering.push(moduleId);
                    }
                    if (el.querySelector('.tsumiki-modulate-state input[type=radio][value="1"]:checked')) {
                        visibled.push(moduleId);
                    }
                    if (el.querySelector('.tsumiki-modulate-state input[type=radio][value="0"]:checked')) {
                        disabled.push(moduleId);
                    }
                });
            });
            form.querySelector('[name="ordering"]')!.setAttribute('value', ordering.join(','));
            form.querySelector('[name="visibled"]')!.setAttribute('value', visibled.join(','));
            form.querySelector('[name="disabled"]')!.setAttribute('value', disabled.join(','));
            form.submit();
        });
        // initialize toggle visiblity button
        const toggleVisiblity = document.getElementById('tsumiki-modulate-visiblity');
        toggleVisiblity?.addEventListener('click', () => {
            toggleVisiblity.classList.toggle('off');
        });
        containers.forEach(container => {
            // initialize visiblity switcher
            container.querySelectorAll('.tsumiki-modulate-state input[type=radio]').forEach((el) => {
                el.addEventListener('click', e => {
                    const radio: HTMLInputElement = e.currentTarget as HTMLInputElement;
                    const value: string = radio.value;
                    const module = radio.closest('[data-tsumiki-modulate]');
                    if (module)
                        if (value == '1') {
                            // i know that dont need change classes, but it will be simple selector
                            module.classList.add('state-visible')
                            module.classList.remove('state-disable');
                        } else {
                            module.classList.add('state-disable')
                            module.classList.remove('state-visible');
                        }
                });
            });

            if (!container.querySelector('.allow-ordering')) {
                return;
            }
            // initialize dragula
            const direction = getComputedStyle(container).flexDirection.includes('row') ? 'horizontal' : 'vertical';
            dragula([container], {
                direction: direction,
                mirrorContainer: mirrorContainer,
                revertOnSpill: true,
                moves: function (el: any): any {
                    return el.classList.contains('allow-ordering');
                },
                accepts: function (el: any, target: any, source: any, sibling: any): boolean {
                    if (source !== target) return false;
                    const items = Array.from(source.children);
                    const fromIndex = items.indexOf(el);
                    const remaining = items.filter(item => item !== el);
                    const toIndex = sibling
                        ? remaining.indexOf(sibling)
                        : remaining.length;
                    const path = fromIndex < toIndex
                        ? remaining.slice(fromIndex, toIndex)
                        : remaining.slice(toIndex, fromIndex);

                    // It does not accept bypass `disallow-ordering` element.
                    return !path.some(item => item instanceof Element && item.classList.contains('disallow-ordering'));
                }
            });
        });
    }
});