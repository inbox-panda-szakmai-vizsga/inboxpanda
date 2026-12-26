-- control plane

CREATE TABLE IF NOT EXISTS "deployment_queue" (
	"id" SERIAL NOT NULL,
	"subscription_id" INTEGER NOT NULL,
	"created_at" TIMESTAMP NOT NULL,
	"status" VARCHAR(255) NOT NULL,
	PRIMARY KEY("id")
);

CREATE TABLE IF NOT EXISTS "subscriptions" (
	"id" SERIAL NOT NULL,
	"tenant_id" INTEGER NOT NULL,
	"stipe_subscription_id" VARCHAR(255) NOT NULL,
	"plan_id" INTEGER NOT NULL,
	"subdomain" VARCHAR(50) NOT NULL,
	"status" VARCHAR(20) NOT NULL,
	PRIMARY KEY("id")
);

CREATE TABLE IF NOT EXISTS "tenants" (
	"id" SERIAL NOT NULL,
	"stripe_id" VARCHAR(255) NOT NULL,
	PRIMARY KEY("id")
);

CREATE TABLE IF NOT EXISTS "plans" (
	"id" SERIAL NOT NULL,
	"stripe_id" VARCHAR(255) NOT NULL,
	"amount" INTEGER NOT NULL,
	"currency" VARCHAR(255) NOT NULL,
	"interval" VARCHAR(255) NOT NULL,
	"is_active" BOOLEAN NOT NULL,
	PRIMARY KEY("id")
);

CREATE TABLE IF NOT EXISTS "deployment_attempts" (
	"id" SERIAL NOT NULL,
	"deployment_id" INTEGER NOT NULL,
	"created_at" TIMESTAMP NOT NULL,
	"status" VARCHAR(255) NOT NULL,
	PRIMARY KEY("id")
);

CREATE TABLE IF NOT EXISTS "stripe_events" (
	"id" SERIAL NOT NULL,
	"stripe_id" VARCHAR(255) NOT NULL,
	PRIMARY KEY("id")
);

-- tenant plane

CREATE TABLE IF NOT EXISTS "workspaces" (
	"id" BIGSERIAL NOT NULL,
	"subdomain" VARCHAR(50) NOT NULL,
	"subscription_id" BIGINT NOT NULL,
	"settings" JSON NOT NULL,
	"created_at" TIMESTAMP,
	"updated_at" TIMESTAMP,
	PRIMARY KEY("id"),
	UNIQUE("subdomain"),
	UNIQUE("subscription_id")
);

CREATE TABLE IF NOT EXISTS "users" (
	"id" BIGSERIAL NOT NULL,
	"workspace_id" BIGINT NOT NULL,
	"name" VARCHAR(255) NOT NULL,
	"email" VARCHAR(255) NOT NULL,
	"roles" VARCHAR(50) ARRAY NOT NULL,
	"password" VARCHAR(255) NOT NULL,
	"remember_token" VARCHAR(100),
	"created_at" TIMESTAMP,
	"updated_at" TIMESTAMP,
	PRIMARY KEY("id"),
	UNIQUE("workspace_id", "email")
);

CREATE TABLE IF NOT EXISTS "customers" (
	"id" BIGSERIAL NOT NULL,
	"workspace_id" BIGINT NOT NULL,
	"email" VARCHAR(255) NOT NULL,
	"is_active" BOOLEAN NOT NULL DEFAULT true,
	"created_at" TIMESTAMP,
	"updated_at" TIMESTAMP,
	PRIMARY KEY("id"),
	UNIQUE("workspace_id", "email")
);

CREATE TABLE IF NOT EXISTS "customer_otps" (
	"id" BIGSERIAL NOT NULL,
	"workspace_id" BIGINT NOT NULL,
	"customer_id" BIGINT NOT NULL,
	"code_hash" CHAR(64) NOT NULL,
	"expires_at" TIMESTAMP NOT NULL,
	"created_at" TIMESTAMP,
	"updated_at" TIMESTAMP,
	PRIMARY KEY("id")
);

CREATE TABLE IF NOT EXISTS "invitations" (
	"id" BIGSERIAL NOT NULL,
	"workspace_id" BIGINT NOT NULL,
	"inviter_id" BIGINT NOT NULL,
	"email" VARCHAR(255) NOT NULL,
	"roles" VARCHAR(50) ARRAY NOT NULL,
	"token_hash" CHAR(64) NOT NULL,
	"created_at" TIMESTAMP,
	"updated_at" TIMESTAMP,
	PRIMARY KEY("id"),
	UNIQUE("token_hash")
);

CREATE TABLE IF NOT EXISTS "ticket_categories" (
	"id" BIGSERIAL NOT NULL,
	"workspace_id" BIGINT NOT NULL,
	"slug" VARCHAR(50) NOT NULL,
	"pretty_name" VARCHAR(255) NOT NULL,
	"color_hex" VARCHAR(9) NOT NULL DEFAULT '#000000',
	"required_roles_any" VARCHAR(50) ARRAY,
	"required_roles_all" VARCHAR(50) ARRAY,
	"created_at" TIMESTAMP,
	"updated_at" TIMESTAMP,
	PRIMARY KEY("id"),
	UNIQUE("workspace_id", "slug")
);

CREATE TABLE IF NOT EXISTS "tickets" (
	"id" BIGSERIAL NOT NULL,
	"workspace_id" BIGINT NOT NULL,
	"customer_id" BIGINT NOT NULL,
	"status" VARCHAR(50) NOT NULL DEFAULT 'open',
	"last_message_at" TIMESTAMP NOT NULL,
	"priority" SMALLINT NOT NULL DEFAULT 0,
	"subject" VARCHAR(255) NOT NULL,
	"closed_at" TIMESTAMP,
	"close_reason" VARCHAR(255),
	"assigned_user_id" BIGINT,
	"category_id" BIGINT,
	"created_at" TIMESTAMP,
	"updated_at" TIMESTAMP,
	PRIMARY KEY("id")
);

CREATE TABLE IF NOT EXISTS "ticket_messages" (
	"id" BIGSERIAL NOT NULL,
	"ticket_id" BIGINT NOT NULL,
	"sender_id" BIGINT,
	"sender_type" VARCHAR(50) NOT NULL DEFAULT 'system',
	"content" TEXT NOT NULL,
	"message_type" VARCHAR(255) NOT NULL DEFAULT 'public',
	"reply_to" BIGINT,
	"created_at" TIMESTAMP,
	"updated_at" TIMESTAMP,
	PRIMARY KEY("id")
);

CREATE TABLE IF NOT EXISTS "chats" (
	"id" BIGSERIAL NOT NULL,
	"workspace_id" BIGINT NOT NULL,
	"customer_id" BIGINT,
	"status" VARCHAR(50) NOT NULL DEFAULT 'active',
	"last_message_at" TIMESTAMP NOT NULL,
	"created_at" TIMESTAMP,
	"updated_at" TIMESTAMP,
	PRIMARY KEY("id")
);

CREATE TABLE IF NOT EXISTS "chat_messages" (
	"id" BIGSERIAL NOT NULL,
	"chat_id" BIGINT NOT NULL,
	"sender_id" BIGINT,
	"sender_type" VARCHAR(50) NOT NULL DEFAULT 'system',
	"content" TEXT NOT NULL,
	"reply_to" BIGINT,
	"created_at" TIMESTAMP,
	"updated_at" TIMESTAMP,
	PRIMARY KEY("id")
);

CREATE TABLE IF NOT EXISTS "attachments" (
	"id" BIGSERIAL NOT NULL,
	"workspace_id" BIGINT NOT NULL,
	"storage_type" VARCHAR(50) NOT NULL,
	"uploader_id" BIGINT,
	"uploader_type" VARCHAR(50),
	"original_name" VARCHAR(255) NOT NULL,
	"mimetype" VARCHAR(255) NOT NULL,
	"size" BIGINT NOT NULL,
	"path" VARCHAR(255) NOT NULL,
	"created_at" TIMESTAMP,
	"updated_at" TIMESTAMP,
	PRIMARY KEY("id")
);

CREATE TABLE IF NOT EXISTS "attachment_chat_message" (
	"chat_message_id" BIGINT NOT NULL,
	"attachment_id" BIGINT NOT NULL,
	PRIMARY KEY("chat_message_id", "attachment_id")
);

CREATE TABLE IF NOT EXISTS "attachment_ticket_message" (
	"ticket_message_id" BIGINT NOT NULL,
	"attachment_id" BIGINT NOT NULL,
	PRIMARY KEY("ticket_message_id", "attachment_id")
);

ALTER TABLE "subscriptions"
ADD FOREIGN KEY("plan_id") REFERENCES "plans"("id")
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE "deployment_queue"
ADD FOREIGN KEY("subscription_id") REFERENCES "subscriptions"("id")
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE "subscriptions"
ADD FOREIGN KEY("tenant_id") REFERENCES "tenants"("id")
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE "workspaces"
ADD FOREIGN KEY("subscription_id") REFERENCES "subscriptions"("id")
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE "deployment_attempts"
ADD FOREIGN KEY("deployment_id") REFERENCES "deployment_queue"("id")
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE "users"
ADD FOREIGN KEY("workspace_id") REFERENCES "workspaces"("id")
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE "customers"
ADD FOREIGN KEY("workspace_id") REFERENCES "workspaces"("id")
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE "customer_otps"
ADD FOREIGN KEY("workspace_id") REFERENCES "workspaces"("id")
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE "customer_otps"
ADD FOREIGN KEY("customer_id") REFERENCES "customers"("id")
ON UPDATE NO ACTION ON DELETE CASCADE;
ALTER TABLE "invitations"
ADD FOREIGN KEY("workspace_id") REFERENCES "workspaces"("id")
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE "invitations"
ADD FOREIGN KEY("inviter_id") REFERENCES "users"("id")
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE "ticket_categories"
ADD FOREIGN KEY("workspace_id") REFERENCES "workspaces"("id")
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE "tickets"
ADD FOREIGN KEY("workspace_id") REFERENCES "workspaces"("id")
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE "tickets"
ADD FOREIGN KEY("customer_id") REFERENCES "customers"("id")
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE "tickets"
ADD FOREIGN KEY("assigned_user_id") REFERENCES "users"("id")
ON UPDATE NO ACTION ON DELETE SET NULL;
ALTER TABLE "tickets"
ADD FOREIGN KEY("category_id") REFERENCES "ticket_categories"("id")
ON UPDATE NO ACTION ON DELETE SET NULL;
ALTER TABLE "ticket_messages"
ADD FOREIGN KEY("ticket_id") REFERENCES "tickets"("id")
ON UPDATE NO ACTION ON DELETE CASCADE;
ALTER TABLE "ticket_messages"
ADD FOREIGN KEY("reply_to") REFERENCES "ticket_messages"("id")
ON UPDATE NO ACTION ON DELETE SET NULL;
ALTER TABLE "chats"
ADD FOREIGN KEY("workspace_id") REFERENCES "workspaces"("id")
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE "chats"
ADD FOREIGN KEY("customer_id") REFERENCES "customers"("id")
ON UPDATE NO ACTION ON DELETE SET NULL;
ALTER TABLE "chat_messages"
ADD FOREIGN KEY("chat_id") REFERENCES "chats"("id")
ON UPDATE NO ACTION ON DELETE CASCADE;
ALTER TABLE "chat_messages"
ADD FOREIGN KEY("reply_to") REFERENCES "chat_messages"("id")
ON UPDATE NO ACTION ON DELETE SET NULL;
ALTER TABLE "attachments"
ADD FOREIGN KEY("workspace_id") REFERENCES "workspaces"("id")
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE "attachment_chat_message"
ADD FOREIGN KEY("chat_message_id") REFERENCES "chat_messages"("id")
ON UPDATE NO ACTION ON DELETE CASCADE;
ALTER TABLE "attachment_chat_message"
ADD FOREIGN KEY("attachment_id") REFERENCES "attachments"("id")
ON UPDATE NO ACTION ON DELETE CASCADE;
ALTER TABLE "attachment_ticket_message"
ADD FOREIGN KEY("ticket_message_id") REFERENCES "ticket_messages"("id")
ON UPDATE NO ACTION ON DELETE CASCADE;
ALTER TABLE "attachment_ticket_message"
ADD FOREIGN KEY("attachment_id") REFERENCES "attachments"("id")
ON UPDATE NO ACTION ON DELETE CASCADE;

CREATE INDEX IF NOT EXISTS "customer_otps_workspace_id_index" ON "customer_otps"("workspace_id");
CREATE INDEX IF NOT EXISTS "customer_otps_customer_id_index" ON "customer_otps"("customer_id");
CREATE INDEX IF NOT EXISTS "invitations_workspace_id_index" ON "invitations"("workspace_id");
CREATE INDEX IF NOT EXISTS "invitations_inviter_id_index" ON "invitations"("inviter_id");
CREATE INDEX IF NOT EXISTS "tickets_workspace_id_index" ON "tickets"("workspace_id");
CREATE INDEX IF NOT EXISTS "tickets_customer_id_index" ON "tickets"("customer_id");
CREATE INDEX IF NOT EXISTS "tickets_assigned_user_id_index" ON "tickets"("assigned_user_id");
CREATE INDEX IF NOT EXISTS "tickets_category_id_index" ON "tickets"("category_id");
CREATE INDEX IF NOT EXISTS "ticket_messages_ticket_id_index" ON "ticket_messages"("ticket_id");
CREATE INDEX IF NOT EXISTS "ticket_messages_reply_to_index" ON "ticket_messages"("reply_to");
CREATE INDEX IF NOT EXISTS "chats_workspace_id_index" ON "chats"("workspace_id");
CREATE INDEX IF NOT EXISTS "chats_customer_id_index" ON "chats"("customer_id");
CREATE INDEX IF NOT EXISTS "chat_messages_chat_id_index" ON "chat_messages"("chat_id");
CREATE INDEX IF NOT EXISTS "chat_messages_reply_to_index" ON "chat_messages"("reply_to");
CREATE INDEX IF NOT EXISTS "attachments_workspace_id_index" ON "attachments"("workspace_id");
CREATE INDEX IF NOT EXISTS "attachment_chat_message_attachment_id_index" ON "attachment_chat_message"("attachment_id");
CREATE INDEX IF NOT EXISTS "attachment_ticket_message_attachment_id_index" ON "attachment_ticket_message"("attachment_id");
