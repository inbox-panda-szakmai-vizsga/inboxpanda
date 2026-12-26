// Dummy data for the collections created by schema.js.
//
// Usage: mongosh "mongodb://localhost:27017" mongo/schema.js mongo/seed.js
//
// The generator uses a seeded PRNG, so the data set has the same shape on
// every run. Timestamps are relative to the moment of seeding, so the
// "last 30 days" and "10 minute wait" queries in aggregates.js always have
// something to show. Every operator's password is "password".

db = db.getSiblingDB('inboxpanda_tenant');

const crypto = require('crypto');

// ---------------------------------------------------------------- helpers ---

let seed = 20261208;
const random = () => {
    seed |= 0;
    seed = (seed + 0x6d2b79f5) | 0;
    let t = Math.imul(seed ^ (seed >>> 15), 1 | seed);
    t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t;
    return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
};
const int = (min, max) => min + Math.floor(random() * (max - min + 1));
const pick = (items) => items[Math.floor(random() * items.length)];
const chance = (probability) => random() < probability;
const weighted = (entries) => {
    const total = Object.values(entries).reduce((sum, weight) => sum + weight, 0);
    let roll = random() * total;
    for (const [value, weight] of Object.entries(entries)) {
        if ((roll -= weight) < 0) return value;
    }
};
const sha256 = (value) => crypto.createHash('sha256').update(value).digest('hex');
const slugify = (value) => value.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().replace(/[^a-z0-9]+/g, '.');

const MINUTE = 60 * 1000;
const HOUR = 60 * MINUTE;
const DAY = 24 * HOUR;
const NOW = Date.now();
const at = (ms) => new Date(ms);
const stamps = (ms) => ({ created_at: at(ms), updated_at: at(ms) });

const PASSWORD_HASH = '$2y$12$Hr7wOhoOraFMfEC68iI6V.2EuS7N53rBhEz8TIhLpZ2k0A5XPYK7u';

// ------------------------------------------------------------- vocabulary ---

const LAST_NAMES = ['Nagy', 'Kovács', 'Tóth', 'Szabó', 'Horváth', 'Varga', 'Kiss', 'Molnár', 'Németh', 'Farkas', 'Balogh', 'Papp', 'Takács', 'Juhász', 'Lakatos', 'Mészáros', 'Oláh', 'Simon', 'Rácz', 'Fekete'];
const FIRST_NAMES = ['Anna', 'Bence', 'Csilla', 'Dániel', 'Eszter', 'Gábor', 'Hanna', 'István', 'Judit', 'Kata', 'Levente', 'Márk', 'Nóra', 'Péter', 'Réka', 'Sándor', 'Tamás', 'Viktória', 'Zoltán', 'Zsófia'];
const MAIL_DOMAINS = ['gmail.com', 'freemail.hu', 'citromail.hu', 'outlook.com', 'yahoo.com'];

const WORKSPACES = [
    {
        subdomain: 'bringabolt',
        display_name: 'Bringabolt Kft.',
        brand_color: '#1f8a4c',
        categories: [
            ['rendeles', 'Rendelés', '#2563eb', null, null],
            ['szallitas', 'Szállítás', '#f59e0b', null, null],
            ['szerviz', 'Szerviz', '#16a34a', ['mechanic'], null],
            ['garancia', 'Garancia', '#dc2626', null, ['support', 'senior']],
            ['szamlazas', 'Számlázás', '#7c3aed', ['billing'], null],
        ],
        staff: [['admin', 'support', 'senior'], ['support'], ['support', 'senior'], ['mechanic'], ['support', 'billing']],
    },
    {
        subdomain: 'pekseg',
        display_name: 'Aranycipó Pékség',
        brand_color: '#b45309',
        categories: [
            ['rendeles', 'Rendelés', '#2563eb', null, null],
            ['allergen', 'Allergén információ', '#dc2626', null, null],
            ['rendezveny', 'Rendezvény', '#db2777', ['events'], null],
            ['szamlazas', 'Számlázás', '#7c3aed', ['billing'], null],
        ],
        staff: [['admin', 'support', 'billing', 'events'], ['support'], ['support', 'events']],
    },
    {
        subdomain: 'techwebshop',
        display_name: 'TechWebshop',
        brand_color: '#0f172a',
        categories: [
            ['rendeles', 'Rendelés', '#2563eb', null, null],
            ['szallitas', 'Szállítás', '#f59e0b', null, null],
            ['visszakuldes', 'Visszaküldés', '#ea580c', null, null],
            ['garancia', 'Garancia', '#dc2626', null, ['support', 'senior']],
            ['szamlazas', 'Számlázás', '#7c3aed', ['billing'], null],
            ['b2b', 'Céges vásárlás', '#0891b2', ['sales', 'billing'], null],
        ],
        staff: [['admin', 'support', 'senior'], ['support'], ['support'], ['support', 'senior'], ['billing'], ['sales'], ['support']],
    },
];

const SUBJECTS = {
    rendeles: ['Nem kaptam visszaigazolást a rendelésemről', 'Módosítanám a rendelésemet', 'Rossz terméket rendeltem', 'Mikor lesz újra raktáron?'],
    szallitas: ['Hol tart a csomagom?', 'A futár nem találta a címet', 'Sérült csomag érkezett', 'Lehet személyes átvétel?'],
    szerviz: ['Időpont a kerékpár átvizsgálására', 'Nyikorog a fék', 'Mennyibe kerül egy váltóbeállítás?'],
    garancia: ['Garanciális hiba', 'Két hét után elromlott a termék', 'Garanciajegy elveszett'],
    szamlazas: ['Céges számlát kérnék', 'Kétszer vonták le az összeget', 'Hibás adószám a számlán'],
    allergen: ['Gluténmentes termékek', 'Tartalmaz diót a kakaós csiga?', 'Laktózmentes torta rendelése'],
    rendezveny: ['Pogácsa rendelés céges eseményre', 'Esküvői torta kóstoló', 'Születésnapi rendelés 40 főre'],
    visszakuldes: ['Szeretném visszaküldeni a terméket', 'Mikor kapom vissza a pénzem?', 'Csereigénylés'],
    b2b: ['Mennyiségi kedvezmény 50 laptopra', 'Ajánlatkérés irodai monitorokra', 'Keretszerződés lehetősége'],
    none: ['Kérdés', 'Segítséget kérnék', 'Visszajelzés'],
};

const CUSTOMER_LINES = [
    'Jó napot! Szeretném megkérdezni, hogy mi a helyzet ezzel kapcsolatban.',
    'Már harmadik napja várok, kérem segítsenek.',
    'Köszönöm a gyors választ! Még egy kérdésem lenne.',
    'Mellékeltem a fotót a hibáról.',
    'Rendben, akkor várom a további tájékoztatást.',
    'Sajnos ez nem oldotta meg a problémát.',
    'A rendelésszámom a levél alján található.',
    'Lehetne esetleg telefonon egyeztetni?',
];
const OPERATOR_LINES = [
    'Kedves Ügyfelünk! Köszönjük a megkeresést, utánanézünk és hamarosan jelentkezünk.',
    'Megnéztük a rendelését, a csomag holnap érkezik.',
    'Elnézést kérünk a kellemetlenségért, a cserét elindítottuk.',
    'Kérem, küldje el a rendelésszámát, hogy azonosítani tudjuk.',
    'A visszatérítést elindítottuk, 3-5 munkanapon belül megérkezik.',
    'Továbbítottam a kérdést a kollégámnak, ő fogja felvenni Önnel a kapcsolatot.',
    'Van még bármi, amiben segíthetünk?',
];
const INTERNAL_NOTES = [
    'Visszatérő ügyfél, kezeljük prioritással.',
    'Raktárral egyeztettem, péntekre ígérik.',
    'Futárszolgálatnál reklamációt nyitottam.',
    'Ez már a második hasonló eset ezen a héten.',
    'Számlázás felé továbbítva.',
];
const CLOSE_REASONS = ['Megoldva', 'Megoldva', 'Megoldva', 'Ügyfél nem válaszolt', 'Duplikált jegy', 'Spam'];

const CHAT_OPENERS = ['Szia! Nyitva vagytok ma?', 'Hello, van raktáron a kosaramban lévő termék?', 'Üdv! Tudtok segíteni egy rendeléssel?', 'Mennyi a szállítási idő Debrecenbe?', 'Jó napot, működik a kuponkód?'];
const CHAT_CUSTOMER_LINES = ['Oké, köszi!', 'És hétvégén?', 'Értem, és mennyibe kerül?', 'Szuper, köszönöm!', 'Még ott vagy?'];
const CHAT_OPERATOR_LINES = ['Szia! Igen, 8-tól 18-ig.', 'Igen, raktáron van, ma még feladjuk.', 'Persze, mi a rendelésszám?', '1-2 munkanap.', 'Igen, a kupon a pénztárban érvényesíthető.'];
const EMAIL_PROMPT = 'Kollégáink jelenleg elfoglaltak. Ha megadod az e-mail-címed, ott folytatjuk a beszélgetést.';

const FILES = [
    ['foto.jpg', 'image/jpeg', 180000, 3500000],
    ['kepernyokep.png', 'image/png', 90000, 1200000],
    ['szamla.pdf', 'application/pdf', 40000, 400000],
    ['garanciajegy.pdf', 'application/pdf', 60000, 600000],
];

// -------------------------------------------------------------- generator ---

const counts = { workspaces: 0, users: 0, customers: 0, customer_otps: 0, invitations: 0, ticket_categories: 0, tickets: 0, chats: 0, attachments: 0 };
const insert = (collection, docs) => {
    if (docs.length === 0) return;
    db[collection].insertMany(docs);
    counts[collection] += docs.length;
};

const randomTimes = (from, to, count) => {
    const times = [from];
    for (let i = 1; i < count; i++) times.push(from + random() * (to - from));
    return times.sort((a, b) => a - b);
};

WORKSPACES.forEach((definition, workspaceIndex) => {
    const workspaceCreated = NOW - int(120, 400) * DAY;
    const workspace = {
        _id: new ObjectId(),
        subdomain: definition.subdomain,
        subscription_id: workspaceIndex + 1,
        settings: {
            display_name: definition.display_name,
            brand_color: definition.brand_color,
            locale: 'hu',
            timezone: 'Europe/Budapest',
            widget: { chat_enabled: true, form_enabled: true, greeting: `Szia! Miben segíthet a ${definition.display_name}?` },
        },
        ...stamps(workspaceCreated),
    };
    insert('workspaces', [workspace]);

    // Operators
    const usedNames = new Set();
    const users = definition.staff.map((roles) => {
        let name;
        do name = `${pick(LAST_NAMES)} ${pick(FIRST_NAMES)}`; while (usedNames.has(name));
        usedNames.add(name);
        const created = workspaceCreated + int(0, 60) * DAY;
        return {
            _id: new ObjectId(),
            workspace_id: workspace._id,
            name,
            email: `${slugify(name.split(' ').reverse().join(' '))}@${definition.subdomain}.hu`,
            roles,
            password: PASSWORD_HASH,
            remember_token: null,
            ...stamps(created),
        };
    });
    insert('users', users);
    const admin = users[0];

    insert('invitations', Array.from({ length: int(1, 3) }, () => {
        const created = NOW - int(1, 6) * DAY;
        return {
            _id: new ObjectId(),
            workspace_id: workspace._id,
            inviter_id: admin._id,
            email: `${slugify(pick(FIRST_NAMES))}.${slugify(pick(LAST_NAMES))}${int(1, 99)}@${definition.subdomain}.hu`,
            roles: [pick(['support', 'billing', 'senior'])],
            token_hash: sha256(crypto.randomBytes(32).toString('hex')),
            ...stamps(created),
        };
    }));

    // Ticket categories
    const categories = definition.categories.map(([slug, pretty_name, color_hex, required_roles_any, required_roles_all]) => ({
        _id: new ObjectId(),
        workspace_id: workspace._id,
        slug,
        pretty_name,
        color_hex,
        required_roles_any,
        required_roles_all,
        ...stamps(workspaceCreated),
    }));
    insert('ticket_categories', categories);

    const canHandle = (user, category) => !category
        || ((!category.required_roles_any || category.required_roles_any.some((role) => user.roles.includes(role)))
            && (!category.required_roles_all || category.required_roles_all.every((role) => user.roles.includes(role))));

    // Customers
    const customerEmails = new Set();
    const customers = Array.from({ length: int(35, 60) }, () => {
        let email;
        do email = `${slugify(pick(FIRST_NAMES))}.${slugify(pick(LAST_NAMES))}${chance(0.4) ? int(1, 99) : ''}@${pick(MAIL_DOMAINS)}`; while (customerEmails.has(email));
        customerEmails.add(email);
        return {
            _id: new ObjectId(),
            workspace_id: workspace._id,
            email,
            is_active: chance(0.95),
            ...stamps(NOW - int(1, 90) * DAY),
        };
    });
    insert('customers', customers);

    insert('customer_otps', customers.filter(() => chance(0.08)).map((customer) => {
        const created = NOW - int(0, 9) * MINUTE;
        return {
            _id: new ObjectId(),
            workspace_id: workspace._id,
            customer_id: customer._id,
            code_hash: sha256(String(int(100000, 999999))),
            expires_at: at(created + 10 * MINUTE),
            ...stamps(created),
        };
    }));

    const attachments = [];
    const attach = (uploaderId, uploaderType, time) => {
        const [name, mimetype, minSize, maxSize] = pick(FILES);
        const _id = new ObjectId();
        attachments.push({
            _id,
            workspace_id: workspace._id,
            storage_type: 's3',
            uploader_id: uploaderId,
            uploader_type: uploaderType,
            original_name: name,
            mimetype,
            size: int(minSize, maxSize),
            path: `${definition.subdomain}/attachments/${_id}/${name}`,
            ...stamps(time),
        });
        return _id;
    };

    // Tickets
    const tickets = Array.from({ length: int(120, 200) }, () => {
        const status = weighted({ open: 10, answered: 15, 'customer-reply': 10, progress: 8, 'on-hold': 4, closed: 53 });
        const category = chance(0.9) ? pick(categories) : null;
        const customer = pick(customers);
        const eligible = users.filter((user) => canHandle(user, category));
        const assignee = status === 'open' && chance(0.7) ? null : pick(eligible.length ? eligible : users);
        const created = status === 'open' ? NOW - int(5, 3 * 24 * 60) * MINUTE : NOW - int(1, 60) * DAY - int(0, 1440) * MINUTE;
        const end = Math.min(NOW - MINUTE, created + int(2, 120) * HOUR);

        // Who writes the public messages, in order. The first one always opens the ticket.
        let senders = ['customer'];
        if (status === 'open') {
            if (chance(0.3)) senders.push('customer');
        } else {
            const rounds = int(1, 4);
            for (let i = 0; i < rounds; i++) senders.push('operator', 'customer');
            if (status !== 'customer-reply') senders.pop();
        }

        const times = randomTimes(created, end, senders.length);
        const messages = [];
        senders.forEach((sender, index) => {
            const time = times[index];
            const isCustomer = sender === 'customer';
            const previous = messages.filter((message) => message.message_type === 'public').at(-1);
            messages.push({
                _id: new ObjectId(),
                sender_id: isCustomer ? customer._id : assignee._id,
                sender_type: sender,
                content: isCustomer ? pick(CUSTOMER_LINES) : pick(OPERATOR_LINES),
                message_type: 'public',
                reply_to: previous && chance(0.2) ? previous._id : null,
                attachment_ids: isCustomer && chance(0.15) ? Array.from({ length: int(1, 2) }, () => attach(customer._id, 'customer', time)) : [],
                ...stamps(time),
            });
            if (!isCustomer && chance(0.2)) {
                const noteTime = time + int(1, 30) * MINUTE;
                messages.push({
                    _id: new ObjectId(),
                    sender_id: assignee._id,
                    sender_type: 'operator',
                    content: pick(INTERNAL_NOTES),
                    message_type: 'internal_note',
                    reply_to: null,
                    attachment_ids: [],
                    ...stamps(Math.min(noteTime, NOW)),
                });
            }
        });
        messages.sort((a, b) => a.created_at - b.created_at);

        const lastMessageAt = messages.at(-1).created_at;
        const closedAt = status === 'closed' ? at(Math.min(NOW, lastMessageAt.getTime() + int(1, 48) * HOUR)) : null;
        if (closedAt) {
            messages.push({
                _id: new ObjectId(),
                sender_id: null,
                sender_type: 'system',
                content: `${assignee.name} lezárta a jegyet.`,
                message_type: 'public',
                reply_to: null,
                attachment_ids: [],
                ...stamps(closedAt.getTime()),
            });
        }

        return {
            _id: new ObjectId(),
            workspace_id: workspace._id,
            customer_id: customer._id,
            status,
            last_message_at: lastMessageAt,
            priority: weighted({ 0: 60, 1: 25, 2: 10, 3: 5 }) | 0,
            subject: pick(SUBJECTS[category ? category.slug : 'none']),
            closed_at: closedAt,
            close_reason: closedAt ? pick(CLOSE_REASONS) : null,
            assigned_user_id: assignee ? assignee._id : null,
            category_id: category ? category._id : null,
            messages,
            created_at: at(created),
            updated_at: closedAt ?? lastMessageAt,
        };
    });
    insert('tickets', tickets);

    // Chats
    const chats = Array.from({ length: int(60, 90) }, () => {
        const status = weighted({ pending: 6, active: 6, closed: 88 });
        const operator = pick(users);
        const customer = chance(0.5) ? pick(customers) : null;
        const messages = [];
        const say = (sender, content, time) => messages.push({
            _id: new ObjectId(),
            sender_id: sender === 'customer' ? (customer ? customer._id : null) : sender === 'operator' ? operator._id : null,
            sender_type: sender,
            content,
            reply_to: null,
            attachment_ids: [],
            ...stamps(time),
        });

        let created;
        if (status === 'pending') {
            // Nobody answered yet: some are still within the 10 minute wait,
            // some are past it and either got the e-mail prompt or still need it.
            created = NOW - int(1, 40) * MINUTE;
            say('customer', pick(CHAT_OPENERS), created);
            if (chance(0.4)) say('customer', pick(CHAT_CUSTOMER_LINES), created + int(10, 120) * 1000);
            if (NOW - created > 10 * MINUTE && chance(0.5)) say('system', EMAIL_PROMPT, created + 10 * MINUTE);
        } else {
            created = status === 'active' ? NOW - int(2, 30) * MINUTE : NOW - int(1, 45) * DAY - int(0, 1440) * MINUTE;
            let time = created;
            say('customer', pick(CHAT_OPENERS), time);
            for (let i = int(1, 4); i > 0; i--) {
                time += int(20, 240) * 1000;
                say('operator', pick(CHAT_OPERATOR_LINES), Math.min(time, NOW));
                time += int(20, 240) * 1000;
                if (time < NOW) say('customer', pick(CHAT_CUSTOMER_LINES), time);
            }
        }

        const lastMessageAt = messages.at(-1).created_at;
        return {
            _id: new ObjectId(),
            workspace_id: workspace._id,
            customer_id: customer ? customer._id : null,
            status,
            last_message_at: lastMessageAt,
            messages,
            created_at: at(created),
            updated_at: lastMessageAt,
        };
    });
    insert('chats', chats);
    insert('attachments', attachments);
});

print('Seeded:');
printjson(counts);
