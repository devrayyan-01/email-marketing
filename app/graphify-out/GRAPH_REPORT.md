# Graph Report - app  (2026-12-08)

## Corpus Check
- 107 files · ~14,511 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 665 nodes · 1327 edges · 38 communities (13 shown, 25 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 28 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `2cf8e808`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Controller
- Setup.php
- Illuminate\Foundation\Http\FormRequest
- Workspace
- SmtpAdapter.php
- Sendportal\Base\Models\Message
- AppServiceProvider.php
- InstallApplication
- Exception
- Closure
- Illuminate\Support\ServiceProvider
- DispatchWelcomeStep.php
- User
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
- CampaignEditorController.php
- EnrollRecipients.php
- Sendportal\Base\Models\Campaign
- Invitation
- Models/Workspace.php
- .handle
- Illuminate\Support\ServiceProvider
- Illuminate\Http\Request
- WorkspaceActivityController.php
- OutreachWebhookController.php
- WorkspaceInvitationStoreRequest
- Resources/Workspace.php

## God Nodes (most connected - your core abstractions)
1. `Controller` - 47 edges
2. `Workspace` - 42 edges
3. `User` - 34 edges
4. `Invitation` - 23 edges
5. `InstallApplication` - 22 edges
6. `HasWorkspaces` - 13 edges
7. `AudienceController` - 12 edges
8. `OutreachController` - 12 edges
9. `Setup` - 12 edges
10. `StepInterface` - 11 edges

## Surprising Connections (you probably didn't know these)
- `AudienceController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/AudienceController.php → app/Http/Controllers/Controller.php
- `ApiTokenController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Auth/ApiTokenController.php → app/Http/Controllers/Controller.php
- `InvitationSignupController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Auth/InvitationSignupController.php → app/Http/Controllers/Controller.php
- `ProfileController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Auth/ProfileController.php → app/Http/Controllers/Controller.php
- `RegisterController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Auth/RegisterController.php → app/Http/Controllers/Controller.php

## Import Cycles
- None detected.

## Communities (38 total, 25 thin omitted)

### Community 0 - "Controller"
Cohesion: 0.06
Nodes (9): ChangePasswordController, ConfirmPasswordController, ForgotPasswordController, LoginController, ResetPasswordController, VerificationController, Controller, EditorAssetController (+1 more)

### Community 1 - "Setup.php"
Cohesion: 0.05
Nodes (9): Setup, Admin, Database, Env, Key, Migrations, StepInterface, Url (+1 more)

### Community 2 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.07
Nodes (9): ApiTokenController, ProfileController, WorkspacesController, ApiTokenStoreRequest, ProfileUpdateRequest, CreateWorkspaceRequest, WorkspaceStoreRequest, WorkspaceUpdateRequest (+1 more)

### Community 7 - "InstallApplication"
Cohesion: 0.10
Nodes (4): InstallApplication, UpgradeApplication, HasSendportalCommandUtilities, HasSendportalMigrationHandlers

### Community 9 - "Closure"
Cohesion: 0.11
Nodes (7): ConfiguredProviderWebhook, LocaleMiddleware, OwnsCurrentWorkspace, OwnsRequestedWorkspace, RedirectIfAuthenticated, RequireWorkspace, ReviewerReadOnly

### Community 11 - "DispatchWelcomeStep.php"
Cohesion: 0.06
Nodes (6): {closure#1}(), DispatchOutreachFollowups, PublishWorkspaceActivity, {closure#1}(), DispatchWelcomeStep, ReplyState

### Community 12 - "User"
Cohesion: 0.05
Nodes (13): {closure#1}(), {closure#1}(), RegisterController, User, {closure#1}(), HorizonServiceProvider, WorkspacesRepository, ValidInvitation (+5 more)

### Community 15 - "DnsReadiness"
Cohesion: 0.18
Nodes (4): Handler, DnsReadiness, DnsTxtResolver, SystemDnsTxtResolver

### Community 25 - "CampaignEditorController.php"
Cohesion: 0.27
Nodes (3): CampaignEditorController, {closure#1}(), RenderCampaignHtml

### Community 26 - "EnrollRecipients.php"
Cohesion: 0.08
Nodes (13): PerformanceDashboardController, {closure#1}(), {closure#2}(), ReplyController, {closure#1}(), {closure#2}(), {closure#3}(), {closure#6}() (+5 more)

### Community 31 - "Illuminate\Support\ServiceProvider"
Cohesion: 0.22
Nodes (3): AppServiceProvider, BroadcastServiceProvider, EditorServiceProvider

### Community 32 - "Illuminate\Http\Request"
Cohesion: 0.07
Nodes (12): AudienceController, InvitationSignupController, CampaignReviewController, EditorSettingsController, {closure#1}(), MessageHistoryController, OutreachController, SwitchWorkspaceController (+4 more)

### Community 33 - "WorkspaceActivityController.php"
Cohesion: 0.18
Nodes (6): {closure#2}(), WorkspaceActivityController, WorkspaceActivity, {closure#2}(), {closure#4}(), WorkspaceAnalytics

## Knowledge Gaps
- **25 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Controller` connect `Controller` to `Illuminate\Http\Request`, `WorkspaceActivityController.php`, `Illuminate\Foundation\Http\FormRequest`, `Illuminate\Support\Facades\DB`, `OutreachWebhookController.php`, `Exception`, `DispatchWelcomeStep.php`, `User`, `CampaignEditorController.php`, `EnrollRecipients.php`, `Invitation`, `.handle`?**
  _High betweenness centrality (0.115) - this node is a cross-community bridge._
- **Should `Controller` be split into smaller, more focused modules?**
  _Cohesion score 0.05673758865248227 - nodes in this community are weakly interconnected._
- **Why does `User` connect `User` to `Illuminate\Http\Request`, `Controller`, `Workspace`, `AppServiceProvider.php`, `InstallApplication`, `Exception`, `Models/Workspace.php`, `.handle`?**
  _High betweenness centrality (0.107) - this node is a cross-community bridge._
- **Should `Setup.php` be split into smaller, more focused modules?**
  _Cohesion score 0.054693877551020405 - nodes in this community are weakly interconnected._
- **Why does `Workspace` connect `Workspace` to `Illuminate\Http\Request`, `WorkspaceActivityController.php`, `Illuminate\Foundation\Http\FormRequest`, `Controller`, `WorkspaceInvitationStoreRequest`, `InstallApplication`, `Exception`, `User`, `EnrollRecipients.php`, `Invitation`, `Models/Workspace.php`, `.handle`?**
  _High betweenness centrality (0.100) - this node is a cross-community bridge._
- **Should `Illuminate\Foundation\Http\FormRequest` be split into smaller, more focused modules?**
  _Cohesion score 0.07195121951219512 - nodes in this community are weakly interconnected._
- **Should `InstallApplication` be split into smaller, more focused modules?**
  _Cohesion score 0.09815078236130868 - nodes in this community are weakly interconnected._