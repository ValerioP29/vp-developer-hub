import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import fs from 'node:fs';
const secrets = fs.readFileSync(process.env.HUB_TEST_CREDENTIALS || 'storage/app/demo-credentials.txt','utf8');
const pass = email => secrets.split('\n').find(line => line.startsWith(email+': ')).slice(email.length+2);
// Optional only for a local test server that trusts its loopback proxy.
// Distinct client IPs isolate tests while keeping production rate limits enabled.
test.beforeEach(async ({ page }, testInfo) => {
    if (process.env.HUB_TEST_PROXY_CLIENTS === 'true') {
        const index = testInfo.title.split('').reduce((sum, char) => sum + char.charCodeAt(0), 0);
        await page.setExtraHTTPHeaders({ 'X-Forwarded-For': `198.18.${Math.floor(index / 250) % 250}.${index % 250 + 1}` });
    }
});
async function login(page,email='cliente@vp-hub.test') {
    await page.goto('/login');await page.getByLabel('Email o username',{exact:true}).fill(email);await page.getByLabel('Password',{exact:true}).fill(pass(email));await page.getByRole('button',{name:'Accedi al workspace'}).click();
    await expect(page).toHaveURL(/dashboard/);
}
test('client desktop: dashboard, privacy, exports and documents',async({page})=>{
    const errors=[];page.on('pageerror',e=>errors.push(e.message));await login(page);
    await expect(page.getByRole('heading',{name:'GED · Demo',exact:true})).toBeVisible();await expect(page.locator('body')).not.toContainText('Studio Orizzonte');await page.screenshot({path:'storage/app/browser-results/client-desktop.png',fullPage:true});
    await expect(page.locator('body')).not.toContainText('Entrate e accantonamenti');
    expect((await page.request.get('/income')).status()).toBe(403);
    expect((await page.request.get('/income/csv')).status()).toBe(403);
    expect((await page.request.get('/admin/settings')).status()).toBe(403);
    await page.goto('/billing');await expect(page.getByRole('heading',{name:'Numeri trasparenti.'})).toBeVisible();
    const downloadPromise=page.waitForEvent('download');await page.getByRole('link',{name:'Report PDF',exact:true}).click();const download=await downloadPromise;expect(download.suggestedFilename()).toMatch(/\.pdf$/);
    await page.goto('/documents');await expect(page.getByRole('heading',{name:'Tutto al suo posto.'})).toBeVisible();expect(errors).toEqual([]);
});

test('admin actual receipts, reserve settings, filtered CSV and mobile income view', async ({ page }) => {
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    await login(page, 'admin@vp-hub.test');
    const clientName = 'Entrate demo ' + Date.now();
    await page.goto('/manage/clients/create');
    await page.getByLabel('Ragione sociale').fill(clientName);
    await page.getByLabel('Identificativo URL').fill('income-browser-' + Date.now());
    await page.locator('select[name="status"]').selectOption('active');
    await page.getByRole('button', { name: 'Salva cliente', exact: true }).click();
    await expect(page.getByText('Dati salvati.', { exact: true })).toBeVisible();
    await page.goto('/invoices/create');
    await page.getByRole('combobox', { name: 'Cliente *', exact: true }).selectOption({ label: clientName });
    await page.getByLabel('Numero fattura').fill('ENTRATE-BROWSER-' + Date.now());
    await page.getByLabel('Data emissione').fill('2026-09-01');
    await page.getByRole('spinbutton', { name: 'Totale fattura (€) *', exact: true }).fill('4800.00');
    await page.getByRole('button', { name: 'Registra fattura', exact: true }).click();
    await expect(page.getByRole('heading', { name: 'Registra incasso', exact: true })).toBeVisible();
    const paymentForm = page.locator('form').filter({ has: page.getByRole('button', { name: 'Registra incasso', exact: true }) });
    await paymentForm.getByLabel('Importo (€)').fill('1300.00');
    await paymentForm.getByLabel('Data incasso effettiva').fill('2026-10-01');
    await paymentForm.getByRole('button', { name: 'Registra incasso', exact: true }).click();
    await expect(page.getByText('Incasso registrato.', { exact: true })).toBeVisible();
    await page.goto('/income');
    await page.getByRole('combobox', { name: 'Periodo', exact: true }).selectOption('custom');
    await page.getByLabel('Dal', { exact: true }).fill('2026-09-01');
    await page.getByLabel('Al', { exact: true }).fill('2026-10-31');
    await page.getByRole('combobox', { name: 'Cliente', exact: true }).selectOption({ label: clientName });
    await page.getByRole('button', { name: 'Filtra', exact: true }).click();
    const summary = page.getByRole('region', { name: 'Riepilogo entrate e accantonamenti' });
    await expect(summary).toContainText('1.300,00');
    await expect(summary).toContainText('390,00');
    await expect(summary).toContainText('910,00');
    await expect(summary).toContainText('3.500,00');
    const filteredUrl = page.url();
    const downloadPromise = page.waitForEvent('download');
    await page.getByRole('link', { name: 'Esporta CSV', exact: true }).click();
    const download = await downloadPromise;
    expect(fs.readFileSync(await download.path(), 'utf8')).toContain('130000;39000;91000;480000;350000');
    await page.getByRole('link', { name: 'Impostazioni amministrative', exact: true }).last().click();
    await page.getByLabel('Percentuale di accantonamento').fill('25.00');
    await page.getByRole('button', { name: 'Salva impostazioni', exact: true }).click();
    await expect(page.getByLabel('Percentuale di accantonamento')).toHaveValue('25.00');
    await page.goto(filteredUrl);
    await expect(summary).toContainText('325,00');
    await expect(summary).toContainText('975,00');
    await page.setViewportSize({ width: 390, height: 844 });
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBeTruthy();
    await page.screenshot({ path: 'storage/app/browser-results/income-mobile.png', fullPage: true });
    await page.goto('/admin/settings');
    await page.getByLabel('Percentuale di accantonamento').fill('30.00');
    await page.getByRole('button', { name: 'Salva impostazioni', exact: true }).click();
    expect(errors).toEqual([]);
});

test('admin extra package prices are entered and reopened in euros', async ({ page }) => {
    await login(page, 'admin@vp-hub.test');
    await page.goto('/manage/contracts/create');
    const name = 'Contratto prezzi browser ' + Date.now();
    await page.getByLabel('Azienda').selectOption({ label: 'GED · Demo' });
    await page.getByLabel('Nome *', { exact: true }).fill(name);
    await page.getByLabel('Modello economico').selectOption('fixed');
    await page.getByLabel('Valido dal').fill('2026-01-01');
    await page.locator('input[name="included_minutes"]').fill('0');
    await page.locator('select[name="status"]').selectOption('active');
    await page.locator('input[name="extra_packages[0][name]"]').fill('Extra browser');
    await page.locator('input[name="extra_packages[0][minutes]"]').fill('600');
    await page.locator('input[name="extra_packages[0][price]"]').fill('130.29');
    await page.getByRole('button', { name: 'Salva contratto', exact: true }).click();
    await expect(page.getByText('Dati salvati.', { exact: true })).toBeVisible();
    await page.getByRole('row').filter({ hasText: name }).getByRole('link', { name: 'Dettagli' }).click();
    await expect(page.locator('body')).toContainText('130,29');
    await page.getByRole('link', { name: 'Modifica', exact: true }).click();
    await expect(page.locator('input[name="extra_packages[0][price]"]')).toHaveValue('130.29');
    await page.locator('input[name="extra_packages[0][price]"]').fill('234.01');
    await page.getByRole('button', { name: 'Salva contratto', exact: true }).click();
    await page.getByRole('row').filter({ hasText: name }).getByRole('link', { name: 'Dettagli' }).click();
    await expect(page.locator('body')).toContainText('234,01');
});
test('client mobile: navigation, no horizontal overflow and dark mode',async({page})=>{
    await page.setViewportSize({width:390,height:844});await login(page);
    expect(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth)).toBeTruthy();await page.screenshot({path:'storage/app/browser-results/client-mobile.png',fullPage:true});
    await page.getByRole('button',{name:'Apri o chiudi navigazione'}).click();await page.locator('#sidebar').getByRole('link',{name:'Richieste assistenza'}).click();await expect(page).toHaveURL(/manage\/tickets/);
    await page.getByRole('button',{name:'Cambia tema chiaro o scuro'}).click();await expect(page.locator('html')).toHaveAttribute('data-theme','dark');await page.screenshot({path:'storage/app/browser-results/client-mobile-dark.png',fullPage:true});
});
test('client creates request, comments and uploads private attachment',async({page})=>{
    await login(page);await page.goto('/manage/tickets/create');const title='Verifica browser '+Date.now();
    await page.getByLabel('Oggetto').fill(title);await page.getByLabel('Descrivi la richiesta').fill('Richiesta fittizia creata dal collaudo browser.');await page.getByRole('button',{name:'Invia richiesta',exact:true}).click();await expect(page.getByRole('heading',{name:title,exact:true})).toBeVisible();
    await page.getByLabel('Aggiungi un commento').fill('Un aggiornamento dal browser.');await page.getByRole('button',{name:'Invia commento'}).click();await expect(page.getByText('Un aggiornamento dal browser.',{exact:true})).toBeVisible();
    await page.getByLabel('Titolo',{exact:true}).fill('Allegato di prova');await page.getByLabel('File',{exact:true}).setInputFiles({name:'prova.txt',mimeType:'text/plain',buffer:Buffer.from('Documento fittizio di collaudo')});await page.getByRole('button',{name:'Carica documento'}).click();await expect(page.getByText('Documento caricato in archivio privato.')).toBeVisible();
});
test('admin login, dashboard and entity CRUD in real browser',async({page})=>{
    await login(page,'admin@vp-hub.test');await expect(page.getByRole('heading',{name:'Tutto sotto controllo.'})).toBeVisible();await page.screenshot({path:'storage/app/browser-results/admin-desktop.png',fullPage:true});
    await page.goto('/manage/projects/create');await page.getByLabel('Azienda').selectOption({label:'GED · Demo'});const name='Progetto collaudo '+Date.now();await page.getByLabel('Nome *',{exact:true}).fill(name);await page.getByLabel('Descrizione',{exact:true}).fill('Progetto dimostrativo.');await page.getByRole('combobox',{name:'Stato *',exact:true}).selectOption('planned');await page.getByRole('button',{name:'Salva progetto'}).click();await expect(page.getByText('Dati salvati.')).toBeVisible();await expect(page.getByText(name,{exact:true})).toBeVisible();
    await page.getByRole('row').filter({hasText:name}).getByRole('link',{name:'Dettagli'}).click();await page.getByRole('link',{name:'Modifica',exact:true}).click();await page.getByRole('combobox',{name:'Stato *',exact:true}).selectOption('archived');await page.getByRole('button',{name:'Salva progetto'}).click();await expect(page.getByRole('row').filter({hasText:name})).toContainText('Archiviato');
});
test('accessibility: login and light/dark dashboard have no serious or critical violations',async({page})=>{
    await page.goto('/login');let result=await new AxeBuilder({page}).withTags(['wcag2a','wcag2aa','wcag21aa']).analyze();expect(result.violations.filter(v=>['serious','critical'].includes(v.impact)).map(v=>({id:v.id,nodes:v.nodes.map(n=>({target:n.target,summary:n.failureSummary}))}))).toEqual([]);
    await login(page);result=await new AxeBuilder({page}).withTags(['wcag2a','wcag2aa','wcag21aa']).analyze();expect(result.violations.filter(v=>['serious','critical'].includes(v.impact)).map(v=>({id:v.id,nodes:v.nodes.map(n=>({target:n.target,summary:n.failureSummary}))}))).toEqual([]);
    await page.getByRole('button',{name:'Cambia tema chiaro o scuro'}).click();result=await new AxeBuilder({page}).withTags(['wcag2a','wcag2aa','wcag21aa']).analyze();expect(result.violations.filter(v=>['serious','critical'].includes(v.impact)).map(v=>({id:v.id,nodes:v.nodes.map(n=>({target:n.target,summary:n.failureSummary}))}))).toEqual([]);
});
test('security: CSRF is enforced by the live HTTP server',async({request})=>{
    const response=await request.post('/login',{form:{login:'cliente@vp-hub.test',password:'wrong'}});expect(response.status()).toBe(419);
    const health=await request.get('/health');expect(health.status()).toBe(200);expect(await health.json()).toEqual({status:'ok'});
});

test('guest root renders login with compiled assets and no CSP violations', async ({ page, request }) => {
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    page.on('console', message => { if (message.type() === 'error') errors.push(message.text()); });
    await page.addInitScript(() => {
        window.cspViolations = [];
        document.addEventListener('securitypolicyviolation', event => window.cspViolations.push(event.violatedDirective));
    });
    const response = await page.goto('/');
    expect(response.status()).toBe(200);
    expect(response.headers()['content-security-policy']).toContain("script-src 'self';");
    await expect(page).toHaveURL(/\/login$/);
    await expect(page.getByLabel('Email o username')).toBeVisible();
    await expect(page.getByLabel('Password', { exact: true })).toBeVisible();
    await expect(page.getByRole('button', { name: 'Accedi al workspace' })).toBeVisible();
    expect(await page.locator('form input').count()).toBe(3);
    expect(await page.locator('main').evaluate(element => getComputedStyle(element).display)).toBe('grid');
    const assets = await page.locator('link[rel="stylesheet"], script[src]').evaluateAll(elements => elements.map(element => element.href || element.src));
    expect(assets.length).toBeGreaterThanOrEqual(2);
    for (const asset of assets) {
        expect(new URL(asset).origin).toBe(new URL(page.url()).origin);
        expect(new URL(asset).pathname).toMatch(/^\/build\/assets\//);
        const result = await request.get(asset);
        expect(result.status()).toBe(200);
        expect((await result.body()).length).toBeGreaterThan(100);
        expect(result.headers()['content-type']).toMatch(/css|javascript/);
    }
    await page.evaluate(() => document.fonts.ready);
    expect(await page.evaluate(() => window.cspViolations)).toEqual([]);
    expect(errors).toEqual([]);
});

test('username login, authenticated root and logout work without verification screens', async ({ page }) => {
    await login(page);
    const username = await page.locator('.user-card small').last().textContent();
    await page.getByRole('button', { name: 'Esci dall’account' }).click();
    await expect(page).toHaveURL(/\/login$/);
    await page.getByLabel('Email o username').fill(username.toUpperCase());
    await page.getByLabel('Password', { exact: true }).fill(pass('cliente@vp-hub.test'));
    await page.getByRole('button', { name: 'Accedi al workspace' }).click();
    await expect(page).toHaveURL(/\/dashboard$/);
    await page.goto('/');
    await expect(page).toHaveURL(/\/dashboard$/);
    expect((await page.goto('/two-factor-challenge')).status()).toBe(404);
    await page.goto('/dashboard');
    await page.getByRole('button', { name: 'Esci dall’account' }).click();
    await page.goto('/dashboard');
    await expect(page).toHaveURL(/\/login$/);
});

test.describe('server rendered login', () => {
    test.use({ javaScriptEnabled: false });
    test('works without JavaScript', async ({ page }) => {
        await page.goto('/');
        await expect(page.getByLabel('Email o username')).toBeVisible();
        await login(page);
        await expect(page.getByRole('heading', { name: 'GED · Demo', exact: true })).toBeVisible();
    });
});

// Client status filtering must submit the actual form, not just change the URL.
test('admin client filters submit and reset in the browser', async ({ page }) => {
    await login(page, 'admin@vp-hub.test');
    const prefix = 'Filtro collaudo ' + Date.now();
    const statuses = { active: 'Attivo', suspended: 'Sospeso', archived: 'Archiviato' };
    for (const status of Object.keys(statuses)) {
        await page.goto('/manage/clients/create');
        await page.getByLabel('Ragione sociale').fill(prefix + ' ' + statuses[status]);
        await page.getByLabel('Identificativo URL').fill('filter-' + status + '-' + Date.now());
        await page.getByRole('combobox', { name: 'Stato *', exact: true }).selectOption(status);
        await page.getByRole('button', { name: 'Salva cliente', exact: true }).click();
        await expect(page.getByText('Dati salvati.', { exact: true })).toBeVisible();
    }
    for (const [status, label] of Object.entries(statuses)) {
        await page.goto('/manage/clients');
        await page.getByPlaceholder('Cerca in clienti…').fill(prefix);
        await page.locator('select[name="status"]').selectOption(status);
        await page.getByRole('button', { name: 'Filtra', exact: true }).click();
        await expect(page.locator('tbody tr')).toHaveCount(1);
        await expect(page.locator('tbody')).toContainText(prefix + ' ' + label);
        await expect(page.locator('select[name="status"]')).toHaveValue(status);
        expect(new URL(page.url()).searchParams.get('status')).toBe(status);
        await page.getByRole('link', { name: 'Azzera', exact: true }).click();
        await expect(page.locator('select[name="status"]')).toHaveValue('');
        expect(new URL(page.url()).search).toBe('');
    }
});
