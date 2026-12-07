"""Takes the client's edits from the SEO review page into seo/seo.json.

    python3 seo/import_review.py fig-leaf-seo-review-Name.csv [--dry-run]

The CSV is the one the review page's "Download my edits (CSV)" button saves (or the same
columns copied out of the review sheet): Page, URL, Status, Title, Description, Focus keyword.
Rows are matched to pages by URL. Only the title, description and focus keyword are copied,
and only where they differ. It prints every change, then:
    python3 seo/apply.py && python3 wordpress/build/convert.py
"""
import csv, json, os, sys
from urllib.parse import urlparse

REPO = os.path.abspath(os.path.join(os.path.dirname(__file__), '..'))
SEO = os.path.join(REPO, 'seo', 'seo.json')
FIELDS = (('Title', 'title'), ('Description', 'description'), ('Focus keyword', 'focus_keyword'))


def main(argv):
    if not argv or argv[0].startswith('-'):
        sys.exit(__doc__)
    dry = '--dry-run' in argv
    data = json.load(open(SEO, encoding='utf-8'))
    by_path = {p['path']: p for p in data['pages']}
    changes = 0
    with open(argv[0], encoding='utf-8-sig', newline='') as f:
        for row in csv.DictReader(f):
            path = urlparse((row.get('URL') or '').strip()).path or '/'
            p = by_path.get(path if path.endswith('/') else path + '/')
            if not p:
                print('skipped, no page at', row.get('URL'))
                continue
            for col, key in FIELDS:
                new = ' '.join((row.get(col) or '').split())
                if new and new != p[key]:
                    print('%s %s:\n  was: %s\n  now: %s' % (p['path'], key, p[key], new))
                    p[key] = new
                    changes += 1
    print('%d change(s)%s' % (changes, ' (dry run, nothing saved)' if dry else ''))
    if changes and not dry:
        with open(SEO, 'w', encoding='utf-8') as f:
            json.dump(data, f, indent=1, ensure_ascii=False)
            f.write('\n')


if __name__ == '__main__':
    main(sys.argv[1:])
