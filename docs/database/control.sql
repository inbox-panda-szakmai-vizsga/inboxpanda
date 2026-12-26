-- control plane

CREATE TABLE IF NOT EXISTS "users" (
	"id" SERIAL NOT NULL,
	"name" VARCHAR(255) NOT NULL,
	"email" VARCHAR(255) NOT NULL,
	"roles" VARCHAR(50) ARRAY NOT NULL,
	"password" VARCHAR(255) NOT NULL,
	"created_at" TIMESTAMP,
	"updated_at" TIMESTAMP,
	PRIMARY KEY("id"),
	UNIQUE("email")
);

CREATE TABLE IF NOT EXISTS "tenants" (
	"id" SERIAL NOT NULL,
	"owner_id" INTEGER NOT NULL,
	"stripe_id" VARCHAR(255) NOT NULL,
	"created_at" TIMESTAMP,
	"updated_at" TIMESTAMP,
	PRIMARY KEY("id"),
	UNIQUE("stripe_id")
);

CREATE TABLE IF NOT EXISTS "plans" (
	"id" SERIAL NOT NULL,
	"stripe_id" VARCHAR(255) NOT NULL,
	"amount" INTEGER NOT NULL,
	"currency" CHAR(3) NOT NULL,
	"interval" VARCHAR(255) NOT NULL,
	"is_active" BOOLEAN NOT NULL,
	"created_at" TIMESTAMP,
	"updated_at" TIMESTAMP,
	PRIMARY KEY("id"),
	UNIQUE("stripe_id")
);

CREATE TABLE IF NOT EXISTS "subscriptions" (
	"id" SERIAL NOT NULL,
	"tenant_id" INTEGER NOT NULL,
	"stripe_subscription_id" VARCHAR(255) NOT NULL,
	"plan_id" INTEGER NOT NULL,
	"subdomain" VARCHAR(50) NOT NULL,
	"status" VARCHAR(20) NOT NULL,
	"created_at" TIMESTAMP,
	"updated_at" TIMESTAMP,
	PRIMARY KEY("id"),
	UNIQUE("stripe_subscription_id")
);

CREATE TABLE IF NOT EXISTS "deployment_queue" (
	"id" SERIAL NOT NULL,
	"subscription_id" INTEGER NOT NULL,
	"status" VARCHAR(255) NOT NULL,
	"created_at" TIMESTAMP NOT NULL,
	"updated_at" TIMESTAMP,
	PRIMARY KEY("id")
);

CREATE TABLE IF NOT EXISTS "deployment_attempts" (
	"id" SERIAL NOT NULL,
	"deployment_id" INTEGER NOT NULL,
	"status" VARCHAR(255) NOT NULL,
	"created_at" TIMESTAMP NOT NULL,
	"updated_at" TIMESTAMP,
	PRIMARY KEY("id")
);

CREATE TABLE IF NOT EXISTS "stripe_events" (
	"id" SERIAL NOT NULL,
	"stripe_id" VARCHAR(255) NOT NULL,
	"created_at" TIMESTAMP,
	"updated_at" TIMESTAMP,
	PRIMARY KEY("id")
);

ALTER TABLE "tenants"
ADD FOREIGN KEY("owner_id") REFERENCES "users"("id")
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE "subscriptions"
ADD FOREIGN KEY("tenant_id") REFERENCES "tenants"("id")
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE "subscriptions"
ADD FOREIGN KEY("plan_id") REFERENCES "plans"("id")
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE "deployment_queue"
ADD FOREIGN KEY("subscription_id") REFERENCES "subscriptions"("id")
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE "deployment_attempts"
ADD FOREIGN KEY("deployment_id") REFERENCES "deployment_queue"("id")
ON UPDATE NO ACTION ON DELETE CASCADE;

CREATE INDEX IF NOT EXISTS "tenants_owner_id_index" ON "tenants"("owner_id");
CREATE INDEX IF NOT EXISTS "subscriptions_tenant_id_index" ON "subscriptions"("tenant_id");
CREATE INDEX IF NOT EXISTS "subscriptions_plan_id_index" ON "subscriptions"("plan_id");
CREATE INDEX IF NOT EXISTS "deployment_queue_subscription_id_index" ON "deployment_queue"("subscription_id");
CREATE INDEX IF NOT EXISTS "deployment_attempts_deployment_id_index" ON "deployment_attempts"("deployment_id");
