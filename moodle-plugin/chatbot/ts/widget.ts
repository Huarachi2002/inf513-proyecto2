// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Floating support chat widget (compiled from ts/widget.ts).
 *
 * @module     local_chatbot/widget
 * @copyright  2026 Matias
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';

type Sender = 'user' | 'bot' | 'error';

interface SendMessageArgs {
    message: string;
    sessionid: string;
}

interface SendMessageResult {
    reply: string;
    fallback: boolean;
}

interface SubmitTicketArgs {
    sessionid: string;
    subject: string;
    ci: string;
    firstname: string;
    lastname: string;
    usertype: string;
    email: string;
    priorityid: string;
    categoryid: string;
    description: string;
}

interface TicketOption {
    id: string;
    name: string;
}

interface TicketFormData {
    priorities: TicketOption[];
    categories: TicketOption[];
    ci: string;
    email: string;
    firstname: string;
    lastname: string;
    usertype: string;
}

interface SubmitTicketResult {
    ok: boolean;
}

interface LogEntry {
    sender: Sender;
    text: string;
}

interface StoredChat {
    userid: string;
    sessionId: string;
    log: LogEntry[];
    ticketSent?: boolean;
}

const STORAGE_KEY = 'local_chatbot_chat';
const MAX_LOG = 100;
const IDENTITY_CARD_PATTERN = /^[0-9A-Za-z-]{4,30}$/;
const EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
const TICKET_FIELDS = ['firstname', 'lastname', 'email', 'usertype', 'priorityid', 'categoryid', 'subject', 'ci', 'description'];
const CHOICE_FIELDS = ['usertype', 'priorityid', 'categoryid'];
const CI_CONFLICT_ERROR_CODE = 'ticketciconflict';

const loadChat = (userid: string): StoredChat => {
    try {
        const raw = window.sessionStorage.getItem(STORAGE_KEY);
        if (raw) {
            const stored = JSON.parse(raw) as StoredChat;
            if (stored.userid === userid && typeof stored.sessionId === 'string' && Array.isArray(stored.log)) {
                return stored;
            }
        }
    } catch {
        // Storage can be unavailable (private mode, blocked): start a fresh chat.
    }
    return {userid, sessionId: window.crypto.randomUUID(), log: []};
};

const saveChat = (chat: StoredChat): void => {
    try {
        window.sessionStorage.setItem(STORAGE_KEY, JSON.stringify(chat));
    } catch {
        // Ignore: the conversation just will not survive page changes.
    }
};

const addMessage = (list: HTMLElement, text: string, sender: Sender, order = 0): void => {
    const el = document.createElement('div');
    el.style.setProperty('--i', String(order));
    el.className = `local-chatbot-msg is-${sender === 'user' ? 'user' : 'bot'}`;
    if (sender === 'error') {
        el.classList.add('is-error');
    }
    // textContent (never innerHTML) so user and server text can never inject markup.
    el.textContent = text;
    list.appendChild(el);
    list.scrollTop = list.scrollHeight;
};

const addTyping = (list: HTMLElement): HTMLElement => {
    const el = document.createElement('div');
    el.className = 'local-chatbot-msg is-bot is-typing';
    el.setAttribute('aria-label', '...');
    for (let i = 0; i < 3; i++) {
        el.appendChild(document.createElement('span'));
    }
    list.appendChild(el);
    list.scrollTop = list.scrollHeight;
    return el;
};

const callOne = async <TArgs, TResult>(methodname: string, args: TArgs, loginRequired: boolean): Promise<TResult> => {
    const [request] = Ajax.call<TArgs, TResult>([{methodname, args}], true, loginRequired);
    if (!request) {
        throw new Error('No request');
    }
    return request;
};

/**
 * Initialise the widget.
 */
export const init = (): void => {
    const root = document.querySelector<HTMLElement>('[data-region="local-chatbot"]');
    if (!root || root.dataset.initialised === '1') {
        return;
    }
    root.dataset.initialised = '1';

    const panel = root.querySelector<HTMLElement>('[data-region="panel"]');
    const list = root.querySelector<HTMLElement>('[data-region="messages"]');
    const form = root.querySelector<HTMLFormElement>('[data-region="form"]');
    const input = form?.querySelector<HTMLInputElement>('input');
    const launcher = root.querySelector<HTMLElement>('.local-chatbot-launcher');
    if (!panel || !list || !form || !input || !launcher) {
        return;
    }

    const reducedMotion = (): boolean => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const isOpen = (): boolean => root.classList.contains('is-open');
    let closeTimer: number | undefined;
    let busy = false;

    // Conversation state: the backend keeps the history per sessionId; the browser keeps a copy of the
    // transcript so it survives full page loads while navigating Moodle.
    const chat = loadChat(root.dataset.userid ?? '');
    const loggedIn = Number(root.dataset.userid ?? '0') > 0;
    const callService = <TArgs, TResult>(name: string, args: TArgs): Promise<TResult> =>
        callOne<TArgs, TResult>(loggedIn ? name : `${name}_public`, args, loggedIn);

    const push = (text: string, sender: Sender, order = 0): void => {
        addMessage(list, text, sender, order);
        chat.log.push({sender, text});
        if (chat.log.length > MAX_LOG) {
            chat.log.splice(0, chat.log.length - MAX_LOG);
        }
        saveChat(chat);
    };

    const sendButton = form.querySelector<HTMLButtonElement>('.local-chatbot-send');
    const contactButton = root.querySelector<HTMLButtonElement>('[data-action="contact"]');

    const setConversationLocked = (locked: boolean): void => {
        input.disabled = locked;
        contactButton?.toggleAttribute('disabled', locked);
        sendButton?.toggleAttribute('disabled', locked);
    };

    // The contact form is also in the template; it is moved into the conversation when needed.
    const ticket = root.querySelector<HTMLFormElement>('[data-region="ticket"]');
    const ticketDescription = ticket?.querySelector<HTMLTextAreaElement>('textarea');
    const ticketField = (name: string): HTMLInputElement | null =>
        ticket?.querySelector<HTMLInputElement>(`[name="${name}"]`) ?? null;
    const ticketControl = (name: string): HTMLElement | null =>
        ticket?.querySelector<HTMLElement>(`[data-control="${name}"]`) ?? null;
    let formDataLoaded = false;
    const ticketError = ticket?.querySelector<HTMLElement>('[data-region="ticket-error"]');
    const ticketSubmit = ticket?.querySelector<HTMLButtonElement>('button[type="submit"]');

    const setTicketError = (message: string): void => {
        if (!ticketError) {
            return;
        }
        ticketError.textContent = message;
        ticketError.hidden = message === '';
    };

    const controlOptions = (control: HTMLElement): HTMLElement[] =>
        Array.from(control.querySelectorAll<HTMLElement>('[data-value]'));

    const setControlValue = (name: string, value: string): void => {
        const control = ticketControl(name);
        const field = ticketField(name);
        if (!control || !field) {
            return;
        }
        field.value = value;
        const selectedOption = controlOptions(control).find((option) => option.dataset.value === value);
        controlOptions(control).forEach((option) => {
            const selected = option === selectedOption;
            option.setAttribute(option.getAttribute('role') === 'radio' ? 'aria-checked' : 'aria-selected', String(selected));
        });
        const label = control.querySelector<HTMLElement>('[data-select-label]');
        if (label) {
            label.textContent = selectedOption?.textContent ?? root.dataset.selectLabel ?? '';
        }
    };

    const fillSelect = (name: string, items: TicketOption[]): void => {
        const options = items.map((item) => {
            const option = document.createElement('li');
            option.setAttribute('role', 'option');
            option.setAttribute('aria-selected', 'false');
            option.tabIndex = -1;
            option.dataset.value = item.id;
            option.textContent = item.name;
            return option;
        });
        ticketControl(name)?.querySelector('[data-select-list]')?.replaceChildren(...options);
        setControlValue(name, '');
    };

    const setSelectOpen = (control: HTMLElement, open: boolean): void => {
        const selectList = control.querySelector<HTMLElement>('[data-select-list]');
        if (!selectList) {
            return;
        }
        selectList.hidden = !open;
        control.querySelector('[data-select-trigger]')?.setAttribute('aria-expanded', String(open));
        if (open) {
            selectList.scrollIntoView({block: 'nearest'});
        }
    };

    const closeSelects = (): void => {
        ticket?.querySelectorAll<HTMLElement>('[data-select]').forEach((control) => setSelectOpen(control, false));
    };

    const ticketFieldWrapper = (name: string): HTMLElement | null =>
        ticket?.querySelector<HTMLElement>(`[data-field="${name}"]`) ?? null;

    const setFieldHidden = (name: string, hidden: boolean): void => {
        const wrapper = ticketFieldWrapper(name);
        if (wrapper) {
            wrapper.hidden = hidden;
        }
    };

    const isFieldHidden = (name: string): boolean => ticketFieldWrapper(name)?.hidden ?? false;

    const focusTarget = (name: string): HTMLElement | null =>
        ticketControl(name)?.querySelector<HTMLElement>('button:not([disabled])') ?? ticketField(name);

    const focusField = (name: string, preventScroll = false): void => {
        focusTarget(name)?.focus({preventScroll});
    };

    const getFieldError = (name: string, value: string): string => {
        if (value === '') {
            return (CHOICE_FIELDS.includes(name) ? root.dataset.fieldSelect : root.dataset.fieldRequired) ?? 'Required';
        }
        if (name === 'ci' && !IDENTITY_CARD_PATTERN.test(value)) {
            return root.dataset.invalidCi ?? 'Invalid ID';
        }
        if (name === 'email' && !EMAIL_PATTERN.test(value)) {
            return root.dataset.invalidEmail ?? 'Invalid email';
        }
        return '';
    };

    const showFieldError = (name: string, message: string): void => {
        const wrapper = ticketFieldWrapper(name);
        const errorElement = wrapper?.querySelector<HTMLElement>('[data-field-error]');
        if (!wrapper || !errorElement) {
            return;
        }
        errorElement.textContent = message;
        errorElement.hidden = message === '';
        wrapper.toggleAttribute('data-invalid', message !== '');
        focusTarget(name)?.setAttribute('aria-invalid', String(message !== ''));
    };

    const validateField = (name: string): boolean => {
        if (isFieldHidden(name)) {
            return true;
        }
        const message = getFieldError(name, ticketField(name)?.value.trim() ?? '');
        showFieldError(name, message);
        return message === '';
    };

    const revalidateIfInvalid = (name: string): void => {
        if (ticketFieldWrapper(name)?.hasAttribute('data-invalid')) {
            validateField(name);
        }
    };

    const clearFieldErrors = (): void => {
        TICKET_FIELDS.forEach((name) => showFieldError(name, ''));
    };

    const fillAccountField = (name: string, value: string): void => {
        const field = ticketField(name)!;
        field.value = value;
        setFieldHidden(name, value !== '');
    };

    const loadTicketFormData = async (): Promise<void> => {
        if (formDataLoaded) {
            return;
        }
        try {
            const data = await callService<Record<string, never>, TicketFormData>('local_chatbot_get_ticket_form_data', {});
            fillSelect('priorityid', data.priorities);
            fillSelect('categoryid', data.categories);
            fillAccountField('ci', data.ci);
            fillAccountField('email', data.email);
            fillAccountField('firstname', data.firstname);
            fillAccountField('lastname', data.lastname);
            setControlValue('usertype', data.usertype);
            setFieldHidden('usertype', data.usertype !== '');
            formDataLoaded = true;
        } catch {
            setTicketError(root.dataset.ticketError ?? 'Error');
        }
    };

    const clearEditableTicketFields = (): void => {
        ['subject', 'ci', 'firstname', 'lastname', 'email'].forEach((name) => {
            const field = ticketField(name);
            if (field && !isFieldHidden(name)) {
                field.value = '';
            }
        });
        ['priorityid', 'categoryid'].forEach((name) => setControlValue(name, ''));
        if (!isFieldHidden('usertype')) {
            setControlValue('usertype', '');
        }
        if (ticketDescription) {
            ticketDescription.value = '';
        }
        clearFieldErrors();
    };

    const hideTicket = (): void => {
        ticket?.remove();
        setTicketError('');
        form.hidden = false;
    };

    const showTicket = (): void => {
        if (!ticket || !ticketDescription) {
            return;
        }
        hideTicketPrompt();
        setTicketError('');
        form.hidden = true;
        ticket.hidden = false;
        list.appendChild(ticket);
        list.scrollTop = list.scrollHeight;
        void loadTicketFormData();
        clearFieldErrors();
        const firstField = TICKET_FIELDS.find((name) => !isFieldHidden(name)) ?? 'subject';
        window.setTimeout(() => focusField(firstField, true), reducedMotion() ? 0 : 250);
    };

    // When the bot cannot answer, offer a text button instead of opening the form by itself.
    const hideTicketPrompt = (): void => {
        list.querySelector('[data-region="ticket-prompt"]')?.remove();
    };

    const showTicketPrompt = (): void => {
        if (!ticket || list.querySelector('[data-region="ticket-prompt"]')) {
            return;
        }
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'local-chatbot-ticket-cta';
        button.dataset.region = 'ticket-prompt';
        button.textContent = root.dataset.ticketCta ?? 'Open a ticket';
        button.addEventListener('click', showTicket);
        list.appendChild(button);
        list.scrollTop = list.scrollHeight;
    };

    const restartChat = (): void => {
        hideTicket();
        list.replaceChildren();
        chat.sessionId = window.crypto.randomUUID();
        chat.log = [];
        chat.ticketSent = false;
        saveChat(chat);
        setConversationLocked(false);
        showWelcome();
        input.focus();
    };

    const showRestartPrompt = (): void => {
        if (list.querySelector('[data-region="restart-prompt"]')) {
            return;
        }
        addMessage(list, root.dataset.restartPrompt ?? 'Start over?', 'bot');
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'local-chatbot-ticket-cta';
        button.dataset.region = 'restart-prompt';
        button.textContent = root.dataset.restart ?? 'Start over';
        button.addEventListener('click', restartChat);
        list.appendChild(button);
        list.scrollTop = list.scrollHeight;
    };

    const lockConversationAfterTicket = (): void => {
        chat.ticketSent = true;
        saveChat(chat);
        setConversationLocked(true);
        showRestartPrompt();
    };

    const showWelcome = (): void => {
        // Delay the pop so it plays after the panel has grown and the content has faded in.
        push(root.dataset.welcome ?? '', 'bot', 5);
    };

    // Restore the conversation after a page load (no entry animation delay).
    if (chat.log.length > 0) {
        chat.log.forEach((entry) => addMessage(list, entry.text, entry.sender));
        if (chat.ticketSent) {
            setConversationLocked(true);
            showRestartPrompt();
        }
    }

    const sendMessage = async (message: string): Promise<void> => {
        if (busy || message === '') {
            return;
        }
        busy = true;
        hideTicket();
        hideTicketPrompt();
        push(message, 'user');
        input.disabled = true;
        sendButton?.classList.add('is-sending');
        window.setTimeout(() => sendButton?.classList.remove('is-sending'), 500);
        const typing = addTyping(list);
        try {
            const result = await callService<SendMessageArgs, SendMessageResult>('local_chatbot_send_message', {
                message,
                sessionid: chat.sessionId,
            });
            typing.remove();
            push(result.reply, 'bot');
            if (result.fallback) {
                showTicketPrompt();
            }
        } catch {
            typing.remove();
            push(root.dataset.error ?? 'Error', 'error');
        } finally {
            busy = false;
            input.disabled = false;
            if (ticket?.hidden !== false) {
                input.focus();
            }
        }
    };

    root.querySelector<HTMLElement>('[data-action="contact"]')?.addEventListener('click', showTicket);

    root.querySelector<HTMLElement>('[data-action="ticket-cancel"]')?.addEventListener('click', () => {
        hideTicket();
        input.focus();
    });

    ticket?.addEventListener('click', (e: Event) => {
        const target = e.target as HTMLElement;
        const control = target.closest<HTMLElement>('[data-control]');
        const option = target.closest<HTMLElement>('[data-value]');
        const trigger = target.closest<HTMLElement>('[data-select-trigger]');
        const name = control?.dataset.control ?? '';
        if (!control?.hasAttribute('data-select')) {
            closeSelects();
        }
        if (trigger && control) {
            const willOpen = control.querySelector<HTMLElement>('[data-select-list]')?.hidden ?? false;
            closeSelects();
            setSelectOpen(control, willOpen);
        } else if (option && control && !option.hasAttribute('disabled')) {
            setControlValue(name, option.dataset.value ?? '');
            revalidateIfInvalid(name);
            if (control.hasAttribute('data-select')) {
                setSelectOpen(control, false);
                control.querySelector<HTMLElement>('[data-select-trigger]')?.focus();
            }
        }
    });

    ticket?.addEventListener('keydown', (e: KeyboardEvent) => {
        const control = (e.target as HTMLElement).closest<HTMLElement>('[data-select]');
        if (!control) {
            return;
        }
        const options = controlOptions(control);
        const current = options.indexOf(document.activeElement as HTMLElement);
        const step = {ArrowDown: 1, ArrowUp: -1}[e.key];
        if (e.key === 'Escape') {
            e.stopPropagation();
            setSelectOpen(control, false);
            control.querySelector<HTMLElement>('[data-select-trigger]')?.focus();
        } else if (step && options.length > 0) {
            e.preventDefault();
            setSelectOpen(control, true);
            options[(current + step + options.length) % options.length]?.focus();
        } else if ((e.key === 'Enter' || e.key === ' ') && current >= 0) {
            e.preventDefault();
            options[current]?.click();
        }
    });

    ticket?.addEventListener('input', (e: Event) => {
        revalidateIfInvalid((e.target as HTMLInputElement).name);
    });

    ticket?.addEventListener('submit', async (e: Event) => {
        e.preventDefault();
        if (!ticketDescription || busy) {
            return;
        }
        const invalidFields = TICKET_FIELDS.filter((name) => !validateField(name));
        if (invalidFields[0]) {
            setTicketError(root.dataset.fixFields ?? 'Check the fields');
            focusField(invalidFields[0]);
            return;
        }
        const fields = {
            subject: ticketField('subject')?.value.trim() ?? '',
            ci: ticketField('ci')?.value.trim() ?? '',
            firstname: ticketField('firstname')?.value.trim() ?? '',
            lastname: ticketField('lastname')?.value.trim() ?? '',
            usertype: ticketField('usertype')?.value ?? '',
            email: ticketField('email')?.value.trim() ?? '',
            priorityid: ticketField('priorityid')?.value ?? '',
            categoryid: ticketField('categoryid')?.value ?? '',
        };
        const description = ticketDescription.value.trim();
        setTicketError('');
        busy = true;
        if (ticketSubmit) {
            ticketSubmit.disabled = true;
        }
        try {
            const result = await callService<SubmitTicketArgs, SubmitTicketResult>('local_chatbot_submit_ticket', {
                sessionid: chat.sessionId,
                ...fields,
                description,
            });
            if (!result.ok) {
                throw new Error('Not accepted');
            }
            hideTicket();
            clearEditableTicketFields();
            push(root.dataset.ticketOk ?? 'OK', 'bot');
            lockConversationAfterTicket();
        } catch (error) {
            const failure = error as {errorcode?: string; message?: string};
            if (failure.errorcode === CI_CONFLICT_ERROR_CODE && !isFieldHidden('ci')) {
                showFieldError('ci', failure.message ?? '');
                focusField('ci');
            } else if (failure.errorcode === CI_CONFLICT_ERROR_CODE) {
                setTicketError(failure.message ?? '');
            } else {
                setTicketError(root.dataset.ticketError ?? 'Error');
            }
        } finally {
            busy = false;
            if (ticketSubmit) {
                ticketSubmit.disabled = false;
            }
        }
    });

    const open = (): void => {
        window.clearTimeout(closeTimer);
        root.classList.remove('is-closing');
        panel.hidden = false;
        // Force a reflow so the circle -> chat transition runs from the collapsed state.
        void panel.offsetWidth;
        root.classList.add('is-open');
        launcher.setAttribute('aria-expanded', 'true');
        if (list.childElementCount === 0) {
            showWelcome();
        }
        list.scrollTop = list.scrollHeight;
        input.focus({preventScroll: true});
    };

    const close = (): void => {
        root.classList.remove('is-open');
        launcher.setAttribute('aria-expanded', 'false');
        const finish = (): void => {
            // The collapsed panel and the launcher are the same circle, so this swap is invisible.
            panel.hidden = true;
            root.classList.remove('is-closing');
            launcher.focus({preventScroll: true});
        };
        if (reducedMotion()) {
            finish();
            return;
        }
        root.classList.add('is-closing');
        closeTimer = window.setTimeout(finish, 370);
    };

    const toggle = (): void => (isOpen() ? close() : open());

    root.querySelectorAll<HTMLElement>('[data-action="toggle"]').forEach((btn) => {
        btn.addEventListener('click', toggle);
    });

    root.querySelector<HTMLElement>('[data-action="reset"]')?.addEventListener('click', restartChat);

    document.addEventListener('keydown', (e: KeyboardEvent) => {
        if (e.key === 'Escape' && isOpen()) {
            close();
        }
    });

    form.addEventListener('submit', (e: Event) => {
        e.preventDefault();
        const message = input.value.trim();
        if (message === '') {
            return;
        }
        input.value = '';
        void sendMessage(message);
    });
};
