"""Tes regresi Rapi (Playwright). Jalankan:  python3 tests/regression.py http://127.0.0.1:8080
Butuh: pip install playwright && playwright install chromium, serta backend + MySQL berjalan (lihat TEST_LOKAL.md)."""
import asyncio, sys, time
from playwright.async_api import async_playwright
BASE=(sys.argv[1] if len(sys.argv)>1 else 'http://127.0.0.1:8080').rstrip('/')
URL=BASE+'/rapi-v28.html'
PW='passwordpanjang1'; results=[]
def check(name,ok,info=''):
    results.append(ok); print(('PASS' if ok else 'FAIL'),'-',name,info)
async def skip(pg):
    await pg.wait_for_timeout(600); await pg.evaluate("document.getElementById('sheet').classList.contains('on')&&closeSheet()")
async def reg(b,email):
    c=await b.new_context(viewport={'width':420,'height':860}); pg=await c.new_page()
    pg.on('pageerror',lambda e:check('tidak ada error JS',False,str(e)))
    await pg.goto(URL); await pg.wait_for_selector('#authSwitch'); await pg.click('#authSwitch')
    await pg.fill('#authEmail',email); await pg.fill('#authPassword',PW)
    if await pg.is_visible('#authConfirm'): await pg.fill('#authConfirm',PW)
    await pg.click('#authSubmit'); await pg.wait_for_selector('#inp',state='visible'); await skip(pg); return c,pg
async def login(b,email):
    c=await b.new_context(viewport={'width':420,'height':860}); pg=await c.new_page()
    await pg.goto(URL); await pg.wait_for_selector('#authEmail')
    await pg.fill('#authEmail',email); await pg.fill('#authPassword',PW); await pg.click('#authSubmit')
    await pg.wait_for_selector('#inp',state='visible'); await skip(pg); return c,pg
async def add(pg,t):
    await pg.click('nav [data-t=home]'); await pg.wait_for_timeout(300)
    await pg.fill('#inp',t); await pg.click('#send'); await pg.wait_for_timeout(500)
    await pg.click('#draft >> text=Simpan'); await pg.wait_for_timeout(1500)
async def settings(pg):
    await pg.click('nav [data-t=more]'); await pg.locator('#s-more').get_by_text('Pengaturan',exact=True).first.click(); await pg.wait_for_timeout(400)
async def main():
    tag=str(int(time.time()))[-7:]
    async with async_playwright() as p:
        b=await p.chromium.launch()
        c,pg=await reg(b,f'f{tag}@test.com')
        ff=await pg.evaluate("getComputedStyle(document.body).fontFamily")
        check('tidak ada referensi font Manrope yang tidak dimuat','Manrope' not in ff and 'Inter' in ff,ff[:60])
        await settings(pg)
        check('sheet Pengaturan terbuka',await pg.is_visible('#sheet.on'))
        await pg.keyboard.press('Escape'); await pg.wait_for_timeout(400)
        check('Escape menutup sheet',not await pg.is_visible('#sheet.on'))
        await pg.evaluate("keypad('Buat PIN 4 angka',function(){return true})"); await pg.wait_for_timeout(300)
        await pg.keyboard.press('Escape'); await pg.wait_for_timeout(300)
        check('Escape TIDAK menutup keypad PIN',await pg.is_visible('#sheet.on'))
        await pg.evaluate("closeSheet()")
        await add(pg,'jual kopi 20rb')
        pg.on('dialog',lambda d:asyncio.ensure_future(d.accept()))
        keys=await pg.evaluate("Object.keys(localStorage).filter(k=>k.startsWith('rapi_user_'))")
        check('cache lokal ada sebelum logout',len(keys)==1,str(keys))
        await settings(pg)
        await pg.locator('#sheet').get_by_text('Keluar dari akun').first.click(); await pg.wait_for_selector('#authEmail',state='visible'); await pg.wait_for_timeout(800)
        keys=await pg.evaluate("Object.keys(localStorage).filter(k=>k.startsWith('rapi_user_'))")
        check('logout menghapus cache lokal',keys==[],str(keys))
        await pg.fill('#authEmail',f'f{tag}@test.com'); await pg.fill('#authPassword',PW); await pg.click('#authSubmit'); await pg.wait_for_selector('#inp',state='visible'); await skip(pg)
        await pg.click('nav [data-t=hist]'); await pg.wait_for_timeout(500)
        check('data kembali dari server setelah login ulang','kopi' in (await pg.inner_text('#s-hist')).lower())
        for choice in ('lokal','server'):
            email=f'k{choice}{tag}@test.com'
            c1,d1=await reg(b,email); await add(d1,'jual kopi 20rb')
            c2,d2=await login(b,email); await add(d2,'jual teh 11rb'); await add(d1,'jual roti 33rb'); await d1.wait_for_timeout(800)
            msgs=[]
            d1.on('dialog',lambda dlg,m=msgs,ch=choice:(m.append(dlg.message),asyncio.ensure_future(dlg.accept() if ch=='lokal' else dlg.dismiss())))
            await d1.reload(); await d1.wait_for_selector('#inp',state='visible'); await d1.wait_for_timeout(1500); await skip(d1)
            check(f'[{choice}] dialog menjelaskan OK/Batal',bool(msgs) and 'OK =' in msgs[0] and 'Batal =' in msgs[0] and 'Pulihkan' in msgs[0])
            await d1.click('nav [data-t=hist]'); await d1.wait_for_timeout(400)
            hist=(await d1.inner_text('#s-hist')).lower()
            check(f'[{choice}] versi terpilih dipakai',('roti' in hist and 'teh' not in hist) if choice=='lokal' else ('teh' in hist and 'roti' not in hist))
            n=await d1.evaluate("snaps.map(s=>({l:s.l,roti:s.j.includes('roti'),teh:s.j.includes('teh')}))")
            if choice=='lokal': ok=any('Versi server' in s['l'] and s['teh'] and not s['roti'] for s in n)
            else: ok=any('Versi perangkat' in s['l'] and s['roti'] for s in n)
            check(f'[{choice}] versi yang dibuang tersimpan',ok,str(n))
            await d1.evaluate("restoreSheet()"); await d1.wait_for_timeout(300)
            check(f'[{choice}] tampil di menu Pulihkan','sebelum diganti' in (await d1.inner_text('#sheet')))
        await b.close()
    print(f'\n{sum(results)}/{len(results)} lulus'); sys.exit(0 if all(results) else 1)
asyncio.run(main())
