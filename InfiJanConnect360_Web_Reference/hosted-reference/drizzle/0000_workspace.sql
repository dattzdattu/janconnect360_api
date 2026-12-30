CREATE TABLE workspaces (id TEXT PRIMARY KEY, name TEXT NOT NULL, assembly TEXT NOT NULL, owner TEXT NOT NULL, created TEXT DEFAULT CURRENT_TIMESTAMP NOT NULL, revision INTEGER NOT NULL DEFAULT 0);
--> statement-breakpoint
CREATE TABLE workspace_members (workspace_id TEXT NOT NULL REFERENCES workspaces(id), email TEXT NOT NULL, user_id TEXT, role TEXT NOT NULL, PRIMARY KEY(workspace_id,email));
--> statement-breakpoint
CREATE INDEX workspace_member_user ON workspace_members(user_id,workspace_id);
--> statement-breakpoint
CREATE TABLE workspace_state (workspace_id TEXT NOT NULL REFERENCES workspaces(id), collection TEXT NOT NULL, records TEXT NOT NULL, PRIMARY KEY(workspace_id,collection));
--> statement-breakpoint
CREATE TABLE workspace_events (id TEXT PRIMARY KEY, workspace_id TEXT NOT NULL REFERENCES workspaces(id), actor TEXT NOT NULL, event TEXT NOT NULL, date TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP);
