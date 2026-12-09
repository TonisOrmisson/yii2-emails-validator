(() => {
    let instanceCounter = 0;

    class EmailsValidator extends HTMLElement {
        constructor() {
            super();
            this.instanceId = `emails-validator-${++instanceCounter}`;
        }

        connectedCallback() {
            if (this.form) return;
            this.apiBase = this.getAttribute('api-base') || '';
            this.csrfToken = this.getAttribute('csrf-token') || '';
            this.displayFlashMessages = this.getAttribute('display-flash-messages') !== '0';
            let messages = {};
            try {
                messages = JSON.parse(this.getAttribute('messages') || '{}') || {};
            } catch (error) {
                messages = {};
            }
            // the English text is the key, as in the Laravel JSON catalogs; the Blade view passes the translations
            this.messages = messages;
            this.renderForm();
        }

        t(key, params = {}) {
            return Object.entries(params).reduce(
                (text, [name, value]) => text.split(`{${name}}`).join(String(value)),
                this.messages[key] ?? key,
            );
        }

        renderForm() {
            // the input card: its header button shows and hides the form
            const card = document.createElement('section');
            card.classList.add('card');
            const header = document.createElement('div');
            header.classList.add('card-header');
            header.textContent = this.t('Input');
            this.toggle = document.createElement('button');
            this.toggle.type = 'button';
            this.toggle.classList.add('toggle');
            this.toggle.textContent = this.t('Show/hide');
            this.toggle.setAttribute('aria-controls', `${this.instanceId}-form`);
            this.toggle.setAttribute('aria-expanded', 'true');
            this.toggle.addEventListener('click', () => this.showInput(this.form.hidden));
            header.append(this.toggle);

            this.form = document.createElement('form');
            this.form.id = `${this.instanceId}-form`;
            this.form.classList.add('card-body');
            this.form.addEventListener('submit', (event) => this.submit(event));
            card.append(header, this.form);

            const label = document.createElement('label');
            label.textContent = this.t('E-mail addresses');
            this.form.append(label);

            this.textInput = document.createElement('textarea');
            this.textInput.id = `${this.instanceId}-input`;
            this.textInput.name = 'textInput';
            this.textInput.rows = 10;
            label.setAttribute('for', this.textInput.id);
            this.form.append(this.textInput);
            this.hint(this.textInput, this.form, 'One e-mail address per line');

            this.displayOnlyProblems = this.checkbox('displayOnlyProblems', 'Display only e-mails with problems in results', true);
            this.checkDNS = this.checkbox('checkDNS', 'Perform DNS check', true, 'Checking DNS will increase processing time');
            this.checkSpoof = this.checkbox('checkSpoof', 'Perform spoofing check', true);

            const submit = document.createElement('button');
            submit.type = 'submit';
            submit.textContent = this.t('Validate');
            this.form.append(submit);

            this.status = document.createElement('p');
            this.status.setAttribute('aria-live', 'polite');
            this.status.setAttribute('role', 'status');

            this.alerts = document.createElement('div');
            this.results = document.createElement('div');
            this.append(card, this.status, this.alerts, this.results);
        }

        hint(input, parent, key) {
            const hint = document.createElement('small');
            hint.classList.add('hint');
            hint.id = `${input.id}-hint`;
            hint.textContent = this.t(key);
            input.setAttribute('aria-describedby', hint.id);
            parent.append(hint);
        }

        checkbox(name, labelKey, checked, hintKey = null) {
            const wrapper = document.createElement('div');
            const input = document.createElement('input');
            input.type = 'checkbox';
            input.name = name;
            input.id = `${this.instanceId}-${name}`;
            input.checked = checked;
            const label = document.createElement('label');
            label.setAttribute('for', input.id);
            label.textContent = this.t(labelKey);
            wrapper.append(input, label);
            if (hintKey) this.hint(input, wrapper, hintKey);
            this.form.append(wrapper);
            return input;
        }

        showInput(show) {
            this.form.hidden = !show;
            this.toggle.setAttribute('aria-expanded', show ? 'true' : 'false');
        }

        async submit(event) {
            event.preventDefault();
            const button = this.form.querySelector('button[type="submit"]');
            button.disabled = true;
            this.status.textContent = this.t('Checking e-mail addresses...');
            this.alerts.replaceChildren();
            this.results.replaceChildren();
            // the columns follow the checks of this request, not later clicks on the checkboxes
            const checks = {dns: this.checkDNS.checked, spoof: this.checkSpoof.checked};
            const started = performance.now();
            try {
                const response = await fetch(this.apiBase, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': this.csrfToken
                    },
                    body: JSON.stringify({
                        text_input: this.textInput.value,
                        check_dns: checks.dns,
                        check_spoof: checks.spoof,
                        display_only_problems: this.displayOnlyProblems.checked
                    })
                });
                const payload = await response.json();
                if (!response.ok) {
                    this.showErrors(payload.errors || {});
                    return;
                }
                // the old page left the line "0" out of its results and counts; "0" is never valid, so it is in data either way
                const data = (payload.data || []).filter((result) => result.address !== '0');
                const zeros = (payload.data || []).length - data.length;
                this.status.textContent = '';
                if (this.displayFlashMessages) {
                    this.showSummary(payload.meta.total - zeros, payload.meta.failed - zeros, performance.now() - started);
                }
                this.showResults(data, checks);
                this.showInput(false);
            } catch (error) {
                this.status.textContent = this.t('Unable to validate the e-mail addresses.');
            } finally {
                button.disabled = false;
            }
        }

        showSummary(total, failed, milliseconds) {
            if (failed > 0) {
                this.alert('error', this.t('There were {count} e-mail addresses that failed validation!', {count: failed}));
            }
            this.alert('success', this.t('Checked {count} e-mails in {duration}!', {count: total, duration: this.duration(milliseconds)}));
        }

        alert(type, text) {
            const alert = document.createElement('p');
            alert.classList.add('alert', type);
            alert.setAttribute('role', type === 'error' ? 'alert' : 'status');
            alert.textContent = text;
            this.alerts.append(alert);
        }

        // whole seconds as hours, minutes and seconds, "0 seconds" when shorter: the old page's duration format
        duration(milliseconds) {
            const locale = document.documentElement.lang || undefined;
            let seconds = Math.floor(milliseconds / 1000);
            const parts = [['hour', 3600], ['minute', 60], ['second', 1]].flatMap(([unit, size]) => {
                const count = Math.floor(seconds / size);
                seconds -= count * size;
                return count > 0 ? [new Intl.NumberFormat(locale, {style: 'unit', unit, unitDisplay: 'long'}).format(count)] : [];
            });
            return parts.length
                ? parts.join(', ')
                : new Intl.NumberFormat(locale, {style: 'unit', unit: 'second', unitDisplay: 'long'}).format(0);
        }

        showErrors(errors) {
            const message = document.createElement('p');
            message.setAttribute('aria-live', 'assertive');
            message.textContent = Object.values(errors).flat().join(' ');
            this.results.append(message);
            this.status.textContent = this.t('Validation request was rejected.');
            this.showInput(true);
        }

        // the address with every space shown as a highlighted block
        addressCell(cell, address) {
            String(address ?? '').split(' ').forEach((part, index) => {
                if (index > 0) {
                    const space = document.createElement('span');
                    space.classList.add('space');
                    space.textContent = ' ';
                    cell.append(space);
                }
                cell.append(document.createTextNode(part));
            });
        }

        showResults(results, checks) {
            const heading = document.createElement('h3');
            heading.textContent = this.t('Results');
            this.results.append(heading);
            if (!results.length) {
                const empty = document.createElement('p');
                empty.textContent = this.t('No addresses have problems.');
                this.results.append(empty);
                return;
            }
            const columns = [
                ['Has spaces to be trimmed?', 'needs_trimming', (result) => result.needs_trimming ? 'warning' : 'success'],
                ['Is valid?', 'is_valid'],
                ['In line with RFC standard?', 'is_valid_rfc'],
                ['No RFC warnings?', 'is_no_rfc_warnings'],
                ...(checks.dns ? [['DNS check passed?', 'is_valid_dns']] : []),
                ...(checks.spoof ? [['Spoof check OK?', 'is_valid_spoof_check']] : []),
            ];
            const table = document.createElement('table');
            const head = document.createElement('thead');
            const row = document.createElement('tr');
            ['#', 'E-mail address', ...columns.map(([label]) => label)].forEach((text) => {
                const cell = document.createElement('th');
                cell.setAttribute('scope', 'col');
                cell.textContent = this.t(text);
                row.append(cell);
            });
            head.append(row);
            table.append(head);
            const body = document.createElement('tbody');
            results.forEach((result, index) => {
                const resultRow = document.createElement('tr');
                resultRow.classList.add(result.is_valid ? 'success' : 'error');
                const number = document.createElement('td');
                number.textContent = String(index + 1);
                const address = document.createElement('td');
                address.classList.add(result.is_valid ? 'success' : 'error');
                this.addressCell(address, result.address);
                resultRow.append(number, address);
                columns.forEach(([, field, className]) => {
                    const value = result[field];
                    const cell = document.createElement('td');
                    cell.classList.add(className ? className(result) : (value ? 'success' : 'error'));
                    cell.textContent = typeof value === 'boolean' ? this.t(value ? 'Yes' : 'No') : String(value ?? '');
                    resultRow.append(cell);
                });
                body.append(resultRow);
            });
            table.append(body);
            this.results.append(table);
        }
    }

    customElements.define('emails-validator', EmailsValidator);
})();
