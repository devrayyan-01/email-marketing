"""Local browser checks, including drag and select submissions intercepted before any write."""
from pathlib import Path
import sys
from urllib.parse import parse_qs
from playwright.sync_api import sync_playwright, expect

main = "--main" in sys.argv
base = "https://localhost:8443" if main else "https://localhost:19443"
with sync_playwright() as runner:
    browser = runner.chromium.launch(channel="msedge")
    page = browser.new_page(ignore_https_errors=True, viewport={"width": 1440, "height": 850})
    page.set_default_timeout(8000)
    errors = []
    page.on("pageerror", lambda error: errors.append(str(error)))
    page.goto(base + "/login")
    page.locator("[name=email]").fill("owner@example.test")
    page.locator("[name=password]").fill(Path(".local/owner-password" if main else ".local/qa-owner-password").read_text().strip())
    page.locator("button[type=submit]").click()
    expect(page.locator("main")).to_have_attribute("data-live-workspace", "1", timeout=18000)
    def visit(path):
        response = page.goto(base + path)
        assert response and response.status == 200, (path, response.status if response else None)

    visit("/leads/pipeline")
    board = page.locator("#lead-pipeline")
    expect(board).to_be_visible()
    page.wait_for_function("document.getElementById('lead-pipeline').style.getPropertyValue('--available-height') !== ''")
    expect(board.locator(".lead-pipeline-column")).to_have_count(6)
    for width, height in [(1440,850), (977,730), (390,844)]:
        page.set_viewport_size({"width":width,"height":height})
        page.wait_for_timeout(300)
        page.screenshot(path=f".local/pipeline-{width}.png")
        bounds = board.bounding_box()
        print("Viewport", width, height, "board bottom", round(bounds["y"] + bounds["height"]), flush=True)
        assert bounds["height"] >= height * .55 and bounds["y"] + bounds["height"] <= height
        assert page.evaluate("document.documentElement.scrollWidth <= innerWidth+2")
        assert board.evaluate("b => b.scrollHeight <= b.clientHeight+2")
        if width == 390:
            page.get_by_role("button", name="Next stage").click()
            page.wait_for_timeout(400)
            assert board.evaluate("b => b.scrollLeft > 0")
    page.set_viewport_size({"width":1440,"height":850})
    visit("/leads/pipeline")
    first = board.locator(".lead-pipeline-card").first
    expect(first).to_be_visible()
    address = first.locator("a").get_attribute("title")
    search = page.get_by_label("Search leads",exact=True)
    search.fill(address)
    with page.expect_navigation():
        search.press("Enter")
    expect(board.locator(".lead-pipeline-card").first.locator("a")).to_have_attribute("title",address)
    expect(page.get_by_role("link",name="Clear search")).to_be_visible()
    page.get_by_role("link",name="Clear search").click()
    page.wait_for_url(base + "/leads/pipeline")
    if not main:
        expect(board.locator("[data-stage=new] .lead-pipeline-card")).to_have_count(30)
        board.locator('[data-stage=new] a[rel="next"]').click()
        expect(board.locator("[data-stage=new] .lead-pipeline-card")).to_have_count(30)
        page.wait_for_url("**new_page=2*")
    submissions = []
    def intercept(route):
        submissions.append(parse_qs(route.request.post_data or "").get("stage"))
        route.fulfill(status=204)
    page.route("**/leads/*/stage",intercept)
    card = board.locator("[data-stage=new] .lead-pipeline-card").first
    with page.expect_response("**/leads/*/stage"):
        card.locator("select").select_option("qualified")
    with page.expect_response("**/leads/*/stage"):
        card.drag_to(board.locator("[data-stage=contacted]"))
    assert submissions == [["qualified"], ["contacted"]], submissions
    visit("/leads/manage")
    expect(page.locator("main input[type=search]:visible")).to_have_count(1)
    expect(page.locator("#lead-bulk:visible")).to_have_count(0)
    saved = page.locator("summary", has_text="Saved filters")
    saved.click()
    menu = page.locator(".wb-filter-body", has=page.get_by_label("Filter name"))
    expect(menu).to_be_visible()
    for width in (1440, 977, 390):
        page.set_viewport_size({"width":width,"height":844})
        page.wait_for_timeout(300)
        bounds = menu.bounding_box()
        assert bounds["x"] >= 0 and bounds["x"] + bounds["width"] <= width, (width,bounds)
        assert menu.evaluate("el => el.scrollWidth <= el.clientWidth+1")
    saved.click()
    page.set_viewport_size({"width":1440,"height":850})
    page.locator("[data-lead-select]").first.check()
    expect(page.locator("#lead-bulk")).to_be_visible()
    page.wait_for_timeout(400)
    expect(page.locator("[data-lead-select]").first).to_be_checked()
    page.locator("[data-lead-select]").first.uncheck()
    expect(page.locator("#lead-bulk:visible")).to_have_count(0)
    page.set_viewport_size({"width":390,"height":844})
    page.wait_for_timeout(300)
    assert page.evaluate("document.documentElement.scrollWidth <= innerWidth+2")
    assert not errors, errors
    print("PASS board sizing, stage navigation, search, intercepted stage changes and lead list controls")
    browser.close()
