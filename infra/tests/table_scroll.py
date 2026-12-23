"""Read-only checks for the bottom drag handle on overflowing workspace tables."""
import sys
sys.stdout.reconfigure(encoding="utf-8")
from pathlib import Path
from playwright.sync_api import sync_playwright, expect
main = "--main" in sys.argv
base = "https://localhost:8443" if main else "https://localhost:19443"
with sync_playwright() as pw:
    browser = pw.chromium.launch(channel="msedge")
    page = browser.new_page(ignore_https_errors=True)
    page.goto(base + "/login")
    page.locator("[name=email]").fill("owner@example.test")
    page.locator("[name=password]").fill(Path(".local/owner-password" if main else ".local/qa-owner-password").read_text().strip())
    page.locator("button[type=submit]").click()
    page.wait_for_load_state("domcontentloaded")
    print("Signed in page", page.url.split("?")[0], page.title(), page.locator("main").count(),flush=True)
    expect(page.locator("main")).to_have_attribute("data-live-workspace", "1", timeout=18000)
    def visit(path):
        result = page.goto(base + path)
        assert result.status == 200, (path, result.status)
        print("PASS", path, flush=True)


    errors = []
    page.on("pageerror", lambda e: errors.append(str(e)[:100]))
    page.set_viewport_size({"width":1100,"height":820})
    handle = page.locator('.mail-scroll-handle[data-axis=x]')
    for path, selector in [("/subscribers",".wb-lead-panel"),("/campaigns",".campaign-list-scroll")]:
        visit(path)
        table = page.locator(selector).first
        expect(table).to_be_visible()
        table.evaluate("node => node.scrollIntoView({block:'center'})")
        page.wait_for_function("selector => {const el = document.querySelector(selector);return el.scrollWidth > el.clientWidth + 1}", arg=selector, timeout=5000)
        rect = table.bounding_box()
        x = rect["x"] + rect["width"] / 2
        bottom = min(819, rect["y"] + rect["height"])
        print(path,rect,table.evaluate("el=>[el.scrollWidth,el.clientWidth]"),flush=True)
        page.mouse.move(x, bottom-50)
        expect(handle).to_be_hidden()
        page.mouse.move(x,bottom-4)
        expect(handle).to_be_visible()
        expect(handle).to_have_attribute("aria-controls",table.get_attribute("id"))
        if bottom < 810:
            page.mouse.move(x,bottom+3)
            expect(handle).to_be_visible(timeout=1500)
        thumb=handle.bounding_box()
        assert thumb["width"] >= 64
        page.mouse.move(thumb["x"]+thumb["width"]/2,thumb["y"]+2)
        page.mouse.down()
        page.mouse.move(rect["x"]+rect["width"]-4,bottom-65,steps=6)
        expect(handle).to_be_visible()
        assert table.evaluate("el => el.scrollLeft >= el.scrollWidth - el.clientWidth - 2")
        page.mouse.up()
        expect(handle).to_be_hidden()
        page.mouse.move(x,bottom-5)
        expect(handle).to_be_visible()
        handle.press("Home")
        assert table.evaluate("el=>el.scrollLeft < 2")
        page.mouse.move(x,bottom-60)
        expect(handle).to_be_hidden()
        print("PASS hover, horizontal drag, release and Home",flush=True)
    page.set_viewport_size({"width":2400,"height":1000})
    page.wait_for_function("() => {const el=document.querySelector('.campaign-list-scroll');return el.scrollWidth <= el.clientWidth + 1}",timeout=5000)
    rect=table.bounding_box()
    page.mouse.move(rect['x']+70, min(999,rect['y']+rect['height']-5))
    expect(handle).to_be_hidden()
    assert not errors,errors
    print("PASS no overflow",flush=True)
    browser.close()
