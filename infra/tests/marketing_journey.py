"""Exercise a real, local marketing journey without dispatching a campaign.

Run only against the dedicated QA stack. All fixtures remain in the workspace.
The operator password is read from .local/qa-owner-password and never logged.
"""

from __future__ import annotations

import argparse
import html
import re
import time
from pathlib import Path
from urllib.parse import urljoin, urlparse
from uuid import uuid4

from playwright.sync_api import expect, sync_playwright


ROOT = Path(__file__).resolve().parents[2]
PASSWORD_FILE = ROOT / ".local" / "qa-owner-password"


def must_be_local(base: str) -> str:
    parsed = urlparse(base)
    if parsed.scheme != "https" or parsed.hostname != "localhost" or parsed.port != 19443:
        raise ValueError("The browser journey only runs against https://localhost:19443")
    if base.rstrip("/") != "https://localhost:19443":
        raise ValueError("Unexpected QA origin")
    return base.rstrip("/")


def frame(page):
    expect(page.locator("#wb-form-dialog")).to_be_visible()
    return page.frame_locator("#wb-form-dialog iframe")


def mailpit_message(context, base: str, address: str, subject: str, *, timeout=30):
    """Poll only the authenticated, same-origin Mailpit preview proxy."""
    deadline = time.monotonic() + timeout
    while time.monotonic() < deadline:
        response = context.request.get(
            base + "/preview-inbox/api/v1/search",
            params={"query": f"to:{address}"},
        )
        if response.ok:
            for item in response.json().get("messages", []):
                if subject.casefold() in item.get("Subject", "").casefold() and any(
                    address == recipient.get("Address") for recipient in item.get("To", [])
                ):
                    detail = context.request.get(
                        base + "/preview-inbox/api/v1/message/" + item["ID"]
                    )
                    if detail.ok:
                        return detail.json()
        time.sleep(2 if timeout > 30 else 0.5)
    raise AssertionError(f"Local preview was not captured for {address}")


def main() -> None:
    parser = argparse.ArgumentParser()
    parser.add_argument("--base", default="https://localhost:19443")
    parser.add_argument("--resume-existing", help="Continue a previously created list and template suffix")
    parser.add_argument("--confirmed", action="store_true", help="The resumed lead has already confirmed")
    parser.add_argument("--workspace", choices=["Agency", "Business"], default="Agency")
    args = parser.parse_args()
    base = must_be_local(args.base)
    password = PASSWORD_FILE.read_text(encoding="utf-8").strip()
    assert password, "Local QA owner password file is empty"
    suffix = args.resume_existing or uuid4().hex[:8]
    list_name = f"Northstar summer launch {suffix}"
    template_name = f"Northstar summer email {suffix}"
    form_name = f"Northstar summer signup {suffix}"
    campaign_name = f"Northstar summer draft {suffix}"
    lead = f"northstar-{suffix}@example.test"

    with sync_playwright() as pw:
        browser = pw.chromium.launch(channel="msedge", headless=True)
        owner = browser.new_context(ignore_https_errors=True, viewport={"width": 1440, "height": 900})
        page = owner.new_page()
        page.goto(base + "/login")
        page.locator('[name="email"]').fill("owner@example.test")
        page.locator('[name="password"]').fill(password)
        page.locator('button[type="submit"]').click()
        expect(page).not_to_have_url(re.compile(r"/login(?:\?|$)"))
        expect(page.locator("main")).to_have_attribute("data-live-workspace", "1" if args.workspace == "Business" else "2")
        expect(page.locator(".wb-switcher [aria-current=true]")).to_contain_text(args.workspace)
        page.goto(base + "/operations")
        expect(page.locator("main")).to_contain_text("External sending off")
        print("PASS owner sign-in on isolated QA stack")

        if not args.resume_existing:
            # Create a real recipient list in the workbench.
            page.goto(base + "/tags")
            page.get_by_role("link", name="Create list", exact=True).click()
            list_form = frame(page)
            list_form.get_by_label("List name").fill(list_name)
            list_form.get_by_role("button", name="Create list").click()
            expect(page.get_by_text(list_name, exact=True).first).to_be_visible()
            print(f"PASS list: {list_name}")

            # Build, preview, save and reopen the email template.
            page.goto(base + "/templates")
            page.locator('.wb-section-heading').get_by_role("link", name="New template").click()
            template = frame(page)
            template.locator('[name="name"]').fill(template_name)
            expect(template.locator("#tb-blocks")).to_have_attribute("aria-busy", "false")
            template.locator("#tb-search").fill("title")
            template.locator(".gjs-block:visible").first.click()
            template.locator("#tb-search").fill("")
            expect(template.frame_locator("#gjs iframe.gjs-frame").get_by_text("Your heading")).to_be_visible(timeout=15000)
            canvas = template.frame_locator("#gjs iframe.gjs-frame")
            for selector, text in (("h1", "Northstar summer guide"), ("h2", "See you on the trail")):
                canvas.locator(selector).dblclick()
                page.keyboard.press("Control+a")
                page.keyboard.insert_text(text)
                template.locator("#tb-search").click()
            template.locator('[data-preview]').click()
            expect(template.locator("iframe.tb-preview")).to_be_visible()
            template.locator('[data-preview]').click()
            template.get_by_role("button", name="Save template").click()
            expect(page.locator("#wb-form-dialog")).to_be_hidden()
        page.goto(base + "/tags")
        expect(page.get_by_text(list_name, exact=True).first).to_be_visible()
        page.goto(base + "/templates")
        template_row = page.locator(".wb-records[aria-label='Email templates'] tr").filter(has_text=template_name)
        expect(template_row).to_be_visible()
        template_row.get_by_role("link", name="Edit").click()
        template = frame(page)
        expect(template.locator('[name="name"]')).to_have_value(template_name)
        expect(template.frame_locator("#gjs iframe.gjs-frame").get_by_text("See you on the trail")).to_be_visible()
        page.get_by_role("button", name="Close form").click()
        print(f"PASS template saved and reopened: {template_name}")

        # Signup form uses the just-created list and the local SMTP service.
        page.goto(base + "/templates?view=forms")
        if not page.locator(".wb-records[aria-label='Signup forms'] tr").filter(has_text=form_name).count():
            page.get_by_role("link", name="Create signup form", exact=True).click()
            signup = frame(page)
            signup.get_by_label("Internal name").fill(form_name)
            signup.get_by_label("Public headline").fill("Get Northstar summer updates")
            signup.get_by_label("List tag").select_option(label=list_name)
            signup.get_by_label("Description").fill("Summer launch updates from Northstar.")
            signup.get_by_label("Consent statement").fill("I agree to receive Northstar summer updates by email.")
            signup.get_by_label("Email service", exact=True).select_option(label="Local preview")
            signup.get_by_label("From name").fill("Northstar")
            signup.get_by_label("From email").fill("northstar@example.test")
            signup.get_by_role("button", name="Create form").click()
            expect(page.locator("#wb-form-dialog")).to_be_hidden()
            page.reload()
        form_row = page.locator(".wb-records[aria-label='Signup forms'] tr").filter(has_text=form_name)
        expect(form_row).to_be_visible()
        form_url = form_row.get_by_role("link", name="Open signup form").get_attribute("href")
        assert form_url
        print(f"PASS signup form: {form_name}")

        if not args.confirmed:
            # Public signup occurs in a separate, unauthenticated browser context.
            visitor = browser.new_context(ignore_https_errors=True)
            public = visitor.new_page()
            signup_url = urljoin(base, form_url)
            assert signup_url.startswith(base + "/join/")
            public.goto(signup_url)
            expect(public.get_by_role("heading", name="Get Northstar summer updates")).to_be_visible()
            public.get_by_label("Email", exact=True).fill(lead)
            public.get_by_label("First name").fill("Northstar")
            public.get_by_label("Last name").fill("Visitor")
            public.locator('[name="consent"]').check()
            public.get_by_role("button", name="Subscribe").click()
            expect(public.get_by_text("Check your inbox for a confirmation link.")).to_be_visible()
            print(f"PASS consented public signup: {lead}")

            message = mailpit_message(owner, base, lead, "confirm")
            body = html.unescape(message.get("HTML", "") or message.get("Text", ""))
            match = re.search(r'https?://[^\s"<>]+/join/confirm/[A-Za-z0-9_-]+', body)
            assert match, "Confirmation link absent from the local preview"
            link = match.group(0).replace("&amp;", "&")
            assert link.startswith(base + "/join/confirm/"), "Confirmation URL left the QA app"
            public.goto(link)
            public.get_by_role("button", name="Confirm subscription").click()
            expect(public.get_by_text("Your subscription is confirmed.")).to_be_visible()
            print("PASS Mailpit capture and confirmation")
            visitor.close()

        # Target the saved list with a draft. Never press a send or schedule action.
        page.goto(base + "/tags")
        list_row = page.locator("table tr").filter(has_text=list_name)
        expect(list_row).to_be_visible()
        list_row.get_by_role("link", name="Target list").click()
        campaign = frame(page)
        campaign.locator('[name="name"]').fill(campaign_name)
        campaign.locator('[name="subject"]').fill("Northstar summer starts soon")
        if campaign.locator('[name="from_name"]').count():
            campaign.locator('[name="from_name"]').fill("Northstar")
        if campaign.locator('[name="from_email"]').count():
            campaign.locator('[name="from_email"]').fill("northstar@example.test")
        if campaign.locator('[name="email_service_id"]').count():
            service = campaign.locator('[name="email_service_id"]')
            assert "Local preview" in service.locator("option:checked").inner_text()
        campaign.locator('[name="template_id"]').select_option(label=template_name)
        assert campaign.locator('[name="target_list"]').input_value(), "List target not carried into draft"
        content = ("Hi {{first_name}}, our summer trail guide is ready. This week we explore three quiet "
                   "routes for early mornings. Look for the full itinerary on Friday. "
                   "Unsubscribe: {{unsubscribe_url}}")
        if campaign.locator(".note-editable").count():
            campaign.locator(".note-editable").fill(content)
        else:
            campaign.locator('textarea[name="content"]').fill(content)
        draft = campaign.get_by_role("button", name="Save and continue")
        expect(draft).to_be_visible()
        draft.click()
        expect(page.get_by_role("dialog", name="Campaign preview and sending")).to_be_visible()
        expect(campaign.locator('input[name="tags[]"]:checked')).to_have_count(1)
        expect(campaign.get_by_text(list_name, exact=False).first).to_be_attached()
        page.get_by_role("button", name="Close form").click()
        page.goto(base + "/campaigns")
        row = page.locator("tr[data-campaign-id]").filter(has_text=campaign_name)
        expect(row).to_be_visible()
        print(f"PASS list-targeted campaign draft: {campaign_name}")
        print("PASS journey complete; all synthetic fixtures retained")
        owner.close()
        browser.close()


if __name__ == "__main__":
    main()
