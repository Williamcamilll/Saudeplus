const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

function motionAllowed() {
    return !prefersReducedMotion.matches;
}

function createPageLoader() {
    let root = null;
    let progress = 0;
    let trickleTimer = null;

    const ensureRoot = () => {
        if (root) {
            return root;
        }

        root = document.createElement('div');
        root.className = 'page-loader';
        root.setAttribute('aria-hidden', 'true');
        root.innerHTML = '<div class="page-loader__bar"></div><div class="page-loader__glow"></div>';
        document.body.prepend(root);

        return root;
    };

    const setProgress = (value) => {
        progress = Math.max(0, Math.min(100, value));
        ensureRoot().style.setProperty('--loader-progress', `${progress}%`);
    };

    const clearTrickle = () => {
        if (!trickleTimer) {
            return;
        }

        window.clearInterval(trickleTimer);
        trickleTimer = null;
    };

    const trickle = (limit) => {
        clearTrickle();

        trickleTimer = window.setInterval(() => {
            if (progress >= limit) {
                clearTrickle();
                return;
            }

            const step = progress < 30 ? 7 : progress < 60 ? 4 : 2;
            setProgress(Math.min(limit, progress + step));
        }, 180);
    };

    return {
        begin(initial = 16, options = {}) {
            const { dimPage = false, trickleMax = 82 } = options;

            ensureRoot().classList.add('is-active');
            ensureRoot().classList.remove('is-complete');
            document.body.classList.toggle('is-page-loading', dimPage);
            setProgress(initial);
            trickle(trickleMax);
        },

        set(value) {
            setProgress(value);
        },

        done(options = {}) {
            const { immediate = false } = options;
            clearTrickle();
            setProgress(100);

            window.setTimeout(() => {
                if (!root) {
                    return;
                }

                root.classList.remove('is-active');
                document.body.classList.remove('is-page-loading');
                setProgress(0);
            }, immediate ? 0 : 320);
        },
    };
}

const pageLoader = createPageLoader();

function prepareButtonLabel(button) {
    if (!button || button.dataset.loadingReady === 'true') {
        return;
    }

    const label = document.createElement('span');
    label.className = 'btn-label';

    while (button.firstChild) {
        label.appendChild(button.firstChild);
    }

    button.appendChild(label);
    button.dataset.loadingReady = 'true';
}

function pulseElement(element, className = 'is-updating', duration = 480) {
    if (!element || !motionAllowed()) {
        return;
    }

    element.classList.remove(className);
    void element.offsetWidth;
    element.classList.add(className);

    window.setTimeout(() => {
        element.classList.remove(className);
    }, duration);
}

function resolveLoadingText(button) {
    prepareButtonLabel(button);

    const label = button.querySelector('.btn-label');
    const original = button.dataset.originalText || label.textContent.trim();
    button.dataset.originalText = original;

    const normalized = original.toLowerCase();

    if (normalized.includes('salvar')) {
        return 'Salvando...';
    }

    if (normalized.includes('excluir')) {
        return 'Excluindo...';
    }

    if (normalized.includes('aplicar')) {
        return 'Aplicando...';
    }

    if (normalized.includes('entrar') || normalized.includes('acessar')) {
        return 'Entrando...';
    }

    if (normalized.includes('cadastrar')) {
        return 'Cadastrando...';
    }

    return 'Carregando...';
}

function setButtonLoading(button) {
    if (!button || button.classList.contains('is-loading')) {
        return;
    }

    prepareButtonLabel(button);

    const label = button.querySelector('.btn-label');
    label.textContent = resolveLoadingText(button);
    button.classList.add('is-loading');
    button.disabled = true;
}

function resetButtonLoading(button) {
    if (!button) {
        return;
    }

    prepareButtonLabel(button);

    const label = button.querySelector('.btn-label');
    label.textContent = button.dataset.originalText || label.textContent;
    button.classList.remove('is-loading');
    button.disabled = false;
}

function isInternalNavigation(link) {
    const rawHref = link.getAttribute('href');

    if (!rawHref || rawHref.startsWith('#') || rawHref.startsWith('javascript:') || rawHref.startsWith('mailto:') || rawHref.startsWith('tel:')) {
        return false;
    }

    if (link.target && link.target !== '_self') {
        return false;
    }

    if (link.hasAttribute('download')) {
        return false;
    }

    const url = new URL(link.href, window.location.href);

    return url.origin === window.location.origin;
}

function confirmDelete(nome) {
    const item = nome ? ` o medicamento "${nome}"` : ' este medicamento';
    return window.confirm(`Deseja realmente excluir${item}?`);
}

function setupPageLoadingStates() {
    pageLoader.begin(16, { dimPage: false, trickleMax: 58 });

    document.addEventListener('click', (event) => {
        const link = event.target.closest('a[href]');

        if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }

        if (!isInternalNavigation(link)) {
            return;
        }

        pageLoader.begin(22, { dimPage: true, trickleMax: 84 });
    });

    document.querySelectorAll('form').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (form.dataset.submitting === 'true') {
                event.preventDefault();
                return;
            }

            form.dataset.submitting = 'true';
            form.classList.add('form-is-submitting');

            const submitter = event.submitter instanceof HTMLElement
                ? event.submitter
                : form.querySelector('button[type="submit"]');

            if (submitter && submitter.tagName === 'BUTTON') {
                setButtonLoading(submitter);
            }

            pageLoader.begin(26, { dimPage: true, trickleMax: 90 });

            window.setTimeout(() => {
                form.dataset.submitting = 'false';
                form.classList.remove('form-is-submitting');

                if (submitter && submitter.tagName === 'BUTTON') {
                    resetButtonLoading(submitter);
                }
            }, 6000);
        });
    });

    document.addEventListener('DOMContentLoaded', () => {
        pageLoader.set(70);
    });

    window.addEventListener('load', () => {
        pageLoader.done();
    });

    window.addEventListener('pageshow', () => {
        pageLoader.done({ immediate: true });
    });
}

function setupAutoHideAlerts() {
    const alerts = document.querySelectorAll('[data-autohide]');

    alerts.forEach((alert) => {
        window.setTimeout(() => {
            alert.classList.add('is-hiding');
            window.setTimeout(() => alert.remove(), 220);
        }, 4500);
    });
}

function setupPasswordToggle() {
    const toggle = document.querySelector('[data-toggle-password]');
    const input = document.querySelector('.password-field input');

    if (!toggle || !input) {
        return;
    }

    toggle.addEventListener('click', () => {
        const visible = input.type === 'text';
        input.type = visible ? 'password' : 'text';
        toggle.textContent = visible ? 'Mostrar' : 'Ocultar';
        pulseElement(toggle, 'is-updating', 320);
    });
}

function setupResultCount() {
    const countTarget = document.querySelector('[data-result-count]');
    const rows = document.querySelectorAll('[data-med-row]');

    if (!countTarget || rows.length === 0) {
        return;
    }

    countTarget.textContent = String(rows.length);
}

function setupStockPreview() {
    const stockInput = document.querySelector('[data-stock-input]');
    const minStockInput = document.querySelector('[data-min-stock-input]');
    const preview = document.querySelector('[data-stock-preview]');

    if (!stockInput || !minStockInput || !preview) {
        return;
    }

    let firstRender = true;

    const render = () => {
        const stock = Number(stockInput.value || 0);
        const minimum = Number(minStockInput.value || 0);

        preview.classList.remove('preview-warning', 'preview-success');

        if (stock <= minimum) {
            preview.classList.add('preview-warning');
            preview.textContent = `Atencao: o estoque atual (${stock}) esta no limite ou abaixo do estoque minimo (${minimum}).`;
        } else {
            preview.classList.add('preview-success');
            preview.textContent = `Situacao regular: ${stock} unidades disponiveis para estoque minimo de ${minimum}.`;
        }

        if (!firstRender) {
            pulseElement(preview);
        }

        firstRender = false;
    };

    stockInput.addEventListener('input', render);
    minStockInput.addEventListener('input', render);
    render();
}

function setupAnvisaLookup() {
    const button = document.querySelector('[data-anvisa-lookup]');
    const registroInput = document.querySelector('[data-anvisa-registro]');
    const status = document.querySelector('[data-anvisa-status]');

    if (!button || !registroInput) {
        return;
    }

    const setStatus = (message, type = '') => {
        if (!status) {
            return;
        }

        status.textContent = message;
        status.classList.remove('hint-success', 'hint-warning');

        if (type) {
            status.classList.add(type);
        }
    };

    const fill = (name, value) => {
        if (!value) {
            return;
        }

        const field = document.querySelector(`[name="${name}"]`);

        if (!field || field.value) {
            return;
        }

        field.value = value;
        field.dispatchEvent(new Event('input', { bubbles: true }));
    };

    button.addEventListener('click', async () => {
        const registro = registroInput.value.trim();

        if (!registro) {
            setStatus('Informe o registro ANVISA para buscar.', 'hint-warning');
            pulseElement(registroInput);
            return;
        }

        button.disabled = true;
        setStatus('Buscando dados pelo registro...', '');

        try {
            const response = await fetch(`anvisa_lookup.php?registro=${encodeURIComponent(registro)}`, {
                headers: { Accept: 'application/json' },
            });
            const payload = await response.json();

            if (!payload.ok) {
                setStatus(payload.message || 'Registro nao encontrado.', 'hint-warning');
                return;
            }

            const data = payload.data || {};
            fill('nome', data.nome);
            fill('categoria', data.categoria);
            fill('principio_ativo', data.principio_ativo);
            fill('dosagem', data.dosagem);
            fill('apresentacao', data.apresentacao);
            fill('fabricante', data.fabricante);
            fill('descricao', data.descricao);
            setStatus(`Dados preenchidos via ${payload.source}.`, 'hint-success');
        } catch (error) {
            setStatus('Nao foi possivel consultar o registro agora.', 'hint-warning');
        } finally {
            button.disabled = false;
        }
    });
}

function setupDcbSuggestions() {
    const input = document.querySelector('[data-dcb-input]');
    const list = document.getElementById('dcb-suggestions');
    const status = document.querySelector('[data-dcb-status]');

    if (!input || !list) {
        return;
    }

    let timer = null;
    let controller = null;

    input.addEventListener('input', () => {
        window.clearTimeout(timer);
        const query = input.value.trim();

        if (query.length < 2) {
            list.replaceChildren();
            if (status) {
                status.textContent = 'Digite para consultar a lista DCB vigente da ANVISA.';
            }
            return;
        }

        timer = window.setTimeout(async () => {
            controller?.abort();
            controller = new AbortController();

            if (status) {
                status.textContent = 'Consultando DCB 2026...';
            }

            try {
                const response = await fetch(`api/dcb.php?q=${encodeURIComponent(query)}&limit=12&pretty=0`, {
                    headers: { Accept: 'application/json' },
                    cache: 'no-store',
                    signal: controller.signal,
                });
                const payload = await response.json();
                const rows = response.ok && Array.isArray(payload.data) ? payload.data : [];
                list.replaceChildren();

                rows.forEach((row) => {
                    const option = document.createElement('option');
                    option.value = row.denominacao;
                    option.label = `DCB ${row.codigo_dcb}${row.cas ? ` | CAS ${row.cas}` : ''}`;
                    list.appendChild(option);
                });

                if (status) {
                    status.textContent = rows.length
                        ? `${rows.length} referencia(s) oficial(is) encontrada(s).`
                        : 'Nenhuma denominacao DCB encontrada.';
                }
            } catch (error) {
                if (error.name !== 'AbortError' && status) {
                    status.textContent = 'A consulta DCB nao esta disponivel agora.';
                }
            }
        }, 280);
    });
}

function setupTopbarState() {
    const topbar = document.querySelector('.topbar');

    if (!topbar) {
        return;
    }

    const sync = () => {
        topbar.classList.toggle('is-scrolled', window.scrollY > 8);
    };

    sync();
    window.addEventListener('scroll', sync, { passive: true });
}

function setupTopbarToggle() {
    const topbar = document.querySelector('.topbar');
    const toggle = document.querySelector('.topbar-toggle');
    const panel = document.getElementById('sidebar-panel');
    const backdrop = document.querySelector('[data-sidebar-backdrop]');

    if (!topbar || !toggle || !panel || !backdrop) {
        return;
    }

    toggle.setAttribute('aria-expanded', 'false');

    const closeMenu = () => {
        const icon = toggle.querySelector('i');
        topbar.classList.remove('is-open');
        document.body.classList.remove('sidebar-open');
        toggle.setAttribute('aria-expanded', 'false');
        toggle.setAttribute('aria-label', 'Abrir menu');
        backdrop.setAttribute('tabindex', '-1');

        if (icon) {
            icon.className = 'fa-solid fa-bars';
        }
    };

    const openMenu = () => {
        const icon = toggle.querySelector('i');
        topbar.classList.add('is-open');
        document.body.classList.add('sidebar-open');
        toggle.setAttribute('aria-expanded', 'true');
        toggle.setAttribute('aria-label', 'Fechar menu');
        backdrop.setAttribute('tabindex', '0');

        if (icon) {
            icon.className = 'fa-solid fa-xmark';
        }
    };

    toggle.addEventListener('click', () => {
        if (topbar.classList.contains('is-open')) {
            closeMenu();
            return;
        }

        openMenu();
    });

    backdrop.addEventListener('click', closeMenu);
    panel.querySelectorAll('a[href]').forEach((link) => link.addEventListener('click', closeMenu));

    window.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeMenu();
            toggle.focus();
        }
    });

    window.addEventListener('resize', () => {
        if (window.innerWidth > 980) {
            closeMenu();
        }
    });
}

function setupSidebarCollapse() {
    const button = document.querySelector('[data-sidebar-collapse]');

    if (!button) {
        return;
    }

    const render = () => {
        const collapsed = document.documentElement.dataset.sidebar === 'collapsed';
        const icon = button.querySelector('i');

        button.setAttribute('aria-label', collapsed ? 'Expandir menu' : 'Recolher menu');
        button.title = collapsed ? 'Expandir menu' : 'Recolher menu';
        button.setAttribute('aria-pressed', collapsed ? 'true' : 'false');

        if (icon) {
            icon.className = `fa-solid ${collapsed ? 'fa-chevron-right' : 'fa-chevron-left'}`;
        }
    };

    button.addEventListener('click', () => {
        const collapsed = document.documentElement.dataset.sidebar === 'collapsed';
        const next = collapsed ? 'expanded' : 'collapsed';
        document.documentElement.dataset.sidebar = next;
        localStorage.setItem('saude-sidebar', next);
        render();
    });

    render();
}

function setupFieldFocusStates() {
    const fields = document.querySelectorAll('.field');

    fields.forEach((field) => {
        const controls = field.querySelectorAll('input, select, textarea');

        controls.forEach((control) => {
            control.addEventListener('focus', () => {
                field.classList.add('is-focused');
            });

            control.addEventListener('blur', () => {
                field.classList.remove('is-focused');
            });
        });
    });
}

function setupFilterFeedback() {
    const form = document.querySelector('[data-filter-form]');

    if (!form) {
        return;
    }

    const primaryButton = form.querySelector('button[type="submit"]');
    const controls = form.querySelectorAll('input, select');

    controls.forEach((control) => {
        const handler = () => pulseElement(primaryButton);
        control.addEventListener('input', handler);
        control.addEventListener('change', handler);
    });
}

function setupLiveMedicineFilter() {
    const form = document.querySelector('[data-live-filter]');
    const input = form && form.querySelector('input[name="q"]');
    const countTarget = document.querySelector('[data-result-count]');
    const rows = Array.from(document.querySelectorAll('[data-med-row]'));

    if (!form || !input || rows.length === 0) {
        return;
    }

    const render = () => {
        const query = input.value.trim().toLowerCase();
        let visible = 0;

        rows.forEach((row) => {
            const matches = query === '' || (row.dataset.searchText || '').includes(query);
            row.classList.toggle('is-filtered-out', !matches);

            if (matches) {
                visible++;
            }
        });

        if (countTarget) {
            countTarget.textContent = String(visible);
        }
    };

    input.addEventListener('input', render);
    render();
}

function setupTableExport() {
    const button = document.querySelector('[data-export-table]');
    const table = document.querySelector('[data-export-source]');

    if (!button || !table) {
        return;
    }

    const normalize = (value) => `"${value.replace(/"/g, '""').replace(/\s+/g, ' ').trim()}"`;

    button.addEventListener('click', () => {
        const rows = Array.from(table.querySelectorAll('tr'))
            .filter((row) => !row.classList.contains('is-filtered-out'))
            .map((row) => Array.from(row.children)
                .filter((cell) => !cell.classList.contains('col-actions'))
                .map((cell) => normalize(cell.textContent))
                .join(';'))
            .filter(Boolean);

        if (rows.length === 0) {
            return;
        }

        const blob = new Blob([`\uFEFF${rows.join('\n')}`], { type: 'text/csv;charset=utf-8' });
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = button.dataset.exportTable || 'exportacao.csv';
        document.body.appendChild(link);
        link.click();
        link.remove();
        URL.revokeObjectURL(url);
    });
}

function setupPrintPage() {
    const button = document.querySelector('[data-print-page]');

    if (!button) {
        return;
    }

    button.addEventListener('click', () => window.print());
}

function setupThemeToggle() {
    const buttons = Array.from(document.querySelectorAll('[data-theme-toggle]'));

    if (buttons.length === 0) {
        return;
    }

    const render = () => {
        const dark = document.documentElement.dataset.theme === 'dark';
        const themeMeta = document.querySelector('meta[name="theme-color"]');

        buttons.forEach((button) => {
            const icon = button.querySelector('i');
            const label = button.querySelector('span');

            if (icon) {
                icon.className = `fa-solid ${dark ? 'fa-sun' : 'fa-moon'}`;
            }

            if (label) {
                label.textContent = dark ? 'Claro' : 'Escuro';
            }

            button.setAttribute('aria-label', dark ? 'Ativar tema claro' : 'Ativar tema escuro');
            button.title = dark ? 'Ativar tema claro' : 'Ativar tema escuro';
        });

        if (themeMeta) {
            themeMeta.content = dark ? '#0d1722' : '#0f2a44';
        }
    };

    buttons.forEach((button) => {
        button.addEventListener('click', () => {
            const next = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
            document.documentElement.dataset.theme = next;
            localStorage.setItem('saude-theme', next);
            render();
        });
    });

    render();
}

function debounce(callback, wait = 250) {
    let timer = null;

    return (...args) => {
        window.clearTimeout(timer);
        timer = window.setTimeout(() => callback(...args), wait);
    };
}

function setupResponsiveTables() {
    document.querySelectorAll('.table').forEach((table) => {
        const headers = Array.from(table.querySelectorAll('thead th'))
            .map((header) => header.textContent.trim());

        table.querySelectorAll('tbody tr').forEach((row) => {
            Array.from(row.children).forEach((cell, index) => {
                if (cell.tagName !== 'TD' || cell.hasAttribute('colspan') || cell.dataset.label) {
                    return;
                }

                cell.dataset.label = headers[index] || '';
            });
        });
    });
}

function setupFormErgonomics() {
    document.querySelectorAll('input[name="cpf"], input[name="cns"]').forEach((input) => {
        input.inputMode = 'numeric';
    });

    document.querySelectorAll('input[name="telefone"]').forEach((input) => {
        input.inputMode = 'tel';
        input.autocomplete = 'tel';
    });

    document.querySelectorAll('input[name="email"]').forEach((input) => {
        input.inputMode = 'email';
        input.autocomplete = 'email';
    });

    document.querySelectorAll('textarea').forEach((textarea) => {
        const resize = () => {
            textarea.style.height = 'auto';
            textarea.style.height = `${Math.min(280, Math.max(96, textarea.scrollHeight))}px`;
        };

        textarea.addEventListener('input', resize);
        resize();
    });
}

function setupMobileDock() {
    const menuButton = document.querySelector('[data-mobile-menu]');
    const topbarToggle = document.querySelector('.topbar-toggle');

    if (!menuButton || !topbarToggle) {
        return;
    }

    menuButton.addEventListener('click', () => {
        topbarToggle.click();
    });
}

function setupGlobalSearch() {
    const dialog = document.querySelector('[data-global-search]');
    const input = document.querySelector('[data-global-search-input]');
    const results = document.querySelector('[data-global-search-results]');
    const spinner = document.querySelector('[data-global-search-spinner]');
    const triggers = document.querySelectorAll('[data-global-search-trigger]');
    const closeButton = document.querySelector('[data-global-search-close]');

    if (!dialog || !input || !results || triggers.length === 0) {
        return;
    }

    let controller = null;

    const open = () => {
        if (typeof dialog.showModal === 'function') {
            if (!dialog.open) {
                dialog.showModal();
            }
        } else {
            dialog.setAttribute('open', '');
        }

        window.setTimeout(() => input.focus(), 40);
    };

    const close = () => {
        if (typeof dialog.close === 'function' && dialog.open) {
            dialog.close();
        } else {
            dialog.removeAttribute('open');
        }
    };

    const createResult = (item) => {
        const link = document.createElement('a');
        link.className = `global-search-result is-${item.type}`;
        link.href = item.url;

        const icon = document.createElement('span');
        icon.className = 'global-search-result__icon';
        icon.innerHTML = `<i class="fa-solid ${item.type === 'paciente' ? 'fa-hospital-user' : 'fa-capsules'}" aria-hidden="true"></i>`;

        const copy = document.createElement('span');
        copy.className = 'global-search-result__copy';

        const title = document.createElement('strong');
        title.textContent = item.title || '';
        const subtitle = document.createElement('small');
        subtitle.textContent = item.subtitle || '';
        const meta = document.createElement('span');
        meta.textContent = item.meta || '';

        copy.append(title, subtitle, meta);

        const arrow = document.createElement('i');
        arrow.className = 'fa-solid fa-arrow-right global-search-result__arrow';
        arrow.setAttribute('aria-hidden', 'true');

        link.append(icon, copy, arrow);
        return link;
    };

    const renderMessage = (iconName, titleText, detailText) => {
        results.replaceChildren();
        const state = document.createElement('div');
        state.className = 'global-search__empty';
        state.innerHTML = `<i class="fa-solid ${iconName}" aria-hidden="true"></i>`;

        const title = document.createElement('strong');
        title.textContent = titleText;
        const detail = document.createElement('span');
        detail.textContent = detailText;
        state.append(title, detail);
        results.append(state);
    };

    const renderGroups = (groups) => {
        results.replaceChildren();
        const definitions = [
            ['medicamentos', 'Medicamentos'],
            ['pacientes', 'Pacientes'],
        ];

        let total = 0;

        definitions.forEach(([key, label]) => {
            const items = Array.isArray(groups[key]) ? groups[key] : [];

            if (items.length === 0) {
                return;
            }

            total += items.length;
            const section = document.createElement('section');
            section.className = 'global-search-group';
            const heading = document.createElement('h3');
            heading.textContent = label;
            section.append(heading);
            items.forEach((item) => section.append(createResult(item)));
            results.append(section);
        });

        if (total === 0) {
            renderMessage('fa-magnifying-glass', 'Nenhum resultado encontrado', 'Tente outro nome, documento, lote ou principio ativo.');
        }
    };

    const search = debounce(async () => {
        const query = input.value.trim();

        if (query.length < 2) {
            renderMessage('fa-wand-magic-sparkles', 'Digite ao menos 2 caracteres', 'Pesquise medicamentos, lotes, pacientes, CPF ou CNS.');
            return;
        }

        if (controller) {
            controller.abort();
        }

        controller = new AbortController();
        spinner.hidden = false;

        try {
            const response = await fetch(`api/search.php?q=${encodeURIComponent(query)}&limit=8&pretty=0`, {
                headers: { Accept: 'application/json' },
                signal: controller.signal,
            });

            if (!response.ok) {
                throw new Error('Busca indisponivel');
            }

            const payload = await response.json();
            renderGroups(payload.groups || {});
        } catch (error) {
            if (error.name !== 'AbortError') {
                renderMessage('fa-triangle-exclamation', 'Nao foi possivel pesquisar', 'Verifique a conexao com o banco e tente novamente.');
            }
        } finally {
            spinner.hidden = true;
        }
    }, 280);

    triggers.forEach((trigger) => trigger.addEventListener('click', open));
    input.addEventListener('input', search);
    closeButton?.addEventListener('click', close);

    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) {
            close();
        }
    });

    document.addEventListener('keydown', (event) => {
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
            event.preventDefault();
            open();
        }
    });

    if (window.location.hash === '#buscar') {
        open();
        window.history.replaceState(null, '', `${window.location.pathname}${window.location.search}`);
    }
}

function setupConnectionMonitor() {
    const toast = document.querySelector('[data-connection-status]');
    const sidebarStatus = document.querySelector('[data-system-status]');

    if (!toast && !sidebarStatus) {
        return;
    }

    const render = (connected, message) => {
        if (sidebarStatus) {
            sidebarStatus.classList.toggle('is-offline', !connected);
            const label = sidebarStatus.querySelector('span:not(.sidebar-status__dot)');
            const detail = sidebarStatus.querySelector('small');

            if (label) {
                label.textContent = connected ? 'Sistema conectado' : 'Sistema sem conexao';
            }

            if (detail) {
                detail.textContent = message;
            }
        }

        if (toast) {
            toast.hidden = false;
            toast.className = `connection-status ${connected ? 'is-online' : 'is-offline'}`;
            toast.innerHTML = `<i class="fa-solid ${connected ? 'fa-circle-check' : 'fa-cloud-arrow-down'}" aria-hidden="true"></i><span>${message}</span>`;
            window.clearTimeout(Number(toast.dataset.hideTimer || 0));
            const timer = window.setTimeout(() => {
                toast.hidden = true;
            }, 5000);
            toast.dataset.hideTimer = String(timer);
        }
    };

    const verify = async () => {
        if (!navigator.onLine) {
            render(false, 'Sem acesso a rede');
            return;
        }

        try {
            const response = await fetch('api/health.php?pretty=0', {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
            });
            const payload = await response.json();
            const connected = response.ok && payload.ok === true;
            render(connected, connected ? 'Banco central ativo' : 'Banco indisponivel');
        } catch (error) {
            render(false, 'Nao foi possivel acessar a API');
        }
    };

    window.addEventListener('online', verify);
    window.addEventListener('offline', () => render(false, 'Sem acesso a rede'));
    verify();
}

function setupInstallableApp() {
    const buttons = document.querySelectorAll('[data-install-app]');
    let installPrompt = null;

    if ('serviceWorker' in navigator && (window.isSecureContext || location.hostname === 'localhost')) {
        navigator.serviceWorker.register('sw.js').catch(() => {});
    }

    window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        installPrompt = event;
        buttons.forEach((button) => {
            button.hidden = false;
        });
    });

    buttons.forEach((button) => {
        button.addEventListener('click', async () => {
            if (!installPrompt) {
                return;
            }

            installPrompt.prompt();
            await installPrompt.userChoice;
            installPrompt = null;
            button.hidden = true;
        });
    });
}

function setupScrollTop() {
    const button = document.querySelector('[data-scroll-top]');

    if (!button) {
        return;
    }

    const render = () => {
        button.classList.toggle('is-visible', window.scrollY > 520);
    };

    button.addEventListener('click', () => {
        window.scrollTo({ top: 0, behavior: motionAllowed() ? 'smooth' : 'auto' });
    });
    window.addEventListener('scroll', render, { passive: true });
    render();
}

function setupMotionReveal() {
    const targets = Array.from(document.querySelectorAll(
        '.hero-card, .card, .stat-card, .info-card, .metric-pill, .list-row, .table tbody tr, .login-showcase, .login-card, .alert, .report-card, .report-metric, .central-card, .central-metrics article'
    ));

    if (targets.length === 0) {
        return;
    }

    if (!motionAllowed()) {
        targets.forEach((target) => target.classList.add('is-visible'));
        return;
    }

    document.body.classList.add('motion-ui');

    const observer = 'IntersectionObserver' in window
        ? new IntersectionObserver((entries, activeObserver) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) {
                    return;
                }

                entry.target.classList.add('is-visible');
                activeObserver.unobserve(entry.target);
            });
        }, {
            threshold: 0.08,
            rootMargin: '0px 0px -8% 0px',
        })
        : null;

    targets.forEach((target, index) => {
        target.classList.add('reveal-item');
        target.style.setProperty('--reveal-delay', `${Math.min(index * 34, 260)}ms`);

        if (target.getBoundingClientRect().top < window.innerHeight * 0.9) {
            target.classList.add('is-visible');
        }

        if (observer) {
            observer.observe(target);
        } else {
            target.classList.add('is-visible');
        }
    });
}

function animateCount(element) {
    if (element.dataset.countAnimated === 'true') {
        return;
    }

    const original = element.textContent.trim();

    if (!/^\d+$/.test(original)) {
        return;
    }

    const end = Number(original);

    if (!Number.isFinite(end)) {
        return;
    }

    element.dataset.countAnimated = 'true';

    if (!motionAllowed() || end === 0) {
        element.textContent = String(end);
        return;
    }

    const duration = Math.min(1200, 500 + end * 18);
    const start = performance.now();

    const step = (timestamp) => {
        const progress = Math.min((timestamp - start) / duration, 1);
        const eased = 1 - Math.pow(1 - progress, 3);
        element.textContent = String(Math.round(end * eased));

        if (progress < 1) {
            window.requestAnimationFrame(step);
        }
    };

    window.requestAnimationFrame(step);
}

function setupCountAnimations() {
    const counters = Array.from(document.querySelectorAll(
        '.stat-card strong, .summary-item strong, [data-result-count]'
    )).filter((element) => /^\d+$/.test(element.textContent.trim()));

    if (counters.length === 0) {
        return;
    }

    if (!motionAllowed() || !('IntersectionObserver' in window)) {
        counters.forEach(animateCount);
        return;
    }

    const observer = new IntersectionObserver((entries, activeObserver) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) {
                return;
            }

            animateCount(entry.target);
            activeObserver.unobserve(entry.target);
        });
    }, {
        threshold: 0.5,
    });

    counters.forEach((counter) => observer.observe(counter));
}

function setupViaCep() {
    document.querySelectorAll('[data-address-form]').forEach((form) => {
        const cepInput = form.querySelector('[data-cep]');
        const searchButton = form.querySelector('[data-cep-search]');
        const status = form.querySelector('[data-cep-status]');

        if (!cepInput) {
            return;
        }

        const setStatus = (message, state = '') => {
            if (!status) {
                return;
            }

            status.textContent = message;
            status.dataset.state = state;
        };

        const searchCep = async () => {
            const cep = cepInput.value.replace(/\D/g, '');

            if (cep.length !== 8) {
                setStatus('Informe um CEP com 8 digitos.', 'error');
                return;
            }

            setStatus('Consultando ViaCEP...', 'loading');
            searchButton?.setAttribute('disabled', 'disabled');

            try {
                const response = await fetch(`https://viacep.com.br/ws/${cep}/json/`, {
                    headers: { Accept: 'application/json' },
                });

                if (!response.ok) {
                    throw new Error('Consulta indisponivel.');
                }

                const address = await response.json();

                if (address.erro) {
                    throw new Error('CEP nao encontrado.');
                }

                const fields = {
                    '[data-address-street]': address.logradouro,
                    '[data-address-neighborhood]': address.bairro,
                    '[data-address-city]': address.localidade,
                    '[data-address-state]': address.uf,
                };

                Object.entries(fields).forEach(([selector, value]) => {
                    const input = form.querySelector(selector);

                    if (input && value) {
                        input.value = value;
                        input.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                });

                cepInput.value = `${cep.slice(0, 5)}-${cep.slice(5)}`;
                setStatus('Endereco preenchido pelo ViaCEP.', 'success');
                form.querySelector('[name="numero"]')?.focus();
            } catch (error) {
                setStatus(error.message || 'Nao foi possivel consultar o CEP.', 'error');
            } finally {
                searchButton?.removeAttribute('disabled');
            }
        };

        cepInput.addEventListener('input', () => {
            const digits = cepInput.value.replace(/\D/g, '').slice(0, 8);
            cepInput.value = digits.length > 5
                ? `${digits.slice(0, 5)}-${digits.slice(5)}`
                : digits;
        });
        cepInput.addEventListener('blur', () => {
            if (cepInput.value.replace(/\D/g, '').length === 8) {
                searchCep();
            }
        });
        searchButton?.addEventListener('click', searchCep);
    });
}

function setupCoordinatePickers() {
    if (!window.L) {
        return;
    }

    document.querySelectorAll('[data-coordinate-picker]').forEach((mapElement) => {
        const form = mapElement.closest('form');
        const latitudeInput = form?.querySelector('[data-latitude]');
        const longitudeInput = form?.querySelector('[data-longitude]');

        if (!form || !latitudeInput || !longitudeInput) {
            return;
        }

        const defaultLat = Number(mapElement.dataset.defaultLat || -14.235);
        const defaultLng = Number(mapElement.dataset.defaultLng || -51.9253);
        const defaultZoom = Number(mapElement.dataset.defaultZoom || 4);
        const readOnly = mapElement.dataset.mapReadonly === 'true';
        const savedLat = Number(latitudeInput.value);
        const savedLng = Number(longitudeInput.value);
        const hasSavedPoint = Number.isFinite(savedLat) && Number.isFinite(savedLng)
            && latitudeInput.value !== '' && longitudeInput.value !== '';
        const map = window.L.map(mapElement, {
            zoomControl: true,
            scrollWheelZoom: false,
        }).setView(
            hasSavedPoint ? [savedLat, savedLng] : [defaultLat, defaultLng],
            hasSavedPoint ? 16 : defaultZoom
        );
        let marker = null;

        window.L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
        }).addTo(map);

        const setPoint = (lat, lng, center = false) => {
            const roundedLat = Number(lat).toFixed(7);
            const roundedLng = Number(lng).toFixed(7);
            latitudeInput.value = roundedLat;
            longitudeInput.value = roundedLng;

            if (!marker) {
                marker = window.L.marker([lat, lng]).addTo(map);
            } else {
                marker.setLatLng([lat, lng]);
            }

            if (center) {
                map.setView([lat, lng], 16);
            }
        };

        if (hasSavedPoint) {
            setPoint(savedLat, savedLng);
        }

        if (!readOnly) {
            map.on('click', (event) => setPoint(event.latlng.lat, event.latlng.lng));
        }

        form.querySelector('[data-clear-coordinates]')?.addEventListener('click', () => {
            if (readOnly) {
                return;
            }
            latitudeInput.value = '';
            longitudeInput.value = '';

            if (marker) {
                marker.remove();
                marker = null;
            }
        });

        form.querySelector('[data-use-current-location]')?.addEventListener('click', () => {
            if (readOnly) {
                return;
            }
            if (!navigator.geolocation) {
                window.alert('Geolocalizacao nao disponivel neste aparelho.');
                return;
            }

            navigator.geolocation.getCurrentPosition(
                (position) => setPoint(position.coords.latitude, position.coords.longitude, true),
                () => window.alert('Nao foi possivel obter a localizacao atual.'),
                { enableHighAccuracy: true, timeout: 10000 }
            );
        });

        window.setTimeout(() => map.invalidateSize(), 100);
    });
}

function setupOperationalMap() {
    const mapElement = document.querySelector('[data-operational-map]');
    const payload = document.getElementById('map-locations');

    if (!mapElement || !payload || !window.L) {
        return;
    }

    let locations = [];

    try {
        locations = JSON.parse(payload.textContent || '[]');
    } catch (error) {
        locations = [];
    }

    const zoom = Number(mapElement.dataset.mapZoom || 12);
    const map = window.L.map(mapElement, {
        zoomControl: true,
        scrollWheelZoom: true,
    }).setView([-14.235, -51.9253], 4);
    const groups = {
        unidade: window.L.layerGroup().addTo(map),
        paciente: window.L.layerGroup().addTo(map),
    };
    const points = [];

    window.L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    }).addTo(map);

    locations.forEach((location) => {
        const lat = Number(location.latitude);
        const lng = Number(location.longitude);
        const type = location.type === 'unidade' ? 'unidade' : 'paciente';

        if (!Number.isFinite(lat) || !Number.isFinite(lng)) {
            return;
        }

        const popup = document.createElement('div');
        popup.className = 'map-popup';
        const title = document.createElement('strong');
        title.textContent = String(location.name || 'Local');
        const subtitle = document.createElement('span');
        subtitle.textContent = String(location.subtitle || '');
        const link = document.createElement('a');
        link.href = String(location.href || '#');
        link.textContent = type === 'unidade' ? 'Abrir unidade' : 'Abrir paciente';
        popup.append(title, subtitle, link);

        window.L.circleMarker([lat, lng], {
            radius: type === 'unidade' ? 10 : 7,
            color: type === 'unidade' ? '#0f766e' : '#155e75',
            fillColor: type === 'unidade' ? '#2dd4bf' : '#38bdf8',
            fillOpacity: 0.88,
            weight: 3,
        }).bindPopup(popup).addTo(groups[type]);
        points.push([lat, lng]);
    });

    if (points.length === 1) {
        map.setView(points[0], zoom);
    } else if (points.length > 1) {
        const bounds = window.L.latLngBounds(points);
        map.fitBounds(bounds.pad(0.16), { maxZoom: zoom });
        window.L.rectangle(bounds.pad(0.08), {
            color: '#0f766e',
            weight: 1,
            fillColor: '#5eead4',
            fillOpacity: 0.06,
            dashArray: '7 7',
            interactive: false,
        }).addTo(map);
    }

    document.querySelectorAll('[data-map-filter]').forEach((filter) => {
        filter.addEventListener('change', () => {
            const type = filter.dataset.mapFilter;
            const group = groups[type];

            if (!group) {
                return;
            }

            if (filter.checked) {
                group.addTo(map);
            } else {
                group.removeFrom(map);
            }
        });
    });

    window.setTimeout(() => map.invalidateSize(), 120);
}

function setupReportCharts() {
    const payload = document.getElementById('report-chart-data');

    if (!payload || !window.Chart) {
        return;
    }

    let data;

    try {
        data = JSON.parse(payload.textContent || '{}');
    } catch (error) {
        return;
    }

    const isDark = document.documentElement.dataset.theme === 'dark';
    const textColor = isDark ? '#dbeafe' : '#24445b';
    const gridColor = isDark ? 'rgba(148, 163, 184, 0.18)' : 'rgba(36, 68, 91, 0.12)';
    const palette = ['#0f766e', '#0284c7', '#65a30d', '#d97706', '#dc2626', '#7c3aed', '#0891b2', '#be123c', '#4f46e5', '#15803d'];

    window.Chart.defaults.color = textColor;
    window.Chart.defaults.font.family = 'Inter, ui-sans-serif, system-ui, sans-serif';
    window.Chart.defaults.animation.duration = motionAllowed() ? 650 : 0;

    const baseOptions = {
        responsive: true,
        maintainAspectRatio: false,
        interaction: { mode: 'index', intersect: false },
        plugins: {
            legend: {
                position: 'bottom',
                labels: { usePointStyle: true, boxWidth: 8, padding: 18 },
            },
            tooltip: { padding: 12 },
        },
        scales: {
            x: { grid: { display: false }, ticks: { color: textColor } },
            y: { beginAtZero: true, grid: { color: gridColor }, ticks: { color: textColor, precision: 0 } },
        },
    };

    const charts = {
        movements: {
            type: 'bar',
            data: {
                labels: data.movements?.labels || [],
                datasets: [
                    { label: 'Entradas', data: data.movements?.entries || [], backgroundColor: '#0f766e', borderRadius: 5 },
                    { label: 'Saidas', data: data.movements?.exits || [], backgroundColor: '#0284c7', borderRadius: 5 },
                ],
            },
            options: baseOptions,
        },
        most_used: {
            type: 'bar',
            data: {
                labels: data.most_used?.labels || [],
                datasets: [{ label: 'Unidades dispensadas', data: data.most_used?.values || [], backgroundColor: '#0284c7', borderRadius: 5 }],
            },
            options: {
                ...baseOptions,
                indexAxis: 'y',
                plugins: { ...baseOptions.plugins, legend: { display: false } },
            },
        },
        stock_value: {
            type: 'doughnut',
            data: {
                labels: data.stock_value?.labels || [],
                datasets: [{
                    data: data.stock_value?.values || [],
                    backgroundColor: palette,
                    borderColor: isDark ? '#102a3c' : '#ffffff',
                    borderWidth: 3,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '62%',
                plugins: {
                    legend: baseOptions.plugins.legend,
                    tooltip: {
                        callbacks: {
                            label: (context) => `${context.label}: ${Number(context.raw || 0).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' })}`,
                        },
                    },
                },
            },
        },
        expiry_losses: {
            type: 'line',
            data: {
                labels: data.expiry_losses?.labels || [],
                datasets: [{
                    label: 'Unidades perdidas',
                    data: data.expiry_losses?.values || [],
                    borderColor: '#dc2626',
                    backgroundColor: 'rgba(220, 38, 38, 0.12)',
                    fill: true,
                    tension: 0.32,
                    pointRadius: 3,
                }],
            },
            options: baseOptions,
        },
        critical_by_sector: {
            type: 'bar',
            data: {
                labels: data.critical_by_sector?.labels || [],
                datasets: [{ label: 'Itens criticos', data: data.critical_by_sector?.values || [], backgroundColor: '#d97706', borderRadius: 5 }],
            },
            options: {
                ...baseOptions,
                indexAxis: 'y',
                plugins: { ...baseOptions.plugins, legend: { display: false } },
            },
        },
    };

    document.querySelectorAll('[data-report-chart]').forEach((canvas) => {
        const config = charts[canvas.dataset.reportChart];

        if (config) {
            new window.Chart(canvas, config);
        }
    });
}

function setupSessionTimeout() {
    const minutes = Number(document.body?.dataset.sessionTimeout || 0);

    if (!Number.isFinite(minutes) || minutes <= 0) {
        return;
    }

    window.setTimeout(() => {
        window.location.href = 'logout.php?reason=expired';
    }, minutes * 60 * 1000);
}

setupPageLoadingStates();

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('button.btn').forEach(prepareButtonLabel);
    setupAutoHideAlerts();
    setupPasswordToggle();
    setupResultCount();
    setupStockPreview();
    setupAnvisaLookup();
    setupDcbSuggestions();
    setupTopbarState();
    setupTopbarToggle();
    setupSidebarCollapse();
    setupFieldFocusStates();
    setupFilterFeedback();
    setupLiveMedicineFilter();
    setupTableExport();
    setupPrintPage();
    setupThemeToggle();
    setupResponsiveTables();
    setupFormErgonomics();
    setupMobileDock();
    setupGlobalSearch();
    setupConnectionMonitor();
    setupInstallableApp();
    setupScrollTop();
    setupMotionReveal();
    setupCountAnimations();
    setupViaCep();
    setupCoordinatePickers();
    setupOperationalMap();
    setupReportCharts();
    setupSessionTimeout();
});
