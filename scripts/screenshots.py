#!/usr/bin/env python3
"""Capture full-page screenshots of the public site and admin panel via headless Chrome CDP.

Usage:
    python3 scripts/screenshots.py [--base-url http://localhost:8080] [--out docs/screenshots]

Requires Google Chrome/Chromium and Python packages: requests, websocket-client.
"""
import argparse
import base64
import json
import os
import subprocess
import sys
import time
import urllib.request

import requests
import websocket

CHROME = next((p for p in ['google-chrome', 'chromium', 'chromium-browser']
               if subprocess.run(['which', p], capture_output=True).returncode == 0), None)
PORT = 9223


def cdp(ws, method, params=None, msg_id=None):
    msg_id = msg_id or cdp.next_id
    cdp.next_id += 1
    ws.send(json.dumps({'id': msg_id, 'method': method, 'params': params or {}}))
    while True:
        data = json.loads(ws.recv())
        if data.get('id') == msg_id:
            if 'error' in data:
                raise RuntimeError(f"CDP {method}: {data['error']}")
            return data.get('result', {})

cdp.next_id = 1


def wait_for_load(ws):
    for _ in range(40):
        state = cdp(ws, 'Runtime.evaluate', {'expression': 'document.readyState', 'returnByValue': True})
        if state.get('result', {}).get('value') == 'complete':
            return
        time.sleep(0.25)


def prepare_page(ws, width, height, mobile):
    cdp(ws, 'Emulation.setDeviceMetricsOverride', {
        'width': width, 'height': height,
        'deviceScaleFactor': 1, 'mobile': mobile,
    })
    cdp(ws, 'Emulation.setEmulatedMedia', {
        'features': [{'name': 'prefers-reduced-motion', 'value': 'reduce'}],
    })


def load_and_settle(ws, url, width, height):
    cdp(ws, 'Page.navigate', {'url': url})
    wait_for_load(ws)
    time.sleep(1.2)
    # Scroll through the page to trigger IntersectionObserver reveals and lazy images.
    page_h = cdp(ws, 'Runtime.evaluate', {
        'expression': 'document.body.scrollHeight', 'returnByValue': True
    }).get('result', {}).get('value', 0)
    for y in range(0, int(page_h), max(400, height - 100)):
        cdp(ws, 'Runtime.evaluate', {'expression': f'window.scrollTo(0, {y})'})
        time.sleep(0.12)
    cdp(ws, 'Runtime.evaluate', {'expression': 'window.scrollTo(0, 0)'})
    time.sleep(0.6)
    # Wait for web fonts if available.
    try:
        cdp(ws, 'Runtime.evaluate', {'expression': 'document.fonts.ready', 'awaitPromise': True})
    except Exception:
        pass


def capture(ws, path):
    result = cdp(ws, 'Page.captureScreenshot', {'format': 'png', 'captureBeyondViewport': True})
    with open(path, 'wb') as f:
        f.write(base64.b64decode(result['data']))
    print('saved', path)


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument('--base-url', default='http://localhost:8080')
    ap.add_argument('--out', default='docs/screenshots')
    ap.add_argument('--email', default='admin@x3m.in')
    ap.add_argument('--password', default='admin')
    args = ap.parse_args()
    if not CHROME:
        sys.exit('Google Chrome or Chromium is required')
    os.makedirs(args.out, exist_ok=True)

    profile = '/tmp/opencode/chrome-screenshots'
    proc = subprocess.Popen([
        CHROME, '--headless=new', '--no-sandbox', '--disable-gpu', '--disable-dev-shm-usage',
        f'--remote-debugging-port={PORT}', f'--user-data-dir={profile}',
        '--remote-allow-origins=*',
        '--window-size=1440,900', '--hide-scrollbars', 'about:blank',
    ], stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)

    try:
        for _ in range(50):
            try:
                targets = requests.get(f'http://127.0.0.1:{PORT}/json', timeout=1).json()
                page = next((t for t in targets if t['type'] == 'page'), None)
                if page:
                    break
            except Exception:
                pass
            time.sleep(0.2)
        else:
            sys.exit('Chrome debugging port did not come up')

        ws = websocket.create_connection(page['webSocketDebuggerUrl'], timeout=20)
        cdp(ws, 'Page.enable')
        cdp(ws, 'Runtime.enable')

        base = args.base_url.rstrip('/')
        shots = [
            ('home-desktop.png', '/', 1440, 900, False),
            ('treatments.png', '/treatments', 1440, 900, False),
            ('treatment-detail.png', '/treatments/dental-implants', 1440, 900, False),
            ('team.png', '/team', 1440, 900, False),
            ('fees.png', '/fees', 1440, 900, False),
            ('contact.png', '/contact', 1440, 900, False),
            ('book.png', '/book', 1440, 900, False),
            ('home-mobile.png', '/', 390, 844, True),
            ('contact-mobile.png', '/contact', 390, 844, True),
            ('admin-login.png', '/admin/login', 1440, 900, False),
        ]
        for name, path, width, height, mobile in shots:
            prepare_page(ws, width, height, mobile)
            load_and_settle(ws, base + path, width, height)
            capture(ws, os.path.join(args.out, name))

        # Authenticate in the same browser profile for admin screenshots.
        prepare_page(ws, 1440, 900, False)
        load_and_settle(ws, base + '/admin/login', 1440, 900)
        login_js = f"""
        (async () => {{
          const csrf = document.querySelector('input[name="_csrf"]').value;
          const body = new URLSearchParams({{_csrf: csrf, email: {json.dumps(args.email)}, password: {json.dumps(args.password)}}});
          await fetch('/admin/login', {{method: 'POST', body, credentials: 'same-origin'}});
          return location.pathname;
        }})()
        """
        cdp(ws, 'Runtime.evaluate', {'expression': login_js, 'awaitPromise': True})

        for name, path in [
            ('admin-dashboard.png', '/admin'),
            ('admin-leads.png', '/admin/leads'),
            ('admin-appointments.png', '/admin/appointments'),
            ('admin-cms.png', '/admin/treatments'),
            ('admin-content.png', '/admin/content'),
            ('admin-settings.png', '/admin/settings'),
            ('admin-seo.png', '/admin/seo'),
        ]:
            load_and_settle(ws, base + path, 1440, 900)
            capture(ws, os.path.join(args.out, name))

        ws.close()
    finally:
        proc.terminate()
        try:
            proc.wait(timeout=5)
        except subprocess.TimeoutExpired:
            proc.kill()


if __name__ == '__main__':
    main()
