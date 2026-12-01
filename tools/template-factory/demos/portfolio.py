"""Builds demo.json (pages, settings and the projects) and the manifest's listings block for a portfolio template."""
import json
import os
from portfolio_content import NICHES

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__)))))
HOME_DEFAULT = ['hero', 'listings', 'listing_categories', 'about', 'services', 'stats', 'testimonials', 'logos', 'cta']
SECTION_TYPES = ['hero', 'page_banner', 'about', 'services', 'features', 'stats', 'testimonials', 'gallery', 'team', 'faq', 'cta', 'contact', 'logos', 'rich_text', 'process',
                 'listings', 'listing_categories']
FEATURES = ['contact']
OPTIONAL_FEATURES = ['payments']
HERO_SEARCH = False  # portfolios lead with their work, not a search form


def link(text, url):
    return {'text': text, 'url': url}


def attributes(c):
    key, label, options = c['sel']
    return [
        {'key': 'year', 'label': c['year_label'], 'type': 'text', 'card': True, 'icon': 'bi-calendar3'},
        {'key': key, 'label': label, 'type': 'select', 'options': options, 'filter': True, 'card': True, 'icon': 'bi-tag'},
        {'key': 'duration', 'label': c['dur_label'], 'type': 'text', 'icon': 'bi-hourglass-split'},
        {'key': 'team', 'label': c['team_label'], 'type': 'text', 'icon': 'bi-people'},
        {'key': 'services', 'label': c['services_label'], 'type': 'list', 'icon': 'bi-check2'},
        {'key': 'results', 'label': c['results_label'], 'type': 'list', 'icon': 'bi-stars'},
    ]


def listings_config(spec):
    c = NICHES[spec['niche']]
    return {'path': c['path'], 'singular': c['singular'], 'plural': c['plural'], 'menu_label': c['menu_label'], 'icon': 'bi-grid-1x2',
            'category_label': c['category_label'], 'location_label': c['location_label'], 'location_filter': False, 'price_label': 'Budget', 'price_format': 'none',
            'closed_label': c['closed_label'], 'attributes': attributes(c), 'enquiry': c['enquiry']}


def legal_pages(name):
    src = json.load(open(os.path.join(ROOT, 'templates/portfolio/portfolio_template_01/demo.json')))
    t = json.dumps(src['pages']['privacy-policy'], ensure_ascii=False).replace('Studio Kiln', name)
    page = json.loads(t)
    page['sections'][0]['data']['background_image'] = 'theme:images/banner.svg'
    return {'privacy-policy': page}


def projects(c):
    img = lambda n: f'theme:images/{n}'
    key = c['sel'][0]
    out = []
    for p in c['projects']:
        a = {'year': p['year'], key: p['sel'], 'duration': p['dur'], 'team': p['team'], 'services': p['services'], 'results': p['results']}
        heading = 'The approach' if c['sel'][0] not in ('glaze',) else 'In the making'
        row = {'title': p['title'], 'slug': p['slug'], 'category': p['cat'], 'location': p['client'], 'price': None,
               'image': img(f'work-{p["slug"]}.svg'), 'gallery': [img(f'work-{p["slug"]}-2.svg'), img(f'work-{p["slug"]}-3.svg')],
               'attributes': a, 'short_description': p['short'], 'description': f'<p>{p["desc"][0]}</p><h3>{heading}</h3><p>{p["desc"][1]}</p>',
               'featured': bool(p['featured']), 'status': 'closed' if p['closed'] else 'active'}
        if p['badge']:
            row['badge'] = p['badge']
        out.append(row)
    cats = [{'name': k['name'], 'slug': k['slug'], 'description': k['description'], 'image': img(f'cat-{k["slug"]}.svg')} for k in c['categories']]
    return {'categories': cats, 'items': out}


def build(spec):
    c = NICHES[spec['niche']]
    d = spec.get('demo', {})
    img = lambda n: f'theme:images/{n}'
    name, hero = c['name'], c['hero']
    plural = c['plural'].lower()
    phone = c['phone']
    sections = {
        'hero': {'eyebrow': hero['eyebrow'], 'heading': hero['heading'], 'subheading': hero['sub'], 'image': img('hero.svg'), 'background_image': img('hero.svg') if d.get('hero_bg') else '',
                 'primary_button': link(hero['primary'], 'page:listings'), 'secondary_button': link(hero['secondary'], 'page:contact'),
                 'highlights': [{'icon': ic, 'text': t} for ic, t in zip(['bi-asterisk', 'bi-asterisk', 'bi-asterisk'], hero['highlights'])]},
        'listings': {'eyebrow': d.get('work_eyebrow', 'Selected work'), 'heading': d.get('work_heading', f'Recent {plural}'), 'description': '', 'source': 'featured', 'category': '', 'limit': 6,
                     'button': link(f'All {plural}', 'page:listings')},
        'listing_categories': {'eyebrow': 'Browse', 'heading': d.get('types_heading', f'{plural.capitalize()} by {c["category_label"].lower()}'), 'description': '', 'limit': 4, 'show_counts': True},
        'about': {'eyebrow': d.get('about_eyebrow', 'About'), 'heading': c['about']['heading'], 'description': ''.join(f'<p>{p}</p>' for p in c['about']['p']), 'image': img('about-1.svg'), 'image_2': img('about-2.svg'),
                  'experience_number': str(2026 - int(c['since'])), 'experience_label': c['about']['exp'], 'points': [{'text': t} for t in c['about']['points']], 'button': link('More about us', 'page:about')},
        'services': {'eyebrow': 'Services', 'heading': d.get('services_heading', 'What we do'), 'description': '', 'columns': d.get('services_cols', '3'),
                     'items': [dict(s, image='', link={'text': '', 'url': ''}) for s in c['services']]},
        'stats': {'heading': '', 'items': [{'number': n, 'suffix': s, 'label': l, 'icon': ''} for n, s, l in c['stats']]},
        'testimonials': {'eyebrow': 'Kind words', 'heading': d.get('reviews_heading', 'What our clients say'), 'description': '',
                         'items': [{'quote': q, 'name': n, 'role': r, 'photo': img(f'client-{i+1}.svg'), 'rating': 5} for i, (q, n, r) in enumerate(c['testimonials'])]},
        'logos': {'heading': d.get('logos_heading', 'Some of the people we have worked with'), 'items': [{'image': img(f'logo-{i+1}.svg'), 'name': n, 'url': ''} for i, n in enumerate(c['clients'])]},
        'cta': {'heading': c['cta'][0], 'description': c['cta'][1], 'background_image': img('cta.svg'), 'button': link(d.get('cta_button', 'Get in touch'), 'page:contact'),
                'secondary_button': link(f'See {plural}', 'page:listings')},
        'team': {'eyebrow': 'The team', 'heading': d.get('team_heading', 'The people behind the work'), 'description': '',
                 'members': [dict(t, photo=img(f'team-{i+1}.svg'), linkedin='') for i, t in enumerate(c['team'])]},
        'process': {'eyebrow': 'How we work', 'heading': d.get('process_heading', 'From first hello to finished work'), 'description': '',
                    'steps': [{'icon': ic, 'title': t, 'description': ds} for ic, (t, ds) in zip(['bi-chat-dots', 'bi-pencil', 'bi-tools', 'bi-check2-circle'], c['process'])]},
        'faq': {'eyebrow': 'FAQ', 'heading': 'Good questions', 'description': '', 'items': [{'question': q, 'answer': a} for q, a in c['faq']]},
    }

    def banner(heading, sub):
        return {'type': 'page_banner', 'data': {'heading': heading, 'subheading': sub, 'background_image': img('banner.svg')}}

    def sec(t):
        return {'type': t, 'data': json.loads(json.dumps(sections[t]))}

    pages = {
        '': {'seo_title': '', 'sections': [sec(t) for t in d.get('home', HOME_DEFAULT)]},
        'about': {'sections': [banner('About', c['about_short']), sec('about'), sec('stats'), sec('team'), sec('process')]},
        'services': {'sections': [banner('Services', 'What we can do for you.'), sec('services'), sec('listing_categories'), sec('faq'), sec('cta')]},
        'contact': {'sections': [banner('Contact', c['cta'][1]),
                                 {'type': 'contact', 'data': {'eyebrow': 'Get in touch', 'heading': d.get('contact_heading', 'Tell us about your project'), 'description': 'Send a few lines and we will reply within two working days.',
                                                              'form_heading': 'Send a message', 'show_form': True, 'show_details': True, 'map_url': ''}}]},
    }
    pages['about']['sections'][1]['data']['button'] = {'text': '', 'url': ''}
    pages.update(legal_pages(name))
    settings = {'site': {'name': name, 'tagline': c['tagline'], 'phone': phone, 'email': c['email'], 'address': c['address'], 'hours': c['hours'],
                         'footer_about': c['about_short'], 'footer_text': 'All rights reserved.', 'header_button': link(d.get('header_button', 'Let’s talk'), 'page:contact'),
                         'social': {'instagram': 'https://www.instagram.com/', 'linkedin': 'https://www.linkedin.com/'}},
                'seo': {'description': f'{name}, {c["city"]}: {c["about_short"]}', 'keywords': f'{c["tagline"].lower()}, portfolio, {c["city"]}'}}
    return {'settings': settings, 'listings': projects(c), 'pages': pages}


def page_types(demo):
    t = lambda slug: [s['type'] for s in demo['pages'][slug]['sections']]
    return {'home': t(''), 'about': t('about'), 'services': t('services'), 'contact': t('contact'),
            'legal': ['page_banner', 'rich_text'], 'generic': ['page_banner', 'rich_text', 'cta']}


def default_pages(spec):
    return [
        {'title': 'Home', 'slug': '', 'type': 'home', 'is_home': True},
        {'title': 'About', 'slug': 'about', 'type': 'about'},
        {'title': 'Services', 'slug': 'services', 'type': 'services'},
        {'title': 'Contact', 'slug': 'contact', 'type': 'contact'},
        {'title': 'Privacy Policy', 'slug': 'privacy-policy', 'type': 'legal', 'in_menu': False, 'in_footer': True},
    ]
