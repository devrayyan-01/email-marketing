# Graph Report - app  (2026-12-08)

## Corpus Check
- 74 files · ~6,809 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 425 nodes · 784 edges · 33 communities (10 shown, 23 thin omitted)
- Extraction: 99% EXTRACTED · 1% INFERRED · 0% AMBIGUOUS · INFERRED: 8 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `2ffc6a00`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Controller
- Setup.php
- Illuminate\Foundation\Http\FormRequest
- Workspace
- User
- Illuminate\Http\RedirectResponse
- WorkspaceUsersController.php
- InstallApplication
- Invitation
- Closure
- AppServiceProvider.php
- Illuminate\Contracts\View\View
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
- ChecksInvitations
- ApiTokenController.php
- ConfirmPasswordController
- LoginController
- VerificationController
- ResetPasswordController
- Resources/Workspace.php
- TrustProxies.php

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
- `ApiTokenController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Auth/ApiTokenController.php → app/Http/Controllers/Controller.php
- `ChangePasswordController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Auth/ChangePasswordController.php → app/Http/Controllers/Controller.php
- `ConfirmPasswordController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Auth/ConfirmPasswordController.php → app/Http/Controllers/Controller.php
- `LoginController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Auth/LoginController.php → app/Http/Controllers/Controller.php
- `ProfileController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Auth/ProfileController.php → app/Http/Controllers/Controller.php

## Import Cycles
- None detected.

## Communities (33 total, 23 thin omitted)

### Community 1 - "Setup.php"
Cohesion: 0.06
Nodes (9): Setup, Admin, Database, Env, Key, Migrations, StepInterface, Url (+1 more)

### Community 2 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.08
Nodes (6): ChangePasswordController, ApiTokenStoreRequest, ChangePasswordRequest, CreateWorkspaceRequest, WorkspaceStoreRequest, WorkspaceUpdateRequest

### Community 3 - "Workspace"
Cohesion: 0.13
Nodes (3): ApiToken, Workspace, HasWorkspaces

### Community 4 - "User"
Cohesion: 0.07
Nodes (10): {closure#1}(), RegisterController, User, {closure#1}(), HorizonServiceProvider, WorkspacesRepository, AcceptInvitation, AddWorkspaceMember (+2 more)

### Community 5 - "Illuminate\Http\RedirectResponse"
Cohesion: 0.21
Nodes (4): SetupController, PendingInvitationController, SwitchWorkspaceController, OwnsRequestedWorkspace

### Community 7 - "InstallApplication"
Cohesion: 0.10
Nodes (4): InstallApplication, UpgradeApplication, HasSendportalCommandUtilities, HasSendportalMigrationHandlers

### Community 8 - "Invitation"
Cohesion: 0.10
Nodes (4): WorkspaceInvitationsController, Invitation, {closure#1}(), SendInvitation

### Community 9 - "Closure"
Cohesion: 0.17
Nodes (4): LocaleMiddleware, OwnsCurrentWorkspace, RedirectIfAuthenticated, RequireWorkspace

### Community 10 - "AppServiceProvider.php"
Cohesion: 0.08
Nodes (5): DispatchSubscribedMessage, SmtpAdapter, AppServiceProvider, {closure#1}(), BroadcastServiceProvider

### Community 11 - "Illuminate\Contracts\View\View"
Cohesion: 0.25
Nodes (3): ProfileController, WorkspacesController, ProfileUpdateRequest

## Knowledge Gaps
- **23 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `Illuminate\Foundation\Http\FormRequest`, `Workspace`, `Illuminate\Http\RedirectResponse`, `WorkspaceUsersController.php`, `InstallApplication`, `Invitation`, `AppServiceProvider.php`?**
  _High betweenness centrality (0.190) - this node is a cross-community bridge._
- **Should `Setup.php` be split into smaller, more focused modules?**
  _Cohesion score 0.058279370952821465 - nodes in this community are weakly interconnected._
- **Why does `Workspace` connect `Workspace` to `Illuminate\Foundation\Http\FormRequest`, `User`, `Illuminate\Http\RedirectResponse`, `WorkspaceUsersController.php`, `InstallApplication`, `Invitation`, `Illuminate\Contracts\View\View`, `WorkspaceInvitationStoreRequest`?**
  _High betweenness centrality (0.148) - this node is a cross-community bridge._
- **Should `Illuminate\Foundation\Http\FormRequest` be split into smaller, more focused modules?**
  _Cohesion score 0.08172043010752689 - nodes in this community are weakly interconnected._
- **Why does `Controller` connect `Controller` to `Illuminate\Foundation\Http\FormRequest`, `User`, `Illuminate\Http\RedirectResponse`, `WorkspaceUsersController.php`, `Invitation`, `Illuminate\Contracts\View\View`, `ApiTokenController.php`, `ConfirmPasswordController`, `LoginController`, `VerificationController`, `ResetPasswordController`?**
  _High betweenness centrality (0.144) - this node is a cross-community bridge._
- **Should `Workspace` be split into smaller, more focused modules?**
  _Cohesion score 0.1330049261083744 - nodes in this community are weakly interconnected._
- **Should `User` be split into smaller, more focused modules?**
  _Cohesion score 0.0666049953746531 - nodes in this community are weakly interconnected._