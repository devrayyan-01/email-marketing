# Graph Report - app  (2026-12-10)

## Corpus Check
- 117 files · ~17,632 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 741 nodes · 1501 edges · 40 communities (18 shown, 22 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 31 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `54dd2741`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- CountryImportController.php
- Setup.php
- Illuminate\Contracts\View\View
- DispatchWelcomeStep.php
- AppServiceProvider.php
- RegisterController.php
- Invitation
- InstallApplication
- Illuminate\Support\ServiceProvider
- Closure
- CampaignThumbnailController.php
- CountryImportController.php
- HorizonServiceProvider.php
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
- Illuminate\Support\Facades\DB
- CampaignWorkbench.php
- Exception
- Illuminate\Http\Request
- RegisterController.php
- CampaignEditorController.php
- Workspace
- Controller
- User
- Sendportal\Base\Models\Campaign
- InvitationSignupController.php
- AddWorkspaceMember
- Resources/Workspace.php

## God Nodes (most connected - your core abstractions)
1. `Controller` - 50 edges
2. `Workspace` - 47 edges
3. `User` - 34 edges
4. `Invitation` - 23 edges
5. `InstallApplication` - 22 edges
6. `HasWorkspaces` - 13 edges
7. `AudienceController` - 12 edges
8. `OutreachController` - 12 edges
9. `Setup` - 12 edges
10. `LeadGeography` - 11 edges

## Surprising Connections (you probably didn't know these)
- `{closure#1}()` --references--> `User`  [EXTRACTED]
  app/Providers/HorizonServiceProvider.php → app/Models/User.php
- `AnalyticsRecordsController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/AnalyticsRecordsController.php → app/Http/Controllers/Controller.php
- `AudienceController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/AudienceController.php → app/Http/Controllers/Controller.php
- `ApiTokenController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Auth/ApiTokenController.php → app/Http/Controllers/Controller.php
- `InvitationSignupController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Auth/InvitationSignupController.php → app/Http/Controllers/Controller.php

## Import Cycles
- None detected.

## Communities (40 total, 22 thin omitted)

### Community 0 - "CountryImportController.php"
Cohesion: 0.11
Nodes (7): {closure#2}(), PerformanceDashboardController, {closure#3}(), SubscriberCountryController, {closure#1}(), DashboardPerformance, LeadGeography

### Community 1 - "Setup.php"
Cohesion: 0.06
Nodes (9): Setup, Admin, Database, Env, Key, Migrations, StepInterface, Url (+1 more)

### Community 2 - "Illuminate\Contracts\View\View"
Cohesion: 0.06
Nodes (11): ApiTokenController, LoginController, ProfileController, CampaignWorkbenchController, WorkspacesController, ApiTokenStoreRequest, ProfileUpdateRequest, CreateWorkspaceRequest (+3 more)

### Community 3 - "DispatchWelcomeStep.php"
Cohesion: 0.13
Nodes (5): {closure#1}(), DispatchOutreachFollowups, {closure#1}(), DispatchWelcomeStep, ReplyState

### Community 4 - "AppServiceProvider.php"
Cohesion: 0.08
Nodes (6): {closure#1}(), DispatchSubscribedMessage, OutreachSenderContext, SmtpAdapter, AppServiceProvider, {closure#1}()

### Community 5 - "RegisterController.php"
Cohesion: 0.18
Nodes (3): RegisterController, ValidInvitation, ChecksInvitations

### Community 6 - "Invitation"
Cohesion: 0.08
Nodes (7): PendingInvitationController, WorkspaceInvitationsController, ApiToken, Invitation, {closure#2}(), {closure#1}(), SendInvitation

### Community 7 - "InstallApplication"
Cohesion: 0.10
Nodes (4): InstallApplication, UpgradeApplication, HasSendportalCommandUtilities, HasSendportalMigrationHandlers

### Community 8 - "Illuminate\Support\ServiceProvider"
Cohesion: 0.17
Nodes (4): AudienceServiceProvider, BroadcastServiceProvider, EditorServiceProvider, AudienceCampaignDispatchService

### Community 9 - "Closure"
Cohesion: 0.10
Nodes (8): ConfiguredProviderWebhook, LocaleMiddleware, OwnsCurrentWorkspace, OwnsRequestedWorkspace, RedirectIfAuthenticated, RequireWorkspace, ReviewerReadOnly, ScopeWorkspaceSnapshot

### Community 15 - "DnsReadiness"
Cohesion: 0.18
Nodes (4): Handler, DnsReadiness, DnsTxtResolver, SystemDnsTxtResolver

### Community 26 - "Illuminate\Support\Facades\DB"
Cohesion: 0.12
Nodes (10): {closure#1}(), {closure#2}(), ReplyController, {closure#2}(), {closure#3}(), {closure#6}(), {closure#7}(), {closure#8}() (+2 more)

### Community 27 - "CampaignWorkbench.php"
Cohesion: 0.10
Nodes (8): OutreachWebhookController, WebhookSignature, CampaignWorkbench, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), MessageRateComparison

### Community 30 - "Illuminate\Http\Request"
Cohesion: 0.06
Nodes (12): AnalyticsRecordsController, AudienceController, InvitationSignupController, CampaignReviewController, EditorSettingsController, {closure#1}(), MessageHistoryController, OutreachController (+4 more)

### Community 31 - "RegisterController.php"
Cohesion: 0.23
Nodes (4): {closure#1}(), WorkspacesRepository, {closure#1}(), CreateWorkspace

### Community 32 - "CampaignEditorController.php"
Cohesion: 0.31
Nodes (3): CampaignEditorController, {closure#1}(), RenderCampaignHtml

### Community 33 - "Workspace"
Cohesion: 0.06
Nodes (11): PublishWorkspaceActivity, {closure#2}(), WorkspaceActivityController, {closure#1}(), WorkspaceInvitationStoreRequest, Workspace, WorkspaceActivity, {closure#2}() (+3 more)

### Community 34 - "Controller"
Cohesion: 0.06
Nodes (10): ChangePasswordController, ConfirmPasswordController, ForgotPasswordController, ResetPasswordController, VerificationController, Controller, EditorAssetController, WorkspaceUsersController (+2 more)

## Knowledge Gaps
- **22 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Workspace` connect `Workspace` to `CountryImportController.php`, `Illuminate\Contracts\View\View`, `Controller`, `RegisterController.php`, `Invitation`, `InstallApplication`, `InvitationSignupController.php`, `AddWorkspaceMember`, `Exception`, `Illuminate\Support\Facades\Validator`, `Illuminate\Http\Request`, `RegisterController.php`?**
  _High betweenness centrality (0.106) - this node is a cross-community bridge._
- **Should `CountryImportController.php` be split into smaller, more focused modules?**
  _Cohesion score 0.10588235294117647 - nodes in this community are weakly interconnected._
- **Why does `Controller` connect `Controller` to `CampaignEditorController.php`, `Workspace`, `Illuminate\Contracts\View\View`, `RegisterController.php`, `InvitationSignupController.php`, `Invitation`, `CampaignThumbnailController.php`, `CountryImportController.php`, `Illuminate\Support\Facades\DB`, `Illuminate\Support\Facades\DB`, `CampaignWorkbench.php`, `Exception`, `Illuminate\Http\Request`?**
  _High betweenness centrality (0.105) - this node is a cross-community bridge._
- **Should `Setup.php` be split into smaller, more focused modules?**
  _Cohesion score 0.058279370952821465 - nodes in this community are weakly interconnected._
- **Why does `User` connect `User` to `Workspace`, `Controller`, `AppServiceProvider.php`, `RegisterController.php`, `InvitationSignupController.php`, `InstallApplication`, `Invitation`, `AddWorkspaceMember`, `HorizonServiceProvider.php`, `Exception`, `Illuminate\Support\Facades\Validator`, `RegisterController.php`?**
  _High betweenness centrality (0.091) - this node is a cross-community bridge._
- **Should `Illuminate\Contracts\View\View` be split into smaller, more focused modules?**
  _Cohesion score 0.05957767722473605 - nodes in this community are weakly interconnected._
- **Should `DispatchWelcomeStep.php` be split into smaller, more focused modules?**
  _Cohesion score 0.12648221343873517 - nodes in this community are weakly interconnected._