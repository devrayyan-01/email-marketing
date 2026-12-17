"""Check the real tab icon pixels in Edge with the default and custom themes."""
import re
from playwright.sync_api import sync_playwright, expect

with sync_playwright() as pw:
    browser = pw.chromium.launch(channel="msedge")
    page = browser.new_page(ignore_https_errors=True)
    page.goto("https://localhost:19443/login")
    expect(page.locator("link[rel=icon]")).to_have_count(1)
    for custom in [False, True]:
        if custom:
            page.evaluate("""localStorage.setItem('sendportal:appearance',
                JSON.stringify({palette:'custom',custom:'#aaff22'}))""")
            page.reload()
            expect(page.locator("link[rel=icon]")).to_have_attribute("href", re.compile("^data:image/png"))
        result = page.evaluate("""async () => {
            const img = new Image();
            img.src = document.querySelector('link[rel=icon]').href;
            await img.decode();
            const style = getComputedStyle(document.querySelector('.wb-brandmark'));
            const canvas = document.createElement('canvas');
            const ctx = canvas.getContext('2d');
            ctx.drawImage(img, 0, 0, 64, 64);
            const rgb = (x,y) => 'rgb(' + [...ctx.getImageData(x,y,1,1).data].slice(0,3).join(', ') + ')';
            const paper = [...ctx.getImageData(0,0,64,64).data].filter((v,i)=>i%4===3 && v>0).length;
            return [rgb(32,6), style.backgroundColor, rgb(41,32), style.color, paper];
        }""")
        print(result)
        assert result[0] == result[1] and result[2] == result[3] and 3400 < result[4] < 4096
    browser.close()
