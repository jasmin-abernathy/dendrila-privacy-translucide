#!/usr/bin/env python3
"""Inspection locale sans accès réseau de fichiers HTML rendus et sources de thèmes."""
import argparse
import json
from html.parser import HTMLParser
from pathlib import Path
from urllib.parse import urlsplit, parse_qsl
import re

KNOWN = {
    "google-analytics.com": "Google Analytics",
    "googletagmanager.com": "Google Tag Manager",
    "doubleclick.net": "Google Ads",
    "facebook.net": "Meta",
    "facebook.com": "Meta",
    "youtube.com": "YouTube",
    "youtube-nocookie.com": "YouTube (mode confidentialité)",
    "vimeo.com": "Vimeo",
    "tiktok.com": "TikTok",
    "hotjar.com": "Hotjar",
    "clarity.ms": "Microsoft Clarity",
    "googlesyndication.com": "Google Ads",
    "maps.googleapis.com": "Google Maps",
    "maps.google.com": "Google Maps",
    "maps.app.goo.gl": "Google Maps (lien court)",
    "goo.gl": "Google (lien court à vérifier)",
    "openstreetmap.org": "OpenStreetMap (carte ou tuiles)",
    "openstreetmap.fr": "OpenStreetMap France (carte ou tuiles)",
    "mapbox.com": "Mapbox",
    "maptiler.com": "MapTiler",
    "arcgis.com": "Esri ArcGIS",
    "carto.com": "CARTO",
    "here.com": "HERE Maps",
    "bing.com": "Microsoft Bing (carte ou recherche)",
    "geoportail.gouv.fr": "Géoportail",
    "geopf.fr": "IGN Géoplateforme",
    "umap.openstreetmap.fr": "uMap",
    "bit.ly": "Bitly (redirection)",
    "t.co": "X (redirection)",
    "tinyurl.com": "TinyURL (redirection)",
    "lnkd.in": "LinkedIn (redirection)",
    "linktr.ee": "Linktree",
    "mailchimp.com": "Mailchimp",
    "list-manage.com": "Mailchimp",
    "brevo.com": "Brevo",
    "google.com": "Google (vérifier le service)",
    "calendly.com": "Calendly",
    "stripe.com": "Stripe",
    "paypal.com": "PayPal",
}
TRACKING = re.compile(r"utm_[a-z0-9_]{1,30}\Z", re.I)
CLICK_IDS = {"gclid", "fbclid", "msclkid", "dclid", "ttclid", "mc_eid", "_ga", "igshid", "yclid"}


def tracking_names(query):
    return sorted({k.lower() for k, _ in parse_qsl(query, keep_blank_values=True)
                   if TRACKING.fullmatch(k) or k.lower() in CLICK_IDS})


STORAGE = re.compile(r"\b(?:document\.cookie|set_cookie\s*\(|setcookie\s*\(|localStorage|sessionStorage|indexedDB|navigator\.sendBeacon)\b", re.I)


def classify(host):
    return next((KNOWN[suffix] for suffix in sorted(KNOWN, key=len, reverse=True) if host == suffix or host.endswith("." + suffix)), "Service non identifié")


class Audit(HTMLParser):
    def __init__(self, path, host):
        super().__init__(convert_charrefs=True)
        self.path, self.host, self.findings = path, host, []
        self.inert = 0

    def add(self, kind, value, service="", state="à vérifier"):
        row = dict(file=self.path, line=self.getpos()[0], type=kind, value=value, service=service, state=state)
        if row not in self.findings:
            self.findings.append(row)

    def handle_starttag(self, tag, attrs):
        attrs = dict(attrs)
        if tag == "template":
            self.inert += 1
        for attr in ("src", "srcset", "href", "data-src", "action", "poster", "ping"):
            value = attrs.get(attr) or ""
            if attr == "href" and tag not in ("a", "area", "link", "image", "use"):
                continue
            if attr == "href" and tag in ("a", "area") and value and not value.startswith("//"):
                try:
                    parsed = urlsplit(value)
                except ValueError:
                    parsed = None
                    self.add("URL malformée", "lien à vérifier", state="indice statique")
                if parsed and not parsed.scheme:
                    tracking = tracking_names(parsed.query)
                    if tracking:
                        self.add("paramètres de suivi", "lien local (" + ", ".join(tracking) + ")", state="suivi potentiel au clic")
            for raw in re.findall(r"(?:https?:)?//[^\s,<>\"]+", value):
                try:
                    parsed = urlsplit("https:" + raw if raw.startswith("//") else raw)
                    host = parsed.hostname
                except ValueError:
                    self.add("URL malformée", "référence à vérifier", state="indice statique")
                    continue
                if not host:
                    continue
                service = classify(host)
                if host == "google.com" or host.endswith(".google.com"):
                    if parsed.path.startswith("/maps"):
                        service = "Google Maps"
                is_navigation = tag in ("a", "area") and attr == "href"
                state = "template inerte" if self.inert else ("navigation au clic, pas de preuve de traceur" if is_navigation else "référence externe")
                if host != self.host:
                    self.add(tag + ":" + attr, host, service, state)
                # Report names, never tracking identifiers or query values.
                tracking = tracking_names(parsed.query)
                if tracking:
                    self.add("paramètres de suivi", host + " (" + ", ".join(tracking) + ")", service, "suivi potentiel au clic ou au chargement")
                if attr == "ping":
                    self.add("lien ping", host, service, "requête de suivi potentielle au clic")
        if tag == "iframe" and "srcdoc" in attrs:
            self.add("iframe:srcdoc", "contenu incorporé", state="à examiner")

    def handle_endtag(self, tag):
        if tag == "template":
            self.inert = max(0, self.inert - 1)


def inspect(path, base, host):
    data = path.read_text(encoding="utf-8", errors="replace")
    report = Audit(str(path.relative_to(base)), host)
    if path.suffix.lower() in (".html", ".htm"):
        report.feed(data)
    for i, line in enumerate(data.splitlines(), 1):
        for match in STORAGE.finditer(line):
            report.findings.append(dict(file=report.path, line=i, type="stockage/appel", value=match.group(), service="", state="indice statique"))
        if path.suffix.lower() in (".php", ".js", ".css"):
            for raw in re.findall(r"(?:https?:)?//[a-zA-Z0-9.-]+", line):
                host_found = urlsplit("https:" + raw if raw.startswith("//") else raw).hostname
                if host_found and host_found != host:
                    report.findings.append(dict(file=report.path, line=i, type="source", value=host_found, service=classify(host_found), state="indice statique"))
    return report.findings


def scan(root, host):
    if not root.is_dir():
        raise ValueError("Le dossier doit exister.")
    results, skipped = [], []
    for path in sorted(root.rglob("*")):
        rel = path.relative_to(root)
        if any(part.startswith(".") or part in ("node_modules", "vendor", "cache", "uploads", "backup") for part in rel.parts):
            continue
        if path.is_symlink() or not path.is_file() or path.suffix.lower() not in (".html", ".htm", ".php", ".js", ".css"):
            continue
        if path.name.startswith("config") or path.stat().st_size > 2_000_000:
            skipped.append(str(rel))
            continue
        try:
            results.extend(inspect(path, root, host))
        except (OSError, ValueError) as error:
            skipped.append(str(rel) + ": " + str(error))
    return {"scope": "analyse locale statique, sans exécution des scripts ni observation des requêtes",
            "host": host, "findings": results, "skipped": skipped,
            "conclusion": "Aucun résultat n'établit l'absence de traceurs. Vérifier les requêtes réelles et configurer les exemptions au cas par cas."}


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("directory", type=Path)
    parser.add_argument("--host", required=True, help="nom de domaine propre, sans protocole")
    parser.add_argument("--output", type=Path)
    args = parser.parse_args()
    if not re.fullmatch(r"[a-zA-Z0-9.-]+", args.host):
        parser.error("Nom de domaine invalide")
    report = scan(args.directory.resolve(), args.host.lower())
    data = json.dumps(report, ensure_ascii=False, indent=2)
    if args.output:
        args.output.write_text(data + "\n", encoding="utf-8")
    else:
        print(data)


if __name__ == "__main__":
    main()
