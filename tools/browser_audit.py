#!/usr/bin/env python3
"""Observer le réseau d'un site que vous administrez, sans interaction ni collecte de valeurs."""
import argparse
import json
from pathlib import Path
from urllib.parse import urlsplit
from audit import classify


def safe_host(raw):
    try:
        url = urlsplit(raw)
        if url.scheme in ("http", "https") and url.hostname:
            return url.hostname.lower()
    except ValueError:
        pass
    return None


def request_record(raw, resource_type, home):
    host = safe_host(raw)
    if not host:
        return None
    return {"host": host, "service": classify(host), "resource": resource_type,
            "external": host != home, "state": "requête observée"}


def cookie_record(cookie):
    # Privacy: never read/store the cookie value in our report.
    return {k: cookie.get(k) for k in ("name", "domain", "path", "expires", "httpOnly", "secure", "sameSite")}


def audit(url, seconds, executable=None):
    from playwright.sync_api import sync_playwright
    home = safe_host(url)
    if not home:
        raise ValueError("URL HTTP(S) absolue nécessaire.")
    with sync_playwright() as p:
        browser = p.chromium.launch(executable_path=executable)
        context = browser.new_context(accept_downloads=False, service_workers="block")
        page = context.new_page()
        records = set()
        failures = set()
        def record(req):
            row = request_record(req.url, req.resource_type, home)
            if row:
                records.add(tuple(row.items()))
        def failed(req):
            row = request_record(req.url, req.resource_type, home)
            if row:
                failures.add((row["host"], row["resource"]))
        page.on("request", record)
        page.on("requestfailed", failed)
        navigation_failed = False
        try:
            page.goto(url, wait_until="domcontentloaded", timeout=25000)
            page.wait_for_timeout(seconds * 1000)
        except Exception:
            # Browser exceptions often include a complete URL: don't persist it.
            navigation_failed = True
        cookies = [cookie_record(c) for c in context.cookies()]
        storage = []
        for frame in page.frames:
            host = safe_host(frame.url)
            if not host:
                continue
            try:
                keys = frame.evaluate("""() => {
                  const names = s => {try{return Object.keys(s)}catch{return []}};
                  return {local:names(localStorage),session:names(sessionStorage)};
                }""")
                storage.append({"host":host,"local_keys":keys["local"],"session_keys":keys["session"]})
            except Exception:
                storage.append({"host":host,"state":"non inspecté"})
        result = {"scope":"chargement initial en navigateur vierge, sans clic ni consentement",
                  "site":home, "seconds":seconds, "navigation_failed":navigation_failed,
                  "requests":[dict(x) for x in sorted(records)],
                  "failed_requests":[{"host":h,"resource":r} for h,r in sorted(failures)],
                  "cookies":cookies, "storage":storage,
                  "conclusion":"Une requête observée montre un contact réseau tenté, pas nécessairement un traceur ni une infraction. Des interactions et scénarios supplémentaires peuvent être nécessaires. Les service workers sont désactivés pour cette recette."}
        context.close()
        browser.close()
        return result


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("url")
    parser.add_argument("--seconds",type=int,default=5,choices=range(1,31),metavar="1-30")
    parser.add_argument("--chromium")
    parser.add_argument("--output",type=Path,required=True)
    parser.add_argument("--authorized",action="store_true",help="Je suis autorisé à tester cette page ; des requêtes vers ses tiers pourront partir.")
    args=parser.parse_args()
    if not args.authorized:
        parser.error("Confirmer explicitement l'autorisation et le chargement réel avec --authorized.")
    args.output.write_text(json.dumps(audit(args.url,args.seconds,args.chromium),ensure_ascii=False,indent=2)+"\n",encoding="utf-8")
