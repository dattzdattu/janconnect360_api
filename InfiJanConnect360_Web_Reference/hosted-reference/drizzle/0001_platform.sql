CREATE TABLE platform_faqs (id TEXT PRIMARY KEY, item TEXT NOT NULL);
--> statement-breakpoint
CREATE TABLE mla_workspace_settings (workspace_id TEXT PRIMARY KEY REFERENCES workspaces(id), code TEXT NOT NULL UNIQUE, config TEXT NOT NULL);
