// MongoDB port of docs/database/tenant.sql (tenant plane).
//
// Usage: mongosh "mongodb://localhost:27017" mongo/schema.js
//
// Modelling decisions compared to the relational schema:
// - ticket_messages and chat_messages are embedded into their parent
//   documents (tickets.messages, chats.messages). They are always read together
//   with the ticket/chat, the ON DELETE CASCADE comes for free, and a thread
//   stays far below the 16 MB document limit.
// - The attachment_chat_message and attachment_ticket_message pivot tables
//   become an `attachment_ids` array on each embedded message. Attachment
//   metadata stays in its own collection because it is uploaded before the
//   message exists and is queried on its own (storage usage, cleanup).
// - customer_otps gets a TTL index on expires_at, so MongoDB removes expired
//   codes by itself.
// - Every id is an ObjectId; foreign keys keep the `*_id` names of the SQL schema.

db = db.getSiblingDB('inboxpanda_tenant');
db.dropDatabase();

const timestamps = {
    created_at: { bsonType: ['date', 'null'] },
    updated_at: { bsonType: ['date', 'null'] },
};

const nullableObjectId = { bsonType: ['objectId', 'null'] };
const stringArray = { bsonType: 'array', items: { bsonType: 'string', maxLength: 50 } };
const senderType = { enum: ['system', 'operator', 'customer'] };

const createCollection = (name, required, properties) => db.createCollection(name, {
    validator: {
        $jsonSchema: {
            bsonType: 'object',
            required,
            properties: { _id: { bsonType: 'objectId' }, ...properties, ...timestamps },
        },
    },
    validationLevel: 'strict',
    validationAction: 'error',
});

createCollection('workspaces', ['subdomain', 'subscription_id', 'settings'], {
    subdomain: { bsonType: 'string', maxLength: 50 },
    subscription_id: { bsonType: ['int', 'long'] },
    settings: { bsonType: 'object' },
});

createCollection('users', ['workspace_id', 'name', 'email', 'roles', 'password'], {
    workspace_id: { bsonType: 'objectId' },
    name: { bsonType: 'string', maxLength: 255 },
    email: { bsonType: 'string', maxLength: 255 },
    roles: stringArray,
    password: { bsonType: 'string', maxLength: 255 },
    remember_token: { bsonType: ['string', 'null'], maxLength: 100 },
});

createCollection('customers', ['workspace_id', 'email', 'is_active'], {
    workspace_id: { bsonType: 'objectId' },
    email: { bsonType: 'string', maxLength: 255 },
    is_active: { bsonType: 'bool' },
});

createCollection('customer_otps', ['workspace_id', 'customer_id', 'code_hash', 'expires_at'], {
    workspace_id: { bsonType: 'objectId' },
    customer_id: { bsonType: 'objectId' },
    code_hash: { bsonType: 'string', minLength: 64, maxLength: 64 },
    expires_at: { bsonType: 'date' },
});

createCollection('invitations', ['workspace_id', 'inviter_id', 'email', 'roles', 'token_hash'], {
    workspace_id: { bsonType: 'objectId' },
    inviter_id: { bsonType: 'objectId' },
    email: { bsonType: 'string', maxLength: 255 },
    roles: stringArray,
    token_hash: { bsonType: 'string', minLength: 64, maxLength: 64 },
});

createCollection('ticket_categories', ['workspace_id', 'slug', 'pretty_name', 'color_hex'], {
    workspace_id: { bsonType: 'objectId' },
    slug: { bsonType: 'string', maxLength: 50 },
    pretty_name: { bsonType: 'string', maxLength: 255 },
    color_hex: { bsonType: 'string', pattern: '^#[0-9a-fA-F]{6}$' },
    required_roles_any: { bsonType: ['array', 'null'], items: { bsonType: 'string', maxLength: 50 } },
    required_roles_all: { bsonType: ['array', 'null'], items: { bsonType: 'string', maxLength: 50 } },
});

createCollection('tickets', ['workspace_id', 'customer_id', 'status', 'last_message_at', 'priority', 'subject', 'messages'], {
    workspace_id: { bsonType: 'objectId' },
    customer_id: { bsonType: 'objectId' },
    status: { enum: ['open', 'answered', 'customer-reply', 'progress', 'on-hold', 'closed'] },
    last_message_at: { bsonType: 'date' },
    priority: { bsonType: 'int', minimum: -32768, maximum: 32767 },
    subject: { bsonType: 'string', maxLength: 255 },
    closed_at: { bsonType: ['date', 'null'] },
    close_reason: { bsonType: ['string', 'null'], maxLength: 255 },
    assigned_user_id: nullableObjectId,
    category_id: nullableObjectId,
    messages: {
        bsonType: 'array',
        items: {
            bsonType: 'object',
            required: ['_id', 'sender_type', 'content', 'message_type', 'attachment_ids'],
            properties: {
                _id: { bsonType: 'objectId' },
                sender_id: nullableObjectId,
                sender_type: senderType,
                content: { bsonType: 'string' },
                message_type: { enum: ['public', 'internal_note'] },
                reply_to: nullableObjectId,
                attachment_ids: { bsonType: 'array', items: { bsonType: 'objectId' } },
                ...timestamps,
            },
        },
    },
});

createCollection('chats', ['workspace_id', 'status', 'last_message_at', 'messages'], {
    workspace_id: { bsonType: 'objectId' },
    customer_id: nullableObjectId,
    status: { enum: ['pending', 'active', 'closed'] },
    last_message_at: { bsonType: 'date' },
    messages: {
        bsonType: 'array',
        items: {
            bsonType: 'object',
            required: ['_id', 'sender_type', 'content', 'attachment_ids'],
            properties: {
                _id: { bsonType: 'objectId' },
                sender_id: nullableObjectId,
                sender_type: senderType,
                content: { bsonType: 'string' },
                reply_to: nullableObjectId,
                attachment_ids: { bsonType: 'array', items: { bsonType: 'objectId' } },
                ...timestamps,
            },
        },
    },
});

createCollection('attachments', ['workspace_id', 'storage_type', 'original_name', 'mimetype', 'size', 'path'], {
    workspace_id: { bsonType: 'objectId' },
    storage_type: { bsonType: 'string', maxLength: 50 },
    uploader_id: nullableObjectId,
    uploader_type: { bsonType: ['string', 'null'], maxLength: 50 },
    original_name: { bsonType: 'string', maxLength: 255 },
    mimetype: { bsonType: 'string', maxLength: 255 },
    size: { bsonType: ['int', 'long'] },
    path: { bsonType: 'string', maxLength: 255 },
});

// Unique constraints of the SQL schema.
db.workspaces.createIndex({ subdomain: 1 }, { unique: true });
db.workspaces.createIndex({ subscription_id: 1 }, { unique: true });
db.users.createIndex({ workspace_id: 1, email: 1 }, { unique: true });
db.customers.createIndex({ workspace_id: 1, email: 1 }, { unique: true });
db.invitations.createIndex({ token_hash: 1 }, { unique: true });
db.ticket_categories.createIndex({ workspace_id: 1, slug: 1 }, { unique: true });

// Foreign key indexes of the SQL schema (the compound unique indexes above
// already cover the workspace_id prefix of users and customers).
db.customer_otps.createIndex({ workspace_id: 1 });
db.customer_otps.createIndex({ customer_id: 1 });
db.customer_otps.createIndex({ expires_at: 1 }, { expireAfterSeconds: 0 });
db.invitations.createIndex({ workspace_id: 1 });
db.invitations.createIndex({ inviter_id: 1 });
db.tickets.createIndex({ customer_id: 1 });
db.tickets.createIndex({ assigned_user_id: 1 });
db.tickets.createIndex({ category_id: 1 });
db.chats.createIndex({ customer_id: 1 });
db.attachments.createIndex({ workspace_id: 1 });

// Indexes for the queries in aggregates.js. The workspace_id prefix replaces
// the single-column workspace_id indexes of tickets and chats.
db.tickets.createIndex({ workspace_id: 1, status: 1, priority: -1, last_message_at: -1 });
db.tickets.createIndex({ workspace_id: 1, created_at: -1 });
db.chats.createIndex({ workspace_id: 1, created_at: -1 });
db.chats.createIndex({ status: 1, customer_id: 1, created_at: 1 });

console.log(`Created ${db.getCollectionNames().length} collections in ${db.getName()}.`);
