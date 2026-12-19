"""Tes tampilan dan gerak v29. Jalankan:  python3 tests/ui-v29.py http://127.0.0.1:8080"""
import asyncio, sys, time
from playwright.async_api import async_playwright
BASE=(sys.argv[1] if len(sys.argv)>1 else 'http://127.0.0.1:8080').rstrip('/'); URL=BASE+'/rapi-v28.html'
PW='passwordpanjang1'; results=[]
def check(n,ok,info=''): results.append(ok); print(('PASS' if ok else 'FAIL'),'-',n,info)
async def boot(b,email,**kw):
    c=await b.new_context(viewport=kw.pop('viewport',{'width':390,'height':844}),**kw); pg=await c.new_page()
    errs=[]; pg.on('pageerror',lambda e:errs.append(str(e))); pg.errs=errs
    await pg.goto(URL); await pg.wait_for_selector('#authSwitch'); await pg.click('#authSwitch')
    await pg.fill('#authEmail',email); await pg.fill('#authPassword',PW)
    if await pg.is_visible('#authConfirm'): await pg.fill('#authConfirm',PW)
    await pg.click('#authSubmit'); await pg.wait_for_selector('#inp',state='visible'); await pg.wait_for_timeout(700)
    await pg.evaluate("document.getElementById('sheet').classList.contains('on')&&closeSheet()"); return c,pg
async def add(pg,t):
    await pg.click('nav [data-t=home]'); await pg.wait_for_timeout(250)
    await pg.fill('#inp',t); await pg.click('#send'); await pg.wait_for_timeout(500); await pg.click('#draft >> text=Simpan'); await pg.wait_for_timeout(1200)
async def main():
    tag=str(int(time.time()))[-7:]
    async with async_playwright() as p:
        b=await p.chromium.launch()
        c,pg=await boot(b,f'u{tag}@test.com')
        for t in ['jual 3 es teh 30rb','makan siang 25rb']: await add(pg,t)
        # struktur
        check('hero membungkus top, pillrow, mood',await pg.evaluate("(()=>{const h=document.querySelector('#s-home>.hero');return !!h&&!!h.querySelector('.top')&&!!h.querySelector('.pillrow')&&!!h.querySelector('#mood')})()"))
        check('landmark main di tiap layar',await pg.evaluate("[...document.querySelectorAll('.screen')].every(s=>s.getAttribute('role')==='main')"))
        check('judul layar punya role heading',await pg.evaluate("[...document.querySelectorAll('.screen>.brand,.top .brand')].every(e=>e.getAttribute('role')==='heading')"))
        # transisi arah + indikator tab
        await pg.click('nav [data-t=hist]'); await pg.wait_for_timeout(120)
        check('maju (Catat→Riwayat): data-dir=f',await pg.evaluate("document.getElementById('app').dataset.dir")=='f')
        x1=await pg.evaluate("document.querySelector('.navink').style.transform")
        await pg.click('nav [data-t=rep]'); await pg.wait_for_timeout(700); x2=await pg.evaluate("document.querySelector('.navink').style.transform")
        check('indikator tab berpindah posisi',x1!=x2,f'{x1} → {x2}')
        sel=await pg.evaluate("(()=>{const b=document.querySelector('nav button[data-t][aria-selected=true]'),i=document.querySelector('.navink');return Math.abs(parseFloat(i.style.width)-b.offsetWidth)<1&&i.style.transform==='translateX('+b.offsetLeft+'px)'})()")
        check('indikator tepat di tab aktif',sel)
        await pg.click('nav [data-t=hist]'); await pg.wait_for_timeout(120)
        check('mundur (Laporan→Riwayat): data-dir=b',await pg.evaluate("document.getElementById('app').dataset.dir")=='b')
        # animasi benar-benar berjalan
        await pg.click('nav [data-t=home]'); await pg.wait_for_timeout(150)
        n=await pg.evaluate("document.getAnimations().filter(a=>a.playState==='running').map(a=>a.animationName).filter(n=>['pushF','pushB','heroOpen','rise'].includes(n)).length")
        check('animasi hero/layar berjalan saat masuk beranda',n>=3,f'{n} animasi')
        # ripple
        await pg.click('#send',position={'x':40,'y':20}); await pg.wait_for_timeout(120)
        check('ripple muncul saat tombol ditekan',await pg.evaluate("document.querySelectorAll('#send .rpl').length")>=1)
        await pg.wait_for_timeout(1100)
        check('ripple dibersihkan',await pg.evaluate("document.querySelectorAll('.rpl').length")==0)
        # grafik
        await pg.click('nav [data-t=rep]'); await pg.wait_for_timeout(900)
        lab=await pg.evaluate("document.querySelector('#charts svg[role=img]').getAttribute('aria-label')")
        check('grafik punya label berisi angka',('masuk Rp' in lab) and ('keluar Rp' in lab),lab[:70])
        # dialog
        await pg.click('nav [data-t=more]'); await pg.locator('#s-more').get_by_text('Pengaturan',exact=True).first.click(); await pg.wait_for_timeout(500)
        check('sheet role=dialog aria-modal',await pg.evaluate("(()=>{const s=document.getElementById('sheet');return s.getAttribute('role')==='dialog'&&s.getAttribute('aria-modal')==='true'&&!!s.getAttribute('aria-label')})()"))
        check('fokus pindah ke dalam sheet',await pg.evaluate("document.getElementById('sheet').contains(document.activeElement)"))
        check('latar di-inert saat sheet terbuka',await pg.evaluate("document.querySelector('nav').hasAttribute('inert')&&[...document.querySelectorAll('.screen')].every(s=>s.hasAttribute('inert'))"))
        for _ in range(40): await pg.keyboard.press('Tab')
        check('Tab 40x tidak keluar dari sheet',await pg.evaluate("document.getElementById('sheet').contains(document.activeElement)"))
        for _ in range(40): await pg.keyboard.press('Shift+Tab')
        check('Shift+Tab 40x tidak keluar dari sheet',await pg.evaluate("document.getElementById('sheet').contains(document.activeElement)"))
        sw=await pg.evaluate("(()=>{const s=document.querySelector('#sheet .sw'),e=s.getBoundingClientRect(),x=e.left+e.width/2;return document.elementFromPoint(x,e.bottom+5)===s&&document.elementFromPoint(x,e.top-5)===s})()")
        check('area sentuh switch ≥44px (via ::before)',sw)
        await pg.keyboard.press('Escape'); await pg.wait_for_timeout(500)
        check('inert dilepas & fokus kembali ke pemicu',await pg.evaluate("document.querySelectorAll('[inert]').length")==0 and 'Pengaturan' in await pg.evaluate("document.activeElement.innerText"))
        # target sentuh
        small=await pg.evaluate("[...document.querySelectorAll('nav button,.qt,#send,.seg button,.itab,#inp,.mic')].filter(e=>e.offsetWidth).filter(e=>{const r=e.getBoundingClientRect();return r.height<44||r.width<44}).map(e=>(e.id||e.className)+':'+Math.round(e.getBoundingClientRect().width)+'x'+Math.round(e.getBoundingClientRect().height))")
        check('kontrol utama ≥44px',small==[],str(small))
        check('tidak ada error JS',pg.errs==[],str(pg.errs)[:100]); await c.close()
        # reduced motion
        c2,p2=await boot(b,f'rm{tag}@test.com',reduced_motion='reduce')
        await p2.click('nav [data-t=hist]'); await p2.wait_for_timeout(200)
        check('reduced-motion: tidak ada animasi berjalan',await p2.evaluate("document.getAnimations().filter(a=>a.playState==='running').length")==0)
        await c2.close()
        # landscape: konten terbawah tidak tertutup nav
        c3,p3=await boot(b,f'ls{tag}@test.com',viewport={'width':667,'height':375}); await p3.wait_for_timeout(1200)
        r=await p3.evaluate("(()=>{const s=document.querySelector('.screen.on');s.style.scrollBehavior='auto';s.scrollTop=1e6;const nav=document.querySelector('nav').getBoundingClientRect();const kids=[...s.querySelectorAll('.rec>*')].filter(e=>e.offsetHeight);const last=kids[kids.length-1].getBoundingClientRect();return {navTop:Math.round(nav.top),lastBottom:Math.round(last.bottom),hscroll:document.documentElement.scrollWidth>innerWidth}})()")
        check('landscape 667×375: konten akhir terlihat di atas nav',r['lastBottom']<=r['navTop']+1 and not r['hscroll'],str(r)); await c3.close()
        # desktop
        c4,p4=await boot(b,f'dk{tag}@test.com',viewport={'width':1280,'height':800}); await add(p4,'jual kopi 20rb'); await p4.wait_for_timeout(1500)
        d=await p4.evaluate("(()=>{const h=document.querySelector('#s-home>.hero').getBoundingClientRect(),n=document.querySelector('nav').getBoundingClientRect();const tr=document.querySelector('.hero .track').getBoundingClientRect(),inp=document.querySelector('#s-home .inrow').getBoundingClientRect();return {below:Math.round(inp.top-h.bottom),gap:Math.round(h.bottom-tr.bottom),heroW:Math.round(h.width),navLeft:Math.round(n.left),navW:Math.round(n.width),orbHidden:getComputedStyle(document.querySelector('.navchat')).display==='none',inkHidden:getComputedStyle(document.querySelector('.navink')).display==='none'}})()")
        check('desktop: sidebar nav tetap, hero lebar penuh',d['navW']==240 and d['heroW']>600 and d['inkHidden'] and d['gap']>=20 and d['below']>=12,str(d))
        await p4.screenshot(path='/tmp/desktop_v29.png'); check('desktop tanpa error JS',p4.errs==[]); await c4.close()
        await b.close()
    print(f'\n{sum(results)}/{len(results)} lulus'); sys.exit(0 if all(results) else 1)
asyncio.run(main())
