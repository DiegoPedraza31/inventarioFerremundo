import { chromium } from 'playwright';
import fs from 'fs';
const file = process.argv[2];
const html = fs.readFileSync(file, 'utf8');
const browser = await chromium.launch(process.env.CHROME ? {executablePath: process.env.CHROME} : {});
const page = await browser.newPage();
const errors = []; page.on('pageerror', e => errors.push(e.message));
await page.route('https://fonts.*/**', r => r.abort());
await page.addInitScript({path: new URL('./mock-db.js', import.meta.url).pathname});
await page.goto('file://' + fs.realpathSync(file));
await page.waitForFunction(() => /sincronizado/.test(document.querySelector('#status').textContent));
const txt = s => page.textContent(s);
const res = [];
const ok = (name, cond, extra='') => res.push(`${cond ? 'PASS' : 'FAIL'} ${name} ${extra}`);
const scan = async code => { await page.locator('#code').fill(''); await page.keyboard.type(code, {delay: 10}); await page.keyboard.press('Enter'); await page.waitForTimeout(150); };
const create = async (code, name, price, stock) => {
  await page.click('#newBtn'); await page.fill('#fCode', code); await page.fill('#fName', name); await page.fill('#fDesc', 'desc ' + name);
  await page.fill('#fPrice', String(price)); await page.fill('#fStock', String(stock)); await page.click('#saveBtn'); await page.waitForTimeout(150);
};
for (const code of ['7701234567890', 'TOR-1/4', 'ABC 123', 'TUB.1.5', 'Ñ-pulg']) {
  await create(code, 'Prod ' + code, 1500, 10);
  const open = await page.evaluate(() => document.querySelector('#dlg').open);
  ok('crear ' + code, !open && (await txt('#rows')).includes(code), open ? await txt('#ferr') : '');
  if (open) { await page.click('#cancelBtn'); continue; }
  await page.waitForTimeout(100);
  ok('  flash visible tras crear ' + code, (await txt('#result')).includes('Producto creado'));
}
// search with keyboard-like typing into field + Enter
await page.locator('#code').focus(); await scan('7701234567890');
ok('buscar por código (caja)', (await txt('#result')).includes('Prod 7701234567890'));
// scanner while focus on body
await page.locator('#result').click({position:{x:5,y:5}}); await page.evaluate(() => document.activeElement.blur()); await page.evaluate(() => { document.querySelector('#code').value=''; document.querySelector('#result').innerHTML=''; });
await page.keyboard.type('7701234567890', {delay: 5}); await page.keyboard.press('Enter'); await page.waitForTimeout(150);
ok('buscar por código (foco fuera)', (await txt('#result')).includes('Prod 7701234567890'));
// scanner after clicking +1 (focus on button)
await page.click('#result [data-adj="1"]'); await page.waitForTimeout(150);
ok('+1 suma', (await txt('#result')).includes('11'));
await page.keyboard.type('7701234567890', {delay: 5}); await page.keyboard.press('Enter'); await page.waitForTimeout(150);
ok('escaneo con foco en botón', (await txt('#result')).includes('Prod 7701234567890'));
// not found
await page.locator('#code').focus(); await scan('999999');
ok('no encontrado', (await txt('#result')).includes('Producto no registrado'));
// edit
await scan('7701234567890');
await page.click('#editHere'); await page.fill('#fName', 'Martillo editado'); await page.fill('#fPrice', '2500'); await page.click('#saveBtn'); await page.waitForTimeout(150);
ok('editar', (await txt('#rows')).includes('Martillo editado') && (await txt('#result')).includes('Martillo editado'));
const stored = await page.evaluate(() => [...window.__store.values()].find(p => p.code === '7701234567890'));
ok('editar guarda en BD', stored && stored.name === 'Martillo editado' && stored.price === 2500, JSON.stringify(stored));
// modes
await page.click('[data-mode=in]'); await scan('7701234567890'); await scan('7701234567890');
ok('modo entrada', (await page.evaluate(() => [...window.__store.values()].find(p => p.code === '7701234567890').stock)) === 13);
await page.click('[data-mode=out]'); await scan('7701234567890');
ok('modo salida', (await page.evaluate(() => [...window.__store.values()].find(p => p.code === '7701234567890').stock)) === 12);
await page.click('[data-mode=ver]');
// list search
await page.fill('#q', 'martillo'); await page.waitForTimeout(50);
ok('buscar en lista', (await page.$$('#rows tr')).length === 1);
await page.fill('#q', '');
// delete
await page.locator('#code').focus(); await scan('7701234567890');
await page.click('#editHere'); await page.click('#delBtn'); await page.click('#delBtn'); await page.waitForTimeout(150);
ok('borrar', !(await txt('#rows')).includes('7701234567890') && !(await page.evaluate(() => [...window.__store.values()].some(p => p.code === '7701234567890'))));
ok('  resultado tras borrar', !(await txt('#result')).includes('No encontrado') && !(await txt('#result')).includes('no registrado'), JSON.stringify((await txt('#result')).slice(0, 80)));
ok('sin errores JS', !errors.length, errors.join('; '));
await page.locator('#code').focus(); await scan('ABC 123'); await page.click('#editHere'); await page.fill('#fStock','0'); await page.click('#saveBtn'); await page.waitForTimeout(100);
await page.click('[data-mode=out]'); await scan('ABC 123'); await page.click('[data-mode=ver]');
ok('salida no baja de 0', (await page.evaluate(() => [...window.__store.values()].find(p => p.code === 'ABC 123').stock)) === 0 && (await txt('#result')).includes('Sin stock'));
console.log(res.join('\n'));
console.log('paths:', JSON.stringify([...await page.evaluate(() => [...window.__store.keys()])]));
await browser.close();
