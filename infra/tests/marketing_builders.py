"""Exercise the local Cedar examples and builder previews without sending mail."""
from marketing_journey import PASSWORD_FILE, frame
from playwright.sync_api import expect, sync_playwright

BASE = "https://localhost:19443"


def preview(page):
    page.goto(BASE + "/templates")
    row = page.locator("tbody tr").filter(has_text="Cedar Notes | Studio invitation")
    row.get_by_text("Preview", exact=True).click()
    form = frame(page)
    pane = form.locator(".wb-template-preview")
    expect(pane).to_be_visible()
    for width, height in [(1420, 655), (1500, 940), (390, 844)]:
        page.set_viewport_size({"width": width, "height": height})
        page.wait_for_timeout(450)
        size = pane.bounding_box()
        assert size["height"] > height * .53, size
        assert size["y"] + size["height"] <= height, size
    page.set_viewport_size({"width": 1500, "height": 940})
    expect(form.frame_locator(".wb-template-preview").get_by_text("Join Cedar Notes")).to_be_visible()
    expect(form.get_by_role("link", name="Open signup form")).to_be_visible()
    form.get_by_label("Preview content").select_option(value="")
    expect(form.frame_locator(".wb-template-preview").get_by_text("{{content}}")).to_be_visible()


def email(page):
    page.goto(BASE + "/templates")
    page.get_by_text("New template", exact=True).click()
    form = frame(page)
    canvas = form.frame_locator("#gjs iframe.gjs-frame")
    canvas.locator("h1").click()
    form.get_by_label("Animation", exact=True).select_option("rise")
    form.locator("[data-preview]").click()
    title = form.frame_locator(".tb-preview").locator("h1")
    expect(title).to_have_css("animation-name", "wb-rise")
    page.emulate_media(reduced_motion="reduce")
    expect(title).to_have_css("animation-name", "none")
    expect(title).to_be_visible()
    page.emulate_media(reduced_motion="no-preference")


def signup(page):
    page.goto(BASE + "/templates?view=forms")
    page.get_by_role("link", name="Create signup form", exact=True).click()
    form = frame(page)
    form.get_by_label("Public headline", exact=True).fill("Get Cedar Notes")
    expect(form.locator(".signup-canvas h1")).to_have_text("Get Cedar Notes")
    form.get_by_role("button", name="Add heading").click()
    form.get_by_label("Block text").fill("Our next workshop")
    form.get_by_label("Animation", exact=True).select_option("rise")
    form.get_by_role("button", name="Preview", exact=True).click()
    expect(form.locator(".signup-canvas h2")).to_have_text("Our next workshop")
    expect(form.locator(".signup-canvas h2")).to_have_css("animation-name", "wb-rise")


if __name__ == "__main__":
    with sync_playwright() as pw:
        browser = pw.chromium.launch(channel="msedge")
        page = browser.new_page(ignore_https_errors=True, viewport={"width": 1500, "height": 940})
        page.set_default_timeout(6500)
        page.goto(BASE + "/login")
        page.locator("[name=email]").fill("owner@example.test")
        page.locator("[name=password]").fill(PASSWORD_FILE.read_text().strip())
        page.locator("button[type=submit]").click()
        expect(page.locator("main")).to_be_visible()
        errors = []
        for test in (preview, email, signup):
            try:
                test(page)
                print("PASS", test.__name__, flush=True)
            except Exception as exc:
                errors.append(test.__name__)
                print("FAIL", test.__name__, str(exc)[:390], flush=True)
        browser.close()
        assert not errors, errors
