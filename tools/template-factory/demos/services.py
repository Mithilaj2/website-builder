"""Builds demo.json (pages, settings and the service list) and the manifest's listings block for a services template."""
import json
from services_content import NICHES

HOME_DEFAULT = ['hero', 'listings', 'listing_categories', 'features', 'process', 'stats', 'testimonials', 'booking_form', 'cta']
SECTION_TYPES = ['hero', 'page_banner', 'about', 'services', 'features', 'stats', 'testimonials', 'team', 'faq', 'cta', 'contact', 'logos', 'rich_text', 'process',
                 'pricing', 'booking_form', 'listings', 'listing_categories']
FEATURES = ['contact']
OPTIONAL_FEATURES = ['payments']
HERO_SEARCH = False  # service businesses lead with a call to book, not a search form


def link(text, url):
    return {'text': text, 'url': url}


def attributes(c):
    mk, ml, mo = c['mode']
    bk, bl, bo = c['bill']
    return [
        {'key': 'duration', 'label': c['dur_label'], 'type': 'text', 'card': True, 'icon': 'bi-clock'},
        {'key': mk, 'label': ml, 'type': 'select', 'options': mo, 'card': True, 'icon': 'bi-person-check'},
        {'key': bk, 'label': bl, 'type': 'select', 'options': bo, 'filter': True, 'icon': 'bi-arrow-repeat'},
        {'key': 'included', 'label': c['inc_label'], 'type': 'list', 'icon': 'bi-check-circle'},
        {'key': 'notes', 'label': c['notes_label'], 'type': 'list', 'icon': 'bi-info-circle'},
    ]


def listings_config(spec):
    c = NICHES[spec['niche']]
    return {'path': 'services', 'singular': c['singular'], 'plural': c['plural'], 'menu_label': c['plural'], 'icon': 'bi-briefcase',
            'category_label': c['category_label'], 'location_label': c['location_label'], 'location_filter': False, 'price_label': c['price_label'], 'price_format': 'inr',
            'price_notes': c['notes_list'], 'closed_label': c['closed_label'], 'attributes': attributes(c), 'enquiry': c['enquiry']}


def legal_pages(c):
    banner = 'theme:images/banner.svg'
    privacy = (f'<p>{c["name"]} uses the details you share — your name, phone number, email, address and the notes in your booking — only to arrange and deliver the services you ask for, and to contact you about them.</p>'
               f'<p>We never sell your details or share them for marketing. Our staff see only what they need for your booking. To see, correct or delete your details, write to {c["email"]}.</p>')
    terms = ('<p>Prices on this website are starting prices. The final price is confirmed with you before any work begins, and nothing extra is done without your approval.</p>'
             '<p>GST is extra unless a price says it is included. You can reschedule or cancel free of charge up to 24 hours before a booking. '
             'If you are not happy with our work, tell us within 48 hours and we will put it right.</p>')
    page = lambda h, html: {'sections': [{'type': 'page_banner', 'data': {'heading': h, 'subheading': '', 'background_image': banner}},
                                         {'type': 'rich_text', 'data': {'heading': '', 'width': 'narrow', 'content': html}}]}
    return {'privacy-policy': page('Privacy Policy', privacy), 'terms': page('Terms of Service', terms)}


def services(c):
    img = lambda n: f'theme:images/{n}'
    mk, bk = c['mode'][0], c['bill'][0]
    out = []
    for sv in c['services']:
        a = {'duration': sv['dur'], mk: sv['mode'], bk: sv['bill'], 'included': sv['included'], 'notes': sv['notes']}
        row = {'title': sv['title'], 'slug': sv['slug'], 'category': sv['cat'], 'location': sv['ideal'], 'price': sv['price'] * 100, 'price_note': sv['note'],
               'image': img(f'svc-{sv["slug"]}.svg'), 'gallery': [], 'attributes': a, 'short_description': sv['short'],
               'description': f'<p>{sv["desc"][0]}</p><p>{sv["desc"][1]}</p>', 'featured': bool(sv['featured']), 'status': 'closed' if sv['closed'] else 'active'}
        if sv['badge']:
            row['badge'] = sv['badge']
        out.append(row)
    cats = [{'name': k['name'], 'slug': k['slug'], 'description': k['description'], 'image': img(f'cat-{k["slug"]}.svg')} for k in c['categories']]
    return {'categories': cats, 'items': out}


def build(spec):
    c = NICHES[spec['niche']]
    d = spec.get('demo', {})
    img = lambda n: f'theme:images/{n}'
    hero = c['hero']
    plural = c['plural'].lower()
    bk = c['booking']
    sections = {
        'hero': {'eyebrow': hero['eyebrow'], 'heading': hero['heading'], 'subheading': hero['sub'], 'image': img('hero.svg'), 'background_image': img('hero.svg') if d.get('hero_bg') else '',
                 'primary_button': link(hero['primary'], 'page:listings'), 'secondary_button': link(hero['secondary'], 'page:contact'),
                 'highlights': [{'icon': ic, 'text': t} for ic, t in zip(['bi-check-circle', 'bi-check-circle', 'bi-check-circle'], hero['highlights'])]},
        'listings': {'eyebrow': d.get('list_eyebrow', 'Popular'), 'heading': d.get('list_heading', f'Our most booked {plural}'), 'description': '', 'source': 'featured', 'category': '', 'limit': 6,
                     'button': link(f'All {plural}', 'page:listings')},
        'listing_categories': {'eyebrow': 'Browse', 'heading': d.get('types_heading', f'{c["plural"]} by {c["category_label"].lower()}'), 'description': '', 'limit': 3, 'show_counts': True},
        'features': {'eyebrow': d.get('features_eyebrow', f'Why {c["name"].split()[0]}'), 'heading': d.get('features_heading', 'Why customers choose us'), 'description': '', 'image': img('about-2.svg'),
                     'items': [dict(f) for f in c['features']]},
        'process': {'eyebrow': 'How it works', 'heading': d.get('process_heading', 'Simple from start to finish'), 'description': '',
                    'steps': [{'icon': ic, 'title': t, 'description': ds} for ic, (t, ds) in zip(['bi-calendar-check', 'bi-telephone', 'bi-tools', 'bi-emoji-smile'], c['process'])]},
        'stats': {'heading': '', 'items': [{'number': n, 'suffix': s, 'label': l, 'icon': ''} for n, s, l in c['stats']]},
        'testimonials': {'eyebrow': 'Reviews', 'heading': d.get('reviews_heading', 'What our customers say'), 'description': '',
                         'items': [{'quote': q, 'name': n, 'role': r, 'photo': img(f'client-{i+1}.svg'), 'rating': 5} for i, (q, n, r) in enumerate(c['testimonials'])]},
        'booking_form': {'eyebrow': bk[0], 'heading': bk[1], 'description': bk[2], 'form_type': 'booking', 'form_heading': d.get('form_heading', 'Your details'),
                         'select1_label': bk[4], 'select1_options': '\n'.join(bk[5]), 'select2_label': bk[6], 'select2_options': '\n'.join(bk[7]), 'date_label': bk[8],
                         'message_label': 'Anything we should know? (optional)', 'email_required': False, 'button_text': bk[3],
                         'success_message': 'Thank you! We have your request and will call you shortly to confirm.', 'image': '',
                         'points': [{'icon': f['icon'], 'title': f['title'], 'text': f['description']} for f in c['features'][:3]]},
        'cta': {'heading': c['cta'][0], 'description': c['cta'][1], 'background_image': img('cta.svg'), 'button': link(d.get('cta_button', hero['secondary']), 'page:contact'),
                'secondary_button': link(f'Call {c["phone"]}', 'tel:' + c['phone'].replace(' ', ''))},
        'about': {'eyebrow': 'About us', 'heading': c['about']['heading'], 'description': ''.join(f'<p>{p}</p>' for p in c['about']['p']), 'image': img('about-1.svg'), 'image_2': img('about-2.svg'),
                  'experience_number': str(2026 - int(c['since'])), 'experience_label': c['about']['exp'], 'points': [{'text': t} for t in c['about']['points']], 'button': {'text': '', 'url': ''}},
        'team': {'eyebrow': 'Our team', 'heading': d.get('team_heading', 'The people you will meet'), 'description': '',
                 'members': [dict(t, photo=img(f'team-{i+1}.svg'), linkedin='') for i, t in enumerate(c['team'])]},
        'logos': {'heading': d.get('logos_heading', 'Trusted by'), 'items': [{'image': img(f'logo-{i+1}.svg'), 'name': n, 'url': ''} for i, n in enumerate(c['clients'])]},
        'pricing': {'eyebrow': 'Pricing', 'heading': c['plans_heading'], 'description': c['plans_desc'],
                    'plans': [dict(p, button=link(d.get('plan_button', 'Get started'), 'page:contact')) for p in c['plans']]},
        'faq': {'eyebrow': 'FAQ', 'heading': 'Questions we get asked', 'description': '', 'items': [{'question': q, 'answer': a} for q, a in c['faq']]},
    }

    def banner(heading, sub):
        return {'type': 'page_banner', 'data': {'heading': heading, 'subheading': sub, 'background_image': img('banner.svg')}}

    def sec(t):
        return {'type': t, 'data': json.loads(json.dumps(sections[t]))}

    pages = {
        '': {'seo_title': '', 'sections': [sec(t) for t in d.get('home', HOME_DEFAULT)]},
        'about': {'sections': [banner('About us', c['about_short']), sec('about'), sec('stats'), sec('team'), sec('logos')]},
        'pricing': {'sections': [banner('Pricing', c['plans_desc']), sec('pricing'), sec('faq'), sec('cta')]},
        'contact': {'sections': [banner('Contact', c['cta'][1]),
                                 {'type': 'contact', 'data': {'eyebrow': 'Get in touch', 'heading': d.get('contact_heading', 'Talk to us'), 'description': f'Call, WhatsApp or write to us. {c["hours"]}.',
                                                              'form_heading': 'Send a message', 'show_form': True, 'show_details': True, 'map_url': ''}},
                                 sec('booking_form')]},
    }
    pages.update(legal_pages(c))
    settings = {'site': {'name': c['name'], 'tagline': c['tagline'], 'phone': c['phone'], 'email': c['email'], 'address': c['address'], 'hours': c['hours'],
                         'footer_about': c['about_short'], 'footer_text': 'All rights reserved.', 'header_button': link(d.get('header_button', 'Book now'), 'page:contact'),
                         'social': {'instagram': 'https://www.instagram.com/', 'facebook': 'https://www.facebook.com/'}},
                'seo': {'description': f'{c["name"]}, {c["city"]}: {c["about_short"]}', 'keywords': f'{c["tagline"].lower()}, {c["city"]}'}}
    return {'settings': settings, 'listings': services(c), 'pages': pages}


def page_types(demo):
    t = lambda slug: [s['type'] for s in demo['pages'][slug]['sections']]
    return {'home': t(''), 'about': t('about'), 'pricing': t('pricing'), 'contact': t('contact'),
            'legal': ['page_banner', 'rich_text'], 'generic': ['page_banner', 'rich_text', 'cta']}


def default_pages(spec):
    return [
        {'title': 'Home', 'slug': '', 'type': 'home', 'is_home': True},
        {'title': 'About', 'slug': 'about', 'type': 'about'},
        {'title': 'Pricing', 'slug': 'pricing', 'type': 'pricing'},
        {'title': 'Contact', 'slug': 'contact', 'type': 'contact'},
        {'title': 'Privacy Policy', 'slug': 'privacy-policy', 'type': 'legal', 'in_menu': False, 'in_footer': True},
        {'title': 'Terms of Service', 'slug': 'terms', 'type': 'legal', 'in_menu': False, 'in_footer': True},
    ]
