"""Builds demo.json (pages, settings and the rooms) and the manifest's listings block for a hotel template."""
import json
import os
from hotel_content import NICHES, BASE_AMEN, STD_POLICIES
from hotel_images import AMEN_LABELS
from travel_images import LABELS as SCENE_LABELS

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__)))))
HOME_DEFAULT = ['hero', 'about', 'listing_categories', 'listings', 'services', 'stats', 'gallery', 'testimonials', 'logos', 'cta']
SECTION_TYPES = ['hero', 'page_banner', 'about', 'services', 'features', 'stats', 'testimonials', 'gallery', 'team', 'faq', 'cta', 'contact', 'logos', 'rich_text', 'process',
                 'listings', 'listing_categories', 'booking_form', 'opening_hours']
FEATURES = ['contact']
OPTIONAL_FEATURES = ['payments']


def link(text, url):
    return {'text': text, 'url': url}


def caption(k):
    return AMEN_LABELS.get(k) or SCENE_LABELS.get(k, k.title())


def listings_config(spec):
    c = NICHES[spec['niche']]
    return {'path': c['path'], 'singular': c['singular'], 'plural': c['plural'], 'menu_label': c['menu_label'], 'icon': 'bi-door-open',
            'category_label': c['category_label'], 'location_label': 'Wing', 'location_filter': False, 'price_label': 'Rate', 'price_format': 'inr',
            'price_notes': ['per night', 'per night, with breakfast', 'per night, all meals', 'per bed', 'per month'], 'closed_label': 'Fully booked',
            'attributes': c['attributes'], 'enquiry': c['enquiry']}


def legal_pages(name):
    src = json.load(open(os.path.join(ROOT, 'templates/hotel/hotel_template_01/demo.json')))
    out = {}
    for slug in ('privacy-policy', 'booking-policy'):
        t = json.dumps(src['pages'][slug], ensure_ascii=False).replace('The Lakeview Haveli', name).replace('Lakeview Haveli', name).replace('banner-arches.svg', 'banner.svg')
        out[slug] = json.loads(t)
    return out


def rooms(c):
    img = lambda n: f'theme:images/{n}'
    out = []
    for i, r in enumerate(c['rooms']):
        others = [x['slug'] for x in c['rooms'] if x['slug'] != r['slug'] and x['cat'] == r['cat']][:1]
        amen = [c['amenities'][(i + j) % len(c['amenities'])] for j in range(4 - len(others))]
        gallery = [img(f'room-{s}.svg') for s in others] + [img(f'amen-{k}.svg') for k in dict.fromkeys(amen)][:3 - len(others)]
        a = {'guests': r['guests'], 'bed': r['bed'], 'size': r['size'], 'view': r['view'], 'breakfast': r['breakfast'], 'bathroom': r['bath'],
             'amenities': r['extras'] + BASE_AMEN, 'policies': r['policies'] or STD_POLICIES}
        row = {'title': r['title'], 'slug': r['slug'], 'category': r['cat'], 'location': r['wing'], 'price': r['price'] * 100,
               'price_note': r['note'] if r['note'] != 'per night' or not r['breakfast'] else 'per night, with breakfast',
               'image': img(f'room-{r["slug"]}.svg'), 'gallery': gallery, 'attributes': a, 'short_description': r['short'],
               'description': ('<p>Every room is cleaned and checked by our housekeeping team before you arrive. Tell us about any special occasion and we will prepare a small surprise.</p>'
                               if not r['closed'] else '<p>Send us your dates anyway — we keep a waiting list and will write to you if anything opens up.</p>'),
               'featured': bool(r['featured']), 'status': 'closed' if r['closed'] else 'active'}
        if r['badge']:
            row['badge'] = r['badge']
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
    w = c['wedding']
    xp = [{'icon': x['icon'], 'image': img(f'amen-{x["amen"]}.svg'), 'title': x['title'], 'description': x['description'], 'link': link('Ask us', 'page:contact')} for x in c['experiences']]
    sections = {
        'hero': {'eyebrow': hero['eyebrow'], 'heading': hero['heading'], 'subheading': hero['sub'], 'image': img('hero.svg'), 'background_image': img('hero.svg') if d.get('hero_bg') else '',
                 'primary_button': {'text': '', 'url': ''}, 'secondary_button': {'text': '', 'url': ''},
                 'highlights': [{'icon': ic, 'text': t} for ic, t in zip(['bi-geo-alt', 'bi-star-fill', 'bi-patch-check'], hero['highlights'])]},
        'about': {'eyebrow': 'Welcome', 'heading': c['about']['heading'], 'description': ''.join(f'<p>{p}</p>' for p in c['about']['p']), 'image': img('about-1.svg'), 'image_2': img('about-2.svg'),
                  'experience_number': str(2026 - int(c['since'])), 'experience_label': c['about']['exp'], 'points': [{'text': t} for t in c['about']['points']], 'button': link('Our story', 'page:about')},
        'listing_categories': {'eyebrow': 'Choose your stay', 'heading': d.get('types_heading', f'Find the right {c["singular"].lower()} for you'), 'description': '', 'limit': 3, 'show_counts': True},
        'listings': {'eyebrow': 'Stay', 'heading': d.get('rooms_heading', f'{c["plural"]} & rates'), 'description': d.get('rooms_sub', 'Book direct for the best rate.'), 'source': 'featured', 'category': '', 'limit': 6,
                     'button': link(f'All {plural} & rates', 'page:listings')},
        'services': {'eyebrow': 'Experiences', 'heading': d.get('xp_heading', 'More than a place to sleep'), 'description': 'Our team will plan every day of your stay — or leave you entirely in peace.', 'columns': '3', 'items': xp},
        'stats': {'heading': '', 'items': [{'number': n, 'suffix': s, 'label': l, 'icon': ''} for n, s, l in c['stats']]},
        'gallery': {'eyebrow': 'Gallery', 'heading': d.get('gallery_heading', 'A look around'), 'description': '', 'columns': '3',
                    'images': [{'image': img(f'amen-{k}.svg'), 'caption': caption(k)} for k in c['amenities']]},
        'testimonials': {'eyebrow': 'Guest reviews', 'heading': d.get('reviews_heading', 'Kind words from our guests'), 'description': '',
                         'items': [{'quote': q, 'name': n, 'role': r, 'photo': img(f'guest-{i+1}.svg'), 'rating': 5} for i, (q, n, r) in enumerate(c['testimonials'])]},
        'logos': {'heading': 'Awards & recognition', 'items': [{'image': img(f'logo-{i+1}.svg'), 'name': n, 'url': ''} for i, n in enumerate(c['awards'])]},
        'cta': {'heading': c['cta'][0], 'description': c['cta'][1], 'background_image': img('cta.svg'), 'button': link(f'See {plural} & rates', 'page:listings'),
                'secondary_button': link('Call reservations', 'tel:' + phone.replace(' ', ''))},
        'features': {'eyebrow': 'Why stay with us', 'heading': d.get('features_heading', 'Little things that make a stay'), 'description': '', 'image': '',
                     'items': [{'icon': x['icon'], 'title': x['title'], 'description': x['description']} for x in c['experiences'][:4]]},
        'team': {'eyebrow': 'Your hosts', 'heading': 'The people who will look after you', 'description': '',
                 'members': [dict(t, photo=img(f'host-{i+1}.svg'), linkedin='') for i, t in enumerate(c['team'])]},
        'faq': {'eyebrow': 'FAQ', 'heading': 'Before you arrive', 'description': '', 'items': [{'question': q, 'answer': a} for q, a in c['faq']]},
        'wedding_about': {'eyebrow': 'Celebrations', 'heading': w[1], 'description': w[2], 'image': img('amen-' + next((k for k in ('lawn', 'dining', 'lobby') if k in c['amenities']), c['amenities'][0]) + '.svg'), 'image_2': '',
                          'experience_number': w[3], 'experience_label': w[4], 'points': [{'text': t} for t in ('Events team for every celebration', 'Catering from our kitchen', 'Special rates for guest rooms')], 'button': {'text': '', 'url': ''}},
        'booking_form': {'eyebrow': 'Plan with us', 'heading': f'Plan your {w[0].lower()}', 'description': 'Tell us about your celebration and our team will send venue options and packages.',
                         'form_type': 'enquiry', 'form_heading': 'Event enquiry', 'select1_label': 'Event type', 'select1_options': '\n'.join(w[5]), 'select2_label': 'Guests', 'select2_options': w[6],
                         'date_label': 'Event date', 'message_label': 'Tell us about your plans', 'email_required': True, 'button_text': 'Send enquiry',
                         'success_message': 'Thank you! Our events team will send you venue options and packages within a day.', 'image': '',
                         'points': [{'icon': 'bi-telephone', 'title': 'Call our events team', 'text': phone}, {'icon': 'bi-envelope', 'title': 'Email', 'text': c['email']}, {'icon': 'bi-clock', 'title': 'Reply within a day', 'text': 'Usually much sooner'}]},
        'opening_hours': {'eyebrow': 'Reservations', 'heading': 'Talk to our team', 'description': c['hours'], 'rows': [{'label': 'Check-in', 'hours': 'From 2 pm'}, {'label': 'Check-out', 'hours': 'By 11 am'}, {'label': 'Reservations', 'hours': c['hours'].split(': ')[-1]}],
                          'highlight_label': 'Call reservations', 'highlight_value': phone, 'note': 'Early check-in and late check-out are subject to availability.'},
    }

    def banner(heading, sub):
        return {'type': 'page_banner', 'data': {'heading': heading, 'subheading': sub, 'background_image': img('banner.svg')}}

    def sec(t):
        return {'type': 'about' if t == 'wedding_about' else t, 'data': json.loads(json.dumps(sections[t]))}

    pages = {
        '': {'seo_title': '', 'sections': [sec(t) for t in d.get('home', HOME_DEFAULT)]},
        'about': {'sections': [banner('About us', c['about_short']), sec('about'), sec('features'), sec('team'), sec('logos')]},
        'experiences': {'sections': [banner('Experiences', 'Ways to spend your days with us.'), sec('services'), sec('gallery'), sec('cta')]},
        'weddings': {'sections': [banner(w[0], w[1]), sec('wedding_about'), sec('booking_form')]},
        'contact': {'sections': [banner('Contact', 'We are here to help you plan your stay.'),
                                 {'type': 'contact', 'data': {'eyebrow': 'Get in touch', 'heading': 'Questions before you book?', 'description': 'Send us a message and our reservations team will reply within a few hours.',
                                                              'form_heading': 'Send a message', 'show_form': True, 'show_details': True, 'map_url': ''}}, sec('opening_hours'), sec('faq')]},
    }
    pages['about']['sections'][1]['data']['button'] = {'text': '', 'url': ''}
    pages.update(legal_pages(name))
    settings = {'site': {'name': name, 'tagline': c['tagline'], 'phone': phone, 'email': c['email'], 'address': c['address'], 'hours': c['hours'],
                         'footer_about': c['about_short'], 'footer_text': 'All rights reserved. ' + c['licence'], 'header_button': link(d.get('header_button', 'Book now'), 'page:listings'),
                         'social': {'instagram': 'https://www.instagram.com/', 'facebook': 'https://www.facebook.com/', 'youtube': 'https://www.youtube.com/'}},
                'seo': {'description': f'{name}, {c["city"]}: {c["about_short"]}', 'keywords': f'{c["tagline"].lower()}, hotel in {c["city"]}, book {plural} {c["city"]}'}}
    return {'settings': settings, 'listings': rooms(c), 'pages': pages}


def page_types(demo):
    t = lambda slug: [s['type'] for s in demo['pages'][slug]['sections']]
    return {'home': t(''), 'about': t('about'), 'experiences': t('experiences'), 'weddings': t('weddings'), 'contact': t('contact'),
            'legal': ['page_banner', 'rich_text'], 'generic': ['page_banner', 'rich_text', 'cta']}


def default_pages(spec):
    c = NICHES[spec['niche']]
    return [
        {'title': 'Home', 'slug': '', 'type': 'home', 'is_home': True},
        {'title': 'About', 'slug': 'about', 'type': 'about'},
        {'title': 'Experiences', 'slug': 'experiences', 'type': 'experiences'},
        {'title': c['wedding'][0], 'slug': 'weddings', 'type': 'weddings'},
        {'title': 'Contact', 'slug': 'contact', 'type': 'contact'},
        {'title': 'Privacy Policy', 'slug': 'privacy-policy', 'type': 'legal', 'in_menu': False, 'in_footer': True},
        {'title': 'Booking & Cancellation Policy', 'slug': 'booking-policy', 'type': 'legal', 'in_menu': False, 'in_footer': True},
    ]
