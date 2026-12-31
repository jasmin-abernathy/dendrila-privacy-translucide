"""Tests navigateur sur un site local factice. Aucun service externe."""
import functools
import http.server
import os
from pathlib import Path
import threading
import sys
from playwright.sync_api import sync_playwright

root = Path(__file__).resolve().parents[1]
handler = functools.partial(http.server.SimpleHTTPRequestHandler, directory=root)
server = http.server.ThreadingHTTPServer(("127.0.0.1", 0), handler)
threading.Thread(target=server.serve_forever, daemon=True).start()
url = f"http://127.0.0.1:{server.server_port}/examples/static.html"
with sync_playwright() as p:
    browser = p.chromium.launch(executable_path=os.environ.get("CHROMIUM") or None, args=["--no-sandbox"])
    for width in (320,375,390,430,768,1280):
        page = browser.new_page(viewport={"width":width,"height":800})
        hits = []
        page.on("request", lambda r: hits.append(r.url))
        page.goto(url)
        panel = page.locator(".dp-panel")
        panel.wait_for(state="visible")
        assert not any("fixture" in x for x in hits)
        assert page.locator("body").evaluate("(e)=>e.scrollWidth<=innerWidth")
        box = panel.bounding_box()
        assert box["x"] >= 0 and box["x"] + box["width"] <= width + 1
        # Four equally wide touch targets in two rows, even at 320px.
        actions = panel.locator(".dp-actions > button")
        assert actions.count() == 4
        boxes = [actions.nth(i).bounding_box() for i in range(4)]
        assert all(b["height"] >= 44 for b in boxes)
        assert abs(boxes[0]["y"]-boxes[1]["y"]) < 1 and abs(boxes[2]["y"]-boxes[3]["y"]) < 1
        assert boxes[2]["y"] >= boxes[0]["y"] + boxes[0]["height"]
        assert abs(boxes[0]["x"]-boxes[2]["x"]) < 1 and abs(boxes[1]["x"]-boxes[3]["x"]) < 1
        assert all(abs(b["width"]-boxes[0]["width"]) < 1 for b in boxes)
        page.get_by_role("button",name="Fermer sans modifier").click()
        panel.wait_for(state="hidden")
        assert not any("fixture" in x for x in hits)
        page.get_by_role("button",name="Gérer mes choix de confidentialité").click()
        page.get_by_role("button",name="Tout refuser").click()
        panel.wait_for(state="hidden")
        page.reload()
        panel.wait_for(state="hidden")
        assert not any("fixture" in x for x in hits)
        page.get_by_role("button",name="Gérer mes choix de confidentialité").click()
        choice = panel.locator(".dp-choice").first
        before = choice.evaluate("e=>getComputedStyle(e).backgroundColor")
        page.get_by_role("checkbox").nth(0).check()
        assert choice.evaluate("e=>getComputedStyle(e).backgroundColor") != before
        assert choice.locator("input+span").evaluate("e=>getComputedStyle(e).fontWeight") == "600"
        page.get_by_role("checkbox").nth(0).uncheck()
        assert choice.evaluate("e=>getComputedStyle(e).backgroundColor") == before
        page.get_by_role("checkbox").nth(0).check()
        page.get_by_role("button",name="Enregistrer mes choix").click()
        page.wait_for_function("window.dendrilaMediaLoaded === true && window.dendrilaMapInitialized === true")
        assert not page.evaluate("!!window.dendrilaStatsLoaded")
        page.get_by_role("button",name="Gérer mes choix de confidentialité").click()
        page.get_by_role("button",name="Tout accepter").click()
        page.wait_for_function("window.dendrilaStatsLoaded === true")
        page.get_by_role("button",name="Gérer mes choix de confidentialité").click()
        page.get_by_role("button",name="Tout refuser").click()
        page.wait_for_load_state("load")
        page.wait_for_function("document.querySelector('.dp-panel')?.hidden === true")
        assert not page.evaluate("!!window.dendrilaMediaLoaded || !!window.dendrilaStatsLoaded")
        assert page.locator("iframe").count()==0
        # Invalid/expired consent opens the panel and does not activate anything.
        page.evaluate("localStorage.setItem('dendrila_privacy_demo',JSON.stringify({version:'old',timestamp:Date.now(),choices:{media:true,stats:true}}))")
        page.reload()
        panel.wait_for(state="visible")
        assert not page.evaluate("!!window.dendrilaMediaLoaded || !!window.dendrilaStatsLoaded")
        page.close()
        print(f"OK width {width}")
    page = browser.new_page()
    page.goto(url)
    assert page.locator("[data-dp-context]").count() == 1
    page.get_by_role("button",name="Fermer sans modifier").click()
    page.get_by_role("button",name="Autoriser : Contenus externes").click()
    page.wait_for_function("window.dendrilaMediaLoaded === true && window.dendrilaMapInitialized === true")
    assert not page.evaluate("!!window.dendrilaStatsLoaded")
    page.get_by_role("button",name="Retirer l’autorisation : Contenus externes").click()
    page.wait_for_load_state("load")
    page.get_by_role("button",name="Autoriser : Contenus externes").wait_for()
    assert page.locator("iframe").count()==0
    assert not page.evaluate("!!window.dendrilaMediaLoaded || !!window.dendrilaStatsLoaded")
    page.close()
    page = browser.new_page()
    page.add_init_script("Object.defineProperty(navigator,'globalPrivacyControl',{value:true})")
    page.goto(url)
    assert page.get_by_role("button",name="Tout accepter").is_disabled()
    assert page.get_by_role("checkbox").nth(0).is_disabled()
    assert page.get_by_role("button",name="Refus imposé par votre navigateur").is_disabled()
    page.close()
    browser.close()
sys.path.insert(0,str(root / "tools"))
from browser_audit import audit
report = audit(url, 1, os.environ.get("CHROMIUM") or None)
assert not report["navigation_failed"]
assert not any(r["external"] for r in report["requests"])
assert any(r["resource"] == "script" for r in report["requests"])
assert not report["cookies"]
print("OK browser audit")
server.shutdown()
