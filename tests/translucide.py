"""Integration with the actual supplied upstream source; all requests stay local."""
import hashlib
import http.cookiejar
import json
import pathlib
import shutil
import socket
import sqlite3
import subprocess
import tempfile
import time
import urllib.error
import urllib.request
import zipfile

BASE = pathlib.Path(__file__).resolve().parents[1]
ARCHIVE = BASE / "tests/fixtures/Translucide-master.zip"
SHA = "d9b9a4ab66dca351d2ec5a6a2b024283adb100c1a2a0c8e6552b3f648c9d4bf5"
ADMIN = "/theme/default/dendrila-privacy/translucide/admin.php"
NATIVE = ("www.googletagmanager.com/gtag/js", "plausible.io/js", "connect.facebook.net")
DATA = {
    "title": "Fixture privacy",
    "texte": '<a href="https://maps.app.goo.gl/example?utm_source=DO_NOT_OUTPUT">Plan</a>'
             '<iframe src="https://www.google.com/maps/embed?pb=DO_NOT_OUTPUT"></iframe>'
             '<img src="https://tile.openstreetmap.org/1/1/1.png">'
             '<template data-dp-service="carte"><iframe title="Local map" src="/fixture-map.html"></iframe></template>'
}
def main():
    assert hashlib.sha256(ARCHIVE.read_bytes()).hexdigest() == SHA
    with tempfile.TemporaryDirectory() as work:
        root = pathlib.Path(work) / "Translucide-master"
        with zipfile.ZipFile(ARCHIVE) as archive:
            archive.extractall(work)
        module = root / "theme/default/dendrila-privacy"
        shutil.copytree(BASE / "module", module)
        with socket.socket() as sock:
            sock.bind(("127.0.0.1", 0))
            port = sock.getsockname()[1]
        url = f"http://127.0.0.1:{port}"
        (root / "config.php").write_text("""<?php
$_SERVER['SERVER_ADDR'] = $_SERVER['SERVER_ADDR'] ?? '127.0.0.1';
require __DIR__.'/api/config.init.php';
$GLOBALS['theme']='default';
$GLOBALS['scheme']='http://';
$GLOBALS['domain']='127.0.0.1';
$GLOBALS['path']='/';
$GLOBALS['root']=__DIR__.'/theme/default/';
$GLOBALS['home']='""" + url + """/';
$GLOBALS['db_sqlite']=__DIR__.'/fixture.sqlite';
$GLOBALS['arg_auth']=true;
$GLOBALS['jquery']='/api/jquery.min.js';
$GLOBALS['pub_hash']='fixture-only-public';
$GLOBALS['priv_hash']='fixture-only-private';
$GLOBALS['pwd_hash_loop']=2;
$GLOBALS['sitename']='Privacy fixture';
$GLOBALS['google_analytics']='G-FIXTURE';
$GLOBALS['plausible']='fixture.test';
$GLOBALS['matomo_url']='matomo.fixture.test';
$GLOBALS['facebook_api_id']='123';
$GLOBALS['after_get_tag']='fixture-hook.php';
require __DIR__.'/theme/default/dendrila-privacy/translucide/bootstrap.php';
ini_set('display_errors','0');
""")
        (root / "theme/default/fixture-hook.php").write_text('<?php header("X-DP-Fixture-Hook: yes");')
        config = """<?php return ['site'=>'fixture','version'=>'1','native_mode'=>isset($_GET['fixture_report'])?'report':'block',
        'categories'=>[['id'=>'media','label'=>'Cartes','description'=>'Cartes externes']],
        'services'=>[['id'=>'carte','category'=>'media','name'=>'Carte','description'=>'Carte de test']]];"""
        (module / "config.php").write_text(config)
        (root / "fixture-map.html").write_text("<p>Local map</p>")
        # Invoke the actual upstream token generator, only in the temporary fixture.
        (root / "fixture-session.php").write_text("""<?php
require __DIR__.'/config.php';
require __DIR__.'/api/function.php';
require __DIR__.'/api/db.php';
$id = (int)($_GET['id'] ?? 0);
token($id, 'fixture@example.invalid', $id === 1 ? 'edit-admin,add-page,edit-page' : 'edit-page');
if (isset($_GET['expired'])) $_SESSION['expires'] = time()-1;
echo 'fixture session';
""")
        # Use the four exact SQLite CREATE TABLE definitions in the upstream installer.
        import re
        install = (root / "api/install.php").read_text()
        with sqlite3.connect(root / "fixture.sqlite") as db:
            for table, body in re.findall(r'CREATE TABLE IF NOT EXISTS `"\.\$GLOBALS\[\'table_(\w+)\'\]\."` \((.*?)\n\s*\)(?: ENGINE=[^;]*)?;', install, re.S):
                if "AUTO_INCREMENT" in body or "bigint(" in body:
                    continue
                assert table in ("content", "meta", "tag", "user")
                db.execute(f'CREATE TABLE IF NOT EXISTS "{table}" ({body})')
            db.execute("INSERT INTO content (state,lang,tpl,url,title,content,user_insert,date_insert) VALUES ('active','fr','page','index','Fixture',?,1,'2026-12-30')", (json.dumps(DATA),))
            db.execute("INSERT INTO meta (id,type,cle,val) VALUES (1,'global','test',?)", ('<a href="https://bit.ly/fixture">short</a>',))
            db.executemany("INSERT INTO user (id,auth,email,date_insert) VALUES (?,?,?,'2026-12-30')", [(1,"edit-admin,add-page,edit-page","admin@example.invalid"), (2,"edit-page","editor@example.invalid")])
        log = pathlib.Path(work) / "server.log"
        with log.open("w") as stream:
            server = subprocess.Popen(["php","-S",f"127.0.0.1:{port}","-t",str(root)], cwd=root, stdout=stream, stderr=stream)
        def client():
            return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
        def get(c, path, headers=None):
            req = urllib.request.Request(url + path, headers={"User-Agent":"Privacy integration fixture", **(headers or {})})
            try:
                response = c.open(req, timeout=5)
            except urllib.error.HTTPError as error:
                response = error
            return response.status, response.headers, response.read().decode("utf-8", errors="replace")
        try:
            for _ in range(100):
                try:
                    get(client(), "/")
                    break
                except urllib.error.URLError:
                    time.sleep(.1)
            anon = client()
            status, headers, body = get(anon, "/")
            assert status == 200 and "Fixture privacy" in body, body[:1000]
            assert headers.get("X-DP-Fixture-Hook") == "yes"
            assert body.count("data-dp-root") == 1 and "administration</a>" not in body
            assert body.index("data-dp-root") < body.index("</main>") < body.index("</footer>")
            assert not any(n in body for n in NATIVE)
            assert "app.lepotager.org/soutenir/" not in body
            assert get(anon, ADMIN + "?scan=1")[0] == 403
            assert get(anon, ADMIN, {"Cookie":"auth=edit-admin"})[0] == 403
            editor = client()
            get(editor, "/fixture-session.php?id=2")
            assert get(editor, ADMIN)[0] == 403
            admin = client()
            get(admin, "/fixture-session.php?id=1")
            status, headers, report = get(admin, ADMIN + "?scan=1")
            assert status == 200, report[:1000]
            assert "Analyse terminée —" in report
            for label in ("Google Analytics","Plausible","Matomo","Facebook","Google Maps","OpenStreetMap","Navigation au clic","Chargement externe possible","utm_source","Bitly"):
                assert label in report, label
            assert "DO_NOT_OUTPUT" not in report and "no-store" in headers["Cache-Control"]
            assert 'href="https://app.lepotager.org/soutenir/" rel="noreferrer"' in report
            assert "administration</a>" in get(admin, "/")[2]
            import re
            token = re.search(r'name="legal_token" value="([a-f0-9]+)"', report).group(1)
            def legal_post(token, sales=False):
                data = urllib.parse.urlencode({"legal_token":token,"create_legal":"1",**({"sales":"1"} if sales else {})}).encode()
                try:
                    with admin.open(urllib.request.Request(url+ADMIN,data=data,headers={"User-Agent":"Privacy integration fixture"})) as response:
                        return response.status,response.read().decode()
                except urllib.error.HTTPError as error:
                    return error.code,error.read().decode()
            assert legal_post("bad")[0] == 403
            assert "Brouillon créé" in legal_post(token, True)[1]
            assert "Déjà existant" in legal_post(token, True)[1]
            with sqlite3.connect(root / "fixture.sqlite") as db:
                drafts = db.execute("SELECT state,url FROM content WHERE url!='index'").fetchall()
                assert len(drafts) == 4 and all(state == "deactivate" for state, _ in drafts)
            assert get(anon, "/mentions-legales")[0] == 503
            settings_url = "/dendrila-privacy-parametres"
            def settings_post(path, fields):
                params = urllib.parse.urlencode({"legal_token":token,**fields}).encode()
                try:
                    with admin.open(urllib.request.Request(url+path,data=params,headers={"User-Agent":"Privacy integration fixture"})) as response:
                        return response.status,response.read().decode()
                except urllib.error.HTTPError as error:
                    return error.code,error.read().decode()
            assert "Page privée créée" in settings_post(ADMIN,{"create_settings":"1"})[1]
            assert "Page privée déjà disponible" in settings_post(ADMIN,{"create_settings":"1"})[1]
            assert settings_url in get(admin, "/")[2]
            assert settings_url not in get(anon, "/")[2]
            assert get(anon,settings_url)[0] == 403
            assert get(editor,settings_url)[0] == 403
            assert get(admin,settings_url)[0] == 200
            assert "Paramètres enregistrés" in settings_post(settings_url,{"save_settings":"1","settings[editor]":"Private fixture <script>bad</script>","settings[native_mode]":"block"})[1]
            assert "Private fixture &lt;script&gt;" in get(admin,settings_url)[2]
            assert "Private fixture" not in get(anon,"/")[2]
            result = settings_post(settings_url,{"create_legal":"1","refresh_legal":"1","settings[editor]":"Private fixture <script>bad</script>","settings[native_mode]":"block"})
            assert "Brouillon actualisé" in result[1]
            with sqlite3.connect(root / "fixture.sqlite") as db:
                saved = db.execute("SELECT content FROM content WHERE url='mentions-legales'").fetchone()[0]
                assert "Private fixture &lt;script&gt;" in saved and "<script>bad</script>" not in saved
                db.execute("UPDATE content SET state='active' WHERE url='dendrila-privacy-parametres'")
            assert get(anon,settings_url)[0] == 403
            with sqlite3.connect(root / "fixture.sqlite") as db:
                db.execute("UPDATE content SET state='deactivate' WHERE url='dendrila-privacy-parametres'")
            # Real browser on the actual CMS. No request may leave the test server.
            from playwright.sync_api import sync_playwright
            with sync_playwright() as pw:
                browser = pw.chromium.launch(args=["--no-sandbox"])
                for width in (320, 1280):
                    page = browser.new_page(viewport={"width":width,"height":800})
                    hits = []
                    page.route("**/*", lambda route: route.continue_() if route.request.url.startswith(url + "/") else route.abort())
                    page.on("request", lambda req: hits.append(req.url))
                    page.goto(url + "/")
                    page.locator(".dp-panel").wait_for(state="visible")
                    actions = page.locator(".dp-actions > button")
                    assert actions.count() == 4
                    boxes = [actions.nth(i).bounding_box() for i in range(4)]
                    assert all(b["height"] >= 44 and abs(b["width"]-boxes[0]["width"]) < 1 for b in boxes)
                    assert abs(boxes[0]["y"]-boxes[1]["y"]) < 1 and abs(boxes[2]["y"]-boxes[3]["y"]) < 1
                    assert boxes[2]["y"] >= boxes[0]["y"] + boxes[0]["height"]
                    assert abs(boxes[0]["x"]-boxes[2]["x"]) < 1 and abs(boxes[1]["x"]-boxes[3]["x"]) < 1
                    assert not any("fixture-map.html" in hit for hit in hits)
                    page.get_by_role("button", name="Fermer sans modifier").click()
                    manage = page.locator("main > [data-dp-root] .dp-manage")
                    assert manage.count() == 1
                    page.evaluate("document.querySelector('main > section').style.minHeight='1800px'")
                    page.evaluate("window.scrollTo(0,0)")
                    first = manage.bounding_box()
                    assert first["y"] + first["height"] <= 800 and first["y"] > 700, first
                    page.evaluate("window.scrollTo(0,500)")
                    middle = manage.bounding_box()
                    assert abs(middle["y"]-first["y"]) <= 2 and abs(middle["x"]-first["x"]) <= 2
                    page.evaluate("window.scrollTo(0,document.documentElement.scrollHeight)")
                    end = manage.bounding_box()
                    content = page.locator("main > section").bounding_box()
                    footer = page.locator("footer").bounding_box()
                    assert end["y"] >= content["y"] + content["height"] - 2
                    assert end["y"] + end["height"] <= footer["y"] + 2
                    page.evaluate("document.querySelector('main > section').style.minHeight=''")
                    page.evaluate("window.scrollTo(0,0)")
                    manage.click()
                    page.get_by_role("button", name="Tout accepter").click()
                    page.locator('iframe[title="Local map"]').wait_for()
                    page.wait_for_function("document.querySelector('iframe[title=\"Local map\"]')?.contentDocument?.body?.textContent?.includes('Local map')")
                    page.goto(url + "/fixture-session.php?id=1")
                    page.goto(url + settings_url)
                    assert page.get_by_role("heading",name="Dendrila Privacy").is_visible()
                    assert page.locator("#audit-status").inner_text() == ""
                    # Intercept the first submit only for the test: inspect the waiting state
                    # synchronously before a real navigation replaces the document.
                    waiting = page.evaluate("""() => {
                        const f=document.getElementById('audit-form');
                        f.addEventListener('submit',e=>e.preventDefault(),{once:true});
                        f.requestSubmit();
                        return {text:document.getElementById('audit-status').textContent,
                                disabled:f.querySelector('button').disabled,
                                scan:new FormData(f).get('scan')};
                    }""")
                    assert waiting == {"text":"Analyse en cours, veuillez patienter…","disabled":True,"scan":"1"}, waiting
                    page.reload()
                    page.get_by_role("button", name="Lancer l’audit").click()
                    page.get_by_role("heading",name=re.compile("Analyse terminée")).wait_for(state="visible",timeout=10000)
                    assert page.get_by_role("link",name="Soutenir le développeur").get_attribute("href") == "https://app.lepotager.org/soutenir/"
                    assert page.get_by_role("button",name="Lancer l’audit").bounding_box()["height"] >= 44
                    assert page.locator("body").evaluate("(e)=>e.scrollWidth<=innerWidth"), page.locator("body").evaluate("(e)=>({width:e.scrollWidth, viewport:innerWidth, overflow:[...e.querySelectorAll(\"*\")].filter(n=>n.getBoundingClientRect().right>innerWidth).map(n=>n.tagName).slice(0,20)})")
                    page.close()
                browser.close()
            # Fail a scan without affecting the fixture session table; restore immediately.
            with sqlite3.connect(root / "fixture.sqlite") as db:
                db.execute("ALTER TABLE content RENAME TO content_disabled")
            try:
                status, _, failed = get(admin, ADMIN + "?scan=1")
                assert status == 200 and 'role="alert"' in failed and 'Échec de l’analyse' in failed
                assert "Analyse terminée —" not in failed
            finally:
                with sqlite3.connect(root / "fixture.sqlite") as db:
                    db.execute("ALTER TABLE content_disabled RENAME TO content")
            expired = client()
            get(expired, "/fixture-session.php?id=1&expired=1")
            assert get(expired, ADMIN)[0] == 403
            with sqlite3.connect(root / "fixture.sqlite") as db:
                db.execute("UPDATE user SET auth='edit-page' WHERE id=1")
            assert get(admin, ADMIN)[0] == 403
            assert not any(n in get(anon, "/?fixture_report=1")[2] for n in NATIVE)
            with sqlite3.connect(root / "fixture.sqlite") as db:
                db.execute("DELETE FROM meta WHERE type='dp-private' AND cle='native_mode'")
            report_body = get(anon, "/?fixture_report=1")[2]
            assert all(n in report_body for n in NATIVE), {n: n in report_body for n in NATIVE}
            print("Translucide actual source: native hook, real session authorization, SQLite audit, report/block OK")
        except Exception:
            print(log.read_text()[-9000:])
            raise
        finally:
            server.terminate()
            server.wait(timeout=5)
if __name__ == "__main__":
    main()
