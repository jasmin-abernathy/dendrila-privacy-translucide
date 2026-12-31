import sys
import tempfile
import unittest
from pathlib import Path
sys.path.insert(0,str(Path(__file__).resolve().parents[1] / "tools"))
from audit import scan
from documentation import generate
from browser_audit import request_record, cookie_record

class Tests(unittest.TestCase):
    def test_audit(self):
        with tempfile.TemporaryDirectory() as d:
            root = Path(d)
            (root/"a.html").write_text('<script src="https://www.googletagmanager.com/a"></script><template><iframe src="https://www.youtube-nocookie.com/embed/a"></iframe></template><img src="https://example.test/a">')
            (root/"b.js").write_text('localStorage.setItem("a","b");')
            (root/"config.php").write_text('https://secret.test/')
            r=scan(root,"example.test")
            self.assertEqual(len(r["findings"]),3)
            self.assertEqual(r["findings"][0]["service"],"Google Tag Manager")
            self.assertEqual(r["findings"][1]["state"],"template inerte")
            self.assertEqual(r["findings"][2]["type"],"stockage/appel")
            self.assertEqual(r["skipped"],["config.php"])
    def test_links_maps(self):
        with tempfile.TemporaryDirectory() as d:
            root=Path(d)
            (root/"maps.html").write_text('<a href="https://www.google.com/maps?a=1&amp;utm_source=secret">Carte</a><iframe src="https://www.openstreetmap.org/export/embed.html"></iframe><a href="/page?fbclid=private" ping="https://tracker.test/p">Lien</a>')
            (root/"tiles.js").write_text('L.tileLayer("https://tile.openstreetmap.org/{z}/{x}/{y}.png")')
            r=scan(root,"example.test")
            self.assertTrue(any(x["service"]=="Google Maps" and "clic" in x["state"] for x in r["findings"]))
            self.assertTrue(any(x["service"].startswith("OpenStreetMap") and x["type"]=="iframe:src" for x in r["findings"]))
            self.assertTrue(any(x["type"]=="lien ping" for x in r["findings"]))
            self.assertTrue(any(x["type"]=="paramètres de suivi" and "fbclid" in x["value"] for x in r["findings"]))
            self.assertTrue(any(x["value"]=="tile.openstreetmap.org" for x in r["findings"]))
            self.assertNotIn("secret",str(r))
            self.assertNotIn("private",str(r))
    def test_malformed_links_do_not_hide_other_findings(self):
        with tempfile.TemporaryDirectory() as d:
            root = Path(d)
            (root/"page.html").write_text('<a href="https://[invalid/">Lien</a>'
                '<iframe src="https://www.openstreetmap.org/export/embed.html"></iframe>'
                '<a href="/page?utm_user%40private.test=hidden&utm_source=private">Lien</a>')
            result = scan(root, "example.test")
            self.assertFalse(result["skipped"])
            self.assertTrue(any(x["type"] == "URL malformée" for x in result["findings"]))
            self.assertTrue(any(x["type"] == "iframe:src" for x in result["findings"]))
            self.assertTrue(any("utm_source" in x["value"] for x in result["findings"]))
            self.assertNotIn("private", str(result))
    def test_browser_redaction(self):
        r=request_record("https://tile.openstreetmap.org/a?user=private","image","example.test")
        self.assertTrue(r["external"])
        self.assertEqual(r["service"],"OpenStreetMap (carte ou tuiles)")
        self.assertNotIn("private",str(r))
        self.assertNotIn("value",cookie_record({"name":"test","value":"secret","domain":"example.test"}))
        self.assertIsNone(request_record("data:hello","image","example.test"))
    def test_documents(self):
        result=generate({"controller":"Entreprise X","processing":[{"purpose":"Contact"}]})
        self.assertIn("Entreprise X",result)
        self.assertIn("Contact",result)
        self.assertIn("[À RENSEIGNER]",result)
        self.assertIn("avant publication",result)
if __name__ == "__main__":
    unittest.main()
