"""Check the real local calendar controls. No campaign or automation is submitted."""
from playwright.sync_api import expect, sync_playwright
from marketing_journey import PASSWORD_FILE, frame

base = "https://localhost:19443"
stamp = "2035-09-11T14:35"


def calendar(parent, selector, option, hidden=None):
    mode = parent.locator(selector)
    mode.select_option(option)
    date = parent.locator('[name=scheduled_at]')
    expect(date).to_be_visible()
    expect(date).to_have_attribute("type", "datetime-local")
    assert date.evaluate("el => el.required")
    date.fill(stamp)
    expect(date).to_have_value(stamp)
    if hidden:
        expect(parent.locator(hidden)).to_be_hidden()
    mode.select_option("delay" if hidden else "now")
    expect(date).to_be_hidden()
    assert not date.evaluate("el => el.required")


with sync_playwright() as pw:
    browser = pw.chromium.launch(channel="msedge")
    page = browser.new_page(ignore_https_errors=True)
    page.set_default_timeout(10000)
    page.goto(base + "/login")
    page.locator("[name=email]").fill("owner@example.test")
    page.locator("[name=password]").fill(PASSWORD_FILE.read_text().strip())
    page.locator("button[type=submit]").click()
    expect(page.locator("main")).to_be_visible()
    page.goto(base + "/templates?view=forms")
    page.locator('a[href^="#welcome-step-"]').first.click()
    calendar(frame(page), "[data-welcome-timing]", "fixed", "[name=delay_minutes]")
    page.goto(base + "/outreach/sequences/26")
    page.locator('a[href="#compose-email"]').click()
    calendar(frame(page), "[data-timing-mode]", "fixed", "[name=delay_hours]")
    page.goto(base + "/campaigns")
    draft = page.locator('main tbody a[href$="/edit"]:visible').first.evaluate("a => a.href")
    page.goto(draft.removesuffix("/edit") + "/preview")
    calendar(page, "[name=schedule]", "scheduled")
    print("PASS campaign, welcome and follow-up date/time selection and switching back")
    browser.close()
