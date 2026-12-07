# Graph Report - app  (2026-12-08)

## Corpus Check
- 72 files · ~6,664 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 411 nodes · 764 edges · 25 communities (10 shown, 15 thin omitted)
- Extraction: 99% EXTRACTED · 1% INFERRED · 0% AMBIGUOUS · INFERRED: 8 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `f759dc84`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Controller
- Setup.php
- Illuminate\Http\RedirectResponse
- Workspace
- RegisterController.php
- InstallApplication.php
- User
- InstallApplication
- Invitation
- Closure
- AppServiceProvider.php
- ChangePasswordController.php
- WorkspaceInvitationStoreRequest
- RouteServiceProvider
- Kernel
- Handler
- EventServiceProvider.php
- Authenticate
- TrustHosts
- AuthServiceProvider
- Http/Kernel.php
- CheckForMaintenanceMode.php
- EncryptCookies.php
- PreventRequestForgery.php
- TrimStrings.php

## God Nodes (most connected - your core abstractions)
1. `Workspace` - 38 edges
2. `Controller` - 32 edges
3. `User` - 32 edges
4. `InstallApplication` - 22 edges
5. `Invitation` - 22 edges
6. `HasWorkspaces` - 13 edges
7. `Setup` - 11 edges
8. `StepInterface` - 11 edges
9. `RegisterController` - 9 edges
10. `HasSendportalMigrationHandlers` - 9 edges

## Surprising Connections (you probably didn't know these)
- `InstallApplication` --mixes_in--> `HasSendportalCommandUtilities`  [EXTRACTED]
  app/Console/Commands/InstallApplication.php → app/Traits/HasSendportalCommandUtilities.php
- `InstallApplication` --mixes_in--> `HasSendportalMigrationHandlers`  [EXTRACTED]
  app/Console/Commands/InstallApplication.php → app/Traits/HasSendportalMigrationHandlers.php
- `ChangePasswordController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Auth/ChangePasswordController.php → app/Http/Controllers/Controller.php
- `RegisterController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Auth/RegisterController.php → app/Http/Controllers/Controller.php
- `ResetPasswordController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Auth/ResetPasswordController.php → app/Http/Controllers/Controller.php

## Import Cycles
- None detected.

## Communities (25 total, 15 thin omitted)

### Community 0 - "Controller"
Cohesion: 0.06
Nodes (10): ApiTokenController, ConfirmPasswordController, ForgotPasswordController, LoginController, ProfileController, VerificationController, Controller, WorkspacesController (+2 more)

### Community 1 - "Setup.php"
Cohesion: 0.06
Nodes (9): Setup, Admin, Database, Env, Key, Migrations, StepInterface, Url (+1 more)

### Community 2 - "Illuminate\Http\RedirectResponse"
Cohesion: 0.07
Nodes (10): ResetPasswordController, PendingInvitationController, SwitchWorkspaceController, OwnsRequestedWorkspace, TrustProxies, ProfileUpdateRequest, CreateWorkspaceRequest, WorkspaceStoreRequest (+2 more)

### Community 3 - "Workspace"
Cohesion: 0.10
Nodes (3): ApiToken, Workspace, HasWorkspaces

### Community 4 - "RegisterController.php"
Cohesion: 0.09
Nodes (7): {closure#1}(), RegisterController, ValidInvitation, AcceptInvitation, AddWorkspaceMember, CreateWorkspace, ChecksInvitations

### Community 5 - "InstallApplication.php"
Cohesion: 0.10
Nodes (5): UpgradeApplication, SetupController, {closure#1}(), HasSendportalCommandUtilities, HasSendportalMigrationHandlers

### Community 6 - "User"
Cohesion: 0.10
Nodes (6): WorkspaceUsersController, User, {closure#1}(), HorizonServiceProvider, WorkspacesRepository, RemoveUserFromWorkspace

### Community 8 - "Invitation"
Cohesion: 0.18
Nodes (4): WorkspaceInvitationsController, Invitation, {closure#1}(), SendInvitation

### Community 9 - "Closure"
Cohesion: 0.16
Nodes (4): LocaleMiddleware, OwnsCurrentWorkspace, RedirectIfAuthenticated, RequireWorkspace

### Community 10 - "AppServiceProvider.php"
Cohesion: 0.15
Nodes (3): AppServiceProvider, {closure#1}(), BroadcastServiceProvider

## Knowledge Gaps
- **15 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `Workspace`, `RegisterController.php`, `InstallApplication.php`, `InstallApplication`, `Invitation`, `AppServiceProvider.php`, `ChangePasswordController.php`?**
  _High betweenness centrality (0.175) - this node is a cross-community bridge._
- **Should `Controller` be split into smaller, more focused modules?**
  _Cohesion score 0.06382978723404255 - nodes in this community are weakly interconnected._
- **Why does `Workspace` connect `Workspace` to `Controller`, `Illuminate\Http\RedirectResponse`, `RegisterController.php`, `InstallApplication.php`, `User`, `InstallApplication`, `Invitation`, `ChangePasswordController.php`, `WorkspaceInvitationStoreRequest`?**
  _High betweenness centrality (0.151) - this node is a cross-community bridge._
- **Should `Setup.php` be split into smaller, more focused modules?**
  _Cohesion score 0.058279370952821465 - nodes in this community are weakly interconnected._
- **Why does `Controller` connect `Controller` to `Illuminate\Http\RedirectResponse`, `RegisterController.php`, `InstallApplication.php`, `User`, `Invitation`, `ChangePasswordController.php`?**
  _High betweenness centrality (0.148) - this node is a cross-community bridge._
- **Should `Illuminate\Http\RedirectResponse` be split into smaller, more focused modules?**
  _Cohesion score 0.07435897435897436 - nodes in this community are weakly interconnected._
- **Should `Workspace` be split into smaller, more focused modules?**
  _Cohesion score 0.0953058321479374 - nodes in this community are weakly interconnected._