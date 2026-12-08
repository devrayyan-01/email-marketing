# Graph Report - app  (2026-12-08)

## Corpus Check
- 103 files · ~12,968 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 626 nodes · 1233 edges · 32 communities (13 shown, 19 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 22 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `d8ddd873`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Controller
- Setup.php
- Illuminate\Contracts\View\View
- Workspace
- User
- Illuminate\Support\Facades\DB
- WorkspaceUsersController.php
- InstallApplication
- Invitation
- Closure
- AppServiceProvider.php
- DispatchWelcomeStep.php
- RegisterController.php
- RouteServiceProvider
- Kernel
- DnsReadiness
- EventServiceProvider.php
- Authenticate
- TrustHosts
- AuthServiceProvider
- Http/Kernel.php
- CheckForMaintenanceMode.php
- EncryptCookies.php
- PreventRequestForgery.php
- TrimStrings.php
- Models/Workspace.php
- EnrollRecipients.php
- HasWorkspaces
- HorizonServiceProvider.php
- AddWorkspaceMember
- Resources/Workspace.php
- Illuminate\Http\Request

## God Nodes (most connected - your core abstractions)
1. `Controller` - 46 edges
2. `Workspace` - 40 edges
3. `User` - 34 edges
4. `Invitation` - 23 edges
5. `InstallApplication` - 22 edges
6. `HasWorkspaces` - 13 edges
7. `AudienceController` - 12 edges
8. `OutreachController` - 12 edges
9. `Setup` - 12 edges
10. `StepInterface` - 11 edges

## Surprising Connections (you probably didn't know these)
- `{closure#1}()` --references--> `User`  [EXTRACTED]
  app/Providers/HorizonServiceProvider.php → app/Models/User.php
- `AudienceController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/AudienceController.php → app/Http/Controllers/Controller.php
- `ApiTokenController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Auth/ApiTokenController.php → app/Http/Controllers/Controller.php
- `InvitationSignupController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Auth/InvitationSignupController.php → app/Http/Controllers/Controller.php
- `{closure#1}()` --references--> `User`  [EXTRACTED]
  app/Http/Controllers/Auth/InvitationSignupController.php → app/Models/User.php

## Import Cycles
- None detected.

## Communities (32 total, 19 thin omitted)

### Community 0 - "Controller"
Cohesion: 0.07
Nodes (8): ChangePasswordController, ConfirmPasswordController, ForgotPasswordController, ResetPasswordController, VerificationController, Controller, EditorAssetController, ChangePasswordRequest

### Community 1 - "Setup.php"
Cohesion: 0.05
Nodes (9): Setup, Admin, Database, Env, Key, Migrations, StepInterface, Url (+1 more)

### Community 2 - "Illuminate\Contracts\View\View"
Cohesion: 0.05
Nodes (14): ApiTokenController, LoginController, ProfileController, {closure#1}(), WorkspacesController, ApiTokenStoreRequest, ProfileUpdateRequest, CreateWorkspaceRequest (+6 more)

### Community 5 - "Illuminate\Support\Facades\DB"
Cohesion: 0.06
Nodes (10): CampaignEditorController, {closure#1}(), AppServiceProvider, AudienceServiceProvider, BroadcastServiceProvider, {closure#1}(), EditorServiceProvider, AudienceCampaignDispatchService (+2 more)

### Community 7 - "InstallApplication"
Cohesion: 0.11
Nodes (4): InstallApplication, UpgradeApplication, HasSendportalCommandUtilities, HasSendportalMigrationHandlers

### Community 8 - "Invitation"
Cohesion: 0.07
Nodes (8): {closure#1}(), SetupController, PendingInvitationController, WorkspaceInvitationsController, Invitation, AcceptInvitation, {closure#1}(), SendInvitation

### Community 9 - "Closure"
Cohesion: 0.11
Nodes (7): ConfiguredProviderWebhook, LocaleMiddleware, OwnsCurrentWorkspace, OwnsRequestedWorkspace, RedirectIfAuthenticated, RequireWorkspace, ReviewerReadOnly

### Community 10 - "AppServiceProvider.php"
Cohesion: 0.06
Nodes (7): OutreachWebhookController, {closure#1}(), DispatchSubscribedMessage, OutreachSenderContext, SmtpAdapter, WebhookSignature, {closure#1}()

### Community 11 - "DispatchWelcomeStep.php"
Cohesion: 0.08
Nodes (8): {closure#1}(), DispatchOutreachFollowups, PublishWorkspaceActivity, WorkspaceActivityController, {closure#1}(), DispatchWelcomeStep, ReplyState, WorkspaceActivity

### Community 12 - "RegisterController.php"
Cohesion: 0.12
Nodes (5): RegisterController, {closure#1}(), WorkspaceInvitationStoreRequest, ValidInvitation, ChecksInvitations

### Community 15 - "DnsReadiness"
Cohesion: 0.18
Nodes (4): Handler, DnsReadiness, DnsTxtResolver, SystemDnsTxtResolver

### Community 26 - "EnrollRecipients.php"
Cohesion: 0.23
Nodes (6): {closure#2}(), {closure#3}(), {closure#6}(), {closure#7}(), {closure#8}(), EnrollRecipients

### Community 32 - "Illuminate\Http\Request"
Cohesion: 0.07
Nodes (9): AudienceController, InvitationSignupController, CampaignReviewController, EditorSettingsController, {closure#1}(), MessageHistoryController, OutreachController, TrustProxies (+1 more)

## Knowledge Gaps
- **19 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Controller` connect `Controller` to `Illuminate\Http\Request`, `Illuminate\Contracts\View\View`, `Illuminate\Support\Facades\DB`, `WorkspaceUsersController.php`, `Invitation`, `AppServiceProvider.php`, `DispatchWelcomeStep.php`, `RegisterController.php`?**
  _High betweenness centrality (0.119) - this node is a cross-community bridge._
- **Should `Controller` be split into smaller, more focused modules?**
  _Cohesion score 0.06707317073170732 - nodes in this community are weakly interconnected._
- **Why does `User` connect `User` to `Setup.php`, `Illuminate\Contracts\View\View`, `WorkspaceUsersController.php`, `InstallApplication`, `Invitation`, `AppServiceProvider.php`, `RegisterController.php`, `Models/Workspace.php`, `HasWorkspaces`, `HorizonServiceProvider.php`, `AddWorkspaceMember`?**
  _High betweenness centrality (0.117) - this node is a cross-community bridge._
- **Should `Setup.php` be split into smaller, more focused modules?**
  _Cohesion score 0.05279034690799397 - nodes in this community are weakly interconnected._
- **Why does `Workspace` connect `Workspace` to `Setup.php`, `Illuminate\Contracts\View\View`, `User`, `WorkspaceUsersController.php`, `InstallApplication`, `Invitation`, `DispatchWelcomeStep.php`, `RegisterController.php`, `Models/Workspace.php`, `HasWorkspaces`, `AddWorkspaceMember`?**
  _High betweenness centrality (0.098) - this node is a cross-community bridge._
- **Should `Illuminate\Contracts\View\View` be split into smaller, more focused modules?**
  _Cohesion score 0.053246753246753244 - nodes in this community are weakly interconnected._
- **Should `Illuminate\Support\Facades\DB` be split into smaller, more focused modules?**
  _Cohesion score 0.06033182503770739 - nodes in this community are weakly interconnected._